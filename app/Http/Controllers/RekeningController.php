<?php

namespace App\Http\Controllers;

use App\Enums\PencairanStatus;
use App\Http\Requests\RekeningRequest;
use App\Models\Bidang;
use App\Models\Pencairan;
use App\Models\Rekening;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class RekeningController extends Controller
{
    public function index(Request $request): View
    {
        $tahunList = tahun_anggaran_list();
        $tahun = (int) $request->integer('tahun', tahun_anggaran_aktif());

        if (! $tahunList->contains($tahun)) {
            $tahunList = $tahunList->push($tahun)->sortDesc()->values();
        }

        $query = Rekening::query()
            ->tahun($tahun)
            ->when($request->filled('bidang'), fn (Builder $q) => $q->where('bidang_id', $request->integer('bidang')))
            ->when($request->filled('q'), function (Builder $q) use ($request) {
                $keyword = '%' . trim((string) $request->input('q')) . '%';
                $q->where(function (Builder $q) use ($keyword) {
                    $q->where('kode_rekening', 'like', $keyword)
                        ->orWhere('uraian', 'like', $keyword);
                });
            });

        $ringkasanPagu = (float) (clone $query)->sum('pagu_anggaran');

        $ringkasanDicairkan = (float) Pencairan::query()
            ->where('status', PencairanStatus::Dicairkan)
            ->whereIn('rekening_id', (clone $query)->select('id'))
            ->sum('jumlah');

        $ringkasanKomitmen = (float) Pencairan::query()
            ->whereIn('status', [PencairanStatus::Diajukan, PencairanStatus::Disetujui])
            ->whereIn('rekening_id', (clone $query)->select('id'))
            ->sum('jumlah');

        $rekenings = (clone $query)
            ->with('bidang')
            ->denganSaldo()
            ->orderBy('kode_rekening')
            ->paginate(15)
            ->withQueryString();

        $bidangs = Bidang::query()->orderBy('kode')->get();

        return view('rekening.index', [
            'tahun' => $tahun,
            'tahunList' => $tahunList,
            'rekenings' => $rekenings,
            'bidangs' => $bidangs,
            'ringkasanPagu' => $ringkasanPagu,
            'ringkasanDicairkan' => $ringkasanDicairkan,
            'ringkasanSisa' => $ringkasanPagu - $ringkasanDicairkan,
            'ringkasanKomitmen' => $ringkasanKomitmen,
        ]);
    }

    public function create(Request $request): View
    {
        $bidangs = Bidang::query()->orderBy('kode')->get();

        return view('rekening.create', [
            'bidangs' => $bidangs,
            'tahunDefault' => (int) $request->integer('tahun', tahun_anggaran_aktif()),
        ]);
    }

    public function store(RekeningRequest $request): RedirectResponse
    {
        $rekening = Rekening::create($request->validated());

        return redirect()
            ->route('anggaran.index', ['tahun' => $rekening->tahun])
            ->with('success', 'Rekening anggaran berhasil ditambahkan.');
    }

    public function edit(Rekening $rekening): View
    {
        $bidangs = Bidang::query()->orderBy('kode')->get();
        $terpakai = $rekening->totalDicairkan() + $rekening->totalKomitmen();
        $rincian = $rekening->rincianBelanjas()
            ->where('tahun', $rekening->tahun)
            ->with('subKegiatan.kegiatan')
            ->orderBy('baris_sumber')
            ->get();
        $totalRincian = (float) $rincian->sum('total');

        return view('rekening.edit', compact('rekening', 'bidangs', 'terpakai', 'rincian', 'totalRincian'));
    }

    public function update(RekeningRequest $request, Rekening $rekening): RedirectResponse
    {
        $rekening->update($request->validated());

        return redirect()
            ->route('anggaran.index', ['tahun' => $rekening->tahun])
            ->with('success', 'Rekening anggaran berhasil diperbarui.');
    }

    public function destroy(Rekening $rekening): RedirectResponse
    {
        if ($rekening->pencairans()->exists()) {
            return back()->with('error', 'Rekening tidak dapat dihapus karena sudah memiliki riwayat pencairan.');
        }

        if ($rekening->rincianBelanjas()->exists()) {
            return back()->with('error', 'Rekening tidak dapat dihapus karena masih memiliki rincian RKA.');
        }

        $rekening->delete();

        return redirect()
            ->route('anggaran.index', ['tahun' => $rekening->tahun])
            ->with('success', 'Rekening anggaran berhasil dihapus.');
    }
}
