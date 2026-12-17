@extends('layouts.main')

@section('title', 'Evaluasi Program Markom')

@section('content')
<div class="container-fluid px-0">
    {{-- Header --}}
    <div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
        <div>
            <h4 class="mb-1 fw-bold text-primary">
                <i class="fas fa-ticket-alt me-2"></i>Evaluasi Program Markom
            </h4>
            <p class="text-muted small mb-0">
                Ukur efektivitas program voucher (Event, Komunitas, Merchant, Residential, dll) berdasarkan kunjungan ber-MOU pada masa berlaku voucher.
            </p>
        </div>
        <a href="{{ route('evaluasi-markom.riwayat') }}" class="btn btn-outline-primary btn-sm px-3 shadow-sm">
            <i class="fas fa-history me-1"></i> Riwayat Evaluasi
        </a>
    </div>

    @if(session('error'))
        <div class="alert alert-danger shadow-sm border-0"><i class="fas fa-exclamation-triangle me-2"></i>{{ session('error') }}</div>
    @endif
    @if($errors->any() || $formErrors)
        <div class="alert alert-danger shadow-sm border-0">
            <ul class="mb-0 ps-3">
                @foreach(($formErrors ?? $errors)->all() as $err)
                    <li>{{ $err }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    {{-- Form Evaluasi --}}
    <div class="card shadow-sm border-0 mb-4 rounded-3">
        <div class="card-header bg-white py-3 border-bottom">
            <h6 class="card-title mb-0 fw-bold text-dark">
                <i class="fas fa-sliders-h text-primary me-2"></i>Data Program
            </h6>
        </div>
        <div class="card-body p-3">
            <form method="GET" action="{{ route('evaluasi-markom.index') }}" id="markomForm">
                <div class="row g-3">
                    <div class="col-md-3">
                        <label class="form-label fw-bold text-dark small mb-1">Jenis Kegiatan <span class="text-danger">*</span></label>
                        <select name="jenis_kegiatan_id" class="form-select" required>
                            <option value="">-- Pilih Jenis Kegiatan --</option>
                            @foreach($jenisList as $j)
                                <option value="{{ $j->id }}" {{ (string) $form['jenis_kegiatan_id'] === (string) $j->id ? 'selected' : '' }}>{{ $j->nama }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="col-md-5">
                        <div class="d-flex justify-content-between align-items-center mb-1">
                            <label for="namaKegiatan" class="form-label fw-bold text-dark small mb-0">
                                Nama Kegiatan (MOU) <span class="text-danger">*</span>
                            </label>
                            <span class="badge bg-info bg-opacity-10 text-info border border-info" style="font-size: 0.7rem;">
                                Koma (,) = ATAU | Plus (+) = DAN
                            </span>
                        </div>
                        <div class="position-relative" id="markomMouWrapper">
                            <div class="input-group">
                                <span class="input-group-text bg-white text-info border-end-0"><i class="fas fa-search"></i></span>
                                <input type="text" name="nama_kegiatan" id="namaKegiatan" class="form-control border-start-0 border-end-0 ps-0"
                                       autocomplete="off" required
                                       placeholder="Ketik nama kegiatan / MOU, contoh: Hkn"
                                       value="{{ $form['nama_kegiatan'] }}">
                                <button class="btn btn-outline-info dropdown-toggle" type="button" id="btnToggleMarkomMou" title="Pilih dari daftar MOU" aria-expanded="false"></button>
                            </div>

                            {{-- Floating Autocomplete Menu Rekomendasi MOU --}}
                            <div id="markomMouDropdownMenu" class="dropdown-menu w-100 shadow-lg border-0 py-0"
                                 style="display: none; max-height: 280px; overflow-y: auto; position: absolute; top: 100%; left: 0; z-index: 1060; margin-top: 3px;">
                                <div class="px-3 py-2 bg-light border-bottom d-flex justify-content-between align-items-center sticky-top">
                                    <span class="small fw-bold text-muted text-uppercase" style="font-size: 0.72rem;">
                                        <i class="fas fa-tags text-info me-1"></i> Rekomendasi MOU (Klik untuk Memilih)
                                    </span>
                                    <span class="badge bg-info bg-opacity-25 text-info small" id="markomMouCountBadge">0 MOU</span>
                                </div>
                                <div id="markomMouListContainer"></div>
                            </div>
                        </div>
                        <div class="form-text small">Ketik kata kunci MOU untuk memunculkan rekomendasi kata, atau klik tombol panah.</div>
                    </div>

                    @if($isMultiCabang)
                    <div class="col-md-4">
                        <label class="form-label fw-bold text-dark small mb-1">Cabang</label>
                        <select name="cabang_id" id="cabangSelect" class="form-select">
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

                    {{-- Voucher --}}
                    <div class="col-12">
                        <label class="form-label fw-bold text-dark small mb-2">
                            Voucher yang Dikeluarkan <span class="text-danger">*</span>
                            <span class="text-muted fw-normal">(centang, lalu isi jumlah per voucher)</span>
                        </label>
                        <div class="row g-2">
                            @foreach($voucherList as $v)
                                @php $checked = array_key_exists($v->id, $selectedVouchers); @endphp
                                <div class="col-md-3 col-sm-6">
                                    <div class="border rounded-3 p-2 h-100">
                                        <div class="form-check mb-1">
                                            <input class="form-check-input voucher-check" type="checkbox" name="voucher_ids[]"
                                                   value="{{ $v->id }}" id="voucher{{ $v->id }}" {{ $checked ? 'checked' : '' }}>
                                            <label class="form-check-label fw-semibold small" for="voucher{{ $v->id }}">{{ $v->nama }}</label>
                                        </div>
                                        <input type="number" min="0" class="form-control form-control-sm voucher-qty"
                                               name="voucher_jumlah[{{ $v->id }}]" placeholder="Jumlah keluar"
                                               value="{{ $checked ? $selectedVouchers[$v->id] : '' }}" {{ $checked ? '' : 'disabled' }}>
                                    </div>
                                </div>
                            @endforeach

                            <div class="col-md-3 col-sm-6">
                                <div class="border rounded-3 p-2 h-100">
                                    <div class="form-check mb-1">
                                        <input class="form-check-input voucher-check" type="checkbox" name="voucher_lain_aktif"
                                               value="1" id="voucherLain" {{ $voucherLain ? 'checked' : '' }}>
                                        <label class="form-check-label fw-semibold small" for="voucherLain">Lainnya (tulis manual)</label>
                                    </div>
                                    <input type="text" maxlength="100" class="form-control form-control-sm mb-1 voucher-qty"
                                           name="voucher_lain_nama" placeholder="Nama voucher"
                                           value="{{ $voucherLain['nama'] ?? '' }}" {{ $voucherLain ? '' : 'disabled' }}>
                                    <input type="number" min="0" class="form-control form-control-sm voucher-qty"
                                           name="voucher_lain_jumlah" placeholder="Jumlah keluar"
                                           value="{{ $voucherLain['jumlah'] ?? '' }}" {{ $voucherLain ? '' : 'disabled' }}>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="col-12 d-flex gap-2">
                        <button type="submit" name="evaluasi" value="1" class="btn btn-primary px-4 shadow-sm">
                            <i class="fas fa-calculator me-1"></i> Evaluasi
                        </button>
                        <a href="{{ route('evaluasi-markom.index') }}" class="btn btn-outline-secondary">
                            <i class="fas fa-undo me-1"></i> Reset
                        </a>
                    </div>
                </div>
            </form>
        </div>
    </div>

    {{-- Hasil Evaluasi --}}
    @if($hasil)
        @include('evaluasi-markom._hasil', ['summary' => $hasil['summary'], 'rows' => $hasil['rows']])

        <form method="POST" action="{{ route('evaluasi-markom.store') }}" class="mb-4"
              onsubmit="return confirm('Simpan hasil evaluasi ini ke riwayat?');">
            @csrf
            <input type="hidden" name="jenis_kegiatan_id" value="{{ $form['jenis_kegiatan_id'] }}">
            <input type="hidden" name="nama_kegiatan" value="{{ $form['nama_kegiatan'] }}">
            <input type="hidden" name="cabang_id" value="{{ $form['cabang_id'] }}">
            <input type="hidden" name="tgl_mulai" value="{{ $form['tgl_mulai'] }}">
            <input type="hidden" name="tgl_selesai" value="{{ $form['tgl_selesai'] }}">
            @foreach($vouchers as $i => $v)
                <input type="hidden" name="vouchers[{{ $i }}][voucher_id]" value="{{ $v['voucher_id'] }}">
                <input type="hidden" name="vouchers[{{ $i }}][nama]" value="{{ $v['nama'] }}">
                <input type="hidden" name="vouchers[{{ $i }}][jumlah]" value="{{ $v['jumlah'] }}">
            @endforeach
            <button type="submit" class="btn btn-success px-4 shadow-sm">
                <i class="fas fa-save me-1"></i> Simpan Evaluasi
            </button>
        </form>
    @endif
</div>

<script id="markomMouOptionsData" type="application/json">{!! json_encode(isset($mouOptions) ? $mouOptions->values()->toArray() : []) !!}</script>
<script>
var allMarkomMouOptions = JSON.parse(document.getElementById('markomMouOptionsData')?.textContent || '[]');
var currentMarkomHighlightedIndex = -1;

function escapeHtmlMarkom(text) {
    var map = { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#039;' };
    return String(text).replace(/[&<>"']/g, function(m) { return map[m]; });
}

function selectMarkomMou(mouName) {
    var input = document.getElementById('namaKegiatan');
    var menu = document.getElementById('markomMouDropdownMenu');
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
    currentMarkomHighlightedIndex = -1;
    input.focus();
}

function renderMarkomMouSuggestions(forceOpen) {
    var input = document.getElementById('namaKegiatan');
    var menu = document.getElementById('markomMouDropdownMenu');
    var container = document.getElementById('markomMouListContainer');
    var badge = document.getElementById('markomMouCountBadge');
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
        ? allMarkomMouOptions.filter(function(opt) { return opt.toLowerCase().indexOf(tokenLower) !== -1; })
        : allMarkomMouOptions;

    if (!forceOpen && !currentToken && document.activeElement !== input) {
        menu.style.display = 'none';
        return;
    }

    currentMarkomHighlightedIndex = -1;
    if (badge) {
        badge.textContent = matched.length + ' MOU';
    }

    var html = '';
    if (matched.length > 0) {
        matched.slice(0, 60).forEach(function(opt, idx) {
            var display = escapeHtmlMarkom(opt);
            if (tokenLower) {
                var regex = new RegExp('(' + tokenLower.replace(/[.*+?^${}()|[\]\\]/g, '\\$&') + ')', 'gi');
                display = display.replace(regex, '<span class="bg-warning bg-opacity-50 text-dark fw-bold px-1 rounded">$1</span>');
            }
            var safeOpt = opt.replace(/'/g, "\\'");
            html += '<a href="javascript:void(0)" class="dropdown-item py-2 px-3 border-bottom border-light text-wrap small markom-mou-item d-flex justify-content-between align-items-center" '
                 + ' data-index="' + idx + '" data-value="' + escapeHtmlMarkom(opt) + '" onclick="selectMarkomMou(\'' + safeOpt + '\')">'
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
    // Aktifkan input jumlah hanya saat voucher dicentang
    document.querySelectorAll('.voucher-check').forEach(function (cb) {
        cb.addEventListener('change', function () {
            cb.closest('.border').querySelectorAll('.voucher-qty').forEach(function (el) {
                el.disabled = !cb.checked;
                if (!cb.checked) { el.value = ''; }
            });
        });
    });

    var input = document.getElementById('namaKegiatan');
    var menu = document.getElementById('markomMouDropdownMenu');
    var toggleBtn = document.getElementById('btnToggleMarkomMou');
    var wrapper = document.getElementById('markomMouWrapper');
    var cabangSelect = document.getElementById('cabangSelect');

    if (input) {
        input.addEventListener('input', function () {
            renderMarkomMouSuggestions(true);
        });

        input.addEventListener('focus', function () {
            renderMarkomMouSuggestions(true);
        });

        input.addEventListener('keydown', function (e) {
            if (!menu || menu.style.display === 'none') return;

            var items = menu.querySelectorAll('.markom-mou-item');
            if (items.length === 0) return;

            if (e.key === 'ArrowDown') {
                e.preventDefault();
                currentMarkomHighlightedIndex = (currentMarkomHighlightedIndex + 1) % items.length;
                updateMarkomHighlight(items);
            } else if (e.key === 'ArrowUp') {
                e.preventDefault();
                currentMarkomHighlightedIndex = (currentMarkomHighlightedIndex - 1 + items.length) % items.length;
                updateMarkomHighlight(items);
            } else if (e.key === 'Enter') {
                if (currentMarkomHighlightedIndex >= 0 && currentMarkomHighlightedIndex < items.length) {
                    e.preventDefault();
                    var selectedVal = items[currentMarkomHighlightedIndex].getAttribute('data-value');
                    selectMarkomMou(selectedVal);
                }
            } else if (e.key === 'Escape') {
                menu.style.display = 'none';
            }
        });
    }

    function updateMarkomHighlight(items) {
        items.forEach(function (el, idx) {
            if (idx === currentMarkomHighlightedIndex) {
                el.classList.add('active', 'bg-info', 'text-white');
                el.scrollIntoView({ block: 'nearest' });
            } else {
                el.classList.remove('active', 'bg-info', 'text-white');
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
                renderMarkomMouSuggestions(true);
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
            fetch('{{ route('evaluasi-markom.mou-suggest') }}?' + params.toString(), {
                headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' }
            })
            .then(function (r) { return r.ok ? r.json() : []; })
            .then(function (data) {
                if (Array.isArray(data) && data.length > 0) {
                    allMarkomMouOptions = data;
                }
                if (menu && menu.style.display === 'block') {
                    renderMarkomMouSuggestions(true);
                }
            })
            .catch(function () {});
        });
    }
});
</script>
@endsection
