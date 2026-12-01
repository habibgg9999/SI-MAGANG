@extends('layouts.app')

@section('title', 'Buat Kelompok Baru')

@section('content')
<div class="px-6 sm:px-8 pt-6 space-y-6 max-w-7xl">

    <!-- 1. HEADER SECTION -->
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
            <span class="text-[11px] font-extrabold uppercase tracking-wider text-indigo-600">
                Kelompok Baru
            </span>
            <h1 class="text-2xl sm:text-3xl font-extrabold text-slate-900 tracking-tight mt-1">
                Satukan tujuan, bentuk timmu.
            </h1>
            <p class="text-xs sm:text-sm text-slate-500 font-medium mt-1">
                Lengkapi identitas, undang anggota, lalu tentukan preferensi magang kelompok.
            </p>
        </div>

        <div class="shrink-0 text-xs text-slate-400 font-medium">
            Draf kelompok baru
        </div>
    </div>

    <!-- 2. TWO COLUMNS LAYOUT -->
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">

        <!-- Kiri: Form Utama (7-8 cols) -->
        <div class="lg:col-span-8 space-y-6">
            <form action="{{ route('groups.store') }}" method="POST" class="space-y-6">
                @csrf
                <input type="hidden" name="max_members" value="5">

                @if ($errors->any())
                    <div class="bg-red-50 border border-red-200 text-red-700 rounded-xl p-4 text-sm space-y-1">
                        <div class="font-semibold">Gagal membuat kelompok:</div>
                        <ul class="list-disc list-inside space-y-0.5">
                            @foreach ($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                <!-- Card 1: Identitas & Preferensi -->
                <div class="bg-white rounded-2xl border border-slate-200/80 p-6 shadow-sm space-y-4">
                    <h3 class="font-bold text-slate-900 text-base">Identitas & preferensi magang</h3>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1.5">
                                Nama kelompok *
                            </label>
                            <input type="text" 
                                   name="name" 
                                   value="{{ old('name', 'Tim Lentera') }}" 
                                   required 
                                   placeholder="Masukkan nama kelompok..." 
                                   class="w-full text-xs bg-slate-50 border border-slate-200 rounded-xl px-3.5 py-2.5 text-slate-900 focus:bg-white focus:outline-hidden focus:ring-2 focus:ring-indigo-500">
                        </div>

                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1.5">
                                Program studi *
                            </label>
                            <select name="prodi" class="w-full text-xs bg-slate-50 border border-slate-200 rounded-xl px-3.5 py-2.5 text-slate-900 cursor-pointer focus:bg-white focus:outline-hidden focus:ring-2 focus:ring-indigo-500">
                                <option value="Informatika">Informatika</option>
                                <option value="Sistem Informasi">Sistem Informasi</option>
                            </select>
                        </div>
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1.5">
                            Deskripsi kelompok
                        </label>
                        <textarea name="description" 
                                  rows="3" 
                                  placeholder="Jelaskan fokus atau preferensi proyek magang tim..." 
                                  class="w-full text-xs bg-slate-50 border border-slate-200 rounded-xl p-3.5 text-slate-900 focus:bg-white focus:outline-hidden focus:ring-2 focus:ring-indigo-500">Tim yang berfokus pada pengembangan sistem informasi dan pengalaman pengguna untuk layanan publik.</textarea>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1.5">
                                Bidang magang * <span class="text-slate-400 font-normal">(bisa pilih lebih dari satu)</span>
                            </label>
                            <div class="grid grid-cols-2 gap-1.5">
                                @foreach(['Sistem Informasi', 'Web Development', 'Jaringan Komputer', 'Multimedia & Desain', 'Mobile Development', 'Keamanan Siber'] as $opt)
                                    <label class="flex items-center gap-2 px-2.5 py-2 rounded-xl border border-slate-200 bg-slate-50 hover:bg-indigo-50/50 cursor-pointer text-xs text-slate-700">
                                        <input type="checkbox" name="fields[]" value="{{ $opt }}" class="rounded border-slate-300 text-indigo-600 focus:ring-indigo-500">
                                        <span class="truncate">{{ $opt }}</span>
                                    </label>
                                @endforeach
                                <label class="col-span-2 flex items-center gap-2 px-2.5 py-2 rounded-xl border border-slate-200 bg-slate-50 hover:bg-indigo-50/50 cursor-pointer text-xs text-slate-700">
                                    <input type="checkbox" id="other-field-toggle" onchange="document.getElementById('other-field-input').classList.toggle('hidden', !this.checked)" class="rounded border-slate-300 text-indigo-600 focus:ring-indigo-500">
                                    <span>Dan lainnya</span>
                                </label>
                            </div>
                            <input type="text" id="other-field-input" name="other_field" placeholder="Tuliskan bidang magang lainnya..."
                                   class="hidden mt-2 w-full text-xs bg-slate-50 border border-slate-200 rounded-xl px-3.5 py-2 text-slate-900 focus:bg-white focus:outline-hidden focus:ring-2 focus:ring-indigo-500">
                        </div>

                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1.5">
                                Periode magang *
                            </label>
                            <select name="period" class="w-full text-xs bg-slate-50 border border-slate-200 rounded-xl px-3.5 py-2.5 text-slate-900 cursor-pointer focus:bg-white focus:outline-hidden focus:ring-2 focus:ring-indigo-500">
                                <option value="Januari – Maret 2027">Januari – Maret 2027</option>
                                <option value="Juli – September 2027">Juli – September 2027</option>
                            </select>
                        </div>
                    </div>
                </div>

                <!-- Card 2: Undang Anggota -->
                <div class="bg-white rounded-2xl border border-slate-200/80 p-6 shadow-sm space-y-4">
                    <h3 class="font-bold text-slate-900 text-base">Undang anggota melalui NIM atau nama</h3>

                    <div class="flex items-center gap-2">
                        <div class="relative flex-1">
                            <div class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none text-slate-400">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
                            </div>
                            <input type="text" 
                                   id="invite-member-input"
                                   autocomplete="off"
                                   placeholder="Cari nama atau NIM mahasiswa..." 
                                   class="w-full pl-10 pr-4 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-xs text-slate-800 placeholder-slate-400 focus:outline-hidden focus:ring-2 focus:ring-indigo-500">
                            <div id="member-dropdown" class="hidden absolute z-20 left-0 right-0 mt-1.5 bg-white border border-slate-200 rounded-xl shadow-lg max-h-56 overflow-y-auto divide-y divide-slate-100"></div>
                        </div>
                        <button type="button" onclick="addMemberInvite()" class="px-4 py-2.5 bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-bold rounded-xl transition-colors shrink-0">
                            + Tambah
                        </button>
                    </div>

                    <!-- Member List -->
                    @php
                        $me = auth()->user();
                        $initials = $me ? collect(explode(' ', trim($me->name)))->map(fn($w) => strtoupper(substr($w, 0, 1)))->take(2)->implode('') : 'M';
                    @endphp
                    <div id="invited-members-list" class="space-y-3 pt-2">
                        <!-- Member 1: Leader (Anda) -->
                        <div class="flex items-center justify-between p-3 rounded-xl bg-slate-50 border border-slate-100">
                            <div class="flex items-center gap-3">
                                <div class="w-8 h-8 rounded-full bg-indigo-50 text-indigo-700 font-bold text-xs flex items-center justify-center">
                                    {{ $initials }}
                                </div>
                                <div>
                                    <h4 class="font-bold text-xs text-slate-900">{{ $me?->name ?? 'Mahasiswa' }} (Anda)</h4>
                                    <p class="text-[11px] text-slate-400 mt-0.5">{{ $me?->nim ?? '-' }} • Ketua kelompok</p>
                                </div>
                            </div>
                            <span class="px-2.5 py-0.5 rounded-full text-[10px] font-semibold bg-slate-200 text-slate-600">
                                Otomatis
                            </span>
                        </div>
                    </div>

                    <p class="text-[11px] text-slate-400 pt-2 border-t border-slate-100">
                        1 anggota (Anda sebagai Ketua) • Anggota tambahan dapat diundang setelah kelompok dibuat.
                    </p>
                </div>

                <!-- Form Bottom Actions -->
                <div class="flex items-center justify-between pt-2">
                    <span class="text-xs text-slate-400">* Wajib diisi</span>
                    <div class="flex items-center gap-3">
                        <a href="{{ route('groups.index') }}" class="px-5 py-2.5 rounded-xl border border-slate-200 hover:bg-slate-50 text-slate-700 text-xs font-bold transition-colors">
                            Batal
                        </a>
                        <button type="submit" class="px-6 py-2.5 rounded-xl bg-[#4338ca] hover:bg-[#3730a3] text-white text-xs font-bold shadow-sm transition-all">
                            Buat kelompok
                        </button>
                    </div>
                </div>

            </form>
        </div>

        <!-- Kanan: Guidance & Preview (4-5 cols) -->
        <div class="lg:col-span-4 space-y-6">
            
            <!-- Panduan Sebelum Membuat Kelompok -->
            <div class="bg-white rounded-2xl border border-slate-200/80 p-6 shadow-sm space-y-4">
                <h3 class="font-bold text-slate-900 text-base">Sebelum membuat kelompok</h3>

                <div class="space-y-4 text-xs">
                    <div class="flex items-start gap-3">
                        <div class="w-6 h-6 rounded-full bg-slate-100 text-slate-700 font-bold text-xs flex items-center justify-center shrink-0 mt-0.5">
                            1
                        </div>
                        <div>
                            <h4 class="font-bold text-slate-900">Pilih rekan satu tujuan</h4>
                            <p class="text-slate-500 mt-0.5">Kelompok berisi 3–4 mahasiswa dari program studi yang sesuai.</p>
                        </div>
                    </div>

                    <div class="flex items-start gap-3">
                        <div class="w-6 h-6 rounded-full bg-slate-100 text-slate-700 font-bold text-xs flex items-center justify-center shrink-0 mt-0.5">
                            2
                        </div>
                        <div>
                            <h4 class="font-bold text-slate-900">Konfirmasi keanggotaan</h4>
                            <p class="text-slate-500 mt-0.5">Anggota perlu menerima undangan sebelum pengajuan dikirim.</p>
                        </div>
                    </div>

                    <div class="flex items-start gap-3">
                        <div class="w-6 h-6 rounded-full bg-slate-100 text-slate-700 font-bold text-xs flex items-center justify-center shrink-0 mt-0.5">
                            3
                        </div>
                        <div>
                            <h4 class="font-bold text-slate-900">Lanjutkan ke Radar Kuota</h4>
                            <p class="text-slate-500 mt-0.5">Pilih mitra dan lengkapi dokumen setelah kelompok siap.</p>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Satu Pengajuan Aktif Alert -->
            <div class="bg-amber-50/70 border border-amber-200/80 rounded-2xl p-5 space-y-2">
                <div class="flex items-center gap-2 text-amber-800 text-xs font-bold">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                    <span>Satu pengajuan aktif</span>
                </div>
                <p class="text-xs text-amber-900/80 leading-relaxed">
                    Pastikan seluruh anggota kelompok menyetujui undangan sebelum mengajukan magang ke instansi.
                </p>
            </div>

            <!-- Ringkasan Draf Card -->
            <div class="bg-white rounded-2xl border border-slate-200/80 p-6 shadow-sm space-y-3 text-xs">
                <h3 class="font-bold text-slate-900 text-base">Ringkasan draf</h3>
                
                <div>
                    <span class="text-slate-400 block text-[11px]">Ketua</span>
                    <span class="font-bold text-slate-900 mt-0.5 block">{{ auth()->user()?->name ?? 'Mahasiswa' }}</span>
                </div>

                <div class="pt-2 border-t border-slate-100">
                    <span class="text-slate-400 block text-[11px]">Program Studi</span>
                    <span class="font-semibold text-slate-800 mt-0.5 block">{{ auth()->user()?->prodi ?? '-' }}</span>
                </div>

                <p class="text-[11px] text-slate-400 pt-1">
                    Belum ada undangan terkirim.
                </p>
            </div>

        </div>

    </div>

    <!-- 3. FOOTER -->
    <div class="flex flex-col sm:flex-row items-center justify-between gap-2 pt-4 text-xs text-slate-400 font-normal">
        <div>Data contoh • Nama, kuota, dan status bersifat ilustratif.</div>
        <div>14 Nov 2026 • 09.00 WIB</div>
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
    const subtitle = displaySub || (matched ? `${matched.nim ?? '-'} • ${matched.prodi ?? 'Mahasiswa'}` : 'Akan ditambahkan saat kelompok dibuat');

    const row = document.createElement('div');
    row.className = 'flex items-center justify-between p-3 rounded-xl bg-white border border-slate-200/80';
    row.innerHTML = `
        <div class="flex items-center gap-3">
            <div class="w-8 h-8 rounded-full bg-slate-100 text-slate-700 font-bold text-xs flex items-center justify-center">+</div>
            <div>
                <h4 class="font-bold text-xs text-slate-900"></h4>
                <p class="text-[11px] text-slate-400 mt-0.5"></p>
            </div>
        </div>
        <div class="flex items-center gap-3">
            <span class="px-2.5 py-0.5 rounded-full text-[10px] font-semibold bg-amber-50 text-amber-700 border border-amber-200">Siap diundang</span>
            <button type="button" onclick="this.closest('div.rounded-xl').remove()" class="text-xs text-rose-500 hover:text-rose-700 font-medium">Hapus</button>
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
                        <div class="text-[11px] text-slate-400"></div>
                    </div>
                    <span class="text-[10px] font-semibold text-indigo-600 shrink-0">+ Pilih</span>
                `;
                btn.querySelector('.text-slate-800').textContent = s.name;
                btn.querySelector('.text-slate-400').textContent = `${s.nim ?? '-'} • ${s.prodi ?? s.email}`;
                btn.addEventListener('click', () => {
                    addMemberInvite(s.nim || s.email, s.name, `${s.nim ?? '-'} • ${s.prodi ?? 'Mahasiswa'}`);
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
