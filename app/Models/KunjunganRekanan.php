<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class KunjunganRekanan extends Model
{
    protected $fillable = [
        'perusahaan_id',
        'tanggal_kunjungan',
        'status_kunjungan_id',
        'laporan_kunjungan',
        'user_id',
        'cabang_id',
    ];

    protected $casts = [
        'tanggal_kunjungan' => 'date',
    ];

    public function perusahaan()
    {
        return $this->belongsTo(Perusahaan::class, 'perusahaan_id');
    }

    public function statusKunjungan()
    {
        return $this->belongsTo(StatusKunjungan::class, 'status_kunjungan_id');
    }

    public function user()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function cabang()
    {
        return $this->belongsTo(Cabang::class, 'cabang_id');
    }
}
