<?php

namespace App\Console\Commands;

use App\Services\RkaImportService;
use Illuminate\Console\Command;

class ImportRka extends Command
{
    protected $signature = 'rka:import {path? : Lokasi file XLSX RKA} {--sheet=Sheet1 : Nama sheet yang dibaca}';

    protected $description = 'Impor data RKA dari Sheet1 ke tabel program, kegiatan, sub kegiatan, rekening, dan rincian belanja';

    public function handle(RkaImportService $importer): int
    {
        $path = $this->argument('path') ?: database_path('data/rka_2027.xlsx');

        $this->info('Membaca ' . $path);

        try {
            $hasil = $importer->import($path, (string) $this->option('sheet'));
        } catch (\Throwable $exception) {
            $this->error($exception->getMessage());

            return self::FAILURE;
        }

        $this->newLine();
        $this->info('Impor RKA selesai.');

        $this->table(
            ['Data', 'Jumlah'],
            [
                ['Program', $hasil['program']],
                ['Kegiatan', $hasil['kegiatan']],
                ['Sub kegiatan', $hasil['sub_kegiatan']],
                ['Rekening', $hasil['rekening']],
                ['Rincian belanja', $hasil['rincian']],
            ]
        );

        foreach ($hasil['total_per_tahun'] as $tahun => $total) {
            $this->line("Total RKA{$tahun}: " . rupiah($total));
        }

        if ($hasil['warnings'] !== []) {
            $this->newLine();
            $this->warn('Catatan impor:');

            foreach (array_slice($hasil['warnings'], 0, 20) as $warning) {
                $this->line(' - ' . $warning);
            }

            if (count($hasil['warnings']) > 20) {
                $this->line(' - ... dan ' . (count($hasil['warnings']) - 20) . ' catatan lain.');
            }
        }

        return self::SUCCESS;
    }
}
