<?php

namespace App\Http\Controllers;

use App\Enums\PencairanStatus;
use App\Models\Bidang;
use App\Models\Pencairan;
use App\Models\Rekening;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\View\View;

class LaporanController extends Controller
{
    public function index(Request $request): View
    {
        $tahunList = tahun_anggaran_list();
        $tahun = (int) $request->integer('tahun', tahun_anggaran_aktif());

        if (! $tahunList->contains($tahun)) {
            $tahunList = $tahunList->push($tahun)->sortDesc()->values();
        }

        $daftarStatus = array_map(fn (PencairanStatus $status) => $status->value, PencairanStatus::cases());
        $status = in_array($request->input('status'), $daftarStatus, true) ? $request->input('status') : null;
        $bulan = $request->filled('bulan') ? $request->integer('bulan') : null;
        $bidangId = $request->filled('bidang') ? $request->integer('bidang') : null;

        $transaksi = Pencairan::query()
            ->tahun($tahun)
            ->with('rekening.bidang')
            ->when($bulan, fn (Builder $q) => $q->whereMonth('tanggal', $bulan))
            ->when($bidangId, fn (Builder $q) => $q->whereHas('rekening', fn (Builder $q) => $q->where('bidang_id', $bidangId)))
            ->when($status, fn (Builder $q) => $q->where('status', $status))
            ->orderBy('tanggal')
            ->orderBy('id')
            ->get();

        $ringkasanStatus = [];

        foreach (PencairanStatus::cases() as $item) {
            $items = $transaksi->filter(fn (Pencairan $p) => $p->status === $item);
            $ringkasanStatus[$item->value] = [
                'status' => $item,
                'jumlah' => $items->count(),
                'nominal' => (float) $items->sum(fn (Pencairan $p) => (float) $p->jumlah),
            ];
        }

        $rekapBidang = Bidang::query()
            ->whereHas('rekenings', fn ($query) => $query->tahun($tahun))
            ->with(['rekenings' => fn ($query) => $query->tahun($tahun)->denganSaldo()])
            ->when($bidangId, fn (Builder $q) => $q->whereKey($bidangId))
            ->orderBy('kode')
            ->get()
            ->map(function (Bidang $bidang) {
                $pagu = (float) $bidang->rekenings->sum(fn (Rekening $rekening) => (float) $rekening->pagu_anggaran);
                $realisasi = (float) $bidang->rekenings->sum(fn (Rekening $rekening) => $rekening->realisasi);

                return [
                    'kode' => $bidang->kode,
                    'nama' => $bidang->nama,
                    'pagu' => $pagu,
                    'realisasi' => $realisasi,
                    'sisa' => $pagu - $realisasi,
                    'persentase' => $pagu > 0 ? round($realisasi / $pagu * 100, 1) : 0.0,
                ];
            });

        $bidangs = Bidang::query()->orderBy('kode')->get();

        return view('laporan.index', [
            'tahun' => $tahun,
            'tahunList' => $tahunList,
            'bulan' => $bulan,
            'status' => $status,
            'bidangId' => $bidangId,
            'bidangs' => $bidangs,
            'transaksi' => $transaksi,
            'ringkasanStatus' => $ringkasanStatus,
            'totalNominal' => (float) $transaksi->sum(fn (Pencairan $p) => (float) $p->jumlah),
            'rekapBidang' => $rekapBidang,
        ]);
    }
}
