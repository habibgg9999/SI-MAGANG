@extends('layouts.app')

@section('title', 'Tambah Pengguna — Admin SIMAGANG')

@section('content')
<div class="max-w-2xl mx-auto px-4 sm:px-6 py-8 space-y-6">
    <div>
        <a href="{{ route('admin.users.index') }}" class="text-xs font-semibold text-blue-600 hover:underline">&larr; Kembali</a>
        <h1 class="text-2xl font-black text-slate-900 mt-2">Tambah Akun Pengguna Baru</h1>
    </div>

    <form action="{{ route('admin.users.store') }}" method="POST" class="bg-white rounded-2xl border border-slate-200 p-6 space-y-4 shadow-sm">
        @csrf
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <div>
                <label class="block text-xs font-bold text-slate-700 uppercase mb-1">Nama Lengkap *</label>
                <input type="text" name="name" value="{{ old('name') }}" required class="w-full px-3.5 py-2 rounded-xl border border-slate-300 text-sm">
            </div>
            <div>
                <label class="block text-xs font-bold text-slate-700 uppercase mb-1">Username *</label>
                <input type="text" name="username" value="{{ old('username') }}" required class="w-full px-3.5 py-2 rounded-xl border border-slate-300 text-sm">
            </div>
        </div>
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <div>
                <label class="block text-xs font-bold text-slate-700 uppercase mb-1">Email *</label>
                <input type="email" name="email" value="{{ old('email') }}" required class="w-full px-3.5 py-2 rounded-xl border border-slate-300 text-sm">
            </div>
            <div>
                <label class="block text-xs font-bold text-slate-700 uppercase mb-1">Role *</label>
                <select name="role" required class="w-full px-3.5 py-2 rounded-xl border border-slate-300 text-sm">
                    @foreach($roles as $r)
                        <option value="{{ $r }}">{{ strtoupper($r) }}</option>
                    @endforeach
                </select>
            </div>
        </div>
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <div>
                <label class="block text-xs font-bold text-slate-700 uppercase mb-1">Password *</label>
                <input type="password" name="password" required minlength="6" class="w-full px-3.5 py-2 rounded-xl border border-slate-300 text-sm">
            </div>
            <div>
                <label class="block text-xs font-bold text-slate-700 uppercase mb-1">Program Studi / Jabatan</label>
                <input type="text" name="prodi" value="{{ old('prodi') }}" class="w-full px-3.5 py-2 rounded-xl border border-slate-300 text-sm">
            </div>
        </div>
        <button type="submit" class="w-full py-2.5 rounded-xl bg-blue-600 hover:bg-blue-700 text-white font-bold text-sm">Simpan Pengguna</button>
    </form>
</div>
@endsection
