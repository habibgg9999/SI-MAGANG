@extends('layouts.app')

@section('title', 'Tinjau Pengajuan Mitra - Panel Koordinator')

@section('content')
<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-6 sm:py-8 space-y-6">

    <!-- 1. HEADER SECTION -->
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div class="min-w-0">
            <span class="text-[11px] font-semibold uppercase tracking-wider text-indigo-600">
                Koordinator Magang Program Studi
            </span>
            <h1 class="text-xl sm:text-2xl font-bold tracking-tight text-slate-900 leading-snug mt-1">
                Tinjau usulan mitra baru.
            </h1>
            <p class="text-sm text-slate-600 leading-relaxed max-w-2xl mt-1">
                Verifikasi mitra yang diajukan mandiri oleh mahasiswa sebelum masuk ke katalog resmi Radar Kuota.
            </p>
        </div>

        <div class="flex flex-wrap items-center gap-2.5 shrink-0">
            <a href="{{ route('admin.dashboard') }}"
               class="inline-flex items-center gap-1.5 px-3.5 h-10 rounded-xl bg-white hover:bg-slate-50 text-slate-700 text-xs font-semibold border border-slate-200/80 shadow-2xs transition-all whitespace-nowrap shrink-0">
                <span>Dashboard</span>
            </a>
            <a href="{{ route('admin.companies.index') }}"
               class="inline-flex items-center gap-1.5 px-4 h-10 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-semibold shadow-xs transition-all whitespace-nowrap shrink-0">
                <span>Kelola Mitra Resmi</span>
            </a>
        </div>
    </div>

    <!-- 2. STATUS FILTER TABS -->
    <div class="flex flex-wrap items-center gap-2">
        <a href="{{ route('admin.requests.index', ['status' => 'pending']) }}"
           class="inline-flex items-center gap-2 px-3.5 py-1.5 rounded-full text-xs font-semibold font-sans tabular-nums whitespace-nowrap transition-all {{ $status === 'pending' ? 'bg-indigo-50 text-indigo-700 ring-1 ring-inset ring-indigo-600/20' : 'bg-white text-slate-600 ring-1 ring-inset ring-slate-200 hover:bg-slate-50' }}">
            <span>Menunggu review</span>
            <span class="px-1.5 py-0.5 rounded-full text-[11px] font-semibold font-sans tabular-nums {{ $status === 'pending' ? 'bg-indigo-600 text-white' : 'bg-slate-200 text-slate-700' }}">
                {{ $countPending }}
            </span>
        </a>
        <a href="{{ route('admin.requests.index', ['status' => 'approved']) }}"
           class="inline-flex items-center gap-2 px-3.5 py-1.5 rounded-full text-xs font-semibold font-sans tabular-nums whitespace-nowrap transition-all {{ $status === 'approved' ? 'bg-emerald-50 text-emerald-700 ring-1 ring-inset ring-emerald-600/20' : 'bg-white text-slate-600 ring-1 ring-inset ring-slate-200 hover:bg-slate-50' }}">
            <span>Disetujui</span>
            <span class="px-1.5 py-0.5 rounded-full text-[11px] font-semibold font-sans tabular-nums {{ $status === 'approved' ? 'bg-emerald-600 text-white' : 'bg-slate-200 text-slate-700' }}">
                {{ $countApproved }}
            </span>
        </a>
        <a href="{{ route('admin.requests.index', ['status' => 'rejected']) }}"
           class="inline-flex items-center gap-2 px-3.5 py-1.5 rounded-full text-xs font-semibold font-sans tabular-nums whitespace-nowrap transition-all {{ $status === 'rejected' ? 'bg-rose-50 text-rose-700 ring-1 ring-inset ring-rose-600/20' : 'bg-white text-slate-600 ring-1 ring-inset ring-slate-200 hover:bg-slate-50' }}">
            <span>Ditolak</span>
            <span class="px-1.5 py-0.5 rounded-full text-[11px] font-semibold font-sans tabular-nums {{ $status === 'rejected' ? 'bg-rose-600 text-white' : 'bg-slate-200 text-slate-700' }}">
                {{ $countRejected }}
            </span>
        </a>
    </div>

    <!-- 3. REQUEST CARDS LIST -->
    <div class="space-y-4">
        @forelse($requests as $req)
            <div class="bg-white rounded-2xl border border-slate-200/80 p-6 shadow-[0_1px_2px_rgba(15,23,42,0.03),0_8px_20px_-6px_rgba(15,23,42,0.05)] space-y-4">
                <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-4 pb-4 border-b border-slate-100">
                    <div class="min-w-0 flex-1">
                        <div class="flex flex-wrap items-center gap-2">
                            <h2 class="text-base font-semibold text-slate-900 tracking-normal break-words">{{ $req->name }}</h2>
                            @if($req->legal_type)
                                <span class="px-2 py-0.5 rounded-md text-[11px] font-semibold uppercase bg-indigo-50 text-indigo-700 ring-1 ring-inset ring-indigo-600/20">
                                    {{ $req->legal_type }}
                                </span>
                            @endif
                            <span class="px-2 py-0.5 rounded-md text-[11px] font-semibold uppercase bg-slate-100 text-slate-700 ring-1 ring-inset ring-slate-200">
                                {{ $req->type ?? 'Swasta' }}
                            </span>
                            <span class="px-2 py-0.5 rounded-md text-[11px] font-semibold uppercase bg-sky-50 text-sky-700 ring-1 ring-inset ring-sky-600/20">
                                {{ ucfirst($req->work_system ?? 'onsite') }}
                            </span>
                            @if($req->status === 'pending')
                                <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-[11px] font-semibold bg-amber-50 text-amber-700 ring-1 ring-inset ring-amber-600/20">
                                    <span class="w-1.5 h-1.5 rounded-full bg-amber-500"></span>
                                    <span>Menunggu review</span>
                                </span>
                            @elseif($req->status === 'approved')
                                <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-[11px] font-semibold bg-emerald-50 text-emerald-700 ring-1 ring-inset ring-emerald-600/20">
                                    <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span>
                                    <span>Disetujui</span>
                                </span>
                            @else
                                <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-[11px] font-semibold bg-rose-50 text-rose-700 ring-1 ring-inset ring-rose-600/20">
                                    <span class="w-1.5 h-1.5 rounded-full bg-rose-500"></span>
                                    <span>Ditolak</span>
                                </span>
                            @endif
                        </div>
                        <div class="flex flex-wrap items-center gap-2 text-xs text-slate-500 mt-1.5 tabular-nums">
                            <span>{{ $req->city ?? 'Kota belum diisi' }}</span>
                            <span class="text-slate-300">&bull;</span>
                            <span>Bidang: {{ $req->field ?? 'Sistem informasi' }}</span>
                            <span class="text-slate-300">&bull;</span>
                            <span>Estimasi kuota: <strong class="font-semibold text-slate-800">{{ $req->quota_estimate ?? 2 }} mahasiswa</strong></span>
                            <span class="text-slate-300">&bull;</span>
                            <span>Diajukan: {{ $req->created_at->format('d M Y') }}</span>
                        </div>
                    </div>

                    <!-- Pengusul Info -->
                    <div class="bg-slate-50/70 rounded-xl px-3.5 py-2.5 border border-slate-200/70 flex items-center gap-3 min-w-0 shrink-0">
                        <div class="w-8 h-8 rounded-full bg-indigo-50 text-indigo-700 ring-1 ring-inset ring-indigo-600/20 font-bold text-xs flex items-center justify-center shrink-0">
                            {{ strtoupper(substr($req->requestedBy?->name ?? 'M', 0, 2)) }}
                        </div>
                        <div class="text-xs min-w-0">
                            <p class="font-semibold text-slate-800 break-words">{{ $req->requestedBy?->name ?? 'Mahasiswa' }}</p>
                            <p class="text-[11px] text-slate-500 tabular-nums font-mono">{{ $req->requestedBy?->nim ?? '-' }} <span class="font-sans">&bull; {{ $req->requestedBy?->prodi ?? 'Informatika' }}</span></p>
                        </div>
                    </div>
                </div>

                <!-- Detail PIC & Deskripsi -->
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4 text-xs">
                    <div class="min-w-0 space-y-1.5 bg-slate-50/70 p-4 rounded-xl border border-slate-200/70">
                        <span class="font-semibold text-slate-800 block">Kontak PIC, Website &amp; Alamat Instansi:</span>
                        <p class="text-slate-600 break-words">Alamat: <span class="text-slate-800 font-medium">{{ $req->address ?? '-' }}</span></p>
                        <p class="text-slate-600 break-words">PIC / Narahubung: <span class="text-slate-800 font-medium">{{ $req->pic_name ?: ($req->contact_person ?? '-') }}</span></p>
                        @if($req->pic_email)
                            <p class="text-slate-600 break-all">Email PIC: <span class="text-slate-800 font-medium">{{ $req->pic_email }}</span></p>
                        @endif
                        @if($req->pic_phone)
                            <p class="text-slate-600 tabular-nums">Telepon PIC: <span class="text-slate-800 font-medium font-sans tabular-nums">{{ $req->pic_phone }}</span></p>
                        @endif
                        @if($req->website_url && preg_match('#^https?://#i', (string) $req->website_url))
                            <p class="text-slate-600 break-all">Website: <a href="{{ $req->website_url }}" target="_blank" rel="noopener noreferrer" class="text-indigo-600 font-semibold hover:underline">{{ $req->website_url }}</a></p>
                        @endif
                    </div>

                    <div class="min-w-0 space-y-2 bg-slate-50/70 p-4 rounded-xl border border-slate-200/70 flex flex-col justify-between">
                        <div class="space-y-1 min-w-0">
                            <span class="font-semibold text-slate-800 block">Deskripsi Pekerjaan &amp; Rencana Magang:</span>
                            <p class="text-slate-600 leading-relaxed break-words">{{ $req->job_description ?: 'Tidak mencantumkan deskripsi pekerjaan tambahan.' }}</p>
                        </div>
                        @if($req->offer_letter_file)
                            <div class="pt-2 border-t border-slate-200/70">
                                <a href="{{ route('company-requests.offer-letter', $req) }}" target="_blank" rel="noopener noreferrer"
                                   class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-white border border-indigo-200 text-indigo-700 font-semibold text-[11px] hover:bg-indigo-50 transition-colors">
                                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/></svg>
                                    <span>Unduh Surat Penawaran / MoU</span>
                                </a>
                            </div>
                        @endif
                    </div>
                </div>

                @if($req->status === 'rejected' && $req->reject_reason)
                    <div class="p-3.5 rounded-xl bg-rose-50 ring-1 ring-inset ring-rose-600/20 text-xs text-rose-800">
                        <span class="font-bold">Alasan Penolakan Koordinator:</span>
                        <p class="mt-0.5">{{ $req->reject_reason }}</p>
                    </div>
                @endif

                @if($req->status === 'approved')
                    <div class="p-3.5 rounded-xl bg-emerald-50 ring-1 ring-inset ring-emerald-600/20 text-xs text-emerald-800 flex flex-wrap items-center justify-between gap-2">
                        <div>
                            <span class="font-bold">Usulan Telah Disetujui:</span>
                            <p class="mt-0.5 tabular-nums">Mitra ini telah aktif tercatat di katalog Radar Kuota dengan kuota {{ $req->quota_estimate ?? 2 }} mahasiswa.</p>
                        </div>
                        <span class="text-[11px] text-emerald-700 shrink-0 tabular-nums">Ditinjau: {{ $req->reviewed_at ? $req->reviewed_at->format('d/m/Y') : '-' }}</span>
                    </div>
                @endif

                <!-- Aksi Khusus Pending -->
                @if($req->status === 'pending')
                    <div class="flex items-center justify-end gap-2.5 pt-3 border-t border-slate-100">
                        <button type="button"
                                data-req-id="{{ $req->id }}"
                                data-req-name="{{ $req->name }}"
                                onclick="openRejectModal(this.dataset.reqId, this.dataset.reqName)"
                                class="px-4 py-2 bg-white hover:bg-rose-50 text-rose-600 text-xs font-semibold rounded-xl border border-rose-200 transition-colors">
                            Tolak usulan
                        </button>

                        <form action="{{ route('admin.requests.approve', $req) }}" method="POST" data-confirm="Setujui usulan instansi {{ $req->name }} ke katalog resmi?">
                            @csrf
                            <button type="submit"
                                    class="px-5 py-2 bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-semibold rounded-xl shadow-xs transition-colors">
                                Setujui &amp; Tambah ke Radar
                            </button>
                        </form>
                    </div>
                @endif
            </div>
        @empty
            <div class="bg-white rounded-2xl border border-slate-200/80 p-12 text-center text-slate-400">
                <p class="font-bold text-slate-700 text-sm">Tidak ada usulan mitra pada status ini</p>
                <p class="text-xs text-slate-400 mt-1">Gunakan filter tab di atas untuk memeriksa status lainnya.</p>
            </div>
        @endforelse
    </div>

    <div class="pt-2">
        {{ $requests->links() }}
    </div>

    <div class="flex flex-col sm:flex-row items-center justify-between gap-2 pt-2 text-xs text-slate-400">
        <div>Verifikasi Usulan Mitra &bull; SI-MAGANG</div>
        <div class="tabular-nums">{{ now()->translatedFormat('d M Y • H.i') }} WIB</div>
    </div>

</div>

<!-- REJECT MODAL -->
<div id="rejectModal" class="fixed inset-0 z-50 hidden bg-slate-950/60 backdrop-blur-xs flex items-center justify-center p-4">
    <div class="bg-white rounded-2xl max-w-md w-full shadow-2xl border border-slate-200 p-6 space-y-4">
        <div>
            <h3 class="text-base font-semibold tracking-normal text-slate-900">Tolak Usulan Mitra</h3>
            <p class="text-xs text-slate-500 mt-1">
                Berikan alasan penolakan untuk: <span id="modalCompanyName" class="font-bold text-slate-800"></span>
            </p>
        </div>

        <form id="rejectForm" method="POST" action="" class="space-y-4">
            @csrf
            <div>
                <label for="reject_reason" class="block text-xs font-semibold text-slate-700 mb-1.5">
                    Alasan penolakan *
                </label>
                <textarea id="reject_reason"
                          name="reject_reason"
                          rows="4"
                          required
                          minlength="3"
                          maxlength="500"
                          placeholder="Contoh: Belum memenuhi legalitas perusahaan atau tidak sesuai bidang prodi..."
                          class="w-full text-xs rounded-xl border border-slate-200 p-3 bg-slate-50/70 text-slate-900 focus:bg-white focus:border-rose-500 focus:ring-4 focus:ring-rose-500/15 focus:outline-none"></textarea>
            </div>

            <div class="flex items-center justify-end gap-2 pt-2 border-t border-slate-100">
                <button type="button"
                        onclick="closeRejectModal()"
                        class="px-4 py-2 bg-white border border-slate-200 hover:bg-slate-50 text-slate-700 text-xs font-semibold rounded-xl transition-colors">
                    Batal
                </button>
                <button type="submit"
                        class="px-4 py-2 bg-rose-600 hover:bg-rose-700 text-white text-xs font-semibold rounded-xl shadow-xs transition-colors">
                    Tolak usulan
                </button>
            </div>
        </form>
    </div>
</div>

@push('scripts')
<script>
    const rejectUrlBase = @json(url('/admin/requests'));
    function openRejectModal(requestId, companyName) {
        const modal = document.getElementById('rejectModal');
        const form = document.getElementById('rejectForm');
        form.action = `${rejectUrlBase}/${encodeURIComponent(requestId)}/reject`;
        document.getElementById('modalCompanyName').innerText = companyName;
        document.getElementById('reject_reason').value = '';
        modal.classList.remove('hidden');
    }

    function closeRejectModal() {
        document.getElementById('rejectModal').classList.add('hidden');
    }
</script>
@endpush
@endsection
