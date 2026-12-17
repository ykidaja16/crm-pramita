<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class StatusKerjasama extends Model
{
    protected $fillable = [
        'nama',
        'badge_color',
    ];

    public function perusahaans()
    {
        return $this->hasMany(Perusahaan::class);
    }

    /**
     * Pastikan class badge selalu memiliki kontras tinggi dan teks tidak berwarna putih
     */
    public function getBadgeColorAttribute($value): string
    {
        $raw = strtolower(trim((string) $value));
        $nama = strtolower(trim((string) $this->nama));

        if (str_contains($raw, '-subtle')) {
            return $value;
        }

        if (str_contains($nama, 'aktif') && !str_contains($nama, 'non')) {
            return 'bg-success-subtle text-success-emphasis border border-success-subtle';
        }
        if (str_contains($nama, 'potensi')) {
            return 'bg-primary-subtle text-primary-emphasis border border-primary-subtle';
        }
        if (str_contains($nama, 'non')) {
            return 'bg-secondary-subtle text-secondary-emphasis border border-secondary-subtle';
        }
        if (str_contains($nama, 'lose')) {
            return 'bg-danger-subtle text-danger-emphasis border border-danger-subtle';
        }

        return match ($raw) {
            'success', 'bg-success'     => 'bg-success-subtle text-success-emphasis border border-success-subtle',
            'primary', 'bg-primary'     => 'bg-primary-subtle text-primary-emphasis border border-primary-subtle',
            'warning', 'bg-warning'     => 'bg-warning-subtle text-warning-emphasis border border-warning-subtle',
            'danger', 'bg-danger'       => 'bg-danger-subtle text-danger-emphasis border border-danger-subtle',
            'info', 'bg-info'           => 'bg-info-subtle text-info-emphasis border border-info-subtle',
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
        if (str_contains($badge, 'success') || (str_contains($badge, 'aktif') && !str_contains($badge, 'non'))) {
            return 'Hijau';
        }
        if (str_contains($badge, 'danger') || str_contains($badge, 'lose')) {
            return 'Merah';
        }
        if (str_contains($badge, 'warning') || str_contains($badge, 'penawaran')) {
            return 'Kuning';
        }
        if (str_contains($badge, 'info') || str_contains($badge, 'maintenance')) {
            return 'Cyan';
        }
        if (str_contains($badge, 'secondary') || str_contains($badge, 'non')) {
            return 'Abu-Abu';
        }
        if (str_contains($badge, 'primary') || str_contains($badge, 'potensi') || str_contains($badge, 'follow')) {
            return 'Biru';
        }
        return 'Default';
    }

    public function getDotColorAttribute(): string
    {
        return match ($this->warna_label) {
            'Hijau'   => '#198754',
            'Biru'    => '#0d6efd',
            'Kuning'  => '#ffc107',
            'Merah'   => '#dc3545',
            'Cyan'    => '#0dcaf0',
            'Abu-Abu' => '#6c757d',
            default   => '#6c757d',
        };
    }
}
