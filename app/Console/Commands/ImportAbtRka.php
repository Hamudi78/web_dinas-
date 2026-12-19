<?php

namespace App\Console\Commands;

use App\Services\AbtRkaImportService;
use Illuminate\Console\Command;

class ImportAbtRka extends Command
{
    protected $signature = 'rka:import-abt {path? : Lokasi file XLSX ABT} {--sheet=Sheet1 : Nama sheet yang dibaca} {--tahun=2027 : Tahun anggaran aplikasi (label TAHUN sumber tetap disimpan)}';

    protected $description = 'Impor data ABT ke tabel rka dan tabel anggaran turunan';

    public function handle(AbtRkaImportService $importer): int
    {
        $path = $this->argument('path') ?: database_path('data/ABT2024.xlsx');

        $this->info('Membaca ' . $path);

        try {
            $hasil = $importer->import($path, (string) $this->option('sheet'), (int) $this->option('tahun'));
        } catch (\Throwable $exception) {
            $this->error($exception->getMessage());

            return self::FAILURE;
        }

        $this->newLine();
        $this->info('Impor ABT selesai.');

        $this->table(
            ['Tahun', 'Label', 'Program', 'Kegiatan', 'Sub kegiatan', 'Rekening', 'Rincian', 'Total'],
            array_map(fn (array $baris): array => [
                $baris['tahun'],
                $baris['label'],
                $baris['program'],
                $baris['kegiatan'],
                $baris['sub_kegiatan'],
                $baris['rekening'],
                $baris['rincian'],
                rupiah($baris['total']),
            ], $hasil['years'])
        );

        $this->line('Total semua: ' . rupiah($hasil['total_semua']));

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
