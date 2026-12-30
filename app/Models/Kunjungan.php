<?php

namespace App\Models;

use App\Models\Pelanggan;
use App\Models\Cabang;
use App\Models\KelompokPelanggan;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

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

            $uniqueMap = [];
            $cursor = DB::table('kunjungans')
                ->whereNotNull('pemeriksaan')
                ->where('pemeriksaan', '!=', '')
                ->select('pemeriksaan')
                ->distinct()
                ->cursor();

            foreach ($cursor as $row) {
                foreach (explode(',', (string) $row->pemeriksaan) as $part) {
                    $trimmed = trim($part);
                    if ($trimmed !== '') {
                        $uniqueMap[$trimmed] = true;
                    }
                }
            }

            $keys = array_keys($uniqueMap);
            sort($keys, SORT_NATURAL | SORT_FLAG_CASE);
            $result = collect($keys);
            $store->put('pemeriksaan_options', $result, now()->addHours(24));

            return $result;
        } finally {
            $lock->release();
        }
    }

    /**
     * Gabungkan daftar pemeriksaan baru ke file cache yang sudah ada tanpa query ke DB.
     */
    public static function mergePemeriksaanOptionsCache(array $rawItems): void
    {
        if (empty($rawItems)) {
            return;
        }

        try {
            $store  = Cache::store('file');
            $cached = $store->get('pemeriksaan_options');
            if (!$cached instanceof Collection) {
                return;
            }

            $lock = $store->lock('lock_pemeriksaan_options', 10);
            if (!$lock->get()) {
                return;
            }

            try {
                $cached = $store->get('pemeriksaan_options');
                if (!$cached instanceof Collection) {
                    return;
                }

                $existingMap = array_flip($cached->all());
                $added       = false;

                foreach ($rawItems as $raw) {
                    foreach (explode(',', (string) $raw) as $part) {
                        $trimmed = trim($part);
                        if ($trimmed !== '' && !isset($existingMap[$trimmed])) {
                            $existingMap[$trimmed] = true;
                            $added = true;
                        }
                    }
                }

                if ($added) {
                    $keys = array_keys($existingMap);
                    sort($keys, SORT_NATURAL | SORT_FLAG_CASE);
                    $store->put('pemeriksaan_options', collect($keys), now()->addHours(24));
                }
            } finally {
                $lock->release();
            }
        } catch (\Throwable) {
            // Jangan gagalkan proses import/update utama jika cache gagal ditulis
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
