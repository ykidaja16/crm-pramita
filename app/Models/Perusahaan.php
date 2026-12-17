<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Perusahaan extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'kode_rekanan',
        'nama_perusahaan',
        'tahun',
        'alamat_perusahaan',
        'jenis_badan_usaha_id',
        'jenis_kegiatan_usaha_id',
        'jumlah_karyawan',
        'omset_per_tahun',
        'score_badan_usaha',
        'score_kegiatan_usaha',
        'score_karyawan',
        'score_omset',
        'total_score',
        'grade',
        'status_kerjasama_id',
        'created_by',
    ];

    protected $casts = [
        'tahun'                => 'integer',
        'jumlah_karyawan'      => 'integer',
        'omset_per_tahun'      => 'double',
        'score_badan_usaha'    => 'integer',
        'score_kegiatan_usaha' => 'integer',
        'score_karyawan'       => 'integer',
        'score_omset'          => 'integer',
        'total_score'          => 'integer',
    ];

    public function jenisBadanUsaha()
    {
        return $this->belongsTo(JenisBadanUsaha::class, 'jenis_badan_usaha_id');
    }

    public function jenisKegiatanUsaha()
    {
        return $this->belongsTo(JenisKegiatanUsaha::class, 'jenis_kegiatan_usaha_id');
    }

    public function statusKerjasama()
    {
        return $this->belongsTo(StatusKerjasama::class, 'status_kerjasama_id');
    }

    public function kunjungans()
    {
        return $this->hasMany(KunjunganRekanan::class, 'perusahaan_id')->orderBy('tanggal_kunjungan', 'desc');
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function cabangs()
    {
        return $this->belongsToMany(Cabang::class, 'perusahaan_cabangs');
    }

    /**
     * Hitung Skor Jumlah Pegawai / Karyawan (Skala 1 - 5)
     */
    public static function getScoreJumlahKaryawan(int $jumlah): int
    {
        if ($jumlah <= 50) {
            return 1;
        } elseif ($jumlah <= 100) {
            return 2;
        } elseif ($jumlah <= 500) {
            return 3;
        } elseif ($jumlah <= 1000) {
            return 4;
        } else {
            return 5;
        }
    }

    /**
     * Hitung Skor Omset per Tahun (Skala 1 - 5)
     * Ketentuan Sesuai Lampiran:
     * 1 => 0 - 25 Juta       (<= 25.000.000)
     * 2 => > 25 - 50 Juta    (<= 50.000.000)
     * 3 => > 50 - 100 Juta   (<= 100.000.000)
     * 4 => > 100 - 500 Juta  (<= 500.000.000)
     * 5 => > 500 Juta        (> 500.000.000)
     */
    public static function getScoreOmsetPerTahun(float $omset): int
    {
        // Konversikan ke satuan Juta Rupiah:
        // Jika nominal >= 1.000 (Rupiah penuh, misal 990.000 atau 25.000.000), bagi 1.000.000
        // Jika nominal < 1.000 (sudah dalam satuan Juta, misal 25 atau 500), gunakan langsung
        $omsetJuta = $omset >= 1000 ? ($omset / 1000000) : $omset;

        if ($omsetJuta <= 25) {
            return 1;
        } elseif ($omsetJuta <= 50) {
            return 2;
        } elseif ($omsetJuta <= 100) {
            return 3;
        } elseif ($omsetJuta <= 500) {
            return 4;
        } else {
            return 5;
        }
    }

    /**
     * Format nominal rupiah ke satuan nominal baku Indonesia (Ribu, Juta, Miliar, Triliun)
     */
    public static function formatNominalBaku($nominal): string
    {
        $val = (float) $nominal;
        if ($val <= 0) {
            return 'Rp 0';
        }

        if ($val >= 1000000000000) { // >= 1 Triliun
            $num = $val / 1000000000000;
            $formatted = number_format($num, $num >= 100 ? 1 : 2, ',', '.');
            $formatted = rtrim(rtrim($formatted, '0'), ',');
            return 'Rp ' . $formatted . ' Triliun';
        }

        if ($val >= 1000000000) { // >= 1 Miliar
            $num = $val / 1000000000;
            $formatted = number_format($num, $num >= 100 ? 1 : 2, ',', '.');
            $formatted = rtrim(rtrim($formatted, '0'), ',');
            return 'Rp ' . $formatted . ' Miliar';
        }

        if ($val >= 1000000) { // >= 1 Juta
            $num = $val / 1000000;
            $formatted = number_format($num, $num >= 100 ? 1 : 2, ',', '.');
            $formatted = rtrim(rtrim($formatted, '0'), ',');
            return 'Rp ' . $formatted . ' Juta';
        }

        if ($val >= 1000) { // >= 1 Ribu
            $num = $val / 1000;
            $formatted = number_format($num, 1, ',', '.');
            $formatted = rtrim(rtrim($formatted, '0'), ',');
            return 'Rp ' . $formatted . ' Ribu';
        }

        return 'Rp ' . number_format($val, 0, ',', '.');
    }

    /**
     * Accessor untuk omset dalam format nominal baku
     */
    public function getOmsetBakuAttribute(): string
    {
        return self::formatNominalBaku($this->omset_per_tahun);
    }

    /**
     * Hitung Total Score (Opsi A: Perkalian 4 Komponen)
     */
    public static function calculateTotalScore(int $scoreBadan, int $scoreKegiatan, int $scoreKaryawan, int $scoreOmset): int
    {
        return $scoreBadan * $scoreKegiatan * $scoreKaryawan * $scoreOmset;
    }

    /**
     * Recalculate ranking percentile & passing grade untuk perusahaan per tahun mapping
     * 10% Teratas -> A
     * 30% Berikutnya -> B
     * 40% Berikutnya -> C
     * 20% Sisanya -> D
     */
    public static function recalculateAllGrades(?int $tahun = null): void
    {
        $years = $tahun ? [$tahun] : self::distinct()->pluck('tahun')->filter()->toArray();
        if (empty($years)) {
            $years = [(int) date('Y')];
        }

        foreach ($years as $yr) {
            $perusahaans = self::where('tahun', $yr)
                ->orderByDesc('total_score')
                ->orderByDesc('omset_per_tahun')
                ->orderByDesc('jumlah_karyawan')
                ->orderBy('id', 'asc')
                ->get();

            $total = $perusahaans->count();
            if ($total === 0) {
                continue;
            }

            if ($total === 1) {
                $perusahaans->first()->updateQuietly(['grade' => 'A']);
                continue;
            }

            $limitA = max(1, (int) ceil($total * 0.10));
            $limitB = max(1, (int) ceil($total * 0.30));
            $limitC = max(1, (int) ceil($total * 0.40));

            $threshA = $limitA;
            $threshB = $limitA + $limitB;
            $threshC = $limitA + $limitB + $limitC;

            foreach ($perusahaans as $index => $item) {
                $rank = $index + 1;
                if ($rank <= $threshA) {
                    $grade = 'A';
                } elseif ($rank <= $threshB) {
                    $grade = 'B';
                } elseif ($rank <= $threshC) {
                    $grade = 'C';
                } else {
                    $grade = 'D';
                }

                if ($item->grade !== $grade) {
                    $item->updateQuietly(['grade' => $grade]);
                }
            }
        }
    }
}
