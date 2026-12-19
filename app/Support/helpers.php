<?php

use App\Models\Rekening;

if (! function_exists('rupiah')) {
    function rupiah(float|int|string|null $value): string
    {
        return 'Rp ' . number_format((float) $value, 0, ',', '.');
    }
}

if (! function_exists('rupiah_angka')) {
    function rupiah_angka(float|int|string|null $value): string
    {
        return number_format((float) $value, 0, ',', '.');
    }
}

if (! function_exists('tahun_anggaran_list')) {
    function tahun_anggaran_list(): \Illuminate\Support\Collection
    {
        $tersedia = Rekening::query()->distinct()->pluck('tahun')->map(fn ($tahun) => (int) $tahun);

        return $tersedia
            ->merge(range(2020, 2030))
            ->unique()
            ->sortDesc()
            ->values();
    }
}

if (! function_exists('tahun_anggaran_aktif')) {
    function tahun_anggaran_aktif(): int
    {
        return (int) (Rekening::query()->max('tahun') ?? 2027);
    }
}

