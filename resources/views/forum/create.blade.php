@extends('layouts.app')

@section('title', 'Buat Postingan Forum')

@section('content')
<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-6 sm:py-8 space-y-6">

    <!-- 1. HEADER SECTION -->
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div class="min-w-0">
            <span class="text-[11px] font-semibold uppercase tracking-wider text-indigo-600">
                Forum Matchmaking
            </span>
            <h1 class="text-xl sm:text-2xl font-bold tracking-tight text-slate-900 leading-snug mt-1">
                Buat postingan baru.
            </h1>
            <p class="text-sm text-slate-600 leading-relaxed max-w-2xl mt-1">
                Publikasikan pencarian rekan tim atau tawarkan keahlianmu kepada kelompok yang membuka rekrutmen.
            </p>
        </div>

        <div class="shrink-0">
            <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-semibold bg-slate-100 text-slate-600 ring-1 ring-inset ring-slate-200 whitespace-nowrap shrink-0">
                <span class="w-1.5 h-1.5 rounded-full bg-indigo-500"></span>
                <span>Draf postingan baru</span>
            </span>
        </div>
    </div>

    <!-- 2. TWO COLUMNS LAYOUT -->
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">

        <!-- Kiri: Form Utama (8 cols) -->
        <div class="lg:col-span-8 min-w-0 space-y-6">
            <form action="{{ route('forum.store') }}" method="POST" class="space-y-6">
                @csrf

                <div class="bg-white rounded-2xl border border-slate-200/80 p-6 shadow-[0_1px_2px_rgba(15,23,42,0.03),0_8px_20px_-6px_rgba(15,23,42,0.05)] space-y-5">

                    <!-- Pilihan Tipe Postingan -->
                    @php
                        $remainingSlots = ($isLeader && $myActiveGroup)
                            ? max(0, (int) $myActiveGroup->max_members - (int) $myActiveGroup->activeMembers->count())
                            : 0;
                        $canPostCariAnggota = $isLeader && $myActiveGroup && $remainingSlots > 0;
                        $canPostCariKelompok = !$myActiveGroup;
                        $selectedType = old('type', $canPostCariAnggota ? 'cari_anggota' : ($canPostCariKelompok ? 'cari_kelompok' : $defaultType));
                    @endphp
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 uppercase tracking-wider mb-2">
                            Jenis postingan <span class="text-rose-500">*</span>
                        </label>
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                            <!-- Cari Anggota -->
                            <label class="p-4 rounded-xl border transition-all {{ $canPostCariAnggota ? 'cursor-pointer has-checked:border-indigo-600 has-checked:bg-indigo-50/40 border-slate-200' : 'opacity-60 bg-slate-50 border-slate-200 cursor-not-allowed' }}">
                                <div class="flex items-center justify-between">
                                    <span class="font-bold text-xs text-slate-900">Butuh Anggota</span>
                                    <input type="radio"
                                           name="type"
                                           value="cari_anggota"
                                           {{ $selectedType === 'cari_anggota' && $canPostCariAnggota ? 'checked' : '' }}
                                           {{ !$canPostCariAnggota ? 'disabled' : '' }}
                                           onchange="toggleTypeFields('cari_anggota')"
                                           class="text-indigo-600 focus:ring-indigo-500">
                                </div>
                                <p class="text-[11px] text-slate-500 mt-1">
                                    Khusus ketua kelompok yang masih memiliki slot kosong untuk menambah anggota tim magang.
                                </p>
                                @if($isLeader && $myActiveGroup)
                                    <span class="inline-block mt-2 max-w-full break-words text-[11px] font-semibold {{ $remainingSlots > 0 ? 'text-indigo-700 bg-indigo-50 ring-indigo-600/20' : 'text-rose-700 bg-rose-50 ring-rose-600/20' }} ring-1 ring-inset px-2 py-0.5 rounded font-sans tabular-nums">
                                        {{ $myActiveGroup->name }} (Sisa {{ $remainingSlots }} slot)
                                    </span>
                                @endif
                            </label>

                            <!-- Cari Kelompok -->
                            <label class="p-4 rounded-xl border transition-all {{ $canPostCariKelompok ? 'border-slate-200 cursor-pointer has-checked:border-indigo-600 has-checked:bg-indigo-50/40' : 'opacity-60 bg-slate-50 border-slate-200 cursor-not-allowed' }}">
                                <div class="flex items-center justify-between">
                                    <span class="font-bold text-xs text-slate-900">Cari Kelompok</span>
                                    <input type="radio"
                                           name="type"
                                           value="cari_kelompok"
                                           {{ $selectedType === 'cari_kelompok' && $canPostCariKelompok ? 'checked' : '' }}
                                           {{ !$canPostCariKelompok ? 'disabled' : '' }}
                                           onchange="toggleTypeFields('cari_kelompok')"
                                           class="text-indigo-600 focus:ring-indigo-500">
                                </div>
                                <p class="text-[11px] text-slate-500 mt-1">
                                    {{ $canPostCariKelompok ? 'Untuk mahasiswa mandiri yang sedang mencari kelompok magang.' : 'Tidak tersedia karena Anda sudah tergabung dalam kelompok aktif.' }}
                                </p>
                                <span class="inline-block mt-2 max-w-full break-words text-[11px] font-semibold text-emerald-700 bg-emerald-50 ring-1 ring-inset ring-emerald-600/20 px-2 py-0.5 rounded">
                                    {{ $currentUser->name }} &bull; {{ $currentUser->prodi ?? 'Informatika' }}
                                </span>
                            </label>
                        </div>
                    </div>

                    <!-- Judul Postingan -->
                    <div class="space-y-1.5">
                        <label class="block text-xs font-semibold text-slate-700 uppercase tracking-wider">
                            Judul postingan <span class="text-rose-500">*</span>
                        </label>
                        <input type="text"
                               name="title"
                               value="{{ old('title') }}"
                               required
                               placeholder="Contoh: Butuh 1 Frontend Developer (React/Tailwind) untuk Tim Cakrawala"
                               class="w-full text-xs sm:text-sm bg-slate-50/70 focus:bg-white border border-slate-200 rounded-xl px-3.5 py-2.5 text-slate-900 focus:border-indigo-500 focus:ring-4 focus:ring-indigo-500/15 focus:outline-none transition-all">
                    </div>

                    <!-- Bidang Kerja & Target Instansi -->
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div class="space-y-1.5">
                            <label class="block text-xs font-semibold text-slate-700 uppercase tracking-wider">
                                Bidang keahlian
                            </label>
                            <input type="text"
                                   name="field"
                                   value="{{ old('field') }}"
                                   list="fieldList"
                                   placeholder="Frontend, Backend, UI/UX..."
                                   class="w-full text-xs sm:text-sm bg-slate-50/70 focus:bg-white border border-slate-200 rounded-xl px-3.5 py-2.5 text-slate-900 focus:border-indigo-500 focus:ring-4 focus:ring-indigo-500/15 focus:outline-none transition-all">
                            <datalist id="fieldList">
                                <option value="Frontend Developer">
                                <option value="Backend Developer">
                                <option value="UI/UX Designer">
                                <option value="Data Science & AI">
                                <option value="Cyber Security">
                                <option value="Mobile App Developer">
                                <option value="System Analyst & SPBE">
                            </datalist>
                        </div>

                        <div class="space-y-1.5">
                            <label class="block text-xs font-semibold text-slate-700 uppercase tracking-wider">
                                Target mitra yang diminati
                            </label>
                            <input type="text"
                                   name="target_company"
                                   value="{{ old('target_company') }}"
                                   list="companyList"
                                   placeholder="Diskominfo, PT Telkom, dsb..."
                                   class="w-full text-xs sm:text-sm bg-slate-50/70 focus:bg-white border border-slate-200 rounded-xl px-3.5 py-2.5 text-slate-900 focus:border-indigo-500 focus:ring-4 focus:ring-indigo-500/15 focus:outline-none transition-all">
                            <datalist id="companyList">
                                @foreach($companies as $comp)
                                    <option value="{{ $comp->name }}">
                                @endforeach
                            </datalist>
                        </div>
                    </div>

                    <!-- Jumlah Anggota -->
                    <div id="slotFieldWrapper" class="space-y-1.5 {{ $selectedType === 'cari_anggota' && $canPostCariAnggota ? '' : 'hidden' }}">
                        <label class="block text-xs font-semibold text-slate-700 uppercase tracking-wider">
                            Jumlah slot anggota yang dicari
                        </label>
                        <input type="number"
                               name="slots_needed"
                               min="1"
                               max="{{ max(1, $remainingSlots ?: 5) }}"
                               value="{{ old('slots_needed', max(1, $remainingSlots ?: 1)) }}"
                               class="w-32 text-xs sm:text-sm tabular-nums bg-slate-50/70 focus:bg-white border border-slate-200 rounded-xl px-3.5 py-2.5 text-slate-900 focus:border-indigo-500 focus:ring-4 focus:ring-indigo-500/15 focus:outline-none">
                    </div>

                    <!-- Deskripsi & Kriteria -->
                    <div class="space-y-1.5">
                        <label class="block text-xs font-semibold text-slate-700 uppercase tracking-wider">
                            Deskripsi kriteria / profil keahlian <span class="text-rose-500">*</span>
                        </label>
                        <textarea name="body"
                                  rows="4"
                                  required
                                  placeholder="Jelaskan kebutuhan teknis, komitmen waktu kerja, atau perkenalkan portofolio keahlian Anda..."
                                  class="w-full text-xs sm:text-sm bg-slate-50/70 focus:bg-white border border-slate-200 rounded-xl p-3.5 text-slate-900 focus:border-indigo-500 focus:ring-4 focus:ring-indigo-500/15 focus:outline-none transition-all">{{ old('body') }}</textarea>
                    </div>

                </div>

                <!-- Form Bottom Actions -->
                <div class="flex items-center justify-between pt-1">
                    <span class="text-xs text-slate-400">* Wajib diisi</span>
                    <div class="flex items-center gap-3">
                        <a href="{{ route('forum.index') }}" class="px-4 py-2.5 rounded-xl border border-slate-200 bg-white hover:bg-slate-50 text-slate-700 text-xs font-semibold shadow-2xs transition-colors">
                            Batal
                        </a>
                        <button type="submit" class="px-5 py-2.5 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-semibold shadow-xs focus:outline-none focus:ring-4 focus:ring-indigo-500/15 transition-all">
                            Terbitkan postingan
                        </button>
                    </div>
                </div>

            </form>
        </div>

        <!-- Kanan: WhatsApp & Etika Panduan (4 cols) -->
        <div class="lg:col-span-4 min-w-0 space-y-6">
            <div class="bg-emerald-50/70 ring-1 ring-inset ring-emerald-600/20 rounded-2xl p-5 space-y-2">
                <div class="flex items-center gap-2 text-emerald-800 text-xs font-bold">
                    <svg class="w-4 h-4 fill-current shrink-0" viewBox="0 0 24 24">
                        <path d="M.057 24l1.687-6.163c-1.041-1.804-1.588-3.849-1.587-5.946.003-6.556 5.338-11.891 11.893-11.891 3.181.001 6.167 1.24 8.413 3.488 2.245 2.248 3.481 5.236 3.48 8.414-.003 6.557-5.338 11.892-11.893 11.892-1.99-.001-3.951-.5-5.688-1.448l-6.305 1.654zm6.597-3.807c1.676.995 3.276 1.591 5.392 1.592 5.448 0 9.886-4.434 9.889-9.885.002-5.462-4.415-9.89-9.881-9.892-5.452 0-9.887 4.434-9.889 9.884-.001 2.225.651 3.891 1.746 5.634l-.999 3.648 3.742-.981zm11.387-5.464c-.074-.124-.272-.198-.57-.347-.297-.149-1.758-.868-2.031-.967-.272-.099-.47-.149-.669.149-.198.297-.768.967-.941 1.165-.173.198-.347.223-.644.074-.297-.149-1.255-.462-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.297-.347.446-.521.151-.172.2-.296.3-.495.099-.198.05-.372-.025-.521-.075-.148-.669-1.611-.916-2.206-.242-.579-.487-.501-.669-.51l-.57-.01c-.198 0-.52.074-.792.372s-1.04 1.016-1.04 2.479 1.065 2.876 1.213 3.074c.149.198 2.095 3.2 5.076 4.487.709.306 1.263.489 1.694.626.712.226 1.36.194 1.872.118.571-.085 1.758-.719 2.006-1.413.248-.695.248-1.29.173-1.414z"/>
                    </svg>
                    <span>Konektivitas WhatsApp Otomatis</span>
                </div>
                <p class="text-xs text-emerald-900 leading-relaxed">
                    Nomor kontak Anda (<span class="font-sans font-semibold tabular-nums">{{ $currentUser->phone ?? 'Belum diisi' }}</span>) akan diubah menjadi tautan direct chat WhatsApp bagi rekan yang berminat.
                </p>
            </div>

            <div class="bg-white rounded-2xl border border-slate-200/80 p-6 shadow-[0_1px_2px_rgba(15,23,42,0.03),0_8px_20px_-6px_rgba(15,23,42,0.05)] space-y-4">
                <h3 class="font-semibold text-slate-900 text-base tracking-normal">Panduan postingan</h3>

                <div class="space-y-3 text-xs">
                    <div>
                        <h4 class="font-bold text-slate-900">Judul jelas &amp; spesifik</h4>
                        <p class="text-slate-500 mt-0.5">Sebutkan peran atau target instansi yang jelas.</p>
                    </div>

                    <div class="pt-2 border-t border-slate-100">
                        <h4 class="font-bold text-slate-900">Cantumkan keterampilan</h4>
                        <p class="text-slate-500 mt-0.5">Jelaskan keahlian teknis, framework, atau portofolio.</p>
                    </div>

                    <div class="pt-2 border-t border-slate-100">
                        <h4 class="font-bold text-slate-900">Perbarui status</h4>
                        <p class="text-slate-500 mt-0.5">Tandai postingan selesai setelah menemukan rekan tim.</p>
                    </div>
                </div>
            </div>
        </div>

    </div>

    <!-- 3. FOOTER -->
    <div class="flex flex-col sm:flex-row items-center justify-between gap-2 pt-2 text-xs text-slate-400">
        <div>Forum Matchmaking &bull; SI-MAGANG</div>
        <div class="tabular-nums">{{ now()->translatedFormat('d M Y • H.i') }} WIB</div>
    </div>

</div>

@push('scripts')
<script>
    function toggleTypeFields(type) {
        const slotWrapper = document.getElementById('slotFieldWrapper');
        if (!slotWrapper) return;
        if (type === 'cari_anggota') {
            slotWrapper.classList.remove('hidden');
        } else {
            slotWrapper.classList.add('hidden');
        }
    }
</script>
@endpush
@endsection
