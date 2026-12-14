@extends('layouts.app')

@section('title', 'E-Logbook Harian')
@section('suppress_global_errors', true)

@section('content')
<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-6 sm:py-8 space-y-6">

    {{-- Header --}}
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div class="min-w-0">
            <span class="text-[11px] font-semibold uppercase tracking-wider text-indigo-600">
                Aktivitas Magang
            </span>
            <h1 class="text-xl sm:text-2xl font-bold tracking-tight text-slate-900 leading-snug mt-1">
                E-Logbook Harian
            </h1>
            <p class="text-sm text-slate-600 leading-relaxed max-w-2xl mt-1">
                Catat aktivitas dan dokumentasi progres magang Anda setiap hari untuk divalidasi oleh Pembimbing Lapangan (Mentor Industri).
            </p>
        </div>

        @if($application)
            <div class="shrink-0">
                <a href="{{ route('logbook.export-pdf', $application) }}" target="_blank"
                   class="inline-flex items-center gap-2 px-4 h-10 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-semibold shadow-xs focus:outline-none focus:ring-4 focus:ring-indigo-500/15 transition-all whitespace-nowrap shrink-0">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"/>
                    </svg>
                    <span>Cetak Rekap PDF</span>
                </a>
            </div>
        @endif
    </div>

    @if($errors->any())
        <div class="rounded-2xl p-4 bg-rose-50 ring-1 ring-inset ring-rose-600/20 text-xs text-rose-800 space-y-1">
            @foreach($errors->all() as $err)
                <p>&bull; {{ $err }}</p>
            @endforeach
        </div>
    @endif

    {{-- Stats Bento --}}
    @php
        $hadir = $logbooks->where('attendance_status', 'hadir')->count();
        $izin  = $logbooks->where('attendance_status', 'izin')->count();
        $sakit = $logbooks->where('attendance_status', 'sakit')->count();
        $total = $logbooks->count();
    @endphp
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
        <div class="min-w-0 bg-white rounded-2xl border border-slate-200/80 p-5 shadow-[0_1px_2px_rgba(15,23,42,0.03),0_8px_20px_-6px_rgba(15,23,42,0.05)]">
            <span class="text-[11px] font-semibold uppercase tracking-wider text-emerald-600">Hari Hadir</span>
            <div class="text-2xl font-bold text-slate-900 mt-1 font-sans tabular-nums tracking-tight">{{ $hadir }}</div>
        </div>
        <div class="min-w-0 bg-white rounded-2xl border border-slate-200/80 p-5 shadow-[0_1px_2px_rgba(15,23,42,0.03),0_8px_20px_-6px_rgba(15,23,42,0.05)]">
            <span class="text-[11px] font-semibold uppercase tracking-wider text-amber-600">Hari Izin</span>
            <div class="text-2xl font-bold text-slate-900 mt-1 font-sans tabular-nums tracking-tight">{{ $izin }}</div>
        </div>
        <div class="min-w-0 bg-white rounded-2xl border border-slate-200/80 p-5 shadow-[0_1px_2px_rgba(15,23,42,0.03),0_8px_20px_-6px_rgba(15,23,42,0.05)]">
            <span class="text-[11px] font-semibold uppercase tracking-wider text-rose-600">Hari Sakit</span>
            <div class="text-2xl font-bold text-slate-900 mt-1 font-sans tabular-nums tracking-tight">{{ $sakit }}</div>
        </div>
        <div class="min-w-0 bg-white rounded-2xl border border-slate-200/80 p-5 shadow-[0_1px_2px_rgba(15,23,42,0.03),0_8px_20px_-6px_rgba(15,23,42,0.05)]">
            <span class="text-[11px] font-semibold uppercase tracking-wider text-indigo-600">Total Entri</span>
            <div class="text-2xl font-bold text-slate-900 mt-1 font-sans tabular-nums tracking-tight">{{ $total }}</div>
        </div>
    </div>

    {{-- Banner jika belum ada magang aktif --}}
    @if(!$application)
        <div class="bg-white rounded-2xl border border-amber-200/80 p-6 shadow-[0_1px_2px_rgba(15,23,42,0.03),0_8px_20px_-6px_rgba(15,23,42,0.05)] flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div class="space-y-1.5">
                <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-[11px] font-semibold bg-amber-50 text-amber-700 ring-1 ring-inset ring-amber-600/20">
                    <span class="w-1.5 h-1.5 rounded-full bg-amber-500"></span>
                    <span>Menunggu Penempatan Aktif</span>
                </span>
                <h2 class="font-bold text-sm text-slate-900 pt-0.5">Belum Ada Pengajuan Magang Aktif</h2>
                <p class="text-xs text-slate-500">E-Logbook harian baru dapat diisi setelah pengajuan magang kelompok Anda berstatus <strong class="text-slate-700">Diterima</strong> oleh instansi mitra.</p>
            </div>
            <a href="{{ route('companies.index') }}"
               class="inline-flex items-center justify-center px-4 py-2.5 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-semibold shadow-xs shrink-0 transition-all">
                Jelajahi Tempat Magang
            </a>
        </div>
    @else
        {{-- Tambah Logbook --}}
        <div class="bg-white rounded-2xl border border-slate-200/80 shadow-[0_1px_2px_rgba(15,23,42,0.03),0_8px_20px_-6px_rgba(15,23,42,0.05)] overflow-hidden">
            <button type="button" onclick="toggleForm()"
                    class="w-full flex items-center justify-between px-6 py-4 text-left hover:bg-slate-50/70 transition-colors">
                <div class="flex items-center gap-3">
                    <div class="w-9 h-9 rounded-xl bg-indigo-50 text-indigo-600 ring-1 ring-inset ring-indigo-600/20 flex items-center justify-center shrink-0">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"/>
                        </svg>
                    </div>
                    <div>
                        <span class="text-[11px] font-semibold uppercase tracking-wider text-indigo-600 block">Input Harian</span>
                        <span class="text-sm font-bold text-slate-900">Tambah Entri Logbook Hari Ini</span>
                    </div>
                </div>
                @php
                    $isEditFormError = old('_edit_log_id') !== null;
                    $openCreateForm = !$isEditFormError && ($errors->any() || session('error'));
                @endphp
                <svg id="form-arrow" class="w-4 h-4 text-slate-400 transition-transform duration-200 {{ $openCreateForm ? 'rotate-180' : '' }}" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7"/>
                </svg>
            </button>

            <div id="logbook-form" class="{{ $openCreateForm ? '' : 'hidden' }} px-6 pb-6 pt-4 border-t border-slate-100">
                <form action="{{ route('logbook.store') }}" method="POST" enctype="multipart/form-data" class="space-y-4">
                    @csrf
                    <input type="hidden" name="application_id" value="{{ $application->id }}">

                    <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                        <div class="space-y-1.5">
                            <label class="block text-xs font-semibold text-slate-700 uppercase tracking-wider">Tanggal</label>
                            <input type="date" name="date" value="{{ $isEditFormError ? date('Y-m-d') : old('date', date('Y-m-d')) }}" required
                                   class="w-full rounded-xl bg-slate-50/70 focus:bg-white border border-slate-200 px-3.5 py-2.5 text-sm tabular-nums text-slate-900 focus:border-indigo-500 focus:ring-4 focus:ring-indigo-500/15 focus:outline-none transition-all">
                        </div>
                        <div class="space-y-1.5" id="create-time-in-wrap">
                            <label class="block text-xs font-semibold text-slate-700 uppercase tracking-wider">Jam Masuk <span class="text-slate-400 font-normal normal-case">(khusus Hadir)</span></label>
                            <input type="time" id="create-time-in" name="time_in" value="{{ $isEditFormError ? '' : old('time_in') }}"
                                   class="w-full rounded-xl bg-slate-50/70 focus:bg-white border border-slate-200 px-3.5 py-2.5 text-sm tabular-nums text-slate-900 focus:border-indigo-500 focus:ring-4 focus:ring-indigo-500/15 focus:outline-none transition-all">
                        </div>
                        <div class="space-y-1.5" id="create-time-out-wrap">
                            <label class="block text-xs font-semibold text-slate-700 uppercase tracking-wider">Jam Pulang <span class="text-slate-400 font-normal normal-case">(opsional)</span></label>
                            <input type="time" id="create-time-out" name="time_out" value="{{ $isEditFormError ? '' : old('time_out') }}"
                                   class="w-full rounded-xl bg-slate-50/70 focus:bg-white border border-slate-200 px-3.5 py-2.5 text-sm tabular-nums text-slate-900 focus:border-indigo-500 focus:ring-4 focus:ring-indigo-500/15 focus:outline-none transition-all">
                        </div>
                    </div>

                    <div class="space-y-1.5">
                        <label class="block text-xs font-semibold text-slate-700 uppercase tracking-wider">Status Kehadiran</label>
                        <div class="flex flex-wrap gap-3">
                            @php $createStatus = $isEditFormError ? 'hadir' : old('attendance_status', 'hadir'); @endphp
                            @foreach(['hadir' => 'Hadir', 'izin' => 'Izin', 'sakit' => 'Sakit'] as $val => $label)
                                <label class="inline-flex items-center gap-2 px-3 py-1.5 rounded-xl border border-slate-200 bg-slate-50/70 has-checked:border-indigo-500 has-checked:bg-indigo-50/60 cursor-pointer text-xs text-slate-700 transition-colors">
                                    <input type="radio" name="attendance_status" value="{{ $val }}" {{ $createStatus === $val ? 'checked' : '' }}
                                           onchange="syncCreateLogbookTimeInputs()"
                                           class="text-indigo-600 focus:ring-indigo-500">
                                    <span class="font-semibold">{{ $label }}</span>
                                </label>
                            @endforeach
                        </div>
                    </div>

                    <div class="space-y-1.5">
                        <label class="block text-xs font-semibold text-slate-700 uppercase tracking-wider">Deskripsi Kegiatan</label>
                        <textarea name="activity_description" rows="3" required placeholder="Tuliskan kegiatan atau keterangan izin/sakit hari ini (minimal 10 karakter)..."
                                  class="w-full rounded-xl bg-slate-50/70 focus:bg-white border border-slate-200 px-3.5 py-2.5 text-sm text-slate-900 focus:border-indigo-500 focus:ring-4 focus:ring-indigo-500/15 focus:outline-none transition-all">{{ $isEditFormError ? '' : old('activity_description') }}</textarea>
                    </div>

                    <div class="space-y-1.5">
                        <label class="block text-xs font-semibold text-slate-700 uppercase tracking-wider">
                            Foto Bukti Dokumentasi <span class="text-slate-400 font-normal normal-case">(opsional)</span>
                        </label>
                        <input type="file" name="photo_proof" accept="image/*"
                               class="w-full text-xs text-slate-600 file:mr-3 file:px-4 file:py-2 file:rounded-xl file:border-0 file:text-xs file:font-semibold file:bg-indigo-50 file:text-indigo-700 hover:file:bg-indigo-100 cursor-pointer bg-slate-50/70 border border-slate-200 rounded-xl p-1">
                    </div>

                    <div class="pt-2 flex justify-end">
                        <button type="submit"
                                class="px-5 py-2.5 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-semibold shadow-xs focus:outline-none focus:ring-4 focus:ring-indigo-500/15 transition-all">
                            Simpan Logbook
                        </button>
                    </div>
                </form>
            </div>
        </div>
    @endif

    {{-- Timeline Harian Logbook --}}
    @if($logbooks->isNotEmpty())
        <ol class="relative border-l border-slate-200 ml-2.5 sm:ml-3 space-y-5">
            @foreach($logbooks as $log)
                @php
                    $badgeClass = match($log->attendance_status) {
                        'hadir' => 'bg-emerald-50 text-emerald-700 ring-emerald-600/20',
                        'izin'  => 'bg-amber-50 text-amber-700 ring-amber-600/20',
                        'sakit' => 'bg-rose-50 text-rose-700 ring-rose-600/20',
                        default => 'bg-slate-100 text-slate-600 ring-slate-200',
                    };
                    $dotClass = match($log->attendance_status) {
                        'hadir' => 'bg-emerald-500',
                        'izin'  => 'bg-amber-500',
                        'sakit' => 'bg-rose-500',
                        default => 'bg-slate-400',
                    };
                @endphp
                <li class="pl-5 sm:pl-6 relative">
                    <span class="absolute -left-1.5 top-6 w-3 h-3 rounded-full ring-4 ring-slate-50 {{ $dotClass }}"></span>
                    <div class="bg-white rounded-2xl border border-slate-200/80 p-5 shadow-[0_1px_2px_rgba(15,23,42,0.03),0_8px_20px_-6px_rgba(15,23,42,0.05)] space-y-3">
                        <div class="flex flex-wrap items-center justify-between gap-3">
                            <div class="flex flex-wrap items-center gap-2">
                                <span class="text-sm font-bold text-slate-900 tabular-nums">
                                    {{ \Carbon\Carbon::parse($log->date)->translatedFormat('d F Y') }}
                                </span>
                                <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-[11px] font-semibold ring-1 ring-inset {{ $badgeClass }}">
                                    <span class="w-1.5 h-1.5 rounded-full {{ $dotClass }}"></span>
                                    <span>{{ ucfirst($log->attendance_status) }}</span>
                                </span>
                                @if($log->is_acknowledged)
                                    <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[11px] font-semibold bg-indigo-50 text-indigo-700 ring-1 ring-inset ring-indigo-600/20">
                                        <svg class="w-3 h-3" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
                                        <span>Diakui Mentor</span>
                                    </span>
                                @endif
                            </div>

                            <div class="flex items-center gap-3 text-xs text-slate-500">
                                @if($log->time_in)
                                    <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg bg-slate-50 border border-slate-200/80 font-sans text-xs font-semibold text-slate-700 tabular-nums">
                                        <svg class="w-3.5 h-3.5 text-slate-400" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                                        <span>{{ \Illuminate\Support\Str::substr($log->time_in, 0, 5) }}&ndash;{{ $log->time_out ? \Illuminate\Support\Str::substr($log->time_out, 0, 5) : '...' }}</span>
                                    </span>
                                @endif
                                @if(!$log->is_acknowledged && $application?->status === 'diterima')
                                    <button type="button" onclick="document.getElementById('edit-log-{{ $log->id }}').classList.toggle('hidden')"
                                            class="text-indigo-600 hover:text-indigo-700 font-semibold">
                                        Edit
                                    </button>
                                    <form action="{{ route('logbook.destroy', $log) }}" method="POST" data-confirm="Hapus logbook ini?">
                                        @csrf @method('DELETE')
                                        <button type="submit" class="text-rose-600 hover:text-rose-700 font-semibold">Hapus</button>
                                    </form>
                                @endif
                            </div>
                        </div>

                        @if(!$log->is_acknowledged && $application?->status === 'diterima')
                            @php
                                $isThisEditError = (string) old('_edit_log_id') === (string) $log->id;
                                $editStatusVal = $isThisEditError ? old('attendance_status', $log->attendance_status) : $log->attendance_status;
                                $editTimeInVal = $isThisEditError ? old('time_in', $log->time_in ? \Illuminate\Support\Str::substr($log->time_in, 0, 5) : '') : ($log->time_in ? \Illuminate\Support\Str::substr($log->time_in, 0, 5) : '');
                                $editTimeOutVal = $isThisEditError ? old('time_out', $log->time_out ? \Illuminate\Support\Str::substr($log->time_out, 0, 5) : '') : ($log->time_out ? \Illuminate\Support\Str::substr($log->time_out, 0, 5) : '');
                                $editDescVal = $isThisEditError ? old('activity_description', $log->activity_description) : $log->activity_description;
                            @endphp
                            <form id="edit-log-{{ $log->id }}" action="{{ route('logbook.update', $log) }}" method="POST" enctype="multipart/form-data"
                                  class="{{ $isThisEditError ? '' : 'hidden' }} mt-3 p-4 rounded-xl bg-slate-50/70 border border-slate-200/80 space-y-3">
                                @csrf @method('PUT')
                                <input type="hidden" name="_edit_log_id" value="{{ $log->id }}">
                                <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                                    <select name="attendance_status" class="px-3 py-2 rounded-xl border border-slate-200 text-xs bg-white focus:border-indigo-500 focus:ring-4 focus:ring-indigo-500/15 focus:outline-none">
                                        <option value="hadir" @selected($editStatusVal === 'hadir')>Hadir</option>
                                        <option value="izin" @selected($editStatusVal === 'izin')>Izin</option>
                                        <option value="sakit" @selected($editStatusVal === 'sakit')>Sakit</option>
                                    </select>
                                    <input type="time" name="time_in" value="{{ $editTimeInVal }}"
                                           class="px-3 py-2 rounded-xl border border-slate-200 text-xs tabular-nums bg-white focus:border-indigo-500 focus:ring-4 focus:ring-indigo-500/15 focus:outline-none">
                                    <input type="time" name="time_out" value="{{ $editTimeOutVal }}"
                                           class="px-3 py-2 rounded-xl border border-slate-200 text-xs tabular-nums bg-white focus:border-indigo-500 focus:ring-4 focus:ring-indigo-500/15 focus:outline-none">
                                </div>
                                <textarea name="activity_description" rows="2" required minlength="10"
                                          class="w-full px-3 py-2 rounded-xl border border-slate-200 text-xs bg-white focus:border-indigo-500 focus:ring-4 focus:ring-indigo-500/15 focus:outline-none">{{ $editDescVal }}</textarea>
                                <div>
                                    <label class="block text-[11px] font-semibold text-slate-600 mb-1">
                                        {{ $log->photo_proof ? 'Ganti Foto Bukti Kegiatan (opsional)' : 'Tambah Foto Bukti Kegiatan (opsional)' }}
                                    </label>
                                    <input type="file" name="photo_proof" accept="image/*"
                                           class="text-xs text-slate-600 file:mr-3 file:px-3 file:py-1.5 file:rounded-lg file:border-0 file:text-xs file:font-semibold file:bg-indigo-50 file:text-indigo-700 hover:file:bg-indigo-100 cursor-pointer">
                                </div>
                                <div class="flex justify-end">
                                    <button type="submit" class="px-4 py-2 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-semibold shadow-xs transition-colors">
                                        Simpan Perubahan
                                    </button>
                                </div>
                            </form>
                        @endif

                        <div class="flex flex-col sm:flex-row sm:items-start justify-between gap-4">
                            <p class="text-xs sm:text-sm text-slate-600 leading-relaxed flex-1 min-w-0 break-words">{{ $log->activity_description }}</p>

                            @if($log->photo_proof && \Illuminate\Support\Facades\Storage::disk('public')->exists($log->photo_proof))
                                <a href="{{ asset('storage/' . $log->photo_proof) }}" target="_blank" rel="noopener noreferrer"
                                   data-lightbox-src="{{ asset('storage/' . $log->photo_proof) }}"
                                   data-lightbox-title="Bukti Logbook — {{ \Carbon\Carbon::parse($log->date)->translatedFormat('d M Y') }}"
                                   title="Klik untuk melihat foto bukti"
                                   class="shrink-0 group block">
                                    <img src="{{ asset('storage/' . $log->photo_proof) }}" alt="Bukti Logbook {{ \Carbon\Carbon::parse($log->date)->translatedFormat('d M Y') }}"
                                         class="h-24 w-36 object-cover rounded-xl ring-1 ring-slate-200 group-hover:ring-indigo-400 transition-all shadow-2xs">
                                </a>
                            @elseif($log->photo_proof)
                                <div class="shrink-0 inline-flex items-center gap-1.5 px-3 py-2 rounded-xl bg-slate-100 text-slate-500 text-xs font-medium border border-slate-200/80 whitespace-nowrap">
                                    <svg class="w-4 h-4 text-slate-400 shrink-0" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M2.25 15.75l5.159-5.159a2.25 2.25 0 013.182 0l5.159 5.159m-1.5-1.5l1.409-1.409a2.25 2.25 0 013.182 0l2.909 2.909m-18 3.75h16.5a1.5 1.5 0 001.5-1.5V6a1.5 1.5 0 00-1.5-1.5H3.75A1.5 1.5 0 002.25 6v12a1.5 1.5 0 001.5 1.5zm10.5-11.25h.008v.008h-.008V8.25zm.375 0a.375.375 0 11-.75 0 .375.375 0 01.75 0z" />
                                    </svg>
                                    <span>Foto tidak tersedia</span>
                                </div>
                            @endif
                        </div>
                    </div>
                </li>
            @endforeach
        </ol>
    @else
        <div class="bg-white rounded-2xl border border-slate-200/80 p-10 text-center text-sm text-slate-400 shadow-[0_1px_2px_rgba(15,23,42,0.03),0_8px_20px_-6px_rgba(15,23,42,0.05)]">
            Belum ada entri logbook. Mulai catat aktivitas harian Anda!
        </div>
    @endif

</div>

<script>
function toggleForm() {
    const form = document.getElementById('logbook-form');
    const arrow = document.getElementById('form-arrow');
    if (!form) return;
    form.classList.toggle('hidden');
    if (arrow) {
        arrow.classList.toggle('rotate-180', !form.classList.contains('hidden'));
    }
}
function syncCreateLogbookTimeInputs() {
    const selected = document.querySelector('#logbook-form input[name="attendance_status"]:checked');
    const isHadir = !selected || selected.value === 'hadir';
    const timeIn = document.getElementById('create-time-in');
    const timeOut = document.getElementById('create-time-out');
    if (timeIn) {
        timeIn.disabled = !isHadir;
        if (!isHadir) timeIn.value = '';
    }
    if (timeOut) {
        timeOut.disabled = !isHadir;
        if (!isHadir) timeOut.value = '';
    }
}
document.addEventListener('DOMContentLoaded', syncCreateLogbookTimeInputs);
</script>
@endsection
