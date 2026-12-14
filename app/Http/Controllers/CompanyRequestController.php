<?php

namespace App\Http\Controllers;

use App\Models\AppNotification;
use App\Models\CompanyRequest;
use App\Models\User;
use App\Services\FileResponseService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class CompanyRequestController extends Controller
{
    public function index(): View
    {
        $requests = CompanyRequest::where('requested_by', Auth::id())
            ->latest()
            ->paginate(10);

        return view('company_requests.index', compact('requests'));
    }

    public function create(): View
    {
        return view('company_requests.create');
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name'              => ['required', 'string', 'max:255'],
            'field'             => ['required', 'string', 'max:100'],
            'type'              => ['nullable', 'in:pemerintah,swasta,BUMN,NGO'],
            'legal_type'        => ['nullable', 'in:PT,CV,BUMN,Pemerintah,Yayasan,Lainnya'],
            'website_url'       => ['nullable', 'url:http,https', 'max:255'],
            'offer_letter_file' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:5120'],
            'job_description'   => ['nullable', 'string', 'max:2000'],
            'pic_name'          => ['nullable', 'string', 'max:150'],
            'pic_email'         => ['nullable', 'email', 'max:255'],
            'pic_phone'         => ['nullable', 'string', 'max:20'],
            'work_system'       => ['nullable', 'in:onsite,hybrid,remote'],
            'address'           => ['required', 'string', 'max:500'],
            'city'              => ['required', 'string', 'max:100'],
            'quota_estimate'    => ['nullable', 'integer', 'min:1', 'max:50'],
            'contact_person'    => ['nullable', 'string', 'max:150'],
        ], [
            'name.required'           => 'Nama instansi/perusahaan wajib diisi.',
            'field.required'          => 'Bidang usaha wajib diisi.',
            'address.required'        => 'Alamat instansi wajib diisi.',
            'city.required'           => 'Kota/kabupaten wajib diisi.',
            'website_url.url'         => 'URL website resmi instansi harus valid (contoh: https://perusahaan.co.id).',
            'offer_letter_file.mimes' => 'Surat penawaran / MoU harus berformat PDF, JPG, atau PNG.',
            'offer_letter_file.max'   => 'Ukuran berkas surat penawaran maksimal 5 MB.',
            'pic_email.email'         => 'Format email PIC tidak valid.',
        ]);

        $offerLetterPath = null;
        if ($request->hasFile('offer_letter_file')) {
            $offerLetterPath = $request->file('offer_letter_file')->store(
                'company_requests/' . Auth::id(),
                'local'
            );
        }

        $companyRequest = CompanyRequest::create([
            'requested_by'      => Auth::id(),
            'name'              => $validated['name'],
            'field'             => $validated['field'],
            'type'              => $validated['type'] ?? 'swasta',
            'legal_type'        => $validated['legal_type'] ?? null,
            'website_url'       => $validated['website_url'] ?? null,
            'offer_letter_file' => $offerLetterPath,
            'job_description'   => $validated['job_description'] ?? null,
            'pic_name'          => $validated['pic_name'] ?? null,
            'pic_email'         => $validated['pic_email'] ?? null,
            'pic_phone'         => $validated['pic_phone'] ?? null,
            'work_system'       => $validated['work_system'] ?? 'onsite',
            'address'           => $validated['address'],
            'city'              => $validated['city'],
            'quota_estimate'    => $validated['quota_estimate'] ?? 2,
            'contact_person'    => $validated['pic_name'] ?? ($validated['contact_person'] ?? null),
            'status'            => 'pending',
        ]);

        // Beri notifikasi ke semua koordinator
        User::where('role', 'koordinator')->pluck('id')->each(function ($coordId) use ($companyRequest) {
            AppNotification::notifyUser(
                $coordId,
                'Usulan Instansi Baru',
                Auth::user()->name . " mengusulkan instansi mitra baru: {$companyRequest->name}.",
                'info',
                route('admin.requests.index')
            );
        });

        return redirect()->route('company-requests.index')
            ->with('success', 'Usulan instansi mitra berhasil dikirim dan menunggu peninjauan Koordinator.');
    }

    /**
     * Unduh surat penawaran / MoU secara aman (hanya pengusul & koordinator).
     */
    public function downloadOfferLetter(CompanyRequest $companyRequest): mixed
    {
        $user = Auth::user();
        if (!$user || (!$user->isKoordinator() && (int) $companyRequest->requested_by !== (int) $user->id)) {
            abort(403, 'Anda tidak memiliki izin untuk mengunduh berkas ini.');
        }

        $path = $companyRequest->offer_letter_file;
        if (!$path) {
            abort(404, 'Berkas surat penawaran tidak ditemukan.');
        }

        $response = FileResponseService::streamFile($path, "Surat_Penawaran_{$companyRequest->id}");
        if (!$response) {
            abort(404, 'Berkas surat penawaran tidak ditemukan.');
        }

        return $response;
    }
}
