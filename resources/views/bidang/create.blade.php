@extends('layouts.app')

@section('title', 'Tambah Program')
@section('subtitle', 'Program dan kegiatan RKA dinas')

@section('content')
    <div class="mx-auto max-w-2xl">
        <div class="mb-5">
            <a href="{{ route('bidang.index') }}" class="text-xs font-semibold text-slate-500 hover:text-slate-800">&larr; Kembali ke daftar program</a>
            <h2 class="mt-2 text-lg font-bold tracking-tight text-slate-900">Tambah Program Baru</h2>
            <p class="text-sm text-slate-500">Program digunakan untuk mengelompokkan rekening belanja.</p>
        </div>

        <form method="POST" action="{{ route('bidang.store') }}" class="card-panel space-y-5 p-5 md:p-6">
            @csrf

            <div>
                <label for="kode" class="field-label">Kode Program <span class="text-rose-500">*</span></label>
                <input id="kode" name="kode" type="text" value="{{ old('kode') }}" required maxlength="20"
                       class="field-input uppercase" placeholder="Contoh: SEK">
                <p class="mt-1.5 text-xs text-slate-500">Gunakan kode singkat, maksimal 20 karakter.</p>
                @error('kode') <p class="mt-1.5 text-xs font-medium text-rose-600">{{ $message }}</p> @enderror
            </div>

            <div>
                <label for="nama" class="field-label">Nama Program <span class="text-rose-500">*</span></label>
                <input id="nama" name="nama" type="text" value="{{ old('nama') }}" required maxlength="120"
                       class="field-input" placeholder="Contoh: 3.31.01">
                @error('nama') <p class="mt-1.5 text-xs font-medium text-rose-600">{{ $message }}</p> @enderror
            </div>

            <div class="flex items-center justify-end gap-2 border-t border-slate-100 pt-5">
                <a href="{{ route('bidang.index') }}" class="btn-secondary">Batal</a>
                <button type="submit" class="btn-primary">Simpan Program</button>
            </div>
        </form>
    </div>
@endsection
