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
        Schema::create('markom_jenis_kegiatans', function (Blueprint $table) {
            $table->id();
            $table->string('nama', 100)->unique();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('markom_vouchers', function (Blueprint $table) {
            $table->id();
            $table->string('nama', 100)->unique();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('markom_pengaturans', function (Blueprint $table) {
            $table->id();
            $table->string('key', 100)->unique();
            $table->string('value', 255);
            $table->timestamps();
        });

        Schema::create('markom_evaluasis', function (Blueprint $table) {
            $table->id();
            $table->foreignId('jenis_kegiatan_id')->constrained('markom_jenis_kegiatans')->restrictOnDelete();
            $table->string('nama_kegiatan', 255);
            $table->foreignId('cabang_id')->nullable()->constrained('cabangs')->nullOnDelete();
            $table->date('masa_berlaku_mulai');
            $table->date('masa_berlaku_selesai');
            $table->unsignedInteger('total_voucher')->default(0);
            $table->unsignedInteger('total_kedatangan')->default(0);
            $table->double('total_omset')->default(0);
            $table->decimal('persentase', 8, 2)->nullable();
            $table->string('keputusan', 50);
            $table->text('alasan')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index('masa_berlaku_mulai');
        });

        Schema::create('markom_evaluasi_vouchers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('evaluasi_id')->constrained('markom_evaluasis')->cascadeOnDelete();
            $table->foreignId('voucher_id')->nullable()->constrained('markom_vouchers')->nullOnDelete();
            $table->string('nama_voucher', 100);
            $table->unsignedInteger('jumlah')->default(0);
            $table->timestamps();
        });

        $now = now();

        DB::table('markom_jenis_kegiatans')->insert(array_map(
            fn ($n) => ['nama' => $n, 'is_active' => true, 'created_at' => $now, 'updated_at' => $now],
            ['Event', 'Komunitas', 'Merchant', 'Residential']
        ));

        DB::table('markom_vouchers')->insert(array_map(
            fn ($n) => ['nama' => $n, 'is_active' => true, 'created_at' => $now, 'updated_at' => $now],
            ['Voucher 100rb', 'Voucher 350rb', 'Voucher 20%', 'Voucher Free']
        ));

        DB::table('markom_pengaturans')->insert([
            ['key' => 'ambang_layak_diulang', 'value' => '30', 'created_at' => $now, 'updated_at' => $now],
            ['key' => 'ambang_dipertimbangkan', 'value' => '10', 'created_at' => $now, 'updated_at' => $now],
        ]);

        $this->registerMenus();
    }

    public function down(): void
    {
        Schema::dropIfExists('markom_evaluasi_vouchers');
        Schema::dropIfExists('markom_evaluasis');
        Schema::dropIfExists('markom_pengaturans');
        Schema::dropIfExists('markom_vouchers');
        Schema::dropIfExists('markom_jenis_kegiatans');

        Menu::whereIn('code', ['evaluasi-markom', 'it.markom-master'])->each(function (Menu $menu) {
            $menu->roles()->detach();
            $menu->delete();
        });
    }

    /**
     * Daftarkan menu baru tanpa menimpa hak akses menu lain yang sudah dikustomisasi.
     */
    private function registerMenus(): void
    {
        $roleId = fn (string $name) => Role::where('name', $name)->value('id');

        $markom = Menu::updateOrCreate(['code' => 'evaluasi-markom'], [
            'parent_id'  => null,
            'name'       => 'Evaluasi Program Markom',
            'icon'       => 'fas fa-ticket-alt',
            'route_name' => 'evaluasi-markom.index',
            'order_no'   => 5,
            'is_active'  => true,
        ]);
        $markom->roles()->syncWithoutDetaching(array_filter([
            $roleId('Super Admin'),
            $roleId('Admin'),
            $roleId('Direktur'),
        ]));

        $parentIt = Menu::where('code', 'menu-it')->first();
        $master = Menu::updateOrCreate(['code' => 'it.markom-master'], [
            'parent_id'  => $parentIt?->id,
            'name'       => 'Master Markom',
            'icon'       => 'fas fa-tags',
            'route_name' => 'markom-master.index',
            'order_no'   => 10,
            'is_active'  => true,
        ]);
        $master->roles()->syncWithoutDetaching(array_filter([$roleId('IT')]));
    }
};
