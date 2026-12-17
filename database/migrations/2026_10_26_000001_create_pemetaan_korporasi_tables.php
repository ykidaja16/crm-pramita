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
        // 1. Tabel Jenis Badan Usaha
        Schema::create('jenis_badan_usahas', function (Blueprint $table) {
            $table->id();
            $table->string('nama');
            $table->unsignedTinyInteger('score')->default(1);
            $table->timestamps();
        });

        // 2. Tabel Jenis Kegiatan Usaha
        Schema::create('jenis_kegiatan_usahas', function (Blueprint $table) {
            $table->id();
            $table->string('nama');
            $table->unsignedTinyInteger('score')->default(1);
            $table->timestamps();
        });

        // 3. Tabel Status Kerjasama
        Schema::create('status_kerjasamas', function (Blueprint $table) {
            $table->id();
            $table->string('nama');
            $table->string('badge_color')->default('secondary');
            $table->timestamps();
        });

        // 4. Tabel Status Kunjungan
        Schema::create('status_kunjungans', function (Blueprint $table) {
            $table->id();
            $table->string('nama');
            $table->string('badge_color')->default('info');
            $table->timestamps();
        });

        // 5. Tabel Perusahaan (Rekanan Korporasi)
        Schema::create('perusahaans', function (Blueprint $table) {
            $table->id();
            $table->string('kode_rekanan')->unique();
            $table->string('nama_perusahaan');
            $table->text('alamat_perusahaan')->nullable();
            $table->foreignId('jenis_badan_usaha_id')->constrained('jenis_badan_usahas')->onDelete('restrict');
            $table->foreignId('jenis_kegiatan_usaha_id')->constrained('jenis_kegiatan_usahas')->onDelete('restrict');
            $table->unsignedInteger('jumlah_karyawan')->default(0);
            $table->decimal('omset_per_tahun', 20, 2)->default(0);
            $table->unsignedTinyInteger('score_badan_usaha')->default(1);
            $table->unsignedTinyInteger('score_kegiatan_usaha')->default(1);
            $table->unsignedTinyInteger('score_karyawan')->default(1);
            $table->unsignedTinyInteger('score_omset')->default(1);
            $table->unsignedInteger('total_score')->default(1);
            $table->string('grade', 5)->nullable()->default('D'); // A, B, C, D
            $table->foreignId('status_kerjasama_id')->constrained('status_kerjasamas')->onDelete('restrict');
            $table->foreignId('created_by')->nullable()->constrained('users')->onDelete('set null');
            $table->timestamps();
            $table->softDeletes();
        });

        // 6. Tabel Kunjungan Rekanan (Proses User Visit Bulanan)
        Schema::create('kunjungan_rekanans', function (Blueprint $table) {
            $table->id();
            $table->foreignId('perusahaan_id')->constrained('perusahaans')->onDelete('cascade');
            $table->date('tanggal_kunjungan');
            $table->foreignId('status_kunjungan_id')->constrained('status_kunjungans')->onDelete('restrict');
            $table->text('laporan_kunjungan')->nullable();
            $table->foreignId('user_id')->nullable()->constrained('users')->onDelete('set null');
            $table->timestamps();
        });

        // Seed data awal sesuai lampiran dokumen
        $now = now();

        // 14 Jenis Badan Usaha (Lampiran 1)
        DB::table('jenis_badan_usahas')->insert([
            ['nama' => 'Koperasi', 'score' => 1, 'created_at' => $now, 'updated_at' => $now],
            ['nama' => 'Perusahaan Perorangan (CV, UD, Toko)', 'score' => 1, 'created_at' => $now, 'updated_at' => $now],
            ['nama' => 'Perkumpulan Informal', 'score' => 2, 'created_at' => $now, 'updated_at' => $now],
            ['nama' => 'Lokal', 'score' => 3, 'created_at' => $now, 'updated_at' => $now],
            ['nama' => 'Perusahaan Swasta (PT) lokal', 'score' => 3, 'created_at' => $now, 'updated_at' => $now],
            ['nama' => 'UMKM', 'score' => 3, 'created_at' => $now, 'updated_at' => $now],
            ['nama' => 'Lembaga Pendidikan', 'score' => 3, 'created_at' => $now, 'updated_at' => $now],
            ['nama' => 'Yayasan', 'score' => 3, 'created_at' => $now, 'updated_at' => $now],
            ['nama' => 'Organisasi Sosial / Kemasyarakatan', 'score' => 3, 'created_at' => $now, 'updated_at' => $now],
            ['nama' => 'Instansi Pemerintah', 'score' => 4, 'created_at' => $now, 'updated_at' => $now],
            ['nama' => 'BUMN', 'score' => 4, 'created_at' => $now, 'updated_at' => $now],
            ['nama' => 'Multi Nasional', 'score' => 5, 'created_at' => $now, 'updated_at' => $now],
            ['nama' => 'Nasional', 'score' => 5, 'created_at' => $now, 'updated_at' => $now],
            ['nama' => 'PMA', 'score' => 5, 'created_at' => $now, 'updated_at' => $now],
        ]);

        // 23 Jenis Kegiatan Usaha (Lampiran 2)
        DB::table('jenis_kegiatan_usahas')->insert([
            ['nama' => 'Pelayanan Kesehatan', 'score' => 1, 'created_at' => $now, 'updated_at' => $now],
            ['nama' => 'Retail, Trading/marketing', 'score' => 2, 'created_at' => $now, 'updated_at' => $now],
            ['nama' => 'Pendidikan & konsultan', 'score' => 2, 'created_at' => $now, 'updated_at' => $now],
            ['nama' => 'Sosial', 'score' => 2, 'created_at' => $now, 'updated_at' => $now],
            ['nama' => 'IT', 'score' => 2, 'created_at' => $now, 'updated_at' => $now],
            ['nama' => 'Business services', 'score' => 2, 'created_at' => $now, 'updated_at' => $now],
            ['nama' => 'Birokrasi/administrasi', 'score' => 3, 'created_at' => $now, 'updated_at' => $now],
            ['nama' => 'Transportasi', 'score' => 3, 'created_at' => $now, 'updated_at' => $now],
            ['nama' => 'Perhotelan, food & Pariwisata', 'score' => 3, 'created_at' => $now, 'updated_at' => $now],
            ['nama' => 'Pertanian dan Perikanan', 'score' => 3, 'created_at' => $now, 'updated_at' => $now],
            ['nama' => 'Riset & Akreditasi', 'score' => 3, 'created_at' => $now, 'updated_at' => $now],
            ['nama' => 'Water, waste management, etc', 'score' => 3, 'created_at' => $now, 'updated_at' => $now],
            ['nama' => 'Industri Kesehatan', 'score' => 4, 'created_at' => $now, 'updated_at' => $now],
            ['nama' => 'Perbankan, Finance & Insurance', 'score' => 4, 'created_at' => $now, 'updated_at' => $now],
            ['nama' => 'Konstruksi', 'score' => 4, 'created_at' => $now, 'updated_at' => $now],
            ['nama' => 'Manufacture/industri', 'score' => 5, 'created_at' => $now, 'updated_at' => $now],
            ['nama' => 'Pertambangan', 'score' => 5, 'created_at' => $now, 'updated_at' => $now],
            ['nama' => 'Oil & gas', 'score' => 5, 'created_at' => $now, 'updated_at' => $now],
            ['nama' => 'Energi Listrik', 'score' => 5, 'created_at' => $now, 'updated_at' => $now],
            ['nama' => 'Telekomunikasi', 'score' => 5, 'created_at' => $now, 'updated_at' => $now],
            ['nama' => 'Perkebunan & Agroculture', 'score' => 5, 'created_at' => $now, 'updated_at' => $now],
            ['nama' => 'Food Industri', 'score' => 5, 'created_at' => $now, 'updated_at' => $now],
            ['nama' => 'Petrokimia Industri', 'score' => 5, 'created_at' => $now, 'updated_at' => $now],
        ]);

        // 4 Status Kerjasama
        DB::table('status_kerjasamas')->insert([
            ['nama' => 'Aktif', 'badge_color' => 'success', 'created_at' => $now, 'updated_at' => $now],
            ['nama' => 'Potensi', 'badge_color' => 'primary', 'created_at' => $now, 'updated_at' => $now],
            ['nama' => 'Non Aktif', 'badge_color' => 'secondary', 'created_at' => $now, 'updated_at' => $now],
            ['nama' => 'Lose', 'badge_color' => 'danger', 'created_at' => $now, 'updated_at' => $now],
        ]);

        // 3 Status Kunjungan
        DB::table('status_kunjungans')->insert([
            ['nama' => 'Maintenance', 'badge_color' => 'info', 'created_at' => $now, 'updated_at' => $now],
            ['nama' => 'Penawaran', 'badge_color' => 'warning', 'created_at' => $now, 'updated_at' => $now],
            ['nama' => 'Follow Up', 'badge_color' => 'primary', 'created_at' => $now, 'updated_at' => $now],
        ]);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('kunjungan_rekanans');
        Schema::dropIfExists('perusahaans');
        Schema::dropIfExists('status_kunjungans');
        Schema::dropIfExists('status_kerjasamas');
        Schema::dropIfExists('jenis_kegiatan_usahas');
        Schema::dropIfExists('jenis_badan_usahas');
    }
};
