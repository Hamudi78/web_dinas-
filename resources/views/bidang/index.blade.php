@extends('layouts.app')

@section('title', 'Data Program')
@section('subtitle', 'Program dan kegiatan RKA dinas')

@section('content')
    <div class="space-y-6">
        <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h2 class="text-lg font-bold tracking-tight text-slate-900">Program & Kegiatan</h2>
                <p class="text-sm text-slate-500">Setiap rekening belanja dikelompokkan berdasarkan program RKA.</p>
            </div>
            <a href="{{ route('bidang.create') }}" class="btn-emerald">
                <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15" />
                </svg>
                Tambah Program
            </a>
        </div>

        <div class="card-panel overflow-hidden">
            @if ($bidangs->isEmpty())
                <x-empty-state title="Belum ada program" description="Tambahkan program terlebih dahulu sebelum membuat rekening anggaran.">
                    <x-slot:action>
                        <a href="{{ route('bidang.create') }}" class="btn-primary">Tambah Program</a>
                    </x-slot:action>
                </x-empty-state>
            @else
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-slate-100">
                        <thead class="bg-slate-50/70">
                            <tr>
                                <th class="table-th">Program</th>
                                <th class="table-th text-center">Rekening</th>
                                <th class="table-th text-right">Total Pagu</th>
                                <th class="table-th text-right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 bg-white">
                            @foreach ($bidangs as $bidang)
                                <tr class="transition hover:bg-slate-50/60">
                                    <td class="table-td">
                                        <div class="flex items-center gap-3">
                                            <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-slate-100 text-xs font-bold uppercase text-slate-500">{{ $bidang->kode }}</span>
                                            <div>
                                                <p class="font-semibold text-slate-800">{{ $bidang->nama }}</p>
                                                <p class="text-[11px] font-medium uppercase tracking-wider text-slate-400">{{ $bidang->kode }}</p>
                                            </div>
                                        </div>
                                    </td>
                                    <td class="table-td text-center font-medium tabular-nums">{{ $bidang->rekenings_count }}</td>
                                    <td class="table-td text-right font-semibold tabular-nums">{{ rupiah($bidang->total_pagu ?? 0) }}</td>
                                    <td class="table-td">
                                        <div class="flex items-center justify-end gap-1">
                                            <a href="{{ route('bidang.edit', $bidang) }}" class="btn-ghost px-2.5 py-1.5 text-xs font-semibold text-slate-600 hover:text-slate-900">Ubah</a>
                                            <form method="POST" action="{{ route('bidang.destroy', $bidang) }}" onsubmit="return confirm('Hapus program {{ $bidang->nama }}?')">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="btn-ghost px-2.5 py-1.5 text-xs font-semibold text-rose-600 hover:bg-rose-50 hover:text-rose-700">Hapus</button>
                                            </form>
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>
    </div>
@endsection
