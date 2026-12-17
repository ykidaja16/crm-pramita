@extends('layouts.main')

@section('title', 'Detail Evaluasi Promo Markom')

@section('content')
<div class="container-fluid px-0">
    <div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
        <div>
            <h4 class="mb-1 fw-bold text-success"><i class="fas fa-tags me-2"></i>Detail Evaluasi Promo Markom</h4>
            <p class="text-muted small mb-0">
                Disimpan {{ $evaluasi->created_at?->format('d-m-Y H:i') }} oleh {{ $evaluasi->user?->name ?? '-' }}
            </p>
        </div>
        <div class="d-flex align-items-center gap-2">
            <a href="{{ route('evaluasi-promo-markom.export-excel', ['evaluasi_id' => $evaluasi->id]) }}" class="btn btn-sm btn-outline-success">
                <i class="fas fa-file-excel me-1"></i> Export Excel
            </a>
            <a href="{{ route('evaluasi-promo-markom.export-pdf', ['evaluasi_id' => $evaluasi->id]) }}" target="_blank" class="btn btn-sm btn-outline-danger">
                <i class="fas fa-file-pdf me-1"></i> Export PDF / Cetak
            </a>
            <a href="{{ route('evaluasi-promo-markom.riwayat') }}" class="btn btn-outline-secondary btn-sm px-3">
                <i class="fas fa-arrow-left me-1"></i> Kembali ke Riwayat
            </a>
        </div>
    </div>

    <div class="card border-0 shadow-sm rounded-3 mb-3">
        <div class="card-body">
            <div class="row g-3">
                <div class="col-md-3">
                    <div class="text-muted small">Jenis Promo</div>
                    <div class="fw-semibold">{{ $evaluasi->jenisPromo?->nama ?? '-' }}</div>
                </div>
                <div class="col-md-3">
                    <div class="text-muted small">Nama Promo (MOU)</div>
                    <div class="fw-semibold">{{ $evaluasi->nama_promo }}</div>
                </div>
                <div class="col-md-3">
                    <div class="text-muted small">Cabang</div>
                    <div class="fw-semibold">{{ $evaluasi->cabang?->nama ?? 'Semua Cabang' }}</div>
                </div>
                <div class="col-md-3">
                    <div class="text-muted small">Masa Berlaku Promo</div>
                    <div class="fw-semibold">
                        {{ $evaluasi->masa_berlaku_mulai?->format('d-m-Y') }} s/d {{ $evaluasi->masa_berlaku_selesai?->format('d-m-Y') }}
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="text-muted small">Target Peserta</div>
                    <div class="fw-semibold">{{ $evaluasi->target_peserta > 0 ? number_format($evaluasi->target_peserta, 0, ',', '.') . ' orang' : '-' }}</div>
                </div>
                <div class="col-md-3">
                    <div class="text-muted small">Target Omset</div>
                    <div class="fw-semibold">{{ ($evaluasi->target_omset ?? 0) > 0 ? 'Rp ' . number_format($evaluasi->target_omset, 0, ',', '.') : '-' }}</div>
                </div>
                <div class="col-md-6">
                    <div class="text-muted small mb-1">Kelompok Pelanggan yang Dievaluasi</div>
                    @php
                        $kp = (array) ($evaluasi->kelompok_pelanggan ?: ['klinisi', 'mandiri']);
                    @endphp
                    @foreach($kp as $kItem)
                        <span class="badge bg-success bg-opacity-10 text-success border border-success border-opacity-25 me-1">
                            {{ ucfirst($kItem) }}
                        </span>
                    @endforeach
                </div>
            </div>
        </div>
    </div>

    <div class="alert alert-light border small">
        <i class="fas fa-info-circle me-1 text-info"></i>
        Ringkasan di bawah dihitung dari data kunjungan saat ini. Angka yang tersimpan pada saat evaluasi:
        target peserta <strong>{{ $evaluasi->target_peserta ? number_format($evaluasi->target_peserta, 0, ',', '.') . ' orang' : '-' }}</strong>,
        target omset <strong>{{ ($evaluasi->target_omset ?? 0) > 0 ? 'Rp ' . number_format($evaluasi->target_omset, 0, ',', '.') : '-' }}</strong>,
        kedatangan <strong>{{ number_format($evaluasi->total_kedatangan, 0, ',', '.') }}</strong>,
        omset <strong>Rp {{ number_format($evaluasi->total_omset, 0, ',', '.') }}</strong>,
        keputusan <strong>{{ $evaluasi->keputusan }}</strong>.
    </div>

    @include('evaluasi-promo-markom._hasil', ['summary' => $hasil['summary'], 'rows' => $hasil['rows']])
</div>
@endsection
