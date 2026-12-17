@extends('layouts.main')

@section('title', 'Pemetaan Potensi Pasar Korporasi & Riwayat Kunjungan')

@section('content')
{{-- Header Halaman & Tombol Aksi --}}
<div class="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-2">
    <div>
        <h4 class="text-primary mb-1 fw-bold">
            <i class="fas fa-calendar-check me-2"></i>Pemetaan Potensi Pasar Korporasi &amp; Kunjungan
        </h4>
        <p class="text-muted mb-0 small">
            Monitoring matriks kunjungan tahunan rekanan korporasi per bulan (Tahun {{ $tahun }}).
        </p>
    </div>
    <div class="d-flex flex-wrap gap-2">
        <a href="{{ route('korporasi.kunjungan.export', request()->all()) }}" class="btn btn-success btn-sm shadow-sm">
            <i class="fas fa-file-excel me-1"></i> Export Excel (Matriks)
        </a>
        <a href="{{ route('korporasi.perusahaan.index', ['tahun' => $tahun]) }}" class="btn btn-outline-primary btn-sm">
            <i class="fas fa-building me-1"></i> Data Perusahaan
        </a>
        <a href="{{ route('korporasi.kunjungan.create', ['tahun' => $tahun]) }}" class="btn btn-primary btn-sm shadow-sm">
            <i class="fas fa-plus me-1"></i> Catat Kunjungan Baru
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

{{-- Summary Cards --}}
<div class="row g-3 mb-4">
    <div class="col-6 col-md-4 col-xl-2">
        <div class="card border-0 shadow-sm text-center p-3 h-100" style="border-left: 4px solid #0d6efd !important;">
            <div class="text-muted small text-uppercase fw-semibold mb-1">Total Kunjungan ({{ $tahun }})</div>
            <div class="h3 mb-0 fw-bold text-primary">{{ number_format($stats['total_kunjungan'] ?? 0) }}</div>
        </div>
    </div>
    <div class="col-6 col-md-4 col-xl-2">
        <div class="card border-0 shadow-sm text-center p-3 h-100" style="border-left: 4px solid #0dcaf0 !important;">
            <div class="text-muted small text-uppercase fw-semibold mb-1">Rekanan Dikunjungi</div>
            <div class="h3 mb-0 fw-bold text-info">{{ number_format($stats['perusahaan_dikunjungi'] ?? 0) }}</div>
        </div>
    </div>
    <div class="col-6 col-md-4 col-xl-2">
        <div class="card border-0 shadow-sm text-center p-3 h-100" style="border-left: 4px solid #198754 !important;">
            <div class="text-muted small text-uppercase fw-semibold mb-1">Maintenance</div>
            <div class="h3 mb-0 fw-bold text-success">{{ number_format($stats['maintenance'] ?? 0) }}</div>
        </div>
    </div>
    <div class="col-6 col-md-4 col-xl-2">
        <div class="card border-0 shadow-sm text-center p-3 h-100" style="border-left: 4px solid #0d6efd !important;">
            <div class="text-muted small text-uppercase fw-semibold mb-1">Penawaran</div>
            <div class="h3 mb-0 fw-bold text-primary">{{ number_format($stats['penawaran'] ?? 0) }}</div>
        </div>
    </div>
    <div class="col-6 col-md-4 col-xl-2">
        <div class="card border-0 shadow-sm text-center p-3 h-100" style="border-left: 4px solid #ffc107 !important;">
            <div class="text-muted small text-uppercase fw-semibold mb-1">Follow Up</div>
            <div class="h3 mb-0 fw-bold text-warning">{{ number_format($stats['follow_up'] ?? 0) }}</div>
        </div>
    </div>
    <div class="col-6 col-md-4 col-xl-2">
        <div class="card border-0 shadow-sm text-center p-3 h-100 d-flex flex-column justify-content-center" style="border-left: 4px solid #198754 !important;">
            <a href="{{ route('korporasi.kunjungan.export', request()->all()) }}" class="btn btn-outline-success btn-sm w-100">
                <i class="fas fa-file-excel me-1"></i> Export Excel
            </a>
        </div>
    </div>
</div>

{{-- Filter Card --}}
<div class="card border-0 shadow-sm mb-4">
    <div class="card-body p-3">
        <form method="GET" action="{{ route('korporasi.kunjungan.index') }}" class="row g-2 align-items-end">
            <input type="hidden" name="view" value="{{ $viewMode }}">
            
            <div class="col-6 col-md-1">
                <label class="form-label small fw-semibold text-muted mb-1">Tahun</label>
                <select name="tahun" class="form-select form-select-sm">
                    @for($y = date('Y') + 1; $y >= 2023; $y--)
                        <option value="{{ $y }}" {{ (string)$tahun === (string)$y ? 'selected' : '' }}>{{ $y }}</option>
                    @endfor
                </select>
            </div>
            <div class="col-6 col-md-2">
                <label class="form-label small fw-semibold text-muted mb-1">Bulan</label>
                <select name="bulan" class="form-select form-select-sm">
                    <option value="">Semua Bulan (Jan - Des)</option>
                    @php
                        $namaBulan = [
                            1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
                            5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
                            9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember'
                        ];
                    @endphp
                    @foreach($namaBulan as $mNum => $mNama)
                        <option value="{{ $mNum }}" {{ (string)$bulan === (string)$mNum ? 'selected' : '' }}>
                            {{ $mNama }}
                        </option>
                    @endforeach
                </select>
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
            <div class="col-md-3">
                <label class="form-label small fw-bold text-dark mb-1">
                    Pilih / Masukkan Nama Perusahaan:
                </label>
                <input type="hidden" name="perusahaan_id_exact" id="kunjunganPerusahaanExactId" value="{{ $exactPerusahaanId ?? '' }}">
                <div class="input-group input-group-sm">
                    <span class="input-group-text bg-white text-info border-end-0">
                        <i class="fas fa-search"></i>
                    </span>
                    <input type="text" 
                           name="perusahaan_id" 
                           id="kunjunganPerusahaanInput" 
                           class="form-control border-start-0 ps-0" 
                           list="kunjunganPerusahaanDatalist" 
                           value="{{ $selectedPerusahaanNama ?? $perusahaanId }}" 
                           placeholder="Ketik atau pilih perusahaan..." 
                           autocomplete="off">
                    <button class="btn btn-outline-info dropdown-toggle" type="button" data-bs-toggle="dropdown" aria-expanded="false" title="Pilih dari daftar"></button>
                    <ul class="dropdown-menu dropdown-menu-end shadow-sm" style="max-height: 280px; overflow-y: auto; min-width: 290px;" id="kunjunganPerusahaanDropdownList">
                        <li class="p-2 border-bottom sticky-top bg-white">
                            <input type="text" class="form-control form-control-sm" placeholder="Cari dalam daftar..." oninput="filterDropdownSearch(this, 'kunjunganPerusahaanDropdownList')">
                        </li>
                        <li>
                            <a class="dropdown-item small py-1 px-3 text-secondary fst-italic" href="javascript:void(0)" onclick="selectPerusahaanKunjungan('', '')">
                                <i class="fas fa-undo me-1"></i>Semua Perusahaan (Reset)
                            </a>
                        </li>
                        <li><hr class="dropdown-divider my-1"></li>
                        @if(isset($perusahaanList) && $perusahaanList->count() > 0)
                            @foreach($perusahaanList as $p)
                                @php
                                    $alamatClean = trim(preg_replace('/\s+/', ' ', $p->alamat_perusahaan ?? ''));
                                @endphp
                                <li>
                                    <a class="dropdown-item small py-1.5 px-3" href="javascript:void(0)" onclick="selectPerusahaanKunjungan('{{ addslashes($p->nama_perusahaan) }}', '{{ $p->id }}')">
                                        <div class="d-flex justify-content-between align-items-center">
                                            <span class="fw-semibold text-truncate text-dark" style="max-width: 220px;" title="{{ $p->nama_perusahaan }}">{{ $p->nama_perusahaan }}</span>
                                            <span class="badge bg-light text-secondary border ms-1">{{ $p->kode_rekanan }}</span>
                                        </div>
                                        <div class="text-muted small text-truncate" style="max-width: 320px; font-size: 0.75rem;" title="{{ $alamatClean }}">
                                            <i class="fas fa-map-marker-alt text-secondary me-1"></i>{{ $alamatClean ?: 'Alamat belum diatur' }}
                                        </div>
                                    </a>
                                </li>
                            @endforeach
                        @else
                            <li><span class="dropdown-item text-muted small py-2">Belum ada data perusahaan</span></li>
                        @endif
                    </ul>
                    <datalist id="kunjunganPerusahaanDatalist">
                        @if(isset($perusahaanList))
                            @foreach($perusahaanList as $p)
                                @php
                                    $alamatClean = trim(preg_replace('/\s+/', ' ', $p->alamat_perusahaan ?? ''));
                                @endphp
                                <option value="{{ $p->nama_perusahaan }}">{{ $p->kode_rekanan }} - {{ $alamatClean ?: 'Alamat belum diatur' }}</option>
                            @endforeach
                        @endif
                    </datalist>
                </div>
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
            <div class="col-12 col-md-1 d-flex gap-1">
                <button type="submit" class="btn btn-primary btn-sm w-100" title="Filter">
                    <i class="fas fa-filter"></i>
                </button>
                <a href="{{ route('korporasi.kunjungan.index') }}" class="btn btn-outline-secondary btn-sm" title="Reset">
                    <i class="fas fa-undo"></i>
                </a>
            </div>
        </form>
    </div>
</div>

{{-- Main Card with Tab Switcher --}}
<div class="card border-0 shadow-sm mb-4">
    <div class="card-header bg-white pt-3 pb-0 border-bottom">
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-2">
            <div>
                <h5 class="fw-bold text-dark mb-0">
                    <i class="fas fa-chart-line text-primary me-2"></i>PEMETAAN POTENSI PASAR KORPORASI
                </h5>
                <small class="text-muted">
                    Wilayah: <strong>{{ $cabangId ? ($cabangList->firstWhere('id', $cabangId)?->nama ?? 'Cabang Terpilih') : 'Semua Wilayah' }}</strong> &bull; Tahun: <strong>{{ $tahun }}</strong>
                </small>
            </div>
            <ul class="nav nav-pills" id="viewModeTabs" role="tablist">
                <li class="nav-item">
                    <button class="nav-link btn-sm {{ $viewMode !== 'log' ? 'active' : '' }}" id="matriks-pill" data-bs-toggle="pill" data-bs-target="#matriksTabPane" type="button" role="tab">
                        <i class="fas fa-table me-1"></i> Matriks Pemetaan (Excel Style)
                    </button>
                </li>
                <li class="nav-item ms-1">
                    <button class="nav-link btn-sm {{ $viewMode === 'log' ? 'active' : '' }}" id="log-pill" data-bs-toggle="pill" data-bs-target="#logTabPane" type="button" role="tab">
                        <i class="fas fa-list me-1"></i> Log Riwayat Kunjungan
                        <span class="badge bg-light text-dark ms-1 border">{{ $kunjungans->total() }}</span>
                    </button>
                </li>
            </ul>
        </div>
    </div>

    <div class="tab-content">
        {{-- ── TAB 1: MATRIKS PEMETAAN TAHUNAN (PERSIS EXCEL) ── --}}
        <div class="tab-pane fade {{ $viewMode !== 'log' ? 'show active' : '' }}" id="matriksTabPane" role="tabpanel">
            @php
                $getSortUrl = function($col, $defaultDir = 'asc') use ($sort, $direction) {
                    $isActive = ($sort === $col);
                    $nextDir = $isActive ? ($direction === 'asc' ? 'desc' : 'asc') : $defaultDir;
                    return request()->fullUrlWithQuery(['sort' => $col, 'direction' => $nextDir]);
                };
            @endphp
            <div class="table-responsive" style="max-height: 720px; overflow-x: auto;">
                <table class="table table-bordered table-hover align-middle mb-0 table-matriks" style="min-width: 1900px;">
                    <thead class="table-light sticky-top" style="z-index: 4;">
                        {{-- Header Baris 1: Kolom Tetap Perusahaan + Nama Bulan --}}
                        <tr class="text-nowrap small text-uppercase text-secondary text-center align-middle" style="background-color: #f1f3f5;">
                            <th rowspan="2" class="sticky-col sticky-col-1 text-center" style="width: 45px;">No</th>
                            <th rowspan="2" class="sticky-col sticky-col-2 text-center" style="width: 130px;">
                                <a href="{{ $getSortUrl('kode_rekanan', 'asc') }}" class="text-decoration-none d-inline-flex align-items-center justify-content-center text-nowrap" style="color: inherit;" title="Urutkan berdasarkan Kode Rekanan">
                                    <span>Kode Rekanan</span>
                                    @if($sort === 'kode_rekanan')
                                        <i class="fas fa-sort-{{ $direction === 'asc' ? 'up text-primary' : 'down text-primary' }} ms-1"></i>
                                    @else
                                        <i class="fas fa-sort text-muted opacity-50 ms-1" style="font-size: 0.72rem;"></i>
                                    @endif
                                </a>
                            </th>
                            <th rowspan="2" class="sticky-col sticky-col-3" style="width: 250px;">
                                <a href="{{ $getSortUrl('nama_perusahaan', 'asc') }}" class="text-decoration-none d-inline-flex align-items-center text-nowrap" style="color: inherit;" title="Urutkan berdasarkan Nama Perusahaan">
                                    <span>Nama Perusahaan</span>
                                    @if($sort === 'nama_perusahaan')
                                        <i class="fas fa-sort-{{ $direction === 'asc' ? 'up text-primary' : 'down text-primary' }} ms-1"></i>
                                    @else
                                        <i class="fas fa-sort text-muted opacity-50 ms-1" style="font-size: 0.72rem;"></i>
                                    @endif
                                </a>
                            </th>
                            <th rowspan="2" style="width: 220px;">
                                <a href="{{ $getSortUrl('alamat_perusahaan', 'asc') }}" class="text-decoration-none d-inline-flex align-items-center justify-content-center text-nowrap" style="color: inherit;" title="Urutkan berdasarkan Alamat">
                                    <span>Alamat</span>
                                    @if($sort === 'alamat_perusahaan')
                                        <i class="fas fa-sort-{{ $direction === 'asc' ? 'up text-primary' : 'down text-primary' }} ms-1"></i>
                                    @else
                                        <i class="fas fa-sort text-muted opacity-50 ms-1" style="font-size: 0.72rem;"></i>
                                    @endif
                                </a>
                            </th>
                            <th rowspan="2" style="width: 170px; background-color: #fff3cd !important; color: #664d03;">
                                <a href="{{ $getSortUrl('badan_usaha', 'asc') }}" class="text-decoration-none d-inline-flex align-items-center justify-content-center text-nowrap" style="color: #664d03;" title="Urutkan berdasarkan Jenis Badan Usaha">
                                    <span>Jenis Badan Usaha</span>
                                    @if($sort === 'badan_usaha')
                                        <i class="fas fa-sort-{{ $direction === 'asc' ? 'up text-dark' : 'down text-dark' }} ms-1"></i>
                                    @else
                                        <i class="fas fa-sort opacity-50 ms-1" style="font-size: 0.72rem;"></i>
                                    @endif
                                </a>
                            </th>
                            <th rowspan="2" style="width: 180px; background-color: #fff3cd !important; color: #664d03;">
                                <a href="{{ $getSortUrl('kegiatan_usaha', 'asc') }}" class="text-decoration-none d-inline-flex align-items-center justify-content-center text-nowrap" style="color: #664d03;" title="Urutkan berdasarkan Jenis Kegiatan Usaha">
                                    <span>Jenis Kegiatan Usaha</span>
                                    @if($sort === 'kegiatan_usaha')
                                        <i class="fas fa-sort-{{ $direction === 'asc' ? 'up text-dark' : 'down text-dark' }} ms-1"></i>
                                    @else
                                        <i class="fas fa-sort opacity-50 ms-1" style="font-size: 0.72rem;"></i>
                                    @endif
                                </a>
                            </th>
                            <th rowspan="2" style="width: 80px;">
                                <a href="{{ $getSortUrl('jumlah_karyawan', 'desc') }}" class="text-decoration-none d-inline-flex align-items-center justify-content-center text-nowrap" style="color: inherit;" title="Urutkan berdasarkan Jumlah Karyawan">
                                    <span>Jumlah</span>
                                    @if($sort === 'jumlah_karyawan')
                                        <i class="fas fa-sort-{{ $direction === 'asc' ? 'up text-primary' : 'down text-primary' }} ms-1"></i>
                                    @else
                                        <i class="fas fa-sort text-muted opacity-50 ms-1" style="font-size: 0.72rem;"></i>
                                    @endif
                                </a>
                            </th>
                            <th rowspan="2" style="width: 130px;">
                                <a href="{{ $getSortUrl('omset_per_tahun', 'desc') }}" class="text-decoration-none d-inline-flex align-items-center justify-content-center text-nowrap" style="color: inherit;" title="Urutkan berdasarkan Omset Per Tahun">
                                    <span>Omset / Tahun</span>
                                    @if($sort === 'omset_per_tahun')
                                        <i class="fas fa-sort-{{ $direction === 'asc' ? 'up text-primary' : 'down text-primary' }} ms-1"></i>
                                    @else
                                        <i class="fas fa-sort text-muted opacity-50 ms-1" style="font-size: 0.72rem;"></i>
                                    @endif
                                </a>
                            </th>
                            <th rowspan="2" style="width: 85px;">
                                <a href="{{ $getSortUrl('total_score', 'desc') }}" class="text-decoration-none d-inline-flex align-items-center justify-content-center text-nowrap" style="color: inherit;" title="Urutkan berdasarkan Total Score">
                                    <span>Total Score</span>
                                    @if($sort === 'total_score')
                                        <i class="fas fa-sort-{{ $direction === 'asc' ? 'up text-primary' : 'down text-primary' }} ms-1"></i>
                                    @else
                                        <i class="fas fa-sort text-muted opacity-50 ms-1" style="font-size: 0.72rem;"></i>
                                    @endif
                                </a>
                            </th>
                            <th rowspan="2" style="width: 75px;">
                                <a href="{{ $getSortUrl('grade', 'asc') }}" class="text-decoration-none d-inline-flex align-items-center justify-content-center text-nowrap" style="color: inherit;" title="Urutkan berdasarkan Grade">
                                    <span>Grade</span>
                                    @if($sort === 'grade')
                                        <i class="fas fa-sort-{{ $direction === 'asc' ? 'up text-primary' : 'down text-primary' }} ms-1"></i>
                                    @else
                                        <i class="fas fa-sort text-muted opacity-50 ms-1" style="font-size: 0.72rem;"></i>
                                    @endif
                                </a>
                            </th>
                            <th rowspan="2" style="width: 120px;">
                                <a href="{{ $getSortUrl('status_kerjasama', 'asc') }}" class="text-decoration-none d-inline-flex align-items-center justify-content-center text-nowrap" style="color: inherit;" title="Urutkan berdasarkan Status Kerjasama">
                                    <span>Status Kerjasama</span>
                                    @if($sort === 'status_kerjasama')
                                        <i class="fas fa-sort-{{ $direction === 'asc' ? 'up text-primary' : 'down text-primary' }} ms-1"></i>
                                    @else
                                        <i class="fas fa-sort text-muted opacity-50 ms-1" style="font-size: 0.72rem;"></i>
                                    @endif
                                </a>
                            </th>

                            {{-- Kolom Bulan --}}
                            @php
                                $displayedMonths = $bulan ? [(int)$bulan => $namaBulan[(int)$bulan]] : $namaBulan;
                            @endphp
                            @foreach($displayedMonths as $mNum => $mNama)
                                <th colspan="3" class="border-start border-end fw-bold text-dark" style="background-color: #e9ecef;">
                                    {{ $mNama }} ({{ $tahun }})
                                </th>
                            @endforeach
                        </tr>

                        {{-- Header Baris 2: Sub-Kolom Bulan (Tgl Kunjungan, Status, Laporan) --}}
                        <tr class="text-nowrap small text-uppercase text-secondary text-center align-middle" style="background-color: #f8f9fa;">
                            @foreach($displayedMonths as $mNum => $mNama)
                                <th class="border-start" style="width: 110px;">Tgl Kunjungan</th>
                                <th style="width: 120px;">Status</th>
                                <th class="border-end" style="width: 200px;">Laporan</th>
                            @endforeach
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($matriksPerusahaans as $index => $row)
                        @php
                            $monthlyVisits = $row->kunjungans->groupBy(function ($k) {
                                return (int) date('n', strtotime($k->tanggal_kunjungan));
                            });
                        @endphp
                        <tr>
                            <td class="sticky-col sticky-col-1 text-center text-muted small fw-semibold">
                                {{ $matriksPerusahaans->firstItem() + $index }}
                            </td>
                            <td class="sticky-col sticky-col-2 text-center text-nowrap">
                                <a href="{{ route('korporasi.perusahaan.show', $row->id) }}" class="badge bg-light text-primary border text-decoration-none fw-bold" title="Lihat Profil">
                                    {{ $row->kode_rekanan }}
                                </a>
                            </td>
                            <td class="sticky-col sticky-col-3">
                                <a href="{{ route('korporasi.perusahaan.show', $row->id) }}" class="fw-bold text-dark text-decoration-none d-block">
                                    {{ $row->nama_perusahaan }}
                                </a>
                                <div class="mt-1 d-flex flex-wrap gap-1">
                                    @foreach($row->cabangs as $cb)
                                        <span class="badge bg-light text-secondary border small" style="font-size: 0.68rem;">
                                            <i class="fas fa-code-branch text-primary me-1"></i>{{ $cb->nama }}
                                        </span>
                                    @endforeach
                                </div>
                            </td>
                            <td class="small text-muted">
                                <div class="text-truncate" style="max-width: 220px;" title="{{ $row->alamat_perusahaan ?: '-' }}">
                                    {{ $row->alamat_perusahaan ?: '-' }}
                                </div>
                            </td>
                            <td class="small bg-light bg-opacity-25">
                                {{ $row->jenisBadanUsaha?->nama ?: '-' }}
                                <span class="badge bg-light text-secondary border ms-1">{{ $row->score_badan_usaha }}</span>
                            </td>
                            <td class="small bg-light bg-opacity-25">
                                {{ $row->jenisKegiatanUsaha?->nama ?: '-' }}
                                <span class="badge bg-light text-secondary border ms-1">{{ $row->score_kegiatan_usaha }}</span>
                            </td>
                            <td class="text-center fw-semibold small">
                                {{ number_format($row->jumlah_karyawan) }}
                            </td>
                            <td class="text-end fw-semibold small">
                                Rp {{ number_format($row->omset_per_tahun, 0, ',', '.') }}
                            </td>
                            <td class="text-center">
                                <span class="badge bg-primary px-2 py-1">
                                    {{ $row->total_score }}
                                </span>
                            </td>
                            <td class="text-center">
                                @if($row->grade === 'A')
                                    <span class="badge bg-danger px-2 py-1">Grade A</span>
                                @elseif($row->grade === 'B')
                                    <span class="badge bg-success px-2 py-1">Grade B</span>
                                @elseif($row->grade === 'C')
                                    <span class="badge bg-warning text-dark px-2 py-1">Grade C</span>
                                @else
                                    <span class="badge bg-secondary px-2 py-1">Grade D</span>
                                @endif
                            </td>
                            <td class="text-center small">
                                <span class="badge {{ $row->statusKerjasama?->badge_color ?? 'bg-secondary-subtle text-secondary-emphasis border border-secondary-subtle' }}">
                                    {{ $row->statusKerjasama?->nama ?: '-' }}
                                </span>
                            </td>

                            {{-- Kolom Bulan per Perusahaan --}}
                            @foreach($displayedMonths as $mNum => $mNama)
                                @php
                                    $mVisits = $monthlyVisits->get($mNum);
                                @endphp
                                @if($mVisits && $mVisits->count() > 0)
                                    {{-- Tgl Kunjungan --}}
                                    <td class="border-start small text-center align-top py-2">
                                        @foreach($mVisits as $v)
                                            <div class="fw-semibold text-nowrap mb-1">
                                                <i class="fas fa-calendar-day text-secondary me-1"></i>
                                                {{ \Carbon\Carbon::parse($v->tanggal_kunjungan)->format('d/m/Y') }}
                                            </div>
                                        @endforeach
                                    </td>
                                    {{-- Status --}}
                                    <td class="small text-center align-top py-2">
                                        @foreach($mVisits as $v)
                                            <div class="mb-1">
                                                <span class="badge {{ $v->statusKunjungan?->badge_color ?? 'bg-secondary-subtle text-secondary-emphasis border border-secondary-subtle' }}">
                                                    {{ $v->statusKunjungan?->nama ?: '-' }}
                                                </span>
                                            </div>
                                        @endforeach
                                    </td>
                                    {{-- Laporan / Catatan --}}
                                    <td class="border-end small align-top py-2">
                                        @foreach($mVisits as $v)
                                            <div class="border-bottom pb-1 mb-1 position-relative">
                                                <div class="text-dark" style="max-width: 220px;">
                                                    {{ $v->laporan_kunjungan ?: '-' }}
                                                </div>
                                                <div class="d-flex justify-content-between align-items-center mt-1">
                                                    <span class="text-muted" style="font-size: 0.7rem;">
                                                        <i class="fas fa-user-circle me-1"></i>{{ $v->user?->name ?? 'User' }}
                                                    </span>
                                                    <a href="{{ route('korporasi.kunjungan.edit', $v->id) }}" class="btn btn-outline-primary btn-sm py-0 px-1" style="font-size: 0.7rem;" title="Edit Kunjungan">
                                                        <i class="fas fa-edit"></i>
                                                    </a>
                                                </div>
                                            </div>
                                        @endforeach
                                    </td>
                                @else
                                    {{-- Jika belum ada kunjungan di bulan ini --}}
                                    <td class="border-start text-center text-muted small py-2 bg-light bg-opacity-10">-</td>
                                    <td class="text-center text-muted small py-2 bg-light bg-opacity-10">-</td>
                                    <td class="border-end text-center small py-2 bg-light bg-opacity-10">
                                        <a href="{{ route('korporasi.kunjungan.create', ['perusahaan_id' => $row->id, 'bulan' => $mNum, 'tahun' => $tahun]) }}" 
                                           class="btn btn-sm btn-outline-secondary py-0 px-2 opacity-50 hover-opacity-100 text-decoration-none" 
                                           title="Catat kunjungan {{ $mNama }} ke {{ $row->nama_perusahaan }}"
                                           style="font-size: 0.72rem;">
                                            <i class="fas fa-plus me-1"></i> Catat
                                        </a>
                                    </td>
                                @endif
                            @endforeach
                        </tr>
                        @empty
                        <tr>
                            <td colspan="{{ 11 + (count($displayedMonths) * 3) }}" class="text-center py-5 text-muted">
                                <i class="fas fa-building fa-3x mb-3 text-secondary opacity-50"></i>
                                <p class="mb-2 fw-semibold">Tidak ada data perusahaan yang cocok dengan filter yang dipilih.</p>
                                <a href="{{ route('korporasi.kunjungan.index') }}" class="btn btn-outline-primary btn-sm">
                                    <i class="fas fa-undo me-1"></i> Reset Filter
                                </a>
                            </td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if($matriksPerusahaans->hasPages())
            <div class="card-footer bg-white py-2 border-top d-flex justify-content-between align-items-center flex-wrap gap-2">
                <div class="small text-muted">
                    Menampilkan <strong>{{ $matriksPerusahaans->firstItem() ?? 0 }} - {{ $matriksPerusahaans->lastItem() ?? 0 }}</strong> dari <strong>{{ $matriksPerusahaans->total() }}</strong> perusahaan
                </div>
                <div class="pagination-compact">
                    {{ $matriksPerusahaans->appends(request()->query())->links('pagination::bootstrap-5') }}
                </div>
            </div>
            @endif
        </div>

        {{-- ── TAB 2: LOG RIWAYAT KUNJUNGAN (DETAIL TRANSAKSI) ── --}}
        <div class="tab-pane fade {{ $viewMode === 'log' ? 'show active' : '' }}" id="logTabPane" role="tabpanel">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr class="text-nowrap small text-uppercase text-secondary">
                            <th style="width: 50px;" class="text-center">No</th>
                            <th>Tanggal</th>
                            <th>Perusahaan Rekanan</th>
                            <th>Status Kunjungan</th>
                            <th>Petugas PIC</th>
                            <th>Laporan / Catatan Kunjungan</th>
                            <th class="text-center" style="width: 100px;">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($kunjungans as $index => $row)
                        <tr>
                            <td class="text-center text-muted small">{{ $kunjungans->firstItem() + $index }}</td>
                            <td class="text-nowrap fw-semibold small">
                                <i class="fas fa-calendar-day text-secondary me-1"></i>
                                {{ \Carbon\Carbon::parse($row->tanggal_kunjungan)->format('d M Y') }}
                            </td>
                            <td>
                                @if($row->perusahaan)
                                    <a href="{{ route('korporasi.perusahaan.show', $row->perusahaan->id) }}" class="fw-bold text-primary text-decoration-none">
                                        {{ $row->perusahaan->nama_perusahaan }}
                                    </a>
                                    <div class="small text-muted">
                                        <span class="badge bg-light text-secondary border me-1">{{ $row->perusahaan->kode_rekanan }}</span>
                                        @if($row->perusahaan->grade)
                                            <span class="badge {{ $row->perusahaan->grade === 'A' ? 'bg-danger' : ($row->perusahaan->grade === 'B' ? 'bg-success' : 'bg-warning text-dark') }}">
                                                Grade {{ $row->perusahaan->grade }}
                                            </span>
                                        @endif
                                        @if($row->cabang)
                                            <span class="badge bg-light text-dark border ms-1">
                                                <i class="fas fa-code-branch text-primary me-1"></i>{{ $row->cabang->nama }}
                                            </span>
                                        @endif
                                    </div>
                                @else
                                    <span class="text-muted">-</span>
                                @endif
                            </td>
                            <td>
                                <span class="badge {{ $row->statusKunjungan?->badge_color ?? 'bg-secondary-subtle text-secondary-emphasis border border-secondary-subtle' }}">
                                    {{ $row->statusKunjungan?->nama ?? '-' }}
                                </span>
                            </td>
                            <td class="small text-muted">
                                <i class="fas fa-user-circle me-1"></i>{{ $row->user?->name ?? 'User' }}
                            </td>
                            <td class="small">
                                @if($row->laporan_kunjungan)
                                    <div style="max-width: 350px;">{{ $row->laporan_kunjungan }}</div>
                                @else
                                    <span class="text-muted fst-italic">Tidak ada catatan</span>
                                @endif
                            </td>
                            <td class="text-center text-nowrap">
                                <div class="btn-group btn-group-sm">
                                    <a href="{{ route('korporasi.kunjungan.edit', $row->id) }}" class="btn btn-outline-primary btn-sm" title="Edit">
                                        <i class="fas fa-edit"></i>
                                    </a>
                                    <button type="button" class="btn btn-outline-danger btn-sm" title="Hapus" 
                                        onclick="confirmDeleteKunjungan({{ $row->id }})">
                                        <i class="fas fa-trash"></i>
                                    </button>
                                </div>
                            </td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="7" class="text-center py-5 text-muted">
                                <i class="fas fa-calendar-times fa-3x mb-3 text-secondary opacity-50"></i>
                                <p class="mb-2 fw-semibold">Belum ada catatan log kunjungan sesuai filter.</p>
                                <a href="{{ route('korporasi.kunjungan.create') }}" class="btn btn-primary btn-sm">
                                    <i class="fas fa-plus me-1"></i> Catat Kunjungan Baru
                                </a>
                            </td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if($kunjungans->hasPages())
            <div class="card-footer bg-white py-2 border-top d-flex justify-content-between align-items-center flex-wrap gap-2">
                <div class="small text-muted">
                    Menampilkan <strong>{{ $kunjungans->firstItem() ?? 0 }} - {{ $kunjungans->lastItem() ?? 0 }}</strong> dari <strong>{{ $kunjungans->total() }}</strong> entri log
                </div>
                <div class="pagination-compact">
                    {{ $kunjungans->appends(request()->query())->links('pagination::bootstrap-5') }}
                </div>
            </div>
            @endif
        </div>
    </div>
</div>

<style>
/* Styling Matriks Pemetaan Kunjungan */
.table-matriks th, 
.table-matriks td {
    vertical-align: middle;
    font-size: 0.8125rem;
}
.table-matriks thead th {
    border-bottom: 2px solid #dee2e6;
}
.table-matriks .sticky-col {
    position: sticky;
    background-color: #ffffff;
    box-shadow: 2px 0 5px rgba(0,0,0,0.03);
}
.table-matriks thead th.sticky-col {
    background-color: #f1f3f5 !important;
    z-index: 5;
}
.table-matriks .sticky-col-1 {
    left: 0;
    z-index: 2;
}
.table-matriks .sticky-col-2 {
    left: 45px;
    z-index: 2;
}
.table-matriks .sticky-col-3 {
    left: 175px;
    z-index: 2;
    border-right: 2px solid #dee2e6 !important;
}

/* Pagination Compact */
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

{{-- Modal Konfirmasi Hapus Kunjungan --}}
<div class="modal fade" id="deleteKunjunganModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <form method="POST" id="deleteKunjunganForm" class="modal-content">
            @csrf
            @method('DELETE')
            <div class="modal-header border-0 pb-0">
                <h5 class="modal-title fw-bold text-danger">
                    <i class="fas fa-exclamation-triangle me-2"></i>Konfirmasi Hapus Kunjungan
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body py-3">
                <p class="mb-0">Apakah Anda yakin ingin menghapus data log kunjungan ini?</p>
            </div>
            <div class="modal-footer border-0 pt-0">
                <button type="button" class="btn btn-light btn-sm" data-bs-dismiss="modal">Batal</button>
                <button type="submit" class="btn btn-danger btn-sm">
                    <i class="fas fa-trash me-1"></i> Ya, Hapus
                </button>
            </div>
        </form>
    </div>
</div>

<script>
function confirmDeleteKunjungan(id) {
    const form = document.getElementById('deleteKunjunganForm');
    form.action = "{{ url('korporasi/kunjungan') }}/" + id;
    new bootstrap.Modal(document.getElementById('deleteKunjunganModal')).show();
}

function selectPerusahaanKunjungan(name, id) {
    const input = document.getElementById('kunjunganPerusahaanInput');
    const exactInput = document.getElementById('kunjunganPerusahaanExactId');
    if (input) input.value = name;
    if (exactInput) exactInput.value = id;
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

document.addEventListener('DOMContentLoaded', function() {
    const input = document.getElementById('kunjunganPerusahaanInput');
    const exactInput = document.getElementById('kunjunganPerusahaanExactId');
    if (input && exactInput) {
        input.addEventListener('input', function() {
            exactInput.value = '';
        });
    }
});
</script>
@endsection
