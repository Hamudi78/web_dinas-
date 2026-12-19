@extends('layouts.app')

@section('title', 'Dashboard')
@section('subtitle', 'Ringkasan anggaran dan realisasi tahun ' . $tahun)

@section('content')
    @php
        $namaBulan = [1 => 'Jan', 2 => 'Feb', 3 => 'Mar', 4 => 'Apr', 5 => 'Mei', 6 => 'Jun', 7 => 'Jul', 8 => 'Agu', 9 => 'Sep', 10 => 'Okt', 11 => 'Nov', 12 => 'Des'];
        $maxBulanan = max($bulanan) ?: 1;
        $maxNominalStatus = collect($statusRingkas)->max('nominal') ?: 1;
    @endphp

    <div class="space-y-6">
        <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h2 class="text-lg font-bold tracking-tight text-slate-900">Ringkasan Tahun Anggaran {{ $tahun }}</h2>
                <p class="text-sm text-slate-500">Pantau pagu, realisasi, dan saldo anggaran belanja secara real-time.</p>
            </div>

            <div class="flex flex-wrap items-center gap-2">
                <form method="GET" action="{{ route('dashboard') }}">
                    <label for="tahun" class="sr-only">Tahun anggaran</label>
                    <select id="tahun" name="tahun" onchange="this.form.submit()"
                            class="field-input w-auto min-w-[7.5rem] py-2.5 pr-9 text-sm font-medium">
                        @foreach ($tahunList as $itemTahun)
                            <option value="{{ $itemTahun }}" @selected($itemTahun === $tahun)>Tahun {{ $itemTahun }}</option>
                        @endforeach
                    </select>
                </form>
                @if (auth()->user()->isAdmin())
                    <a href="{{ route('pencairan.create') }}" class="btn-emerald">
                        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15" />
                        </svg>
                        Ajukan Pencairan
                    </a>
                @elseif (auth()->user()->isBendahara())
                    <a href="{{ route('pencairan.index', ['status' => \App\Enums\PencairanStatus::Diajukan->value, 'tahun' => $tahun]) }}" class="btn-emerald">
                        Verifikasi Pengajuan
                    </a>
                @elseif (auth()->user()->isKepalaDinas())
                    <a href="{{ route('pencairan.index', ['status' => \App\Enums\PencairanStatus::Diverifikasi->value, 'tahun' => $tahun]) }}" class="btn-emerald">
                        Persetujuan Pencairan
                    </a>
                @endif
            </div>
        </div>

        <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
            <x-stat-card label="Total Pagu" :value="rupiah($totalPagu)" :hint="'Tahun anggaran ' . $tahun" tone="slate" icon="wallet" />
            <x-stat-card label="Realisasi (Cair)" :value="rupiah($totalRealisasi)" :hint="rupiah_angka($persentaseRealisasi) . '% dari total pagu'" tone="emerald" icon="trending-up">
                <x-slot:footer>
                    <div class="h-1.5 w-full overflow-hidden rounded-full bg-slate-100">
                        <div class="h-full rounded-full bg-emerald-500 transition-all" style="width: {{ $persentaseRealisasi }}%"></div>
                    </div>
                </x-slot:footer>
            </x-stat-card>
            <x-stat-card label="Sisa Saldo" :value="rupiah($sisaSaldo)" hint="Pagu dikurangi dana yang telah cair" tone="sky" icon="banknotes" />
            <x-stat-card label="Belum Cair" :value="rupiah($nominalMenunggu)" :hint="$jumlahMenunggu . ' transaksi dalam proses'" tone="amber" icon="clock" />
        </div>

        <div class="grid gap-6 xl:grid-cols-3">
            <div class="card-panel p-5 md:p-6 xl:col-span-2">
                <div class="flex items-start justify-between gap-4">
                    <div>
                        <h3 class="text-base font-semibold text-slate-900">Realisasi Anggaran per Bulan</h3>
                        <p class="mt-0.5 text-sm text-slate-500">Dana yang telah dicairkan sepanjang tahun {{ $tahun }}.</p>
                    </div>
                    <span class="shrink-0 rounded-full bg-emerald-50 px-3 py-1 text-xs font-semibold text-emerald-700 ring-1 ring-inset ring-emerald-600/10">
                        {{ rupiah($totalRealisasi) }}
                    </span>
                </div>

                <div class="mt-6">
                    <div class="flex h-56 items-end gap-1.5 sm:gap-3">
                        @foreach ($bulanan as $bulan => $nilai)
                            @php $tinggi = $nilai > 0 ? max(8, (int) round($nilai / $maxBulanan * 180)) : 3; @endphp
                            <div class="flex h-full flex-1 flex-col items-center justify-end gap-2">
                                <div class="w-full max-w-9 rounded-t-lg bg-gradient-to-t from-emerald-600 to-emerald-400/70 transition-all hover:from-emerald-700 hover:to-emerald-500"
                                     style="height: {{ $tinggi }}px"
                                     title="{{ $namaBulan[$bulan] }}: {{ rupiah($nilai) }}"></div>
                                <span class="text-[10px] font-medium text-slate-400">{{ $namaBulan[$bulan] }}</span>
                            </div>
                        @endforeach
                    </div>
                </div>

                <div class="mt-5 flex flex-wrap items-center justify-between gap-2 border-t border-slate-100 pt-4 text-xs text-slate-500">
                    <p>Total {{ $jumlahPengajuan }} transaksi tercatat pada tahun ini.</p>
                    <a href="{{ route('laporan.index', ['tahun' => $tahun]) }}" class="font-semibold text-emerald-700 hover:text-emerald-800">
                        Lihat laporan lengkap &rarr;
                    </a>
                </div>
            </div>

            <div class="card-panel flex flex-col p-5 md:p-6">
                <div class="flex items-center justify-between">
                    <h3 class="text-base font-semibold text-slate-900">Status Pencairan</h3>
                    <a href="{{ route('pencairan.index', ['tahun' => $tahun]) }}" class="text-xs font-semibold text-emerald-700 hover:text-emerald-800">Semua</a>
                </div>

                <div class="mt-5 flex-1 space-y-5">
                    @foreach ($statusRingkas as $item)
                        <div>
                            <div class="flex items-center justify-between gap-3 text-sm">
                                <span class="flex items-center gap-2 font-medium text-slate-700">
                                    <span class="h-2 w-2 rounded-full {{ $item['status']->dotClasses() }}"></span>
                                    {{ $item['status']->label() }}
                                </span>
                                <span class="font-semibold text-slate-900 tabular-nums">{{ $item['jumlah'] }} transaksi</span>
                            </div>
                            <div class="mt-2 h-1.5 w-full overflow-hidden rounded-full bg-slate-100">
                                <div class="h-full rounded-full {{ $item['status']->barClasses() }}"
                                     style="width: {{ $item['nominal'] > 0 ? max(3, round($item['nominal'] / $maxNominalStatus * 100)) : 0 }}%"></div>
                            </div>
                            <p class="mt-1.5 text-right text-xs text-slate-500 tabular-nums">{{ rupiah($item['nominal']) }}</p>
                        </div>
                    @endforeach
                </div>

                @if (auth()->user()->isAdmin())
                    <a href="{{ route('pencairan.create') }}" class="btn-secondary mt-5 w-full">Catat Pencairan Baru</a>
                @else
                    <a href="{{ route('pencairan.index', ['tahun' => $tahun]) }}" class="btn-secondary mt-5 w-full">Lihat Semua Pencairan</a>
                @endif
            </div>
        </div>

        <div class="grid gap-6 xl:grid-cols-3">
            <div class="card-panel overflow-hidden xl:col-span-2">
                <div class="flex items-center justify-between border-b border-slate-100 px-5 py-4 md:px-6">
                    <div>
                        <h3 class="text-base font-semibold text-slate-900">Saldo per Program</h3>
                        <p class="text-xs text-slate-500">Akumulasi seluruh rekening belanja tahun {{ $tahun }}.</p>
                    </div>
                    @if (auth()->user()->isAdmin())
                        <a href="{{ route('anggaran.index', ['tahun' => $tahun]) }}" class="text-xs font-semibold text-emerald-700 hover:text-emerald-800">Kelola anggaran</a>
                    @endif
                </div>

                @if ($bidangRingkas->isEmpty())
                    <x-empty-state title="Belum ada data program" description="Tambahkan program dan rekening anggaran untuk melihat ringkasan saldo.">
                        @if (auth()->user()->isAdmin())
                            <x-slot:action>
                                <a href="{{ route('bidang.create') }}" class="btn-primary">Tambah Program</a>
                            </x-slot:action>
                        @endif
                    </x-empty-state>
                @else
                    <div class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-slate-100">
                            <thead class="bg-slate-50/70">
                                <tr>
                                    <th class="table-th">Program</th>
                                    <th class="table-th text-right">Pagu</th>
                                    <th class="table-th text-right">Realisasi</th>
                                    <th class="table-th text-right">Sisa</th>
                                    <th class="table-th">Serapan</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100 bg-white">
                                @foreach ($bidangRingkas as $bidang)
                                    <tr class="transition hover:bg-slate-50/60">
                                        <td class="table-td">
                                            @if (auth()->user()->isAdmin())
                                                <a href="{{ route('anggaran.index', ['tahun' => $tahun, 'bidang' => $bidang['id']]) }}"
                                                   class="font-semibold text-slate-800 hover:text-emerald-700">{{ $bidang['nama'] }}</a>
                                            @else
                                                <span class="font-semibold text-slate-800">{{ $bidang['nama'] }}</span>
                                            @endif
                                            <p class="mt-0.5 text-[11px] font-medium uppercase tracking-wider text-slate-400">{{ $bidang['kode'] }} · {{ $bidang['jumlah_rekening'] }} rekening</p>
                                        </td>
                                        <td class="table-td text-right tabular-nums">{{ rupiah($bidang['pagu']) }}</td>
                                        <td class="table-td text-right tabular-nums">{{ rupiah($bidang['realisasi']) }}</td>
                                        <td class="table-td text-right font-semibold tabular-nums {{ $bidang['sisa'] <= 0 ? 'text-rose-600' : 'text-emerald-700' }}">{{ rupiah($bidang['sisa']) }}</td>
                                        <td class="table-td">
                                            <div class="flex items-center gap-2">
                                                <div class="h-1.5 w-24 overflow-hidden rounded-full bg-slate-100">
                                                    <div class="h-full rounded-full bg-emerald-500" style="width: {{ $bidang['persentase'] }}%"></div>
                                                </div>
                                                <span class="text-xs font-medium text-slate-500 tabular-nums">{{ rupiah_angka($bidang['persentase']) }}%</span>
                                            </div>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </div>

            <div class="card-panel flex flex-col overflow-hidden">
                <div class="flex items-center justify-between border-b border-slate-100 px-5 py-4">
                    <h3 class="text-base font-semibold text-slate-900">Pencairan Terbaru</h3>
                    <a href="{{ route('pencairan.index', ['tahun' => $tahun]) }}" class="text-xs font-semibold text-emerald-700 hover:text-emerald-800">Semua</a>
                </div>

                @if ($pencairanTerbaru->isEmpty())
                    <x-empty-state title="Belum ada pencairan" description="Pengajuan pencairan akan muncul di sini." />
                @else
                    <ul class="divide-y divide-slate-100">
                        @foreach ($pencairanTerbaru as $item)
                            <li>
                                <a href="{{ route('pencairan.show', $item) }}" class="flex items-start justify-between gap-3 px-5 py-3.5 transition hover:bg-slate-50/70">
                                    <div class="min-w-0">
                                        <p class="truncate text-sm font-semibold text-slate-800">{{ $item->nomor_bukti }}</p>
                                        <p class="mt-0.5 truncate text-xs text-slate-500">{{ $item->rekening->uraian }}</p>
                                        <p class="mt-1 truncate text-[11px] text-slate-400">{{ $item->tanggal->translatedFormat('d M Y') }} · {{ $item->penerima }}</p>
                                    </div>
                                    <div class="shrink-0 text-right">
                                        <p class="text-sm font-bold text-slate-900 tabular-nums">{{ rupiah($item->jumlah) }}</p>
                                        <x-status-badge :status="$item->status" class="mt-1.5" />
                                    </div>
                                </a>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </div>
        </div>
    </div>
@endsection
