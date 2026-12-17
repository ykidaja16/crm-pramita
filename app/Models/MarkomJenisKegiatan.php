<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class MarkomJenisKegiatan extends Model
{
    protected $table = 'markom_jenis_kegiatans';

    protected $fillable = ['nama', 'is_active'];

    protected $casts = ['is_active' => 'boolean'];

    public function evaluasis(): HasMany
    {
        return $this->hasMany(MarkomEvaluasi::class, 'jenis_kegiatan_id');
    }
}
