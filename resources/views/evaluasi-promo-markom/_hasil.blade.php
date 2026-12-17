{{-- Partial hasil evaluasi promo markom. Variabel: $summary (array), $rows (paginator) --}}
@php
    $persen = $summary['persentase'];
    $persenPeserta = $summary['persentase_peserta'] ?? null;
    $persenOmset = $summary['persentase_omset'] ?? null;
    $hasBoth = $persenPeserta !== null && $persenOmset !== null;

    $kep = $summary['keputusan'] ?? '';
    $kepBadge = match($kep) {
        'Layak Diulang'       => 'bg-success',
        'Dipertimbangkan'     => 'bg-warning text-dark',
        default               => 'bg-danger',
    };
@endphp

<div class="row g-3 mb-3">
    <div class="col-md-3 col-sm-6">
        <div class="card border-0 shadow-sm h-100 rounded-3">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-center mb-1">
                    <span class="text-muted small fw-semibold">Total Kedatangan</span>
                    @if(($summary['target_peserta'] ?? 0) > 0)
                        <span class="badge bg-secondary bg-opacity-10 text-secondary border small">Target: {{ number_format($summary['target_peserta']) }}</span>
                    @endif
                </div>
                <div class="fs-3 fw-bold text-success">{{ number_format($summary['total_kedatangan'], 0, ',', '.') }}</div>
                <div class="text-muted" style="font-size: 0.75rem;">Pasien berkunjung dengan MOU ini</div>
            </div>
        </div>
    </div>
    <div class="col-md-3 col-sm-6">
        <div class="card border-0 shadow-sm h-100 rounded-3">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-center mb-1">
                    <span class="text-muted small fw-semibold">Total Omset</span>
                    @if(($summary['target_omset'] ?? 0) > 0)
                        <span class="badge bg-secondary bg-opacity-10 text-secondary border small">Target: Rp {{ number_format($summary['target_omset'], 0, ',', '.') }}</span>
                    @endif
                </div>
                <div class="fs-3 fw-bold text-dark">Rp {{ number_format($summary['total_omset'], 0, ',', '.') }}</div>
                <div class="text-muted" style="font-size: 0.75rem;">Akumulasi biaya kunjungan</div>
            </div>
        </div>
    </div>
    <div class="col-md-3 col-sm-6">
        <div class="card border-0 shadow-sm h-100 rounded-3">
            <div class="card-body">
                <div class="text-muted small fw-semibold">Capaian Target Peserta</div>
                <div class="fs-3 fw-bold text-primary">
                    {{ $persenPeserta !== null ? number_format($persenPeserta, 2, ',', '.') . '%' : '-' }}
                </div>
                <div class="text-muted" style="font-size: 0.75rem;">
                    {{ ($summary['target_peserta'] ?? 0) > 0 ? number_format($summary['total_kedatangan']) . ' dari ' . number_format($summary['target_peserta']) . ' peserta' : 'Target peserta tidak diisi' }}
                </div>
            </div>
        </div>
    </div>
    <div class="col-md-3 col-sm-6">
        <div class="card border-0 shadow-sm h-100 rounded-3">
            <div class="card-body">
                <div class="text-muted small fw-semibold">Capaian Target Omset</div>
                <div class="fs-3 fw-bold text-info">
                    {{ $persenOmset !== null ? number_format($persenOmset, 2, ',', '.') . '%' : '-' }}
                </div>
                <div class="text-muted" style="font-size: 0.75rem;">
                    {{ ($summary['target_omset'] ?? 0) > 0 ? 'Rp ' . number_format($summary['total_omset'], 0, ',', '.') . ' dari Rp ' . number_format($summary['target_omset'], 0, ',', '.') : 'Target omset tidak diisi' }}
                </div>
            </div>
        </div>
    </div>
</div>

{{-- Kesimpulan Keputusan --}}
<div class="card border-0 shadow-sm rounded-3 mb-3">
    <div class="card-header bg-white py-3 border-bottom">
        <h6 class="mb-0 fw-bold text-dark"><i class="fas fa-lightbulb text-warning me-2"></i>Kesimpulan Keputusan (Semi-AI)</h6>
    </div>
    <div class="card-body">
        <div class="d-flex align-items-center mb-2 flex-wrap gap-2">
            <span class="badge {{ $kepBadge }} fs-6 px-3 py-2 shadow-sm">{{ $kep }}</span>
            @if($persen !== null)
                <span class="text-muted small">
                    Rata-rata / Capaian Utama: <strong>{{ number_format($persen, 2, ',', '.') }}%</strong>
                </span>
            @endif
        </div>
        <p class="mb-3 text-dark">{{ $summary['alasan'] }}</p>

        @if($persenPeserta !== null || $persenOmset !== null)
            <div class="row g-3">
                @if($persenPeserta !== null)
                    <div class="col-md-{{ $hasBoth ? '6' : '12' }}">
                        <div class="d-flex justify-content-between small text-muted mb-1">
                            <span><i class="fas fa-users me-1"></i> Target Peserta</span>
                            <strong>{{ number_format($persenPeserta, 2, ',', '.') }}%</strong>
                        </div>
                        <div class="progress" style="height: 7px;">
                            <div class="progress-bar bg-primary" role="progressbar" style="width: {{ min(100, (float) $persenPeserta) }}%"></div>
                        </div>
                    </div>
                @endif
                @if($persenOmset !== null)
                    <div class="col-md-{{ $hasBoth ? '6' : '12' }}">
                        <div class="d-flex justify-content-between small text-muted mb-1">
                            <span><i class="fas fa-coins me-1"></i> Target Omset</span>
                            <strong>{{ number_format($persenOmset, 2, ',', '.') }}%</strong>
                        </div>
                        <div class="progress" style="height: 7px;">
                            <div class="progress-bar bg-info" role="progressbar" style="width: {{ min(100, (float) $persenOmset) }}%"></div>
                        </div>
                    </div>
                @endif
            </div>
        @endif
    </div>
</div>

{{-- Tabel Kunjungan --}}
<div class="card border-0 shadow-sm rounded-3 mb-3">
    <div class="card-header bg-white py-3 border-bottom d-flex justify-content-between align-items-center flex-wrap gap-2">
        <div class="d-flex align-items-center gap-2">
            <h6 class="mb-0 fw-bold text-dark"><i class="fas fa-table text-success me-2"></i>Data Kunjungan Ber-MOU</h6>
            <span class="badge bg-success bg-opacity-10 text-success border border-success border-opacity-25">
                {{ number_format($rows->total(), 0, ',', '.') }} data
            </span>
        </div>
        <div class="d-flex align-items-center gap-2">
            @php
                $exportQuery = isset($evaluasi) ? ['evaluasi_id' => $evaluasi->id] : request()->query();
            @endphp
            <a href="{{ route('evaluasi-promo-markom.export-excel', $exportQuery) }}" class="btn btn-sm btn-outline-success">
                <i class="fas fa-file-excel me-1"></i> Export Excel
            </a>
            <a href="{{ route('evaluasi-promo-markom.export-pdf', $exportQuery) }}" target="_blank" class="btn btn-sm btn-outline-danger">
                <i class="fas fa-file-pdf me-1"></i> Export PDF / Cetak
            </a>
        </div>
    </div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0 text-nowrap">
                <thead class="table-light text-secondary">
                    <tr>
                        <th class="text-center" style="width: 60px;">No</th>
                        <th>Tanggal</th>
                        <th>PID</th>
                        <th>Nama Pasien</th>
                        <th class="text-center">Kelompok</th>
                        <th>Cabang</th>
                        <th>MOU</th>
                        <th>Pemeriksaan</th>
                        <th class="text-end">Biaya</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($rows as $i => $k)
                        <tr>
                            <td class="text-center text-muted">{{ $rows->firstItem() + $i }}</td>
                            <td>{{ $k->tanggal_kunjungan?->format('d-m-Y') ?? '-' }}</td>
                            <td><strong>{{ $k->pelanggan?->pid ?? '-' }}</strong></td>
                            <td>{{ $k->pelanggan?->nama ?? '-' }}</td>
                            <td class="text-center">
                                @php
                                    $kode = strtolower($k->kelompokPelanggan?->kode ?? $k->pelanggan?->kelompok_pelanggan ?? '');
                                    $badge = $kode === 'klinisi' ? 'bg-info bg-opacity-10 text-info border border-info border-opacity-25' : 'bg-primary bg-opacity-10 text-primary border border-primary border-opacity-25';
                                    $label = $k->kelompokPelanggan?->nama ?? ucfirst((string) ($k->pelanggan?->kelompok_pelanggan ?? '-'));
                                @endphp
                                <span class="badge {{ $badge }}">{{ $label }}</span>
                            </td>
                            <td>{{ $k->cabang?->nama ?? '-' }}</td>
                            <td>{{ $k->mou ?? '-' }}</td>
                            <td>{{ $k->pemeriksaan ?? '-' }}</td>
                            <td class="text-end">Rp {{ number_format((float) $k->biaya, 0, ',', '.') }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="9" class="text-center text-muted py-4">
                                Tidak ada kunjungan dengan MOU tersebut pada masa berlaku promo dan kelompok terpilih.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
    @if($rows->hasPages())
        <div class="card-footer bg-white">{{ $rows->links() }}</div>
    @endif
</div>
