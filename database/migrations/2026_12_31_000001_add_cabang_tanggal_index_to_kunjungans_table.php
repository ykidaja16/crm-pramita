<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Tambahkan composite index (cabang_id, tanggal_kunjungan) pada kunjungans
     * untuk mempercepat filter periode per cabang pada skala jutaan baris.
     */
    public function up(): void
    {
        if (!Schema::hasIndex('kunjungans', 'kunjungans_cabang_tanggal_index')) {
            Schema::table('kunjungans', function (Blueprint $table) {
                $table->index(['cabang_id', 'tanggal_kunjungan'], 'kunjungans_cabang_tanggal_index');
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasIndex('kunjungans', 'kunjungans_cabang_tanggal_index')) {
            Schema::table('kunjungans', function (Blueprint $table) {
                $table->dropIndex('kunjungans_cabang_tanggal_index');
            });
        }
    }
};
