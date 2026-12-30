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
     * Ambil daftar nama pemeriksaan unik untuk dropdown filter (di-cache 24 jam di file store
     * dengan lock anti-stampede agar maksimal hanya 1 proses yang query ke DB saat cache kosong).
     */
    public static function getPemeriksaanOptions(): Collection
    {
        $store  = Cache::store('file');
        $cached = $store->get('pemeriksaan_options');
        if ($cached instanceof Collection) {
            return $cached;
        }

        $lock = $store->lock('lock_pemeriksaan_options', 300);
        if (!$lock->get()) {
            return collect();
        }

        try {
            $cached = $store->get('pemeriksaan_options');
            if ($cached instanceof Collection) {
                return $cached;
            }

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

            $result = $options->unique()->sort()->values();
            $store->put('pemeriksaan_options', $result, now()->addHours(24));

            return $result;
        } finally {
            $lock->release();
        }
    }

    /**
     * Hapus cache daftar pemeriksaan (untuk refresh manual via CLI/maintenance).
     */
    public static function clearPemeriksaanOptionsCache(): void
    {
        Cache::store('file')->forget('pemeriksaan_options');
    }
}
