@extends('layouts.app')

@section('title', 'Data RKA')
@section('subtitle', 'Data anggaran ' . $tahunAnggaran . ' — 19 kolom sesuai sumber Excel')

@section('content')
    <div class="space-y-6">
        <div class="flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
            <div>
                <h2 class="text-lg font-bold tracking-tight text-slate-900">
                    Data RKA {{ $tahunAnggaran }}
                </h2>
                @unless ($adaData)
                    <p class="text-sm text-slate-500">
                        Belum ada data RKA untuk tahun anggaran {{ $tahunAnggaran }}.
                        Data tersedia pada tahun anggaran <span class="font-semibold text-slate-700">{{ tahun_anggaran_aktif() }}</span>.
                    </p>
                @endunless
            </div>
            @if ($adaData)
                <span class="inline-flex items-center gap-1.5 self-start rounded-full bg-emerald-50 px-3 py-1.5 text-xs font-semibold text-emerald-700 ring-1 ring-inset ring-emerald-600/10 sm:self-auto">
                    <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="m4.5 12.75 6 6 9-13.5" />
                    </svg>
                    Tersinkron dengan database
                </span>
            @else
                <span class="inline-flex items-center gap-1.5 self-start rounded-full bg-amber-50 px-3 py-1.5 text-xs font-semibold text-amber-700 ring-1 ring-inset ring-amber-600/10 sm:self-auto">
                    Belum ada data
                </span>
            @endif
        </div>

        <form method="GET" action="{{ route('rka.index') }}" class="card-panel p-4 md:p-5">
            <div class="grid gap-3 md:grid-cols-12">
                <div class="md:col-span-4">
                    <label for="q" class="field-label text-xs">Cari data</label>
                    <input id="q" name="q" type="search" value="{{ request('q') }}"
                           class="field-input" placeholder="Kode, program, rekening, uraian...">
                </div>
                <div class="md:col-span-3">
                    <label for="sub" class="field-label text-xs">Sub kegiatan</label>
                    <select id="sub" name="sub" class="field-input">
                        <option value="">Semua sub kegiatan</option>
                        @foreach ($subKegiatans as $item)
                            <option value="{{ $item->KD_SUB_KEG }}" @selected($subTerpilih === $item->KD_SUB_KEG)>
                                {{ $item->KD_SUB_KEG }} — {{ $item->SUB_KEG }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <div class="md:col-span-2">
                    <label for="tahun_filter" class="field-label text-xs">Tahun anggaran</label>
                    <select id="tahun_filter" name="tahun" class="field-input">
                        @foreach ($tahunList as $itemTahun)
                            <option value="{{ $itemTahun }}" @selected((int) $tahunAnggaran === (int) $itemTahun)>{{ $itemTahun }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="flex flex-wrap items-end gap-2 md:col-span-3">
                    <button type="submit" class="btn-primary flex-1 whitespace-nowrap">Terapkan</button>
                    <a href="{{ route('rka.index') }}" class="btn-secondary whitespace-nowrap">Reset</a>
                </div>
            </div>
        </form>

        <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
            <div class="card-panel p-4">
                <p class="text-[11px] font-semibold uppercase tracking-wider text-slate-500">Baris RKA</p>
                <p class="mt-1.5 text-lg font-bold tabular-nums text-slate-900">{{ number_format((int) ($ringkasan->baris ?? 0), 0, ',', '.') }}</p>
            </div>
            <div class="card-panel p-4">
                <p class="text-[11px] font-semibold uppercase tracking-wider text-slate-500">Total Nilai</p>
                <p class="mt-1.5 text-lg font-bold tabular-nums text-emerald-700">{{ rupiah($ringkasan->total ?? 0) }}</p>
            </div>
            <div class="card-panel p-4">
                <p class="text-[11px] font-semibold uppercase tracking-wider text-slate-500">Rekening</p>
                <p class="mt-1.5 text-lg font-bold tabular-nums text-slate-900">{{ number_format((int) ($ringkasan->rekening ?? 0), 0, ',', '.') }}</p>
            </div>
            <div class="card-panel p-4">
                <p class="text-[11px] font-semibold uppercase tracking-wider text-slate-500">Sub Kegiatan</p>
                <p class="mt-1.5 text-lg font-bold tabular-nums text-slate-900">{{ number_format((int) ($ringkasan->sub_kegiatan ?? 0), 0, ',', '.') }}</p>
            </div>
        </div>

        <div class="card-panel overflow-hidden">
            <div class="flex flex-wrap items-center justify-between gap-2 border-b border-slate-100 px-5 py-4">
                <div>
                    <h3 class="text-base font-semibold text-slate-900">Tabel RKA</h3>
                    <p class="text-xs text-slate-500">Urutan kolom: ID, KD_PROG, PROG, KD_KEG, KEG, KD_SUB_KEG, SUB_KEG, KD_REK, URAI_KD_REK, [ # ], [ - ], URAIAN, KOEFHIT, KOEF_OLD, SAT_OLD, HRG_OLD, PPN_OLD, TOTAL_OLD, TAHUN.</p>
                </div>
                <span class="text-xs font-medium text-slate-500">{{ $rkas->firstItem() ?? 0 }}–{{ $rkas->lastItem() ?? 0 }} dari {{ $rkas->total() }}</span>
            </div>

            @if ($rkas->isEmpty())
                <x-empty-state title="Data RKA tidak ditemukan" description="Tidak ada baris yang cocok dengan filter ini. Ubah kata kunci atau pilih sub kegiatan lain." />
            @else
                <div class="max-h-[70vh] overflow-auto">
                    <table class="min-w-max divide-y divide-slate-100 text-sm">
                        <thead class="sticky top-0 z-20 bg-slate-50/95 backdrop-blur">
                            <tr>
                                <th class="table-th sticky left-0 z-30 bg-slate-50/95">ID</th>
                                <th class="table-th">KD_PROG</th>
                                <th class="table-th">PROG</th>
                                <th class="table-th">KD_KEG</th>
                                <th class="table-th">KEG</th>
                                <th class="table-th">KD_SUB_KEG</th>
                                <th class="table-th">SUB_KEG</th>
                                <th class="table-th">KD_REK</th>
                                <th class="table-th">URAI_KD_REK</th>
                                <th class="table-th">[ # ]</th>
                                <th class="table-th">[ - ]</th>
                                <th class="table-th">URAIAN</th>
                                <th class="table-th text-right">KOEFHIT</th>
                                <th class="table-th">KOEF_OLD</th>
                                <th class="table-th">SAT_OLD</th>
                                <th class="table-th text-right">HRG_OLD</th>
                                <th class="table-th text-right">PPN_OLD</th>
                                <th class="table-th text-right">TOTAL_OLD</th>
                                <th class="table-th">TAHUN</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 bg-white">
                            @foreach ($rkas as $rka)
                                <tr class="group align-top transition hover:bg-slate-50/60">
                                    <td class="table-td sticky left-0 z-10 bg-white font-semibold tabular-nums text-slate-500 group-hover:bg-slate-50">{{ $rka->ID }}</td>
                                    <td class="table-td whitespace-nowrap tabular-nums text-slate-600">{{ $rka->KD_PROG ?: '—' }}</td>
                                    <td class="table-td">
                                        <div class="max-w-[18rem] truncate" title="{{ $rka->PROG }}">{{ $rka->PROG ?: '—' }}</div>
                                    </td>
                                    <td class="table-td whitespace-nowrap tabular-nums text-slate-600">{{ $rka->KD_KEG ?: '—' }}</td>
                                    <td class="table-td">
                                        <div class="max-w-[15rem] truncate" title="{{ $rka->KEG }}">{{ $rka->KEG ?: '—' }}</div>
                                    </td>
                                    <td class="table-td whitespace-nowrap tabular-nums text-slate-600">{{ $rka->KD_SUB_KEG ?: '—' }}</td>
                                    <td class="table-td">
                                        <div class="max-w-[16rem] truncate" title="{{ $rka->SUB_KEG }}">{{ $rka->SUB_KEG ?: '—' }}</div>
                                    </td>
                                    <td class="table-td whitespace-nowrap tabular-nums font-medium text-slate-700">{{ $rka->KD_REK ?: '—' }}</td>
                                    <td class="table-td">
                                        <div class="max-w-[13rem] truncate" title="{{ $rka->URAI_KD_REK }}">{{ $rka->URAI_KD_REK ?: '—' }}</div>
                                    </td>
                                    <td class="table-td">
                                        <div class="max-w-[20rem] truncate text-xs text-slate-500" title="{{ $rka->{'[ # ]'} }}">{{ $rka->{'[ # ]'} ?: '—' }}</div>
                                    </td>
                                    <td class="table-td">
                                        <div class="max-w-[14rem] truncate text-xs text-slate-600" title="{{ $rka->{'[ - ]'} }}">{{ $rka->{'[ - ]'} ?: '—' }}</div>
                                    </td>
                                    <td class="table-td">
                                        <div class="max-w-[20rem] truncate" title="{{ $rka->URAIAN }}">{{ $rka->URAIAN ?: '—' }}</div>
                                    </td>
                                    <td class="table-td whitespace-nowrap text-right tabular-nums">{{ rtrim(rtrim(number_format((float) $rka->KOEFHIT, 4, ',', '.'), '0'), ',') ?: '0' }}</td>
                                    <td class="table-td whitespace-nowrap text-xs text-slate-500">{{ $rka->KOEF_OLD ?: '—' }}</td>
                                    <td class="table-td whitespace-nowrap text-xs text-slate-500">{{ $rka->SAT_OLD ?: '—' }}</td>
                                    <td class="table-td whitespace-nowrap text-right tabular-nums">{{ rupiah($rka->HRG_OLD) }}</td>
                                    <td class="table-td whitespace-nowrap text-right tabular-nums">{{ rupiah($rka->PPN_OLD) }}</td>
                                    <td class="table-td whitespace-nowrap text-right font-semibold tabular-nums text-slate-800">{{ rupiah($rka->TOTAL_OLD) }}</td>
                                    <td class="table-td whitespace-nowrap">
                                        <span class="inline-flex items-center rounded-full bg-slate-100 px-2.5 py-1 text-[11px] font-semibold text-slate-600">{{ $rka->TAHUN }}</span>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                <div class="border-t border-slate-100 px-5 py-4">
                    {{ $rkas->links() }}
                </div>
            @endif
        </div>
    </div>
@endsection
