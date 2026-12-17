<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Laporan Evaluasi Promo - {{ $meta['nama_promo'] ?? 'Markom' }}</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body {
            font-family: Arial, Helvetica, sans-serif;
            font-size: 10pt;
            color: #212529;
            background: #fff;
            padding: 24px;
        }
        .no-print {
            margin-bottom: 16px;
            padding: 10px 14px;
            background: #f8f9fa;
            border: 1px solid #dee2e6;
            border-radius: 6px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        .btn-print {
            background: #198754;
            color: #fff;
            border: none;
            padding: 8px 16px;
            font-size: 10pt;
            font-weight: 600;
            border-radius: 4px;
            cursor: pointer;
        }
        .btn-close-win {
            background: #6c757d;
            color: #fff;
            border: none;
            padding: 8px 14px;
            font-size: 10pt;
            border-radius: 4px;
            cursor: pointer;
            text-decoration: none;
        }
        .header {
            text-align: center;
            border-bottom: 2px solid #198754;
            padding-bottom: 12px;
            margin-bottom: 16px;
        }
        .header h1 {
            font-size: 16pt;
            color: #198754;
            margin-bottom: 4px;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }
        .header .sub {
            font-size: 10pt;
            color: #495057;
        }
        .header .timestamp {
            font-size: 8.5pt;
            color: #6c757d;
            margin-top: 4px;
        }
        .meta-box {
            display: table;
            width: 100%;
            margin-bottom: 14px;
            background: #f8f9fa;
            border: 1px solid #e9ecef;
            border-radius: 4px;
            padding: 10px;
            font-size: 9.5pt;
        }
        .meta-col {
            display: table-cell;
            width: 50%;
            vertical-align: top;
            padding: 2px 6px;
        }
        .meta-col p { margin-bottom: 4px; }
        .meta-label { font-weight: bold; color: #495057; display: inline-block; width: 140px; }
        .kpi-container {
            display: table;
            width: 100%;
            margin-bottom: 14px;
        }
        .kpi-cell {
            display: table-cell;
            width: 25%;
            padding: 4px;
        }
        .kpi-card {
            border: 1px solid #dee2e6;
            border-radius: 4px;
            padding: 10px;
            text-align: center;
            background: #f8f9fa;
        }
        .kpi-card .label { font-size: 8pt; text-transform: uppercase; color: #6c757d; font-weight: bold; }
        .kpi-card .val { font-size: 13pt; font-weight: bold; color: #198754; margin-top: 3px; }
        .decision-box {
            border: 1px solid #198754;
            background: #d1e7dd;
            color: #0f5132;
            padding: 10px 14px;
            border-radius: 4px;
            margin-bottom: 14px;
        }
        .decision-box.warning {
            border-color: #ffc107;
            background: #fff3cd;
            color: #664d03;
        }
        .decision-box.danger {
            border-color: #dc3545;
            background: #f8d7da;
            color: #842029;
        }
        .decision-title { font-weight: bold; font-size: 11pt; margin-bottom: 3px; }
        .decision-desc { font-size: 9.5pt; line-height: 1.4; }
        table.data-table {
            width: 100%;
            border-collapse: collapse;
            font-size: 9pt;
            margin-top: 8px;
        }
        table.data-table th {
            background: #212529;
            color: #fff;
            padding: 6px 8px;
            text-align: left;
            border: 1px solid #343a40;
            font-size: 8.5pt;
            text-transform: uppercase;
        }
        table.data-table td {
            padding: 5px 8px;
            border: 1px solid #dee2e6;
        }
        table.data-table tr:nth-child(even) { background: #fdfdfd; }
        .text-center { text-align: center; }
        .text-end { text-align: right; }
        .nowrap { white-space: nowrap; }

        @media print {
            body { padding: 0; font-size: 9pt; }
            .no-print { display: none !important; }
            table.data-table th { background: #333 !important; color: #fff !important; -webkit-print-color-adjust: exact; print-color-adjust: exact; }
            .decision-box { -webkit-print-color-adjust: exact; print-color-adjust: exact; }
            .kpi-card { -webkit-print-color-adjust: exact; print-color-adjust: exact; }
            tr { page-break-inside: avoid; }
        }
        @page {
            size: A4 landscape;
            margin: 12mm;
        }
    </style>
</head>
<body>
    <div class="no-print">
        <div><strong>Dokumen Siap Cetak / Simpan PDF</strong> (Ukuran A4 Landscape direkomendasikan)</div>
        <div>
            <button class="btn-print" onclick="window.print()">Cetak / Simpan PDF</button>
            <a href="javascript:window.close()" class="btn-close-win">Tutup</a>
        </div>
    </div>

    <div class="header">
        <h1>Laporan Evaluasi Program Markom - Promo</h1>
        <div class="sub">CRM Pelanggan — Evaluasi Efektivitas Promo Berdasarkan Kunjungan Ber-MOU & Kelompok Pelanggan</div>
        <div class="timestamp">Dicetak pada: {{ now()->translatedFormat('d F Y H:i:s') }}</div>
    </div>

    <div class="meta-box">
        <div class="meta-col">
            <p><span class="meta-label">Nama Promo:</span> <strong>{{ $meta['nama_promo'] ?? '-' }}</strong></p>
            <p><span class="meta-label">Jenis Promo:</span> {{ $meta['jenis_promo'] ?? '-' }}</p>
            <p><span class="meta-label">Cabang:</span> {{ $meta['cabang'] ?? 'Semua Cabang' }}</p>
        </div>
        <div class="meta-col">
            <p><span class="meta-label">Masa Berlaku Promo:</span> {{ $meta['masa_berlaku'] ?? '-' }}</p>
            <p><span class="meta-label">Kelompok Pelanggan:</span> {{ $meta['kelompok_info'] ?? 'Semua Kelompok' }}</p>
            <p>
                <span class="meta-label">Target:</span> 
                Peserta: <strong>{{ ($meta['target_peserta'] ?? 0) > 0 ? number_format($meta['target_peserta']) . ' orang' : '-' }}</strong> | 
                Omset: <strong>{{ ($meta['target_omset'] ?? 0) > 0 ? 'Rp ' . number_format($meta['target_omset'], 0, ',', '.') : '-' }}</strong>
            </p>
        </div>
    </div>

    <div class="kpi-container">
        <div class="kpi-cell">
            <div class="kpi-card">
                <div class="label">Total Kedatangan</div>
                <div class="val">{{ number_format($summary['total_kedatangan'] ?? 0) }}</div>
                @if(($summary['target_peserta'] ?? 0) > 0)
                    <div style="font-size: 8pt; color: #6c757d; margin-top: 2px;">
                        Target: {{ number_format($summary['target_peserta']) }} ({{ $summary['persentase_peserta'] !== null ? number_format($summary['persentase_peserta'], 1) . '%' : '-' }})
                    </div>
                @endif
            </div>
        </div>
        <div class="kpi-cell">
            <div class="kpi-card">
                <div class="label">Total Omset</div>
                <div class="val">Rp {{ number_format($summary['total_omset'] ?? 0, 0, ',', '.') }}</div>
                @if(($summary['target_omset'] ?? 0) > 0)
                    <div style="font-size: 8pt; color: #6c757d; margin-top: 2px;">
                        Target: Rp {{ number_format($summary['target_omset'], 0, ',', '.') }} ({{ $summary['persentase_omset'] !== null ? number_format($summary['persentase_omset'], 1) . '%' : '-' }})
                    </div>
                @endif
            </div>
        </div>
        <div class="kpi-cell">
            <div class="kpi-card">
                <div class="label">Capaian Peserta</div>
                <div class="val">{{ $summary['persentase_peserta'] !== null ? number_format($summary['persentase_peserta'], 1) . '%' : '-' }}</div>
                <div style="font-size: 8pt; color: #6c757d; margin-top: 2px;">{{ ($summary['target_peserta'] ?? 0) > 0 ? number_format($summary['total_kedatangan']) . ' / ' . number_format($summary['target_peserta']) : 'Tanpa Target' }}</div>
            </div>
        </div>
        <div class="kpi-cell">
            <div class="kpi-card">
                <div class="label">Capaian Omset</div>
                <div class="val">{{ $summary['persentase_omset'] !== null ? number_format($summary['persentase_omset'], 1) . '%' : '-' }}</div>
                <div style="font-size: 8pt; color: #6c757d; margin-top: 2px;">{{ ($summary['target_omset'] ?? 0) > 0 ? number_format($summary['persentase_omset'], 1) . '%' : 'Tanpa Target' }}</div>
            </div>
        </div>
    </div>

    @php
        $kep = $summary['keputusan'] ?? '';
        $boxClass = match($kep) {
            'Layak Diulang'       => '',
            'Dipertimbangkan'     => 'warning',
            default               => 'danger',
        };
    @endphp
    <div class="decision-box {{ $boxClass }}">
        <div class="decision-title">Kesimpulan Rekomendasi: {{ $kep }}</div>
        <div class="decision-desc">{{ $summary['alasan'] ?? '-' }}</div>
    </div>

    <table class="data-table">
        <thead>
            <tr>
                <th style="width: 35px;" class="text-center">No</th>
                <th style="width: 80px;">Tanggal</th>
                <th style="width: 100px;">PID</th>
                <th>Nama Pelanggan</th>
                <th style="width: 90px;" class="text-center">Kelompok</th>
                <th style="width: 110px;">Cabang</th>
                <th style="width: 130px;">MOU / Agreement</th>
                <th>Pemeriksaan</th>
                <th style="width: 110px;" class="text-end">Biaya</th>
            </tr>
        </thead>
        <tbody>
            @forelse($rows as $i => $k)
                <tr>
                    <td class="text-center">{{ $i + 1 }}</td>
                    <td class="nowrap">{{ $k->tanggal_kunjungan?->format('d-m-Y') ?? '-' }}</td>
                    <td class="nowrap"><strong>{{ $k->pelanggan?->pid ?? '-' }}</strong></td>
                    <td>{{ $k->pelanggan?->nama ?? '-' }}</td>
                    <td class="text-center">{{ $k->kelompokPelanggan?->nama ?? ucfirst((string) ($k->pelanggan?->kelompok_pelanggan ?? '-')) }}</td>
                    <td>{{ $k->cabang?->nama ?? '-' }}</td>
                    <td>{{ $k->mou ?? '-' }}</td>
                    <td>{{ $k->pemeriksaan ?? '-' }}</td>
                    <td class="text-end nowrap">Rp {{ number_format((float) $k->biaya, 0, ',', '.') }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="9" class="text-center py-4" style="color: #6c757d;">
                        Tidak ada data kunjungan ber-MOU pada masa berlaku promo dan kelompok terpilih.
                    </td>
                </tr>
            @endforelse
        </tbody>
    </table>
</body>
</html>
