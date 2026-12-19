<?php

namespace App\Http\Controllers;

use App\Enums\PencairanStatus;
use App\Models\Bidang;
use App\Models\Pencairan;
use App\Models\Rekening;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(Request $request): View
    {
        $tahunList = tahun_anggaran_list();
        $tahun = (int) $request->integer('tahun', tahun_anggaran_aktif());

        if (! $tahunList->contains($tahun)) {
            $tahunList = $tahunList->push($tahun)->sortDesc()->values();
        }

        $rekenings = Rekening::query()->tahun($tahun)->denganSaldo()->get();
        $totalPagu = (float) $rekenings->sum(fn (Rekening $rekening) => (float) $rekening->pagu_anggaran);

        $pencairans = Pencairan::query()->tahun($tahun)->with('rekening.bidang')->get();
        $dicairkan = $pencairans->filter(fn (Pencairan $p) => $p->status === PencairanStatus::Dicairkan);
        $menunggu = $pencairans->filter(fn (Pencairan $p) => in_array($p->status, [PencairanStatus::Diajukan, PencairanStatus::Diverifikasi], true));
        $disetujui = $pencairans->filter(fn (Pencairan $p) => $p->status === PencairanStatus::Disetujui);

        $totalRealisasi = (float) $dicairkan->sum(fn (Pencairan $p) => (float) $p->jumlah);
        $sisaSaldo = $totalPagu - $totalRealisasi;
        $persentaseRealisasi = $totalPagu > 0 ? round($totalRealisasi / $totalPagu * 100, 1) : 0.0;

        $nominalMenunggu = (float) $menunggu->sum(fn (Pencairan $p) => (float) $p->jumlah)
            + (float) $disetujui->sum(fn (Pencairan $p) => (float) $p->jumlah);

        $bulanan = array_fill(1, 12, 0.0);

        foreach ($dicairkan as $pencairan) {
            $tanggal = $pencairan->tanggal_pencairan ?? $pencairan->tanggal;

            if ($tanggal && (int) $tanggal->year === $tahun) {
                $bulanan[(int) $tanggal->month] += (float) $pencairan->jumlah;
            }
        }

        $statusRingkas = [];

        foreach (PencairanStatus::cases() as $status) {
            $items = $pencairans->filter(fn (Pencairan $p) => $p->status === $status);
            $statusRingkas[$status->value] = [
                'status' => $status,
                'jumlah' => $items->count(),
                'nominal' => (float) $items->sum(fn (Pencairan $p) => (float) $p->jumlah),
            ];
        }

        $bidangRingkas = Bidang::query()
            ->whereHas('rekenings', fn ($query) => $query->tahun($tahun))
            ->with(['rekenings' => fn ($query) => $query->tahun($tahun)->denganSaldo()])
            ->orderBy('nama')
            ->get()
            ->map(function (Bidang $bidang) {
                $pagu = (float) $bidang->rekenings->sum(fn (Rekening $rekening) => (float) $rekening->pagu_anggaran);
                $realisasi = (float) $bidang->rekenings->sum(fn (Rekening $rekening) => $rekening->realisasi);

                return [
                    'id' => $bidang->id,
                    'kode' => $bidang->kode,
                    'nama' => $bidang->nama,
                    'pagu' => $pagu,
                    'realisasi' => $realisasi,
                    'sisa' => $pagu - $realisasi,
                    'persentase' => $pagu > 0 ? round($realisasi / $pagu * 100, 1) : 0.0,
                    'jumlah_rekening' => $bidang->rekenings->count(),
                ];
            })
            ->sortByDesc('pagu')
            ->values();

        $pencairanTerbaru = Pencairan::query()
            ->tahun($tahun)
            ->with('rekening.bidang')
            ->orderByDesc('tanggal')
            ->orderByDesc('id')
            ->limit(6)
            ->get();

        return view('dashboard', [
            'tahun' => $tahun,
            'tahunList' => $tahunList,
            'totalPagu' => $totalPagu,
            'totalRealisasi' => $totalRealisasi,
            'sisaSaldo' => $sisaSaldo,
            'persentaseRealisasi' => $persentaseRealisasi,
            'nominalMenunggu' => $nominalMenunggu,
            'jumlahMenunggu' => $menunggu->count() + $disetujui->count(),
            'jumlahPengajuan' => $pencairans->count(),
            'bulanan' => $bulanan,
            'statusRingkas' => $statusRingkas,
            'bidangRingkas' => $bidangRingkas,
            'pencairanTerbaru' => $pencairanTerbaru,
        ]);
    }
}
