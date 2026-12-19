@extends('layouts.main')

@section('title', 'Manajemen User - Medical Lab')

@section('content')
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h3 class="text-primary mb-0">Manajemen User</h3>
        <a href="{{ route('users.create') }}" class="btn btn-primary"><i class="fas fa-user-plus"></i> Tambah User</a>
    </div>

    {{-- Notification for Password Reset Requests --}}
    @if($pendingPasswordResets > 0)
        <div class="alert alert-warning alert-dismissible fade show" role="alert">
            <i class="fas fa-exclamation-triangle me-2"></i>
            <strong>{{ $pendingPasswordResets }}</strong> permintaan reset password menunggu persetujuan.
            <a href="{{ route('users.password-reset-requests') }}" class="btn btn-sm btn-warning ms-2">
                <i class="fas fa-key"></i> Lihat Permintaan
            </a>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    @endif

    <div class="card border-0 shadow-sm mb-3">
        <div class="card-body py-3">
            <form method="GET" action="{{ route('users.index') }}" class="row g-2 align-items-end">
                <div class="col-md-3 col-lg-2">
                    <label for="filterUsername" class="form-label small fw-semibold text-muted mb-1">Username</label>
                    <input type="text"
                           name="username"
                           id="filterUsername"
                           class="form-control form-control-sm"
                           value="{{ request('username') }}"
                           placeholder="Cari username...">
                </div>

                <div class="col-md-3 col-lg-2">
                    <label for="filterRole" class="form-label small fw-semibold text-muted mb-1">Role</label>
                    <select name="role_id" id="filterRole" class="form-select form-select-sm">
                        <option value="">Semua Role</option>
                        @foreach($roles as $role)
                            <option value="{{ $role->id }}" {{ (string) request('role_id') === (string) $role->id ? 'selected' : '' }}>
                                {{ $role->name }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="col-md-2 col-lg-2">
                    <label for="filterStatus" class="form-label small fw-semibold text-muted mb-1">Status</label>
                    <select name="status" id="filterStatus" class="form-select form-select-sm">
                        <option value="">Semua Status</option>
                        <option value="aktif" {{ request('status') === 'aktif' ? 'selected' : '' }}>Aktif</option>
                        <option value="nonaktif" {{ request('status') === 'nonaktif' ? 'selected' : '' }}>Non-Aktif</option>
                    </select>
                </div>

                <div class="col-md-4 col-lg-4">
                    <label for="aksesCabangInput" class="form-label small fw-semibold text-muted mb-1">
                        Akses Cabang <span class="fw-normal text-secondary">(pakai <strong>+</strong> untuk logika DAN)</span>
                    </label>
                    <div class="input-group input-group-sm">
                        <span class="input-group-text bg-white text-primary border-end-0">
                            <i class="fas fa-search"></i>
                        </span>
                        <input type="text"
                               name="akses_cabang"
                               id="aksesCabangInput"
                               class="form-control border-start-0 ps-0"
                               list="aksesCabangDatalist"
                               value="{{ request('akses_cabang') }}"
                               placeholder="Contoh: LX + LZ..."
                               autocomplete="off">
                        <button class="btn btn-outline-primary dropdown-toggle"
                                type="button"
                                data-bs-toggle="dropdown"
                                aria-expanded="false"
                                title="Pilih cabang untuk ditambahkan"></button>
                        <ul class="dropdown-menu dropdown-menu-end shadow-sm" style="max-height: 250px; overflow-y: auto;">
                            <li><h6 class="dropdown-header">Daftar Cabang</h6></li>
                            @forelse($cabangs as $cabang)
                                <li>
                                    <button type="button"
                                            class="dropdown-item small"
                                            data-kode="{{ $cabang->kode }}"
                                            onclick="appendCabangFilter(this.dataset.kode)">
                                        <strong>{{ $cabang->kode }}</strong> - {{ $cabang->nama }}
                                    </button>
                                </li>
                            @empty
                                <li><span class="dropdown-item text-muted small">Belum ada data cabang</span></li>
                            @endforelse
                        </ul>
                        <datalist id="aksesCabangDatalist">
                            @foreach($cabangs as $cabang)
                                <option value="{{ $cabang->kode }}">{{ $cabang->nama }}</option>
                            @endforeach
                        </datalist>
                    </div>
                </div>

                <div class="col-12 col-lg-2 d-flex gap-2">
                    <button type="submit" class="btn btn-sm btn-primary flex-fill">
                        <i class="fas fa-filter me-1"></i>Filter
                    </button>
                    @if(request()->hasAny(['username', 'role_id', 'status', 'akses_cabang']))
                        <a href="{{ route('users.index') }}" class="btn btn-sm btn-outline-secondary" title="Reset Filter">
                            <i class="fas fa-undo"></i>
                        </a>
                    @endif
                </div>
            </form>
        </div>
    </div>

    <div class="card border-0 shadow-sm">
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover table-striped mb-0">
                    <thead class="table-light">
                        <tr>
                            <th class="ps-4">Nama</th>
                            <th>Username</th>
                            <th>Email</th>
                            <th>Role</th>
                            <th>Akses Cabang</th>
                            <th>Status</th>
                            <th class="text-center">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($users as $user)
                            <tr>
                                <td class="ps-4 fw-bold">{{ $user->name }}</td>
                                <td>{{ $user->username }}</td>
                                <td>{{ $user->email }}</td>
                                <td><span class="badge bg-info text-dark">{{ $user->role?->name ?? '-' }}</span></td>
                                <td>
                                    @if($user->role?->name === 'IT')
                                        <span class="badge bg-secondary">Semua (IT)</span>
                                    @elseif($user->cabangs->isEmpty())
                                        <span class="text-muted small">-</span>
                                    @else
                                        <div class="d-flex flex-wrap gap-1">
                                            @foreach($user->cabangs as $cabang)
                                                <span class="badge bg-primary bg-opacity-10 text-primary border border-primary" style="font-size:0.7rem;">
                                                    {{ $cabang->kode }}
                                                </span>
                                            @endforeach
                                        </div>
                                    @endif
                                </td>
                                <td>
                                    @if($user->is_active)
                                        <span class="badge bg-success">Aktif</span>
                                    @else
                                        <span class="badge bg-danger">Non-Aktif</span>
                                    @endif
                                </td>
                                <td class="text-center">
                                    <a href="{{ route('users.edit', $user->id) }}" class="btn btn-sm btn-warning text-white me-1"><i class="fas fa-edit"></i></a>

                                    @if($user->id !== auth()->id())
                                        <form action="{{ route('users.destroy', $user->id) }}" method="POST" class="d-inline" onsubmit="return confirm('Yakin ingin menghapus user ini?')">
                                            @csrf
                                            @method('DELETE')
                                            <button class="btn btn-sm btn-danger"><i class="fas fa-trash"></i></button>
                                        </form>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="text-center py-4">Tidak ada data user.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <!-- Pagination -->
            <div class="d-flex justify-content-between align-items-center p-3 border-top bg-light small">
                <div class="text-muted">
                    Menampilkan <strong>{{ $users->firstItem() ?? 0 }} - {{ $users->lastItem() ?? 0 }}</strong> dari <strong>{{ $users->total() }}</strong> data
                </div>
                <div>
                    {{ $users->links('pagination::bootstrap-5') }}
                </div>
            </div>

        </div>
    </div>

    <script>
        function appendCabangFilter(kode) {
            const input = document.getElementById('aksesCabangInput');
            if (!input || !kode) return;

            const current = input.value.trim();
            if (!current) {
                input.value = kode;
                input.focus();
                return;
            }

            const parts = current.split('+').map(function (item) {
                return item.trim().toUpperCase();
            }).filter(Boolean);

            if (!parts.includes(kode.toUpperCase())) {
                parts.push(kode);
            }

            input.value = parts.join(' + ');
            input.focus();
        }
    </script>
@endsection
