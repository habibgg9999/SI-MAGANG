<?php

namespace App\Http\Controllers;

use App\Models\AppNotification;
use App\Models\CompanyRequest;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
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
            'name'           => ['required', 'string', 'max:255'],
            'field'          => ['required', 'string', 'max:100'],
            'type'           => ['nullable', 'in:pemerintah,swasta,BUMN,NGO'],
            'address'        => ['required', 'string', 'max:500'],
            'city'           => ['required', 'string', 'max:100'],
            'quota_estimate' => ['nullable', 'integer', 'min:1', 'max:50'],
            'contact_person' => ['nullable', 'string', 'max:150'],
        ], [
            'name.required'    => 'Nama instansi/perusahaan wajib diisi.',
            'field.required'   => 'Bidang usaha wajib diisi.',
            'address.required' => 'Alamat instansi wajib diisi.',
            'city.required'    => 'Kota/kabupaten wajib diisi.',
        ]);

        $companyRequest = CompanyRequest::create([
            'requested_by'   => Auth::id(),
            'name'           => $validated['name'],
            'field'          => $validated['field'],
            'type'           => $validated['type'] ?? 'swasta',
            'address'        => $validated['address'],
            'city'           => $validated['city'],
            'quota_estimate' => $validated['quota_estimate'] ?? 2,
            'contact_person' => $validated['contact_person'] ?? null,
            'status'         => 'pending',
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
}
