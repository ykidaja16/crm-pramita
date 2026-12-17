@extends('layouts.main')

@section('title', 'Master Markom - IT Only')

@section('content')
<div class="container-fluid px-4 py-3">
    <div class="mb-4">
        <h4 class="mb-1 text-primary fw-bold"><i class="fas fa-tags me-2"></i>Master Markom</h4>
        <p class="text-muted small mb-0">
            Kelola Jenis Kegiatan, Voucher, dan ambang batas keputusan untuk menu Evaluasi Program Markom (Khusus IT).
        </p>
    </div>

    @if(session('success'))
        <div class="alert alert-success alert-dismissible fade show shadow-sm border-0">
            <i class="fas fa-check-circle me-2"></i>{{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    @endif
    @if(session('error'))
        <div class="alert alert-danger alert-dismissible fade show shadow-sm border-0">
            <i class="fas fa-exclamation-triangle me-2"></i>{{ session('error') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    @endif
    @if($errors->any())
        <div class="alert alert-danger alert-dismissible fade show shadow-sm border-0">
            <ul class="mb-0 ps-3">
                @foreach($errors->all() as $err)
                    <li>{{ $err }}</li>
                @endforeach
            </ul>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    @endif

    {{-- Ambang Batas --}}
    <div class="card border-0 shadow-sm mb-4">
        <div class="card-header bg-white py-3 border-bottom">
            <h6 class="mb-0 fw-bold"><i class="fas fa-percentage text-primary me-2"></i>Ambang Batas Keputusan</h6>
        </div>
        <div class="card-body">
            <form method="POST" action="{{ route('markom-master.ambang') }}" class="row g-3 align-items-end">
                @csrf
                <div class="col-md-4">
                    <label class="form-label small fw-bold">Layak Diulang jika persentase &ge; (%)</label>
                    <input type="number" step="0.01" min="0" name="ambang_layak" class="form-control" required
                           value="{{ old('ambang_layak', $ambangLayak) }}">
                </div>
                <div class="col-md-4">
                    <label class="form-label small fw-bold">Dipertimbangkan jika persentase &ge; (%)</label>
                    <input type="number" step="0.01" min="0" name="ambang_timbang" class="form-control" required
                           value="{{ old('ambang_timbang', $ambangTimbang) }}">
                </div>
                <div class="col-md-4">
                    <button type="submit" class="btn btn-primary"><i class="fas fa-save me-1"></i> Simpan Ambang</button>
                </div>
                <div class="col-12 form-text">
                    Di bawah ambang "Dipertimbangkan" = Tidak Perlu Diulang. Persentase = total kedatangan ber-MOU &divide; voucher keluar.
                </div>
            </form>
        </div>
    </div>

    <div class="row g-4">
        {{-- Jenis Kegiatan --}}
        <div class="col-lg-4">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-header bg-white py-3 border-bottom">
                    <h6 class="mb-0 fw-bold"><i class="fas fa-layer-group text-primary me-2"></i>Jenis Kegiatan (Voucher)</h6>
                </div>
                <div class="card-body">
                    <form method="POST" action="{{ route('markom-master.store', 'jenis') }}" class="input-group mb-3">
                        @csrf
                        <input type="text" name="nama" class="form-control" maxlength="100" placeholder="Tambah jenis kegiatan..." required>
                        <button type="submit" class="btn btn-primary"><i class="fas fa-plus me-1"></i> Tambah</button>
                    </form>
                    @include('markom-master._tabel', ['items' => $jenisList, 'type' => 'jenis', 'showUsage' => true])
                </div>
            </div>
        </div>

        {{-- Jenis Promo --}}
        <div class="col-lg-4">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-header bg-white py-3 border-bottom">
                    <h6 class="mb-0 fw-bold"><i class="fas fa-tags text-success me-2"></i>Jenis Promo</h6>
                </div>
                <div class="card-body">
                    <form method="POST" action="{{ route('markom-master.store', 'jenis-promo') }}" class="input-group mb-3">
                        @csrf
                        <input type="text" name="nama" class="form-control" maxlength="100" placeholder="Tambah jenis promo..." required>
                        <button type="submit" class="btn btn-success"><i class="fas fa-plus me-1"></i> Tambah</button>
                    </form>
                    @include('markom-master._tabel', ['items' => $jenisPromoList, 'type' => 'jenis-promo', 'showUsage' => true])
                </div>
            </div>
        </div>

        {{-- Voucher --}}
        <div class="col-lg-4">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-header bg-white py-3 border-bottom">
                    <h6 class="mb-0 fw-bold"><i class="fas fa-ticket-alt text-primary me-2"></i>Master Voucher</h6>
                </div>
                <div class="card-body">
                    <form method="POST" action="{{ route('markom-master.store', 'voucher') }}" class="input-group mb-3">
                        @csrf
                        <input type="text" name="nama" class="form-control" maxlength="100" placeholder="Tambah voucher baru..." required>
                        <button type="submit" class="btn btn-primary"><i class="fas fa-plus me-1"></i> Tambah</button>
                    </form>
                    @include('markom-master._tabel', ['items' => $voucherList, 'type' => 'voucher', 'showUsage' => false])
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
