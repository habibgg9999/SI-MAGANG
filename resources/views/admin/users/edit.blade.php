@extends('layouts.app')

@section('title', 'Edit Pengguna — Admin SIMAGANG')

@section('content')
<div class="px-6 sm:px-8 pt-6 pb-12 space-y-6 max-w-3xl">
    <div>
        <a href="{{ route('admin.users.index') }}" class="text-xs font-semibold text-indigo-600 hover:underline">&larr; Kembali</a>
        <h1 class="text-2xl font-extrabold text-slate-900 mt-2">Edit Pengguna: {{ $user->name }}</h1>
    </div>

    <form action="{{ route('admin.users.update', $user) }}" method="POST" class="bg-white rounded-2xl border border-slate-200/80 p-6 space-y-4 shadow-sm">
        @csrf @method('PUT')
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <div>
                <label class="block text-xs font-bold text-slate-700 uppercase mb-1">Nama Lengkap *</label>
                <input type="text" name="name" value="{{ old('name', $user->name) }}" required class="w-full px-3.5 py-2 rounded-xl border border-slate-300 text-sm">
            </div>
            <div>
                <label class="block text-xs font-bold text-slate-700 uppercase mb-1">Username *</label>
                <input type="text" name="username" value="{{ old('username', $user->username) }}" required class="w-full px-3.5 py-2 rounded-xl border border-slate-300 text-sm">
            </div>
        </div>
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <div>
                <label class="block text-xs font-bold text-slate-700 uppercase mb-1">Email *</label>
                <input type="email" name="email" value="{{ old('email', $user->email) }}" required class="w-full px-3.5 py-2 rounded-xl border border-slate-300 text-sm">
            </div>
            <div>
                <label class="block text-xs font-bold text-slate-700 uppercase mb-1">Role *</label>
                <select name="role" required class="w-full px-3.5 py-2 rounded-xl border border-slate-300 text-sm">
                    @foreach($roles as $r)
                        <option value="{{ $r }}" @selected(old('role', $user->role) === $r)>{{ strtoupper($r) }}</option>
                    @endforeach
                </select>
            </div>
        </div>
        <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
            <div>
                <label class="block text-xs font-bold text-slate-700 uppercase mb-1">Program Studi</label>
                <input type="text" name="prodi" value="{{ old('prodi', $user->prodi) }}" class="w-full px-3.5 py-2 rounded-xl border border-slate-300 text-sm">
            </div>
            <div>
                <label class="block text-xs font-bold text-slate-700 uppercase mb-1">NIM / NIP</label>
                <input type="text" name="nim" value="{{ old('nim', $user->nim ?? $user->nip) }}" class="w-full px-3.5 py-2 rounded-xl border border-slate-300 text-sm">
            </div>
            <div>
                <label class="block text-xs font-bold text-slate-700 uppercase mb-1">No. Telepon</label>
                <input type="text" name="phone" value="{{ old('phone', $user->phone) }}" class="w-full px-3.5 py-2 rounded-xl border border-slate-300 text-sm">
            </div>
        </div>
        <button type="submit" class="w-full py-2.5 rounded-xl bg-[#4338ca] hover:bg-[#3730a3] text-white font-bold text-sm">Simpan Perubahan</button>
    </form>
</div>
@endsection
