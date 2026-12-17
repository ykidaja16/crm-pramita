@extends('layouts.main')

@section('title', 'Detail Perusahaan: ' . $perusahaan->nama_perusahaan . ' - Pemetaan Potensi Korporasi')

@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-2">
    <div class="d-flex align-items-center gap-2">
        <a href="{{ route('korporasi.perusahaan.index') }}" class="btn btn-outline-secondary btn-sm">
            <i class="fas fa-arrow-left me-1"></i> Kembali
        </a>
        <div>
            <div class="d-flex align-items-center gap-2">
                <h4 class="text-primary mb-0 fw-bold">{{ $perusahaan->nama_perusahaan }}</h4>
                <span class="badge bg-secondary">{{ $perusahaan->kode_rekanan }}</span>
                @if($perusahaan->grade === 'A')
                    <span class="badge bg-danger fs-6 px-2 py-1 shadow-sm">Grade A</span>
                @elseif($perusahaan->grade === 'B')
                    <span class="badge bg-success fs-6 px-2 py-1 shadow-sm">Grade B</span>
                @elseif($perusahaan->grade === 'C')
                    <span class="badge bg-warning text-dark fs-6 px-2 py-1 shadow-sm">Grade C</span>
                @else
                    <span class="badge bg-secondary fs-6 px-2 py-1">Grade D</span>
                @endif
                <span class="badge {{ $perusahaan->statusKerjasama?->badge_color ?? 'bg-secondary-subtle text-secondary-emphasis border border-secondary-subtle' }}">
                    {{ $perusahaan->statusKerjasama?->nama ?? '-' }}
                </span>
            </div>
            <p class="text-muted small mb-0 mt-1">Detail profil penilaian potensi korporasi dan riwayat kunjungan rekanan.</p>
        </div>
    </div>
    <div class="d-flex gap-2">
        <a href="{{ route('korporasi.kunjungan.create', ['perusahaan_id' => $perusahaan->id]) }}" class="btn btn-success btn-sm shadow-sm">
            <i class="fas fa-calendar-plus me-1"></i> + Catat Kunjungan
        </a>
        <a href="{{ route('korporasi.perusahaan.edit', $perusahaan->id) }}" class="btn btn-outline-primary btn-sm">
            <i class="fas fa-edit me-1"></i> Edit Data
        </a>
    </div>
</div>

@if(session('success'))
<div class="alert alert-success alert-dismissible fade show shadow-sm" role="alert">
    <i class="fas fa-check-circle me-1"></i> {{ session('success') }}
    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
</div>
@endif

<div class="row g-4 mb-4">
    {{-- Profil & Penilaian --}}
    <div class="col-lg-5">
        <div class="card border-0 shadow-sm mb-4">
            <div class="card-header bg-white py-3 border-bottom">
                <h6 class="mb-0 fw-bold text-dark">
                    <i class="fas fa-award me-2 text-primary"></i>Rincian 4 Komponen Skor
                </h6>
            </div>
            <div class="card-body p-4">
                <div class="text-center p-3 bg-light rounded-3 mb-4 border">
                    <div class="text-muted small text-uppercase fw-semibold mb-1">Total Score (Perkalian 4-Komponen)</div>
                    <div class="h1 mb-0 fw-bold text-primary">{{ $perusahaan->total_score }}</div>
                    <div class="small text-muted mt-1">
                        {{ $perusahaan->score_badan_usaha }} &times; {{ $perusahaan->score_kegiatan_usaha }} &times; {{ $perusahaan->score_karyawan }} &times; {{ $perusahaan->score_omset }}
                    </div>
                </div>

                <div class="list-group list-group-flush">
                    <div class="list-group-item px-0 d-flex justify-content-between align-items-center">
                        <div>
                            <div class="fw-semibold small text-dark">1. Jenis Badan Usaha</div>
                            <small class="text-muted">{{ $perusahaan->jenisBadanUsaha?->nama ?? '-' }}</small>
                        </div>
                        <span class="badge bg-primary rounded-pill fs-6 px-3 py-1">
                            Skor: {{ $perusahaan->score_badan_usaha }}
                        </span>
                    </div>

                    <div class="list-group-item px-0 d-flex justify-content-between align-items-center">
                        <div>
                            <div class="fw-semibold small text-dark">2. Jenis Kegiatan Usaha</div>
                            <small class="text-muted">{{ $perusahaan->jenisKegiatanUsaha?->nama ?? '-' }}</small>
                        </div>
                        <span class="badge bg-primary rounded-pill fs-6 px-3 py-1">
                            Skor: {{ $perusahaan->score_kegiatan_usaha }}
                        </span>
                    </div>

                    <div class="list-group-item px-0 d-flex justify-content-between align-items-center">
                        <div>
                            <div class="fw-semibold small text-dark">3. Jumlah Pegawai / Karyawan</div>
                            <small class="text-muted">{{ number_format($perusahaan->jumlah_karyawan) }} Orang</small>
                        </div>
                        <span class="badge bg-primary rounded-pill fs-6 px-3 py-1">
                            Skor: {{ $perusahaan->score_karyawan }}
                        </span>
                    </div>

                    <div class="list-group-item px-0 d-flex justify-content-between align-items-center">
                        <div>
                            <div class="fw-semibold small text-dark">4. Omset Per Tahun</div>
                            <small class="text-muted">Rp {{ number_format($perusahaan->omset_per_tahun, 0, ',', '.') }}</small>
                        </div>
                        <span class="badge bg-primary rounded-pill fs-6 px-3 py-1">
                            Skor: {{ $perusahaan->score_omset }}
                        </span>
                    </div>
                </div>
            </div>
        </div>

        <div class="card border-0 shadow-sm">
            <div class="card-header bg-white py-3 border-bottom">
                <h6 class="mb-0 fw-bold text-dark">
                    <i class="fas fa-info-circle me-2 text-primary"></i>Informasi Umum
                </h6>
            </div>
            <div class="card-body p-4">
                <dl class="row mb-0 small">
                    <dt class="col-sm-4 text-muted">Kode Rekanan</dt>
                    <dd class="col-sm-8 fw-bold text-dark">{{ $perusahaan->kode_rekanan }}</dd>

                    <dt class="col-sm-4 text-muted">Nama</dt>
                    <dd class="col-sm-8 text-dark">{{ $perusahaan->nama_perusahaan }}</dd>

                    <dt class="col-sm-4 text-muted">Alamat</dt>
                    <dd class="col-sm-8 text-dark">{{ $perusahaan->alamat_perusahaan ?: '-' }}</dd>

                    <dt class="col-sm-4 text-muted">Status</dt>
                    <dd class="col-sm-8">
                        <span class="badge {{ $perusahaan->statusKerjasama?->badge_color ?? 'bg-secondary-subtle text-secondary-emphasis border border-secondary-subtle' }}">
                            {{ $perusahaan->statusKerjasama?->nama ?? '-' }}
                        </span>
                    </dd>

                    <dt class="col-sm-4 text-muted">Akses Cabang</dt>
                    <dd class="col-sm-8">
                        <div class="d-flex flex-wrap gap-1">
                            @forelse($perusahaan->cabangs as $cb)
                                <span class="badge bg-light text-dark border">
                                    <i class="fas fa-code-branch text-primary me-1"></i>{{ $cb->nama }}
                                </span>
                            @empty
                                <span class="text-muted fst-italic">Belum dihubungkan ke cabang</span>
                            @endforelse
                        </div>
                    </dd>

                    <dt class="col-sm-4 text-muted">Dibuat Oleh</dt>
                    <dd class="col-sm-8 text-dark">{{ $perusahaan->creator?->name ?? 'System' }}</dd>

                    <dt class="col-sm-4 text-muted">Tanggal Input</dt>
                    <dd class="col-sm-8 text-dark">{{ $perusahaan->created_at?->format('d/m/Y H:i') ?? '-' }}</dd>
                </dl>
            </div>
        </div>
    </div>

    {{-- Riwayat Kunjungan Rekanan --}}
    <div class="col-lg-7">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center border-bottom">
                <h6 class="mb-0 fw-bold text-dark">
                    <i class="fas fa-history me-2 text-primary"></i>Riwayat Kunjungan ke Perusahaan
                    <span class="badge bg-light text-dark ms-2 fw-normal">{{ $perusahaan->kunjungans->count() }} Kunjungan</span>
                </h6>
                <a href="{{ route('korporasi.kunjungan.create', ['perusahaan_id' => $perusahaan->id]) }}" class="btn btn-primary btn-sm">
                    <i class="fas fa-plus me-1"></i> Tambah Kunjungan
                </a>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead class="table-light">
                            <tr class="text-nowrap small text-uppercase text-secondary">
                                <th style="width: 40px;" class="text-center">No</th>
                                <th>Tanggal</th>
                                <th>Status Kunjungan</th>
                                <th>Petugas</th>
                                <th>Laporan / Catatan</th>
                                <th class="text-center" style="width: 80px;">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($perusahaan->kunjungans as $idx => $kunjungan)
                            <tr>
                                <td class="text-center text-muted small">{{ $idx + 1 }}</td>
                                <td class="text-nowrap fw-semibold small">
                                    <i class="fas fa-calendar-day text-secondary me-1"></i>
                                    {{ \Carbon\Carbon::parse($kunjungan->tanggal_kunjungan)->format('d M Y') }}
                                </td>
                                <td>
                                    <span class="badge {{ $kunjungan->statusKunjungan?->badge_color ?? 'bg-secondary-subtle text-secondary-emphasis border border-secondary-subtle' }}">
                                        {{ $kunjungan->statusKunjungan?->nama ?? '-' }}
                                    </span>
                                </td>
                                <td class="small text-muted">{{ $kunjungan->user?->name ?? 'User' }}</td>
                                <td class="small">
                                    {{ $kunjungan->laporan_kunjungan ?: '-' }}
                                </td>
                                <td class="text-center text-nowrap">
                                    <div class="btn-group btn-group-sm">
                                        <a href="{{ route('korporasi.kunjungan.edit', $kunjungan->id) }}" class="btn btn-outline-primary btn-sm" title="Edit">
                                            <i class="fas fa-edit"></i>
                                        </a>
                                        <button type="button" class="btn btn-outline-danger btn-sm" title="Hapus" 
                                            onclick="confirmDeleteKunjungan({{ $kunjungan->id }})">
                                            <i class="fas fa-trash"></i>
                                        </button>
                                    </div>
                                </td>
                            </tr>
                            @empty
                            <tr>
                                <td colspan="6" class="text-center py-5 text-muted">
                                    <i class="fas fa-calendar-times fa-3x mb-3 text-secondary opacity-50"></i>
                                    <p class="mb-2 fw-semibold">Belum ada catatan kunjungan untuk perusahaan ini.</p>
                                    <a href="{{ route('korporasi.kunjungan.create', ['perusahaan_id' => $perusahaan->id]) }}" class="btn btn-primary btn-sm">
                                        <i class="fas fa-plus me-1"></i> Catat Kunjungan Pertama
                                    </a>
                                </td>
                            </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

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
</script>
@endsection
