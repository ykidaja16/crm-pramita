@extends('layouts.main')

@section('title', 'Hak Akses Management - IT Only')

@section('content')
<div class="container-fluid px-4 py-3">
    <!-- Header -->
    <div class="d-flex flex-column flex-md-row justify-content-between align-items-start align-items-md-center mb-4 gap-3">
        <div>
            <h4 class="mb-1 text-primary fw-bold">
                <i class="fas fa-user-shield me-2"></i>Hak Akses Management
            </h4>
            <p class="text-muted small mb-0">
                Kelola hak akses menu dan fitur aplikasi untuk masing-masing role secara dinamis (Khusus Role IT).
            </p>
        </div>
        <div class="d-flex gap-2">
            <button type="button" class="btn btn-outline-primary shadow-sm" data-bs-toggle="modal" data-bs-target="#modalTambahMenu">
                <i class="fas fa-plus-circle me-1"></i> Tambah Menu Baru
            </button>
            <button type="button" class="btn btn-primary shadow-sm" onclick="document.getElementById('formHakAkses').submit();">
                <i class="fas fa-save me-1"></i> Simpan Hak Akses
            </button>
        </div>
    </div>

    <!-- Alert Notifikasi -->
    @if(session('success'))
        <div class="alert alert-success alert-dismissible fade show shadow-sm border-0" role="alert">
            <i class="fas fa-check-circle me-2"></i>{{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    @endif

    @if(isset($errors) && $errors->any())
        <div class="alert alert-danger alert-dismissible fade show shadow-sm border-0" role="alert">
            <div class="fw-semibold mb-1"><i class="fas fa-exclamation-triangle me-2"></i>Terdapat kesalahan:</div>
            <ul class="mb-0 ps-3">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    @endif

    <!-- Card Matriks Hak Akses -->
    <div class="card border-0 shadow-sm mb-4">
        <div class="card-header bg-white py-3 border-bottom d-flex justify-content-between align-items-center">
            <div class="fw-semibold text-dark">
                <i class="fas fa-th-list me-2 text-primary"></i>Matriks Hak Akses Menu per Role
            </div>
            <div class="text-muted small">
                <span class="badge bg-info bg-opacity-10 text-info border border-info border-opacity-25 me-2">
                    <i class="fas fa-info-circle me-1"></i>Centang menu yang ingin diberikan akses ke masing-masing role
                </span>
            </div>
        </div>
        <div class="card-body p-0">
            <form id="formHakAkses" action="{{ route('hak-akses.update') }}" method="POST">
                @csrf
                @method('PUT')

                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead class="table-light text-secondary">
                            <tr>
                                <th style="min-width: 320px; width: 40%;">Menu & Fitur Aplikasi</th>
                                @foreach($roles as $role)
                                <th class="text-center" style="min-width: 140px;">
                                    <div class="fw-bold text-dark mb-1">{{ $role->name }}</div>
                                    <div class="btn-group btn-group-sm" role="group">
                                        <button type="button"
                                                class="btn btn-link btn-sm text-primary p-0 text-decoration-none small me-2"
                                                onclick="toggleAllRole('{{ $role->id }}', true)">
                                            Semua
                                        </button>
                                        <span class="text-muted small">|</span>
                                        <button type="button"
                                                class="btn btn-link btn-sm text-secondary p-0 text-decoration-none small ms-2"
                                                onclick="toggleAllRole('{{ $role->id }}', false)">
                                            Kosong
                                        </button>
                                    </div>
                                </th>
                                @endforeach
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($menus as $parent)
                            <!-- Baris Parent Menu -->
                            <tr class="table-light fw-bold border-top border-2">
                                <td class="py-3">
                                    <div class="d-flex align-items-center">
                                        <span class="badge bg-primary bg-opacity-10 text-primary border border-primary border-opacity-25 p-2 me-2 rounded">
                                            <i class="{{ $parent->icon ?? 'fas fa-folder' }} fa-fw"></i>
                                        </span>
                                        <div>
                                            <span class="text-dark fs-6">{{ $parent->name }}</span>
                                            <span class="badge bg-light text-secondary border ms-1 small fw-normal">{{ $parent->code }}</span>
                                        </div>
                                    </div>
                                </td>
                                @foreach($roles as $role)
                                <td class="text-center">
                                    <div class="form-check d-flex justify-content-center m-0">
                                        <input class="form-check-input role-col-{{ $role->id }} parent-chk-{{ $parent->id }}-{{ $role->id }}"
                                               type="checkbox"
                                               name="permissions[{{ $role->id }}][{{ $parent->id }}]"
                                               value="1"
                                               {{ isset($matrix[$role->id][$parent->id]) ? 'checked' : '' }}
                                               onchange="onParentToggle('{{ $parent->id }}', '{{ $role->id }}', this.checked)">
                                    </div>
                                </td>
                                @endforeach
                            </tr>

                            <!-- Submenu Anak -->
                            @if($parent->children->isNotEmpty())
                                @foreach($parent->children as $child)
                                <tr>
                                    <td class="ps-5 py-2">
                                        <div class="d-flex align-items-center">
                                            <span class="text-muted me-2">↳</span>
                                            <span class="badge bg-secondary bg-opacity-10 text-secondary me-2 p-1 rounded">
                                                <i class="{{ $child->icon ?? 'fas fa-circle' }} fa-fw"></i>
                                            </span>
                                            <span class="fw-medium text-dark">{{ $child->name }}</span>
                                            <span class="badge bg-light text-muted border ms-2 small fw-normal">{{ $child->code }}</span>
                                        </div>
                                    </td>
                                    @foreach($roles as $role)
                                    <td class="text-center">
                                        <div class="form-check d-flex justify-content-center m-0">
                                            <input class="form-check-input role-col-{{ $role->id }} child-of-{{ $parent->id }}-{{ $role->id }}"
                                                   type="checkbox"
                                                   name="permissions[{{ $role->id }}][{{ $child->id }}]"
                                                   value="1"
                                                   {{ isset($matrix[$role->id][$child->id]) ? 'checked' : '' }}
                                                   onchange="onChildToggle('{{ $parent->id }}', '{{ $role->id }}')">
                                        </div>
                                    </td>
                                    @endforeach
                                </tr>
                                @endforeach
                            @endif

                            @endforeach
                        </tbody>
                    </table>
                </div>

                <div class="card-footer bg-white p-3 border-top d-flex justify-content-between align-items-center">
                    <span class="text-muted small">
                        <i class="fas fa-check-double me-1 text-success"></i>Perubahan hak akses akan langsung aktif setelah tombol Simpan diklik.
                    </span>
                    <button type="submit" class="btn btn-primary px-4 shadow-sm">
                        <i class="fas fa-save me-1"></i> Simpan Hak Akses
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Modal Tambah Menu Baru -->
<div class="modal fade" id="modalTambahMenu" tabindex="-1" aria-labelledby="modalTambahMenuLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow">
            <div class="modal-header bg-primary text-white">
                <h5 class="modal-header-title mb-0 fs-6" id="modalTambahMenuLabel">
                    <i class="fas fa-plus-circle me-2"></i>Tambah Menu / Modul Baru
                </h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form action="{{ route('hak-akses.menu.store') }}" method="POST">
                @csrf
                <div class="modal-body p-4">
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Nama Menu <span class="text-danger">*</span></label>
                        <input type="text" name="name" class="form-control" placeholder="Contoh: Integrasi BPJS" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Kode Menu Unik <span class="text-danger">*</span></label>
                        <input type="text" name="code" class="form-control" placeholder="Contoh: integrasi.bpjs" required>
                        <div class="form-text small text-muted">Huruf kecil, gunakan titik untuk pemisah (contoh: <code>modul.fitur</code>).</div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Parent Menu</label>
                        <select name="parent_id" class="form-select">
                            <option value="">-- Menu Utama (Tanpa Parent) --</option>
                            @foreach($parentMenus as $pm)
                                <option value="{{ $pm->id }}">{{ $pm->name }} ({{ $pm->code }})</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Nama Route</label>
                        <input type="text" name="route_name" class="form-control" placeholder="Contoh: bpjs.index">
                        <div class="form-text small text-muted">Dikosongkan jika menu ini adalah kategori induk dengan dropdown submenu.</div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold">No Urutan (Order)</label>
                        <input type="number" name="order_no" class="form-control" placeholder="Otomatis di akhir" min="1">
                    </div>
                </div>
                <div class="modal-footer bg-light border-0">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-primary px-4">
                        <i class="fas fa-save me-1"></i> Simpan Menu
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
// Toggle semua checkbox dalam satu kolom role
function toggleAllRole(roleId, isChecked) {
    var inputs = document.querySelectorAll('.role-col-' + roleId);
    inputs.forEach(function (inp) {
        inp.checked = isChecked;
    });
}

// Saat parent dicentang / diuncheck
function onParentToggle(parentId, roleId, isChecked) {
    // Jika parent di-uncheck, uncheck juga semua child di kolom role ini
    if (!isChecked) {
        var children = document.querySelectorAll('.child-of-' + parentId + '-' + roleId);
        children.forEach(function (ch) {
            ch.checked = false;
        });
    }
}

// Saat child dicentang, otomatis centang parent-nya
function onChildToggle(parentId, roleId) {
    var parent = document.querySelector('.parent-chk-' + parentId + '-' + roleId);
    if (!parent) return;

    var children = document.querySelectorAll('.child-of-' + parentId + '-' + roleId);
    var hasChecked = false;
    children.forEach(function (ch) {
        if (ch.checked) hasChecked = true;
    });

    if (hasChecked) {
        parent.checked = true;
    }
}
</script>

@endsection

@section('scripts')
<script>
// Fallback ready scripts
document.addEventListener('DOMContentLoaded', function () {
    // Siap digunakan
});
</script>
@endsection
