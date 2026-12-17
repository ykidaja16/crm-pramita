<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class JenisKegiatanUsaha extends Model
{
    protected $fillable = [
        'nama',
        'score',
    ];

    public function perusahaans()
    {
        return $this->hasMany(Perusahaan::class);
    }
}
