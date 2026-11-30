<?php

namespace App\Services;

use chillerlan\QRCode\QRCode;
use chillerlan\QRCode\QROptions;
use chillerlan\QRCode\Common\EccLevel;
use chillerlan\QRCode\Output\QRMarkupSVG;

/**
 * QrCodeService — Generate QR Code sebagai SVG Base64
 * Menggunakan chillerlan/php-qrcode v6.x (tidak butuh ext-gd / Imagick).
 */
class QrCodeService
{
    /**
     * Hasilkan QR Code SVG ter-encode Base64.
     * Gunakan di Blade PDF:
     *   <img src="data:image/svg+xml;base64,{{ $qrCode }}" width="95" height="95">
     */
    public static function svgBase64(string $data, int $size = 95): string
    {
        try {
            $options = new QROptions([
                'outputInterface' => QRMarkupSVG::class,
                'eccLevel'        => EccLevel::H,
                'outputBase64'    => false,   // kita encode manual
                'addQuietzone'    => true,
                'quietzoneSize'   => 2,
            ]);

            $svg = (new QRCode($options))->render($data);
            return base64_encode($svg);
        } catch (\Throwable $e) {
            // Fallback aman: data URI kosong transparan 1×1
            \Illuminate\Support\Facades\Log::warning('QrCodeService fallback: ' . $e->getMessage());
            // 1×1 transparan SVG
            return base64_encode('<svg xmlns="http://www.w3.org/2000/svg" width="' . $size . '" height="' . $size . '"><rect width="100%" height="100%" fill="#eee"/><text x="50%" y="50%" font-size="8" text-anchor="middle" fill="#999">QR</text></svg>');
        }
    }

    /**
     * Kembalikan tag <img> siap pakai untuk template PDF Blade.
     */
    public static function imgTag(string $data, int $size = 95, string $style = ''): string
    {
        $b64 = self::svgBase64($data, $size);
        $styleAttr = $style ? " style=\"{$style}\"" : '';
        return "<img src=\"data:image/svg+xml;base64,{$b64}\" width=\"{$size}\" height=\"{$size}\" alt=\"QR Verifikasi\"{$styleAttr}>";
    }
}
