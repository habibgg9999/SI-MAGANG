@extends('layouts.app')

@section('title', 'E-Logbook Harian')

@section('content')
<div class="px-6 sm:px-8 pt-6 pb-12 space-y-6 max-w-7xl">

    {{-- Header --}}
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
            <span class="text-[11px] font-extrabold uppercase tracking-wider text-indigo-600">
                Aktivitas Magang
            </span>
            <h1 class="text-2xl sm:text-3xl font-extrabold text-slate-900 tracking-tight mt-1">
                E-Logbook Harian
            </h1>
            <p class="text-xs sm:text-sm text-slate-500 font-medium mt-1">
                Catat aktivitas dan progres magang Anda setiap hari secara terstruktur.
            </p>
        </div>

        @if($application)
            <div class="shrink-0">
                <a href="{{ route('logbook.export-pdf', $application) }}" target="_blank"
                   class="inline-flex items-center gap-2 px-5 py-2.5 rounded-xl bg-[#4338ca] hover:bg-[#3730a3] text-white text-xs font-bold shadow-sm transition-all">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"/>
                    </svg>
                    <span>Cetak Rekap PDF</span>
                </a>
            </div>
        @endif
    </div>

    {{-- Stats Bento --}}
    @php
        $hadir = $logbooks->where('attendance_status', 'hadir')->count();
        $izin  = $logbooks->where('attendance_status', 'izin')->count();
        $sakit = $logbooks->where('attendance_status', 'sakit')->count();
        $total = $logbooks->count();
    @endphp
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
        <div class="bg-white rounded-2xl border border-slate-200/80 p-5 shadow-sm">
            <span class="text-[11px] font-bold uppercase tracking-wider text-emerald-600">Hari Hadir</span>
            <div class="text-3xl font-black text-slate-900 mt-1">{{ $hadir }}</div>
        </div>
        <div class="bg-white rounded-2xl border border-slate-200/80 p-5 shadow-sm">
            <span class="text-[11px] font-bold uppercase tracking-wider text-amber-600">Hari Izin</span>
            <div class="text-3xl font-black text-slate-900 mt-1">{{ $izin }}</div>
        </div>
        <div class="bg-white rounded-2xl border border-slate-200/80 p-5 shadow-sm">
            <span class="text-[11px] font-bold uppercase tracking-wider text-rose-600">Hari Sakit</span>
            <div class="text-3xl font-black text-slate-900 mt-1">{{ $sakit }}</div>
        </div>
        <div class="bg-white rounded-2xl border border-slate-200/80 p-5 shadow-sm">
            <span class="text-[11px] font-bold uppercase tracking-wider text-indigo-600">Total Entri</span>
            <div class="text-3xl font-black text-slate-900 mt-1">{{ $total }}</div>
        </div>
    </div>

    {{-- Banner jika belum ada magang aktif --}}
    @if(!$application)
        <div class="bg-white rounded-2xl border border-amber-200 p-6 shadow-sm flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div class="space-y-1">
                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-amber-50 text-amber-700 border border-amber-200">
                    Menunggu Penempatan Aktif
                </span>
                <h2 class="font-bold text-sm text-slate-900 pt-1">Belum Ada Pengajuan Magang Aktif</h2>
                <p class="text-xs text-slate-500">E-Logbook harian baru dapat diisi setelah pengajuan magang kelompok Anda berstatus <strong>Diterima</strong> oleh instansi mitra.</p>
            </div>
            <a href="{{ route('companies.index') }}"
               class="inline-flex items-center justify-center px-4 py-2.5 rounded-xl bg-[#4338ca] hover:bg-[#3730a3] text-white text-xs font-bold shrink-0 transition-all">
                Jelajahi Tempat Magang
            </a>
        </div>
    @else
        {{-- Tambah Logbook --}}
        <div class="bg-white rounded-2xl border border-slate-200/80 shadow-sm overflow-hidden">
            <button type="button" onclick="toggleForm()"
                    class="w-full flex items-center justify-between px-6 py-4 text-left hover:bg-slate-50/70 transition-colors">
                <div>
                    <span class="text-[10px] font-extrabold uppercase tracking-wider text-indigo-600 block">Input Harian</span>
                    <span class="text-sm font-bold text-slate-900">Tambah Entri Logbook Hari Ini</span>
                </div>
                <span id="form-arrow" class="text-xs font-bold text-slate-400">▼</span>
            </button>

            <div id="logbook-form" class="hidden px-6 pb-6 pt-2 border-t border-slate-100">
                <form action="{{ route('logbook.store') }}" method="POST" enctype="multipart/form-data" class="space-y-4">
                    @csrf
                    <input type="hidden" name="application_id" value="{{ $application->id }}">

                    <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                        <div>
                            <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1.5">Tanggal</label>
                            <input type="date" name="date" value="{{ date('Y-m-d') }}" required
                                   class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 focus:outline-none">
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1.5">Jam Masuk</label>
                            <input type="time" name="time_in" required
                                   class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 focus:outline-none">
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1.5">Jam Pulang</label>
                            <input type="time" name="time_out"
                                   class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 focus:outline-none">
                        </div>
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1.5">Status Kehadiran</label>
                        <div class="flex flex-wrap gap-4">
                            @foreach(['hadir' => 'Hadir', 'izin' => 'Izin', 'sakit' => 'Sakit'] as $val => $label)
                                <label class="inline-flex items-center gap-2 cursor-pointer text-sm text-slate-700">
                                    <input type="radio" name="attendance_status" value="{{ $val }}" {{ $val === 'hadir' ? 'checked' : '' }}
                                           class="text-indigo-600 focus:ring-indigo-500">
                                    <span class="font-medium">{{ $label }}</span>
                                </label>
                            @endforeach
                        </div>
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1.5">Deskripsi Kegiatan</label>
                        <textarea name="activity_description" rows="3" required placeholder="Tuliskan kegiatan yang dilakukan hari ini (minimal 10 karakter)..."
                                  class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 focus:outline-none"></textarea>
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1.5">
                            Foto Bukti Dokumentasi <span class="text-slate-400 font-normal normal-case">(opsional)</span>
                        </label>
                        <input type="file" name="photo_proof" accept="image/*"
                               class="text-xs text-slate-600 file:mr-3 file:px-4 file:py-2 file:rounded-xl file:border-0 file:text-xs file:font-bold file:bg-indigo-50 file:text-indigo-700 hover:file:bg-indigo-100 cursor-pointer">
                    </div>

                    <div class="pt-2 flex justify-end">
                        <button type="submit"
                                class="px-5 py-2.5 rounded-xl bg-[#4338ca] hover:bg-[#3730a3] text-white text-xs font-bold shadow-sm transition-all">
                            Simpan Logbook
                        </button>
                    </div>
                </form>
            </div>
        </div>
    @endif

    {{-- Timeline Logbook --}}
    <div class="space-y-4">
        @forelse($logbooks as $log)
            @php
                $badgeClass = match($log->attendance_status) {
                    'hadir' => 'bg-emerald-50 text-emerald-700 border-emerald-200',
                    'izin'  => 'bg-amber-50 text-amber-700 border-amber-200',
                    'sakit' => 'bg-rose-50 text-rose-700 border-rose-200',
                    default => 'bg-slate-100 text-slate-600 border-slate-200',
                };
            @endphp
            <div class="bg-white rounded-2xl border border-slate-200/80 p-5 shadow-sm">
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <div class="flex flex-wrap items-center gap-2.5">
                        <span class="text-sm font-bold text-slate-900">
                            {{ \Carbon\Carbon::parse($log->date)->translatedFormat('d F Y') }}
                        </span>
                        <span class="px-2.5 py-0.5 rounded-full text-[11px] font-bold border {{ $badgeClass }}">
                            {{ ucfirst($log->attendance_status) }}
                        </span>
                        @if($log->is_acknowledged)
                            <span class="px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-indigo-50 text-indigo-700 border border-indigo-200">
                                Diakui Mentor
                            </span>
                        @endif
                    </div>

                    <div class="flex items-center gap-3 text-xs text-slate-500">
                        @if($log->time_in)
                            <span class="font-medium">{{ $log->time_in }} – {{ $log->time_out ?? '...' }}</span>
                        @endif
                        @if(!$log->is_acknowledged)
                            <button type="button" onclick="document.getElementById('edit-log-{{ $log->id }}').classList.toggle('hidden')"
                                    class="text-indigo-600 hover:text-indigo-800 font-semibold">
                                Edit
                            </button>
                            <form action="{{ route('logbook.destroy', $log) }}" method="POST" onsubmit="return confirm('Hapus logbook ini?')">
                                @csrf @method('DELETE')
                                <button type="submit" class="text-rose-600 hover:text-rose-800 font-semibold">Hapus</button>
                            </form>
                        @endif
                    </div>
                </div>

                @if(!$log->is_acknowledged)
                    <form id="edit-log-{{ $log->id }}" action="{{ route('logbook.update', $log) }}" method="POST"
                          class="hidden mt-4 p-4 rounded-xl bg-slate-50 border border-slate-200 space-y-3">
                        @csrf @method('PUT')
                        <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                            <select name="attendance_status" class="px-3 py-2 rounded-xl border border-slate-300 text-xs bg-white">
                                <option value="hadir" @selected($log->attendance_status === 'hadir')>Hadir</option>
                                <option value="izin" @selected($log->attendance_status === 'izin')>Izin</option>
                                <option value="sakit" @selected($log->attendance_status === 'sakit')>Sakit</option>
                            </select>
                            <input type="time" name="time_in" value="{{ $log->time_in ? \Illuminate\Support\Str::substr($log->time_in, 0, 5) : '' }}"
                                   class="px-3 py-2 rounded-xl border border-slate-300 text-xs bg-white">
                            <input type="time" name="time_out" value="{{ $log->time_out ? \Illuminate\Support\Str::substr($log->time_out, 0, 5) : '' }}"
                                   class="px-3 py-2 rounded-xl border border-slate-300 text-xs bg-white">
                        </div>
                        <textarea name="activity_description" rows="2" required minlength="10"
                                  class="w-full px-3 py-2 rounded-xl border border-slate-300 text-xs bg-white">{{ $log->activity_description }}</textarea>
                        <div class="flex justify-end">
                            <button type="submit" class="px-4 py-2 rounded-xl bg-[#4338ca] hover:bg-[#3730a3] text-white text-xs font-bold">
                                Simpan Perubahan
                            </button>
                        </div>
                    </form>
                @endif

                <p class="mt-3 text-sm text-slate-600 leading-relaxed">{{ $log->activity_description }}</p>

                @if($log->photo_proof)
                    <div class="mt-3">
                        <img src="{{ asset('storage/' . $log->photo_proof) }}" alt="Bukti" class="h-32 object-cover rounded-xl border border-slate-200">
                    </div>
                @endif
            </div>
        @empty
            <div class="bg-white rounded-2xl border border-slate-200/80 p-10 text-center text-sm text-slate-400 shadow-sm">
                Belum ada entri logbook. Mulai catat aktivitas harian Anda!
            </div>
        @endforelse
    </div>

</div>

<script>
function toggleForm() {
    const form = document.getElementById('logbook-form');
    const arrow = document.getElementById('form-arrow');
    form.classList.toggle('hidden');
    arrow.textContent = form.classList.contains('hidden') ? '▼' : '▲';
}
</script>
@endsection
