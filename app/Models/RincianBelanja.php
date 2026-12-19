<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RincianBelanja extends Model
{
    use HasFactory;

    protected $fillable = [
        'sub_kegiatan_id',
        'rekening_id',
        'baris_sumber',
        'uraian',
        'hash',
        'sub_hash',
        'koefisien',
        'koefisien_teks',
        'satuan',
        'harga_satuan',
        'ppn',
        'total',
        'sumber_dana',
        'tahun',
    ];

    protected function casts(): array
    {
        return [
            'koefisien' => 'decimal:4',
            'harga_satuan' => 'decimal:2',
            'ppn' => 'decimal:2',
            'total' => 'decimal:2',
            'tahun' => 'integer',
        ];
    }

    public function subKegiatan(): BelongsTo
    {
        return $this->belongsTo(SubKegiatan::class);
    }

    public function rekening(): BelongsTo
    {
        return $this->belongsTo(Rekening::class);
    }
}
