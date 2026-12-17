<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class JenisBadanUsaha extends Model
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
