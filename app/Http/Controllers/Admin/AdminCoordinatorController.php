<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Company;
use App\Models\CompanyRequest;
use App\Models\Group;
use App\Models\GroupMember;
use App\Models\InternshipApplication;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AdminCoordinatorController extends Controller
{
    /**
     * Dashboard Utama Koordinator Magang Kampus.
     */
    public function dashboard(): View
    {
        // 1. STATISTIK UTAMA: Total mahasiswa vs mahasiswa yang sudah dapat tempat magang
        $totalStudents = User::where('role', 'mahasiswa')->count();

        // Mahasiswa yang tergabung dalam kelompok aktif berstatus 'diterima' atau 'selesai' pada suatu instansi
        $placedStudents = GroupMember::where('status', 'aktif')
            ->whereHas('user', fn ($q) => $q->where('role', 'mahasiswa'))
            ->whereHas('group', fn ($q) => $q->where('is_active', true))
            ->whereIn('group_id', function ($query) {
                $query->select('group_id')
                      ->from('internship_applications')
                      ->whereIn('status', ['diterima', 'selesai']);
            })
            ->distinct('user_id')
            ->count('user_id');

        $unplacedStudents = max(0, $totalStudents - $placedStudents);
        $placementPercentage = $totalStudents > 0 ? round(($placedStudents / $totalStudents) * 100, 1) : 0;

        // Total kelompok
        $totalGroups = Group::active()->count();
        $placedGroups = Group::active()->whereHas('applications', fn($q) => $q->whereIn('status', ['diterima', 'selesai']))->count();
        $pendingGroups = Group::active()->whereHas('applications', fn($q) => $q->where('status', 'menunggu'))->count();

        // 2. PERSEBARAN MAHASISWA PER INSTANSI
        $companyDistribution = Company::active()
            ->approved()
            ->withQuotaCounts()
            ->orderByDesc('accepted_members_count')
            ->get();

        // 3. DAFTAR KELOMPOK DENGAN PENGAJUAN MENGGANTUNG (> 14 hari berstatus 'menunggu')
        $hangingDeadline = Carbon::now()->subDays(14);
        $hangingApplications = InternshipApplication::where('status', 'menunggu')
            ->where('applied_at', '<', $hangingDeadline)
            ->with(['group.leader', 'group.activeMembers.user', 'company'])
            ->orderBy('applied_at', 'asc')
            ->get();

        // Jumlah usulan instansi yang pending review
        $pendingRequestsCount = CompanyRequest::pending()->count();

        // Permintaan pembatalan magang (baik menunggu respon instansi maupun setelah diterima)
        $cancelRequests = InternshipApplication::whereIn('status', ['menunggu', 'diterima'])
            ->whereNotNull('cancel_requested_at')
            ->with(['group.leader', 'company'])
            ->latest('cancel_requested_at')
            ->get();

        // LOA diterima yang menunggu verifikasi Koordinator & pembuatan akun Mentor
        $pendingLoas = InternshipApplication::whereNotNull('loa_file')
            ->whereNull('mentor_id')
            ->where(function ($q) {
                $q->where('status', 'menunggu')
                  ->orWhere(function ($q2) {
                      $q2->where('status', 'diterima')
                         ->where('notes', 'like', '%[MENTOR_DATA]%');
                  });
            })
            ->with(['group.leader', 'company'])
            ->latest('loa_uploaded_at')
            ->get();

        // Berkas kelompok (ketua) atau mahasiswa individu yang benar-benar sudah diajukan (status = submitted)
        $pendingDocuments = \App\Models\InitialStudentDocument::with([
                'user.activeGroups.activeMembers.user.initialDocument',
                'user.activeGroups.latestApplication.company',
                'application.company',
            ])
            ->where('status', \App\Models\InitialStudentDocument::STATUS_SUBMITTED)
            ->latest()
            ->get()
            ->filter(function ($doc) {
                $group = $doc->user?->activeGroups?->first();
                return !$group || (int) $group->leader_id === (int) $doc->user_id;
            })
            ->values();

        return view('admin.dashboard', compact(
            'totalStudents',
            'placedStudents',
            'unplacedStudents',
            'placementPercentage',
            'totalGroups',
            'placedGroups',
            'pendingGroups',
            'companyDistribution',
            'hangingApplications',
            'pendingDocuments',
            'pendingRequestsCount',
            'cancelRequests',
            'pendingLoas'
        ));
    }

    /**
     * Halaman review usulan instansi baru dari mahasiswa (company_requests).
     */
    public function reviewRequests(Request $request): View
    {
        $status = $request->query('status', 'pending');

        $query = CompanyRequest::query()->with(['requestedBy', 'reviewedBy'])->latest();

        if (in_array($status, ['pending', 'approved', 'rejected'])) {
            $query->where('status', $status);
        }

        $requests = $query->paginate(10)->withQueryString();

        $countPending = CompanyRequest::pending()->count();
        $countApproved = CompanyRequest::approved()->count();
        $countRejected = CompanyRequest::rejected()->count();

        return view('admin.requests', compact(
            'requests',
            'status',
            'countPending',
            'countApproved',
            'countRejected'
        ));
    }

    /**
     * Setujui usulan instansi mahasiswa & otomatis jadikan Instansi resmi di katalog.
     */
    public function approveRequest(CompanyRequest $companyRequest): RedirectResponse
    {
        $approved = DB::transaction(function () use ($companyRequest) {
            $lockedRequest = CompanyRequest::where('id', $companyRequest->id)->lockForUpdate()->firstOrFail();

            if ($lockedRequest->status !== 'pending') {
                return 'already_reviewed';
            }

            if (Company::whereRaw('LOWER(name) = ?', [mb_strtolower(trim($lockedRequest->name))])->exists()) {
                return 'duplicate_company';
            }

            $lockedRequest->update([
                'status'      => 'approved',
                'reviewed_by' => Auth::id(),
                'reviewed_at' => now(),
            ]);

            // Otomatis masukkan ke katalog companies aktif
            Company::create([
                'name'           => $lockedRequest->name,
                'address'        => $lockedRequest->address,
                'type'           => $lockedRequest->type ?? 'swasta',
                'field'          => $lockedRequest->field,
                'city'           => $lockedRequest->city,
                'work_system'    => $lockedRequest->work_system ?? 'onsite',
                'quota'          => $lockedRequest->quota_estimate ?? 2,
                'contact_person' => $lockedRequest->pic_name ?: $lockedRequest->contact_person,
                'contact_phone'  => $lockedRequest->pic_phone,
                'is_active'      => true,
                'is_approved'    => true,
                'requested_by'   => $lockedRequest->requested_by,
            ]);

            return 'ok';
        }, 5);

        if ($approved === 'already_reviewed') {
            return back()->with('error', 'Usulan instansi ini sudah pernah ditinjau sebelumnya.');
        }

        if ($approved === 'duplicate_company') {
            return back()->with('error', "Instansi dengan nama '{$companyRequest->name}' sudah terdaftar di katalog instansi.");
        }

        \App\Models\AdminAuditLog::record(
            'company_request.approved',
            "Menyetujui usulan instansi '{$companyRequest->name}' dan memasukkannya ke katalog resmi.",
            $companyRequest
        );

        if ($companyRequest->requested_by) {
            \App\Models\AppNotification::notifyUser(
                (int) $companyRequest->requested_by,
                'Usulan Instansi Mitra Disetujui',
                "Usulan instansi '{$companyRequest->name}' telah disetujui Koordinator dan kini tersedia di Radar Kuota.",
                'success',
                route('companies.index')
            );
        }

        return back()->with('success', "Usulan instansi '{$companyRequest->name}' berhasil disetujui dan telah masuk ke katalog instansi aktif!");
    }

    /**
     * Tolak usulan instansi mahasiswa dengan input alasan penolakan.
     */
    public function rejectRequest(Request $request, CompanyRequest $companyRequest): RedirectResponse
    {
        $validated = $request->validate([
            'reject_reason' => ['required', 'string', 'min:3', 'max:500'],
        ], [
            'reject_reason.required' => 'Alasan penolakan wajib diisi.',
            'reject_reason.min' => 'Alasan penolakan minimal 3 karakter.',
        ]);

        $rejected = DB::transaction(function () use ($companyRequest, $validated) {
            $lockedRequest = CompanyRequest::where('id', $companyRequest->id)->lockForUpdate()->firstOrFail();
            if ($lockedRequest->status !== 'pending') {
                return false;
            }

            $lockedRequest->update([
                'status'        => 'rejected',
                'reject_reason' => $validated['reject_reason'],
                'reviewed_by'   => Auth::id(),
                'reviewed_at'   => now(),
            ]);

            return true;
        }, 5);

        if (!$rejected) {
            return back()->with('error', 'Usulan instansi ini sudah pernah ditinjau sebelumnya.');
        }

        \App\Models\AdminAuditLog::record(
            'company_request.rejected',
            "Menolak usulan instansi '{$companyRequest->name}'.",
            $companyRequest,
            ['reason' => $validated['reject_reason']]
        );

        if ($companyRequest->requested_by) {
            \App\Models\AppNotification::notifyUser(
                (int) $companyRequest->requested_by,
                'Usulan Instansi Mitra Ditolak',
                "Usulan instansi '{$companyRequest->name}' ditolak Koordinator. Alasan: {$validated['reject_reason']}",
                'warning',
                route('company-requests.index')
            );
        }

        return back()->with('success', "Usulan instansi '{$companyRequest->name}' ditolak. Alasan telah dicatat dan dapat dilihat mahasiswa.");
    }

    /**
     * Ekspor rekap distribusi mahasiswa ke format CSV.
     */
    public function exportCsv(): StreamedResponse
    {
        $filename = 'rekap_distribusi_magang_' . date('Y-m-d_His') . '.csv';

        // Ambil seluruh mahasiswa beserta kelompok dan status pengajuan magang mereka
        $students = User::where('role', 'mahasiswa')
            ->with([
                'activeGroups.latestApplication.company',
                'activeGroups.leader',
            ])
            ->orderBy('nim')
            ->get();

        $headers = [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => "attachment; filename=\"{$filename}\"",
            'Pragma' => 'no-cache',
            'Cache-Control' => 'must-revalidate, post-check=0, pre-check=0',
            'Expires' => '0',
        ];

        $callback = function () use ($students) {
            $handle = fopen('php://output', 'w');

            // Tambahkan UTF-8 BOM untuk kompatibilitas Microsoft Excel Windows
            fprintf($handle, chr(0xEF).chr(0xBB).chr(0xBF));

            // Baris Header CSV
            fputcsv($handle, [
                'No',
                'NIM',
                'Nama Mahasiswa',
                'Email',
                'Nomor Telepon',
                'Program Studi',
                'Angkatan',
                'Status Kelompok',
                'Nama Kelompok',
                'Peran Kelompok',
                'Nama Instansi Magang',
                'Tipe Instansi',
                'Kota Instansi',
                'Status Magang',
                'Tanggal Diajukan/Diterima',
            ], ';');

            $no = 1;
            foreach ($students as $mhs) {
                $group = $mhs->activeGroups->first();
                $application = $group ? $group->latestApplication : null;
                $company = $application ? $application->company : null;

                $statusMagang = 'Belum Mendaftar';
                $tglMagang = '-';

                if ($application) {
                    $statusMagang = strtoupper($application->status);
                    $tglMagang = $application->responded_at 
                        ? $application->responded_at->format('d/m/Y') 
                        : ($application->applied_at ? $application->applied_at->format('d/m/Y') : '-');
                }

                $peranKelompok = '-';
                if ($group) {
                    $peranKelompok = $group->leader_id === $mhs->id ? 'Ketua Kelompok' : 'Anggota';
                }

                fputcsv($handle, \App\Helpers\ExportSanitizer::row([
                    $no++,
                    $mhs->nim ?? '-',
                    $mhs->name,
                    $mhs->email,
                    $mhs->phone ?? '-',
                    $mhs->prodi ?? '-',
                    $mhs->angkatan ?? '-',
                    $group ? 'Tergabung' : 'Belum Ada Kelompok',
                    $group ? $group->name : '-',
                    $peranKelompok,
                    $company ? $company->name : '-',
                    $company ? strtoupper($company->type) : '-',
                    $company ? $company->city : '-',
                    $statusMagang,
                    $tglMagang,
                ]), ';');
            }

            fclose($handle);
        };

        return response()->stream($callback, 200, $headers);
    }
}
