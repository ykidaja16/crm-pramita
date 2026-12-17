<?php

namespace App\Http\Controllers;

use App\Models\Menu;
use App\Models\Role;
use App\Models\ActivityLog;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class HakAksesController extends Controller
{
    /**
     * Tampilkan halaman matriks Hak Akses Management.
     * Khusus role IT.
     */
    public function index()
    {
        $roles = Role::orderBy('id')->get();
        $menus = Menu::whereNull('parent_id')
            ->with(['children' => function ($q) {
                $q->orderBy('order_no');
            }])
            ->orderBy('order_no')
            ->get();

        // Ambil semua relasi role_menu ke dalam bentuk array [role_id][menu_id] => true
        $roleMenuData = DB::table('role_menu')->get();
        $matrix = [];
        foreach ($roleMenuData as $rm) {
            $matrix[$rm->role_id][$rm->menu_id] = true;
        }

        // Parent menus untuk pilihan dropdown parent pada modal Tambah Menu
        $parentMenus = Menu::whereNull('parent_id')->orderBy('name')->get();

        return view('hak-akses.index', compact('roles', 'menus', 'matrix', 'parentMenus'));
    }

    /**
     * Simpan perubahan matriks hak akses seluruh role.
     */
    public function update(Request $request)
    {
        $permissions = $request->input('permissions', []); // format: [role_id => [menu_id => 1]]
        $roles = Role::all();

        DB::transaction(function () use ($roles, $permissions) {
            foreach ($roles as $role) {
                $selectedMenuIds = [];
                if (isset($permissions[$role->id]) && is_array($permissions[$role->id])) {
                    $selectedMenuIds = array_keys($permissions[$role->id]);
                }

                // Otomatis tambahkan parent_id jika salah satu submenu anaknya dicentang
                if (!empty($selectedMenuIds)) {
                    $parentIds = Menu::whereIn('id', $selectedMenuIds)
                        ->whereNotNull('parent_id')
                        ->pluck('parent_id')
                        ->unique()
                        ->toArray();

                    $selectedMenuIds = array_unique(array_merge($selectedMenuIds, $parentIds));
                }

                // Sync pivot role_menu
                $role->menus()->sync($selectedMenuIds);
            }
        });

        ActivityLog::record(
            'update',
            'HakAkses',
            "Memperbarui matriks hak akses menu untuk seluruh role",
            Auth::id(),
            Auth::user()->username ?? 'unknown',
            Auth::user()->role?->name ?? 'IT',
            request()->ip(),
            request()->userAgent()
        );

        return redirect()->route('hak-akses.index')
            ->with('success', 'Matriks hak akses menu berhasil diperbarui dan disimpan.');
    }

    /**
     * Tambah Menu / Modul baru oleh user IT di masa depan.
     */
    public function storeMenu(Request $request)
    {
        $validated = $request->validate([
            'name'       => 'required|string|max:100',
            'code'       => 'required|string|max:100|unique:menus,code',
            'route_name' => 'nullable|string|max:150',
            'parent_id'  => 'nullable|exists:menus,id',
            'order_no'   => 'nullable|integer',
        ], [
            'name.required' => 'Nama menu wajib diisi.',
            'code.required' => 'Kode menu wajib diisi.',
            'code.unique'   => 'Kode menu sudah digunakan. Gunakan kode lain.',
        ]);

        $orderNo = $validated['order_no'] ?? 0;
        if (empty($orderNo)) {
            $maxOrder = Menu::where('parent_id', $validated['parent_id'] ?? null)->max('order_no');
            $orderNo = ($maxOrder !== null) ? $maxOrder + 1 : 1;
        }

        $menu = Menu::create([
            'parent_id'  => $validated['parent_id'] ?? null,
            'name'       => trim($validated['name']),
            'code'       => strtolower(trim($validated['code'])),
            'icon'       => empty($validated['parent_id']) ? 'fas fa-folder' : 'fas fa-circle', // Diatur otomatis oleh backend
            'route_name' => $validated['route_name'] ?? null,
            'order_no'   => $orderNo,
            'is_active'  => true,
        ]);

        // Otomatis berikan hak akses menu baru ini ke role IT
        $itRole = Role::where('name', 'IT')->first();
        if ($itRole) {
            $menu->roles()->attach($itRole->id);
            if ($menu->parent_id && !$itRole->menus()->where('menus.id', $menu->parent_id)->exists()) {
                $itRole->menus()->attach($menu->parent_id);
            }
        }

        ActivityLog::record(
            'create',
            'Menu',
            "Menambahkan menu baru ke sistem: {$menu->name} (Kode: {$menu->code})",
            Auth::id(),
            Auth::user()->username ?? 'unknown',
            Auth::user()->role?->name ?? 'IT',
            request()->ip(),
            request()->userAgent()
        );

        return redirect()->route('hak-akses.index')
            ->with('success', "Menu baru \"{$menu->name}\" berhasil ditambahkan. Silakan centang hak akses untuk role yang berhak.");
    }
}
