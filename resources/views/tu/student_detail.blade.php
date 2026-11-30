@extends('layouts.app')
@section('title', 'Detail Mahasiswa – TU SIMAGANG')

@section('content')
<div style="background:#F8FAF6; min-height:100vh;" class="px-4 py-8">
<div class="max-w-5xl mx-auto space-y-6">

    {{-- Header --}}
    <div class="flex items-center gap-4">
        <a href="{{ route('tu.students') }}"
           class="flex items-center gap-2 px-4 py-2 rounded-full text-sm font-bold border transition hover:opacity-80"
           style="border-color:#0E3D32; color:#0E3D32;">
            ← Kembali
        </a>
        <div>
            <h1 class="text-xl font-black" style="color:#0E3D32;">Detail Mahasiswa</h1>
            <p class="text-xs text-slate-500">{{ $user->name }}</p>
        </div>
    </div>

    {{-- Profil & Akademik --}}
    <div class="grid grid-cols-1 md:grid-cols-3 gap-5">

        {{-- Profil Card --}}
        <div class="rounded-3xl p-6 shadow-sm md:col-span-1" style="background:white; border:1px solid #EAF2EC;">
            <div class="flex flex-col items-center text-center">
                <div class="w-20 h-20 rounded-full flex items-center justify-center text-3xl font-black text-white mb-4"
                     style="background:#0E3D32;">
                    {{ strtoupper(substr($user->name, 0, 1)) }}
                </div>
                <h2 class="font-black text-slate-900 text-base">{{ $user->name }}</h2>
                <p class="text-xs text-slate-500 mt-0.5">{{ $user->email }}</p>
                <div class="mt-3 w-full space-y-2 text-left">
                    <div class="flex justify-between text-xs">
                        <span class="text-slate-400 font-semibold">NIM</span>
                        <span class="font-bold text-slate-800 font-mono">{{ $user->nim ?? '-' }}</span>
                    </div>
                    <div class="flex justify-between text-xs">
                        <span class="text-slate-400 font-semibold">Prodi</span>
                        <span class="font-bold text-slate-800">{{ $user->prodi ?? '-' }}</span>
                    </div>
                    <div class="flex justify-between text-xs">
                        <span class="text-slate-400 font-semibold">Angkatan</span>
                        <span class="font-bold text-slate-800">{{ $user->angkatan ?? '-' }}</span>
                    </div>
                    <div class="flex justify-between text-xs">
                        <span class="text-slate-400 font-semibold">Semester</span>
                        <span class="font-bold text-slate-800">{{ $user->semester ?? '-' }}</span>
                    </div>
                    <div class="flex justify-between text-xs">
                        <span class="text-slate-400 font-semibold">SKS Lulus</span>
                        <span class="font-bold text-slate-800">{{ $user->sks_lulus ?? '-' }}</span>
                    </div>
                    <div class="flex justify-between text-xs">
                        <span class="text-slate-400 font-semibold">IPK</span>
                        <span class="font-bold text-slate-800">{{ number_format($user->ipk ?? 0, 2) }}</span>
                    </div>
                    <div class="flex justify-between text-xs">
                        <span class="text-slate-400 font-semibold">Total Logbook</span>
                        <span class="font-bold text-slate-800">{{ $logbookCount }} entri</span>
                    </div>
                </div>
            </div>
        </div>

        {{-- Status & Dokumen --}}
        <div class="md:col-span-2 space-y-5">

            {{-- Timeline Status Dokumen --}}
            <div class="rounded-3xl p-6 shadow-sm" style="background:white; border:1px solid #EAF2EC;">
                <h3 class="font-black text-sm mb-4" style="color:#0E3D32;">📄 Status Dokumen Persyaratan</h3>
                @php $doc = $user->initialDocument; @endphp
                @if($doc)
                <div class="space-y-3">
                    @php
                        $steps = [
                            ['status' => 'draft', 'label' => 'Draft', 'icon' => '📝', 'desc' => 'Dokumen sedang disiapkan'],
                            ['status' => 'submitted', 'label' => 'Submitted', 'icon' => '📤', 'desc' => 'Menunggu verifikasi koordinator'],
                            ['status' => 'verified_koordinator', 'label' => 'Terverifikasi Koordinator', 'icon' => '✅', 'desc' => 'Siap diteruskan ke CDC'],
                            ['status' => 'approved_cdc', 'label' => 'Disetujui CDC', 'icon' => '🎉', 'desc' => 'Surat pengantar diterbitkan'],
                        ];
                        $currentIdx = match($doc->status) {
                            'draft' => 0, 'submitted' => 1, 'verified_koordinator' => 2, 'approved_cdc' => 3, 'rejected' => -1, default => -1
                        };
                    @endphp

                    @if($doc->status === 'rejected')
                        <div class="flex items-center gap-3 p-3 rounded-2xl bg-rose-50 border border-rose-100">
                            <span class="text-xl">❌</span>
                            <div>
                                <p class="font-bold text-rose-700 text-sm">Dokumen Ditolak</p>
                                <p class="text-xs text-rose-500">Mahasiswa perlu mengupload ulang dokumen</p>
                            </div>
                        </div>
                    @else
                        @foreach($steps as $si => $step)
                        @php $done = $si <= $currentIdx; $active = $si === $currentIdx; @endphp
                        <div class="flex items-center gap-3 p-3 rounded-2xl transition {{ $done ? 'bg-emerald-50 border border-emerald-100' : 'bg-slate-50 border border-slate-100' }}">
                            <span class="text-xl">{{ $step['icon'] }}</span>
                            <div class="flex-1">
                                <p class="font-bold text-sm {{ $done ? 'text-emerald-700' : 'text-slate-400' }}">{{ $step['label'] }}</p>
                                <p class="text-xs {{ $done ? 'text-emerald-500' : 'text-slate-400' }}">{{ $step['desc'] }}</p>
                            </div>
                            @if($done)
                                <svg class="w-5 h-5 text-emerald-500" fill="currentColor" viewBox="0 0 20 20">
                                    <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"/>
                                </svg>
                            @endif
                        </div>
                        @endforeach
                    @endif

                    {{-- Kelengkapan Berkas --}}
                    <div class="mt-3 grid grid-cols-2 gap-2 text-xs">
                        @foreach([
                            ['label' => 'KRS', 'value' => $doc->krs_file],
                            ['label' => 'CV', 'value' => $doc->cv_file],
                            ['label' => 'Proposal', 'value' => $doc->proposal_file],
                            ['label' => 'Bukti UKT', 'value' => $doc->ukt_proof_file],
                        ] as $berkas)
                        <div class="flex items-center gap-2 p-2 rounded-xl {{ $berkas['value'] ? 'bg-emerald-50' : 'bg-rose-50' }}">
                            <span>{{ $berkas['value'] ? '✅' : '❌' }}</span>
                            <span class="font-semibold {{ $berkas['value'] ? 'text-emerald-700' : 'text-rose-600' }}">{{ $berkas['label'] }}</span>
                        </div>
                        @endforeach
                    </div>
                </div>
                @else
                    <div class="py-6 text-center text-slate-400">
                        <p class="text-2xl mb-2">📭</p>
                        <p class="font-semibold text-sm">Belum ada dokumen yang diupload.</p>
                    </div>
                @endif
            </div>

        </div>
    </div>

    {{-- Info Kelompok & Pengajuan --}}
    <div class="rounded-3xl p-6 shadow-sm" style="background:white; border:1px solid #EAF2EC;">
        <h3 class="font-black text-sm mb-4" style="color:#0E3D32;">🏢 Kelompok & Pengajuan Magang</h3>
        @if($latestApplication)
        @php $app = $latestApplication; @endphp
        <div class="grid grid-cols-2 md:grid-cols-4 gap-4 text-sm">
            <div class="p-4 rounded-2xl" style="background:#EAF2EC;">
                <p class="text-xs text-slate-500 font-bold mb-1">Instansi</p>
                <p class="font-black" style="color:#0E3D32;">{{ $app->company?->name ?? '-' }}</p>
                <p class="text-xs text-slate-400">{{ $app->company?->city ?? '' }}</p>
            </div>
            <div class="p-4 rounded-2xl" style="background:#EAF2EC;">
                <p class="text-xs text-slate-500 font-bold mb-1">Status Pengajuan</p>
                @php
                    $appBadge = match($app->status ?? '') {
                        'menunggu'   => 'bg-amber-100 text-amber-700',
                        'diterima'   => 'bg-emerald-100 text-emerald-700',
                        'ditolak'    => 'bg-rose-100 text-rose-700',
                        'dibatalkan' => 'bg-slate-100 text-slate-500',
                        default      => 'bg-slate-100 text-slate-500',
                    };
                @endphp
                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-bold {{ $appBadge }}">
                    {{ ucfirst($app->status) }}
                </span>
            </div>
            <div class="p-4 rounded-2xl" style="background:#EAF2EC;">
                <p class="text-xs text-slate-500 font-bold mb-1">DPL</p>
                <p class="font-bold text-slate-800 text-xs">{{ $app->dpl?->name ?? 'Belum Ditugaskan' }}</p>
            </div>
            <div class="p-4 rounded-2xl" style="background:#EAF2EC;">
                <p class="text-xs text-slate-500 font-bold mb-1">Mentor</p>
                <p class="font-bold text-slate-800 text-xs">{{ $app->mentor?->name ?? 'Belum Ditugaskan' }}</p>
            </div>
        </div>
        @else
            <div class="py-6 text-center text-slate-400">
                <p class="text-2xl mb-2">📋</p>
                <p class="font-semibold text-sm">Belum ada pengajuan magang.</p>
            </div>
        @endif
    </div>

    {{-- Nilai Akhir --}}
    <div class="rounded-3xl p-6 shadow-sm" style="background:white; border:1px solid #EAF2EC;">
        <h3 class="font-black text-sm mb-4" style="color:#0E3D32;">📊 Nilai Akhir Magang</h3>
        @if($evaluation)
        <div class="grid grid-cols-2 md:grid-cols-4 gap-4 text-sm">
            <div class="p-4 rounded-2xl text-center" style="background:#EAF2EC;">
                <p class="text-xs text-slate-500 font-bold mb-1">Softskills Mentor</p>
                <p class="text-2xl font-black" style="color:#0E3D32;">{{ $evaluation->mentor_softskills_score ?? '-' }}</p>
            </div>
            <div class="p-4 rounded-2xl text-center" style="background:#EAF2EC;">
                <p class="text-xs text-slate-500 font-bold mb-1">Hardskills Mentor</p>
                <p class="text-2xl font-black" style="color:#0E3D32;">{{ $evaluation->mentor_hardskills_score ?? '-' }}</p>
            </div>
            <div class="p-4 rounded-2xl text-center" style="background:#EAF2EC;">
                <p class="text-xs text-slate-500 font-bold mb-1">Nilai DPL</p>
                <p class="text-2xl font-black" style="color:#0E3D32;">{{ $evaluation->dpl_final_score ?? '-' }}</p>
            </div>
            <div class="p-4 rounded-2xl text-center border-2" style="border-color:#0E3D32; background:#EAF2EC;">
                <p class="text-xs text-slate-500 font-bold mb-1">Nilai Akhir</p>
                <p class="text-3xl font-black" style="color:#0E3D32;">{{ $evaluation->final_combined_score ?? '-' }}</p>
                <p class="text-sm font-black text-emerald-600">{{ $evaluation->grade_letter ?? '-' }}</p>
            </div>
        </div>
        <div class="mt-3 text-xs text-slate-400 text-right">
            SKS Dikonversi: <span class="font-bold text-slate-600">{{ $evaluation->mbkm_credits_converted ?? '-' }} SKS</span>
        </div>
        @else
            <div class="py-6 text-center text-slate-400">
                <p class="text-2xl mb-2">📊</p>
                <p class="font-semibold text-sm">Nilai akhir belum tersedia.</p>
            </div>
        @endif
    </div>

</div>
</div>
@endsection
