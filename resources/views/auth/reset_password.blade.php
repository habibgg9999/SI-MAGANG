@extends('layouts.app')

@section('title', 'Reset Password — SIMAGANG')

@section('content')
<div class="max-w-md mx-auto px-4 sm:px-6 pt-12 pb-16 space-y-6">
    <div class="bg-white rounded-3xl p-7 sm:p-9 border border-slate-200/80 shadow-sm space-y-6">
        <div class="space-y-1.5 text-center">
            <h1 class="text-2xl font-black text-slate-900">Buat Password Baru</h1>
            <p class="text-xs text-slate-500">Masukkan password baru untuk akun SIMAGANG Anda.</p>
        </div>

        <form action="{{ route('password.update') }}" method="POST" class="space-y-4">
            @csrf
            <input type="hidden" name="token" value="{{ $token }}">

            <div class="space-y-1.5">
                <label for="email" class="block text-xs font-bold text-slate-700 uppercase">Email</label>
                <input type="email" id="email" name="email" value="{{ old('email', $email) }}" required
                       class="w-full px-4 py-2.5 rounded-xl border border-slate-300 text-sm">
                @error('email')
                    <p class="text-xs text-rose-600 font-semibold">{{ $message }}</p>
                @enderror
            </div>

            <div class="space-y-1.5">
                <label for="password" class="block text-xs font-bold text-slate-700 uppercase">Password Baru</label>
                <input type="password" id="password" name="password" required
                       class="w-full px-4 py-2.5 rounded-xl border border-slate-300 text-sm">
                @error('password')
                    <p class="text-xs text-rose-600 font-semibold">{{ $message }}</p>
                @enderror
            </div>

            <div class="space-y-1.5">
                <label for="password_confirmation" class="block text-xs font-bold text-slate-700 uppercase">Konfirmasi Password</label>
                <input type="password" id="password_confirmation" name="password_confirmation" required
                       class="w-full px-4 py-2.5 rounded-xl border border-slate-300 text-sm">
            </div>

            <button type="submit" class="w-full py-2.5 rounded-xl bg-blue-600 hover:bg-blue-700 text-white font-bold text-sm transition">
                Simpan Password Baru
            </button>
        </form>
    </div>
</div>
@endsection
