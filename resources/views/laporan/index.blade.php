@extends('layouts.app')

@section('title', 'Laporan Realisasi')
@section('subtitle', 'Rekapitulasi realisasi anggaran tahun ' . $tahun)

@section('content')
    @php
        $namaBulan = [
            1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
            5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
            9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember',
        ];

        $totalPagu = (float) $rekapBidang->sum('pagu');
        $totalRealisasi = (float) $rekapBidang->sum('realisasi');
        $totalSisa = (float) $rekapBidang->sum('sisa');
        $persenTotal = $totalPagu > 0 ? round($totalRealisasi / $totalPagu * 100, 1) : 0.0;

        $bidangTerpilih = $bidangId ? $bidangs->firstWhere('id', $bidangId) : null;
    @endphp

    <div class="no-print space-y-6">
        <div class="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
            <div>
                <h2 class="text-xl font-semibold text-slate-900">Laporan Realisasi Anggaran</h2>
                <p class="mt-1 text-sm text-slate-500">Rekapitulasi pagu, realisasi, dan transaksi pencairan per program.</p>
            </div>
            <div class="flex flex-wrap items-center gap-2">
                <a href="{{ route('pencairan.index') }}" class="btn-secondary">
                    <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M3.75 12h16.5m-16.5 3.75h16.5M3.75 19.5h16.5M5.625 4.5h12.75a1.875 1.875 0 0 1 0 3.75H5.625a1.875 1.875 0 0 1 0-3.75Z" />
                    </svg>
                    Data Pencairan
                </a>
                <button type="button" onclick="window.print()" class="btn-primary">
                    <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6.72 13.829c-.24.03-.48.062-.72.096m.72-.096a42.415 42.415 0 0 1 10.56 0m-10.56 0L6.34 18m10.94-4.171c.24.03.48.062.72.096m-.72-.096L17.66 18m0 0 .229 2.523a1.125 1.125 0 0 1-1.12 1.227H7.231c-.662 0-1.18-.568-1.12-1.227L6.34 18m11.318 0h1.091A2.25 2.25 0 0 0 21 15.75V9.456c0-1.081-.768-2.015-1.837-2.175a48.055 48.055 0 0 0-1.913-.247M6.34 18H5.25A2.25 2.25 0 0 1 3 15.75V9.456c0-1.081.768-2.015 1.837-2.175a48.041 48.041 0 0 1 1.913-.247m10.5 0a48.536 48.536 0 0 0-10.5 0m10.5 0V3.375c0-.621-.504-1.125-1.125-1.125h-8.25c-.621 0-1.125.504-1.125 1.125v3.659M18 10.5h.008v.008H18V10.5Zm-3 0h.008v.008H15V10.5Z" />
                    </svg>
                    Cetak / PDF
                </button>
            </div>
        </div>

        <form method="GET" action="{{ route('laporan.index') }}" class="card-panel p-4 md:p-5">
            <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
                <div>
                    <label for="tahun" class="field-label">Tahun Anggaran</label>
                    <select name="tahun" id="tahun" class="field-input">
                        @foreach ($tahunList as $t)
                            <option value="{{ $t }}" @selected($tahun === (int) $t)>{{ $t }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label for="bulan" class="field-label">Bulan</label>
                    <select name="bulan" id="bulan" class="field-input">
                        <option value="">Semua bulan</option>
                        @foreach ($namaBulan as $angka => $nama)
                            <option value="{{ $angka }}" @selected($bulan === $angka)>{{ $nama }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label for="status" class="field-label">Status</label>
                    <select name="status" id="status" class="field-input">
                        <option value="">Semua status</option>
                        @foreach (\App\Enums\PencairanStatus::cases() as $opsi)
                            <option value="{{ $opsi->value }}" @selected($status === $opsi->value)>{{ $opsi->label() }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label for="bidang" class="field-label">Program</label>
                    <select name="bidang" id="bidang" class="field-input">
                        <option value="">Semua program</option>
                        @foreach ($bidangs as $opsiBidang)
                            <option value="{{ $opsiBidang->id }}" @selected($bidangId === $opsiBidang->id)>{{ $opsiBidang->nama }}</option>
                        @endforeach
                    </select>
                </div>
            </div>

            <div class="mt-4 flex flex-wrap items-center gap-2">
                <button type="submit" class="btn-primary">Tampilkan</button>
                <a href="{{ route('laporan.index') }}" class="btn-secondary">Reset</a>
            </div>
        </form>

        <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
            <div class="card-panel p-5">
                <p class="text-xs font-semibold uppercase tracking-wider text-slate-500">Total Pagu</p>
                <p class="mt-2 text-xl font-bold tracking-tight text-slate-900">{{ rupiah($totalPagu) }}</p>
                <p class="mt-1 text-xs text-slate-400">{{ $rekapBidang->count() }} program</p>
            </div>
            <div class="card-panel p-5">
                <p class="text-xs font-semibold uppercase tracking-wider text-slate-500">Realisasi</p>
                <p class="mt-2 text-xl font-bold tracking-tight text-emerald-600">{{ rupiah($totalRealisasi) }}</p>
                <p class="mt-1 text-xs text-slate-400">{{ number_format($persenTotal, 1, ',', '.') }}% dari pagu</p>
            </div>
            <div class="card-panel p-5">
                <p class="text-xs font-semibold uppercase tracking-wider text-slate-500">Sisa Anggaran</p>
                <p class="mt-2 text-xl font-bold tracking-tight text-slate-900">{{ rupiah($totalSisa) }}</p>
                <p class="mt-1 text-xs text-slate-400">Pagu dikurangi realisasi</p>
            </div>
            <div class="card-panel p-5">
                <p class="text-xs font-semibold uppercase tracking-wider text-slate-500">Total Transaksi</p>
                <p class="mt-2 text-xl font-bold tracking-tight text-slate-900">{{ rupiah($totalNominal) }}</p>
                <p class="mt-1 text-xs text-slate-400">{{ $transaksi->count() }} transaksi sesuai filter</p>
            </div>
        </div>
    </div>

    <div class="card-panel print-card mt-6 p-6 md:p-10">
        <div class="border-b-2 border-slate-800 pb-5 text-center">
            <p class="text-[11px] font-semibold uppercase tracking-[0.28em] text-slate-500">Pemerintah Daerah</p>
            <h1 class="mt-1 text-xl font-bold tracking-wide text-slate-900">DINAS INDUSTRI DAN PERDAGANGAN</h1>
            <p class="mt-3 text-base font-semibold text-slate-900">LAPORAN REALISASI ANGGARAN BELANJA</p>
            <p class="mt-1 text-sm text-slate-600">
                Tahun Anggaran {{ $tahun }}
                @if ($bulan)
                    &middot; Bulan {{ $namaBulan[$bulan] ?? '' }}
                @endif
                @if ($bidangTerpilih)
                    &middot; {{ $bidangTerpilih->nama }}
                @endif
            </p>
        </div>

        <div class="mt-6">
            <h2 class="text-sm font-bold uppercase tracking-wider text-slate-800">A. Rekapitulasi per Program</h2>
            <div class="mt-3 overflow-x-auto">
                <table class="w-full border-collapse text-xs">
                    <thead>
                        <tr class="bg-slate-100">
                            <th class="border border-slate-300 px-3 py-2 text-left font-semibold text-slate-700">No</th>
                            <th class="border border-slate-300 px-3 py-2 text-left font-semibold text-slate-700">Program</th>
                            <th class="border border-slate-300 px-3 py-2 text-right font-semibold text-slate-700">Pagu Anggaran</th>
                            <th class="border border-slate-300 px-3 py-2 text-right font-semibold text-slate-700">Realisasi</th>
                            <th class="border border-slate-300 px-3 py-2 text-right font-semibold text-slate-700">Sisa</th>
                            <th class="border border-slate-300 px-3 py-2 text-right font-semibold text-slate-700">%</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($rekapBidang as $baris)
                            <tr>
                                <td class="border border-slate-300 px-3 py-2 text-slate-600">{{ $loop->iteration }}</td>
                                <td class="border border-slate-300 px-3 py-2 text-slate-800">
                                    <span class="font-semibold">{{ $baris['kode'] }}</span> — {{ $baris['nama'] }}
                                </td>
                                <td class="border border-slate-300 px-3 py-2 text-right text-slate-800">{{ rupiah($baris['pagu']) }}</td>
                                <td class="border border-slate-300 px-3 py-2 text-right text-slate-800">{{ rupiah($baris['realisasi']) }}</td>
                                <td class="border border-slate-300 px-3 py-2 text-right text-slate-800">{{ rupiah($baris['sisa']) }}</td>
                                <td class="border border-slate-300 px-3 py-2 text-right text-slate-800">{{ number_format($baris['persentase'], 1, ',', '.') }}%</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="border border-slate-300 px-3 py-6 text-center text-slate-500">
                                    Belum ada data program pada tahun anggaran ini.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                    <tfoot>
                        <tr class="bg-slate-100 font-bold">
                            <td colspan="2" class="border border-slate-300 px-3 py-2 text-right text-slate-900">JUMLAH</td>
                            <td class="border border-slate-300 px-3 py-2 text-right text-slate-900">{{ rupiah($totalPagu) }}</td>
                            <td class="border border-slate-300 px-3 py-2 text-right text-slate-900">{{ rupiah($totalRealisasi) }}</td>
                            <td class="border border-slate-300 px-3 py-2 text-right text-slate-900">{{ rupiah($totalSisa) }}</td>
                            <td class="border border-slate-300 px-3 py-2 text-right text-slate-900">{{ number_format($persenTotal, 1, ',', '.') }}%</td>
                        </tr>
                    </tfoot>
                </table>
            </div>
        </div>

        <div class="mt-8">
            <h2 class="text-sm font-bold uppercase tracking-wider text-slate-800">B. Rincian Transaksi Pencairan</h2>
            <div class="mt-3 overflow-x-auto">
                <table class="w-full border-collapse text-xs">
                    <thead>
                        <tr class="bg-slate-100">
                            <th class="border border-slate-300 px-3 py-2 text-left font-semibold text-slate-700">No</th>
                            <th class="border border-slate-300 px-3 py-2 text-left font-semibold text-slate-700">Tanggal</th>
                            <th class="border border-slate-300 px-3 py-2 text-left font-semibold text-slate-700">No. Bukti</th>
                            <th class="border border-slate-300 px-3 py-2 text-left font-semibold text-slate-700">Rekening / Program</th>
                            <th class="border border-slate-300 px-3 py-2 text-left font-semibold text-slate-700">Penerima</th>
                            <th class="border border-slate-300 px-3 py-2 text-left font-semibold text-slate-700">Keperluan</th>
                            <th class="border border-slate-300 px-3 py-2 text-right font-semibold text-slate-700">Jumlah</th>
                            <th class="border border-slate-300 px-3 py-2 text-left font-semibold text-slate-700">Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($transaksi as $item)
                            <tr>
                                <td class="border border-slate-300 px-3 py-2 align-top text-slate-600">{{ $loop->iteration }}</td>
                                <td class="border border-slate-300 px-3 py-2 align-top whitespace-nowrap text-slate-800">
                                    {{ $item->tanggal->translatedFormat('d/m/Y') }}
                                </td>
                                <td class="border border-slate-300 px-3 py-2 align-top font-mono text-[11px] text-slate-800">
                                    {{ $item->nomor_bukti ?? '—' }}
                                </td>
                                <td class="border border-slate-300 px-3 py-2 align-top text-slate-800">
                                    <span class="font-semibold">{{ $item->rekening?->kode_rekening }}</span>
                                    <span class="block text-[11px] text-slate-500">{{ $item->rekening?->bidang?->nama }}</span>
                                </td>
                                <td class="border border-slate-300 px-3 py-2 align-top text-slate-800">{{ $item->penerima }}</td>
                                <td class="border border-slate-300 px-3 py-2 align-top text-slate-600">{{ $item->keperluan }}</td>
                                <td class="border border-slate-300 px-3 py-2 align-top text-right whitespace-nowrap font-semibold text-slate-900">
                                    {{ rupiah($item->jumlah) }}
                                </td>
                                <td class="border border-slate-300 px-3 py-2 align-top">
                                    <span @class([
                                        'font-semibold',
                                        'text-amber-600' => $item->status->value === 'diajukan',
                                        'text-indigo-600' => $item->status->value === 'diverifikasi',
                                        'text-sky-600' => $item->status->value === 'disetujui',
                                        'text-rose-600' => $item->status->value === 'ditolak',
                                        'text-emerald-600' => $item->status->value === 'dicairkan',
                                    ])>{{ $item->status->label() }}</span>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="8" class="border border-slate-300 px-3 py-8 text-center text-slate-500">
                                    Tidak ada transaksi pencairan yang sesuai dengan filter.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                    <tfoot>
                        <tr class="bg-slate-100 font-bold">
                            <td colspan="6" class="border border-slate-300 px-3 py-2 text-right text-slate-900">
                                JUMLAH ({{ $transaksi->count() }} transaksi)
                            </td>
                            <td class="border border-slate-300 px-3 py-2 text-right text-slate-900">{{ rupiah($totalNominal) }}</td>
                            <td class="border border-slate-300 px-3 py-2"></td>
                        </tr>
                    </tfoot>
                </table>
            </div>
        </div>

        <div class="mt-10 grid grid-cols-2 gap-8 text-center text-sm">
            <div>
                <p class="text-slate-600">Mengetahui,</p>
                <p class="mt-1 font-semibold text-slate-900">Kepala Dinas</p>
                <div class="h-20"></div>
                <p class="mx-auto w-56 border-t border-slate-400 pt-1 text-slate-700">&nbsp;</p>
            </div>
            <div>
                <p class="text-slate-600">{{ now()->translatedFormat('d F Y') }}</p>
                <p class="mt-1 font-semibold text-slate-900">Bendahara Pengeluaran</p>
                <div class="h-20"></div>
                <p class="mx-auto w-56 border-t border-slate-400 pt-1 text-slate-700">&nbsp;</p>
            </div>
        </div>
    </div>
@endsection
