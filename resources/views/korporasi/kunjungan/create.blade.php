@extends('layouts.main')

@section('title', 'Catat Kunjungan Rekanan - Pemetaan Potensi Korporasi')

@section('content')
<div class="mb-4">
    <div class="d-flex align-items-center gap-2 mb-2">
        <a href="{{ route('korporasi.kunjungan.index', ['tahun' => $tahun ?? date('Y')]) }}" class="btn btn-outline-secondary btn-sm">
            <i class="fas fa-arrow-left me-1"></i> Kembali
        </a>
        <h4 class="text-primary mb-0 fw-bold">Catat Kunjungan Rekanan Baru</h4>
    </div>
    <p class="text-muted small mb-0">Catat riwayat kunjungan bulanan/berkala ke perusahaan rekanan korporasi.</p>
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

@php
    $initPerusahaanId = old('perusahaan_id', $selectedPerusahaanId ?? '');
    $initPerusahaan = $initPerusahaanId ? $perusahaanList->firstWhere('id', $initPerusahaanId) : null;
@endphp

<div class="row">
    <div class="col-lg-8">
        <div class="card border-0 shadow-sm">
            <div class="card-header bg-white py-3 border-bottom">
                <h6 class="mb-0 fw-bold text-dark">
                    <i class="fas fa-calendar-plus me-2 text-primary"></i>Formulir Log Kunjungan
                </h6>
            </div>
            <form method="POST" action="{{ route('korporasi.kunjungan.store') }}" id="formCatatKunjungan">
                @csrf
                <div class="card-body p-4">
                    <div class="row g-3">
                        {{-- Komponen Pilih Perusahaan Rekanan (Searchable Dropdown & Datalist) --}}
                        <div class="col-md-12">
                            <label class="form-label fw-bold text-dark small mb-1">
                                Pilih / Masukkan Nama Perusahaan: <span class="text-danger">*</span>
                            </label>
                            <input type="hidden" name="perusahaan_id" id="formPerusahaanId" value="{{ $initPerusahaanId }}" required>

                            <div class="input-group">
                                <span class="input-group-text bg-white text-info border-end-0">
                                    <i class="fas fa-search"></i>
                                </span>
                                <input type="text" 
                                       name="perusahaan_search" 
                                       id="perusahaanSearchInput" 
                                       class="form-control border-start-0 ps-0 @error('perusahaan_id') is-invalid @enderror" 
                                       list="formPerusahaanDatalist" 
                                       value="{{ old('perusahaan_search', $initPerusahaan?->nama_perusahaan ?? '') }}" 
                                       placeholder="Ketik atau pilih nama/kode perusahaan..." 
                                       autocomplete="off" required>
                                <button class="btn btn-outline-info dropdown-toggle" type="button" data-bs-toggle="dropdown" aria-expanded="false" title="Pilih dari daftar"></button>
                                <ul class="dropdown-menu dropdown-menu-end shadow-sm" style="max-height: 320px; overflow-y: auto; min-width: 320px;" id="formPerusahaanDropdownList">
                                    <li class="p-2 border-bottom sticky-top bg-white">
                                        <input type="text" class="form-control form-control-sm" placeholder="Cari dalam daftar..." oninput="filterDropdownSearch(this, 'formPerusahaanDropdownList')">
                                    </li>
                                    @if(isset($perusahaanList) && $perusahaanList->count() > 0)
                                        @foreach($perusahaanList as $p)
                                            @php
                                                $alamatClean = trim(preg_replace('/\s+/', ' ', $p->alamat_perusahaan ?? ''));
                                            @endphp
                                            <li>
                                                <a class="dropdown-item small py-2 px-3 d-flex justify-content-between align-items-center" 
                                                   href="javascript:void(0)" 
                                                   onclick="selectPerusahaanForm('{{ $p->id }}', '{{ addslashes($p->nama_perusahaan) }}', '{{ $p->kode_rekanan }}', '{{ $p->grade ?? '-' }}', '{{ addslashes($alamatClean) }}')">
                                                    <div>
                                                        <div class="fw-semibold text-dark text-truncate" style="max-width: 230px;" title="{{ $p->nama_perusahaan }}">
                                                            {{ $p->nama_perusahaan }}
                                                        </div>
                                                        <div class="text-muted small text-truncate" style="max-width: 280px; font-size: 0.75rem;" title="{{ $alamatClean }}">
                                                            {{ $p->kode_rekanan }} &bull; {{ $alamatClean ?: 'Alamat belum diatur' }}
                                                        </div>
                                                    </div>
                                                    <span class="badge {{ $p->grade === 'A' ? 'bg-danger' : ($p->grade === 'B' ? 'bg-success' : 'bg-warning text-dark') }} ms-2">
                                                        Grade {{ $p->grade ?? '-' }}
                                                    </span>
                                                </a>
                                            </li>
                                        @endforeach
                                    @else
                                        <li><span class="dropdown-item text-muted small py-2">Belum ada data perusahaan</span></li>
                                    @endif
                                </ul>
                                <datalist id="formPerusahaanDatalist">
                                    @if(isset($perusahaanList))
                                        @foreach($perusahaanList as $p)
                                            @php
                                                $alamatClean = trim(preg_replace('/\s+/', ' ', $p->alamat_perusahaan ?? ''));
                                            @endphp
                                            <option value="{{ $p->nama_perusahaan }}">{{ $p->kode_rekanan }} - {{ $alamatClean ?: 'Alamat belum diatur' }} (Grade: {{ $p->grade ?? '-' }})</option>
                                        @endforeach
                                    @endif
                                </datalist>
                            </div>

                            {{-- Preview Card Perusahaan Terpilih --}}
                            <div id="selectedPerusahaanCard" class="mt-2 p-2 bg-light border rounded small d-flex align-items-center justify-content-between" style="{{ $initPerusahaan ? '' : 'display: none !important;' }}">
                                <div>
                                    <div class="d-flex align-items-center gap-2 flex-wrap">
                                        <span class="text-muted">Terpilih:</span>
                                        <span class="badge bg-light text-secondary border fw-bold" id="selectedKodeBadge">{{ $initPerusahaan?->kode_rekanan }}</span>
                                        <span class="fw-bold text-dark" id="selectedNamaText">{{ $initPerusahaan?->nama_perusahaan }}</span>
                                        <span class="badge bg-secondary" id="selectedGradeBadge">Grade {{ $initPerusahaan?->grade ?? '-' }}</span>
                                    </div>
                                    <div class="text-muted small mt-1" id="selectedAlamatText" style="font-size: 0.78rem;">
                                        <i class="fas fa-map-marker-alt text-secondary me-1"></i><span>{{ $initPerusahaan?->alamat_perusahaan ?: 'Alamat belum diatur' }}</span>
                                    </div>
                                </div>
                                <button type="button" class="btn btn-outline-danger btn-sm py-0 px-2 ms-2" onclick="clearSelectedPerusahaan()" title="Hapus pilihan">
                                    <i class="fas fa-times"></i>
                                </button>
                            </div>

                            @error('perusahaan_id')
                                <div class="text-danger small mt-1">{{ $message }}</div>
                            @enderror
                        </div>

                        {{-- Verifikasi 2 Langkah Cabang Pelaksana Kunjungan --}}
                        <div class="col-md-12">
                            <label class="form-label fw-bold text-dark small mb-1">
                                Cabang Pelaksana Kunjungan: <span class="text-danger">*</span>
                            </label>
                            <select name="cabang_id" id="formCabangSelect" class="form-select @error('cabang_id') is-invalid @enderror" data-selected="{{ old('cabang_id', '') }}" required>
                                <option value="">-- Pilih Perusahaan Rekanan Terlebih Dahulu --</option>
                            </select>
                            <div id="cabangHelpText" class="form-text small mt-1 text-muted">
                                <i class="fas fa-info-circle me-1"></i>Pilih perusahaan di atas untuk memverifikasi cabang yang berhak mengakses.
                            </div>
                            @error('cabang_id')
                                <div class="invalid-feedback d-block">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="col-md-6">
                            <label class="form-label fw-semibold small text-secondary">
                                Tanggal Kunjungan <span class="text-danger">*</span>
                            </label>
                            <input type="date" name="tanggal_kunjungan" class="form-control @error('tanggal_kunjungan') is-invalid @enderror" 
                                value="{{ old('tanggal_kunjungan', $defaultDate ?? date('Y-m-d')) }}" required>
                            @error('tanggal_kunjungan')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="col-md-6">
                            <label class="form-label fw-semibold small text-secondary">
                                Status Kunjungan <span class="text-danger">*</span>
                            </label>
                            <select name="status_kunjungan_id" class="form-select @error('status_kunjungan_id') is-invalid @enderror" required>
                                <option value="">-- Pilih Status Kunjungan --</option>
                                @foreach($statusKunjunganList as $sk)
                                    <option value="{{ $sk->id }}" {{ old('status_kunjungan_id') == $sk->id ? 'selected' : '' }}>
                                        {{ $sk->nama }}
                                    </option>
                                @endforeach
                            </select>
                            @error('status_kunjungan_id')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="col-12">
                            <label class="form-label fw-semibold small text-secondary">Laporan / Catatan Kunjungan</label>
                            <textarea name="laporan_kunjungan" rows="4" class="form-control @error('laporan_kunjungan') is-invalid @enderror" 
                                placeholder="Uraikan hasil pertemuan, kebutuhan MCU rekanan, kesepakatan, atau rencana tindak lanjut...">{{ old('laporan_kunjungan') }}</textarea>
                            @error('laporan_kunjungan')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>
                    </div>
                </div>
                <div class="card-footer bg-white py-3 border-top d-flex justify-content-end gap-2">
                    <a href="{{ route('korporasi.kunjungan.index') }}" class="btn btn-light btn-sm">Batal</a>
                    <button type="submit" class="btn btn-primary btn-sm px-4">
                        <i class="fas fa-save me-1"></i> Simpan Catatan Kunjungan
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
// Cabang yang dapat diakses oleh akun user login
const userCabangs = @json($cabangs->map(fn($c) => ['id' => (int)$c->id, 'nama' => $c->nama, 'kode' => $c->kode]));

// Data referensi perusahaan untuk autocomplete, pencarian & verifikasi cabang
const perusahaanData = [
    @foreach($perusahaanList as $p)
    {
        id: "{{ $p->id }}",
        nama: {!! json_encode($p->nama_perusahaan) !!},
        kode: {!! json_encode($p->kode_rekanan) !!},
        grade: {!! json_encode($p->grade ?? '-') !!},
        alamat: {!! json_encode(trim(preg_replace('/\s+/', ' ', $p->alamat_perusahaan ?? ''))) !!},
        cabang_ids: @json($p->cabangs->pluck('id')->map(fn($id) => (int)$id)->toArray())
    },
    @endforeach
];

// Fungsi pembaruan opsi Cabang Pelaksana dengan 2 verifikasi:
// 1. Verifikasi cabang yang dapat diakses oleh Perusahaan
// 2. Verifikasi cabang yang dapat diakses oleh User
function updateCabangOptions(perusahaanId, forceSelectId = null) {
    const selectEl = document.getElementById('formCabangSelect');
    const helpText = document.getElementById('cabangHelpText');
    if (!selectEl) return;

    if (!perusahaanId) {
        selectEl.innerHTML = '<option value="">-- Pilih Perusahaan Rekanan Terlebih Dahulu --</option>';
        selectEl.disabled = true;
        if (helpText) {
            helpText.className = 'form-text small mt-1 text-muted';
            helpText.innerHTML = '<i class="fas fa-info-circle me-1"></i>Pilih perusahaan di atas untuk memverifikasi cabang yang berhak mengakses.';
        }
        return;
    }

    selectEl.disabled = false;
    const p = perusahaanData.find(item => String(item.id) === String(perusahaanId));
    if (!p) return;

    const pCabangIds = (p.cabang_ids || []).map(Number);
    let availableCabangs = [];

    if (pCabangIds.length > 0) {
        // Irisan cabang perusahaan & cabang user
        availableCabangs = userCabangs.filter(c => pCabangIds.includes(Number(c.id)));
    } else {
        // Fallback jika data perusahaan belum terhubung cabang spesifik
        availableCabangs = userCabangs;
    }

    selectEl.innerHTML = '';

    if (availableCabangs.length === 0) {
        const opt = document.createElement('option');
        opt.value = '';
        opt.textContent = '-- Tidak Ada Cabang yang Beririsan dengan Akses Anda --';
        selectEl.appendChild(opt);
        if (helpText) {
            helpText.className = 'form-text small mt-1 text-danger fw-semibold';
            helpText.innerHTML = '<i class="fas fa-exclamation-triangle me-1"></i>Perusahaan ini tidak terhubung dengan cabang manapun yang Anda miliki aksesnya.';
        }
        return;
    }

    const targetSelectVal = forceSelectId !== null ? String(forceSelectId) : String(selectEl.dataset.selected || "{{ old('cabang_id') }}");

    if (availableCabangs.length === 1) {
        // Hanya 1 cabang beririsan -> langsung auto-select
        const c = availableCabangs[0];
        const opt = document.createElement('option');
        opt.value = c.id;
        opt.textContent = c.nama + ' (' + c.kode + ')';
        opt.selected = true;
        selectEl.appendChild(opt);
        selectEl.dataset.selected = c.id;
        if (helpText) {
            helpText.className = 'form-text small mt-1 text-success fw-semibold';
            helpText.innerHTML = '<i class="fas fa-check-circle me-1"></i>Cabang terverifikasi: <strong>' + c.nama + '</strong> (Otomatis terpilih karena hanya 1 cabang yang beririsan).';
        }
    } else {
        // Lebih dari 1 cabang beririsan -> tampilkan daftar pilihan cabang yang valid
        const defaultOpt = document.createElement('option');
        defaultOpt.value = '';
        defaultOpt.textContent = '-- Pilih Cabang Pelaksana (' + availableCabangs.length + ' Cabang Tersedia) --';
        selectEl.appendChild(defaultOpt);

        availableCabangs.forEach(c => {
            const opt = document.createElement('option');
            opt.value = c.id;
            opt.textContent = c.nama + ' (' + c.kode + ')';
            if (String(c.id) === targetSelectVal) {
                opt.selected = true;
            }
            selectEl.appendChild(opt);
        });

        if (helpText) {
            helpText.className = 'form-text small mt-1 text-primary';
            helpText.innerHTML = '<i class="fas fa-building me-1"></i>Menampilkan ' + availableCabangs.length + ' cabang yang dapat diakses oleh perusahaan ini &amp; akun Anda.';
        }
    }
}

function selectPerusahaanForm(id, nama, kode, grade, alamat = '') {
    const inputId = document.getElementById('formPerusahaanId');
    const inputSearch = document.getElementById('perusahaanSearchInput');
    const card = document.getElementById('selectedPerusahaanCard');
    const badgeKode = document.getElementById('selectedKodeBadge');
    const textNama = document.getElementById('selectedNamaText');
    const badgeGrade = document.getElementById('selectedGradeBadge');
    const textAlamat = document.querySelector('#selectedAlamatText span');

    if (inputId) inputId.value = id;
    if (inputSearch) inputSearch.value = nama;

    if (card) {
        card.style.removeProperty('display');
        if (badgeKode) badgeKode.textContent = kode;
        if (textNama) textNama.textContent = nama;
        if (badgeGrade) badgeGrade.textContent = 'Grade ' + grade;
        if (textAlamat) textAlamat.textContent = alamat || 'Alamat belum diatur';
    }

    // Jalankan verifikasi 2 langkah untuk cabang pelaksana
    updateCabangOptions(id);
}

function clearSelectedPerusahaan() {
    const inputId = document.getElementById('formPerusahaanId');
    const inputSearch = document.getElementById('perusahaanSearchInput');
    const card = document.getElementById('selectedPerusahaanCard');

    if (inputId) inputId.value = '';
    if (inputSearch) inputSearch.value = '';
    if (card) card.style.setProperty('display', 'none', 'important');

    // Reset pilihan cabang
    updateCabangOptions(null);

    if (inputSearch) inputSearch.focus();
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
    const inputSearch = document.getElementById('perusahaanSearchInput');
    const inputId = document.getElementById('formPerusahaanId');

    // Inisialisasi opsi cabang saat halaman dimuat
    if (inputId && inputId.value) {
        updateCabangOptions(inputId.value, "{{ old('cabang_id', '') }}");
    } else {
        updateCabangOptions(null);
    }

    if (inputSearch) {
        const syncMatch = function() {
            const val = inputSearch.value.trim().toLowerCase();
            if (!val) {
                if (inputId) inputId.value = '';
                const card = document.getElementById('selectedPerusahaanCard');
                if (card) card.style.setProperty('display', 'none', 'important');
                updateCabangOptions(null);
                return;
            }

            const matched = perusahaanData.find(function(p) {
                return p.nama.toLowerCase() === val || p.kode.toLowerCase() === val;
            });

            if (matched) {
                selectPerusahaanForm(matched.id, matched.nama, matched.kode, matched.grade, matched.alamat);
            }
        };

        inputSearch.addEventListener('input', syncMatch);
        inputSearch.addEventListener('change', syncMatch);
    }
});
</script>
@endsection
