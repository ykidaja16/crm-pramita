@extends('layouts.main')

@section('title', 'Riwayat Evaluasi Promo Markom')

@section('content')
<div class="container-fluid px-0">
    <div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
        <div>
            <h4 class="mb-1 fw-bold text-success"><i class="fas fa-history me-2"></i>Riwayat Evaluasi Promo Markom</h4>
            <p class="text-muted small mb-0">Daftar arsip hasil evaluasi efektivitas promo markom yang telah disimpan.</p>
        </div>
        <a href="{{ route('evaluasi-promo-markom.index') }}" class="btn btn-primary btn-sm px-3 shadow-sm">
            <i class="fas fa-plus me-1"></i> Evaluasi Promo Baru
        </a>
    </div>

    @if(session('success'))
        <div class="alert alert-success shadow-sm border-0"><i class="fas fa-check-circle me-2"></i>{{ session('success') }}</div>
    @endif
    @if(session('error'))
        <div class="alert alert-danger shadow-sm border-0"><i class="fas fa-exclamation-triangle me-2"></i>{{ session('error') }}</div>
    @endif

    {{-- Filter & Pencarian --}}
    <div class="card border-0 shadow-sm mb-3">
        <div class="card-body p-3">
            <form method="GET" action="{{ route('evaluasi-promo-markom.riwayat') }}" class="row g-2 align-items-center">
                <div class="col-md-5">
                    <input type="text" name="search" class="form-control" placeholder="Cari nama promo / kata kunci MOU..."
                           value="{{ $search }}">
                </div>
                <div class="col-md-4">
                    <select name="jenis_promo_id" class="form-select">
                        <option value="">Semua Jenis Promo</option>
                        @foreach($jenisList as $j)
                            <option value="{{ $j->id }}" {{ (string) $jenisId === (string) $j->id ? 'selected' : '' }}>{{ $j->nama }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-3 d-flex gap-2">
                    <button type="submit" class="btn btn-outline-success w-100"><i class="fas fa-search me-1"></i> Filter</button>
                    @if($search || $jenisId)
                        <a href="{{ route('evaluasi-promo-markom.riwayat') }}" class="btn btn-outline-secondary" title="Reset filter"><i class="fas fa-undo"></i></a>
                    @endif
                </div>
            </form>
        </div>
    </div>

    <div class="card border-0 shadow-sm">
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0 text-nowrap">
                    <thead class="table-light text-secondary">
                        <tr>
                            <th class="text-center" style="width: 50px;">No</th>
                            <th>Tgl Simpan</th>
                            <th>Jenis Promo</th>
                            <th>Nama Promo</th>
                            <th>Cabang</th>
                            <th>Masa Berlaku</th>
                            <th class="text-center">Kelompok</th>
                            <th class="text-end">Target</th>
                            <th class="text-end">Kedatangan</th>
                            <th class="text-end">Omset</th>
                            <th class="text-center">%</th>
                            <th class="text-center">Keputusan</th>
                            <th class="text-center" style="width: 140px;">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($riwayats as $i => $r)
                            @php
                                $badgeClass = match($r->keputusan) {
                                    'Layak Diulang'       => 'bg-success',
                                    'Dipertimbangkan'     => 'bg-warning text-dark',
                                    default               => 'bg-danger',
                                };
                            @endphp
                            <tr>
                                <td class="text-center text-muted">{{ $riwayats->firstItem() + $i }}</td>
                                <td>{{ $r->created_at?->format('d-m-Y H:i') }}</td>
                                <td><span class="badge bg-light text-dark border">{{ $r->jenisPromo?->nama ?? '-' }}</span></td>
                                <td class="fw-semibold">{{ $r->nama_promo }}</td>
                                <td>{{ $r->cabang?->nama ?? 'Semua Cabang' }}</td>
                                <td>{{ $r->masa_berlaku_mulai?->format('d-m-Y') }} s/d {{ $r->masa_berlaku_selesai?->format('d-m-Y') }}</td>
                                <td class="text-center">
                                    @php
                                        $kp = (array) ($r->kelompok_pelanggan ?: ['klinisi', 'mandiri']);
                                    @endphp
                                    @foreach($kp as $kItem)
                                        <span class="badge bg-secondary bg-opacity-10 text-secondary border border-secondary border-opacity-25">{{ ucfirst($kItem) }}</span>
                                    @endforeach
                                </td>
                                <td class="text-end">
                                    @if($r->target_peserta > 0)
                                        <div><span class="text-muted small">Peserta:</span> <strong>{{ number_format($r->target_peserta, 0, ',', '.') }}</strong></div>
                                    @endif
                                    @if(($r->target_omset ?? 0) > 0)
                                        <div><span class="text-muted small">Omset:</span> Rp {{ number_format($r->target_omset, 0, ',', '.') }}</div>
                                    @endif
                                    @if(!$r->target_peserta && !($r->target_omset ?? 0))
                                        <span class="text-muted">-</span>
                                    @endif
                                </td>
                                <td class="text-end fw-bold text-success">{{ number_format($r->total_kedatangan, 0, ',', '.') }}</td>
                                <td class="text-end">Rp {{ number_format($r->total_omset, 0, ',', '.') }}</td>
                                <td class="text-center">
                                    @if($r->persentase_peserta !== null)
                                        <div><span class="text-muted small">P:</span> {{ number_format($r->persentase_peserta, 1, ',', '.') }}%</div>
                                    @endif
                                    @if($r->persentase_omset !== null)
                                        <div><span class="text-muted small">O:</span> {{ number_format($r->persentase_omset, 1, ',', '.') }}%</div>
                                    @endif
                                    @if($r->persentase !== null && $r->persentase_peserta === null && $r->persentase_omset === null)
                                        <strong>{{ number_format($r->persentase, 1, ',', '.') }}%</strong>
                                    @endif
                                </td>
                                <td class="text-center"><span class="badge {{ $badgeClass }}">{{ $r->keputusan }}</span></td>
                                <td class="text-center">
                                    <a href="{{ route('evaluasi-promo-markom.show', $r->id) }}" class="btn btn-sm btn-outline-primary" title="Detail"><i class="fas fa-eye"></i></a>
                                    <a href="{{ route('evaluasi-promo-markom.export-excel', ['evaluasi_id' => $r->id]) }}" class="btn btn-sm btn-outline-success" title="Export Excel"><i class="fas fa-file-excel"></i></a>
                                    <a href="{{ route('evaluasi-promo-markom.export-pdf', ['evaluasi_id' => $r->id]) }}" target="_blank" class="btn btn-sm btn-outline-danger" title="Export PDF"><i class="fas fa-file-pdf"></i></a>
                                    <form action="{{ route('evaluasi-promo-markom.destroy', $r->id) }}" method="POST" class="d-inline"
                                          onsubmit="return confirm('Hapus riwayat evaluasi promo ini?');">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn btn-sm btn-outline-danger" title="Hapus"><i class="fas fa-trash"></i></button>
                                    </form>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="13" class="text-center text-muted py-4">Belum ada riwayat evaluasi promo.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
        @if($riwayats->hasPages())
            <div class="card-footer bg-white">{{ $riwayats->links() }}</div>
        @endif
    </div>
</div>
@endsection
