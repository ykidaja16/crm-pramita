@extends('layouts.main')

@section('title', 'Import Data Perusahaan - Pemetaan Potensi Korporasi')

@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-2">
    <div>
        <div class="d-flex align-items-center gap-2 mb-1">
            <a href="{{ route('korporasi.perusahaan.index', ['tahun' => $defaultTahun]) }}" class="btn btn-outline-secondary btn-sm">
                <i class="fas fa-arrow-left me-1"></i> Kembali
            </a>
            <h4 class="text-primary mb-0 fw-bold">
                <i class="fas fa-file-excel me-2 text-success"></i>Import Data Perusahaan Rekanan
            </h4>
        </div>
        <p class="text-muted small mb-0">Upload file Excel data perusahaan rekanan untuk input massal sekaligus memetakan hak akses cabang.</p>
    </div>
    <div class="d-flex gap-2">
        <a href="{{ route('korporasi.perusahaan.import.template') }}" class="btn btn-success btn-sm shadow-sm">
            <i class="fas fa-download me-1"></i> Download Template Excel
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
    <div class="fw-bold mb-1"><i class="fas fa-exclamation-triangle me-1"></i> Mohon periksa kesalahan input berikut:</div>
    <ul class="mb-0 small ps-3">
        @foreach($errors->all() as $error)
            <li>{{ $error }}</li>
        @endforeach
    </ul>
    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
</div>
@endif

<form method="POST" action="{{ route('korporasi.perusahaan.import') }}" enctype="multipart/form-data" id="formImport">
    @csrf
    <div class="row g-4">
        {{-- Sisi Kiri: Form Upload & Pemilihan Cabang --}}
        <div class="col-lg-7">
            <div class="card border-0 shadow-sm mb-4">
                <div class="card-header bg-white py-3 border-bottom">
                    <h6 class="mb-0 fw-bold text-dark">
                        <i class="fas fa-upload me-2 text-primary"></i>Unggah File Excel & Target Mapping
                    </h6>
                </div>
                <div class="card-body p-4">
                    <div class="row g-3 mb-3">
                        <div class="col-md-5">
                            <label class="form-label fw-semibold small text-secondary">
                                Tahun Mapping <span class="text-danger">*</span>
                            </label>
                            <input type="number" name="tahun" class="form-control @error('tahun') is-invalid @enderror" 
                                value="{{ old('tahun', $defaultTahun) }}" min="2020" max="2099" required>
                            <small class="text-muted d-block mt-1">Data akan dimasukkan ke mapping tahun ini.</small>
                            @error('tahun')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="col-md-7">
                            <label class="form-label fw-semibold small text-secondary">
                                Default Status Kerjasama <span class="text-danger">*</span>
                            </label>
                            <select name="status_kerjasama_id" class="form-select @error('status_kerjasama_id') is-invalid @enderror" required>
                                @foreach($statusKerjasamaList as $sk)
                                    <option value="{{ $sk->id }}" {{ old('status_kerjasama_id', 1) == $sk->id ? 'selected' : '' }}>
                                        {{ $sk->nama }}
                                    </option>
                                @endforeach
                            </select>
                            <small class="text-muted d-block mt-1">Status default untuk rekanan baru di tahun ini.</small>
                            @error('status_kerjasama_id')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>
                    </div>

                    <div class="mb-0">
                        <label class="form-label fw-semibold small text-secondary">
                            File Excel (.xlsx, .xls, .csv) <span class="text-danger">*</span>
                        </label>
                        <input type="file" name="file_excel" class="form-control @error('file_excel') is-invalid @enderror" 
                            accept=".xlsx,.xls,.csv" required>
                        <small class="text-muted d-block mt-1">
                            Gunakan format 7 kolom yang sesuai. Disarankan mengunduh 
                            <a href="{{ route('korporasi.perusahaan.import.template') }}" class="text-decoration-none fw-semibold">
                                Template Excel di sini
                            </a>.
                        </small>
                        @error('file_excel')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>
                </div>
            </div>

            {{-- Hak Akses Cabang (Flag Cabang) --}}
            <div class="card border-0 shadow-sm">
                <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center border-bottom">
                    <h6 class="mb-0 fw-bold text-dark">
                        <i class="fas fa-code-branch me-2 text-primary"></i>Akses Cabang untuk Data Excel Ini
                    </h6>
                    <div class="form-check form-check-inline mb-0">
                        <input class="form-check-input" type="checkbox" id="checkAllCabang">
                        <label class="form-check-label small fw-bold text-primary" for="checkAllCabang" style="cursor: pointer;">
                            Pilih Semua Cabang
                        </label>
                    </div>
                </div>
                <div class="card-body p-4">
                    <div class="alert alert-info border-0 p-3 small mb-3">
                        <i class="fas fa-info-circle me-1"></i>
                        Pilih cabang mana saja yang dapat mengakses, melihat di dashboard, dan melakukan kunjungan ke perusahaan-perusahaan yang diunggah.
                    </div>

                    <div class="row g-2">
                        @foreach($cabangs as $cabang)
                            <div class="col-sm-6">
                                <div class="form-check p-2 bg-light rounded border">
                                    <input class="form-check-input ms-1 cabang-checkbox" type="checkbox" name="cabang_ids[]" 
                                        value="{{ $cabang->id }}" id="cabang_{{ $cabang->id }}"
                                        {{ (is_array(old('cabang_ids')) && in_array($cabang->id, old('cabang_ids'))) ? 'checked' : '' }}>
                                    <label class="form-check-label ms-2 small fw-semibold text-dark" for="cabang_{{ $cabang->id }}" style="cursor: pointer;">
                                        {{ $cabang->nama }} <span class="badge bg-secondary ms-1">{{ $cabang->kode }}</span>
                                    </label>
                                </div>
                            </div>
                        @endforeach
                    </div>
                    @error('cabang_ids')
                        <div class="text-danger small mt-2">{{ $message }}</div>
                    @enderror
                </div>
                <div class="card-footer bg-white py-3 border-top d-flex justify-content-end gap-2">
                    <a href="{{ route('korporasi.perusahaan.index') }}" class="btn btn-light btn-sm">Batal</a>
                    <button type="submit" class="btn btn-primary btn-sm px-4">
                        <i class="fas fa-file-import me-1"></i> Proses Import File
                    </button>
                </div>
            </div>
        </div>

        {{-- Sisi Kanan: Format Kolom & Keterangan --}}
        <div class="col-lg-5">
            <div class="card border-0 shadow-sm mb-4">
                <div class="card-header bg-white py-3 border-bottom">
                    <h6 class="mb-0 fw-bold text-dark">
                        <i class="fas fa-table me-2 text-primary"></i>Struktur 7 Kolom File Excel
                    </h6>
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-sm table-striped mb-0 small">
                            <thead class="table-light">
                                <tr>
                                    <th style="width: 40px;" class="text-center">No</th>
                                    <th>Nama Kolom</th>
                                    <th>Deskripsi / Format</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr>
                                    <td class="text-center fw-bold">1</td>
                                    <td class="fw-semibold">Kode Rekanan</td>
                                    <td>Kode unik (misal: <code>3411-2100336</code> / <code>RKN-0001</code>). Jika kode sudah ada, data lama akan diperbarui.</td>
                                </tr>
                                <tr>
                                    <td class="text-center fw-bold">2</td>
                                    <td class="fw-semibold">Nama Perusahaan</td>
                                    <td>Nama lengkap perusahaan / instansi / klinik.</td>
                                </tr>
                                <tr>
                                    <td class="text-center fw-bold">3</td>
                                    <td class="fw-semibold">Alamat</td>
                                    <td>Alamat kantor/operasional (opsional).</td>
                                </tr>
                                <tr>
                                    <td class="text-center fw-bold">4</td>
                                    <td class="fw-semibold">Jenis Badan Usaha</td>
                                    <td>Contoh: <code>BUMN</code>, <code>Perusahaan Swasta (PT) lokal</code>, <code>Instansi Pemerintah</code>, <code>Lokal</code>, dll. (Skor: 1 - 5).</td>
                                </tr>
                                <tr>
                                    <td class="text-center fw-bold">5</td>
                                    <td class="fw-semibold">Jenis Kegiatan Usaha</td>
                                    <td>Contoh: <code>Pelayanan Kesehatan</code>, <code>IT</code>, <code>Perbankan, Finance & Insurance</code>, <code>Manufacture/industri</code>, dll. (Skor: 1 - 5).</td>
                                </tr>
                                <tr>
                                    <td class="text-center fw-bold">6</td>
                                    <td class="fw-semibold">Jumlah Pegawai</td>
                                    <td>Angka bulat jumlah karyawan (&le;50: 1, 51-100: 2, 101-500: 3, 501-1000: 4, &gt;1000: 5).</td>
                                </tr>
                                <tr>
                                    <td class="text-center fw-bold">7</td>
                                    <td class="fw-semibold">Omset Pertahun</td>
                                    <td>Angka omset dalam rupiah (&le;25Jt: 1, 25-50Jt: 2, 50-100Jt: 3, 100-500Jt: 4, &gt;500Jt: 5).</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <div class="card border-0 shadow-sm bg-light">
                <div class="card-body p-3">
                    <h6 class="fw-bold text-dark small mb-2">
                        <i class="fas fa-calculator me-1 text-primary"></i>Kalkulasi Skor Otomatis:
                    </h6>
                    <p class="small text-muted mb-2">
                        Total skor dan passing grade akan dihitung secara otomatis saat proses import:
                    </p>
                    <div class="p-2 bg-white rounded border text-center small fw-semibold text-primary mb-2">
                        Total Skor = Skor Badan &times; Skor Kegiatan &times; Skor Pegawai &times; Skor Omset
                    </div>
                    <ul class="small text-muted mb-0 ps-3">
                        <li>Top 10% &rarr; <b>Grade A</b></li>
                        <li>30% Berikutnya &rarr; <b>Grade B</b></li>
                        <li>40% Berikutnya &rarr; <b>Grade C</b></li>
                        <li>20% Sisanya &rarr; <b>Grade D</b></li>
                    </ul>
                </div>
            </div>
        </div>
    </div>
</form>

<script>
document.addEventListener('DOMContentLoaded', function() {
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
