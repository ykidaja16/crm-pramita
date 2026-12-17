<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('markom_evaluasi_promos')) {
            Schema::table('markom_evaluasi_promos', function (Blueprint $table) {
                if (!Schema::hasColumn('markom_evaluasi_promos', 'target_omset')) {
                    $table->decimal('target_omset', 15, 2)->default(0)->after('target_peserta');
                }
                if (!Schema::hasColumn('markom_evaluasi_promos', 'persentase_peserta')) {
                    $table->decimal('persentase_peserta', 6, 2)->nullable()->after('persentase');
                }
                if (!Schema::hasColumn('markom_evaluasi_promos', 'persentase_omset')) {
                    $table->decimal('persentase_omset', 6, 2)->nullable()->after('persentase_peserta');
                }
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('markom_evaluasi_promos')) {
            Schema::table('markom_evaluasi_promos', function (Blueprint $table) {
                $columns = [];
                if (Schema::hasColumn('markom_evaluasi_promos', 'target_omset')) {
                    $columns[] = 'target_omset';
                }
                if (Schema::hasColumn('markom_evaluasi_promos', 'persentase_peserta')) {
                    $columns[] = 'persentase_peserta';
                }
                if (Schema::hasColumn('markom_evaluasi_promos', 'persentase_omset')) {
                    $columns[] = 'persentase_omset';
                }
                if (!empty($columns)) {
                    $table->dropColumn($columns);
                }
            });
        }
    }
};
