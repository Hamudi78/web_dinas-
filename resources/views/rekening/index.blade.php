@extends('layouts.app')

@section('title', 'Anggaran Belanja')
@section('subtitle', 'Rekening dan pagu anggaran tahun ' . $tahun)

@section('content')
    <div class="space-y-6">
        <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h2 class="text-lg font-bold tracking-tight text-slate-900">Rekening Anggaran {{ $tahun }}</h2>
                <p class="text-sm text-slate-500">Kelola kode rekening, sumber dana, dan pagu anggaran belanja.</p>
            </div>
            <a href="{{ route('anggaran.create', ['tahun' => $tahun]) }}" class="btn-emerald">
                <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15" />
                </svg>
                Tambah Rekening
            </a>
        </div>

        <form method="GET" action="{{ route('anggaran.index') }}" class="card-panel p-4 md:p-5">
            <div class="grid gap-3 md:grid-cols-12">
                <div class="md:col-span-4">
                    <label for="q" class="field-label text-xs">Cari rekening</label>
                    <input id="q" name="q" type="search" value="{{ request('q') }}"
                           class="field-input" placeholder="Kode atau uraian rekening...">
                </div>
                <div class="md:col-span-3">
                    <label for="bidang" class="field-label text-xs">Program</label>
                    <select id="bidang" name="bidang" class="field-input">
                        <option value="">Semua program</option>
                        @foreach ($bidangs as $bidang)
                            <option value="{{ $bidang->id }}" @selected((string) request('bidang') === (string) $bidang->id)>{{ $bidang->nama }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="md:col-span-2">
                    <label for="tahun_filter" class="field-label text-xs">Tahun</label>
                    <select id="tahun_filter" name="tahun" class="field-input">
                        @foreach ($tahunList as $itemTahun)
                            <option value="{{ $itemTahun }}" @selected($itemTahun === $tahun)>{{ $itemTahun }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="flex items-end gap-2 md:col-span-3">
                    <button type="submit" class="btn-primary flex-1">Terapkan</button>
                    <a href="{{ route('anggaran.index') }}" class="btn-secondary">Reset</a>
                </div>
            </div>
        </form>

        <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
            <div class="card-panel p-4">
                <p class="text-[11px] font-semibold uppercase tracking-wider text-slate-500">Total Pagu</p>
                <p class="mt-1.5 text-lg font-bold tabular-nums text-slate-900">{{ rupiah($ringkasanPagu) }}</p>
            </div>
            <div class="card-panel p-4">
                <p class="text-[11px] font-semibold uppercase tracking-wider text-slate-500">Dana Dicairkan</p>
                <p class="mt-1.5 text-lg font-bold tabular-nums text-emerald-700">{{ rupiah($ringkasanDicairkan) }}</p>
            </div>
            <div class="card-panel p-4">
                <p class="text-[11px] font-semibold uppercase tracking-wider text-slate-500">Komitmen Berjalan</p>
                <p class="mt-1.5 text-lg font-bold tabular-nums text-amber-600">{{ rupiah($ringkasanKomitmen) }}</p>
            </div>
            <div class="card-panel p-4">
                <p class="text-[11px] font-semibold uppercase tracking-wider text-slate-500">Sisa Saldo</p>
                <p class="mt-1.5 text-lg font-bold tabular-nums text-sky-700">{{ rupiah($ringkasanSisa) }}</p>
            </div>
        </div>

        <div class="card-panel overflow-hidden">
            <div class="flex flex-wrap items-center justify-between gap-2 border-b border-slate-100 px-5 py-4">
                <div>
                    <h3 class="text-base font-semibold text-slate-900">Daftar Rekening</h3>
                    <p class="text-xs text-slate-500">{{ $rekenings->total() }} rekening ditemukan</p>
                </div>
                <a href="{{ route('pencairan.create', ['tahun' => $tahun]) }}" class="text-xs font-semibold text-emerald-700 hover:text-emerald-800">Catat pencairan &rarr;</a>
            </div>

            @if ($rekenings->isEmpty())
                <x-empty-state title="Tidak ada rekening" description="Belum ada rekening pada filter ini. Tambahkan rekening atau ubah filter pencarian.">
                    <x-slot:action>
                        <a href="{{ route('anggaran.create', ['tahun' => $tahun]) }}" class="btn-primary">Tambah Rekening</a>
                    </x-slot:action>
                </x-empty-state>
            @else
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-slate-100">
                        <thead class="bg-slate-50/70">
                            <tr>
                                <th class="table-th">Kode & Uraian</th>
                                <th class="table-th">Program</th>
                                <th class="table-th">Sumber</th>
                                <th class="table-th text-right">Pagu</th>
                                <th class="table-th text-right">Realisasi</th>
                                <th class="table-th text-right">Sisa</th>
                                <th class="table-th text-right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 bg-white">
                            @foreach ($rekenings as $rekening)
                                <tr class="transition hover:bg-slate-50/60">
                                    <td class="table-td">
                                        <p class="font-semibold text-slate-800">{{ $rekening->kode_rekening }}</p>
                                        <p class="mt-0.5 text-xs text-slate-500">{{ $rekening->uraian }}</p>
                                    </td>
                                    <td class="table-td">
                                        <span class="inline-flex items-center rounded-full bg-slate-100 px-2.5 py-1 text-xs font-medium text-slate-600">{{ $rekening->bidang->nama }}</span>
                                    </td>
                                    <td class="table-td">
                                        <span class="inline-flex items-center rounded-full bg-sky-50 px-2.5 py-1 text-xs font-semibold text-sky-700 ring-1 ring-inset ring-sky-600/10">{{ $rekening->sumber_dana }}</span>
                                    </td>
                                    <td class="table-td text-right font-medium tabular-nums">{{ rupiah($rekening->pagu_anggaran) }}</td>
                                    <td class="table-td text-right tabular-nums">{{ rupiah($rekening->realisasi) }}</td>
                                    <td class="table-td text-right">
                                        <p class="font-semibold tabular-nums {{ $rekening->sisa_saldo <= 0 ? 'text-rose-600' : 'text-emerald-700' }}">{{ rupiah($rekening->sisa_saldo) }}</p>
                                        <div class="mt-1.5 flex items-center justify-end gap-2">
                                            <div class="h-1.5 w-20 overflow-hidden rounded-full bg-slate-100">
                                                <div class="h-full rounded-full bg-emerald-500" style="width: {{ $rekening->persentase_realisasi }}%"></div>
                                            </div>
                                            <span class="text-[10px] font-medium text-slate-400 tabular-nums">{{ rupiah_angka($rekening->persentase_realisasi) }}%</span>
                                        </div>
                                    </td>
                                    <td class="table-td">
                                        <div class="flex items-center justify-end gap-1">
                                            <a href="{{ route('pencairan.index', ['tahun' => $tahun, 'q' => $rekening->kode_rekening]) }}"
                                               class="btn-ghost px-2.5 py-1.5 text-xs font-semibold text-slate-600" title="Riwayat pencairan">Riwayat</a>
                                            <a href="{{ route('anggaran.edit', $rekening) }}"
                                               class="btn-ghost px-2.5 py-1.5 text-xs font-semibold text-emerald-700 hover:bg-emerald-50">Ubah</a>
                                            <form method="POST" action="{{ route('anggaran.destroy', $rekening) }}"
                                                  onsubmit="return confirm('Hapus rekening {{ $rekening->kode_rekening }}?')">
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

                @if ($rekenings->hasPages())
                    <div class="border-t border-slate-100 px-5 py-4">
                        {{ $rekenings->links() }}
                    </div>
                @endif
            @endif
        </div>
    </div>
@endsection
