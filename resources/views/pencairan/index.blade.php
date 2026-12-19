@extends('layouts.app')

@section('title', 'Pencairan Dana')
@section('subtitle', 'Pengajuan, persetujuan, dan pencairan anggaran')

@section('content')
    @php
        $bulanList = [1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April', 5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus', 9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember'];
        $tabs = ['' => ['label' => 'Semua', 'data' => $ringkasanStatus['semua'], 'value' => null]];
        foreach (\App\Enums\PencairanStatus::cases() as $kasus) {
            $tabs[$kasus->value] = ['label' => $kasus->label(), 'data' => $ringkasanStatus[$kasus->value], 'value' => $kasus->value];
        }
    @endphp

    <div class="space-y-6">
        <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h2 class="text-lg font-bold tracking-tight text-slate-900">Pencairan Anggaran {{ $tahun }}</h2>
                <p class="text-sm text-slate-500">Seluruh pengajuan pencairan beserta status dan riwayatnya.</p>
            </div>
            @if (auth()->user()->isAdmin())
                <a href="{{ route('pencairan.create', ['tahun' => $tahun]) }}" class="btn-emerald">
                    <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15" />
                    </svg>
                    Ajukan Pencairan
                </a>
            @endif
        </div>

        <div class="grid gap-2 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-6">
            @foreach ($tabs as $tab)
                @php $aktif = $statusTerpilih === $tab['value']; @endphp
                <a href="{{ request()->fullUrlWithQuery(['status' => $tab['value'], 'page' => null]) }}"
                   class="rounded-2xl border p-4 transition {{ $aktif ? 'border-slate-900 bg-slate-900 text-white shadow-sm' : 'border-slate-200 bg-white text-slate-700 hover:border-slate-300' }}">
                    <div class="flex items-center justify-between gap-2">
                        <p class="text-[11px] font-semibold uppercase tracking-wider {{ $aktif ? 'text-slate-300' : 'text-slate-500' }}">{{ $tab['label'] }}</p>
                        <span class="rounded-full px-2 py-0.5 text-[11px] font-bold {{ $aktif ? 'bg-white/15 text-white' : 'bg-slate-100 text-slate-600' }}">{{ $tab['data']['jumlah'] }}</span>
                    </div>
                    <p class="mt-2 truncate text-sm font-bold tabular-nums" title="{{ rupiah($tab['data']['nominal']) }}">{{ rupiah($tab['data']['nominal']) }}</p>
                </a>
            @endforeach
        </div>

        <form method="GET" action="{{ route('pencairan.index') }}" class="card-panel p-4 md:p-5">
            @if ($statusTerpilih)
                <input type="hidden" name="status" value="{{ $statusTerpilih }}">
            @endif
            <div class="grid gap-3 md:grid-cols-12">
                <div class="md:col-span-5">
                    <label for="q" class="field-label text-xs">Cari transaksi</label>
                    <input id="q" name="q" type="search" value="{{ request('q') }}"
                           class="field-input" placeholder="No. bukti, penerima, kode rekening...">
                </div>
                <div class="md:col-span-3">
                    <label for="bulan" class="field-label text-xs">Bulan</label>
                    <select id="bulan" name="bulan" class="field-input">
                        <option value="">Semua bulan</option>
                        @foreach ($bulanList as $nomor => $nama)
                            <option value="{{ $nomor }}" @selected((string) request('bulan') === (string) $nomor)>{{ $nama }}</option>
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
                <div class="flex items-end gap-2 md:col-span-2">
                    <button type="submit" class="btn-primary flex-1">Filter</button>
                    <a href="{{ route('pencairan.index') }}" class="btn-secondary">Reset</a>
                </div>
            </div>
        </form>

        <div class="card-panel overflow-hidden">
            <div class="flex flex-wrap items-center justify-between gap-2 border-b border-slate-100 px-5 py-4">
                <div>
                    <h3 class="text-base font-semibold text-slate-900">Daftar Pencairan</h3>
                    <p class="text-xs text-slate-500">{{ $pencairans->total() }} transaksi ditemukan</p>
                </div>
                <a href="{{ route('laporan.index', ['tahun' => $tahun]) }}" class="text-xs font-semibold text-emerald-700 hover:text-emerald-800">Lihat laporan &rarr;</a>
            </div>

            @if ($pencairans->isEmpty())
                <x-empty-state title="Belum ada pencairan" description="Belum ada transaksi yang sesuai dengan filter. Mulai dengan membuat pengajuan pencairan baru.">
                    @if (auth()->user()->isAdmin())
                        <x-slot:action>
                            <a href="{{ route('pencairan.create', ['tahun' => $tahun]) }}" class="btn-emerald">Ajukan Pencairan</a>
                        </x-slot:action>
                    @endif
                </x-empty-state>
            @else
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-slate-100">
                        <thead class="bg-slate-50/70">
                            <tr>
                                <th class="table-th">No. Bukti</th>
                                <th class="table-th">Rekening</th>
                                <th class="table-th">Penerima</th>
                                <th class="table-th text-right">Jumlah</th>
                                <th class="table-th">Status</th>
                                <th class="table-th text-right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 bg-white">
                            @foreach ($pencairans as $pencairan)
                                <tr class="transition hover:bg-slate-50/60">
                                    <td class="table-td">
                                        <a href="{{ route('pencairan.show', $pencairan) }}" class="font-semibold text-slate-800 hover:text-emerald-700">{{ $pencairan->nomor_bukti }}</a>
                                        <p class="mt-0.5 text-xs text-slate-500">{{ $pencairan->tanggal->translatedFormat('d M Y') }}</p>
                                    </td>
                                    <td class="table-td">
                                        <p class="max-w-[16rem] truncate text-sm font-medium text-slate-700" title="{{ $pencairan->rekening->uraian }}">{{ $pencairan->rekening->uraian }}</p>
                                        <p class="mt-0.5 text-[11px] text-slate-400">{{ $pencairan->rekening->kode_rekening }} · {{ $pencairan->rekening->bidang->nama }}</p>
                                    </td>
                                    <td class="table-td">
                                        <p class="max-w-[12rem] truncate">{{ $pencairan->penerima }}</p>
                                    </td>
                                    <td class="table-td text-right font-semibold tabular-nums">{{ rupiah($pencairan->jumlah) }}</td>
                                    <td class="table-td">
                                        <x-status-badge :status="$pencairan->status" />
                                    </td>
                                    <td class="table-td text-right">
                                        <a href="{{ route('pencairan.show', $pencairan) }}"
                                           class="inline-flex items-center gap-1 rounded-lg px-2.5 py-1.5 text-xs font-semibold text-slate-600 transition hover:bg-slate-100 hover:text-slate-900">
                                            Detail
                                            <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="m8.25 4.5 7.5 7.5-7.5 7.5" />
                                            </svg>
                                        </a>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                @if ($pencairans->hasPages())
                    <div class="border-t border-slate-100 px-5 py-4">
                        {{ $pencairans->links() }}
                    </div>
                @endif
            @endif
        </div>
    </div>
@endsection
