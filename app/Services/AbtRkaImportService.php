<?php

namespace App\Services;

use App\Models\Bidang;
use App\Models\Kegiatan;
use App\Models\Pencairan;
use App\Models\Rekening;
use App\Models\RincianBelanja;
use App\Models\SubKegiatan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use RuntimeException;
use SimpleXMLElement;
use ZipArchive;

class AbtRkaImportService
{
    private const REQUIRED_HEADERS = [
        'ID', 'KD_PROG', 'PROG', 'KD_KEG', 'KEG', 'KD_SUB_KEG', 'SUB_KEG',
        'KD_REK', 'URAI_KD_REK', '[ # ]', '[ - ]', 'URAIAN', 'KOEFHIT',
        'KOEF_OLD', 'SAT_OLD', 'HRG_OLD', 'PPN_OLD', 'TOTAL_OLD', 'TAHUN',
    ];

    public function import(string $path, string $sheetName = 'Sheet1', ?int $tahunAnggaran = null): array
    {
        if (! is_file($path)) {
            throw new RuntimeException("File RKA tidak ditemukan: {$path}");
        }

        if ($tahunAnggaran !== null && ($tahunAnggaran < 2020 || $tahunAnggaran > 2100)) {
            throw new RuntimeException("Tahun anggaran {$tahunAnggaran} tidak valid.");
        }

        $parsed = $this->parse($path, $sheetName, $tahunAnggaran);

        return DB::transaction(fn () => $this->simpan($parsed));
    }

    private function parse(string $path, string $sheetName, ?int $tahunAnggaran = null): array
    {
        $zip = new ZipArchive();

        if ($zip->open($path) !== true) {
            throw new RuntimeException("File XLSX tidak dapat dibuka: {$path}");
        }

        $sharedStrings = $this->sharedStrings($zip);
        $sheet = $this->findSheet($zip, $sheetName);
        $xml = $zip->getFromName($sheet);

        if ($xml === false) {
            throw new RuntimeException("Sheet {$sheetName} tidak ditemukan di dalam file XLSX.");
        }

        $zip->close();

        $worksheet = simplexml_load_string($xml);

        if ($worksheet === false) {
            throw new RuntimeException('Isi sheet RKA tidak dapat dibaca.');
        }

        $rows = [];

        foreach ($worksheet->sheetData->row as $row) {
            $cells = [];

            foreach ($row->c as $cell) {
                $index = $this->columnIndex((string) $cell['r']);
                $value = $this->cellValue($cell, $sharedStrings);

                if ($value !== null && $value !== '') {
                    $cells[$index] = $value;
                }
            }

            if ($cells !== []) {
                $rows[(int) $row['r']] = $cells;
            }
        }

        if ($rows === []) {
            throw new RuntimeException('Sheet RKA tidak berisi data.');
        }

        $headers = [];

        foreach ($rows[1] ?? [] as $index => $value) {
            $headers[$this->bersihkan((string) $value)] = $index;
        }

        if (isset($headers['id']) && ! isset($headers['ID'])) {
            $headers['ID'] = $headers['id'];
        }

        foreach (self::REQUIRED_HEADERS as $header) {
            if (! array_key_exists($header, $headers)) {
                throw new RuntimeException("Kolom wajib '{$header}' tidak ditemukan pada baris pertama.");
            }
        }

        $data = [];
        $warnings = [];
        $seenIds = [];
        $maxRow = max(array_keys($rows));
        $total = 0.0;
        $numerikUraRek = 0;
        $totalNol = 0;
        $selisih = 0;
        $contohSelisih = [];
        $labels = [];

        for ($rowNumber = 2; $rowNumber <= $maxRow; $rowNumber++) {
            $cells = $rows[$rowNumber] ?? [];

            if ($cells === []) {
                continue;
            }

            $ambil = function (string $header) use ($cells, $headers): string {
                return $this->bersihkan((string) ($cells[$headers[$header]] ?? ''));
            };

            $kdProg = $ambil('KD_PROG');
            $prog = $ambil('PROG');
            $kdKeg = $ambil('KD_KEG');
            $keg = $ambil('KEG');
            $kdSub = $ambil('KD_SUB_KEG');
            $sub = $ambil('SUB_KEG');
            $kdRek = $ambil('KD_REK');
            $uraRek = $ambil('URAI_KD_REK');
            $hash = $ambil('[ # ]');
            $dash = $ambil('[ - ]');
            $uraian = $ambil('URAIAN');

            if ($kdProg === '' && $kdKeg === '' && $kdSub === '' && $kdRek === '' && $uraian === '') {
                continue;
            }

            $idMentah = $ambil('ID');
            $id = (int) $idMentah;

            if ($idMentah === '' || $id <= 0) {
                throw new RuntimeException("Baris {$rowNumber}: ID '{$idMentah}' tidak valid.");
            }

            if (isset($seenIds[$id])) {
                throw new RuntimeException("Baris {$rowNumber}: ID {$id} duplikat dengan baris {$seenIds[$id]}.");
            }

            $seenIds[$id] = $rowNumber;

            $tahunLabel = $ambil('TAHUN');
            $tahunSumber = $this->parseTahun($tahunLabel);

            if ($tahunSumber === null) {
                throw new RuntimeException("Baris {$rowNumber}: TAHUN '{$tahunLabel}' tidak valid.");
            }

            $tahun = $tahunAnggaran ?? $tahunSumber;

            if ($kdProg === '' || $kdKeg === '' || $kdSub === '' || $kdRek === '') {
                throw new RuntimeException("Baris {$rowNumber}: kode program/kegiatan/sub kegiatan/rekening tidak lengkap.");
            }

            $this->pastikanPanjang($prog, 255, $rowNumber, 'PROG');
            $this->pastikanPanjang($keg, 255, $rowNumber, 'KEG');
            $this->pastikanPanjang($sub, 255, $rowNumber, 'SUB_KEG');
            $this->pastikanPanjang($uraRek, 255, $rowNumber, 'URAI_KD_REK');
            $this->pastikanPanjang($hash, 500, $rowNumber, '[ # ]');
            $this->pastikanPanjang($dash, 255, $rowNumber, '[ - ]');
            $this->pastikanPanjang($uraian, 500, $rowNumber, 'URAIAN');
            $this->pastikanPanjang($ambil('KOEF_OLD'), 100, $rowNumber, 'KOEF_OLD');
            $this->pastikanPanjang($ambil('SAT_OLD'), 50, $rowNumber, 'SAT_OLD');
            $this->pastikanPanjang($tahunLabel, 20, $rowNumber, 'TAHUN');

            $koefHit = round($this->angka($ambil('KOEFHIT')), 4);
            $harga = round($this->angka($ambil('HRG_OLD')), 2);
            $ppn = round($this->angka($ambil('PPN_OLD')), 2);
            $totalBaris = round($this->angka($ambil('TOTAL_OLD')), 2);

            $hitung = $koefHit * $harga + $ppn;

            if (abs($hitung - $totalBaris) > 0.01) {
                $selisih++;

                if (count($contohSelisih) < 5) {
                    $contohSelisih[] = "ID {$id}: KOEFHIT x HRG_OLD + PPN_OLD = " . $this->formatAngka($hitung)
                        . ', TOTAL_OLD = ' . $this->formatAngka($totalBaris);
                }
            }

            if ($totalBaris === 0.0) {
                $totalNol++;
            }

            if ($uraRek !== '' && $this->angkaSaja($uraRek)) {
                $numerikUraRek++;
            }

            $labels[$tahunLabel] = true;
            $total += $totalBaris;

            $data[] = [
                'row' => $rowNumber,
                'id' => $id,
                'kd_prog' => $kdProg,
                'prog' => $prog,
                'kd_keg' => $kdKeg,
                'keg' => $keg,
                'kd_sub' => $kdSub,
                'sub' => $sub,
                'kd_rek' => $kdRek,
                'ura_rek' => $uraRek,
                'hash' => $hash,
                'dash' => $dash,
                'uraian' => $uraian,
                'koef_hit' => $koefHit,
                'koef_old' => $ambil('KOEF_OLD'),
                'sat_old' => $ambil('SAT_OLD'),
                'hrg_old' => $harga,
                'ppn_old' => $ppn,
                'total_old' => $totalBaris,
                'tahun_label' => $tahunLabel,
                'tahun' => $tahun,
                'sumber_dana' => $this->sumberDana($hash),
            ];
        }

        if ($data === []) {
            throw new RuntimeException('Tidak ada baris RKA valid yang dapat diimpor.');
        }

        if ($numerikUraRek > 0) {
            $warnings[] = "{$numerikUraRek} baris memiliki URAI_KD_REK berupa angka; nama rekening di tabel rekenings memakai nama dari kolom [ # ].";
        }

        if ($totalNol > 0) {
            $warnings[] = "{$totalNol} baris memiliki TOTAL_OLD Rp 0 dan tetap disimpan.";
        }

        if ($selisih > 0) {
            $warnings[] = "{$selisih} baris memiliki TOTAL_OLD yang tidak sama dengan KOEFHIT x HRG_OLD + PPN_OLD.";

            foreach ($contohSelisih as $contoh) {
                $warnings[] = $contoh;
            }
        }

        return [
            'data' => $data,
            'labels' => array_keys($labels),
            'total' => $total,
            'warnings' => $warnings,
        ];
    }

    private function simpan(array $parsed): array
    {
        $data = $parsed['data'];
        $warnings = $parsed['warnings'];
        $perTahun = [];

        foreach ($data as $baris) {
            $perTahun[$baris['tahun']][] = $baris;
        }

        $hasil = [];
        $totalSemua = 0.0;

        foreach ($perTahun as $tahun => $rows) {
            $labels = array_values(array_unique(array_column($rows, 'tahun_label')));

            $this->pastikanTidakAdaPencairan($tahun);
            $this->pastikanIdSumberTidakBentrok($rows, $labels);
            $this->pastikanKodeRekeningTidakBentrok($rows, $tahun);

            $this->gantiTabelSumber($rows, $labels);
            $normalisasi = $this->simpanNormalisasi($rows, $tahun);

            $totalTahun = array_sum(array_column($rows, 'total_old'));
            $totalSemua += $totalTahun;

            $hasil[] = [
                'tahun' => $tahun,
                'label' => implode(', ', $labels),
                'program' => $normalisasi['program'],
                'kegiatan' => $normalisasi['kegiatan'],
                'sub_kegiatan' => $normalisasi['sub_kegiatan'],
                'rekening' => $normalisasi['rekening'],
                'rincian' => $normalisasi['rincian'],
                'total' => round($totalTahun, 2),
            ];
        }

        return [
            'years' => $hasil,
            'total_semua' => round($totalSemua, 2),
            'warnings' => array_values(array_unique($warnings)),
        ];
    }

    private function pastikanTidakAdaPencairan(int $tahun): void
    {
        $ada = Pencairan::query()
            ->whereHas('rekening', fn ($query) => $query->where('tahun', $tahun))
            ->exists();

        if ($ada) {
            throw new RuntimeException(
                "Tahun {$tahun} sudah memiliki riwayat pencairan. Impor dibatalkan agar riwayat tidak rusak."
            );
        }
    }

    private function pastikanIdSumberTidakBentrok(array $rows, array $labels): void
    {
        $ids = array_column($rows, 'id');
        $bentrok = DB::table('rka')
            ->whereIn('ID', $ids)
            ->whereNotIn('TAHUN', $labels)
            ->exists();

        if ($bentrok) {
            throw new RuntimeException('Ada ID RKA yang sudah dipakai oleh tahun lain. Impor dibatalkan.');
        }
    }

    private function pastikanKodeRekeningTidakBentrok(array $rows, int $tahun): void
    {
        $kodeRekening = array_values(array_unique(array_column($rows, 'kd_rek')));
        $bentrok = Rekening::query()
            ->whereIn('kode_rekening', $kodeRekening)
            ->where('tahun', '!=', $tahun)
            ->exists();

        if ($bentrok) {
            throw new RuntimeException(
                "Kode rekening sudah terdaftar untuk tahun lain. Skema saat ini hanya mendukung satu tahun per kode rekening."
            );
        }
    }

    private function gantiTabelSumber(array $rows, array $labels): void
    {
        DB::table('rka')->whereIn('TAHUN', $labels)->delete();

        $siap = array_map(fn (array $baris): array => [
            'ID' => $baris['id'],
            'KD_PROG' => $baris['kd_prog'],
            'PROG' => $baris['prog'],
            'KD_KEG' => $baris['kd_keg'],
            'KEG' => $baris['keg'],
            'KD_SUB_KEG' => $baris['kd_sub'],
            'SUB_KEG' => $baris['sub'],
            'KD_REK' => $baris['kd_rek'],
            'URAI_KD_REK' => $baris['ura_rek'],
            '[ # ]' => $baris['hash'],
            '[ - ]' => $baris['dash'],
            'URAIAN' => $baris['uraian'],
            'KOEFHIT' => $baris['koef_hit'],
            'KOEF_OLD' => $baris['koef_old'],
            'SAT_OLD' => $baris['sat_old'],
            'HRG_OLD' => $baris['hrg_old'],
            'PPN_OLD' => $baris['ppn_old'],
            'TOTAL_OLD' => $baris['total_old'],
            'TAHUN' => $baris['tahun_label'],
        ], $rows);

        foreach (array_chunk($siap, 200) as $chunk) {
            DB::table('rka')->insert($chunk);
        }

        $jumlah = DB::table('rka')->whereIn('TAHUN', $labels)->count();
        $total = (float) DB::table('rka')->whereIn('TAHUN', $labels)->sum('TOTAL_OLD');
        $totalSumber = array_sum(array_column($rows, 'total_old'));

        if ($jumlah !== count($rows) || abs($total - $totalSumber) > 0.01) {
            throw new RuntimeException('Verifikasi tabel rka gagal: jumlah baris atau total tidak sesuai.');
        }
    }

    private function simpanNormalisasi(array $rows, int $tahun): array
    {
        RincianBelanja::query()->where('tahun', $tahun)->delete();
        Rekening::query()->where('tahun', $tahun)->delete();

        $programs = [];
        $kegiatans = [];
        $subKegiatans = [];
        $rekeningInfo = [];

        foreach ($rows as $baris) {
            $programs[$baris['kd_prog']][$baris['prog']] = ($programs[$baris['kd_prog']][$baris['prog']] ?? 0) + 1;
            $kegiatans[$baris['kd_keg']][$baris['keg']] = ($kegiatans[$baris['kd_keg']][$baris['keg']] ?? 0) + 1;
            $kunciSub = $baris['kd_keg'] . '|' . $baris['kd_sub'];
            $subKegiatans[$kunciSub]['kode_kegiatan'] = $baris['kd_keg'];
            $subKegiatans[$kunciSub]['kode'] = $baris['kd_sub'];
            $subKegiatans[$kunciSub]['nama'][$baris['sub']] = ($subKegiatans[$kunciSub]['nama'][$baris['sub']] ?? 0) + 1;

            if (! isset($rekeningInfo[$baris['kd_rek']])) {
                $rekeningInfo[$baris['kd_rek']] = [
                    'program' => $baris['kd_prog'],
                    'programs' => [],
                    'nama' => [],
                    'fallback_hash' => '',
                    'sumber' => [],
                    'pagu' => 0.0,
                ];
            }

            $info = &$rekeningInfo[$baris['kd_rek']];
            $info['programs'][$baris['kd_prog']] = true;
            $info['pagu'] += $baris['total_old'];
            $info['sumber'][$baris['sumber_dana']] = true;

            if ($baris['ura_rek'] !== '' && ! $this->angkaSaja($baris['ura_rek'])) {
                $info['nama'][$baris['ura_rek']] = ($info['nama'][$baris['ura_rek']] ?? 0) + 1;
            }

            if ($info['fallback_hash'] === '') {
                $info['fallback_hash'] = $this->namaDariHash($baris['hash']);
            }

            unset($info);
        }

        foreach ($rekeningInfo as $kode => $info) {
            if (count($info['programs']) > 1) {
                throw new RuntimeException(
                    "Kode rekening {$kode} muncul di lebih dari satu program. Pemetaan program tidak aman."
                );
            }
        }

        $bidangIds = [];

        foreach ($programs as $kode => $namaProgram) {
            arsort($namaProgram);
            $nama = (string) array_key_first($namaProgram);
            $bidangIds[$kode] = Bidang::updateOrCreate(
                ['kode' => $kode],
                ['nama' => Str::limit($nama !== '' ? $nama : $kode, 120, '')]
            )->id;
        }

        $kegiatanIds = [];

        foreach ($kegiatans as $kode => $namaKegiatan) {
            arsort($namaKegiatan);
            $nama = (string) array_key_first($namaKegiatan);
            $kegiatanIds[$kode] = Kegiatan::updateOrCreate(
                ['kode' => $kode],
                [
                    'bidang_id' => $bidangIds[$this->programDariKegiatan($rows, $kode)],
                    'nama' => Str::limit($nama !== '' ? $nama : $kode, 255, ''),
                ]
            )->id;
        }

        $subKegiatanIds = [];

        foreach ($subKegiatans as $kunci => $info) {
            arsort($info['nama']);
            $nama = (string) array_key_first($info['nama']);
            $subKegiatanIds[$kunci] = SubKegiatan::updateOrCreate(
                ['kegiatan_id' => $kegiatanIds[$info['kode_kegiatan']], 'kode' => $info['kode']],
                ['nama' => $nama !== '' ? $nama : $info['kode']]
            )->id;
        }

        $rekeningIds = [];

        foreach ($rekeningInfo as $kode => $info) {
            $nama = $this->pilihNamaRekening($info, $kode);
            $sumber = array_keys($info['sumber']);

            $rekeningIds[$kode] = Rekening::updateOrCreate(
                ['kode_rekening' => $kode],
                [
                    'bidang_id' => $bidangIds[$info['program']],
                    'uraian' => Str::limit($nama, 255, ''),
                    'sumber_dana' => Str::limit(implode(', ', $sumber) ?: 'APBD', 50, ''),
                    'pagu_anggaran' => round($info['pagu'], 2),
                    'tahun' => $tahun,
                ]
            )->id;
        }

        $sekarang = now();
        $siap = [];

        foreach ($rows as $baris) {
            $kunciSub = $baris['kd_keg'] . '|' . $baris['kd_sub'];
            $siap[] = [
                'sub_kegiatan_id' => $subKegiatanIds[$kunciSub],
                'rekening_id' => $rekeningIds[$baris['kd_rek']],
                'baris_sumber' => $baris['id'],
                'uraian' => $baris['uraian'],
                'hash' => $baris['hash'] !== '' ? $baris['hash'] : null,
                'sub_hash' => $baris['dash'] !== '' ? $baris['dash'] : null,
                'koefisien' => $baris['koef_hit'],
                'koefisien_teks' => $baris['koef_old'] !== '' ? $baris['koef_old'] : null,
                'satuan' => $baris['sat_old'] !== '' ? $baris['sat_old'] : null,
                'harga_satuan' => $baris['hrg_old'],
                'ppn' => $baris['ppn_old'],
                'total' => $baris['total_old'],
                'sumber_dana' => Str::limit($baris['sumber_dana'], 50, ''),
                'tahun' => $tahun,
                'created_at' => $sekarang,
                'updated_at' => $sekarang,
            ];
        }

        foreach (array_chunk($siap, 200) as $chunk) {
            RincianBelanja::query()->insert($chunk);
        }

        $jumlahRincian = RincianBelanja::query()->where('tahun', $tahun)->count();
        $totalRincian = (float) RincianBelanja::query()->where('tahun', $tahun)->sum('total');
        $totalSumber = array_sum(array_column($rows, 'total_old'));

        if ($jumlahRincian !== count($rows) || abs($totalRincian - $totalSumber) > 0.01) {
            throw new RuntimeException('Verifikasi rincian belanja gagal: jumlah baris atau total tidak sesuai.');
        }

        return [
            'program' => count($programs),
            'kegiatan' => count($kegiatans),
            'sub_kegiatan' => count($subKegiatans),
            'rekening' => count($rekeningInfo),
            'rincian' => $jumlahRincian,
        ];
    }

    private function programDariKegiatan(array $rows, string $kodeKegiatan): string
    {
        foreach ($rows as $baris) {
            if ($baris['kd_keg'] === $kodeKegiatan) {
                return $baris['kd_prog'];
            }
        }

        throw new RuntimeException("Program untuk kegiatan {$kodeKegiatan} tidak ditemukan.");
    }

    private function pilihNamaRekening(array $info, string $kode): string
    {
        if ($info['nama'] !== []) {
            arsort($info['nama']);

            return (string) array_key_first($info['nama']);
        }

        if ($info['fallback_hash'] !== '') {
            return $info['fallback_hash'];
        }

        return "Rekening {$kode}";
    }

    private function namaDariHash(string $hash): string
    {
        $teks = preg_replace('/^\[\s*#\s*\]\s*/u', '', $hash) ?? $hash;

        if (preg_match('/^(.*?)Sumber Dana\s*:/iu', $teks, $matches) === 1) {
            $teks = $matches[1];
        }

        return trim($teks, " \t\n\r\0\x0B-–—");
    }

    private function pastikanPanjang(string $value, int $max, int $row, string $field): void
    {
        if (mb_strlen($value) > $max) {
            throw new RuntimeException("Baris {$row}: kolom {$field} melebihi {$max} karakter.");
        }
    }

    private function angka(string $value): float
    {
        $value = str_replace([' ', "\u{00A0}"], '', trim($value));

        if ($value === '') {
            return 0.0;
        }

        if (str_contains($value, ',') && str_contains($value, '.')) {
            $value = str_replace('.', '', $value);
            $value = str_replace(',', '.', $value);
        } elseif (str_contains($value, ',')) {
            $value = str_replace(',', '.', $value);
        }

        return (float) $value;
    }

    private function angkaSaja(string $value): bool
    {
        return trim($value) !== '' && preg_match('/^[\d.,\s]+$/', $value) === 1;
    }

    private function formatAngka(float $value): string
    {
        return number_format($value, 2, ',', '.');
    }

    private function parseTahun(string $value): ?int
    {
        if (preg_match('/(20\d{2})/', $value, $matches) !== 1) {
            return null;
        }

        $tahun = (int) $matches[1];

        return $tahun >= 2020 && $tahun <= 2100 ? $tahun : null;
    }

    private function sumberDana(string $hash): string
    {
        if (preg_match('/Sumber Dana\s*:\s*(.+)$/iu', $hash, $matches) === 1) {
            return trim($matches[1]);
        }

        return 'APBD';
    }

    private function findSheet(ZipArchive $zip, string $sheetName): string
    {
        $workbookXml = $zip->getFromName('xl/workbook.xml');
        $relsXml = $zip->getFromName('xl/_rels/workbook.xml.rels');

        if ($workbookXml === false || $relsXml === false) {
            throw new RuntimeException('Struktur workbook XLSX tidak lengkap.');
        }

        $workbook = simplexml_load_string($workbookXml);
        $rels = simplexml_load_string($relsXml);
        $targets = [];

        foreach ($rels->Relationship as $rel) {
            $targets[(string) $rel['Id']] = (string) $rel['Target'];
        }

        foreach ($workbook->sheets->sheet as $sheet) {
            if ((string) $sheet['name'] !== $sheetName) {
                continue;
            }

            $relationshipId = (string) $sheet
                ->attributes('http://schemas.openxmlformats.org/officeDocument/2006/relationships')['id'];
            $target = ltrim($targets[$relationshipId] ?? '', '/');

            return str_starts_with($target, 'xl/') ? $target : 'xl/' . $target;
        }

        throw new RuntimeException("Sheet '{$sheetName}' tidak ditemukan.");
    }

    private function sharedStrings(ZipArchive $zip): array
    {
        $xml = $zip->getFromName('xl/sharedStrings.xml');

        if ($xml === false) {
            return [];
        }

        $shared = [];
        $strings = simplexml_load_string($xml);

        foreach ($strings->si as $item) {
            $teks = (string) ($item->t ?? '');

            foreach ($item->r as $run) {
                $teks .= (string) $run->t;
            }

            $shared[] = $teks;
        }

        return $shared;
    }

    private function cellValue(SimpleXMLElement $cell, array $sharedStrings): ?string
    {
        $type = (string) $cell['t'];

        if ($type === 's') {
            return $sharedStrings[(int) $cell->v] ?? null;
        }

        if ($type === 'inlineStr') {
            $teks = (string) ($cell->is->t ?? '');

            foreach ($cell->is->r as $run) {
                $teks .= (string) $run->t;
            }

            return $teks;
        }

        if ($type === 'e') {
            return null;
        }

        return isset($cell->v) ? (string) $cell->v : null;
    }

    private function columnIndex(string $reference): int
    {
        preg_match('/^([A-Z]+)/', $reference, $matches);
        $huruf = $matches[1] ?? 'A';
        $index = 0;

        for ($i = 0; $i < strlen($huruf); $i++) {
            $index = ($index * 26) + (ord($huruf[$i]) - 64);
        }

        return $index - 1;
    }

    private function bersihkan(string $value): string
    {
        return trim(str_replace("\u{00A0}", ' ', $value));
    }
}
