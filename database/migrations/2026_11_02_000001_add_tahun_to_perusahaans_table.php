<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('perusahaans', function (Blueprint $table) {
            $table->unsignedSmallInteger('tahun')->default(2026)->after('nama_perusahaan')->index();
        });

        // Ensure all existing rows have tahun = 2026
        DB::table('perusahaans')->whereNull('tahun')->orWhere('tahun', 0)->update(['tahun' => 2026]);

        // Change unique constraint from single kode_rekanan to composite (kode_rekanan + tahun)
        Schema::table('perusahaans', function (Blueprint $table) {
            $table->dropUnique('perusahaans_kode_rekanan_unique');
            $table->unique(['kode_rekanan', 'tahun'], 'perusahaans_kode_rekanan_tahun_unique');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('perusahaans', function (Blueprint $table) {
            $table->dropUnique('perusahaans_kode_rekanan_tahun_unique');
            $table->unique('kode_rekanan', 'perusahaans_kode_rekanan_unique');
            $table->dropColumn('tahun');
        });
    }
};
