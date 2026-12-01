@extends('layouts.app')

@section('title', 'Detail Kelompok - ' . $group->name)

@section('content')
<div class="px-6 sm:px-8 pt-6 space-y-6 max-w-7xl">

    @php
        $activeMembersCount = $group->activeMembers->count();
        $isFull = $group->isFull();
        $isOpen = $group->is_open && !$isFull;
        $latestApp = $group->latestApplication;
    @endphp

    <!-- 1. HEADER SECTION -->
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
            <span class="text-[11px] font-extrabold uppercase tracking-wider text-indigo-600">
                Detail Kelompok
            </span>
            <h1 class="text-2xl sm:text-3xl font-extrabold text-slate-900 tracking-tight mt-1">
                Bersama menuju satu tujuan.
            </h1>
            <p class="text-xs sm:text-sm text-slate-500 font-medium mt-1">
                Kelola anggota, pantau status pengajuan mitra, dan akses ruang diskusi kelompok.
            </p>
        </div>

        <div class="flex items-center gap-2.5 shrink-0">
            <a href="{{ route('forum.index') }}" 
               class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-white hover:bg-slate-50 text-slate-700 text-xs font-bold border border-slate-200/90 shadow-2xs transition-all">
                <svg class="w-4 h-4 text-indigo-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 12h.01M12 12h.01M16 12h.01M21 12c0 4.418-4.03 8-9 8a9.863 9.863 0 01-4.255-.949L3 20l1.395-3.72C3.512 15.042 3 13.574 3 12c0-4.418 4.03-8 9-8s9 3.582 9 8z" />
                </svg>
                <span>Buka Forum Tim</span>
            </a>

            @if($isLeader && !$isFull)
                <button type="button" 
                        onclick="document.getElementById('inviteMemberSection')?.scrollIntoView({ behavior: 'smooth' })"
                        class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-[#4338ca] hover:bg-[#3730a3] text-white text-xs font-bold shadow-sm transition-all">
                    <span>+ Undang Anggota</span>
                </button>
            @endif
        </div>
    </div>

    <!-- 2. KELOMPOK HERO CARD -->
    <div class="bg-white rounded-2xl border border-slate-200/80 p-6 shadow-sm flex flex-col lg:flex-row lg:items-center justify-between gap-6">
        <div class="flex items-start sm:items-center gap-4">
            <div class="w-14 h-14 rounded-2xl bg-indigo-50 text-indigo-700 font-extrabold text-xl flex items-center justify-center shrink-0">
                {{ strtoupper(substr($group->name, 0, 1) . substr(strstr($group->name, ' ') ?: ' ', 1, 1)) }}
            </div>
            <div>
                <div class="flex flex-wrap items-center gap-2.5">
                    <h2 class="text-xl sm:text-2xl font-extrabold text-slate-900 tracking-tight">
                        {{ $group->name }}
                    </h2>
                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-indigo-50 text-indigo-700 border border-indigo-200">
                        {{ $isLeader ? 'Ketua Kelompok' : ($isMember ? 'Anggota Tim' : 'Kelompok Mahasiswa') }}
                    </span>
                </div>
                <div class="flex flex-wrap items-center gap-2 text-xs text-slate-500 mt-1">
                    <span>{{ $group->description ?? 'IF-07 • Informatika' }}</span>
                    <span>•</span>
                    <span>Ketua: <strong class="text-slate-800">{{ $group->leader->name }}</strong></span>
                    <span>•</span>
                    <span>Kapasitas: <strong class="text-slate-800">{{ $activeMembersCount }}/{{ $group->max_members }} Mahasiswa</strong></span>
                </div>
            </div>
        </div>

        <div class="flex flex-wrap items-center gap-4 border-t lg:border-t-0 pt-4 lg:pt-0 border-slate-100">
            @if($latestApp)
                <div class="text-left lg:text-right">
                    <span class="text-[11px] text-slate-400 block font-medium">Status Pengajuan Mitra</span>
                    @if($latestApp->status === 'diterima')
                        <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-semibold bg-emerald-50 text-emerald-700 border border-emerald-200 mt-1">
                            <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span>
                            <span>Diterima Mitra</span>
                        </span>
                    @elseif($latestApp->status === 'ditolak')
                        <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-semibold bg-rose-50 text-rose-700 border border-rose-200 mt-1">
                            <span class="w-1.5 h-1.5 rounded-full bg-rose-500"></span>
                            <span>Pengajuan Ditolak</span>
                        </span>
                    @else
                        <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-semibold bg-amber-50 text-amber-700 border border-amber-200 mt-1">
                            <span class="w-1.5 h-1.5 rounded-full bg-amber-500"></span>
                            <span>Menunggu verifikasi</span>
                        </span>
                    @endif
                    <span class="text-[11px] text-slate-400 block mt-0.5">
                        Diajukan {{ $latestApp->applied_at ? $latestApp->applied_at->translatedFormat('d M Y') : '-' }}
                    </span>
                </div>
            @else
                <div class="text-left lg:text-right">
                    <span class="text-[11px] text-slate-400 block font-medium">Status Pengajuan Mitra</span>
                    <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-semibold bg-slate-100 text-slate-600 border border-slate-200 mt-1">
                        Belum Mengajukan Mitra
                    </span>
                </div>
            @endif
        </div>
    </div>

    <!-- 3. TWO COLUMNS LAYOUT -->
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">

        <!-- KIRI: DAFTAR ANGGOTA & PENGAJUAN (8 cols) -->
        <div class="lg:col-span-8 space-y-6">

            <!-- Card 2: Dokumen Kelompok -->
            <div class="bg-white rounded-2xl border border-slate-200/80 p-6 shadow-sm space-y-4">
                <div class="flex items-center justify-between gap-2">
                    <h3 class="font-bold text-slate-900 text-base">Dokumen pengajuan</h3>
                    <a href="{{ route('documents.upload') }}" class="text-xs font-bold text-indigo-600 hover:text-indigo-800 transition-colors">
                        Upload / Kelola Berkas →
                    </a>
                </div>

                @php
                    $doc = \App\Models\InitialStudentDocument::where('user_id', $group->leader_id)->latest()->first();
                    $hasProposal = !empty($doc?->proposal_file);
                    $hasTuLetter = !empty($doc?->tu_letter_path);
                    $hasIntro = !empty($doc?->introduction_letter_path);
                    $hasCv = !empty($doc?->cv_file);
                @endphp

                <div class="space-y-3">
                    <div class="p-3 rounded-xl bg-slate-50 border border-slate-100 flex items-center justify-between gap-3 text-xs">
                        <div class="flex items-center gap-2.5">
                            <span class="text-rose-500 font-bold text-xs">PDF</span>
                            <div>
                                <h5 class="font-bold text-slate-900">Proposal Magang</h5>
                                <p class="text-[10px] text-slate-400">{{ $hasProposal ? 'Berkas sudah diunggah' : 'Wajib diunggah' }}</p>
                            </div>
                        </div>
                        <span class="text-[11px] font-semibold {{ $hasProposal ? 'text-emerald-600' : 'text-amber-600' }}">
                            {{ $hasProposal ? 'Siap' : 'Belum diupload' }}
                        </span>
                    </div>

                    <div class="p-3 rounded-xl bg-slate-50 border border-slate-100 flex items-center justify-between gap-3 text-xs">
                        <div class="flex items-center gap-2.5">
                            <span class="text-rose-500 font-bold text-xs">PDF</span>
                            <div>
                                <h5 class="font-bold text-slate-900">Surat Pengantar TU &rarr; CDC</h5>
                                <p class="text-[10px] text-slate-400">{{ $hasTuLetter ? 'Sudah dibuat TU' : 'Menunggu Admin TU' }}</p>
                            </div>
                        </div>
                        @if($hasTuLetter)
                            <a href="{{ route('tu.documents.download-cdc-letter', $doc) }}" class="text-[11px] font-bold text-indigo-600 hover:underline">Unduh</a>
                        @else
                            <span class="text-[11px] font-semibold text-slate-400">Belum tersedia</span>
                        @endif
                    </div>

                    <div class="p-3 rounded-xl bg-slate-50 border border-slate-100 flex items-center justify-between gap-3 text-xs">
                        <div class="flex items-center gap-2.5">
                            <span class="text-rose-500 font-bold text-xs">PDF</span>
                            <div>
                                <h5 class="font-bold text-slate-900">Surat Permohonan CDC</h5>
                                <p class="text-[10px] text-slate-400">{{ $hasIntro ? 'Sudah diterbitkan CDC' : 'Menunggu persetujuan CDC' }}</p>
                            </div>
                        </div>
                        @if($hasIntro)
                            <a href="{{ route('documents.letter.download', $doc) }}" class="text-[11px] font-bold text-emerald-600 hover:underline">Unduh</a>
                        @else
                            <span class="text-[11px] font-semibold text-slate-400">Belum tersedia</span>
                        @endif
                    </div>

                    <div class="p-3 rounded-xl bg-slate-50 border border-slate-100 flex items-center justify-between gap-3 text-xs">
                        <div class="flex items-center gap-2.5">
                            <span class="text-indigo-500 font-bold text-xs">DOC</span>
                            <div>
                                <h5 class="font-bold text-slate-900">Curriculum Vitae (CV)</h5>
                                <p class="text-[10px] text-slate-400">{{ $hasCv ? 'Berkas sudah diunggah' : 'Belum diunggah' }}</p>
                            </div>
                        </div>
                        <span class="text-[11px] font-semibold {{ $hasCv ? 'text-emerald-600' : 'text-amber-600' }}">
                            {{ $hasCv ? 'Siap' : 'Belum diupload' }}
                        </span>
                    </div>
                </div>

                @if($isLeader && $latestApp && in_array($latestApp->status, ['menunggu', 'diterima']))
                    <div class="pt-2 border-t border-slate-100">
                        <a href="{{ route('applications.loa.form', $latestApp) }}"
                           class="w-full py-2.5 px-4 rounded-xl bg-[#4338ca] hover:bg-[#3730a3] text-white text-xs font-bold text-center block transition-colors">
                            Upload Hasil Instansi (LOA / Bukti Penolakan) &rarr;
                        </a>
                    </div>
                @endif

                <p class="text-[11px] text-slate-400 pt-2 border-t border-slate-100">
                    Berkas dikunci otomatis selama proses verifikasi Koordinator, Admin TU, dan CDC.
                </p>
            </div>

            <!-- Card 3: Informasi Penting -->
            <div class="bg-indigo-50/70 border border-indigo-100 rounded-2xl p-5 space-y-2">
                <div class="flex items-center gap-2 text-indigo-700 text-xs font-bold">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" /></svg>
                    <span>Ketentuan Verifikasi</span>
                </div>
                <p class="text-xs text-slate-600 leading-relaxed">
                    Pengajuan magang hanya dapat disetujui jika seluruh anggota kelompok telah melengkapi biodata dan kuota mitra masih mencukupi.
                </p>
            </div>

        </div>

    </div>

    <!-- 4. FOOTER -->
    <div class="flex flex-col sm:flex-row items-center justify-between gap-2 pt-4 text-xs text-slate-400 font-normal">
        <div>Data contoh • Nama, kuota, dan status bersifat ilustratif.</div>
        <div>14 Nov 2026 • 09.00 WIB</div>
    </div>

</div>

<!-- MODAL UPDATE STATUS PENGAJUAN -->
<div id="updateStatusModal" class="fixed inset-0 z-50 hidden bg-slate-900/60 backdrop-blur-xs flex items-center justify-center p-4">
    <div class="bg-white rounded-2xl p-6 max-w-lg w-full shadow-2xl border border-slate-200 space-y-4">
        <div class="flex items-center justify-between border-b border-slate-100 pb-3">
            <div>
                <h3 class="text-base font-bold text-slate-900">Perbarui Status Pengajuan Magang</h3>
                <p id="modalCompanyName" class="text-xs text-slate-500 mt-0.5">Instansi</p>
            </div>
            <button type="button" onclick="closeUpdateStatusModal()" class="text-slate-400 hover:text-slate-600">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
            </button>
        </div>

        <form id="updateStatusForm" method="POST" action="" class="space-y-4">
            @csrf
            @method('PATCH')

            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1.5">Pilih Status Baru *</label>
                <div class="grid grid-cols-3 gap-2 text-xs">
                    <label class="cursor-pointer border border-slate-200 rounded-xl p-3 text-center has-checked:border-emerald-500 has-checked:bg-emerald-50 transition-colors">
                        <input type="radio" name="status" value="diterima" required class="sr-only">
                        <span class="block font-bold text-emerald-700">DITERIMA</span>
                        <span class="block text-[10px] text-slate-500 mt-0.5">Disetujui</span>
                    </label>
                    <label class="cursor-pointer border border-slate-200 rounded-xl p-3 text-center has-checked:border-rose-500 has-checked:bg-rose-50 transition-colors">
                        <input type="radio" name="status" value="ditolak" class="sr-only">
                        <span class="block font-bold text-rose-700">DITOLAK</span>
                        <span class="block text-[10px] text-slate-500 mt-0.5">Penuh/batal</span>
                    </label>
                    <label class="cursor-pointer border border-slate-200 rounded-xl p-3 text-center has-checked:border-slate-500 has-checked:bg-slate-100 transition-colors">
                        <input type="radio" name="status" value="dibatalkan" class="sr-only">
                        <span class="block font-bold text-slate-700">BATAL</span>
                        <span class="block text-[10px] text-slate-500 mt-0.5">Mandiri</span>
                    </label>
                </div>
            </div>

            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1.5">Alasan / Catatan Perubahan *</label>
                <textarea name="reason" rows="3" required placeholder="Catatan perubahan status pengajuan..." class="w-full text-xs bg-slate-50 border border-slate-200 rounded-xl p-3 text-slate-800 focus:bg-white focus:outline-hidden focus:ring-2 focus:ring-indigo-500"></textarea>
            </div>

            <div class="flex items-center justify-end gap-2 pt-2 border-t border-slate-100">
                <button type="button" onclick="closeUpdateStatusModal()" class="px-4 py-2 rounded-xl text-xs font-semibold text-slate-600 hover:bg-slate-100">
                    Batal
                </button>
                <button type="submit" class="px-5 py-2 bg-[#4338ca] hover:bg-[#3730a3] text-white font-bold text-xs rounded-xl shadow-xs transition-colors">
                    Simpan Perubahan
                </button>
            </div>
        </form>
    </div>
</div>

@push('scripts')
<script>
    function openUpdateStatusModal(appId, companyName) {
        const form = document.getElementById('updateStatusForm');
        form.action = `/applications/${appId}/status`;
        document.getElementById('modalCompanyName').textContent = 'Instansi: ' + companyName;
        document.getElementById('updateStatusModal').classList.remove('hidden');
    }

    function closeUpdateStatusModal() {
        document.getElementById('updateStatusModal').classList.add('hidden');
    }
</script>
@endpush
@endsection
