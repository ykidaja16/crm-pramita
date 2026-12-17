<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Menu;
use App\Models\Role;
use Illuminate\Support\Facades\DB;

class MenuHakAksesSeeder extends Seeder
{
    /**
     * Run the database seeds.
     * Mengisi daftar menu aplikasi dan hak akses existing 100% presisi untuk setiap role.
     */
    public function run(): void
    {
        // 1. Ambil ID Role yang ada di database
        $roleSuperAdmin = Role::where('name', 'Super Admin')->first();
        $roleAdmin      = Role::where('name', 'Admin')->first();
        $roleDirektur   = Role::where('name', 'Direktur')->first();
        $roleUser       = Role::where('name', 'User')->first();
        $roleIT         = Role::where('name', 'IT')->first();

        $roleIds = [
            'Super Admin' => $roleSuperAdmin?->id,
            'Admin'       => $roleAdmin?->id,
            'Direktur'    => $roleDirektur?->id,
            'User'        => $roleUser?->id,
            'IT'          => $roleIT?->id,
        ];

        // 2. Daftar Menu & Submenu Lengkap Beserta Hak Akses Default Existing
        $menuTree = [
            // Dashboard Utama (Semua Role)
            [
                'name'       => 'Dashboard Utama',
                'code'       => 'dashboard',
                'icon'       => 'fas fa-chart-line',
                'route_name' => 'dashboard',
                'order_no'   => 1,
                'roles'      => ['Super Admin', 'Admin', 'Direktur', 'User', 'IT'],
            ],

            // Data Pelanggan (Parent)
            [
                'name'       => 'Data Pelanggan',
                'code'       => 'pelanggan',
                'icon'       => 'fas fa-users',
                'route_name' => null,
                'order_no'   => 2,
                'roles'      => ['Super Admin', 'Admin', 'Direktur', 'User'],
                'children'   => [
                    [
                        'name'       => 'Dashboard Pelanggan',
                        'code'       => 'pelanggan.index',
                        'icon'       => 'fas fa-chart-bar',
                        'route_name' => 'pelanggan.index',
                        'order_no'   => 1,
                        'roles'      => ['Super Admin', 'Admin', 'Direktur', 'User'],
                    ],
                    [
                        'name'       => 'Input Data Pelanggan',
                        'code'       => 'pelanggan.input',
                        'icon'       => 'fas fa-file-import',
                        'route_name' => 'pelanggan.input',
                        'order_no'   => 2,
                        'roles'      => ['Super Admin', 'Admin'],
                    ],
                    [
                        'name'       => 'Pelanggan Khusus',
                        'code'       => 'pelanggan.khusus',
                        'icon'       => 'fas fa-star',
                        'route_name' => 'pelanggan.khusus.index',
                        'order_no'   => 3,
                        'roles'      => ['Super Admin', 'Admin'],
                    ],
                    [
                        'name'       => 'Update NIK',
                        'code'       => 'pelanggan.update-nik',
                        'icon'       => 'fas fa-id-card',
                        'route_name' => 'pelanggan.update-nik.index',
                        'order_no'   => 4,
                        'roles'      => ['Super Admin', 'Admin'],
                    ],
                    [
                        'name'       => 'Search by Phone',
                        'code'       => 'pelanggan.search-by-phone',
                        'icon'       => 'fas fa-phone-square-alt',
                        'route_name' => 'pelanggan.search-by-phone.index',
                        'order_no'   => 5,
                        'roles'      => ['Super Admin', 'Admin'],
                    ],
                ],
            ],

            // Laporan
            [
                'name'       => 'Laporan',
                'code'       => 'laporan',
                'icon'       => 'fas fa-file-alt',
                'route_name' => 'laporan.index',
                'order_no'   => 3,
                'roles'      => ['Super Admin', 'Admin', 'Direktur', 'User'],
            ],

            // Pertumbuhan Kelas
            [
                'name'       => 'Pertumbuhan Kelas',
                'code'       => 'pertumbuhan-kelas',
                'icon'       => 'fas fa-chart-line',
                'route_name' => 'pertumbuhan-kelas.index',
                'order_no'   => 4,
                'roles'      => ['Super Admin', 'Admin', 'Direktur'],
            ],

            // Evaluasi Event/Promo
            [
                'name'       => 'Evaluasi Event/Promo',
                'code'       => 'evaluasi-promo',
                'icon'       => 'fas fa-bullhorn',
                'route_name' => 'evaluasi-promo.index',
                'order_no'   => 5,
                'roles'      => ['Super Admin', 'Admin', 'Direktur'],
            ],

            // Evaluasi Program Markom (Voucher & Promo)
            [
                'name'       => 'Evaluasi Voucher',
                'code'       => 'evaluasi-markom',
                'icon'       => 'fas fa-ticket-alt',
                'route_name' => 'evaluasi-markom.index',
                'order_no'   => 5,
                'roles'      => ['Super Admin', 'Admin', 'Direktur'],
            ],
            [
                'name'       => 'Evaluasi Promo Markom',
                'code'       => 'evaluasi-promo-markom',
                'icon'       => 'fas fa-tags',
                'route_name' => 'evaluasi-promo-markom.index',
                'order_no'   => 5,
                'roles'      => ['Super Admin', 'Admin', 'Direktur'],
            ],

            // Analisis Data (Retention)
            [
                'name'       => 'Analisis Data',
                'code'       => 'retention',
                'icon'       => 'fas fa-recycle',
                'route_name' => 'retention.index',
                'order_no'   => 6,
                'roles'      => ['Direktur'],
            ],

            // Special Day Member (Parent)
            [
                'name'       => 'Special Day Member',
                'code'       => 'special-day',
                'icon'       => 'fas fa-birthday-cake',
                'route_name' => null,
                'order_no'   => 7,
                'roles'      => ['Super Admin', 'Admin', 'Direktur'],
                'children'   => [
                    [
                        'name'       => 'Birthday Reminder',
                        'code'       => 'special-day.birthday',
                        'icon'       => 'fas fa-birthday-cake',
                        'route_name' => 'special-day.birthday',
                        'order_no'   => 1,
                        'roles'      => ['Super Admin', 'Admin', 'Direktur'],
                    ],
                    [
                        'name'       => 'Kunjungan Terakhir',
                        'code'       => 'special-day.kunjungan-terakhir',
                        'icon'       => 'fas fa-calendar-times',
                        'route_name' => 'special-day.kunjungan-terakhir',
                        'order_no'   => 2,
                        'roles'      => ['Super Admin', 'Admin', 'Direktur'],
                    ],
                ],
            ],

            // Pemetaan Potensi Korporasi (Parent)
            [
                'name'       => 'Potensi Korporasi',
                'code'       => 'korporasi',
                'icon'       => 'fas fa-building',
                'route_name' => null,
                'order_no'   => 8,
                'roles'      => ['Super Admin', 'Admin', 'Direktur', 'User'],
                'children'   => [
                    [
                        'name'       => 'Data Perusahaan Rekanan',
                        'code'       => 'korporasi.perusahaan',
                        'icon'       => 'fas fa-city',
                        'route_name' => 'korporasi.perusahaan.index',
                        'order_no'   => 1,
                        'roles'      => ['Super Admin', 'Admin', 'Direktur', 'User'],
                    ],
                    [
                        'name'       => 'Import Excel Perusahaan',
                        'code'       => 'korporasi.import',
                        'icon'       => 'fas fa-file-excel',
                        'route_name' => 'korporasi.perusahaan.import.page',
                        'order_no'   => 2,
                        'roles'      => ['Super Admin', 'Admin', 'Direktur', 'User'],
                    ],
                    [
                        'name'       => 'Kunjungan Rekanan',
                        'code'       => 'korporasi.kunjungan',
                        'icon'       => 'fas fa-calendar-check',
                        'route_name' => 'korporasi.kunjungan.index',
                        'order_no'   => 3,
                        'roles'      => ['Super Admin', 'Admin', 'Direktur', 'User'],
                    ],
                    [
                        'name'       => 'Master Data Korporasi',
                        'code'       => 'korporasi.master',
                        'icon'       => 'fas fa-database',
                        'route_name' => 'korporasi.master.index',
                        'order_no'   => 4,
                        'roles'      => ['Super Admin', 'Admin'],
                    ],
                ],
            ],

            // Approval (Parent - Super Admin)
            [
                'name'       => 'Approval',
                'code'       => 'approval',
                'icon'       => 'fas fa-check-double',
                'route_name' => null,
                'order_no'   => 9,
                'roles'      => ['Super Admin'],
                'children'   => [
                    [
                        'name'       => 'Approval Pelanggan Khusus',
                        'code'       => 'approval.pelanggan-khusus',
                        'icon'       => 'fas fa-star',
                        'route_name' => 'approval.pelanggan-khusus',
                        'order_no'   => 1,
                        'roles'      => ['Super Admin'],
                    ],
                    [
                        'name'       => 'Approval Data Kunjungan',
                        'code'       => 'approval.kunjungan',
                        'icon'       => 'fas fa-calendar-check',
                        'route_name' => 'approval.kunjungan',
                        'order_no'   => 2,
                        'roles'      => ['Super Admin'],
                    ],
                    [
                        'name'       => 'Approval Data Pelanggan',
                        'code'       => 'approval.pelanggan',
                        'icon'       => 'fas fa-users',
                        'route_name' => 'approval.pelanggan',
                        'order_no'   => 3,
                        'roles'      => ['Super Admin'],
                    ],
                    [
                        'name'       => 'Approval Ubah Kelas',
                        'code'       => 'approval.naik-kelas',
                        'icon'       => 'fas fa-arrow-up',
                        'route_name' => 'approval.naik-kelas',
                        'order_no'   => 4,
                        'roles'      => ['Super Admin'],
                    ],
                ],
            ],

            // Menu Khusus IT (Parent)
            [
                'name'       => 'Menu Khusus IT',
                'code'       => 'menu-it',
                'icon'       => 'fas fa-laptop-code',
                'route_name' => null,
                'order_no'   => 10,
                'roles'      => ['IT'],
                'children'   => [
                    [
                        'name'       => 'Manajemen User',
                        'code'       => 'it.users',
                        'icon'       => 'fas fa-user-cog',
                        'route_name' => 'users.index',
                        'order_no'   => 1,
                        'roles'      => ['IT'],
                    ],
                    [
                        'name'       => 'Manajemen Cabang',
                        'code'       => 'it.cabang',
                        'icon'       => 'fas fa-building',
                        'route_name' => 'cabang.index',
                        'order_no'   => 2,
                        'roles'      => ['IT'],
                    ],
                    [
                        'name'       => 'Log Aktivitas',
                        'code'       => 'it.activity-log',
                        'icon'       => 'fas fa-history',
                        'route_name' => 'activity-log.index',
                        'order_no'   => 3,
                        'roles'      => ['IT'],
                    ],
                    [
                        'name'       => 'Riwayat Import',
                        'code'       => 'it.import-batch',
                        'icon'       => 'fas fa-undo-alt',
                        'route_name' => 'import-batch.index',
                        'order_no'   => 4,
                        'roles'      => ['IT'],
                    ],
                    [
                        'name'       => 'Update Pemeriksaan',
                        'code'       => 'it.update-pemeriksaan',
                        'icon'       => 'fas fa-notes-medical',
                        'route_name' => 'kunjungan.update-pemeriksaan.index',
                        'order_no'   => 5,
                        'roles'      => ['IT'],
                    ],
                    [
                        'name'       => 'Update MOU / Agreement',
                        'code'       => 'it.update-mou',
                        'icon'       => 'fas fa-file-contract',
                        'route_name' => 'kunjungan.update-mou.index',
                        'order_no'   => 6,
                        'roles'      => ['IT'],
                    ],
                    [
                        'name'       => 'Update Kolom Terbaru',
                        'code'       => 'it.update-kolom-terbaru',
                        'icon'       => 'fas fa-columns',
                        'route_name' => 'kunjungan.update-kolom-terbaru.index',
                        'order_no'   => 7,
                        'roles'      => ['IT'],
                    ],
                    [
                        'name'       => 'Hak Akses Management',
                        'code'       => 'it.hak-akses',
                        'icon'       => 'fas fa-user-shield',
                        'route_name' => 'hak-akses.index',
                        'order_no'   => 9,
                        'roles'      => ['IT'],
                    ],
                    [
                        'name'       => 'Master Markom',
                        'code'       => 'it.markom-master',
                        'icon'       => 'fas fa-tags',
                        'route_name' => 'markom-master.index',
                        'order_no'   => 10,
                        'roles'      => ['IT'],
                    ],
                ],
            ],
        ];

        // 3. Eksekusi Seeding ke Tabel `menus` dan `role_menu`
        DB::transaction(function () use ($menuTree, $roleIds) {
            foreach ($menuTree as $item) {
                $parentMenu = Menu::updateOrCreate(
                    ['code' => $item['code']],
                    [
                        'parent_id'  => null,
                        'name'       => $item['name'],
                        'icon'       => $item['icon'],
                        'route_name' => $item['route_name'],
                        'order_no'   => $item['order_no'],
                        'is_active'  => true,
                    ]
                );

                // Hubungkan role ke parent menu
                $parentRoleIds = [];
                foreach ($item['roles'] as $roleName) {
                    if (!empty($roleIds[$roleName])) {
                        $parentRoleIds[] = $roleIds[$roleName];
                    }
                }
                $parentMenu->roles()->sync($parentRoleIds);

                // Jika ada submenu anak
                if (!empty($item['children'])) {
                    foreach ($item['children'] as $child) {
                        $childMenu = Menu::updateOrCreate(
                            ['code' => $child['code']],
                            [
                                'parent_id'  => $parentMenu->id,
                                'name'       => $child['name'],
                                'icon'       => $child['icon'],
                                'route_name' => $child['route_name'],
                                'order_no'   => $child['order_no'],
                                'is_active'  => true,
                            ]
                        );

                        $childRoleIds = [];
                        foreach ($child['roles'] as $rName) {
                            if (!empty($roleIds[$rName])) {
                                $childRoleIds[] = $roleIds[$rName];
                            }
                        }
                        $childMenu->roles()->sync($childRoleIds);
                    }
                }
            }
        });
    }
}
