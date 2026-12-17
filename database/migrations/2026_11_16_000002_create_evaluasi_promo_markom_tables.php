<?php

use App\Models\Menu;
use App\Models\Role;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 1. Master Jenis Promo (Terbuka, Silent, Special Day)
        if (!Schema::hasTable('markom_jenis_promos')) {
            Schema::create('markom_jenis_promos', function (Blueprint $table) {
                $table->id();
                $table->string('nama', 100)->unique();
                $table->string('keterangan', 255)->nullable();
                $table->boolean('is_active')->default(true);
                $table->timestamps();
            });

            DB::table('markom_jenis_promos')->insert([
                ['nama' => 'Terbuka', 'keterangan' => 'Promo terbuka untuk umum / seluruh pelanggan', 'is_active' => true, 'created_at' => now(), 'updated_at' => now()],
                ['nama' => 'Silent', 'keterangan' => 'Promo tertutup / silent promo untuk segmen tertentu', 'is_active' => true, 'created_at' => now(), 'updated_at' => now()],
                ['nama' => 'Special Day', 'keterangan' => 'Promo khusus hari perayaan / momen spesial', 'is_active' => true, 'created_at' => now(), 'updated_at' => now()],
            ]);
        }

        // 2. Tabel Penyimpanan Riwayat Evaluasi Promo
        if (!Schema::hasTable('markom_evaluasi_promos')) {
            Schema::create('markom_evaluasi_promos', function (Blueprint $table) {
                $table->id();
                $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
                $table->foreignId('cabang_id')->nullable()->constrained('cabangs')->nullOnDelete();
                $table->foreignId('jenis_promo_id')->constrained('markom_jenis_promos');
                $table->string('nama_promo', 255);
                $table->date('masa_berlaku_mulai');
                $table->date('masa_berlaku_selesai');
                $table->json('kelompok_pelanggan')->nullable(); // e.g. ["klinisi", "mandiri"]
                $table->unsignedInteger('target_peserta')->default(0);
                $table->decimal('target_omset', 15, 2)->default(0);
                $table->unsignedInteger('total_kedatangan')->default(0);
                $table->decimal('total_omset', 15, 2)->default(0);
                $table->decimal('persentase', 6, 2)->nullable();
                $table->decimal('persentase_peserta', 6, 2)->nullable();
                $table->decimal('persentase_omset', 6, 2)->nullable();
                $table->string('keputusan', 50);
                $table->text('alasan_keputusan')->nullable();
                $table->timestamps();
                $table->softDeletes();

                $table->index(['masa_berlaku_mulai', 'masa_berlaku_selesai'], 'idx_mep_periode');
                $table->index('nama_promo', 'idx_mep_nama');
            });
        }

        // 3. Daftarkan menu baru di tabel menus jika tabel ada
        if (Schema::hasTable('menus')) {
            $parentMenu = Menu::where('code', 'evaluasi-markom')->first();
            $roleId = fn (string $name) => Role::where('name', $name)->value('id');

            $promo = Menu::updateOrCreate(['code' => 'evaluasi-promo-markom'], [
                'parent_id'  => $parentMenu?->id,
                'name'       => 'Evaluasi Promo Markom',
                'icon'       => 'fas fa-tags',
                'route_name' => 'evaluasi-promo-markom.index',
                'order_no'   => 6,
                'is_active'  => true,
            ]);

            $promo->roles()->syncWithoutDetaching(array_filter([
                $roleId('Super Admin'),
                $roleId('Admin'),
                $roleId('Direktur'),
                $roleId('IT'),
            ]));
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('menus')) {
            Menu::where('code', 'evaluasi-promo-markom')->each(function (Menu $menu) {
                $menu->roles()->detach();
                $menu->delete();
            });
        }

        Schema::dropIfExists('markom_evaluasi_promos');
        Schema::dropIfExists('markom_jenis_promos');
    }
};
