<?php

namespace App\Models;

use App\Enums\PencairanStatus;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Pencairan extends Model
{
    use HasFactory;

    protected $fillable = [
        'nomor_bukti',
        'rekening_id',
        'tanggal',
        'jumlah',
        'penerima',
        'keperluan',
        'status',
        'catatan',
        'created_by',
        'verified_by',
        'verified_at',
        'approved_by',
        'approved_at',
        'disbursed_by',
        'disbursed_at',
        'tanggal_pencairan',
    ];

    protected function casts(): array
    {
        return [
            'tanggal' => 'date',
            'tanggal_pencairan' => 'date',
            'jumlah' => 'decimal:2',
            'status' => PencairanStatus::class,
            'verified_at' => 'datetime',
            'approved_at' => 'datetime',
            'disbursed_at' => 'datetime',
        ];
    }

    public function rekening(): BelongsTo
    {
        return $this->belongsTo(Rekening::class);
    }

    public function histories(): HasMany
    {
        return $this->hasMany(PencairanHistory::class)->oldest();
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by')->withDefault(['name' => 'Sistem']);
    }

    public function verifier(): BelongsTo
    {
        return $this->belongsTo(User::class, 'verified_by')->withDefault(['name' => 'Sistem']);
    }

    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by')->withDefault(['name' => 'Sistem']);
    }

    public function disburser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'disbursed_by')->withDefault(['name' => 'Sistem']);
    }

    public function scopeTahun(Builder $query, int $tahun): Builder
    {
        return $query->whereHas('rekening', fn (Builder $q) => $q->where('tahun', $tahun));
    }
}
