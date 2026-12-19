<?php

namespace App\Http\Controllers;

use App\Models\Rekening;
use App\Models\Rka;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\View\View;

class RkaController extends Controller
{
    public function __invoke(Request $request): View
    {
        $tahunList = tahun_anggaran_list();
        $tahun = (int) $request->integer('tahun', tahun_anggaran_aktif());

        if (! $tahunList->contains($tahun)) {
            $tahunList = $tahunList->push($tahun)->sortDesc()->values();
        }

        $adaData = $tahun === tahun_anggaran_aktif()
            && Rekening::query()->where('tahun', $tahun)->exists();

        $subKegiatans = $adaData
            ? Rka::query()
                ->select(['KD_SUB_KEG', 'SUB_KEG'])
                ->distinct()
                ->orderBy('KD_SUB_KEG')
                ->get()
            : collect();

        $sub = $subKegiatans->contains(fn (Rka $item) => $item->KD_SUB_KEG === $request->input('sub'))
            ? $request->input('sub')
            : null;

        $query = Rka::query();

        if (! $adaData) {
            $query->whereRaw('1 = 0');
        } else {
            $query
                ->when($sub, fn (Builder $q) => $q->where('KD_SUB_KEG', $sub))
                ->when($request->filled('q'), function (Builder $q) use ($request) {
                    $keyword = '%' . mb_substr(trim((string) $request->input('q')), 0, 100) . '%';

                    $q->where(function (Builder $q) use ($keyword) {
                        foreach ([
                            'KD_PROG', 'PROG', 'KD_KEG', 'KEG', 'KD_SUB_KEG', 'SUB_KEG',
                            'KD_REK', 'URAI_KD_REK', 'URAIAN', '[ # ]', '[ - ]',
                        ] as $kolom) {
                            $q->orWhere($kolom, 'like', $keyword);
                        }
                    });
                });
        }

        $ringkasan = (clone $query)
            ->selectRaw('COUNT(*) as baris, COALESCE(SUM(TOTAL_OLD), 0) as total, COUNT(DISTINCT KD_REK) as rekening, COUNT(DISTINCT KD_SUB_KEG) as sub_kegiatan')
            ->first();

        $rkas = $query
            ->orderBy('ID')
            ->paginate(25)
            ->withQueryString();

        return view('rka.index', [
            'rkas' => $rkas,
            'tahunList' => $tahunList,
            'tahunAnggaran' => $tahun,
            'adaData' => $adaData,
            'subKegiatans' => $subKegiatans,
            'subTerpilih' => $sub,
            'ringkasan' => $ringkasan,
        ]);
    }
}
