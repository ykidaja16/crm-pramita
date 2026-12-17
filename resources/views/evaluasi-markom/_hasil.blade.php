{{-- Partial hasil evaluasi markom. Variabel: $summary (array), $rows (paginator) --}}
@php
    use App\Models\MarkomEvaluasi;
    $persen = $summary['persentase'];
    $barWidth = $persen === null ? 0 : min(100, (float) $persen);
@endphp

<div class="row g-3 mb-3">
    <div class="col-md-3 col-sm-6">
        <div class="card border-0 shadow-sm h-100 rounded-3">
            <div class="card-body">
                <div class="text-muted small fw-semibold">Voucher Keluar</div>
                <div class="fs-3 fw-bold text-primary">{{ number_format($summary['total_voucher'], 0, ',', '.') }}</div>
            </div>
        </div>
    </div>
    <div class="col-md-3 col-sm-6">
        <div class="card border-0 shadow-sm h-100 rounded-3">
            <div class="card-body">
                <div class="text-muted small fw-semibold">Total Kedatangan (MOU)</div>
                <div class="fs-3 fw-bold text-success">{{ number_format($summary['total_kedatangan'], 0, ',', '.') }}</div>
            </div>
        </div>
    </div>
    <div class="col-md-3 col-sm-6">
        <div class="card border-0 shadow-sm h-100 rounded-3">
            <div class="card-body">
                <div class="text-muted small fw-semibold">Total Omset</div>
                <div class="fs-3 fw-bold text-dark">Rp {{ number_format($summary['total_omset'], 0, ',', '.') }}</div>
            </div>
        </div>
    </div>
    <div class="col-md-3 col-sm-6">
        <div class="card border-0 shadow-sm h-100 rounded-3">
            <div class="card-body">
                <div class="text-muted small fw-semibold">Persentase Penggunaan</div>
                <div class="fs-3 fw-bold text-info">
                    {{ $persen === null ? '-' : number_format($persen, 2, ',', '.') . '%' }}
                </div>
            </div>
        </div>
    </div>
</div>

{{-- Kesimpulan Keputusan --}}
<div class="card border-0 shadow-sm rounded-3 mb-3">
    <div class="card-header bg-white py-3 border-bottom">
        <h6 class="mb-0 fw-bold text-dark"><i class="fas fa-lightbulb text-warning me-2"></i>Kesimpulan Keputusan</h6>
    </div>
    <div class="card-body">
        <div class="d-flex align-items-center flex-wrap gap-2 mb-2">
            <span class="text-muted small">Keputusan yang disarankan:</span>
            <span class="badge fs-6 {{ MarkomEvaluasi::badgeClass($summary['keputusan']) }}">{{ $summary['keputusan'] }}</span>
        </div>
        <div class="progress mb-2" style="height: 8px;">
            <div class="progress-bar {{ MarkomEvaluasi::badgeClass($summary['keputusan']) }}" role="progressbar" style="width: {{ $barWidth }}%"></div>
        </div>
        <p class="mb-0 text-secondary">{{ $summary['alasan'] }}</p>
    </div>
</div>

{{-- Tabel Kunjungan --}}
<div class="card border-0 shadow-sm rounded-3 mb-3">
    <div class="card-header bg-white py-3 border-bottom d-flex justify-content-between align-items-center flex-wrap gap-2">
        <div class="d-flex align-items-center gap-2">
            <h6 class="mb-0 fw-bold text-dark"><i class="fas fa-table text-primary me-2"></i>Data Kunjungan Ber-MOU</h6>
            <span class="badge bg-primary bg-opacity-10 text-primary border border-primary border-opacity-25">
                {{ number_format($rows->total(), 0, ',', '.') }} data
            </span>
        </div>
        <div class="d-flex align-items-center gap-2">
            @php
                $exportQuery = isset($evaluasi) ? ['evaluasi_id' => $evaluasi->id] : request()->query();
            @endphp
            <a href="{{ route('evaluasi-markom.export-excel', $exportQuery) }}" class="btn btn-sm btn-outline-success">
                <i class="fas fa-file-excel me-1"></i> Export Excel
            </a>
            <a href="{{ route('evaluasi-markom.export-pdf', $exportQuery) }}" target="_blank" class="btn btn-sm btn-outline-danger">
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
                            <td>{{ $k->pelanggan?->pid ?? '-' }}</td>
                            <td>{{ $k->pelanggan?->nama ?? '-' }}</td>
                            <td>{{ $k->cabang?->nama ?? '-' }}</td>
                            <td>{{ $k->mou ?? '-' }}</td>
                            <td>{{ $k->pemeriksaan ?? '-' }}</td>
                            <td class="text-end">Rp {{ number_format((float) $k->biaya, 0, ',', '.') }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="text-center text-muted py-4">
                                Tidak ada kunjungan dengan MOU tersebut pada masa berlaku voucher.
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
