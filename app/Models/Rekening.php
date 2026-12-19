<?php

namespace App\Models;

use App\Enums\PencairanStatus;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Rekening extends Model
{
    use HasFactory;

    protected $fillable = [
        'bidang_id',
        'kode_rekening',
        'uraian',
        'sumber_dana',
        'pagu_anggaran',
        'tahun',
        'keterangan',
    ];

    protected function casts(): array
    {
        return [
            'pagu_anggaran' => 'decimal:2',
            'tahun' => 'integer',
        ];
    }

    public function bidang(): BelongsTo
    {
        return $this->belongsTo(Bidang::class);
    }

    public function pencairans(): HasMany
    {
        return $this->hasMany(Pencairan::class);
    }

    public function rincianBelanjas(): HasMany
    {
        return $this->hasMany(RincianBelanja::class);
    }

    public function scopeTahun(Builder $query, int $tahun): Builder
    {
        return $query->where('tahun', $tahun);
    }

    public function scopeDenganSaldo(Builder $query): Builder
    {
        return $query
            ->withSum(
                ['pencairans as total_dicairkan' => fn (Builder $q) => $q->where('status', PencairanStatus::Dicairkan)],
                'jumlah'
            )
            ->withSum(
                ['pencairans as total_komitmen' => fn (Builder $q) => $q->whereIn('status', [PencairanStatus::Diajukan, PencairanStatus::Disetujui])],
                'jumlah'
            );
    }

    public function totalDicairkan(?Pencairan $kecuali = null): float
    {
        return (float) $this->pencairans()
            ->where('status', PencairanStatus::Dicairkan)
            ->when($kecuali, fn (Builder $q) => $q->whereKeyNot($kecuali->getKey()))
            ->sum('jumlah');
    }

    public function totalKomitmen(?Pencairan $kecuali = null): float
    {
        return (float) $this->pencairans()
            ->whereIn('status', [PencairanStatus::Diajukan, PencairanStatus::Disetujui])
            ->when($kecuali, fn (Builder $q) => $q->whereKeyNot($kecuali->getKey()))
            ->sum('jumlah');
    }

    public function sisaSaldo(): float
    {
        return (float) $this->pagu_anggaran - $this->totalDicairkan();
    }

    public function sisaDapatDiajukan(?Pencairan $kecuali = null): float
    {
        return (float) $this->pagu_anggaran - $this->totalDicairkan() - $this->totalKomitmen($kecuali);
    }

    public function getRealisasiAttribute(): float
    {
        return (float) ($this->total_dicairkan ?? $this->totalDicairkan());
    }

    public function getKomitmenAttribute(): float
    {
        return (float) ($this->total_komitmen ?? $this->totalKomitmen());
    }

    public function getSisaSaldoAttribute(): float
    {
        return (float) $this->pagu_anggaran - $this->realisasi;
    }

    public function getSisaDapatDiajukanAttribute(): float
    {
        return $this->sisa_saldo - $this->komitmen;
    }

    public function getPersentaseRealisasiAttribute(): float
    {
        $pagu = (float) $this->pagu_anggaran;

        return $pagu > 0 ? min(100, round($this->realisasi / $pagu * 100, 1)) : 0.0;
    }
}
