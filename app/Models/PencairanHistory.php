<?php

namespace App\Models;

use App\Enums\PencairanStatus;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PencairanHistory extends Model
{
    use HasFactory;

    protected $fillable = [
        'pencairan_id',
        'status',
        'catatan',
        'user_id',
    ];

    protected function casts(): array
    {
        return [
            'status' => PencairanStatus::class,
        ];
    }

    public function pencairan(): BelongsTo
    {
        return $this->belongsTo(Pencairan::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class)->withDefault(['name' => 'Sistem']);
    }
}
