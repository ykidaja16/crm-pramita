<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // Pivot table hubungan perusahaan dengan cabang yang dapat mengakses / dikunjungi
        Schema::create('perusahaan_cabangs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('perusahaan_id')->constrained('perusahaans')->onDelete('cascade');
            $table->foreignId('cabang_id')->constrained('cabangs')->onDelete('cascade');
            $table->timestamps();

            $table->unique(['perusahaan_id', 'cabang_id']);
        });

        // Tambahkan cabang_id pada kunjungan_rekanans jika belum ada
        if (Schema::hasTable('kunjungan_rekanans') && !Schema::hasColumn('kunjungan_rekanans', 'cabang_id')) {
            Schema::table('kunjungan_rekanans', function (Blueprint $table) {
                $table->foreignId('cabang_id')->nullable()->after('user_id')->constrained('cabangs')->onDelete('set null');
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasTable('kunjungan_rekanans') && Schema::hasColumn('kunjungan_rekanans', 'cabang_id')) {
            Schema::table('kunjungan_rekanans', function (Blueprint $table) {
                $table->dropForeign(['cabang_id']);
                $table->dropColumn('cabang_id');
            });
        }

        Schema::dropIfExists('perusahaan_cabangs');
    }
};
