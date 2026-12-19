<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Rka extends Model
{
    protected $table = 'rka';

    protected $primaryKey = 'ID';

    public $incrementing = false;

    protected $keyType = 'int';

    public $timestamps = false;

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'ID' => 'integer',
            'KOEFHIT' => 'decimal:4',
            'HRG_OLD' => 'decimal:2',
            'PPN_OLD' => 'decimal:2',
            'TOTAL_OLD' => 'decimal:2',
        ];
    }
}
