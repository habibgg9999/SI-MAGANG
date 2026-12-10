@extends('layouts.app')

@section('title', 'Reset Password — SIMAGANG')

@section('content')
<div class="max-w-md mx-auto px-4 sm:px-6 pt-12 pb-16 space-y-6">
    <div class="bg-white rounded-2xl p-7 sm:p-9 border border-slate-200/80 shadow-[0_1px_2px_rgba(15,23,42,0.03),0_8px_20px_-6px_rgba(15,23,42,0.05)] space-y-6">
        <div class="space-y-1.5 text-center">
            <div class="w-11 h-11 rounded-xl bg-indigo-50 text-indigo-600 ring-1 ring-inset ring-indigo-600/20 flex items-center justify-center mx-auto">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/>
                </svg>
            </div>
            <h1 class="text-xl sm:text-2xl font-bold tracking-tight text-slate-900 leading-snug pt-1">Buat Kata Sandi Baru</h1>
            <p class="text-sm text-slate-600 leading-relaxed max-w-2xl">Masukkan kata sandi baru untuk mengamankan akun SI-MAGANG Anda.</p>
        </div>

        <form action="{{ route('password.update') }}" method="POST" class="space-y-4">
            @csrf
            <input type="hidden" name="token" value="{{ $token }}">

            <div class="space-y-1.5">
                <label for="email" class="block text-[11px] font-semibold uppercase tracking-wider text-slate-500">Alamat Email</label>
                <input type="email" id="email" name="email" value="{{ old('email', $email) }}" required
                       class="w-full h-10 px-4 py-2.5 rounded-xl bg-slate-50/70 focus:bg-white border border-slate-200 text-sm text-slate-900 focus:border-indigo-500 focus:ring-4 focus:ring-indigo-500/15 focus:outline-none transition-all">
                @error('email')
                    <p class="text-xs text-rose-600 font-medium">{{ $message }}</p>
                @enderror
            </div>

            <div class="space-y-1.5">
                <label for="password" class="block text-[11px] font-semibold uppercase tracking-wider text-slate-500">Kata Sandi Baru</label>
                <input type="password" id="password" name="password" required
                       class="w-full h-10 px-4 py-2.5 rounded-xl bg-slate-50/70 focus:bg-white border border-slate-200 text-sm text-slate-900 focus:border-indigo-500 focus:ring-4 focus:ring-indigo-500/15 focus:outline-none transition-all">
                @error('password')
                    <p class="text-xs text-rose-600 font-medium">{{ $message }}</p>
                @enderror
            </div>

            <div class="space-y-1.5">
                <label for="password_confirmation" class="block text-[11px] font-semibold uppercase tracking-wider text-slate-500">Konfirmasi Kata Sandi</label>
                <input type="password" id="password_confirmation" name="password_confirmation" required
                       class="w-full h-10 px-4 py-2.5 rounded-xl bg-slate-50/70 focus:bg-white border border-slate-200 text-sm text-slate-900 focus:border-indigo-500 focus:ring-4 focus:ring-indigo-500/15 focus:outline-none transition-all">
            </div>

            <button type="submit" class="w-full h-10 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white font-semibold text-sm shadow-xs focus:outline-none focus:ring-4 focus:ring-indigo-500/15 transition-all whitespace-nowrap shrink-0">
                Simpan Kata Sandi Baru
            </button>
        </form>
    </div>
</div>
@endsection
