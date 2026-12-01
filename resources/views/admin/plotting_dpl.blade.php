@extends('layouts.app')
@section('title', 'Plotting DPL — SIMAGANG Admin')

@section('content')
<div style="background:#F8FAFC; min-height:100vh;" class="px-4 py-8">
<div class="max-w-6xl mx-auto space-y-7">

    {{-- Header --}}
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
            <h1 class="text-2xl font-black tracking-tight" style="color:#4338ca;">Plotting DPL Manual</h1>
            <p class="text-sm text-slate-500">Penetapan Dosen Pembimbing Lapangan per kelompok magang yang sudah diterima</p>
        </div>
        <a href="{{ route('admin.dashboard') }}"
           class="px-5 py-2.5 rounded-full text-sm font-bold border inline-flex items-center gap-1.5"
           style="border-color:#4338ca; color:#4338ca;">
            ← Kembali ke Admin
        </a>
    </div>

    {{-- Flash --}}
    @if(session('success'))
        <div class="rounded-3xl px-5 py-3 text-sm font-semibold text-emerald-800"
             style="background:#D1FAE5; border:1px solid #6EE7B7;">✅ {{ session('success') }}</div>
    @endif
    @if(session('error'))
        <div class="rounded-3xl px-5 py-3 text-sm font-semibold text-rose-700"
             style="background:#FEE2E2; border:1px solid #FCA5A5;">⚠️ {{ session('error') }}</div>
    @endif

    {{-- Belum Punya DPL --}}
    <div class="rounded-3xl shadow-sm overflow-hidden" style="background:white; border:1px solid #e2e8f0;">
        <div class="px-6 py-5 border-b flex items-center justify-between" style="border-color:#e2e8f0; background:#e2e8f0;">
            <div>
                <h2 class="font-black text-base" style="color:#4338ca;">
                    ⏳ Belum Ada DPL
                    <span class="ml-2 px-2.5 py-0.5 rounded-full text-xs font-bold text-white"
                          style="background:#4338ca;">{{ $unassigned->count() }}</span>
                </h2>
                <p class="text-xs text-slate-500 mt-0.5">Kelompok yang sudah diterima namun belum ditetapkan DPL-nya.</p>
            </div>
        </div>

        @if($unassigned->isEmpty())
            <div class="py-10 text-center text-slate-400">
                <p class="text-3xl mb-2">🎉</p>
                <p class="font-semibold">Semua kelompok sudah memiliki DPL.</p>
            </div>
        @else
        <div class="divide-y" style="divide-color:#e2e8f0;">
            @foreach($unassigned as $app)
            <div class="px-6 py-5">
                <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-4">
                    <div class="space-y-1">
                        <div class="flex items-center gap-2 flex-wrap">
                            <span class="font-black text-slate-900">{{ $app->group->name }}</span>
                            <span class="text-xs px-2 py-0.5 rounded-full font-semibold text-emerald-700"
                                  style="background:#D1FAE5;">Diterima</span>
                            @if($app->loa_file)
                                <span class="text-xs px-2 py-0.5 rounded-full font-semibold text-blue-700"
                                      style="background:#DBEAFE;">📄 LOA Ada</span>
                            @endif
                        </div>
                        <p class="text-sm text-slate-600">🏢 {{ $app->company->name }} — {{ $app->company->city }}</p>
                        <div class="flex gap-1 flex-wrap mt-1">
                            @foreach($app->group->members as $m)
                                <span class="text-xs px-2 py-0.5 rounded-full text-slate-600"
                                      style="background:#e2e8f0;">{{ $m->name }}</span>
                            @endforeach
                        </div>
                    </div>

                    {{-- Form Assign DPL --}}
                    <form action="{{ route('admin.plotting-dpl.assign', $app) }}" method="POST"
                          class="flex items-center gap-2 shrink-0">
                        @csrf
                        <select name="dpl_id" required
                                class="text-sm rounded-2xl px-3 py-2.5 border focus:outline-none"
                                style="background:#F8FAFC; border-color:#e2e8f0; color:#111; min-width:200px;"
                                onfocus="this.style.borderColor='#4338ca'" onblur="this.style.borderColor='#e2e8f0'">
                            <option value="">— Pilih DPL —</option>
                            @foreach($dplUsers as $dpl)
                                <option value="{{ $dpl->id }}">{{ $dpl->name }}</option>
                            @endforeach
                        </select>
                        <button type="submit"
                                class="px-4 py-2.5 rounded-full text-xs font-extrabold text-white shadow whitespace-nowrap"
                                style="background:#4338ca;">
                            ✅ Tugaskan
                        </button>
                    </form>
                </div>
            </div>
            @endforeach
        </div>
        @endif
    </div>

    {{-- Sudah Ada DPL --}}
    <div class="rounded-3xl shadow-sm overflow-hidden" style="background:white; border:1px solid #e2e8f0;">
        <div class="px-6 py-5 border-b" style="border-color:#e2e8f0;">
            <h2 class="font-black text-base" style="color:#4338ca;">✅ Sudah Memiliki DPL</h2>
        </div>
        @if($assigned->isEmpty())
            <div class="py-8 text-center text-sm text-slate-400">Belum ada kelompok yang memiliki DPL.</div>
        @else
        <div class="overflow-x-auto">
        <table class="w-full text-sm">
            <thead style="background:#F8FAFC;">
                <tr>
                    @foreach(['Kelompok', 'Instansi', 'DPL', 'Mahasiswa', 'Surat Tugas'] as $h)
                    <th class="px-5 py-3 text-left text-xs font-extrabold uppercase tracking-widest text-slate-500">{{ $h }}</th>
                    @endforeach
                </tr>
            </thead>
            <tbody class="divide-y" style="divide-color:#e2e8f0;">
                @foreach($assigned as $app)
                <tr class="hover:bg-slate-50">
                    <td class="px-5 py-4 font-bold text-slate-900">{{ $app->group->name }}</td>
                    <td class="px-5 py-4 text-xs text-slate-600">{{ $app->company->name }}</td>
                    <td class="px-5 py-4">
                        <p class="font-semibold text-slate-900">{{ $app->dpl->name }}</p>
                        <p class="text-xs text-slate-400">{{ $app->dpl->email }}</p>
                    </td>
                    <td class="px-5 py-4">
                        <div class="flex gap-1 flex-wrap">
                            @foreach($app->group->members->take(3) as $m)
                                <span class="text-xs px-2 py-0.5 rounded-full text-slate-600"
                                      style="background:#e2e8f0;">{{ $m->name }}</span>
                            @endforeach
                            @if($app->group->members->count() > 3)
                                <span class="text-xs text-slate-400">+{{ $app->group->members->count() - 3 }} lainnya</span>
                            @endif
                        </div>
                    </td>
                    <td class="px-5 py-4">
                        @if(str_contains($app->notes ?? '', '[DPL_LETTER]'))
                            <a href="{{ route('admin.plotting-dpl.download-letter', $app) }}"
                               class="text-xs font-bold underline" style="color:#4338ca;">⬇️ Download</a>
                        @else
                            <span class="text-xs text-slate-400">—</span>
                        @endif
                    </td>
                </tr>
                @endforeach
            </tbody>
        </table>
        </div>
        <div class="px-6 py-4">{{ $assigned->links() }}</div>
        @endif
    </div>

    {{-- Info: Tambah DPL baru --}}
    <div class="rounded-3xl p-5 text-sm" style="background:#e2e8f0; border:1px solid #c3dfc9;">
        <p class="font-bold mb-1" style="color:#4338ca;">💡 Belum ada DPL di sistem?</p>
        <p class="text-slate-600 text-xs">
            Tambahkan akun dosen dengan role <code class="font-mono">dpl</code> melalui halaman
            <a href="{{ route('admin.dashboard') }}" class="underline font-semibold" style="color:#4338ca;">manajemen pengguna</a>.
            DPL akan otomatis muncul di dropdown di atas.
        </p>
    </div>

</div>
</div>
@endsection
