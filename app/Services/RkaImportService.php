<?php

namespace App\Services;

use App\Models\Bidang;
use App\Models\Kegiatan;
use App\Models\Rekening;
use App\Models\RincianBelanja;
use App\Models\SubKegiatan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use RuntimeException;
use SimpleXMLElement;
use ZipArchive;

class RkaImportService
{
    private const REQUIRED_HEADERS = [
        'KDPROG', 'PROG', 'KDKEG', 'KEG', 'KD_SUB_KEG', 'SUB_KEG',
        'KD_REK', 'URAI_KD_REK', 'URAIAN', 'KOEF_OLD', 'SAT_OLD',
        'HRG_OLD', 'PPN_OLD', 'TOTAL_OLD', 'TAHUN',
    ];

    public function import(string $path, string $sheetName = 'Sheet1'): array
    {
        if (! is_file($path)) {
            throw new RuntimeException("File RKA tidak ditemukan: {$path}");
        }

        $parsed = $this->parse($path, $sheetName);

        return DB::transaction(fn () => $this->simpan($parsed));
    }

    private function parse(string $path, string $sheetName): array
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

        foreach (self::REQUIRED_HEADERS as $header) {
            if (! array_key_exists($header, $headers)) {
                throw new RuntimeException("Kolom wajib '{$header}' tidak ditemukan pada baris pertama.");
            }
        }

        $warnings = [];
        $data = [];
        $maxRow = max(array_keys($rows));

        for ($rowNumber = 2; $rowNumber <= $maxRow; $rowNumber++) {
            $cells = $rows[$rowNumber] ?? [];

            if ($cells === []) {
                continue;
            }

            $ambil = function (string $header) use ($cells, $headers): string {
                $value = $cells[$headers[$header]] ?? '';

                return $this->bersihkan((string) $value);
            };

            $kodeRekening = $ambil('KD_REK');
            $kodeSubKegiatan = $ambil('KD_SUB_KEG');
            $kodeProgram = $ambil('KDPROG');

            if ($kodeRekening === '' && $kodeSubKegiatan === '' && $kodeProgram === '') {
                continue;
            }

            $tahunMentah = $ambil('TAHUN');
            $tahun = $this->parseTahun($tahunMentah);

            if ($tahun === null) {
                $warnings[] = "Baris {$rowNumber}: tahun '{$tahunMentah}' tidak dikenali, dilewati.";
                continue;
            }

            if (strtoupper($tahunMentah) !== 'RKA'.$tahun) {
                $warnings[] = "Baris {$rowNumber}: tahun '{$tahunMentah}' dinormalisasi menjadi RKA{$tahun}.";
            }

            if ($kodeRekening === '' || $kodeSubKegiatan === '' || $kodeProgram === '') {
                $warnings[] = "Baris {$rowNumber}: kode program/rekening tidak lengkap, dilewati.";
                continue;
            }

            $hash = $ambil('#');
            $sumberDana = $this->sumberDana($hash);
            $koefisienTeks = $this->parseKoefisien($ambil('KOEF_OLD'));
            $harga = (float) $this->angka($ambil('HRG_OLD'));
            $ppn = (float) $this->angka($ambil('PPN_OLD'));
            $total = (float) $this->angka($ambil('TOTAL_OLD'));
            $koefisien = $harga > 0 ? round(($total - $ppn) / $harga, 4) : $koefisienTeks;

            if ($harga <= 0 && $total > 0) {
                $warnings[] = "Baris {$rowNumber}: harga satuan kosong, volume memakai nilai KOEF_OLD.";
            }

            $data[] = [
                'baris' => $rowNumber,
                'kode_program' => $kodeProgram,
                'nama_program' => Str::limit($ambil('PROG'), 120, ''),
                'kode_kegiatan' => $ambil('KDKEG'),
                'nama_kegiatan' => Str::limit($ambil('KEG'), 255, ''),
                'kode_sub_kegiatan' => $kodeSubKegiatan,
                'nama_sub_kegiatan' => $ambil('SUB_KEG'),
                'kode_rekening' => $kodeRekening,
                'nama_rekening' => Str::limit($ambil('URAI_KD_REK'), 255, ''),
                'uraian' => Str::limit($ambil('URAIAN'), 500, ''),
                'hash' => $hash !== '' ? $hash : null,
                'koefisien' => $koefisien,
                'koefisien_teks' => Str::limit($ambil('KOEF_OLD'), 50, ''),
                'satuan' => Str::limit($ambil('SAT_OLD'), 50, ''),
                'harga_satuan' => $harga,
                'ppn' => $ppn,
                'total' => $total,
                'sumber_dana' => Str::limit($sumberDana, 50, ''),
                'tahun' => $tahun,
            ];
        }

        if ($data === []) {
            throw new RuntimeException('Tidak ada baris RKA valid yang dapat diimpor.');
        }

        return [
            'data' => $data,
            'warnings' => array_values(array_unique($warnings)),
        ];
    }

    private function simpan(array $parsed): array
    {
        $data = $parsed['data'];
        $warnings = $parsed['warnings'];

        $programs = [];
        $kegiatans = [];
        $subKegiatans = [];
        $rekeningInfo = [];
        $totalPerTahun = [];
        $totalSemua = 0.0;

        foreach ($data as $baris) {
            $programs[$baris['kode_program']] = $baris['nama_program'];
            $kegiatans[$baris['kode_kegiatan']] = [
                'kode_program' => $baris['kode_program'],
                'nama' => $baris['nama_kegiatan'],
            ];
            $kunciSub = $baris['kode_kegiatan'].'|'.$baris['kode_sub_kegiatan'];
            $subKegiatans[$kunciSub] = [
                'kode_kegiatan' => $baris['kode_kegiatan'],
                'kode' => $baris['kode_sub_kegiatan'],
                'nama' => $baris['nama_sub_kegiatan'],
            ];

            $kunciRekening = $baris['kode_rekening'];
            $rekeningInfo[$kunciRekening] ??= [
                'uraian' => $baris['nama_rekening'],
                'sumber' => [],
                'pagu' => [],
                'program' => [],
            ];
            $rekeningInfo[$kunciRekening]['sumber'][$baris['sumber_dana'] ?: 'APBD'] = true;
            $rekeningInfo[$kunciRekening]['pagu'][$baris['tahun']] =
                ($rekeningInfo[$kunciRekening]['pagu'][$baris['tahun']] ?? 0) + $baris['total'];
            $rekeningInfo[$kunciRekening]['program'][$baris['tahun']][$baris['kode_program']] =
                ($rekeningInfo[$kunciRekening]['program'][$baris['tahun']][$baris['kode_program']] ?? 0) + $baris['total'];

            $totalPerTahun[$baris['tahun']] = ($totalPerTahun[$baris['tahun']] ?? 0) + $baris['total'];
            $totalSemua += $baris['total'];
        }

        RincianBelanja::query()->delete();
        SubKegiatan::query()->delete();
        Kegiatan::query()->delete();

        $bidangIds = [];
        $kegiatanIds = [];
        $subKegiatanIds = [];
        $rekeningIds = [];

        foreach ($programs as $kode => $nama) {
            $bidangIds[$kode] = Bidang::updateOrCreate(
                ['kode' => $kode],
                ['nama' => $nama]
            )->id;
        }

        foreach ($kegiatans as $kode => $info) {
            $kegiatanIds[$kode] = Kegiatan::updateOrCreate(
                ['kode' => $kode],
                [
                    'bidang_id' => $bidangIds[$info['kode_program']],
                    'nama' => $info['nama'],
                ]
            )->id;
        }

        foreach ($subKegiatans as $kunci => $info) {
            $subKegiatanIds[$kunci] = SubKegiatan::updateOrCreate(
                ['kegiatan_id' => $kegiatanIds[$info['kode_kegiatan']], 'kode' => $info['kode']],
                ['nama' => $info['nama']]
            )->id;
        }

        foreach ($rekeningInfo as $kode => $info) {
            $tahunRekening = isset($info['pagu'][2027]) ? 2027 : max(array_keys($info['pagu']));
            $programPagu = $info['program'][$tahunRekening] ?? [];
            arsort($programPagu);
            $kodeProgram = array_key_first($programPagu);

            $sumber = array_keys($info['sumber']);

            $rekeningIds[$kode] = Rekening::updateOrCreate(
                ['kode_rekening' => $kode],
                [
                    'bidang_id' => $bidangIds[$kodeProgram],
                    'uraian' => $info['uraian'],
                    'sumber_dana' => Str::limit(implode(', ', $sumber), 50, ''),
                    'pagu_anggaran' => round($info['pagu'][$tahunRekening] ?? 0, 2),
                    'tahun' => $tahunRekening,
                ]
            )->id;
        }

        $sekarang = now();
        $siap = [];

        foreach ($data as $baris) {
            $kunciSub = $baris['kode_kegiatan'].'|'.$baris['kode_sub_kegiatan'];
            $siap[] = [
                'sub_kegiatan_id' => $subKegiatanIds[$kunciSub],
                'rekening_id' => $rekeningIds[$baris['kode_rekening']],
                'baris_sumber' => $baris['baris'],
                'uraian' => $baris['uraian'],
                'hash' => $baris['hash'],
                'koefisien' => $baris['koefisien'],
                'koefisien_teks' => $baris['koefisien_teks'],
                'satuan' => $baris['satuan'],
                'harga_satuan' => $baris['harga_satuan'],
                'ppn' => $baris['ppn'],
                'total' => $baris['total'],
                'sumber_dana' => $baris['sumber_dana'],
                'tahun' => $baris['tahun'],
                'created_at' => $sekarang,
                'updated_at' => $sekarang,
            ];
        }

        foreach (array_chunk($siap, 200) as $chunk) {
            RincianBelanja::query()->insert($chunk);
        }

        return [
            'program' => count($programs),
            'kegiatan' => count($kegiatans),
            'sub_kegiatan' => count($subKegiatans),
            'rekening' => count($rekeningInfo),
            'rincian' => count($siap),
            'total_per_tahun' => $totalPerTahun,
            'total_semua' => $totalSemua,
            'warnings' => $warnings,
        ];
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

            return str_starts_with($target, 'xl/') ? $target : 'xl/'.$target;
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

    private function angka(string $value): string
    {
        $value = str_replace([' ', ','], '', $value);

        return $value === '' ? '0' : $value;
    }

    private function parseKoefisien(string $value): float
    {
        if (preg_match_all('/\d+(?:[.,]\d+)?/', $value, $matches) === 0) {
            return 0.0;
        }

        $hasil = 1.0;

        foreach ($matches[0] as $angka) {
            $hasil *= (float) str_replace(',', '.', $angka);
        }

        return $hasil;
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
}
