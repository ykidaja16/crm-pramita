<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class StatusKunjungan extends Model
{
    protected $fillable = [
        'nama',
        'badge_color',
    ];

    public function kunjungans()
    {
        return $this->hasMany(KunjunganRekanan::class);
    }

    /**
     * Pastikan class badge status kunjungan selalu memiliki kontras tinggi dan teks tidak berwarna putih
     */
    public function getBadgeColorAttribute($value): string
    {
        $raw = strtolower(trim((string) $value));
        $nama = strtolower(trim((string) $this->nama));

        if (str_contains($raw, '-subtle')) {
            return $value;
        }

        if (str_contains($nama, 'maintenance')) {
            return 'bg-info-subtle text-info-emphasis border border-info-subtle';
        }
        if (str_contains($nama, 'penawaran')) {
            return 'bg-warning-subtle text-warning-emphasis border border-warning-subtle';
        }
        if (str_contains($nama, 'follow')) {
            return 'bg-primary-subtle text-primary-emphasis border border-primary-subtle';
        }

        return match ($raw) {
            'info', 'bg-info'           => 'bg-info-subtle text-info-emphasis border border-info-subtle',
            'warning', 'bg-warning'     => 'bg-warning-subtle text-warning-emphasis border border-warning-subtle',
            'primary', 'bg-primary'     => 'bg-primary-subtle text-primary-emphasis border border-primary-subtle',
            'success', 'bg-success'     => 'bg-success-subtle text-success-emphasis border border-success-subtle',
            'danger', 'bg-danger'       => 'bg-danger-subtle text-danger-emphasis border border-danger-subtle',
            'secondary', 'bg-secondary' => 'bg-secondary-subtle text-secondary-emphasis border border-secondary-subtle',
            default                     => 'bg-secondary-subtle text-secondary-emphasis border border-secondary-subtle',
        };
    }

    /**
     * Label nama warna yang ramah pengguna awam (bebas kode teknis)
     */
    public function getWarnaLabelAttribute(): string
    {
        $badge = strtolower($this->badge_color . ' ' . $this->nama);
        if (str_contains($badge, 'info') || str_contains($badge, 'maintenance')) {
            return 'Cyan';
        }
        if (str_contains($badge, 'warning') || str_contains($badge, 'penawaran')) {
            return 'Kuning';
        }
        if (str_contains($badge, 'primary') || str_contains($badge, 'follow') || str_contains($badge, 'potensi')) {
            return 'Biru';
        }
        if (str_contains($badge, 'success') || (str_contains($badge, 'aktif') && !str_contains($badge, 'non'))) {
            return 'Hijau';
        }
        if (str_contains($badge, 'danger') || str_contains($badge, 'lose')) {
            return 'Merah';
        }
        if (str_contains($badge, 'secondary') || str_contains($badge, 'non')) {
            return 'Abu-Abu';
        }
        return 'Default';
    }

    public function getDotColorAttribute(): string
    {
        return match ($this->warna_label) {
            'Cyan'    => '#0dcaf0',
            'Kuning'  => '#ffc107',
            'Biru'    => '#0d6efd',
            'Hijau'   => '#198754',
            'Merah'   => '#dc3545',
            'Abu-Abu' => '#6c757d',
            default   => '#6c757d',
        };
    }
}
