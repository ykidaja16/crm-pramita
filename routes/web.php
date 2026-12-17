<?php

use Illuminate\Support\Facades\Route;
use Illuminate\Routing\Middleware\ThrottleRequests;
use Illuminate\Auth\Middleware\Authenticate;
use App\Http\Controllers\PelangganController;
use App\Http\Controllers\PelangganImportExportController;
use App\Http\Controllers\KunjunganController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\ForgotPasswordController;
use App\Http\Controllers\ActivityLogController;
use App\Http\Controllers\ApprovalRequestController;
use App\Http\Controllers\CabangController;
use App\Http\Controllers\SpecialDayController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\ImportBatchController;
use App\Http\Controllers\PelangganNikUpdateController;
use App\Http\Controllers\RetentionController;
use App\Http\Controllers\SearchByPhoneController;
use App\Http\Controllers\SinkronisasiController;
use App\Http\Controllers\PertumbuhanKelasController;
use App\Http\Controllers\KunjunganPemeriksaanUpdateController;
use App\Http\Controllers\KunjunganMouUpdateController;
use App\Http\Controllers\KunjunganKolomTerbaruUpdateController;
use App\Http\Controllers\EvaluasiPromoController;
use App\Http\Controllers\Korporasi\PerusahaanController as KorporasiPerusahaanController;
use App\Http\Controllers\Korporasi\KunjunganRekananController as KorporasiKunjunganController;
use App\Http\Controllers\Korporasi\MasterKorporasiController;
use App\Http\Controllers\HakAksesController;
use App\Http\Middleware\EnsureUserIsAdmin;
use App\Http\Middleware\EnsureUserIsSuperAdmin;
use App\Http\Middleware\EnsureUserIsIT;
use App\Models\User;
use App\Models\Role;

// Seed Users Route - hanya untuk local development yang aman
if (
    app()->environment('local') &&
    config('app.debug') === true &&
    in_array((string) request()->getHost(), ['localhost', '127.0.0.1'], true)
) {
    Route::get('/seed-users', function () {
        try {
            // Create roles if not exist
            $superAdminRole = Role::firstOrCreate(['name' => 'Super Admin']);
            $adminRole = Role::firstOrCreate(['name' => 'Admin']);
            $userRole = Role::firstOrCreate(['name' => 'User']);
            $ITRole = Role::firstOrCreate(['name' => 'IT']);

            // Create or update users
            $users = [
                [
                    'name' => 'Super Admin',
                    'username' => 'superadmin',
                    'email' => 'superadmin@crm.com',
                    'password' => bcrypt('password'),
                    'role_id' => $superAdminRole->id,
                    'is_active' => true,
                ],
                [
                    'name' => 'Admin',
                    'username' => 'admin',
                    'email' => 'admin@crm.com',
                    'password' => bcrypt('password'),
                    'role_id' => $adminRole->id,
                    'is_active' => true,
                ],
                [
                    'name' => 'User Biasa',
                    'username' => 'user',
                    'email' => 'user@crm.com',
                    'password' => bcrypt('password'),
                    'role_id' => $userRole->id,
                    'is_active' => true,
                ],
                [
                    'name' => 'IT',
                    'username' => 'userIT',
                    'email' => 'it@crm.com',
                    'password' => bcrypt('password'),
                    'role_id' => $ITRole->id,
                    'is_active' => true,
                ],
            ];

            foreach ($users as $userData) {
                User::updateOrCreate(
                    ['username' => $userData['username']],
                    $userData
                );
            }

            return response()->json([
                'success' => true,
                'message' => 'Default users created successfully',
                'users' => [
                    ['username' => 'superadmin', 'password' => 'password', 'role' => 'Super Admin'],
                    ['username' => 'admin', 'password' => 'password', 'role' => 'Admin'],
                    ['username' => 'user', 'password' => 'password', 'role' => 'User'],
                    ['username' => 'userIT', 'password' => 'password', 'role' => 'IT'],
                ]
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage()
            ], 500);
        }
    });
}

// Auth
Route::get('/login', [LoginController::class, 'index'])->name('login');
Route::post('/login', [LoginController::class, 'authenticate'])->middleware(ThrottleRequests::using('login'));
Route::post('/logout', [LoginController::class, 'logout'])->name('logout');

// Forgot Password
Route::get('password/reset', [ForgotPasswordController::class, 'showLinkRequestForm'])->name('password.request');
Route::post('password/email', [ForgotPasswordController::class, 'sendResetLinkEmail'])->name('password.email');

Route::middleware([Authenticate::class])->group(function () {
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
    Route::get('/dashboard/detail', [DashboardController::class, 'detail'])->name('dashboard.detail');
    Route::get('/dashboard/detail/export', [DashboardController::class, 'export'])->name('dashboard.detail.export');
    Route::get('/pelanggan', [PelangganController::class, 'index'])->name('pelanggan.index');
    Route::get('/', function () {
        return redirect()->route('dashboard');
    });

    // ─── Profil User (semua role) ─────────────────────────────────────────────
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::put('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::post('/profile/theme', [ProfileController::class, 'updateTheme'])->name('profile.theme');

    // ─── Import / Export (PelangganImportExportController) ───────────────────
    Route::post('/import', [PelangganImportExportController::class, 'import'])
        ->name('pelanggan.import')
        ->middleware(ThrottleRequests::using('import'));
    Route::get('/import/progress', [PelangganImportExportController::class, 'importProgress'])
        ->name('pelanggan.import.progress');
    Route::post('/import/sync-mismatch-names', [PelangganImportExportController::class, 'syncMismatchNames'])
        ->name('pelanggan.import.sync-mismatch-names');
    Route::get('/export', [PelangganImportExportController::class, 'export'])
        ->name('pelanggan.export');
    Route::get('/download-template', [PelangganImportExportController::class, 'downloadTemplate'])
        ->name('pelanggan.download-template');

    // ─── Special Day Member ───────────────────────────────────────────────────
    Route::get('/special-day', [SpecialDayController::class, 'index'])->name('special-day.index');
    Route::get('/special-day/export', [SpecialDayController::class, 'export'])->name('special-day.export');
    // Submenu 1: Birthday Reminder
    Route::get('/special-day/birthday', [SpecialDayController::class, 'birthday'])->name('special-day.birthday');
    Route::get('/special-day/birthday/export', [SpecialDayController::class, 'birthdayExport'])->name('special-day.birthday.export');
    // Submenu 2: Kunjungan Terakhir
    Route::get('/special-day/kunjungan-terakhir', [SpecialDayController::class, 'kunjunganTerakhir'])->name('special-day.kunjungan-terakhir');
    Route::get('/special-day/kunjungan-terakhir/export', [SpecialDayController::class, 'kunjunganTerakhirExport'])->name('special-day.kunjungan-terakhir.export');

    // ─── Laporan ─────────────────────────────────────────────────────────────
    Route::get('/laporan', [\App\Http\Controllers\LaporanController::class, 'index'])->name('laporan.index');
    Route::get('/laporan/preview', [\App\Http\Controllers\LaporanController::class, 'preview'])->name('laporan.preview');
    Route::get('/laporan/export', [\App\Http\Controllers\LaporanController::class, 'export'])->name('laporan.export');

    // ─── Evaluasi Event / Promo ──────────────────────────────────────────────
    Route::get('/evaluasi-promo', [\App\Http\Controllers\EvaluasiPromoController::class, 'index'])->name('evaluasi-promo.index');
    Route::get('/evaluasi-promo/export', [\App\Http\Controllers\EvaluasiPromoController::class, 'export'])->name('evaluasi-promo.export');

    // Evaluasi Program Markom (Voucher)
    Route::get('/evaluasi-markom', [\App\Http\Controllers\EvaluasiMarkomController::class, 'index'])->name('evaluasi-markom.index');
    Route::get('/evaluasi-markom/mou-suggest', [\App\Http\Controllers\EvaluasiMarkomController::class, 'mouSuggest'])->name('evaluasi-markom.mou-suggest');
    Route::post('/evaluasi-markom', [\App\Http\Controllers\EvaluasiMarkomController::class, 'store'])->name('evaluasi-markom.store');
    Route::get('/evaluasi-markom/riwayat', [\App\Http\Controllers\EvaluasiMarkomController::class, 'riwayat'])->name('evaluasi-markom.riwayat');
    Route::get('/evaluasi-markom/export-excel', [\App\Http\Controllers\EvaluasiMarkomController::class, 'exportExcel'])->name('evaluasi-markom.export-excel');
    Route::get('/evaluasi-markom/export-pdf', [\App\Http\Controllers\EvaluasiMarkomController::class, 'exportPdf'])->name('evaluasi-markom.export-pdf');
    Route::get('/evaluasi-markom/riwayat/{id}', [\App\Http\Controllers\EvaluasiMarkomController::class, 'show'])->whereNumber('id')->name('evaluasi-markom.show');
    Route::delete('/evaluasi-markom/riwayat/{id}', [\App\Http\Controllers\EvaluasiMarkomController::class, 'destroy'])->whereNumber('id')->name('evaluasi-markom.destroy');

    // Evaluasi Promo Markom
    Route::get('/evaluasi-promo-markom', [\App\Http\Controllers\EvaluasiPromoMarkomController::class, 'index'])->name('evaluasi-promo-markom.index');
    Route::get('/evaluasi-promo-markom/mou-suggest', [\App\Http\Controllers\EvaluasiPromoMarkomController::class, 'mouSuggest'])->name('evaluasi-promo-markom.mou-suggest');
    Route::post('/evaluasi-promo-markom', [\App\Http\Controllers\EvaluasiPromoMarkomController::class, 'store'])->name('evaluasi-promo-markom.store');
    Route::get('/evaluasi-promo-markom/riwayat', [\App\Http\Controllers\EvaluasiPromoMarkomController::class, 'riwayat'])->name('evaluasi-promo-markom.riwayat');
    Route::get('/evaluasi-promo-markom/export-excel', [\App\Http\Controllers\EvaluasiPromoMarkomController::class, 'exportExcel'])->name('evaluasi-promo-markom.export-excel');
    Route::get('/evaluasi-promo-markom/export-pdf', [\App\Http\Controllers\EvaluasiPromoMarkomController::class, 'exportPdf'])->name('evaluasi-promo-markom.export-pdf');
    Route::get('/evaluasi-promo-markom/riwayat/{id}', [\App\Http\Controllers\EvaluasiPromoMarkomController::class, 'show'])->whereNumber('id')->name('evaluasi-promo-markom.show');
    Route::delete('/evaluasi-promo-markom/riwayat/{id}', [\App\Http\Controllers\EvaluasiPromoMarkomController::class, 'destroy'])->whereNumber('id')->name('evaluasi-promo-markom.destroy');

    // ─── Retention Customer (Direktur only) ──────────────────────────────────
    Route::middleware(['direktur'])->group(function () {
        Route::get('/retention', [RetentionController::class, 'index'])->name('retention.index');
        Route::get('/retention/export', [RetentionController::class, 'export'])->name('retention.export');
    });

    // ─── Detail Pelanggan (semua role bisa lihat) ─────────────────────────────
    Route::get('/pelanggan/{pelanggan}/show', [PelangganController::class, 'show'])->name('pelanggan.show');

    // ─── Search by Phone (semua role non-IT, cari ke semua cabang) ───────────
    Route::get('/pelanggan/search-by-phone', [SearchByPhoneController::class, 'index'])->name('pelanggan.search-by-phone.index');
    Route::post('/pelanggan/search-by-phone', [SearchByPhoneController::class, 'search'])->name('pelanggan.search-by-phone.search');
    Route::get('/pelanggan/search-by-phone/template', [SearchByPhoneController::class, 'downloadTemplate'])->name('pelanggan.search-by-phone.template');
    Route::get('/pelanggan/search-by-phone/export-found', [SearchByPhoneController::class, 'exportFound'])->name('pelanggan.search-by-phone.export-found');
    Route::get('/pelanggan/search-by-phone/export-not-found', [SearchByPhoneController::class, 'exportNotFound'])->name('pelanggan.search-by-phone.export-not-found');

    // ─── Pemetaan Potensi Korporasi (Non-IT) ──────────────────────────────────
    Route::prefix('korporasi')->name('korporasi.')->middleware(['not_it'])->group(function () {
        // Data Perusahaan Rekanan
        Route::get('/perusahaan', [KorporasiPerusahaanController::class, 'index'])->name('perusahaan.index');
        Route::get('/perusahaan/create', [KorporasiPerusahaanController::class, 'create'])->name('perusahaan.create');
        Route::post('/perusahaan', [KorporasiPerusahaanController::class, 'store'])->name('perusahaan.store');
        Route::get('/perusahaan/{id}', [KorporasiPerusahaanController::class, 'show'])->name('perusahaan.show');
        Route::get('/perusahaan/{id}/edit', [KorporasiPerusahaanController::class, 'edit'])->name('perusahaan.edit');
        Route::put('/perusahaan/{id}', [KorporasiPerusahaanController::class, 'update'])->name('perusahaan.update');
        Route::delete('/perusahaan/{id}', [KorporasiPerusahaanController::class, 'destroy'])->name('perusahaan.destroy');

        // Remapping Tahunan Persiapan Tahun Baru
        Route::post('/perusahaan/remapping', [KorporasiPerusahaanController::class, 'remapping'])->name('perusahaan.remapping');

        // Import Data Perusahaan Rekanan (Excel)
        Route::get('/perusahaan-import', [KorporasiPerusahaanController::class, 'importPage'])->name('perusahaan.import.page');
        Route::post('/perusahaan-import', [KorporasiPerusahaanController::class, 'import'])->name('perusahaan.import');
        Route::get('/perusahaan-import/download-template', [KorporasiPerusahaanController::class, 'downloadTemplate'])->name('perusahaan.import.template');

        // Kunjungan Rekanan (Log Bulanan / Berkala)
        Route::get('/kunjungan-export', [KorporasiKunjunganController::class, 'exportExcel'])->name('kunjungan.export');
        Route::get('/kunjungan', [KorporasiKunjunganController::class, 'index'])->name('kunjungan.index');
        Route::get('/kunjungan/create', [KorporasiKunjunganController::class, 'create'])->name('kunjungan.create');
        Route::post('/kunjungan', [KorporasiKunjunganController::class, 'store'])->name('kunjungan.store');
        Route::get('/kunjungan/{id}/edit', [KorporasiKunjunganController::class, 'edit'])->name('kunjungan.edit');
        Route::put('/kunjungan/{id}', [KorporasiKunjunganController::class, 'update'])->name('kunjungan.update');
        Route::delete('/kunjungan/{id}', [KorporasiKunjunganController::class, 'destroy'])->name('kunjungan.destroy');

        // Master Data Korporasi
        Route::get('/master', [MasterKorporasiController::class, 'index'])->name('master.index');
        Route::post('/master/status-kerjasama', [MasterKorporasiController::class, 'storeStatusKerjasama'])->name('master.status-kerjasama.store');
        Route::match(['put', 'post'], '/master/status-kerjasama/{id}', [MasterKorporasiController::class, 'updateStatusKerjasama'])->name('master.status-kerjasama.update');
        Route::delete('/master/status-kerjasama/{id}', [MasterKorporasiController::class, 'destroyStatusKerjasama'])->name('master.status-kerjasama.destroy');
        Route::post('/master/status-kunjungan', [MasterKorporasiController::class, 'storeStatusKunjungan'])->name('master.status-kunjungan.store');
        Route::match(['put', 'post'], '/master/status-kunjungan/{id}', [MasterKorporasiController::class, 'updateStatusKunjungan'])->name('master.status-kunjungan.update');
        Route::delete('/master/status-kunjungan/{id}', [MasterKorporasiController::class, 'destroyStatusKunjungan'])->name('master.status-kunjungan.destroy');
        Route::post('/master/badan-usaha', [MasterKorporasiController::class, 'storeBadanUsaha'])->name('master.badan-usaha.store');
        Route::match(['put', 'post'], '/master/badan-usaha/{id}', [MasterKorporasiController::class, 'updateBadanUsaha'])->name('master.badan-usaha.update');
        Route::post('/master/kegiatan-usaha', [MasterKorporasiController::class, 'storeKegiatanUsaha'])->name('master.kegiatan-usaha.store');
        Route::match(['put', 'post'], '/master/kegiatan-usaha/{id}', [MasterKorporasiController::class, 'updateKegiatanUsaha'])->name('master.kegiatan-usaha.update');
    });

    // ─── Admin & Super Admin routes ───────────────────────────────────────────
    Route::middleware([EnsureUserIsAdmin::class])->group(function () {

        // Sinkronisasi Kelas Pelanggan
        Route::get('/pelanggan/sinkronisasi', [SinkronisasiController::class, 'index'])->name('pelanggan.sinkronisasi');
        Route::post('/pelanggan/sinkronisasi/run', [SinkronisasiController::class, 'synchronize'])->name('pelanggan.sinkronisasi.run');
        Route::get('/pelanggan/sinkronisasi/result', [SinkronisasiController::class, 'result'])->name('pelanggan.sinkronisasi.result');
        Route::get('/pelanggan/sinkronisasi/export/{type}', [SinkronisasiController::class, 'export'])->name('pelanggan.sinkronisasi.export');

        // Pertumbuhan Kelas Pelanggan (Admin, Super Admin, Direktur)
        Route::get('/pertumbuhan-kelas', [PertumbuhanKelasController::class, 'index'])->name('pertumbuhan-kelas.index');
        Route::get('/pertumbuhan-kelas/detail', [PertumbuhanKelasController::class, 'detail'])->name('pertumbuhan-kelas.detail');
        Route::get('/pertumbuhan-kelas/export-ringkasan', [PertumbuhanKelasController::class, 'exportRingkasan'])->name('pertumbuhan-kelas.export-ringkasan');
        Route::get('/pertumbuhan-kelas/export-detail', [PertumbuhanKelasController::class, 'exportDetail'])->name('pertumbuhan-kelas.export-detail');

        // Input Data Pelanggan (Tambah Manual + Import)
        Route::get('/pelanggan/input', [PelangganController::class, 'inputPage'])->name('pelanggan.input');

        // CRUD Pelanggan
        Route::get('/pelanggan/create', [PelangganController::class, 'create'])->name('pelanggan.create');
        Route::post('/pelanggan', [PelangganController::class, 'store'])->name('pelanggan.store');
        Route::get('/pelanggan/{pelanggan}/edit', [PelangganController::class, 'edit'])->name('pelanggan.edit');
        Route::put('/pelanggan/{pelanggan}', [PelangganController::class, 'update'])->name('pelanggan.update');
        Route::delete('/pelanggan/{pelanggan}', [PelangganController::class, 'destroy'])->name('pelanggan.destroy');

        // Bulk actions
        Route::post('/pelanggan/bulk-delete', [PelangganController::class, 'bulkDelete'])->name('pelanggan.bulk-delete');
        Route::post('/pelanggan/bulk-export', [PelangganImportExportController::class, 'bulkExport'])->name('pelanggan.bulk-export');
        Route::post('/pelanggan/bulk-naik-kelas', [PelangganController::class, 'requestNaikKelas'])->name('pelanggan.bulk-naik-kelas');

        // Export Riwayat Kunjungan per Pelanggan
        Route::get('/pelanggan/{pelanggan}/export-kunjungan', [PelangganController::class, 'exportKunjungan'])->name('pelanggan.export-kunjungan');

        // API pencarian pelanggan berdasarkan PID
        Route::get('/api/pelanggan/search', [PelangganController::class, 'searchByPid'])->name('api.pelanggan.search');

        // Kunjungan – form edit (pengajuan approval, bukan direct update)
        Route::get('/kunjungan/{kunjungan}/edit', [KunjunganController::class, 'edit'])->name('kunjungan.edit');

        // Pelanggan Khusus
        Route::get('/pelanggan-khusus', [PelangganController::class, 'khusus'])->name('pelanggan.khusus.index');
        Route::get('/download-template-khusus', [ApprovalRequestController::class, 'downloadTemplateKhusus'])->name('pelanggan.download-template-khusus');

        // Update NIK
        Route::get('/pelanggan/update-nik', [PelangganNikUpdateController::class, 'index'])->name('pelanggan.update-nik.index');
        Route::post('/pelanggan/update-nik/import', [PelangganNikUpdateController::class, 'import'])->name('pelanggan.update-nik.import');
        Route::get('/pelanggan/update-nik/download-template', [PelangganNikUpdateController::class, 'downloadTemplate'])->name('pelanggan.update-nik.download-template');


        // Pengajuan approval
        Route::post('/approval/pelanggan-khusus', [ApprovalRequestController::class, 'storeSpecialCustomerRequest'])->name('approval.special.store');
        Route::post('/approval/pelanggan-khusus/import', [ApprovalRequestController::class, 'storeSpecialCustomerImportRequest'])->name('approval.special.import.store');
        Route::post('/approval/kunjungan/{kunjungan}/edit', [ApprovalRequestController::class, 'storeKunjunganEditRequest'])->name('approval.kunjungan.edit.store');
        Route::post('/approval/kunjungan/{kunjungan}/delete', [ApprovalRequestController::class, 'storeKunjunganDeleteRequest'])->name('approval.kunjungan.delete.store');
        Route::post('/approval/pelanggan/{pelanggan}/edit', [ApprovalRequestController::class, 'storePelangganEditRequest'])->name('approval.pelanggan.edit.store');
    });

    // ─── Super Admin only ─────────────────────────────────────────────────────
    Route::middleware([EnsureUserIsSuperAdmin::class])->group(function () {

        // Approval requests
        Route::get('/approval-requests', [ApprovalRequestController::class, 'index'])->name('approval.index');
        Route::get('/approval-requests/pelanggan-khusus', [ApprovalRequestController::class, 'indexPelangganKhusus'])->name('approval.pelanggan-khusus');
        Route::get('/approval-requests/kunjungan', [ApprovalRequestController::class, 'indexKunjungan'])->name('approval.kunjungan');
        Route::get('/approval-requests/pelanggan', [ApprovalRequestController::class, 'indexPelanggan'])->name('approval.pelanggan');
        Route::get('/approval-requests/naik-kelas', [ApprovalRequestController::class, 'indexNaikKelas'])->name('approval.naik-kelas');
        Route::post('/approval-requests/{id}/approve', [ApprovalRequestController::class, 'approve'])->name('approval.approve');
        Route::post('/approval-requests/{id}/reject', [ApprovalRequestController::class, 'reject'])->name('approval.reject');
        Route::post('/approval-requests/{id}/process', [ApprovalRequestController::class, 'process'])->name('approval.process');

        
    });

    // ─── IT only (Manajemen User dan Log Aktivitas) ─────────────────────────────────────────────
    Route::middleware([EnsureUserIsIT::class])->group(function () {
        Route::resource('users', \App\Http\Controllers\UserController::class);

        // Activity Log
        Route::get('/activity-log', [ActivityLogController::class, 'index'])->name('activity-log.index');
        Route::get('/activity-log/export', [ActivityLogController::class, 'export'])->name('activity-log.export');

        // Cabang management
        Route::get('/cabang', [CabangController::class, 'index'])->name('cabang.index');
        Route::post('/cabang', [CabangController::class, 'store'])->name('cabang.store');
        Route::put('/cabang/{id}', [CabangController::class, 'update'])->name('cabang.update');
        Route::delete('/cabang/{id}', [CabangController::class, 'destroy'])->name('cabang.destroy');
        
        // Password reset routes
        Route::get('/password-reset-requests', [\App\Http\Controllers\UserController::class, 'passwordResetRequests'])->name('users.password-reset-requests');
        Route::get('/users/{user}/reset-password', [\App\Http\Controllers\UserController::class, 'showResetForm'])->name('users.reset-password.form');
        Route::post('/users/{user}/reset-password', [\App\Http\Controllers\UserController::class, 'resetPassword'])->name('users.reset-password');
        Route::post('/password-reset-requests/{resetRequest}/reject', [\App\Http\Controllers\UserController::class, 'rejectPasswordResetRequest'])->name('users.password-reset.reject');

        // Import Batch Rollback (Riwayat Import)
        Route::get('/import-batches', [ImportBatchController::class, 'index'])->name('import-batch.index');
        Route::post('/import-batches/{batchId}/rollback', [ImportBatchController::class, 'rollback'])->name('import-batch.rollback');

        // Update Pemeriksaan Kunjungan (Khusus Role IT)
        Route::get('/update-pemeriksaan', [KunjunganPemeriksaanUpdateController::class, 'index'])->name('kunjungan.update-pemeriksaan.index');
        Route::get('/update-pemeriksaan/download-template', [KunjunganPemeriksaanUpdateController::class, 'downloadTemplate'])->name('kunjungan.update-pemeriksaan.template');
        Route::post('/update-pemeriksaan/import', [KunjunganPemeriksaanUpdateController::class, 'import'])->name('kunjungan.update-pemeriksaan.import');

        // Update MOU / Agreement Kunjungan (Khusus Role IT)
        Route::get('/update-mou', [KunjunganMouUpdateController::class, 'index'])->name('kunjungan.update-mou.index');
        Route::get('/update-mou/download-template', [KunjunganMouUpdateController::class, 'downloadTemplate'])->name('kunjungan.update-mou.template');
        Route::post('/update-mou/import', [KunjunganMouUpdateController::class, 'import'])->name('kunjungan.update-mou.import');

        // Update Kolom Terbaru Kunjungan (Khusus Role IT)
        Route::get('/update-kolom-terbaru', [KunjunganKolomTerbaruUpdateController::class, 'index'])->name('kunjungan.update-kolom-terbaru.index');
        Route::get('/update-kolom-terbaru/download-template', [KunjunganKolomTerbaruUpdateController::class, 'downloadTemplate'])->name('kunjungan.update-kolom-terbaru.template');
        Route::post('/update-kolom-terbaru/import', [KunjunganKolomTerbaruUpdateController::class, 'import'])->name('kunjungan.update-kolom-terbaru.import');

        // Master Markom (Khusus Role IT): Jenis Kegiatan, Jenis Promo, Voucher, Ambang Batas
        Route::get('/markom-master', [\App\Http\Controllers\MarkomMasterController::class, 'index'])->name('markom-master.index');
        Route::post('/markom-master/ambang', [\App\Http\Controllers\MarkomMasterController::class, 'updateAmbang'])->name('markom-master.ambang');
        Route::post('/markom-master/{type}', [\App\Http\Controllers\MarkomMasterController::class, 'store'])->where('type', 'jenis|jenis-promo|voucher')->name('markom-master.store');
        Route::put('/markom-master/{type}/{id}', [\App\Http\Controllers\MarkomMasterController::class, 'update'])->where('type', 'jenis|jenis-promo|voucher')->whereNumber('id')->name('markom-master.update');
        Route::delete('/markom-master/{type}/{id}', [\App\Http\Controllers\MarkomMasterController::class, 'destroy'])->where('type', 'jenis|jenis-promo|voucher')->whereNumber('id')->name('markom-master.destroy');

        // Hak Akses Management (Khusus Role IT)
        Route::get('/hak-akses', [HakAksesController::class, 'index'])->name('hak-akses.index');
        Route::put('/hak-akses', [HakAksesController::class, 'update'])->name('hak-akses.update');
        Route::post('/hak-akses/menu', [HakAksesController::class, 'storeMenu'])->name('hak-akses.menu.store');
    });
});
