@extends('layouts.main')

@section('title', 'Master Data - Pemetaan Potensi Korporasi')

@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-2">
    <div>
        <h4 class="text-primary mb-1 fw-bold">
            <i class="fas fa-database me-2"></i>Master Data Pemetaan Potensi Korporasi
        </h4>
        <p class="text-muted mb-0 small">Kelola master Status Kerjasama, Status Kunjungan, Jenis Badan Usaha, dan Jenis Kegiatan Usaha beserta pembobotan skor.</p>
    </div>
    <div class="d-flex gap-2">
        <a href="{{ route('korporasi.perusahaan.index') }}" class="btn btn-outline-primary btn-sm">
            <i class="fas fa-building me-1"></i> Data Perusahaan
        </a>
    </div>
</div>

@if(session('success'))
<div class="alert alert-success alert-dismissible fade show shadow-sm" role="alert">
    <i class="fas fa-check-circle me-1"></i> {{ session('success') }}
    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
</div>
@endif

@if(session('error'))
<div class="alert alert-danger alert-dismissible fade show shadow-sm" role="alert">
    <i class="fas fa-exclamation-triangle me-1"></i> {{ session('error') }}
    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
</div>
@endif

@if($errors->any())
<div class="alert alert-danger alert-dismissible fade show shadow-sm" role="alert">
    <div class="fw-bold mb-1"><i class="fas fa-exclamation-triangle me-1"></i> Terdapat kesalahan validasi:</div>
    <ul class="mb-0 ps-3">
        @foreach($errors->all() as $error)
            <li>{{ $error }}</li>
        @endforeach
    </ul>
    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
</div>
@endif

@php
    $currentTab = request()->get('tab', 'kerjasama');
@endphp

<div class="card border-0 shadow-sm">
    <div class="card-header bg-white p-0 border-bottom">
        <ul class="nav nav-tabs card-header-tabs m-0 px-3 pt-2" id="masterTabs" role="tablist">
            <li class="nav-item" role="presentation">
                <button class="nav-link {{ $currentTab === 'kerjasama' ? 'active fw-bold' : '' }}" id="tab-kerjasama-btn" 
                    data-bs-toggle="tab" data-bs-target="#tab-kerjasama" type="button" role="tab">
                    <i class="fas fa-handshake me-1"></i> Status Kerjasama ({{ $statusKerjasamas->count() }})
                </button>
            </li>
            <li class="nav-item" role="presentation">
                <button class="nav-link {{ $currentTab === 'kunjungan' ? 'active fw-bold' : '' }}" id="tab-kunjungan-btn" 
                    data-bs-toggle="tab" data-bs-target="#tab-kunjungan" type="button" role="tab">
                    <i class="fas fa-calendar-check me-1"></i> Status Kunjungan ({{ $statusKunjungans->count() }})
                </button>
            </li>
            <li class="nav-item" role="presentation">
                <button class="nav-link {{ $currentTab === 'badan-usaha' ? 'active fw-bold' : '' }}" id="tab-bu-btn" 
                    data-bs-toggle="tab" data-bs-target="#tab-bu" type="button" role="tab">
                    <i class="fas fa-landmark me-1"></i> Jenis Badan Usaha ({{ $jenisBadanUsahas->count() }})
                </button>
            </li>
            <li class="nav-item" role="presentation">
                <button class="nav-link {{ $currentTab === 'kegiatan-usaha' ? 'active fw-bold' : '' }}" id="tab-ku-btn" 
                    data-bs-toggle="tab" data-bs-target="#tab-ku" type="button" role="tab">
                    <i class="fas fa-industry me-1"></i> Jenis Kegiatan Usaha ({{ $jenisKegiatanUsahas->count() }})
                </button>
            </li>
        </ul>
    </div>

    <div class="card-body p-4 tab-content" id="masterTabsContent">
        {{-- TAB 1: STATUS KERJASAMA --}}
        <div class="tab-pane fade {{ $currentTab === 'kerjasama' ? 'show active' : '' }}" id="tab-kerjasama" role="tabpanel">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h6 class="fw-bold mb-0 text-dark">Master Status Kerjasama</h6>
                <button type="button" class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#modalAddKerjasama">
                    <i class="fas fa-plus me-1"></i> Tambah Status Kerjasama
                </button>
            </div>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr class="small text-uppercase text-secondary">
                            <th style="width: 50px;">No</th>
                            <th>Nama Status</th>
                            <th>Warna</th>
                            <th>Tampilan Badge</th>
                            <th class="text-center" style="width: 120px;">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($statusKerjasamas as $idx => $sk)
                        <tr>
                            <td>{{ $idx + 1 }}</td>
                            <td class="fw-semibold text-dark">{{ $sk->nama }}</td>
                            <td>
                                <span class="d-inline-flex align-items-center fw-medium text-dark small">
                                    <span class="rounded-circle d-inline-block me-1.5" style="width: 9px; height: 9px; background-color: {{ $sk->dot_color }};"></span>
                                    {{ $sk->warna_label }}
                                </span>
                            </td>
                            <td><span class="badge {{ $sk->badge_color }}">{{ $sk->nama }}</span></td>
                            <td class="text-center">
                                <button type="button" class="btn btn-outline-primary btn-sm" 
                                    onclick="openEditKerjasama({{ $sk->id }}, '{{ addslashes($sk->nama) }}', '{{ $sk->badge_color }}')">
                                    <i class="fas fa-edit"></i>
                                </button>
                                <form method="POST" action="{{ route('korporasi.master.status-kerjasama.destroy', $sk->id) }}" class="d-inline"
                                    onsubmit="return confirm('Apakah Anda yakin ingin menghapus status kerjasama ini?')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn btn-outline-danger btn-sm">
                                        <i class="fas fa-trash"></i>
                                    </button>
                                </form>
                            </td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="5" class="text-center py-4 text-muted">Belum ada status kerjasama.</td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        {{-- TAB 2: STATUS KUNJUNGAN --}}
        <div class="tab-pane fade {{ $currentTab === 'kunjungan' ? 'show active' : '' }}" id="tab-kunjungan" role="tabpanel">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h6 class="fw-bold mb-0 text-dark">Master Status Kunjungan</h6>
                <button type="button" class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#modalAddKunjungan">
                    <i class="fas fa-plus me-1"></i> Tambah Status Kunjungan
                </button>
            </div>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr class="small text-uppercase text-secondary">
                            <th style="width: 50px;">No</th>
                            <th>Nama Status</th>
                            <th>Warna</th>
                            <th>Tampilan Badge</th>
                            <th class="text-center" style="width: 120px;">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($statusKunjungans as $idx => $skj)
                        <tr>
                            <td>{{ $idx + 1 }}</td>
                            <td class="fw-semibold text-dark">{{ $skj->nama }}</td>
                            <td>
                                <span class="d-inline-flex align-items-center fw-medium text-dark small">
                                    <span class="rounded-circle d-inline-block me-1.5" style="width: 9px; height: 9px; background-color: {{ $skj->dot_color }};"></span>
                                    {{ $skj->warna_label }}
                                </span>
                            </td>
                            <td><span class="badge {{ $skj->badge_color }}">{{ $skj->nama }}</span></td>
                            <td class="text-center">
                                <button type="button" class="btn btn-outline-primary btn-sm" 
                                    onclick="openEditKunjungan({{ $skj->id }}, '{{ addslashes($skj->nama) }}', '{{ $skj->badge_color }}')">
                                    <i class="fas fa-edit"></i>
                                </button>
                                <form method="POST" action="{{ route('korporasi.master.status-kunjungan.destroy', $skj->id) }}" class="d-inline"
                                    onsubmit="return confirm('Apakah Anda yakin ingin menghapus status kunjungan ini?')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn btn-outline-danger btn-sm">
                                        <i class="fas fa-trash"></i>
                                    </button>
                                </form>
                            </td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="5" class="text-center py-4 text-muted">Belum ada status kunjungan.</td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        {{-- TAB 3: JENIS BADAN USAHA --}}
        <div class="tab-pane fade {{ $currentTab === 'badan-usaha' ? 'show active' : '' }}" id="tab-bu" role="tabpanel">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h6 class="fw-bold mb-0 text-dark">Master Jenis Badan Usaha (Bobot Skor 1 - 5)</h6>
                <button type="button" class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#modalAddBadanUsaha">
                    <i class="fas fa-plus me-1"></i> Tambah Badan Usaha
                </button>
            </div>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr class="small text-uppercase text-secondary">
                            <th style="width: 50px;">No</th>
                            <th>Nama Badan Usaha</th>
                            <th class="text-center" style="width: 150px;">Skor Bobot</th>
                            <th class="text-center" style="width: 120px;">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($jenisBadanUsahas as $idx => $bu)
                        <tr>
                            <td>{{ $idx + 1 }}</td>
                            <td class="fw-semibold text-dark">{{ $bu->nama }}</td>
                            <td class="text-center">
                                <span class="badge bg-primary fs-6 px-3 py-1">{{ $bu->score }}</span>
                            </td>
                            <td class="text-center">
                                <button type="button" class="btn btn-outline-primary btn-sm" 
                                    onclick="openEditBadanUsaha({{ $bu->id }}, '{{ addslashes($bu->nama) }}', {{ $bu->score }})">
                                    <i class="fas fa-edit"></i> Edit
                                </button>
                            </td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="4" class="text-center py-4 text-muted">Belum ada jenis badan usaha.</td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        {{-- TAB 4: JENIS KEGIATAN USAHA --}}
        <div class="tab-pane fade {{ $currentTab === 'kegiatan-usaha' ? 'show active' : '' }}" id="tab-ku" role="tabpanel">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h6 class="fw-bold mb-0 text-dark">Master Jenis Kegiatan Usaha (Bobot Skor 1 - 5)</h6>
                <button type="button" class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#modalAddKegiatanUsaha">
                    <i class="fas fa-plus me-1"></i> Tambah Kegiatan Usaha
                </button>
            </div>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr class="small text-uppercase text-secondary">
                            <th style="width: 50px;">No</th>
                            <th>Nama Kegiatan Usaha</th>
                            <th class="text-center" style="width: 150px;">Skor Bobot</th>
                            <th class="text-center" style="width: 120px;">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($jenisKegiatanUsahas as $idx => $ku)
                        <tr>
                            <td>{{ $idx + 1 }}</td>
                            <td class="fw-semibold text-dark">{{ $ku->nama }}</td>
                            <td class="text-center">
                                <span class="badge bg-primary fs-6 px-3 py-1">{{ $ku->score }}</span>
                            </td>
                            <td class="text-center">
                                <button type="button" class="btn btn-outline-primary btn-sm" 
                                    onclick="openEditKegiatanUsaha({{ $ku->id }}, '{{ addslashes($ku->nama) }}', {{ $ku->score }})">
                                    <i class="fas fa-edit"></i> Edit
                                </button>
                            </td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="4" class="text-center py-4 text-muted">Belum ada jenis kegiatan usaha.</td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

{{-- MODALS FOR STATUS KERJASAMA --}}
<div class="modal fade" id="modalAddKerjasama" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <form method="POST" action="{{ route('korporasi.master.status-kerjasama.store') }}" class="modal-content">
            @csrf
            <div class="modal-header">
                <h5 class="modal-title fw-bold">Tambah Status Kerjasama</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="mb-3">
                    <label class="form-label small fw-semibold">Nama Status</label>
                    <input type="text" name="nama" class="form-control" required placeholder="Contoh: Aktif">
                </div>
                <div class="mb-3">
                    <label class="form-label small fw-semibold">Pilihan Warna Badge</label>
                    <select name="badge_color" class="form-select" required>
                        <option value="bg-success-subtle text-success-emphasis border border-success-subtle">Hijau Soft (Teks Hijau Pekat)</option>
                        <option value="bg-primary-subtle text-primary-emphasis border border-primary-subtle">Biru Soft (Teks Biru Pekat)</option>
                        <option value="bg-warning-subtle text-warning-emphasis border border-warning-subtle">Kuning Soft (Teks Gelap)</option>
                        <option value="bg-danger-subtle text-danger-emphasis border border-danger-subtle">Merah Soft (Teks Merah Pekat)</option>
                        <option value="bg-info-subtle text-info-emphasis border border-info-subtle">Cyan Soft (Teks Cyan Pekat)</option>
                        <option value="bg-secondary-subtle text-secondary-emphasis border border-secondary-subtle">Abu-Abu Soft (Teks Abu Gelap)</option>
                    </select>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light btn-sm" data-bs-dismiss="modal">Batal</button>
                <button type="submit" class="btn btn-primary btn-sm">Simpan</button>
            </div>
        </form>
    </div>
</div>

<div class="modal fade" id="modalEditKerjasama" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <form method="POST" id="formEditKerjasama" class="modal-content">
            @csrf
            @method('PUT')
            <div class="modal-header">
                <h5 class="modal-title fw-bold">Edit Status Kerjasama</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="mb-3">
                    <label class="form-label small fw-semibold">Nama Status</label>
                    <input type="text" name="nama" id="editKerjasamaNama" class="form-control" required>
                </div>
                <div class="mb-3">
                    <label class="form-label small fw-semibold">Pilihan Warna Badge</label>
                    <select name="badge_color" id="editKerjasamaBadge" class="form-select" required>
                        <option value="bg-success-subtle text-success-emphasis border border-success-subtle">Hijau Soft (Teks Hijau Pekat)</option>
                        <option value="bg-primary-subtle text-primary-emphasis border border-primary-subtle">Biru Soft (Teks Biru Pekat)</option>
                        <option value="bg-warning-subtle text-warning-emphasis border border-warning-subtle">Kuning Soft (Teks Gelap)</option>
                        <option value="bg-danger-subtle text-danger-emphasis border border-danger-subtle">Merah Soft (Teks Merah Pekat)</option>
                        <option value="bg-info-subtle text-info-emphasis border border-info-subtle">Cyan Soft (Teks Cyan Pekat)</option>
                        <option value="bg-secondary-subtle text-secondary-emphasis border border-secondary-subtle">Abu-Abu Soft (Teks Abu Gelap)</option>
                    </select>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light btn-sm" data-bs-dismiss="modal">Batal</button>
                <button type="submit" class="btn btn-primary btn-sm">Perbarui</button>
            </div>
        </form>
    </div>
</div>

{{-- MODALS FOR STATUS KUNJUNGAN --}}
<div class="modal fade" id="modalAddKunjungan" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <form method="POST" action="{{ route('korporasi.master.status-kunjungan.store') }}" class="modal-content">
            @csrf
            <div class="modal-header">
                <h5 class="modal-title fw-bold">Tambah Status Kunjungan</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="mb-3">
                    <label class="form-label small fw-semibold">Nama Status Kunjungan</label>
                    <input type="text" name="nama" class="form-control" required placeholder="Contoh: Maintenance">
                </div>
                <div class="mb-3">
                    <label class="form-label small fw-semibold">Pilihan Warna Badge</label>
                    <select name="badge_color" class="form-select" required>
                        <option value="bg-info-subtle text-info-emphasis border border-info-subtle">Cyan Soft (Teks Cyan Pekat)</option>
                        <option value="bg-warning-subtle text-warning-emphasis border border-warning-subtle">Kuning Soft (Teks Gelap)</option>
                        <option value="bg-primary-subtle text-primary-emphasis border border-primary-subtle">Biru Soft (Teks Biru Pekat)</option>
                        <option value="bg-success-subtle text-success-emphasis border border-success-subtle">Hijau Soft (Teks Hijau Pekat)</option>
                        <option value="bg-danger-subtle text-danger-emphasis border border-danger-subtle">Merah Soft (Teks Merah Pekat)</option>
                        <option value="bg-secondary-subtle text-secondary-emphasis border border-secondary-subtle">Abu-Abu Soft (Teks Abu Gelap)</option>
                    </select>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light btn-sm" data-bs-dismiss="modal">Batal</button>
                <button type="submit" class="btn btn-primary btn-sm">Simpan</button>
            </div>
        </form>
    </div>
</div>

<div class="modal fade" id="modalEditKunjungan" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <form method="POST" id="formEditKunjungan" class="modal-content">
            @csrf
            @method('PUT')
            <div class="modal-header">
                <h5 class="modal-title fw-bold">Edit Status Kunjungan</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="mb-3">
                    <label class="form-label small fw-semibold">Nama Status Kunjungan</label>
                    <input type="text" name="nama" id="editKunjunganNama" class="form-control" required>
                </div>
                <div class="mb-3">
                    <label class="form-label small fw-semibold">Pilihan Warna Badge</label>
                    <select name="badge_color" id="editKunjunganBadge" class="form-select" required>
                        <option value="bg-info-subtle text-info-emphasis border border-info-subtle">Cyan Soft (Teks Cyan Pekat)</option>
                        <option value="bg-warning-subtle text-warning-emphasis border border-warning-subtle">Kuning Soft (Teks Gelap)</option>
                        <option value="bg-primary-subtle text-primary-emphasis border border-primary-subtle">Biru Soft (Teks Biru Pekat)</option>
                        <option value="bg-success-subtle text-success-emphasis border border-success-subtle">Hijau Soft (Teks Hijau Pekat)</option>
                        <option value="bg-danger-subtle text-danger-emphasis border border-danger-subtle">Merah Soft (Teks Merah Pekat)</option>
                        <option value="bg-secondary-subtle text-secondary-emphasis border border-secondary-subtle">Abu-Abu Soft (Teks Abu Gelap)</option>
                    </select>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light btn-sm" data-bs-dismiss="modal">Batal</button>
                <button type="submit" class="btn btn-primary btn-sm">Perbarui</button>
            </div>
        </form>
    </div>
</div>

{{-- MODALS FOR BADAN USAHA --}}
<div class="modal fade" id="modalAddBadanUsaha" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <form method="POST" action="{{ route('korporasi.master.badan-usaha.store') }}" class="modal-content">
            @csrf
            <div class="modal-header">
                <h5 class="modal-title fw-bold">Tambah Jenis Badan Usaha</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="mb-3">
                    <label class="form-label small fw-semibold">Nama Badan Usaha</label>
                    <input type="text" name="nama" class="form-control" required placeholder="Contoh: PT. (Perseroan Terbatas)">
                </div>
                <div class="mb-3">
                    <label class="form-label small fw-semibold">Skor Bobot (1 - 5)</label>
                    <select name="score" class="form-select" required>
                        <option value="1">1</option>
                        <option value="2">2</option>
                        <option value="3">3</option>
                        <option value="4">4</option>
                        <option value="5">5</option>
                    </select>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light btn-sm" data-bs-dismiss="modal">Batal</button>
                <button type="submit" class="btn btn-primary btn-sm">Simpan</button>
            </div>
        </form>
    </div>
</div>

<div class="modal fade" id="modalEditBadanUsaha" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <form method="POST" id="formEditBadanUsaha" class="modal-content">
            @csrf
            @method('PUT')
            <div class="modal-header">
                <h5 class="modal-title fw-bold">Edit Jenis Badan Usaha</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="mb-3">
                    <label class="form-label small fw-semibold">Nama Badan Usaha</label>
                    <input type="text" name="nama" id="editBUNama" class="form-control" required>
                </div>
                <div class="mb-3">
                    <label class="form-label small fw-semibold">Skor Bobot (1 - 5)</label>
                    <select name="score" id="editBUScore" class="form-select" required>
                        <option value="1">1</option>
                        <option value="2">2</option>
                        <option value="3">3</option>
                        <option value="4">4</option>
                        <option value="5">5</option>
                    </select>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light btn-sm" data-bs-dismiss="modal">Batal</button>
                <button type="submit" class="btn btn-primary btn-sm">Perbarui</button>
            </div>
        </form>
    </div>
</div>

{{-- MODALS FOR KEGIATAN USAHA --}}
<div class="modal fade" id="modalAddKegiatanUsaha" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <form method="POST" action="{{ route('korporasi.master.kegiatan-usaha.store') }}" class="modal-content">
            @csrf
            <div class="modal-header">
                <h5 class="modal-title fw-bold">Tambah Jenis Kegiatan Usaha</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="mb-3">
                    <label class="form-label small fw-semibold">Nama Kegiatan Usaha</label>
                    <input type="text" name="nama" class="form-control" required placeholder="Contoh: Industri Pengolahan">
                </div>
                <div class="mb-3">
                    <label class="form-label small fw-semibold">Skor Bobot (1 - 5)</label>
                    <select name="score" class="form-select" required>
                        <option value="1">1</option>
                        <option value="2">2</option>
                        <option value="3">3</option>
                        <option value="4">4</option>
                        <option value="5">5</option>
                    </select>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light btn-sm" data-bs-dismiss="modal">Batal</button>
                <button type="submit" class="btn btn-primary btn-sm">Simpan</button>
            </div>
        </form>
    </div>
</div>

<div class="modal fade" id="modalEditKegiatanUsaha" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <form method="POST" id="formEditKegiatanUsaha" class="modal-content">
            @csrf
            @method('PUT')
            <div class="modal-header">
                <h5 class="modal-title fw-bold">Edit Jenis Kegiatan Usaha</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="mb-3">
                    <label class="form-label small fw-semibold">Nama Kegiatan Usaha</label>
                    <input type="text" name="nama" id="editKUNama" class="form-control" required>
                </div>
                <div class="mb-3">
                    <label class="form-label small fw-semibold">Skor Bobot (1 - 5)</label>
                    <select name="score" id="editKUScore" class="form-select" required>
                        <option value="1">1</option>
                        <option value="2">2</option>
                        <option value="3">3</option>
                        <option value="4">4</option>
                        <option value="5">5</option>
                    </select>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light btn-sm" data-bs-dismiss="modal">Batal</button>
                <button type="submit" class="btn btn-primary btn-sm">Perbarui</button>
            </div>
        </form>
    </div>
</div>

<script>
function openEditKerjasama(id, nama, badge) {
    document.getElementById('formEditKerjasama').action = "{{ url('korporasi/master/status-kerjasama') }}/" + id;
    document.getElementById('editKerjasamaNama').value = nama;
    document.getElementById('editKerjasamaBadge').value = badge;
    new bootstrap.Modal(document.getElementById('modalEditKerjasama')).show();
}

function openEditKunjungan(id, nama, badge) {
    document.getElementById('formEditKunjungan').action = "{{ url('korporasi/master/status-kunjungan') }}/" + id;
    document.getElementById('editKunjunganNama').value = nama;
    document.getElementById('editKunjunganBadge').value = badge;
    new bootstrap.Modal(document.getElementById('modalEditKunjungan')).show();
}

function openEditBadanUsaha(id, nama, score) {
    document.getElementById('formEditBadanUsaha').action = "{{ url('korporasi/master/badan-usaha') }}/" + id;
    document.getElementById('editBUNama').value = nama;
    document.getElementById('editBUScore').value = score;
    new bootstrap.Modal(document.getElementById('modalEditBadanUsaha')).show();
}

function openEditKegiatanUsaha(id, nama, score) {
    document.getElementById('formEditKegiatanUsaha').action = "{{ url('korporasi/master/kegiatan-usaha') }}/" + id;
    document.getElementById('editKUNama').value = nama;
    document.getElementById('editKUScore').value = score;
    new bootstrap.Modal(document.getElementById('modalEditKegiatanUsaha')).show();
}
</script>
@endsection
