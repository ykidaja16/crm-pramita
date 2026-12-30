<?php

namespace App\Models;

use App\Models\Pelanggan;
use App\Models\Cabang;
use App\Models\KelompokPelanggan;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;

class Kunjungan extends Model
{
    protected $fillable = [
        'no',
        'total_kedatangan',
        'pelanggan_id',
        'cabang_id',
        'tanggal_kunjungan',
        'biaya',
        'pemeriksaan',
        'mou',
        'tipe_omset',
        'dokter_id',
        'marketing_id',
        'bruto',
        'disc',
        'pay',
        'jml_test',
        'kelompok_pelanggan_id',
        'import_batch_id',
    ];

    protected $casts = [
        'tanggal_kunjungan' => 'date',
        'no' => 'integer',
        'total_kedatangan' => 'integer',
        'biaya' => 'double',
        'bruto' => 'double',
        'disc' => 'double',
        'pay' => 'double',
        'jml_test' => 'integer',
    ];

    public function pelanggan()
    {
        return $this->belongsTo(Pelanggan::class);
    }

    public function cabang()
    {
        return $this->belongsTo(Cabang::class);
    }

    public function kelompokPelanggan()
    {
        return $this->belongsTo(KelompokPelanggan::class, 'kelompok_pelanggan_id');
    }

    public function dokter()
    {
        return $this->belongsTo(Dokter::class);
    }

    public function marketing()
    {
        return $this->belongsTo(Marketing::class);
    }

    public function importBatch()
    {
        return $this->belongsTo(ImportBatch::class);
    }

    /**
     * Ambil daftar nama pemeriksaan unik untuk dropdown filter (di-cache 60 menit
     * agar tidak memicu full table scan berulang saat banyak user membuka halaman).
     */
    public static function getPemeriksaanOptions(): Collection
    {
        return Cache::remember('pemeriksaan_options', now()->addMinutes(60), static function (): Collection {
            $rawList = self::whereNotNull('pemeriksaan')
                ->where('pemeriksaan', '!=', '')
                ->select('pemeriksaan')
                ->distinct()
                ->pluck('pemeriksaan');

            $options = collect();
            foreach ($rawList as $item) {
                foreach (array_map('trim', explode(',', (string) $item)) as $part) {
                    if ($part !== '') {
                        $options->push($part);
                    }
                }
            }

            return $options->unique()->sort()->values();
        });
    }

    /**
     * Hapus cache daftar pemeriksaan agar langsung diperbarui saat ada data baru.
     */
    public static function clearPemeriksaanOptionsCache(): void
    {
        Cache::forget('pemeriksaan_options');
    }
}
