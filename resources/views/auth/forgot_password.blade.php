@extends('layouts.app')

@section('title', 'Lupa Password — SIMAGANG')

@section('content')
<div class="max-w-md mx-auto px-4 sm:px-6 pt-12 pb-16 space-y-6">
    <div class="bg-white rounded-3xl p-7 sm:p-9 border border-slate-200/80 shadow-sm space-y-6">
        <div class="space-y-1.5 text-center">
            <h1 class="text-2xl font-black text-slate-900">Lupa Password</h1>
            <p class="text-xs text-slate-500">Masukkan email terdaftar untuk menerima tautan reset password.</p>
        </div>

        @if(session('status'))
            <div class="rounded-2xl p-4 bg-emerald-50 border border-emerald-200 text-xs font-semibold text-emerald-800 space-y-2">
                <p>{{ session('status') }}</p>
                @if(session('demo_reset_url'))
                    <p class="pt-1 border-t border-emerald-200">
                        Tautan lokal: <a href="{{ session('demo_reset_url') }}" class="underline font-bold break-all">{{ session('demo_reset_url') }}</a>
                    </p>
                @endif
            </div>
        @endif

        <form action="{{ route('password.email') }}" method="POST" class="space-y-4">
            @csrf
            <div class="space-y-1.5">
                <label for="email" class="block text-xs font-bold text-slate-700 uppercase">Email</label>
                <input type="email" id="email" name="email" value="{{ old('email') }}" required
                       class="w-full px-4 py-2.5 rounded-xl border border-slate-300 text-sm focus:ring-2 focus:ring-blue-500 focus:border-blue-500">
                @error('email')
                    <p class="text-xs text-rose-600 font-semibold">{{ $message }}</p>
                @enderror
            </div>
            <button type="submit" class="w-full py-2.5 rounded-xl bg-blue-600 hover:bg-blue-700 text-white font-bold text-sm transition">
                Kirim Tautan Reset
            </button>
        </form>

        <div class="text-center text-xs">
            <a href="{{ route('login') }}" class="text-blue-600 font-semibold hover:underline">Kembali ke Halaman Login</a>
        </div>
    </div>
</div>
@endsection
