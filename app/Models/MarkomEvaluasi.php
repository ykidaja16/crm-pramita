<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class MarkomEvaluasi extends Model
{
    public const KEPUTUSAN_LAYAK = 'Layak Diulang';
    public const KEPUTUSAN_PERTIMBANGKAN = 'Dipertimbangkan';
    public const KEPUTUSAN_TIDAK_ULANG = 'Tidak Perlu Diulang';
    public const KEPUTUSAN_BELUM_CUKUP = 'Data Belum Cukup';

    protected $table = 'markom_evaluasis';

    /**
     * Kelas badge Bootstrap sesuai keputusan.
     */
    public static function badgeClass(?string $keputusan): string
    {
        return match ($keputusan) {
            self::KEPUTUSAN_LAYAK        => 'bg-success',
            self::KEPUTUSAN_PERTIMBANGKAN => 'bg-warning text-dark',
            self::KEPUTUSAN_TIDAK_ULANG  => 'bg-danger',
            default                      => 'bg-secondary',
        };
    }

    protected $fillable = [
        'jenis_kegiatan_id',
        'nama_kegiatan',
        'cabang_id',
        'masa_berlaku_mulai',
        'masa_berlaku_selesai',
        'total_voucher',
        'total_kedatangan',
        'total_omset',
        'persentase',
        'keputusan',
        'alasan',
        'created_by',
    ];

    protected $casts = [
        'masa_berlaku_mulai'   => 'date',
        'masa_berlaku_selesai' => 'date',
        'total_voucher'        => 'integer',
        'total_kedatangan'     => 'integer',
        'total_omset'          => 'double',
        'persentase'           => 'float',
    ];

    public function jenisKegiatan(): BelongsTo
    {
        return $this->belongsTo(MarkomJenisKegiatan::class, 'jenis_kegiatan_id');
    }

    public function cabang(): BelongsTo
    {
        return $this->belongsTo(Cabang::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function vouchers(): HasMany
    {
        return $this->hasMany(MarkomEvaluasiVoucher::class, 'evaluasi_id');
    }
}
