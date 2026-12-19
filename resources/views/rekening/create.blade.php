@extends('layouts.app')

@section('title', 'Tambah Rekening Anggaran')
@section('subtitle', 'Kelola pagu anggaran belanja dinas')

@section('content')
    <div class="grid gap-6 lg:grid-cols-3">
        <form method="POST" action="{{ route('anggaran.store') }}" class="card-panel space-y-6 p-5 md:p-6 lg:col-span-2">
            @csrf

            <div>
                <a href="{{ route('anggaran.index', ['tahun' => $tahunDefault]) }}" class="text-xs font-semibold text-slate-500 hover:text-slate-800">&larr; Kembali ke daftar anggaran</a>
                <h2 class="mt-2 text-base font-semibold text-slate-900">Informasi Rekening</h2>
                <p class="text-sm text-slate-500">Rekening belanja harus terhubung ke program dan tahun anggaran yang sesuai.</p>
            </div>

            @include('rekening._form', ['rekening' => null, 'tahunDefault' => $tahunDefault])

            <div class="flex items-center justify-end gap-2 border-t border-slate-100 pt-5">
                <a href="{{ route('anggaran.index', ['tahun' => $tahunDefault]) }}" class="btn-secondary">Batal</a>
                <button type="submit" class="btn-emerald">Simpan Rekening</button>
            </div>
        </form>

        <aside class="space-y-4">
            <div class="card-panel p-5">
                <h3 class="text-sm font-semibold text-slate-900">Panduan pengisian</h3>
                <ul class="mt-3 space-y-3 text-xs leading-relaxed text-slate-500">
                    <li class="flex gap-2">
                        <span class="mt-0.5 flex h-4 w-4 shrink-0 items-center justify-center rounded-full bg-emerald-100 text-[10px] font-bold text-emerald-700">1</span>
                        Gunakan kode rekening sesuai klasifikasi belanja daerah.
                    </li>
                    <li class="flex gap-2">
                        <span class="mt-0.5 flex h-4 w-4 shrink-0 items-center justify-center rounded-full bg-emerald-100 text-[10px] font-bold text-emerald-700">2</span>
                        Pagu anggaran menjadi batas maksimum dana yang dapat diajukan.
                    </li>
                    <li class="flex gap-2">
                        <span class="mt-0.5 flex h-4 w-4 shrink-0 items-center justify-center rounded-full bg-emerald-100 text-[10px] font-bold text-emerald-700">3</span>
                        Saldo rekening akan berkurang otomatis ketika pencairan dana dicatat.
                    </li>
                </ul>
            </div>

            <div class="rounded-2xl border border-amber-200 bg-amber-50 p-5 text-xs leading-relaxed text-amber-800">
                <p class="font-semibold">Perhatian</p>
                <p class="mt-1">Rekening yang sudah memiliki riwayat pencairan tidak dapat dihapus, dan pagunya tidak boleh lebih kecil dari dana yang sudah terpakai.</p>
            </div>
        </aside>
    </div>
@endsection
