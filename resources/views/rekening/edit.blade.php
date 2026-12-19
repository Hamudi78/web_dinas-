@extends('layouts.app')

@section('title', 'Ubah Rekening Anggaran')
@section('subtitle', 'Kelola pagu anggaran belanja dinas')

@section('content')
    <div class="grid gap-6 lg:grid-cols-3">
        <form method="POST" action="{{ route('anggaran.update', $rekening) }}" class="card-panel space-y-6 p-5 md:p-6 lg:col-span-2">
            @csrf
            @method('PUT')

            <div>
                <a href="{{ route('anggaran.index', ['tahun' => $rekening->tahun]) }}" class="text-xs font-semibold text-slate-500 hover:text-slate-800">&larr; Kembali ke daftar anggaran</a>
                <h2 class="mt-2 text-base font-semibold text-slate-900">Ubah Rekening</h2>
                <p class="text-sm text-slate-500">{{ $rekening->kode_rekening }} — {{ $rekening->uraian }}</p>
            </div>

            @include('rekening._form', ['rekening' => $rekening, 'tahunDefault' => $rekening->tahun])

            <div class="flex items-center justify-end gap-2 border-t border-slate-100 pt-5">
                <a href="{{ route('anggaran.index', ['tahun' => $rekening->tahun]) }}" class="btn-secondary">Batal</a>
                <button type="submit" class="btn-emerald">Simpan Perubahan</button>
            </div>
        </form>

        <aside class="space-y-4">
            <div class="card-panel p-5">
                <h3 class="text-sm font-semibold text-slate-900">Ringkasan Pemakaian</h3>
                <dl class="mt-4 space-y-3 text-sm">
                    <div class="flex items-center justify-between gap-3">
                        <dt class="text-slate-500">Pagu saat ini</dt>
                        <dd class="font-semibold tabular-nums text-slate-900">{{ rupiah($rekening->pagu_anggaran) }}</dd>
                    </div>
                    <div class="flex items-center justify-between gap-3">
                        <dt class="text-slate-500">Dana dicairkan</dt>
                        <dd class="font-medium tabular-nums text-emerald-700">{{ rupiah($rekening->totalDicairkan()) }}</dd>
                    </div>
                    <div class="flex items-center justify-between gap-3">
                        <dt class="text-slate-500">Komitmen berjalan</dt>
                        <dd class="font-medium tabular-nums text-amber-600">{{ rupiah($rekening->totalKomitmen()) }}</dd>
                    </div>
                    <div class="flex items-center justify-between gap-3 border-t border-slate-100 pt-3">
                        <dt class="font-semibold text-slate-700">Total terpakai</dt>
                        <dd class="font-bold tabular-nums text-slate-900">{{ rupiah($terpakai) }}</dd>
                    </div>
                </dl>
                <p class="mt-4 rounded-xl bg-slate-50 p-3 text-xs leading-relaxed text-slate-500">
                    Pagu anggaran tidak boleh lebih kecil dari total dana yang sudah terpakai agar saldo tidak menjadi negatif.
                </p>
            </div>

            <div class="rounded-2xl border border-slate-200 bg-white p-5 text-xs leading-relaxed text-slate-500">
                <p class="font-semibold text-slate-700">Sisa saldo saat ini</p>
                <p class="mt-1 text-lg font-bold tabular-nums text-emerald-700">{{ rupiah($rekening->sisaSaldo()) }}</p>
                <p class="mt-1">Belum termasuk komitmen pengajuan yang masih berjalan.</p>
            </div>
        </aside>
    </div>

    @if ($rincian->isNotEmpty())
        <div class="card-panel mt-6 overflow-hidden">
            <div class="flex flex-wrap items-start justify-between gap-3 border-b border-slate-100 px-5 py-4 md:px-6">
                <div>
                    <h3 class="text-base font-semibold text-slate-900">Rincian RKA {{ $rekening->tahun }}</h3>
                    <p class="mt-0.5 text-xs text-slate-500">
                        {{ $rincian->count() }} item · total {{ rupiah($totalRincian) }} · {{ $rekening->bidang->nama }}
                    </p>
                </div>
                <span class="inline-flex items-center rounded-full bg-slate-100 px-3 py-1 text-xs font-semibold text-slate-600">
                    Pagu tersimpan {{ rupiah($rekening->pagu_anggaran) }}
                </span>
            </div>

            <div class="max-h-[34rem] overflow-auto">
                <table class="min-w-full divide-y divide-slate-100">
                    <thead class="sticky top-0 z-10 bg-slate-50/95 backdrop-blur">
                        <tr>
                            <th class="table-th w-12">No</th>
                            <th class="table-th">Sub Kegiatan / Uraian</th>
                            <th class="table-th text-right">Koefisien</th>
                            <th class="table-th">Satuan</th>
                            <th class="table-th text-right">Harga</th>
                            <th class="table-th text-right">PPN</th>
                            <th class="table-th text-right">Total</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 bg-white">
                        @foreach ($rincian as $item)
                            <tr class="align-top transition hover:bg-slate-50/60">
                                <td class="table-td text-xs text-slate-400">{{ $loop->iteration }}</td>
                                <td class="table-td">
                                    <p class="text-[11px] font-semibold uppercase tracking-wider text-slate-400">{{ $item->subKegiatan->kode }}</p>
                                    <p class="mt-0.5 max-w-xl text-sm font-medium text-slate-800">{{ $item->uraian }}</p>
                                    <p class="mt-0.5 max-w-xl text-[11px] leading-relaxed text-slate-500">{{ $item->subKegiatan->nama }}</p>
                                    @if ($item->sub_hash)
                                        <p class="mt-1 text-[11px] font-semibold text-slate-600">{{ $item->sub_hash }}</p>
                                    @endif
                                    @php($hashLabel = trim((string) preg_replace('/\s*Sumber Dana\s*:.*$/iu', '', (string) $item->hash)))
                                    @if ($hashLabel !== '')
                                        <p class="mt-0.5 max-w-xl truncate text-[11px] text-slate-400" title="{{ $item->hash }}">{{ $hashLabel }}</p>
                                    @endif
                                    <p class="mt-0.5 text-[10px] font-medium text-slate-400">Sumber dana: {{ $item->sumber_dana }}</p>
                                </td>
                                <td class="table-td text-right tabular-nums" title="{{ $item->koefisien_teks }}">
                                    {{ number_format((float) $item->koefisien, 2, ',', '.') }}
                                </td>
                                <td class="table-td text-xs text-slate-600">{{ $item->satuan }}</td>
                                <td class="table-td text-right tabular-nums">{{ rupiah($item->harga_satuan) }}</td>
                                <td class="table-td text-right tabular-nums">{{ rupiah($item->ppn) }}</td>
                                <td class="table-td text-right font-semibold tabular-nums text-slate-800">{{ rupiah($item->total) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                    <tfoot class="sticky bottom-0 bg-slate-50">
                        <tr>
                            <td colspan="6" class="table-td text-right text-xs font-bold uppercase tracking-wider text-slate-600">Jumlah rincian</td>
                            <td class="table-td text-right font-bold tabular-nums text-slate-900">{{ rupiah($totalRincian) }}</td>
                        </tr>
                    </tfoot>
                </table>
            </div>
        </div>
    @endif
@endsection
