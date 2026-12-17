@extends('layouts.main')

@section('title', 'Evaluasi Promo Markom')

@section('content')
<div class="container-fluid px-0">
    {{-- Header --}}
    <div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
        <div>
            <h4 class="mb-1 fw-bold text-success">
                <i class="fas fa-tags me-2"></i>Evaluasi Promo Markom
            </h4>
            <p class="text-muted small mb-0">
                Ukur efektivitas program promo (Terbuka, Silent, Special Day) berdasarkan kunjungan ber-MOU dan kelompok pelanggan (Klinisi / Mandiri).
            </p>
        </div>
        <a href="{{ route('evaluasi-promo-markom.riwayat') }}" class="btn btn-outline-success btn-sm px-3 shadow-sm">
            <i class="fas fa-history me-1"></i> Riwayat Evaluasi Promo
        </a>
    </div>

    @if(session('error'))
        <div class="alert alert-danger shadow-sm border-0"><i class="fas fa-exclamation-triangle me-2"></i>{{ session('error') }}</div>
    @endif
    @if(session('success'))
        <div class="alert alert-success shadow-sm border-0"><i class="fas fa-check-circle me-2"></i>{{ session('success') }}</div>
    @endif
    @if($errors->any() || !empty($formErrors))
        <div class="alert alert-danger shadow-sm border-0">
            <ul class="mb-0 ps-3">
                @foreach(($formErrors ?: $errors->all()) as $err)
                    <li>{{ $err }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    {{-- Form Evaluasi Promo --}}
    <div class="card shadow-sm border-0 mb-4 rounded-3">
        <div class="card-header bg-white py-3 border-bottom">
            <h6 class="card-title mb-0 fw-bold text-dark">
                <i class="fas fa-sliders-h text-success me-2"></i>Parameter Evaluasi Promo
            </h6>
        </div>
        <div class="card-body p-3">
            <form method="GET" action="{{ route('evaluasi-promo-markom.index') }}" id="promoMarkomForm">
                <input type="hidden" name="evaluasi_submitted" value="1">
                <div class="row g-3">
                    <div class="col-md-3">
                        <label class="form-label fw-bold text-dark small mb-1">Jenis Promo <span class="text-danger">*</span></label>
                        <select name="jenis_promo_id" class="form-select" required>
                            <option value="">-- Pilih Jenis Promo --</option>
                            @foreach($jenisList as $j)
                                <option value="{{ $j->id }}" {{ (string) $form['jenis_promo_id'] === (string) $j->id ? 'selected' : '' }}>{{ $j->nama }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="col-md-5">
                        <div class="d-flex justify-content-between align-items-center mb-1">
                            <label for="namaPromo" class="form-label fw-bold text-dark small mb-0">
                                Nama Promo (MOU) <span class="text-danger">*</span>
                            </label>
                            <span class="badge bg-success bg-opacity-10 text-success border border-success border-opacity-25" style="font-size: 0.7rem;">
                                Koma (,) = ATAU | Plus (+) = DAN
                            </span>
                        </div>
                        <div class="position-relative" id="promoMouWrapper">
                            <div class="input-group">
                                <span class="input-group-text bg-white text-success border-end-0"><i class="fas fa-search"></i></span>
                                <input type="text" name="nama_promo" id="namaPromo" class="form-control border-start-0 border-end-0 ps-0"
                                       autocomplete="off" required
                                       placeholder="Ketik kata kunci MOU promo, contoh: Hkn / Merdeka"
                                       value="{{ $form['nama_promo'] }}">
                                <button class="btn btn-outline-success dropdown-toggle" type="button" id="btnTogglePromoMou" title="Pilih dari daftar MOU" aria-expanded="false"></button>
                            </div>

                            {{-- Floating Autocomplete Menu Rekomendasi MOU --}}
                            <div id="promoMouDropdownMenu" class="dropdown-menu w-100 shadow-lg border-0 py-0"
                                 style="display: none; max-height: 280px; overflow-y: auto; position: absolute; top: 100%; left: 0; z-index: 1060; margin-top: 3px;">
                                <div class="px-3 py-2 bg-light border-bottom d-flex justify-content-between align-items-center sticky-top">
                                    <span class="small fw-bold text-muted text-uppercase" style="font-size: 0.72rem;">
                                        <i class="fas fa-tags text-success me-1"></i> Rekomendasi MOU (Klik untuk Memilih)
                                    </span>
                                    <span class="badge bg-success bg-opacity-25 text-success small" id="promoMouCountBadge">0 MOU</span>
                                </div>
                                <div id="promoMouListContainer"></div>
                            </div>
                        </div>
                        <div class="form-text small">Ketik kata kunci MOU untuk memunculkan rekomendasi kata, atau klik tombol panah.</div>
                    </div>

                    @if($isMultiCabang)
                    <div class="col-md-4">
                        <label class="form-label fw-bold text-dark small mb-1">Cabang</label>
                        <select name="cabang_id" id="cabangSelectPromo" class="form-select">
                            <option value="">Semua Cabang</option>
                            @foreach($cabangs as $c)
                                <option value="{{ $c->id }}" {{ (string) $form['cabang_id'] === (string) $c->id ? 'selected' : '' }}>{{ $c->nama }}</option>
                            @endforeach
                        </select>
                    </div>
                    @endif

                    <div class="col-md-3">
                        <label class="form-label fw-bold text-dark small mb-1">Masa Berlaku Mulai <span class="text-danger">*</span></label>
                        <input type="date" name="tgl_mulai" class="form-control" required value="{{ $form['tgl_mulai'] }}">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label fw-bold text-dark small mb-1">Masa Berlaku Selesai <span class="text-danger">*</span></label>
                        <input type="date" name="tgl_selesai" class="form-control" required value="{{ $form['tgl_selesai'] }}">
                    </div>

                    <div class="col-md-3">
                        <label class="form-label fw-bold text-dark small mb-1">Target Peserta (Orang)</label>
                        <input type="number" min="0" name="target_peserta" class="form-control" placeholder="Contoh: 100" value="{{ $form['target_peserta'] ?: '' }}">
                        <div class="form-text small">Target jumlah kedatangan pasien.</div>
                    </div>

                    <div class="col-md-3">
                        <label class="form-label fw-bold text-dark small mb-1">Target Omset (Rp)</label>
                        <input type="number" step="0.01" min="0" name="target_omset" class="form-control" placeholder="Contoh: 50000000" value="{{ $form['target_omset'] ?: '' }}">
                        <div class="form-text small">Target nominal pendapatan promo.</div>
                    </div>

                    {{-- Kelompok Pelanggan --}}
                    <div class="col-md-6">
                        <label class="form-label fw-bold text-dark small mb-1">
                            Kelompok Pelanggan <span class="text-danger">*</span>
                        </label>
                        <div class="d-flex align-items-center gap-4 pt-1">
                            @php
                                $selectedKelompok = (array) ($form['kelompok_pelanggan'] ?? ['mandiri', 'klinisi']);
                            @endphp
                            <div class="form-check">
                                <input class="form-check-input" type="checkbox" name="kelompok_pelanggan[]" value="klinisi" id="kelKlinisi"
                                       {{ in_array('klinisi', $selectedKelompok, true) ? 'checked' : '' }}>
                                <label class="form-check-label fw-semibold" for="kelKlinisi">
                                    <i class="fas fa-user-md text-info me-1"></i> Klinisi (Pasien Rujukan Dokter)
                                </label>
                            </div>
                            <div class="form-check">
                                <input class="form-check-input" type="checkbox" name="kelompok_pelanggan[]" value="mandiri" id="kelMandiri"
                                       {{ in_array('mandiri', $selectedKelompok, true) ? 'checked' : '' }}>
                                <label class="form-check-label fw-semibold" for="kelMandiri">
                                    <i class="fas fa-user text-primary me-1"></i> Mandiri (Pasien Datang Sendiri)
                                </label>
                            </div>
                        </div>
                        <div class="form-text small">Centang salah satu atau keduanya (bisa diisi target peserta, target omset, atau keduanya).</div>
                    </div>

                    <div class="col-12 d-flex gap-2">
                        <button type="submit" class="btn btn-success px-4 shadow-sm">
                            <i class="fas fa-calculator me-1"></i> Evaluasi Promo
                        </button>
                        <a href="{{ route('evaluasi-promo-markom.index') }}" class="btn btn-outline-secondary">
                            <i class="fas fa-undo me-1"></i> Reset
                        </a>
                    </div>
                </div>
            </form>
        </div>
    </div>

    {{-- Hasil Evaluasi --}}
    @if($hasil)
        @include('evaluasi-promo-markom._hasil', ['summary' => $hasil['summary'], 'rows' => $hasil['rows']])

        <form method="POST" action="{{ route('evaluasi-promo-markom.store') }}" class="mb-4"
              onsubmit="return confirm('Simpan hasil evaluasi promo ini ke riwayat?');">
            @csrf
            <input type="hidden" name="jenis_promo_id" value="{{ $form['jenis_promo_id'] }}">
            <input type="hidden" name="nama_promo" value="{{ $form['nama_promo'] }}">
            <input type="hidden" name="cabang_id" value="{{ $form['cabang_id'] }}">
            <input type="hidden" name="tgl_mulai" value="{{ $form['tgl_mulai'] }}">
            <input type="hidden" name="tgl_selesai" value="{{ $form['tgl_selesai'] }}">
            <input type="hidden" name="target_peserta" value="{{ $form['target_peserta'] }}">
            <input type="hidden" name="target_omset" value="{{ $form['target_omset'] }}">
            @foreach((array) $form['kelompok_pelanggan'] as $kp)
                <input type="hidden" name="kelompok_pelanggan[]" value="{{ $kp }}">
            @endforeach
            <button type="submit" class="btn btn-success px-4 shadow-sm">
                <i class="fas fa-save me-1"></i> Simpan Evaluasi Promo
            </button>
        </form>
    @endif
</div>

<script id="promoMouOptionsData" type="application/json">{!! json_encode(isset($mouOptions) ? $mouOptions->values()->toArray() : []) !!}</script>
<script>
var allPromoMouOptions = JSON.parse(document.getElementById('promoMouOptionsData')?.textContent || '[]');
var currentHighlightedIndex = -1;

function escapeHtml(text) {
    var map = { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#039;' };
    return String(text).replace(/[&<>"']/g, function(m) { return map[m]; });
}

function selectPromoMou(mouName) {
    var input = document.getElementById('namaPromo');
    var menu = document.getElementById('promoMouDropdownMenu');
    if (!input) return;

    var val = input.value;
    var lastComma = val.lastIndexOf(',');
    var lastPlus  = val.lastIndexOf('+');
    var lastDelimIdx = Math.max(lastComma, lastPlus);

    if (lastDelimIdx !== -1) {
        var delim = val[lastDelimIdx];
        var beforeDelim = val.substring(0, lastDelimIdx).trim();
        input.value = (beforeDelim ? (beforeDelim + ' ' + delim + ' ') : (delim + ' ')) + mouName;
    } else {
        input.value = mouName;
    }

    if (menu) {
        menu.style.display = 'none';
    }
    currentHighlightedIndex = -1;
    input.focus();
}

function renderPromoMouSuggestions(forceOpen) {
    var input = document.getElementById('namaPromo');
    var menu = document.getElementById('promoMouDropdownMenu');
    var container = document.getElementById('promoMouListContainer');
    var badge = document.getElementById('promoMouCountBadge');
    if (!input || !menu || !container) return;

    var val = input.value;
    var lastComma = val.lastIndexOf(',');
    var lastPlus  = val.lastIndexOf('+');
    var lastDelimIdx = Math.max(lastComma, lastPlus);

    var currentToken = '';
    if (lastDelimIdx !== -1) {
        currentToken = val.substring(lastDelimIdx + 1).trim();
    } else {
        currentToken = val.trim();
    }

    var tokenLower = currentToken.toLowerCase();
    var matched = tokenLower
        ? allPromoMouOptions.filter(function(opt) { return opt.toLowerCase().indexOf(tokenLower) !== -1; })
        : allPromoMouOptions;

    if (!forceOpen && !currentToken && document.activeElement !== input) {
        menu.style.display = 'none';
        return;
    }

    currentHighlightedIndex = -1;
    if (badge) {
        badge.textContent = matched.length + ' MOU';
    }

    var html = '';
    if (matched.length > 0) {
        matched.slice(0, 60).forEach(function(opt, idx) {
            var display = escapeHtml(opt);
            if (tokenLower) {
                var regex = new RegExp('(' + tokenLower.replace(/[.*+?^${}()|[\]\\]/g, '\\$&') + ')', 'gi');
                display = display.replace(regex, '<span class="bg-warning bg-opacity-50 text-dark fw-bold px-1 rounded">$1</span>');
            }
            var safeOpt = opt.replace(/'/g, "\\'");
            html += '<a href="javascript:void(0)" class="dropdown-item py-2 px-3 border-bottom border-light text-wrap small promo-mou-item d-flex justify-content-between align-items-center" '
                 + ' data-index="' + idx + '" data-value="' + escapeHtml(opt) + '" onclick="selectPromoMou(\'' + safeOpt + '\')">'
                 + '<span>' + display + '</span>'
                 + '<i class="fas fa-level-down-alt fa-rotate-90 text-muted opacity-50 ms-2" style="font-size: 0.65rem;"></i>'
                 + '</a>';
        });
    } else {
        html = '<div class="p-3 text-center text-muted small"><i class="fas fa-info-circle me-1"></i> Tidak ada MOU yang cocok dengan kata kunci</div>';
    }

    container.innerHTML = html;
    menu.style.display = 'block';
}

document.addEventListener('DOMContentLoaded', function () {
    var input = document.getElementById('namaPromo');
    var menu = document.getElementById('promoMouDropdownMenu');
    var toggleBtn = document.getElementById('btnTogglePromoMou');
    var wrapper = document.getElementById('promoMouWrapper');
    var cabangSelect = document.getElementById('cabangSelectPromo');

    if (input) {
        input.addEventListener('input', function () {
            renderPromoMouSuggestions(true);
        });

        input.addEventListener('focus', function () {
            renderPromoMouSuggestions(true);
        });

        input.addEventListener('keydown', function (e) {
            if (!menu || menu.style.display === 'none') return;

            var items = menu.querySelectorAll('.promo-mou-item');
            if (items.length === 0) return;

            if (e.key === 'ArrowDown') {
                e.preventDefault();
                currentHighlightedIndex = (currentHighlightedIndex + 1) % items.length;
                updateHighlight(items);
            } else if (e.key === 'ArrowUp') {
                e.preventDefault();
                currentHighlightedIndex = (currentHighlightedIndex - 1 + items.length) % items.length;
                updateHighlight(items);
            } else if (e.key === 'Enter') {
                if (currentHighlightedIndex >= 0 && currentHighlightedIndex < items.length) {
                    e.preventDefault();
                    var selectedVal = items[currentHighlightedIndex].getAttribute('data-value');
                    selectPromoMou(selectedVal);
                }
            } else if (e.key === 'Escape') {
                menu.style.display = 'none';
            }
        });
    }

    function updateHighlight(items) {
        items.forEach(function (el, idx) {
            if (idx === currentHighlightedIndex) {
                el.classList.add('active', 'bg-success', 'text-white');
                el.scrollIntoView({ block: 'nearest' });
            } else {
                el.classList.remove('active', 'bg-success', 'text-white');
            }
        });
    }

    if (toggleBtn) {
        toggleBtn.addEventListener('click', function (e) {
            e.preventDefault();
            e.stopPropagation();
            if (menu.style.display === 'block') {
                menu.style.display = 'none';
            } else {
                renderPromoMouSuggestions(true);
                if (input) input.focus();
            }
        });
    }

    document.addEventListener('click', function (e) {
        if (wrapper && !wrapper.contains(e.target)) {
            if (menu) menu.style.display = 'none';
        }
    });

    if (cabangSelect) {
        cabangSelect.addEventListener('change', function () {
            var params = new URLSearchParams({ q: ' ' });
            if (this.value) {
                params.set('cabang_id', this.value);
            }
            fetch('{{ route('evaluasi-promo-markom.mou-suggest') }}?' + params.toString(), {
                headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' }
            })
            .then(function (r) { return r.ok ? r.json() : []; })
            .then(function (data) {
                if (Array.isArray(data) && data.length > 0) {
                    allPromoMouOptions = data;
                }
                if (menu && menu.style.display === 'block') {
                    renderPromoMouSuggestions(true);
                }
            })
            .catch(function () {});
        });
    }
});
</script>
@endsection
