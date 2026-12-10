@extends('layouts.app')

@section('title', 'Lupa Password — SIMAGANG')

@section('content')
<div class="max-w-md mx-auto px-4 sm:px-6 pt-12 pb-16 space-y-6">
    <div class="bg-white rounded-2xl p-7 sm:p-9 border border-slate-200/80 shadow-[0_1px_2px_rgba(15,23,42,0.03),0_8px_20px_-6px_rgba(15,23,42,0.05)] space-y-6">
        <div class="space-y-1.5 text-center">
            <div class="w-11 h-11 rounded-xl bg-indigo-50 text-indigo-600 ring-1 ring-inset ring-indigo-600/20 flex items-center justify-center mx-auto">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M15 7a2 2 0 012 2m4 0a6 6 0 01-7.743 5.743L11 17H9v2H7v2H4a1 1 0 01-1-1v-2.586a1 1 0 01.293-.707l5.964-5.964A6 6 0 1121 9z"/>
                </svg>
            </div>
            <h1 class="text-xl sm:text-2xl font-bold tracking-tight text-slate-900 leading-snug pt-1">Lupa Kata Sandi</h1>
            <p class="text-sm text-slate-600 leading-relaxed max-w-2xl">Masukkan alamat email terdaftar untuk menerima tautan pengaturan ulang kata sandi.</p>
        </div>

        @if(session('status'))
            <div class="rounded-xl p-4 bg-emerald-50 ring-1 ring-inset ring-emerald-600/20 text-xs font-medium text-emerald-900 space-y-2">
                <p>{{ session('status') }}</p>
                @if(app()->environment('local', 'testing') && session('demo_reset_url'))
                    <p class="pt-2 border-t border-emerald-200/80">
                        Tautan lokal: <a href="{{ session('demo_reset_url') }}" class="underline font-semibold break-all">{{ session('demo_reset_url') }}</a>
                    </p>
                @endif
            </div>
        @endif

        <form action="{{ route('password.email') }}" method="POST" class="space-y-4">
            @csrf
            <div class="space-y-1.5">
                <label for="email" class="block text-[11px] font-semibold uppercase tracking-wider text-slate-500">Alamat Email</label>
                <input type="email" id="email" name="email" value="{{ old('email') }}" required
                       placeholder="nama@kampus.ac.id"
                       class="w-full h-10 px-4 py-2.5 rounded-xl bg-slate-50/70 focus:bg-white border border-slate-200 text-sm text-slate-900 focus:border-indigo-500 focus:ring-4 focus:ring-indigo-500/15 focus:outline-none transition-all">
                @error('email')
                    <p class="text-xs text-rose-600 font-medium">{{ $message }}</p>
                @enderror
            </div>
            <button type="submit" class="w-full h-10 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white font-semibold text-sm shadow-xs focus:outline-none focus:ring-4 focus:ring-indigo-500/15 transition-all whitespace-nowrap shrink-0">
                Kirim Tautan Pengaturan Ulang
            </button>
        </form>

        <div class="text-center text-xs pt-2 border-t border-slate-100">
            <a href="{{ route('login') }}" class="inline-flex items-center gap-1.5 text-indigo-600 hover:text-indigo-700 font-semibold">
                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M10 19l-7-7m0 0l7-7m-7 7h18"/>
                </svg>
                <span>Kembali ke Halaman Login</span>
            </a>
        </div>
    </div>
</div>
@endsection
