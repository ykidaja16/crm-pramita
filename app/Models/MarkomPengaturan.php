<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class MarkomPengaturan extends Model
{
    public const AMBANG_LAYAK = 'ambang_layak_diulang';
    public const AMBANG_PERTIMBANGKAN = 'ambang_dipertimbangkan';

    protected $table = 'markom_pengaturans';

    protected $fillable = ['key', 'value'];

    /**
     * Ambil nilai pengaturan sebagai float, dengan fallback default.
     */
    public static function nilai(string $key, float $default): float
    {
        $value = static::where('key', $key)->value('value');

        return $value !== null ? (float) $value : $default;
    }

    public static function getFloat(string $key, float $default = 0.0): float
    {
        return static::nilai($key, $default);
    }

    public static function simpan(string $key, float $value): void
    {
        static::updateOrCreate(['key' => $key], ['value' => (string) $value]);
    }
}
