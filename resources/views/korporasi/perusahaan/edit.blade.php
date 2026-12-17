@extends('layouts.main')

@section('title', 'Edit Perusahaan Rekanan - Pemetaan Potensi Korporasi')

@section('content')
<div class="mb-4">
    <div class="d-flex align-items-center gap-2 mb-2">
        <a href="{{ route('korporasi.perusahaan.index', ['tahun' => $perusahaan->tahun]) }}" class="btn btn-outline-secondary btn-sm">
            <i class="fas fa-arrow-left me-1"></i> Kembali
        </a>
        <h4 class="text-primary mb-0 fw-bold">Edit Perusahaan: {{ $perusahaan->nama_perusahaan }}</h4>
    </div>
    <p class="text-muted small mb-0">Perbarui data perusahaan. Total skor dan passing grade akan diperhitungkan ulang secara otomatis.</p>
</div>

@if($errors->any())
<div class="alert alert-danger alert-dismissible fade show shadow-sm" role="alert">
    <div class="fw-bold mb-1"><i class="fas fa-exclamation-triangle me-1"></i> Terjadi kesalahan input:</div>
    <ul class="mb-0 small ps-3">
        @foreach($errors->all() as $error)
            <li>{{ $error }}</li>
        @endforeach
    </ul>
    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
</div>
@endif

<form method="POST" action="{{ route('korporasi.perusahaan.update', $perusahaan->id) }}" id="formPerusahaan">
    @csrf
    @method('PUT')
    <div class="row g-4">
        {{-- Form Input --}}
        <div class="col-lg-8">
            <div class="card border-0 shadow-sm">
                <div class="card-header bg-white py-3 border-bottom">
                    <h6 class="mb-0 fw-bold text-dark">
                        <i class="fas fa-edit me-2 text-primary"></i>Informasi Perusahaan & Indikator
                    </h6>
                </div>
                <div class="card-body p-4">
                    <div class="row g-3">
                        <div class="col-md-3">
                            <label class="form-label fw-semibold small text-secondary">
                                Tahun Mapping <span class="text-danger">*</span>
                            </label>
                            <input type="number" name="tahun" class="form-control @error('tahun') is-invalid @enderror" 
                                value="{{ old('tahun', $perusahaan->tahun) }}" min="2020" max="2099" required>
                            @error('tahun')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="col-md-4">
                            <label class="form-label fw-semibold small text-secondary">
                                Kode Rekanan <span class="text-danger">*</span>
                            </label>
                            <input type="text" name="kode_rekanan" class="form-control @error('kode_rekanan') is-invalid @enderror" 
                                value="{{ old('kode_rekanan', $perusahaan->kode_rekanan) }}" required placeholder="Contoh: RKN-0001">
                            @error('kode_rekanan')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="col-md-5">
                            <label class="form-label fw-semibold small text-secondary">
                                Status Kerjasama <span class="text-danger">*</span>
                            </label>
                            <select name="status_kerjasama_id" class="form-select @error('status_kerjasama_id') is-invalid @enderror" required>
                                <option value="">-- Pilih Status Kerjasama --</option>
                                @foreach($statusKerjasamaList as $sk)
                                    <option value="{{ $sk->id }}" {{ old('status_kerjasama_id', $perusahaan->status_kerjasama_id) == $sk->id ? 'selected' : '' }}>
                                        {{ $sk->nama }}
                                    </option>
                                @endforeach
                            </select>
                            @error('status_kerjasama_id')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="col-12">
                            <label class="form-label fw-semibold small text-secondary">
                                Nama Perusahaan <span class="text-danger">*</span>
                            </label>
                            <input type="text" name="nama_perusahaan" class="form-control @error('nama_perusahaan') is-invalid @enderror" 
                                value="{{ old('nama_perusahaan', $perusahaan->nama_perusahaan) }}" required>
                            @error('nama_perusahaan')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="col-12">
                            <label class="form-label fw-semibold small text-secondary">Alamat Perusahaan</label>
                            <textarea name="alamat_perusahaan" rows="2" class="form-control @error('alamat_perusahaan') is-invalid @enderror" 
                                placeholder="Alamat kantor / pabrik rekanan...">{{ old('alamat_perusahaan', $perusahaan->alamat_perusahaan) }}</textarea>
                            @error('alamat_perusahaan')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        {{-- Hak Akses Cabang --}}
                        @php
                            $assignedCabangIds = old('cabang_ids', $perusahaan->cabangs->pluck('id')->toArray());
                        @endphp
                        <div class="col-12">
                            <label class="form-label fw-semibold small text-secondary d-flex justify-content-between align-items-center">
                                <span><i class="fas fa-code-branch text-primary me-1"></i> Akses Cabang Rekanan <span class="text-danger">*</span></span>
                                <div class="form-check form-check-inline mb-0">
                                    <input class="form-check-input" type="checkbox" id="checkAllCabang">
                                    <label class="form-check-label small fw-bold text-primary" for="checkAllCabang" style="cursor: pointer;">
                                        Pilih Semua Cabang
                                    </label>
                                </div>
                            </label>
                            <div class="p-3 bg-light rounded border">
                                <small class="text-muted d-block mb-2">
                                    Centang cabang-cabang yang memiliki akses ke perusahaan ini (bisa dikunjungi dan muncul di dashboard cabang terkait):
                                </small>
                                <div class="row g-2">
                                    @foreach($cabangs as $cabang)
                                        <div class="col-sm-6 col-md-4">
                                            <div class="form-check">
                                                <input class="form-check-input cabang-checkbox" type="checkbox" name="cabang_ids[]" 
                                                    value="{{ $cabang->id }}" id="cabang_{{ $cabang->id }}"
                                                    {{ in_array($cabang->id, $assignedCabangIds) ? 'checked' : '' }}>
                                                <label class="form-check-label small fw-semibold text-dark" for="cabang_{{ $cabang->id }}">
                                                    {{ $cabang->nama }} <span class="badge bg-secondary ms-1">{{ $cabang->kode }}</span>
                                                </label>
                                            </div>
                                        </div>
                                    @endforeach
                                </div>
                            </div>
                            @error('cabang_ids')
                                <div class="text-danger small mt-1">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="col-12"><hr class="my-2"></div>

                        {{-- 4 Komponen Penilaian --}}
                        <div class="col-md-6">
                            <label class="form-label fw-semibold small text-secondary">
                                1. Jenis Badan Usaha <span class="text-danger">*</span>
                            </label>
                            <select name="jenis_badan_usaha_id" id="jenis_badan_usaha_id" 
                                class="form-select @error('jenis_badan_usaha_id') is-invalid @enderror" required>
                                <option value="" data-score="0">-- Pilih Jenis Badan Usaha --</option>
                                @foreach($badanUsahaList as $bu)
                                    <option value="{{ $bu->id }}" data-score="{{ $bu->score }}" 
                                        {{ old('jenis_badan_usaha_id', $perusahaan->jenis_badan_usaha_id) == $bu->id ? 'selected' : '' }}>
                                        {{ $bu->nama }} (Skor: {{ $bu->score }})
                                    </option>
                                @endforeach
                            </select>
                            <small class="text-muted d-block mt-1">Skor: 1 s/d 5 sesuai master badan usaha.</small>
                            @error('jenis_badan_usaha_id')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="col-md-6">
                            <label class="form-label fw-semibold small text-secondary">
                                2. Jenis Kegiatan Usaha <span class="text-danger">*</span>
                            </label>
                            <select name="jenis_kegiatan_usaha_id" id="jenis_kegiatan_usaha_id" 
                                class="form-select @error('jenis_kegiatan_usaha_id') is-invalid @enderror" required>
                                <option value="" data-score="0">-- Pilih Jenis Kegiatan Usaha --</option>
                                @foreach($kegiatanUsahaList as $ku)
                                    <option value="{{ $ku->id }}" data-score="{{ $ku->score }}" 
                                        {{ old('jenis_kegiatan_usaha_id', $perusahaan->jenis_kegiatan_usaha_id) == $ku->id ? 'selected' : '' }}>
                                        {{ $ku->nama }} (Skor: {{ $ku->score }})
                                    </option>
                                @endforeach
                            </select>
                            <small class="text-muted d-block mt-1">Skor: 1 s/d 5 sesuai master kegiatan usaha.</small>
                            @error('jenis_kegiatan_usaha_id')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="col-md-6">
                            <label class="form-label fw-semibold small text-secondary">
                                3. Jumlah Pegawai / Karyawan <span class="text-danger">*</span>
                            </label>
                            <div class="input-group">
                                <input type="number" min="0" step="1" name="jumlah_karyawan" id="jumlah_karyawan" 
                                    class="form-control @error('jumlah_karyawan') is-invalid @enderror" 
                                    value="{{ old('jumlah_karyawan', $perusahaan->jumlah_karyawan) }}" required>
                                <span class="input-group-text bg-light text-muted">Orang</span>
                            </div>
                            <small class="text-muted d-block mt-1">
                                &le;50: 1 | 51-100: 2 | 101-500: 3 | 501-1000: 4 | &gt;1000: 5
                            </small>
                            @error('jumlah_karyawan')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="col-md-6">
                            <label class="form-label fw-semibold small text-secondary">
                                4. Omset Per Tahun <span class="text-danger">*</span>
                            </label>
                            <div class="input-group">
                                <span class="input-group-text bg-light text-muted">Rp</span>
                                <input type="number" min="0" step="any" name="omset_per_tahun" id="omset_per_tahun" 
                                    class="form-control @error('omset_per_tahun') is-invalid @enderror" 
                                    value="{{ old('omset_per_tahun', $perusahaan->omset_per_tahun) }}" required>
                            </div>
                            <small class="text-muted d-block mt-1">
                                &le;25Jt: 1 | 25-50Jt: 2 | 50-100Jt: 3 | 100-500Jt: 4 | &gt;500Jt: 5
                            </small>
                            @error('omset_per_tahun')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>
                    </div>
                </div>
                <div class="card-footer bg-white py-3 border-top d-flex justify-content-end gap-2">
                    <a href="{{ route('korporasi.perusahaan.index') }}" class="btn btn-light btn-sm">Batal</a>
                    <button type="submit" class="btn btn-primary btn-sm px-4">
                        <i class="fas fa-save me-1"></i> Perbarui Data Perusahaan
                    </button>
                </div>
            </div>
        </div>

        {{-- Scoring Live Preview Widget --}}
        <div class="col-lg-4">
            <div class="card border-0 shadow-sm sticky-top" style="top: 20px;">
                <div class="card-header bg-primary text-white py-3 d-flex justify-content-between align-items-center">
                    <h6 class="mb-0 fw-bold">
                        <i class="fas fa-calculator me-2"></i>Kalkulasi Skor
                    </h6>
                    @if($perusahaan->grade)
                        <span class="badge bg-light text-dark fw-bold">Saat Ini: Grade {{ $perusahaan->grade }}</span>
                    @endif
                </div>
                <div class="card-body p-4">
                    <div class="d-flex justify-content-between align-items-center mb-2 pb-2 border-bottom">
                        <span class="small text-muted">Badan Usaha</span>
                        <span class="fw-bold fs-6" id="previewBadanUsaha">{{ $perusahaan->score_badan_usaha }}</span>
                    </div>
                    <div class="d-flex justify-content-between align-items-center mb-2 pb-2 border-bottom">
                        <span class="small text-muted">Kegiatan Usaha</span>
                        <span class="fw-bold fs-6" id="previewKegiatanUsaha">{{ $perusahaan->score_kegiatan_usaha }}</span>
                    </div>
                    <div class="d-flex justify-content-between align-items-center mb-2 pb-2 border-bottom">
                        <span class="small text-muted">Pegawai / Karyawan</span>
                        <span class="fw-bold fs-6" id="previewKaryawan">{{ $perusahaan->score_karyawan }}</span>
                    </div>
                    <div class="d-flex justify-content-between align-items-center mb-3 pb-2 border-bottom">
                        <span class="small text-muted">Omset / Tahun</span>
                        <span class="fw-bold fs-6" id="previewOmset">{{ $perusahaan->score_omset }}</span>
                    </div>

                    <div class="text-center p-3 bg-light rounded-3 mb-3 border">
                        <div class="text-muted small text-uppercase fw-semibold mb-1">Total Score (Perkalian)</div>
                        <div class="h2 mb-0 fw-bold text-primary" id="previewTotalScore">{{ $perusahaan->total_score }}</div>
                        <div class="small text-muted mt-1" id="previewFormula">
                            {{ $perusahaan->score_badan_usaha }} × {{ $perusahaan->score_kegiatan_usaha }} × {{ $perusahaan->score_karyawan }} × {{ $perusahaan->score_omset }}
                        </div>
                    </div>

                    <div class="alert alert-info border-0 p-2 small mb-0">
                        <div class="fw-semibold mb-1"><i class="fas fa-info-circle me-1"></i> Passing Grade:</div>
                        Grade (A/B/C/D) akan disesuaikan otomatis terhadap persentil peringkat seluruh perusahaan saat data disimpan.
                    </div>
                </div>
            </div>
        </div>
    </div>
</form>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const badanSelect = document.getElementById('jenis_badan_usaha_id');
    const kegiatanSelect = document.getElementById('jenis_kegiatan_usaha_id');
    const karyawanInput = document.getElementById('jumlah_karyawan');
    const omsetInput = document.getElementById('omset_per_tahun');

    function calculateScoreKaryawan(count) {
        count = parseInt(count) || 0;
        if (count <= 50) return 1;
        if (count <= 100) return 2;
        if (count <= 500) return 3;
        if (count <= 1000) return 4;
        return 5;
    }

    function calculateScoreOmset(val) {
        val = parseFloat(val) || 0;
        const valJuta = val >= 1000 ? (val / 1000000) : val;
        if (valJuta <= 25) return 1;
        if (valJuta <= 50) return 2;
        if (valJuta <= 100) return 3;
        if (valJuta <= 500) return 4;
        return 5;
    }

    function updatePreview() {
        const badanOption = badanSelect.options[badanSelect.selectedIndex];
        const scoreBadan = badanOption ? (parseInt(badanOption.getAttribute('data-score')) || 0) : 0;

        const kegiatanOption = kegiatanSelect.options[kegiatanSelect.selectedIndex];
        const scoreKegiatan = kegiatanOption ? (parseInt(kegiatanOption.getAttribute('data-score')) || 0) : 0;

        const scoreKaryawan = calculateScoreKaryawan(karyawanInput.value);
        const scoreOmset = calculateScoreOmset(omsetInput.value);

        const total = scoreBadan * scoreKegiatan * scoreKaryawan * scoreOmset;

        document.getElementById('previewBadanUsaha').textContent = scoreBadan;
        document.getElementById('previewKegiatanUsaha').textContent = scoreKegiatan;
        document.getElementById('previewKaryawan').textContent = scoreKaryawan;
        document.getElementById('previewOmset').textContent = scoreOmset;
        document.getElementById('previewTotalScore').textContent = total;
        document.getElementById('previewFormula').textContent = `${scoreBadan} × ${scoreKegiatan} × ${scoreKaryawan} × ${scoreOmset}`;
    }

    badanSelect.addEventListener('change', updatePreview);
    kegiatanSelect.addEventListener('change', updatePreview);
    karyawanInput.addEventListener('input', updatePreview);
    omsetInput.addEventListener('input', updatePreview);

    updatePreview();

    // Check All Cabang handler
    const checkAll = document.getElementById('checkAllCabang');
    const cabangCheckboxes = document.querySelectorAll('.cabang-checkbox');

    if (checkAll) {
        checkAll.addEventListener('change', function() {
            cabangCheckboxes.forEach(cb => cb.checked = checkAll.checked);
        });

        function updateCheckAllState() {
            const allChecked = Array.from(cabangCheckboxes).every(cb => cb.checked);
            checkAll.checked = allChecked && cabangCheckboxes.length > 0;
        }

        cabangCheckboxes.forEach(cb => cb.addEventListener('change', updateCheckAllState));
        updateCheckAllState();
    }
});
</script>
@endsection
