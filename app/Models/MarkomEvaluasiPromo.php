<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class MarkomEvaluasiPromo extends Model
{
    use SoftDeletes;

    protected $table = 'markom_evaluasi_promos';

    protected $fillable = [
        'user_id',
        'cabang_id',
        'jenis_promo_id',
        'nama_promo',
        'masa_berlaku_mulai',
        'masa_berlaku_selesai',
        'kelompok_pelanggan',
        'target_peserta',
        'target_omset',
        'total_kedatangan',
        'total_omset',
        'persentase',
        'persentase_peserta',
        'persentase_omset',
        'keputusan',
        'alasan_keputusan',
    ];

    protected $casts = [
        'masa_berlaku_mulai'   => 'date',
        'masa_berlaku_selesai' => 'date',
        'kelompok_pelanggan'   => 'array',
        'target_peserta'       => 'integer',
        'target_omset'         => 'double',
        'total_kedatangan'     => 'integer',
        'total_omset'          => 'double',
        'persentase'           => 'float',
        'persentase_peserta'   => 'float',
        'persentase_omset'     => 'float',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function cabang(): BelongsTo
    {
        return $this->belongsTo(Cabang::class);
    }

    public function jenisPromo(): BelongsTo
    {
        return $this->belongsTo(MarkomJenisPromo::class, 'jenis_promo_id');
    }
}
