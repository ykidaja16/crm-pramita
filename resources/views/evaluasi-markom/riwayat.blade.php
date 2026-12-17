@extends('layouts.main')

@section('title', 'Riwayat Evaluasi Markom')

@section('content')
@php use App\Models\MarkomEvaluasi; @endphp
<div class="container-fluid px-0">
    <div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
        <div>
            <h4 class="mb-1 fw-bold text-primary"><i class="fas fa-history me-2"></i>Riwayat Evaluasi Program Markom</h4>
            <p class="text-muted small mb-0">Daftar evaluasi program markom yang telah disimpan.</p>
        </div>
        <a href="{{ route('evaluasi-markom.index') }}" class="btn btn-primary btn-sm px-3 shadow-sm">
            <i class="fas fa-plus me-1"></i> Evaluasi Baru
        </a>
    </div>

    @if(session('success'))
        <div class="alert alert-success shadow-sm border-0"><i class="fas fa-check-circle me-2"></i>{{ session('success') }}</div>
    @endif
    @if(session('error'))
        <div class="alert alert-danger shadow-sm border-0"><i class="fas fa-exclamation-triangle me-2"></i>{{ session('error') }}</div>
    @endif

    <div class="card border-0 shadow-sm mb-3">
        <div class="card-body p-3">
            <form method="GET" action="{{ route('evaluasi-markom.riwayat') }}" class="row g-2 align-items-center">
                <div class="col-md-5">
                    <input type="text" name="search" class="form-control" placeholder="Cari nama kegiatan..." value="{{ $search }}">
                </div>
                <div class="col-md-4">
                    <select name="jenis_kegiatan_id" class="form-select">
                        <option value="">-- Semua Jenis Kegiatan --</option>
                        @foreach($jenisList as $j)
                            <option value="{{ $j->id }}" {{ (string) $jenisId === (string) $j->id ? 'selected' : '' }}>{{ $j->nama }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-3 d-flex gap-2">
                    <button type="submit" class="btn btn-primary flex-fill"><i class="fas fa-filter me-1"></i> Filter</button>
                    <a href="{{ route('evaluasi-markom.riwayat') }}" class="btn btn-outline-secondary" title="Reset"><i class="fas fa-undo"></i></a>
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
                            <th class="text-center" style="width: 60px;">No</th>
                            <th>Tgl Simpan</th>
                            <th>Jenis</th>
                            <th>Nama Kegiatan</th>
                            <th>Cabang</th>
                            <th>Masa Berlaku</th>
                            <th>Voucher</th>
                            <th class="text-end">Kedatangan</th>
                            <th class="text-end">Omset</th>
                            <th class="text-center">%</th>
                            <th class="text-center">Keputusan</th>
                            <th class="text-center" style="width: 110px;">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($riwayats as $i => $r)
                            <tr>
                                <td class="text-center text-muted">{{ $riwayats->firstItem() + $i }}</td>
                                <td>{{ $r->created_at?->format('d-m-Y H:i') }}</td>
                                <td><span class="badge bg-light text-dark border">{{ $r->jenisKegiatan?->nama ?? '-' }}</span></td>
                                <td class="fw-semibold">{{ $r->nama_kegiatan }}</td>
                                <td>{{ $r->cabang?->nama ?? 'Semua Cabang' }}</td>
                                <td>{{ $r->masa_berlaku_mulai?->format('d-m-Y') }} s/d {{ $r->masa_berlaku_selesai?->format('d-m-Y') }}</td>
                                <td>
                                    @foreach($r->vouchers as $v)
                                        <div class="small">{{ $v->nama_voucher }}: <strong>{{ number_format($v->jumlah, 0, ',', '.') }}</strong></div>
                                    @endforeach
                                </td>
                                <td class="text-end">{{ number_format($r->total_kedatangan, 0, ',', '.') }}</td>
                                <td class="text-end">Rp {{ number_format($r->total_omset, 0, ',', '.') }}</td>
                                <td class="text-center">{{ $r->persentase === null ? '-' : number_format($r->persentase, 2, ',', '.') . '%' }}</td>
                                <td class="text-center"><span class="badge {{ MarkomEvaluasi::badgeClass($r->keputusan) }}">{{ $r->keputusan }}</span></td>
                                <td class="text-center">
                                    <a href="{{ route('evaluasi-markom.show', $r->id) }}" class="btn btn-sm btn-outline-primary" title="Detail"><i class="fas fa-eye"></i></a>
                                    <a href="{{ route('evaluasi-markom.export-excel', ['evaluasi_id' => $r->id]) }}" class="btn btn-sm btn-outline-success" title="Export Excel"><i class="fas fa-file-excel"></i></a>
                                    <a href="{{ route('evaluasi-markom.export-pdf', ['evaluasi_id' => $r->id]) }}" target="_blank" class="btn btn-sm btn-outline-danger" title="Export PDF"><i class="fas fa-file-pdf"></i></a>
                                    <form action="{{ route('evaluasi-markom.destroy', $r->id) }}" method="POST" class="d-inline"
                                          onsubmit="return confirm('Hapus riwayat evaluasi ini?');">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn btn-sm btn-outline-danger" title="Hapus"><i class="fas fa-trash"></i></button>
                                    </form>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="12" class="text-center text-muted py-4">Belum ada riwayat evaluasi.</td></tr>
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
