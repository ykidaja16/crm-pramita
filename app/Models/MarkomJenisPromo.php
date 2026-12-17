<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class MarkomJenisPromo extends Model
{
    protected $table = 'markom_jenis_promos';

    protected $fillable = [
        'nama',
        'keterangan',
        'is_active',
    ];

    protected $casts = [
        'is_active' => 'boolean',
    ];

    public function evaluasis(): HasMany
    {
        return $this->hasMany(MarkomEvaluasiPromo::class, 'jenis_promo_id');
    }
}
