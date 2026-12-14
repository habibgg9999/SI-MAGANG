<?php

namespace App\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class FileResponseService
{
    /**
     * Peta ekstensi file ke Content-Type HTTP yang akurat.
     *
     * @var array<string, string>
     */
    private const MIME_MAP = [
        'pdf'  => 'application/pdf',
        'jpg'  => 'image/jpeg',
        'jpeg' => 'image/jpeg',
        'png'  => 'image/png',
        'webp' => 'image/webp',
        'gif'  => 'image/gif',
        'txt'  => 'text/plain; charset=UTF-8',
        'doc'  => 'application/msword',
        'docx' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
        'xls'  => 'application/vnd.ms-excel',
        'xlsx' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        'ppt'  => 'application/vnd.ms-powerpoint',
        'pptx' => 'application/vnd.openxmlformats-officedocument.presentationml.presentation',
        'zip'  => 'application/zip',
        'rar'  => 'application/vnd.rar',
        'mp4'  => 'video/mp4',
    ];

    /**
     * Ekstensi yang langsung dipratinjau di browser (inline).
     *
     * @var array<int, string>
     */
    private const INLINE_EXTENSIONS = [
        'pdf',
        'jpg',
        'jpeg',
        'png',
        'webp',
        'gif',
        'txt',
    ];

    /**
     * Stream file privat/publik ke browser secara aman tanpa memuat seluruh file ke RAM.
     */
    public static function streamFile(string $path, string $downloadBaseName): mixed
    {
        if ($path === '' || str_contains($path, '..') || str_contains($path, "\0")) {
            return null;
        }

        $cleanPath = ltrim(str_replace('\\', '/', trim($path)), '/');
        if ($cleanPath === '' || str_contains($cleanPath, '..')) {
            return null;
        }

        [$absolutePath, $storageDisk] = self::resolvePhysicalLocation($cleanPath);
        if ($absolutePath === null && $storageDisk === null) {
            return null;
        }

        [$ext, $mimeType] = self::detectExtensionAndMime($cleanPath, $absolutePath, $storageDisk);

        $sanitizedBase = preg_replace('/[^A-Za-z0-9_-]+/', '_', trim($downloadBaseName));
        $sanitizedBase = trim((string) $sanitizedBase, '_-');
        if ($sanitizedBase === '') {
            $sanitizedBase = 'document';
        }

        $suffixDot = '.' . $ext;
        if (str_ends_with(strtolower($sanitizedBase), strtolower($suffixDot))) {
            $sanitizedBase = substr($sanitizedBase, 0, -strlen($suffixDot)) ?: 'document';
        }
        $downloadFilename = $ext !== '' ? "{$sanitizedBase}.{$ext}" : $sanitizedBase;

        $disposition = in_array($ext, self::INLINE_EXTENSIONS, true) ? 'inline' : 'attachment';

        return response()->stream(function () use ($absolutePath, $storageDisk, $cleanPath): void {
            if ($absolutePath !== null && is_file($absolutePath)) {
                $handle = fopen($absolutePath, 'rb');
                if ($handle !== false) {
                    try {
                        fpassthru($handle);
                    } finally {
                        fclose($handle);
                    }
                    return;
                }
            }

            if ($storageDisk !== null) {
                $stream = Storage::disk($storageDisk)->readStream($cleanPath);
                if (is_resource($stream)) {
                    try {
                        fpassthru($stream);
                    } finally {
                        fclose($stream);
                    }
                }
            }
        }, 200, [
            'Content-Type'           => $mimeType,
            'Content-Disposition'    => "{$disposition}; filename=\"{$downloadFilename}\"",
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control'          => 'private, max-age=0, must-revalidate',
        ]);
    }

    /**
     * Simpan file unggahan ke disk local terpartisi dengan ekstensi tervalidasi yang terjaga
     * (menghindari kesalahan deteksi ZIP/BIN untuk file Word DOC/DOCX).
     *
     * @param  array<int, string>  $allowedExtensions
     */
    public static function storePrivateFile(UploadedFile $file, string $directory, array $allowedExtensions): string
    {
        $origExt = strtolower((string) $file->getClientOriginalExtension());
        $ext = in_array($origExt, $allowedExtensions, true)
            ? $origExt
            : (strtolower((string) $file->guessExtension()) ?: 'bin');

        $filename = Str::random(40) . '.' . $ext;

        return $file->storeAs($directory, $filename, 'local');
    }

    /**
     * Cek apakah path merupakan aset dummy/demo/sample bersama yang tidak boleh dihapus
     * oleh operasi upload/hapus milik satu pengguna (mencegah broken image/PDF lintas akun).
     */
    public static function isProtectedSharedAsset(?string $path): bool
    {
        if ($path === null || trim($path) === '') {
            return false;
        }

        $normalized = '/' . ltrim(str_replace('\\', '/', trim($path)), '/');

        return str_contains($normalized, '/dummy/')
            || str_contains($normalized, '/demo/')
            || str_contains($normalized, '/samples/');
    }

    /**
     * Hapus file storage secara aman sambil melindungi path traversal dan aset dummy/demo bersama.
     *
     * @param  array<int, string>  $disks
     */
    public static function safeDelete(?string $path, array $disks = ['local', 'public']): void
    {
        if ($path === null) {
            return;
        }

        $cleanPath = ltrim(str_replace('\\', '/', trim($path)), '/');
        if (
            $cleanPath === ''
            || str_contains($cleanPath, '..')
            || str_contains($cleanPath, "\0")
            || self::isProtectedSharedAsset($cleanPath)
        ) {
            return;
        }

        foreach ($disks as $disk) {
            Storage::disk($disk)->delete($cleanPath);
        }
    }

    /**
     * Resolusi berurutan lokasi file: disk local -> disk public -> fallback storage_path('app/...').
     *
     * @return array{0: string|null, 1: string|null}
     */
    private static function resolvePhysicalLocation(string $cleanPath): array
    {
        foreach (['local', 'public'] as $diskName) {
            if (Storage::disk($diskName)->exists($cleanPath)) {
                $pathOnDisk = Storage::disk($diskName)->path($cleanPath);
                return [is_file($pathOnDisk) ? $pathOnDisk : null, $diskName];
            }
        }

        $fallbackPath = storage_path('app/' . $cleanPath);
        $realAppRoot = realpath(storage_path('app'));
        $realTarget  = realpath($fallbackPath);

        if (
            $realTarget !== false
            && $realAppRoot !== false
            && str_starts_with($realTarget, $realAppRoot . DIRECTORY_SEPARATOR)
            && is_file($realTarget)
        ) {
            return [$realTarget, null];
        }

        return [null, null];
    }

    /**
     * Deteksi ekstensi file serta Content-Type yang akurat.
     *
     * @return array{0: string, 1: string}
     */
    private static function detectExtensionAndMime(
        string $cleanPath,
        ?string $absolutePath,
        ?string $storageDisk
    ): array {
        $ext = strtolower((string) pathinfo($cleanPath, PATHINFO_EXTENSION));

        if ($ext !== '' && isset(self::MIME_MAP[$ext])) {
            return [$ext, self::MIME_MAP[$ext]];
        }

        $detectedMime = null;
        if ($absolutePath !== null && is_file($absolutePath) && function_exists('mime_content_type')) {
            $detectedMime = @mime_content_type($absolutePath) ?: null;
        }
        if ($detectedMime === null && $storageDisk !== null) {
            $detectedMime = Storage::disk($storageDisk)->mimeType($cleanPath) ?: null;
        }

        if ($ext === '' && $detectedMime !== null) {
            $reverseMap = array_flip(self::MIME_MAP);
            $ext = $reverseMap[$detectedMime] ?? '';
        }

        return [$ext, $detectedMime ?: 'application/octet-stream'];
    }
}
