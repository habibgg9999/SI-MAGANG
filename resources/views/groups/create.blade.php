@extends('layouts.app')

@section('title', 'Buat Kelompok Baru')

@section('content')
<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-6 sm:py-8 space-y-6">

    <!-- 1. HEADER SECTION -->
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div class="min-w-0">
            <span class="text-[11px] font-bold uppercase tracking-[0.08em] text-indigo-600">
                Kelompok Baru
            </span>
            <h1 class="text-xl sm:text-2xl font-bold tracking-tight text-slate-900 leading-snug mt-1">
                Satukan tujuan, bentuk timmu.
            </h1>
            <p class="text-sm text-slate-600 leading-relaxed max-w-2xl mt-1">
                Lengkapi identitas, undang anggota seangkatan &amp; seprodi, lalu tentukan preferensi magang kelompok.
            </p>
        </div>

        <div class="shrink-0 flex items-center gap-2">
            <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-semibold bg-slate-100 text-slate-600 ring-1 ring-inset ring-slate-200 whitespace-nowrap shrink-0">
                <span class="w-1.5 h-1.5 rounded-full bg-indigo-500"></span>
                <span>Draf kelompok baru</span>
            </span>
        </div>
    </div>

    <!-- 2. TWO COLUMNS LAYOUT -->
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">

        <!-- Kiri: Form Utama (8 cols) -->
        <div class="lg:col-span-8 min-w-0 space-y-6">
            <form action="{{ route('groups.store') }}" method="POST" class="space-y-6">
                @csrf

                @if ($errors->any())
                    <div class="bg-rose-50 ring-1 ring-inset ring-rose-600/20 text-rose-800 rounded-2xl p-4 text-xs space-y-1">
                        <div class="font-bold">Gagal membuat kelompok:</div>
                        <ul class="list-disc list-inside space-y-0.5">
                            @foreach ($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                <!-- Step 1: Identitas & Preferensi -->
                <div class="bg-white rounded-2xl border border-slate-200/80 p-6 shadow-[0_1px_2px_rgba(15,23,42,0.03),0_8px_20px_-6px_rgba(15,23,42,0.05)] space-y-5">
                    <div class="flex items-center gap-2.5 pb-3 border-b border-slate-100">
                        <span class="w-6 h-6 rounded-full bg-indigo-600 text-white text-xs font-bold tabular-nums flex items-center justify-center shrink-0">1</span>
                        <h3 class="font-semibold text-slate-900 text-base tracking-normal">Identitas &amp; preferensi magang</h3>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div class="space-y-1.5">
                            <label class="block text-xs font-semibold text-slate-700 uppercase tracking-wider">
                                Nama kelompok <span class="text-rose-500">*</span>
                            </label>
                            <input type="text"
                                   name="name"
                                   value="{{ old('name', 'Tim Lentera') }}"
                                   required
                                   placeholder="Masukkan nama kelompok..."
                                   class="w-full text-xs sm:text-sm bg-slate-50/70 focus:bg-white border border-slate-200 rounded-xl px-3.5 py-2.5 text-slate-900 focus:border-indigo-500 focus:ring-4 focus:ring-indigo-500/15 focus:outline-none transition-all">
                        </div>

                        <div class="space-y-1.5">
                            <label class="block text-xs font-semibold text-slate-700 uppercase tracking-wider">
                                Kapasitas Maksimal Anggota <span class="text-rose-500">*</span>
                            </label>
                            <select name="max_members"
                                    class="w-full text-xs sm:text-sm tabular-nums bg-slate-50/70 focus:bg-white border border-slate-200 rounded-xl px-3.5 py-2.5 text-slate-900 cursor-pointer focus:border-indigo-500 focus:ring-4 focus:ring-indigo-500/15 focus:outline-none transition-all">
                                <option value="1" {{ (int) old('max_members', 4) === 1 ? 'selected' : '' }}>1 Orang (Jalur Individu / Solo)</option>
                                @for($m = 2; $m <= 10; $m++)
                                    <option value="{{ $m }}" {{ (int) old('max_members', 4) === $m ? 'selected' : '' }}>{{ $m }} Mahasiswa</option>
                                @endfor
                            </select>
                        </div>
                    </div>

                    {{-- Info Otomatis Prodi & Angkatan Mahasiswa Login (Aturan Wajib 1 Prodi & 1 Angkatan) --}}
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 p-4 rounded-xl bg-indigo-50/60 ring-1 ring-inset ring-indigo-600/15">
                        <div>
                            <span class="block text-[11px] font-semibold uppercase tracking-wider text-indigo-700">Program Studi Kelompok (Otomatis)</span>
                            <p class="text-xs font-bold text-slate-900 mt-0.5">{{ $user?->prodi ?? 'Belum diatur di profil' }}</p>
                        </div>
                        <div>
                            <span class="block text-[11px] font-semibold uppercase tracking-wider text-indigo-700">Angkatan (Otomatis)</span>
                            <p class="text-xs font-bold text-slate-900 mt-0.5 tabular-nums">{{ $user?->angkatan ?? 'Belum diatur di profil' }}</p>
                        </div>
                        <p class="sm:col-span-2 text-[11px] text-indigo-900/80 leading-relaxed">
                            Sesuai aturan kampus, seluruh anggota kelompok harus berasal dari <strong class="font-semibold">Program Studi</strong> dan <strong class="font-semibold">Angkatan</strong> yang sama dengan Ketua Kelompok.
                        </p>
                    </div>

                    <div class="space-y-1.5">
                        <label class="block text-xs font-semibold text-slate-700 uppercase tracking-wider">
                            Deskripsi kelompok
                        </label>
                        <textarea name="description"
                                  rows="3"
                                  placeholder="Jelaskan fokus atau preferensi proyek magang tim..."
                                  class="w-full text-xs sm:text-sm bg-slate-50/70 focus:bg-white border border-slate-200 rounded-xl p-3.5 text-slate-900 focus:border-indigo-500 focus:ring-4 focus:ring-indigo-500/15 focus:outline-none transition-all">{{ old('description', 'Tim yang berfokus pada pengembangan sistem informasi dan pengalaman pengguna untuk layanan publik.') }}</textarea>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 uppercase tracking-wider mb-1.5">
                                Bidang magang <span class="text-rose-500">*</span> <span class="text-slate-400 font-normal normal-case">(pilih 1+)</span>
                            </label>
                            <div class="grid grid-cols-2 gap-1.5">
                                @foreach(['Sistem Informasi', 'Web Development', 'Jaringan Komputer', 'Multimedia & Desain', 'Mobile Development', 'Keamanan Siber'] as $opt)
                                    <label class="flex items-center gap-2 px-2.5 py-2 rounded-xl border border-slate-200 bg-slate-50/70 hover:bg-indigo-50/50 has-checked:border-indigo-500 has-checked:bg-indigo-50/60 cursor-pointer text-xs text-slate-700 transition-colors">
                                        <input type="checkbox" name="fields[]" value="{{ $opt }}" class="rounded border-slate-300 text-indigo-600 focus:ring-indigo-500">
                                        <span class="truncate">{{ $opt }}</span>
                                    </label>
                                @endforeach
                                <label class="col-span-2 flex items-center gap-2 px-2.5 py-2 rounded-xl border border-slate-200 bg-slate-50/70 hover:bg-indigo-50/50 cursor-pointer text-xs text-slate-700 transition-colors">
                                    <input type="checkbox" id="other-field-toggle" onchange="document.getElementById('other-field-input').classList.toggle('hidden', !this.checked)" class="rounded border-slate-300 text-indigo-600 focus:ring-indigo-500">
                                    <span>Dan lainnya</span>
                                </label>
                            </div>
                            <input type="text" id="other-field-input" name="other_field" placeholder="Tuliskan bidang magang lainnya..."
                                   class="hidden mt-2 w-full text-xs bg-slate-50/70 focus:bg-white border border-slate-200 rounded-xl px-3.5 py-2 text-slate-900 focus:border-indigo-500 focus:ring-4 focus:ring-indigo-500/15 focus:outline-none">
                        </div>

                        <div class="space-y-1.5">
                            <label class="block text-xs font-semibold text-slate-700 uppercase tracking-wider">
                                Periode magang <span class="text-rose-500">*</span>
                            </label>
                            <select name="period"
                                    class="w-full text-xs sm:text-sm bg-slate-50/70 focus:bg-white border border-slate-200 rounded-xl px-3.5 py-2.5 text-slate-900 cursor-pointer focus:border-indigo-500 focus:ring-4 focus:ring-indigo-500/15 focus:outline-none transition-all">
                                <option value="Januari – Maret 2027">Januari &ndash; Maret 2027</option>
                                <option value="Juli – September 2027">Juli &ndash; September 2027</option>
                            </select>
                        </div>
                    </div>
                </div>

                <!-- Step 2: Undang Anggota -->
                <div class="bg-white rounded-2xl border border-slate-200/80 p-6 shadow-[0_1px_2px_rgba(15,23,42,0.03),0_8px_20px_-6px_rgba(15,23,42,0.05)] space-y-4">
                    <div class="flex items-start gap-2.5 pb-3 border-b border-slate-100">
                        <span class="w-6 h-6 rounded-full bg-indigo-600 text-white text-xs font-bold tabular-nums flex items-center justify-center shrink-0 mt-0.5">2</span>
                        <div class="min-w-0">
                            <h3 class="font-semibold text-slate-900 text-base tracking-normal">Undang anggota melalui NIM atau nama</h3>
                            <p class="text-xs text-slate-500 mt-0.5">
                                Daftar mahasiswa difilter otomatis untuk <strong class="font-semibold text-slate-700">{{ $user?->prodi ?? 'Semua Prodi' }}</strong> Angkatan <strong class="font-semibold text-slate-700 tabular-nums">{{ $user?->angkatan ?? 'Semua Angkatan' }}</strong>.
                            </p>
                        </div>
                    </div>

                    <div class="flex items-center gap-2">
                        <div class="relative flex-1">
                            <div class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none text-slate-400">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
                            </div>
                            <input type="text"
                                   id="invite-member-input"
                                   autocomplete="off"
                                   placeholder="Cari nama atau NIM mahasiswa..."
                                   class="w-full pl-10 pr-4 py-2.5 bg-slate-50/70 focus:bg-white border border-slate-200 rounded-xl text-xs text-slate-900 placeholder:text-slate-400 focus:border-indigo-500 focus:ring-4 focus:ring-indigo-500/15 focus:outline-none transition-all">
                            <div id="member-dropdown" class="hidden absolute z-20 left-0 right-0 mt-1.5 bg-white border border-slate-200 rounded-xl shadow-lg max-h-56 overflow-y-auto divide-y divide-slate-100"></div>
                        </div>
                        <button type="button" onclick="addMemberInvite()"
                                class="px-4 py-2.5 bg-white border border-slate-200 hover:bg-slate-50 text-slate-700 text-xs font-semibold rounded-xl shadow-2xs transition-colors shrink-0">
                            + Tambah
                        </button>
                    </div>

                    @php
                        $me = auth()->user();
                        $initials = $me ? collect(explode(' ', trim($me->name)))->map(fn($w) => strtoupper(substr($w, 0, 1)))->take(2)->implode('') : 'M';
                    @endphp
                    <div id="invited-members-list" class="space-y-2.5 pt-1">
                        <!-- Member 1: Leader (Anda) -->
                        <div class="flex items-center justify-between p-3.5 rounded-xl bg-slate-50/70 border border-slate-200/70">
                            <div class="flex items-center gap-3">
                                @if($me?->avatar && \Illuminate\Support\Facades\Storage::disk('public')->exists($me->avatar))
                                    <img src="{{ asset('storage/' . $me->avatar) }}" alt="{{ $me->name }}" class="w-9 h-9 rounded-full object-cover ring-1 ring-slate-200">
                                @else
                                    <div class="w-9 h-9 rounded-full bg-indigo-50 text-indigo-700 ring-1 ring-inset ring-indigo-600/20 font-bold text-xs flex items-center justify-center">
                                        {{ $initials }}
                                    </div>
                                @endif
                                <div>
                                    <h4 class="font-bold text-xs text-slate-900">{{ $me?->name ?? 'Mahasiswa' }} (Anda)</h4>
                                    <p class="text-[11px] text-slate-500 mt-0.5 tabular-nums font-mono">{{ $me?->nim ?? '-' }} <span class="font-sans">&bull; Ketua kelompok</span></p>
                                </div>
                            </div>
                            <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-[11px] font-semibold bg-indigo-50 text-indigo-700 ring-1 ring-inset ring-indigo-600/20">
                                Ketua
                            </span>
                        </div>
                    </div>

                    <p class="text-[11px] text-slate-400 pt-2 border-t border-slate-100 tabular-nums">
                        1 anggota (Anda sebagai Ketua) &bull; Anggota tambahan dapat diundang setelah kelompok dibuat.
                    </p>
                </div>

                <!-- Form Bottom Actions -->
                <div class="flex items-center justify-between pt-2">
                    <span class="text-xs text-slate-400">* Wajib diisi</span>
                    <div class="flex items-center gap-3">
                        <a href="{{ route('groups.index') }}" class="px-4 py-2.5 rounded-xl border border-slate-200 bg-white hover:bg-slate-50 text-slate-700 text-xs font-semibold shadow-2xs transition-colors">
                            Batal
                        </a>
                        <button type="submit" class="px-5 py-2.5 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-semibold shadow-xs focus:outline-none focus:ring-4 focus:ring-indigo-500/15 transition-all">
                            Buat kelompok
                        </button>
                    </div>
                </div>

            </form>
        </div>

        <!-- Kanan: Guidance & Summary (4 cols) -->
        <div class="lg:col-span-4 min-w-0 space-y-6">
            <div class="bg-white rounded-2xl border border-slate-200/80 p-6 shadow-[0_1px_2px_rgba(15,23,42,0.03),0_8px_20px_-6px_rgba(15,23,42,0.05)] space-y-4">
                <h3 class="font-semibold text-slate-900 text-base tracking-normal">Sebelum membuat kelompok</h3>

                <div class="space-y-4 text-xs">
                    <div class="flex items-start gap-3">
                        <div class="w-6 h-6 rounded-full bg-indigo-50 text-indigo-700 ring-1 ring-inset ring-indigo-600/20 font-bold text-xs tabular-nums flex items-center justify-center shrink-0 mt-0.5">
                            1
                        </div>
                        <div>
                            <h4 class="font-bold text-slate-900">Pilih rekan satu tujuan</h4>
                            <p class="text-slate-500 mt-0.5 leading-relaxed">Anggota tim berasal dari program studi dan angkatan yang sesuai.</p>
                        </div>
                    </div>

                    <div class="flex items-start gap-3">
                        <div class="w-6 h-6 rounded-full bg-indigo-50 text-indigo-700 ring-1 ring-inset ring-indigo-600/20 font-bold text-xs tabular-nums flex items-center justify-center shrink-0 mt-0.5">
                            2
                        </div>
                        <div>
                            <h4 class="font-bold text-slate-900">Konfirmasi keanggotaan</h4>
                            <p class="text-slate-500 mt-0.5 leading-relaxed">Anggota menerima undangan notifikasi sebelum pengajuan dikirim.</p>
                        </div>
                    </div>

                    <div class="flex items-start gap-3">
                        <div class="w-6 h-6 rounded-full bg-indigo-50 text-indigo-700 ring-1 ring-inset ring-indigo-600/20 font-bold text-xs tabular-nums flex items-center justify-center shrink-0 mt-0.5">
                            3
                        </div>
                        <div>
                            <h4 class="font-bold text-slate-900">Lanjutkan ke Radar Kuota</h4>
                            <p class="text-slate-500 mt-0.5 leading-relaxed">Pilih mitra dan lengkapi dokumen setelah kelompok siap.</p>
                        </div>
                    </div>
                </div>
            </div>

            <div class="bg-amber-50/70 ring-1 ring-inset ring-amber-600/20 rounded-2xl p-5 space-y-2">
                <div class="flex items-center gap-2 text-amber-800 text-xs font-bold">
                    <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                    <span>Satu pengajuan aktif</span>
                </div>
                <p class="text-xs text-amber-900/80 leading-relaxed">
                    Pastikan seluruh anggota kelompok menyetujui undangan sebelum mengajukan magang ke instansi mitra.
                </p>
            </div>

            <div class="bg-white rounded-2xl border border-slate-200/80 p-6 shadow-[0_1px_2px_rgba(15,23,42,0.03),0_8px_20px_-6px_rgba(15,23,42,0.05)] space-y-3 text-xs">
                <h3 class="font-semibold text-slate-900 text-base tracking-normal">Ringkasan draf</h3>

                <div>
                    <span class="text-slate-400 block text-[11px]">Ketua</span>
                    <span class="font-bold text-slate-900 mt-0.5 block">{{ auth()->user()?->name ?? 'Mahasiswa' }}</span>
                </div>

                <div class="pt-2 border-t border-slate-100">
                    <span class="text-slate-400 block text-[11px]">Program Studi</span>
                    <span class="font-semibold text-slate-800 mt-0.5 block">{{ auth()->user()?->prodi ?? '-' }}</span>
                </div>

                <div class="pt-2 border-t border-slate-100">
                    <span class="text-slate-400 block text-[11px]">Angkatan</span>
                    <span class="font-semibold text-slate-800 mt-0.5 block tabular-nums">{{ auth()->user()?->angkatan ?? '-' }}</span>
                </div>
            </div>
        </div>

    </div>

    <!-- 3. FOOTER -->
    <div class="flex flex-col sm:flex-row items-center justify-between gap-2 pt-2 text-xs text-slate-400">
        <div>Pembentukan Kelompok &bull; SI-MAGANG</div>
        <div class="tabular-nums">{{ now()->translatedFormat('d M Y • H.i') }} WIB</div>
    </div>

</div>

<script>
const availableStudents = @json($availableStudents ?? []);

function addMemberInvite(identifier = null, displayName = null, displaySub = null) {
    const input = document.getElementById('invite-member-input');
    const dropdown = document.getElementById('member-dropdown');
    const val = (identifier !== null ? identifier : (input.value || '')).trim();
    if (!val) return;

    const list = document.getElementById('invited-members-list');
    const existing = Array.from(list.querySelectorAll('input[name="member_identifiers[]"]')).map(el => el.value.toLowerCase());
    if (existing.includes(val.toLowerCase())) {
        input.value = '';
        if (dropdown) dropdown.classList.add('hidden');
        return;
    }

    const matched = availableStudents.find(s =>
        (s.nim && s.nim.toLowerCase() === val.toLowerCase()) ||
        (s.email && s.email.toLowerCase() === val.toLowerCase()) ||
        (s.name && s.name.toLowerCase() === val.toLowerCase())
    );

    const finalIdentifier = matched ? (matched.nim || matched.email) : val;
    if (existing.includes(finalIdentifier.toLowerCase())) {
        input.value = '';
        if (dropdown) dropdown.classList.add('hidden');
        return;
    }

    const title = displayName || (matched ? matched.name : val);
    const subtitle = displaySub || (matched ? `${matched.nim ?? '-'} • ${matched.prodi ?? 'Mahasiswa'} (${matched.angkatan ?? '-'})` : 'Akan diundang saat kelompok dibuat');

    const row = document.createElement('div');
    row.className = 'flex items-center justify-between p-3.5 rounded-xl bg-white border border-slate-200/80';
    row.innerHTML = `
        <div class="flex items-center gap-3">
            <div class="w-9 h-9 rounded-full bg-slate-100 text-slate-700 font-bold text-xs flex items-center justify-center">+</div>
            <div>
                <h4 class="font-bold text-xs text-slate-900"></h4>
                <p class="text-[11px] text-slate-500 mt-0.5 tabular-nums"></p>
            </div>
        </div>
        <div class="flex items-center gap-3 shrink-0">
            <span class="px-2.5 py-0.5 rounded-full text-[11px] font-semibold bg-amber-50 text-amber-700 ring-1 ring-inset ring-amber-600/20">Siap diundang</span>
            <button type="button" onclick="this.closest('div.rounded-xl').remove()" class="text-xs text-rose-600 hover:text-rose-700 font-semibold">Hapus</button>
        </div>
        <input type="hidden" name="member_identifiers[]" value="">
    `;
    row.querySelector('h4').textContent = title;
    row.querySelector('p').textContent = subtitle;
    row.querySelector('input[name="member_identifiers[]"]').value = finalIdentifier;
    list.appendChild(row);
    input.value = '';
    if (dropdown) dropdown.classList.add('hidden');
}

(function initMemberDropdown() {
    const input = document.getElementById('invite-member-input');
    const dropdown = document.getElementById('member-dropdown');
    if (!input || !dropdown) return;

    function renderDropdown(query) {
        const q = (query || '').trim().toLowerCase();
        if (!q) {
            dropdown.classList.add('hidden');
            return;
        }
        const existing = Array.from(document.querySelectorAll('input[name="member_identifiers[]"]')).map(el => el.value.toLowerCase());

        const filtered = availableStudents.filter(s => {
            const idVal = (s.nim || s.email || '').toLowerCase();
            if (existing.includes(idVal)) return false;
            return (s.name && s.name.toLowerCase().includes(q)) ||
                   (s.nim && s.nim.toLowerCase().includes(q)) ||
                   (q.includes('@') && s.email && s.email.toLowerCase().includes(q));
        }).slice(0, 8);

        if (filtered.length === 0) {
            dropdown.innerHTML = `<div class="px-3.5 py-2.5 text-xs text-slate-400">Tidak ada mahasiswa yang cocok.</div>`;
        } else {
            dropdown.innerHTML = '';
            filtered.forEach(s => {
                const btn = document.createElement('button');
                btn.type = 'button';
                btn.className = 'w-full text-left px-3.5 py-2.5 hover:bg-indigo-50/60 transition-colors flex items-center justify-between gap-2';
                btn.innerHTML = `
                    <div>
                        <div class="text-xs font-semibold text-slate-800"></div>
                        <div class="text-[11px] text-slate-400 tabular-nums"></div>
                    </div>
                    <span class="text-[11px] font-semibold text-indigo-600 shrink-0">+ Pilih</span>
                `;
                btn.querySelector('.text-slate-800').textContent = s.name;
                btn.querySelector('.text-slate-400').textContent = `${s.nim ?? '-'} • ${s.prodi ?? s.email} • Angkatan ${s.angkatan ?? '-'}`;
                btn.addEventListener('click', () => {
                    addMemberInvite(s.nim || s.email, s.name, `${s.nim ?? '-'} • ${s.prodi ?? 'Mahasiswa'} (${s.angkatan ?? '-'})`);
                });
                dropdown.appendChild(btn);
            });
        }
        dropdown.classList.remove('hidden');
    }

    input.addEventListener('focus', () => renderDropdown(input.value));
    input.addEventListener('input', () => renderDropdown(input.value));
    document.addEventListener('click', (e) => {
        if (!input.contains(e.target) && !dropdown.contains(e.target)) {
            dropdown.classList.add('hidden');
        }
    });
})();
</script>
@endsection
