@extends('layouts.main')

@section('title', 'Data Perusahaan - Pemetaan Potensi Korporasi')

@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-2">
    <div>
        <h4 class="text-primary mb-1 fw-bold">
            <i class="fas fa-building me-2"></i>Pemetaan Potensi Korporasi
        </h4>
        <p class="text-muted mb-0 small">Manajemen data perusahaan rekanan, pembobotan skor 4-komponen, dan kalkulasi passing grade.</p>
    </div>
    <div class="d-flex flex-wrap gap-2">
        <a href="{{ route('korporasi.kunjungan.index', ['tahun' => $tahun]) }}" class="btn btn-outline-primary btn-sm">
            <i class="fas fa-calendar-check me-1"></i> Log Kunjungan
        </a>
        <button type="button" class="btn btn-outline-warning text-dark btn-sm shadow-sm" data-bs-toggle="modal" data-bs-target="#modalRemapping">
            <i class="fas fa-copy me-1 text-warning"></i> Remapping ke Tahun Baru
        </button>
        <a href="{{ route('korporasi.perusahaan.import.page', ['tahun' => $tahun]) }}" class="btn btn-success btn-sm shadow-sm">
            <i class="fas fa-file-excel me-1"></i> Import Excel
        </a>
        <a href="{{ route('korporasi.perusahaan.create', ['tahun' => $tahun]) }}" class="btn btn-primary btn-sm shadow-sm">
            <i class="fas fa-plus me-1"></i> Tambah Perusahaan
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
    <div class="fw-bold mb-1"><i class="fas fa-exclamation-triangle me-1"></i> Terdapat kesalahan input:</div>
    <ul class="mb-0 ps-3">
        @foreach($errors->all() as $error)
            <li>{{ $error }}</li>
        @endforeach
    </ul>
    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
</div>
@endif

{{-- Summary Cards --}}
<div class="row g-3 mb-4">
    <div class="col-6 col-md-4 col-xl-2">
        <div class="card border-0 shadow-sm text-center p-3 h-100" style="border-left: 4px solid #0d6efd !important;">
            <div class="text-muted small text-uppercase fw-semibold mb-1">Total Perusahaan ({{ $tahun }})</div>
            <div class="h3 mb-0 fw-bold text-primary">{{ number_format($stats['total'] ?? 0) }}</div>
        </div>
    </div>
    <div class="col-6 col-md-4 col-xl-2">
        <div class="card border-0 shadow-sm text-center p-3 h-100" style="border-left: 4px solid #dc3545 !important;">
            <div class="text-muted small text-uppercase fw-semibold mb-1">Grade A (Top 10%)</div>
            <div class="h3 mb-0 fw-bold text-danger">{{ number_format($stats['grade_a'] ?? 0) }}</div>
        </div>
    </div>
    <div class="col-6 col-md-4 col-xl-2">
        <div class="card border-0 shadow-sm text-center p-3 h-100" style="border-left: 4px solid #198754 !important;">
            <div class="text-muted small text-uppercase fw-semibold mb-1">Grade B (30%)</div>
            <div class="h3 mb-0 fw-bold text-success">{{ number_format($stats['grade_b'] ?? 0) }}</div>
        </div>
    </div>
    <div class="col-6 col-md-4 col-xl-2">
        <div class="card border-0 shadow-sm text-center p-3 h-100" style="border-left: 4px solid #ffc107 !important;">
            <div class="text-muted small text-uppercase fw-semibold mb-1">Grade C (40%)</div>
            <div class="h3 mb-0 fw-bold text-warning">{{ number_format($stats['grade_c'] ?? 0) }}</div>
        </div>
    </div>
    <div class="col-6 col-md-4 col-xl-2">
        <div class="card border-0 shadow-sm text-center p-3 h-100" style="border-left: 4px solid #6c757d !important;">
            <div class="text-muted small text-uppercase fw-semibold mb-1">Grade D (20%)</div>
            <div class="h3 mb-0 fw-bold text-secondary">{{ number_format($stats['grade_d'] ?? 0) }}</div>
        </div>
    </div>
    <div class="col-6 col-md-4 col-xl-2">
        <div class="card border-0 shadow-sm text-center p-3 h-100" style="border-left: 4px solid #0dcaf0 !important;">
            <div class="text-muted small text-uppercase fw-semibold mb-1">Total Omset / Thn</div>
            <div class="h5 mb-0 fw-bold text-info" title="Rp {{ number_format($stats['total_omset'] ?? 0, 0, ',', '.') }}">
                {{ \App\Models\Perusahaan::formatNominalBaku($stats['total_omset'] ?? 0) }}
            </div>
        </div>
    </div>
</div>

{{-- Filter Card --}}
<div class="card border-0 shadow-sm mb-4">
    <div class="card-body p-3">
        <form method="GET" action="{{ route('korporasi.perusahaan.index') }}" class="row g-2 align-items-end">
            <div class="col-6 col-md-1">
                <label class="form-label small fw-bold text-primary mb-1">
                    <i class="fas fa-calendar-alt me-1"></i>Tahun
                </label>
                <select name="tahun" class="form-select form-select-sm fw-bold border-primary text-primary" onchange="this.form.submit()">
                    @foreach($availableYears as $yr)
                        <option value="{{ $yr }}" {{ (int)$tahun === (int)$yr ? 'selected' : '' }}>{{ $yr }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-3">
                <label class="form-label small fw-bold text-dark mb-1">
                    Pilih / Masukkan Nama Perusahaan:
                </label>
                <div class="input-group input-group-sm">
                    <span class="input-group-text bg-white text-info border-end-0">
                        <i class="fas fa-search"></i>
                    </span>
                    <input type="text" 
                           name="search" 
                           id="perusahaanSearchInput" 
                           class="form-control border-start-0 ps-0" 
                           list="perusahaanSearchDatalist" 
                           value="{{ $search }}" 
                           placeholder="Ketik atau pilih perusahaan..." 
                           autocomplete="off">
                    <button class="btn btn-outline-info dropdown-toggle" type="button" data-bs-toggle="dropdown" aria-expanded="false" title="Pilih dari daftar"></button>
                    <ul class="dropdown-menu dropdown-menu-end shadow-sm" style="max-height: 280px; overflow-y: auto; min-width: 290px;" id="perusahaanSearchDropdownList">
                        <li class="p-2 border-bottom sticky-top bg-white">
                            <input type="text" class="form-control form-control-sm" placeholder="Cari dalam daftar..." oninput="filterDropdownSearch(this, 'perusahaanSearchDropdownList')">
                        </li>
                        <li>
                            <a class="dropdown-item small py-1 px-3 text-secondary fst-italic" href="javascript:void(0)" onclick="selectPerusahaanSearch('')">
                                <i class="fas fa-undo me-1"></i>Semua Perusahaan (Reset)
                            </a>
                        </li>
                        <li><hr class="dropdown-divider my-1"></li>
                        @if(isset($perusahaanOptions) && $perusahaanOptions->count() > 0)
                            @foreach($perusahaanOptions as $opt)
                                @php
                                    $alamatClean = trim(preg_replace('/\s+/', ' ', $opt->alamat_perusahaan ?? ''));
                                @endphp
                                <li>
                                    <a class="dropdown-item small py-1.5 px-3" href="javascript:void(0)" onclick="selectPerusahaanSearch('{{ addslashes($opt->nama_perusahaan) }}')">
                                        <div class="d-flex justify-content-between align-items-center">
                                            <span class="fw-semibold text-truncate text-dark" style="max-width: 220px;" title="{{ $opt->nama_perusahaan }}">{{ $opt->nama_perusahaan }}</span>
                                            <span class="badge bg-light text-secondary border ms-1">{{ $opt->kode_rekanan }}</span>
                                        </div>
                                        <div class="text-muted small text-truncate" style="max-width: 320px; font-size: 0.75rem;" title="{{ $alamatClean }}">
                                            <i class="fas fa-map-marker-alt text-secondary me-1"></i>{{ $alamatClean ?: 'Alamat belum diatur' }}
                                        </div>
                                    </a>
                                </li>
                            @endforeach
                        @else
                            <li><span class="dropdown-item text-muted small py-2">Belum ada data perusahaan pada tahun {{ $tahun }}</span></li>
                        @endif
                    </ul>
                    <datalist id="perusahaanSearchDatalist">
                        @if(isset($perusahaanOptions))
                            @foreach($perusahaanOptions as $opt)
                                @php
                                    $alamatClean = trim(preg_replace('/\s+/', ' ', $opt->alamat_perusahaan ?? ''));
                                @endphp
                                <option value="{{ $opt->nama_perusahaan }}">{{ $opt->kode_rekanan }} - {{ $alamatClean ?: 'Alamat belum diatur' }}</option>
                            @endforeach
                        @endif
                    </datalist>
                </div>
            </div>
            <div class="col-6 col-md-2">
                <label class="form-label small fw-semibold text-muted mb-1">Cabang</label>
                <select name="cabang_id" class="form-select form-select-sm">
                    <option value="">Semua Cabang</option>
                    @foreach($cabangList as $cb)
                        <option value="{{ $cb->id }}" {{ (string)$cabangId === (string)$cb->id ? 'selected' : '' }}>
                            {{ $cb->nama }}
                        </option>
                    @endforeach
                </select>
            </div>
            <div class="col-6 col-md-1">
                <label class="form-label small fw-semibold text-muted mb-1">Grade</label>
                <select name="grade" class="form-select form-select-sm">
                    <option value="">Semua</option>
                    <option value="A" {{ $grade === 'A' ? 'selected' : '' }}>A</option>
                    <option value="B" {{ $grade === 'B' ? 'selected' : '' }}>B</option>
                    <option value="C" {{ $grade === 'C' ? 'selected' : '' }}>C</option>
                    <option value="D" {{ $grade === 'D' ? 'selected' : '' }}>D</option>
                </select>
            </div>
            <div class="col-6 col-md-2">
                <label class="form-label small fw-semibold text-muted mb-1">Status Kerjasama</label>
                <select name="status_kerjasama_id" class="form-select form-select-sm">
                    <option value="">Semua Status</option>
                    @foreach($statusKerjasamaList as $sk)
                        <option value="{{ $sk->id }}" {{ (string)$statusKerjasamaId === (string)$sk->id ? 'selected' : '' }}>
                            {{ $sk->nama }}
                        </option>
                    @endforeach
                </select>
            </div>
            <div class="col-6 col-md-2">
                <label class="form-label small fw-semibold text-muted mb-1">Badan Usaha</label>
                <select name="jenis_badan_usaha_id" class="form-select form-select-sm">
                    <option value="">Semua Badan Usaha</option>
                    @foreach($badanUsahaList as $bu)
                        <option value="{{ $bu->id }}" {{ (string)$badanUsahaId === (string)$bu->id ? 'selected' : '' }}>
                            {{ $bu->nama }} (Skor: {{ $bu->score }})
                        </option>
                    @endforeach
                </select>
            </div>
            <div class="col-12 col-md-1 d-flex gap-1">
                <button type="submit" class="btn btn-primary btn-sm w-100" title="Terapkan Filter">
                    <i class="fas fa-filter"></i>
                </button>
                <a href="{{ route('korporasi.perusahaan.index', ['tahun' => $tahun]) }}" class="btn btn-outline-secondary btn-sm" title="Reset Filter">
                    <i class="fas fa-undo"></i>
                </a>
            </div>
        </form>
    </div>
</div>

{{-- Data Table --}}
<div class="card border-0 shadow-sm">
    <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center border-bottom">
        <h6 class="mb-0 fw-bold text-dark">
            <i class="fas fa-table me-2 text-primary"></i>Daftar Perusahaan Rekanan &bull; Tahun {{ $tahun }}
            <span class="badge bg-light text-dark ms-2 fw-normal">{{ $perusahaans->total() }} Data</span>
        </h6>
        <div class="small text-muted">
            <span class="badge bg-danger me-1">Grade A: Top 10%</span>
            <span class="badge bg-success me-1">B: 30%</span>
            <span class="badge bg-warning text-dark me-1">C: 40%</span>
            <span class="badge bg-secondary">D: 20%</span>
        </div>
    </div>
    @php
        $getSortUrl = function($col, $defaultDir = 'asc') use ($sort, $direction) {
            $isActive = ($sort === $col);
            $nextDir = $isActive ? ($direction === 'asc' ? 'desc' : 'asc') : $defaultDir;
            return request()->fullUrlWithQuery(['sort' => $col, 'direction' => $nextDir]);
        };
    @endphp
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead class="table-light">
                <tr class="text-nowrap small text-uppercase text-secondary">
                    <th style="width: 50px;" class="text-center">No</th>
                    <th>
                        <a href="{{ $getSortUrl('kode_rekanan', 'asc') }}" class="text-decoration-none text-secondary d-inline-flex align-items-center" title="Urutkan berdasarkan Kode Rekanan">
                            Kode
                            @if($sort === 'kode_rekanan')
                                <i class="fas fa-sort-{{ $direction === 'asc' ? 'up text-primary' : 'down text-primary' }} ms-1"></i>
                            @else
                                <i class="fas fa-sort text-muted opacity-50 ms-1" style="font-size: 0.72rem;"></i>
                            @endif
                        </a>
                    </th>
                    <th>
                        <a href="{{ $getSortUrl('nama_perusahaan', 'asc') }}" class="text-decoration-none text-secondary d-inline-flex align-items-center" title="Urutkan berdasarkan Nama Perusahaan">
                            Nama Perusahaan
                            @if($sort === 'nama_perusahaan')
                                <i class="fas fa-sort-{{ $direction === 'asc' ? 'up text-primary' : 'down text-primary' }} ms-1"></i>
                            @else
                                <i class="fas fa-sort text-muted opacity-50 ms-1" style="font-size: 0.72rem;"></i>
                            @endif
                        </a>
                    </th>
                    <th>
                        <a href="{{ $getSortUrl('badan_usaha', 'asc') }}" class="text-decoration-none text-secondary d-inline-flex align-items-center" title="Urutkan berdasarkan Jenis Badan Usaha">
                            Badan Usaha
                            @if($sort === 'badan_usaha')
                                <i class="fas fa-sort-{{ $direction === 'asc' ? 'up text-primary' : 'down text-primary' }} ms-1"></i>
                            @else
                                <i class="fas fa-sort text-muted opacity-50 ms-1" style="font-size: 0.72rem;"></i>
                            @endif
                        </a>
                    </th>
                    <th>
                        <a href="{{ $getSortUrl('kegiatan_usaha', 'asc') }}" class="text-decoration-none text-secondary d-inline-flex align-items-center" title="Urutkan berdasarkan Jenis Kegiatan Usaha">
                            Kegiatan Usaha
                            @if($sort === 'kegiatan_usaha')
                                <i class="fas fa-sort-{{ $direction === 'asc' ? 'up text-primary' : 'down text-primary' }} ms-1"></i>
                            @else
                                <i class="fas fa-sort text-muted opacity-50 ms-1" style="font-size: 0.72rem;"></i>
                            @endif
                        </a>
                    </th>
                    <th class="text-end">
                        <a href="{{ $getSortUrl('jumlah_karyawan', 'desc') }}" class="text-decoration-none text-secondary d-inline-flex align-items-center justify-content-end" title="Urutkan berdasarkan Jumlah Karyawan">
                            Karyawan
                            @if($sort === 'jumlah_karyawan')
                                <i class="fas fa-sort-{{ $direction === 'asc' ? 'up text-primary' : 'down text-primary' }} ms-1"></i>
                            @else
                                <i class="fas fa-sort text-muted opacity-50 ms-1" style="font-size: 0.72rem;"></i>
                            @endif
                        </a>
                    </th>
                    <th class="text-end">
                        <a href="{{ $getSortUrl('omset_per_tahun', 'desc') }}" class="text-decoration-none text-secondary d-inline-flex align-items-center justify-content-end" title="Urutkan berdasarkan Omset Per Tahun">
                            Omset / Thn
                            @if($sort === 'omset_per_tahun')
                                <i class="fas fa-sort-{{ $direction === 'asc' ? 'up text-primary' : 'down text-primary' }} ms-1"></i>
                            @else
                                <i class="fas fa-sort text-muted opacity-50 ms-1" style="font-size: 0.72rem;"></i>
                            @endif
                        </a>
                    </th>
                    <th class="text-center">
                        <a href="{{ $getSortUrl('total_score', 'desc') }}" class="text-decoration-none text-secondary d-inline-flex align-items-center justify-content-center" title="Urutkan berdasarkan Total Skor">
                            Total Skor
                            @if($sort === 'total_score')
                                <i class="fas fa-sort-{{ $direction === 'asc' ? 'up text-primary' : 'down text-primary' }} ms-1"></i>
                            @else
                                <i class="fas fa-sort text-muted opacity-50 ms-1" style="font-size: 0.72rem;"></i>
                            @endif
                        </a>
                    </th>
                    <th class="text-center">
                        <a href="{{ $getSortUrl('grade', 'asc') }}" class="text-decoration-none text-secondary d-inline-flex align-items-center justify-content-center" title="Urutkan berdasarkan Grade">
                            Grade
                            @if($sort === 'grade')
                                <i class="fas fa-sort-{{ $direction === 'asc' ? 'up text-primary' : 'down text-primary' }} ms-1"></i>
                            @else
                                <i class="fas fa-sort text-muted opacity-50 ms-1" style="font-size: 0.72rem;"></i>
                            @endif
                        </a>
                    </th>
                    <th class="text-center">
                        <a href="{{ $getSortUrl('status_kerjasama', 'asc') }}" class="text-decoration-none text-secondary d-inline-flex align-items-center justify-content-center" title="Urutkan berdasarkan Status Kerjasama">
                            Status Kerjasama
                            @if($sort === 'status_kerjasama')
                                <i class="fas fa-sort-{{ $direction === 'asc' ? 'up text-primary' : 'down text-primary' }} ms-1"></i>
                            @else
                                <i class="fas fa-sort text-muted opacity-50 ms-1" style="font-size: 0.72rem;"></i>
                            @endif
                        </a>
                    </th>
                    <th class="text-center" style="width: 110px;">Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse($perusahaans as $index => $row)
                <tr>
                    <td class="text-center text-muted small">{{ $perusahaans->firstItem() + $index }}</td>
                    <td>
                        <a href="{{ route('korporasi.perusahaan.show', $row->id) }}" class="fw-bold text-primary text-decoration-none">
                            {{ $row->kode_rekanan }}
                        </a>
                    </td>
                    <td>
                        <div class="fw-semibold text-dark">{{ $row->nama_perusahaan }}</div>
                        @if($row->alamat_perusahaan)
                            <div class="text-muted small text-truncate" style="max-width: 250px;" title="{{ $row->alamat_perusahaan }}">
                                <i class="fas fa-map-marker-alt text-secondary me-1"></i>{{ $row->alamat_perusahaan }}
                            </div>
                        @endif
                        <div class="mt-1 d-flex flex-wrap gap-1">
                            @foreach($row->cabangs as $cb)
                                <span class="badge bg-light text-dark border small" style="font-size: 0.7rem;" title="Dapat diakses oleh {{ $cb->nama }}">
                                    <i class="fas fa-code-branch text-primary me-1"></i>{{ $cb->nama }}
                                </span>
                            @endforeach
                        </div>
                    </td>
                    <td>
                        <span class="small">{{ $row->jenisBadanUsaha?->nama ?? '-' }}</span>
                        <span class="badge bg-light text-secondary border ms-1" title="Skor Badan Usaha">{{ $row->score_badan_usaha }}</span>
                    </td>
                    <td>
                        <span class="small">{{ $row->jenisKegiatanUsaha?->nama ?? '-' }}</span>
                        <span class="badge bg-light text-secondary border ms-1" title="Skor Kegiatan Usaha">{{ $row->score_kegiatan_usaha }}</span>
                    </td>
                    <td class="text-end">
                        <span class="fw-semibold">{{ number_format($row->jumlah_karyawan) }}</span>
                        <span class="badge bg-light text-secondary border ms-1" title="Skor Karyawan">{{ $row->score_karyawan }}</span>
                    </td>
                    <td class="text-end">
                        <span class="fw-semibold">Rp {{ number_format($row->omset_per_tahun, 0, ',', '.') }}</span>
                        <span class="badge bg-light text-secondary border ms-1" title="Skor Omset">{{ $row->score_omset }}</span>
                    </td>
                    <td class="text-center">
                        <span class="badge bg-primary fs-6 px-2 py-1 shadow-sm" title="Perkalian: {{ $row->score_badan_usaha }} × {{ $row->score_kegiatan_usaha }} × {{ $row->score_karyawan }} × {{ $row->score_omset }}">
                            {{ $row->total_score }}
                        </span>
                    </td>
                    <td class="text-center">
                        @if($row->grade === 'A')
                            <span class="badge bg-danger fs-6 px-2 py-1 shadow-sm">Grade A</span>
                        @elseif($row->grade === 'B')
                            <span class="badge bg-success fs-6 px-2 py-1 shadow-sm">Grade B</span>
                        @elseif($row->grade === 'C')
                            <span class="badge bg-warning text-dark fs-6 px-2 py-1 shadow-sm">Grade C</span>
                        @else
                            <span class="badge bg-secondary fs-6 px-2 py-1">Grade D</span>
                        @endif
                    </td>
                    <td class="text-center">
                        <span class="badge {{ $row->statusKerjasama?->badge_color ?? 'bg-secondary-subtle text-secondary-emphasis border border-secondary-subtle' }}">
                            {{ $row->statusKerjasama?->nama ?? '-' }}
                        </span>
                    </td>
                    <td class="text-center text-nowrap">
                        <div class="btn-group btn-group-sm">
                            <a href="{{ route('korporasi.perusahaan.show', $row->id) }}" class="btn btn-outline-info btn-sm" title="Detail & Riwayat Kunjungan">
                                <i class="fas fa-eye"></i>
                            </a>
                            <a href="{{ route('korporasi.perusahaan.edit', $row->id) }}" class="btn btn-outline-primary btn-sm" title="Edit Perusahaan">
                                <i class="fas fa-edit"></i>
                            </a>
                            <button type="button" class="btn btn-outline-danger btn-sm" title="Hapus" 
                                onclick="confirmDelete({{ $row->id }}, '{{ addslashes($row->nama_perusahaan) }}')">
                                <i class="fas fa-trash"></i>
                            </button>
                        </div>
                    </td>
                </tr>
                @empty
                <tr>
                    <td colspan="11" class="text-center py-5 text-muted">
                        <i class="fas fa-building fa-3x mb-3 text-secondary opacity-50"></i>
                        <p class="mb-3 fw-semibold">Belum ada data perusahaan rekanan.</p>
                        <div class="d-flex justify-content-center gap-2">
                            <a href="{{ route('korporasi.perusahaan.import.page') }}" class="btn btn-success btn-sm">
                                <i class="fas fa-file-excel me-1"></i> Import Data dari Excel
                            </a>
                            <a href="{{ route('korporasi.perusahaan.create') }}" class="btn btn-primary btn-sm">
                                <i class="fas fa-plus me-1"></i> Tambah Perusahaan Manual
                            </a>
                        </div>
                    </td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @if($perusahaans->hasPages())
    <div class="card-footer bg-white py-2 border-top d-flex justify-content-between align-items-center flex-wrap gap-2">
        <div class="small text-muted">
            Menampilkan <strong>{{ $perusahaans->firstItem() ?? 0 }} - {{ $perusahaans->lastItem() ?? 0 }}</strong> dari <strong>{{ $perusahaans->total() }}</strong> entri
        </div>
        <div class="pagination-compact">
            {{ $perusahaans->appends(request()->query())->links('pagination::bootstrap-5') }}
        </div>
    </div>
    @endif
</div>

<style>
.pagination-compact .pagination {
    margin-bottom: 0 !important;
    font-size: 0.8125rem;
}
.pagination-compact .page-link {
    padding: 0.25rem 0.55rem !important;
    font-size: 0.8125rem !important;
    line-height: 1.25;
}
.pagination-compact svg {
    width: 14px !important;
    height: 14px !important;
    max-width: 14px !important;
    max-height: 14px !important;
}
</style>

{{-- Modal Konfirmasi Hapus --}}
<div class="modal fade" id="deleteModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <form method="POST" id="deleteForm" class="modal-content">
            @csrf
            @method('DELETE')
            <div class="modal-header border-0 pb-0">
                <h5 class="modal-title fw-bold text-danger">
                    <i class="fas fa-exclamation-triangle me-2"></i>Konfirmasi Hapus
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body py-3">
                <p class="mb-1">Apakah Anda yakin ingin menghapus data perusahaan:</p>
                <div class="p-2 bg-light rounded fw-bold text-dark" id="deletePerusahaanName">-</div>
                <small class="text-muted d-block mt-2">
                    Setelah dihapus, skor dan passing grade seluruh perusahaan akan dihitung ulang secara otomatis.
                </small>
            </div>
            <div class="modal-footer border-0 pt-0">
                <button type="button" class="btn btn-light btn-sm" data-bs-dismiss="modal">Batal</button>
                <button type="submit" class="btn btn-danger btn-sm">
                    <i class="fas fa-trash me-1"></i> Ya, Hapus Data
                </button>
            </div>
        </form>
    </div>
</div>

{{-- Modal Remapping Tahun --}}
<div class="modal fade" id="modalRemapping" tabindex="-1" aria-labelledby="modalRemappingLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow">
            <form action="{{ route('korporasi.perusahaan.remapping') }}" method="POST" id="remappingForm" onsubmit="return confirm('Apakah Anda yakin ingin memulai proses remapping data ke tahun baru?');">
                @csrf
                <div class="modal-header bg-warning-subtle text-warning-emphasis border-0">
                    <h6 class="modal-title fw-bold" id="modalRemappingLabel">
                        <i class="fas fa-sync me-2"></i>Remapping Rekanan ke Tahun Baru
                    </h6>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body py-3">
                    <div class="alert alert-info py-2 px-3 small mb-3">
                        <i class="fas fa-info-circle me-1"></i>
                        Fitur ini menyalin data perusahaan rekanan (beserta mapping cabang pelaksana) dari tahun asal ke tahun target untuk persiapan tahun baru.
                    </div>

                    <div class="row g-2 mb-3">
                        <div class="col-6">
                            <label class="form-label small fw-semibold text-muted mb-1">Tahun Asal <span class="text-danger">*</span></label>
                            <select name="tahun_asal" id="remappingTahunAsal" class="form-select form-select-sm" required>
                                @foreach($availableYears as $yr)
                                    <option value="{{ $yr }}" {{ (int)$yr === (int)$tahun ? 'selected' : '' }}>{{ $yr }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-6">
                            <label class="form-label small fw-semibold text-muted mb-1">Tahun Tujuan <span class="text-danger">*</span></label>
                            <input type="number" name="tahun_tujuan" id="remappingTahunTujuan" class="form-control form-control-sm" value="{{ $tahun + 1 }}" min="2020" max="2099" required>
                        </div>
                    </div>

                    <div class="mb-3">
                        <label class="form-label small fw-semibold text-muted mb-1 d-block">Status Kerjasama yang Disalin</label>
                        <div class="border rounded p-2 bg-light small" style="max-height: 140px; overflow-y: auto;">
                            @foreach($statusKerjasamaList as $sk)
                                <div class="form-check mb-1">
                                    <input class="form-check-input" type="checkbox" name="status_kerjasama_ids[]" value="{{ $sk->id }}" id="remappingStatus{{ $sk->id }}" checked>
                                    <label class="form-check-label" for="remappingStatus{{ $sk->id }}">
                                        {{ $sk->nama }}
                                    </label>
                                </div>
                            @endforeach
                        </div>
                        <small class="text-muted d-block mt-1">Hapus centang status yang tidak ingin diperpanjang ke tahun baru (misal: status Lose).</small>
                    </div>

                    <div class="mb-3">
                        <label class="form-label small fw-semibold text-muted mb-1 d-block">Jika Kode Rekanan Sudah Ada di Tahun Tujuan</label>
                        <div class="form-check form-check-inline small">
                            <input class="form-check-input" type="radio" name="mode" id="modeSkip" value="skip" checked>
                            <label class="form-check-label" for="modeSkip">Lewati (Pertahankan data yang sudah ada)</label>
                        </div>
                        <div class="form-check form-check-inline small">
                            <input class="form-check-input" type="radio" name="mode" id="modeOverwrite" value="overwrite">
                            <label class="form-check-label" for="modeOverwrite">Timpa Data</label>
                        </div>
                    </div>

                    <div class="alert alert-light border small text-muted mb-0 py-2">
                        <i class="fas fa-calculator me-1 text-primary"></i>
                        Setelah proses selesai, passing grade (A, B, C, D) tahun tujuan akan dihitung ulang secara otomatis.
                    </div>
                </div>
                <div class="modal-footer border-0 pt-0">
                    <button type="button" class="btn btn-light btn-sm" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-warning btn-sm fw-semibold text-dark">
                        <i class="fas fa-sync me-1"></i> Mulai Remapping
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
function confirmDelete(id, name) {
    const form = document.getElementById('deleteForm');
    form.action = "{{ url('korporasi/perusahaan') }}/" + id;
    document.getElementById('deletePerusahaanName').textContent = name;
    new bootstrap.Modal(document.getElementById('deleteModal')).show();
}

function selectPerusahaanSearch(val) {
    const input = document.getElementById('perusahaanSearchInput');
    if (input) {
        input.value = val;
    }
}

function filterDropdownSearch(searchEl, dropdownId) {
    const filter = searchEl.value.toLowerCase();
    const dropdown = document.getElementById(dropdownId);
    if (!dropdown) return;
    const items = dropdown.querySelectorAll('li a.dropdown-item');
    items.forEach(function(item) {
        const text = item.textContent || item.innerText;
        const parentLi = item.closest('li');
        if (parentLi) {
            parentLi.style.display = text.toLowerCase().indexOf(filter) > -1 ? '' : 'none';
        }
    });
}
</script>
@endsection
