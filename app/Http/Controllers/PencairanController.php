<?php

namespace App\Http\Controllers;

use App\Enums\PencairanStatus;
use App\Http\Requests\StorePencairanRequest;
use App\Models\Pencairan;
use App\Models\Rekening;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class PencairanController extends Controller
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

        $query = Pencairan::query()
            ->tahun($tahun)
            ->with('rekening.bidang')
            ->when($status, fn (Builder $q) => $q->where('status', $status))
            ->when($request->filled('bulan'), fn (Builder $q) => $q->whereMonth('tanggal', $request->integer('bulan')))
            ->when($request->filled('q'), function (Builder $q) use ($request) {
                $keyword = '%' . trim((string) $request->input('q')) . '%';
                $q->where(function (Builder $q) use ($keyword) {
                    $q->where('nomor_bukti', 'like', $keyword)
                        ->orWhere('penerima', 'like', $keyword)
                        ->orWhereHas('rekening', function (Builder $q) use ($keyword) {
                            $q->where('kode_rekening', 'like', $keyword)
                                ->orWhere('uraian', 'like', $keyword);
                        });
                });
            });

        $pencairans = (clone $query)
            ->orderByDesc('tanggal')
            ->orderByDesc('id')
            ->paginate(15)
            ->withQueryString();

        $semua = Pencairan::query()->tahun($tahun)->get(['id', 'status', 'jumlah']);
        $ringkasanStatus = [
            'semua' => [
                'jumlah' => $semua->count(),
                'nominal' => (float) $semua->sum(fn (Pencairan $p) => (float) $p->jumlah),
            ],
        ];

        foreach (PencairanStatus::cases() as $item) {
            $filtered = $semua->filter(fn (Pencairan $p) => $p->status === $item);
            $ringkasanStatus[$item->value] = [
                'jumlah' => $filtered->count(),
                'nominal' => (float) $filtered->sum(fn (Pencairan $p) => (float) $p->jumlah),
            ];
        }

        return view('pencairan.index', [
            'tahun' => $tahun,
            'tahunList' => $tahunList,
            'statusTerpilih' => $status,
            'pencairans' => $pencairans,
            'ringkasanStatus' => $ringkasanStatus,
        ]);
    }

    public function create(Request $request): View
    {
        $tahunList = tahun_anggaran_list();
        $tahun = (int) $request->integer('tahun', tahun_anggaran_aktif());

        if (! $tahunList->contains($tahun)) {
            $tahunList = $tahunList->push($tahun)->sortDesc()->values();
        }

        $rekenings = Rekening::query()
            ->tahun($tahun)
            ->denganSaldo()
            ->with('bidang')
            ->orderBy('kode_rekening')
            ->get();

        return view('pencairan.create', [
            'tahun' => $tahun,
            'tahunList' => $tahunList,
            'rekenings' => $rekenings,
            'rekeningTerpilih' => $request->integer('rekening') ?: null,
        ]);
    }

    public function store(StorePencairanRequest $request): RedirectResponse
    {
        $data = $request->validated();

        $pencairan = DB::transaction(function () use ($data, $request) {
            $rekening = Rekening::query()->lockForUpdate()->findOrFail($data['rekening_id']);
            $tersedia = $rekening->sisaDapatDiajukan();

            if ((float) $data['jumlah'] > $tersedia + 0.001) {
                throw ValidationException::withMessages([
                    'jumlah' => 'Jumlah pencairan melebihi sisa anggaran yang dapat diajukan (' . rupiah($tersedia) . ').',
                ]);
            }

            $pencairan = Pencairan::create([
                'rekening_id' => $rekening->id,
                'tanggal' => $data['tanggal'],
                'jumlah' => $data['jumlah'],
                'penerima' => $data['penerima'],
                'keperluan' => $data['keperluan'],
                'status' => PencairanStatus::Diajukan,
                'catatan' => $data['catatan'] ?? null,
                'created_by' => $request->user()->id,
            ]);

            $pencairan->forceFill([
                'nomor_bukti' => 'PC/' . $pencairan->tanggal->year . '/' . str_pad((string) $pencairan->id, 4, '0', STR_PAD_LEFT),
            ])->save();

            $pencairan->histories()->create([
                'status' => PencairanStatus::Diajukan,
                'catatan' => 'Pengajuan pencairan dibuat.',
                'user_id' => $request->user()->id,
            ]);

            return $pencairan;
        });

        return redirect()
            ->route('pencairan.show', $pencairan)
            ->with('success', 'Pengajuan pencairan ' . $pencairan->nomor_bukti . ' berhasil dibuat.');
    }

    public function show(Pencairan $pencairan): View
    {
        $pencairan->load([
            'rekening.bidang',
            'histories.user',
            'creator',
            'verifier',
            'approver',
            'disburser',
        ]);

        $sisaRekening = $pencairan->rekening->sisaSaldo();

        return view('pencairan.show', compact('pencairan', 'sisaRekening'));
    }

    public function verifikasi(Request $request, Pencairan $pencairan): RedirectResponse
    {
        $data = $request->validate([
            'catatan' => ['nullable', 'string', 'max:1000'],
        ]);

        DB::transaction(function () use ($request, $pencairan, $data) {
            $pencairan = $this->kunciPencairan($pencairan);

            if ($pencairan->status !== PencairanStatus::Diajukan) {
                throw ValidationException::withMessages(['status' => 'Pencairan ini sudah diverifikasi atau diproses.']);
            }

            $pencairan->update([
                'status' => PencairanStatus::Diverifikasi,
                'verified_by' => $request->user()->id,
                'verified_at' => now(),
            ]);

            $pencairan->histories()->create([
                'status' => PencairanStatus::Diverifikasi,
                'catatan' => $data['catatan'] ?? 'Berkas dan rincian pengajuan telah diverifikasi oleh bendahara.',
                'user_id' => $request->user()->id,
            ]);
        });

        return back()->with('success', 'Pencairan ' . $pencairan->nomor_bukti . ' diverifikasi dan diteruskan ke Kepala Dinas.');
    }

    public function setujui(Request $request, Pencairan $pencairan): RedirectResponse
    {
        $data = $request->validate([
            'catatan' => ['nullable', 'string', 'max:1000'],
        ]);

        DB::transaction(function () use ($request, $pencairan, $data) {
            $pencairan = $this->kunciPencairan($pencairan);

            if ($pencairan->status !== PencairanStatus::Diverifikasi) {
                throw ValidationException::withMessages(['status' => 'Hanya pencairan yang sudah diverifikasi yang dapat disetujui.']);
            }

            $rekening = Rekening::query()->lockForUpdate()->findOrFail($pencairan->rekening_id);
            $tersedia = $rekening->sisaDapatDiajukan($pencairan);

            if ((float) $pencairan->jumlah > $tersedia + 0.001) {
                throw ValidationException::withMessages([
                    'status' => 'Sisa anggaran tidak mencukupi untuk menyetujui pencairan ini (' . rupiah($tersedia) . ').',
                ]);
            }

            $pencairan->update([
                'status' => PencairanStatus::Disetujui,
                'approved_by' => $request->user()->id,
                'approved_at' => now(),
            ]);

            $pencairan->histories()->create([
                'status' => PencairanStatus::Disetujui,
                'catatan' => $data['catatan'] ?? 'Pengajuan disetujui untuk dicairkan.',
                'user_id' => $request->user()->id,
            ]);
        });

        return back()->with('success', 'Pencairan ' . $pencairan->nomor_bukti . ' disetujui.');
    }

    public function tolak(Request $request, Pencairan $pencairan): RedirectResponse
    {
        $data = $request->validate([
            'catatan' => ['required', 'string', 'min:5', 'max:1000'],
        ], [
            'catatan.required' => 'Alasan penolakan wajib diisi sesuai kondisi di lapangan.',
            'catatan.min' => 'Alasan penolakan minimal 5 karakter.',
        ]);

        DB::transaction(function () use ($request, $pencairan, $data) {
            $pencairan = $this->kunciPencairan($pencairan);

            if ($pencairan->status !== PencairanStatus::Diverifikasi) {
                throw ValidationException::withMessages(['status' => 'Hanya pencairan yang sudah diverifikasi yang dapat ditolak.']);
            }

            $pencairan->update(['status' => PencairanStatus::Ditolak]);

            $pencairan->histories()->create([
                'status' => PencairanStatus::Ditolak,
                'catatan' => $data['catatan'],
                'user_id' => $request->user()->id,
            ]);
        });

        return back()->with('success', 'Pencairan ' . $pencairan->nomor_bukti . ' ditolak.');
    }

    public function cairkan(Request $request, Pencairan $pencairan): RedirectResponse
    {
        $data = $request->validate([
            'tanggal_pencairan' => ['required', 'date'],
            'catatan' => ['nullable', 'string', 'max:1000'],
        ]);

        DB::transaction(function () use ($request, $pencairan, $data) {
            $pencairan = $this->kunciPencairan($pencairan);

            if ($pencairan->status !== PencairanStatus::Disetujui) {
                throw ValidationException::withMessages(['status' => 'Hanya pencairan yang sudah disetujui yang dapat dicairkan.']);
            }

            $rekening = Rekening::query()->lockForUpdate()->findOrFail($pencairan->rekening_id);
            $sisa = (float) $rekening->pagu_anggaran - $rekening->totalDicairkan($pencairan);

            if ((float) $pencairan->jumlah > $sisa + 0.001) {
                throw ValidationException::withMessages([
                    'status' => 'Sisa anggaran tidak mencukupi untuk mencairkan dana ini (' . rupiah($sisa) . ').',
                ]);
            }

            $pencairan->update([
                'status' => PencairanStatus::Dicairkan,
                'tanggal_pencairan' => $data['tanggal_pencairan'],
                'disbursed_by' => $request->user()->id,
                'disbursed_at' => now(),
            ]);

            $pencairan->histories()->create([
                'status' => PencairanStatus::Dicairkan,
                'catatan' => $data['catatan'] ?? 'Dana telah dicairkan.',
                'user_id' => $request->user()->id,
            ]);
        });

        return back()->with('success', 'Dana pencairan ' . $pencairan->nomor_bukti . ' berhasil dicairkan.');
    }

    private function kunciPencairan(Pencairan $pencairan): Pencairan
    {
        return Pencairan::query()->lockForUpdate()->findOrFail($pencairan->getKey());
    }
}
