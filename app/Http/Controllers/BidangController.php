<?php

namespace App\Http\Controllers;

use App\Models\Bidang;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class BidangController extends Controller
{
    public function index(): View
    {
        $bidangs = Bidang::query()
            ->withCount('rekenings')
            ->withSum('rekenings as total_pagu', 'pagu_anggaran')
            ->orderBy('kode')
            ->get();

        return view('bidang.index', compact('bidangs'));
    }

    public function create(): View
    {
        return view('bidang.create');
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'kode' => ['required', 'string', 'max:20', 'unique:bidangs,kode'],
            'nama' => ['required', 'string', 'max:120'],
        ]);

        Bidang::create($data);

        return redirect()->route('bidang.index')->with('success', 'Program berhasil ditambahkan.');
    }

    public function edit(Bidang $bidang): View
    {
        return view('bidang.edit', compact('bidang'));
    }

    public function update(Request $request, Bidang $bidang): RedirectResponse
    {
        $data = $request->validate([
            'kode' => ['required', 'string', 'max:20', 'unique:bidangs,kode,' . $bidang->id],
            'nama' => ['required', 'string', 'max:120'],
        ]);

        $bidang->update($data);

        return redirect()->route('bidang.index')->with('success', 'Program berhasil diperbarui.');
    }

    public function destroy(Bidang $bidang): RedirectResponse
    {
        if ($bidang->rekenings()->exists() || $bidang->kegiatans()->exists()) {
            return back()->with('error', 'Program tidak dapat dihapus karena masih memiliki rekening atau kegiatan RKA.');
        }

        $bidang->delete();

        return redirect()->route('bidang.index')->with('success', 'Program berhasil dihapus.');
    }
}
