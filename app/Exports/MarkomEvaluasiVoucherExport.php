<?php

namespace App\Exports;

use Carbon\Carbon;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithColumnWidths;
use Maatwebsite\Excel\Concerns\WithCustomStartCell;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Concerns\WithTitle;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class MarkomEvaluasiVoucherExport implements FromCollection, WithHeadings, WithStyles, WithColumnWidths, WithTitle, WithCustomStartCell
{
    protected Collection $rows;
    protected array $meta;
    protected array $summary;

    /**
     * @param Collection $rows Collection of Kunjungan
     * @param array{
     *     nama_kegiatan: string,
     *     jenis_kegiatan: string,
     *     masa_berlaku: string,
     *     cabang: string,
     *     vouchers_info: string
     * } $meta
     * @param array{
     *     total_voucher: int,
     *     total_kedatangan: int,
     *     total_omset: float,
     *     persentase: float|null,
     *     keputusan: string,
     *     alasan: string
     * } $summary
     */
    public function __construct(Collection $rows, array $meta, array $summary)
    {
        $this->rows    = $rows;
        $this->meta    = $meta;
        $this->summary = $summary;
    }

    public function startCell(): string
    {
        return 'A6';
    }

    public function collection(): Collection
    {
        return $this->rows->values()->map(function ($k, $idx) {
            $tgl = $k->tanggal_kunjungan instanceof Carbon
                ? $k->tanggal_kunjungan->format('d-m-Y')
                : ($k->tanggal_kunjungan ? Carbon::parse($k->tanggal_kunjungan)->format('d-m-Y') : '-');

            return [
                'no'                => $idx + 1,
                'pid'               => $k->pelanggan?->pid ?? '-',
                'nama_pelanggan'    => $k->pelanggan?->nama ?? '-',
                'cabang'            => $k->cabang?->nama ?? '-',
                'mou'               => $k->mou ?? '-',
                'tanggal_kunjungan' => $tgl,
                'pemeriksaan'       => $k->pemeriksaan ?? '-',
                'biaya'             => (float) ($k->biaya ?? 0),
            ];
        });
    }

    public function headings(): array
    {
        return [
            'No',
            'PID',
            'Nama Pelanggan',
            'Cabang',
            'MOU / Agreement',
            'Tanggal Kunjungan',
            'Pemeriksaan',
            'Biaya (Rp)',
        ];
    }

    public function title(): string
    {
        return 'Evaluasi Voucher';
    }

    public function columnWidths(): array
    {
        return [
            'A' => 6,
            'B' => 16,
            'C' => 28,
            'D' => 20,
            'E' => 28,
            'F' => 18,
            'G' => 34,
            'H' => 18,
        ];
    }

    public function styles(Worksheet $sheet): array
    {
        $lastRow = max(6, $sheet->getHighestRow());

        // Baris 1: Judul
        $sheet->mergeCells('A1:H1');
        $sheet->setCellValue('A1', 'EVALUASI PROGRAM MARKOM - VOUCHER');
        $sheet->getStyle('A1')->applyFromArray([
            'font'      => ['bold' => true, 'size' => 14, 'color' => ['rgb' => 'FFFFFF']],
            'fill'      => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => '0D6EFD']],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER],
        ]);
        $sheet->getRowDimension(1)->setRowHeight(28);

        // Baris 2: Sub-metadata
        $metaText = sprintf(
            'Kegiatan: %s | Jenis: %s | Periode: %s | Cabang: %s | Dicetak: %s',
            $this->meta['nama_kegiatan'] ?? '-',
            $this->meta['jenis_kegiatan'] ?? '-',
            $this->meta['masa_berlaku'] ?? '-',
            $this->meta['cabang'] ?? 'Semua Cabang',
            now()->format('d-m-Y H:i')
        );
        $sheet->mergeCells('A2:H2');
        $sheet->setCellValue('A2', $metaText);
        $sheet->getStyle('A2')->applyFromArray([
            'font'      => ['italic' => true, 'size' => 9, 'color' => ['rgb' => '333333']],
            'fill'      => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => 'E7F1FF']],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER],
        ]);
        $sheet->getRowDimension(2)->setRowHeight(18);

        // Baris 3: Info Voucher
        $voucherText = 'Daftar Voucher: ' . ($this->meta['vouchers_info'] ?? '-');
        $sheet->mergeCells('A3:H3');
        $sheet->setCellValue('A3', $voucherText);
        $sheet->getStyle('A3')->applyFromArray([
            'font'      => ['size' => 9, 'color' => ['rgb' => '222222']],
            'fill'      => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => 'F8F9FA']],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_LEFT],
        ]);
        $sheet->getRowDimension(3)->setRowHeight(18);

        // Baris 4: Ringkasan KPI
        $persenText = $this->summary['persentase'] !== null ? number_format($this->summary['persentase'], 2) . '%' : 'N/A';
        $kpiText = sprintf(
            'Total Voucher: %s | Total Kedatangan: %s | Persentase: %s | Total Omset: Rp %s | Keputusan: %s (%s)',
            number_format($this->summary['total_voucher'] ?? 0),
            number_format($this->summary['total_kedatangan'] ?? 0),
            $persenText,
            number_format($this->summary['total_omset'] ?? 0, 0, ',', '.'),
            $this->summary['keputusan'] ?? '-',
            $this->summary['alasan'] ?? ''
        );
        $sheet->mergeCells('A4:H4');
        $sheet->setCellValue('A4', $kpiText);
        $sheet->getStyle('A4')->applyFromArray([
            'font'      => ['bold' => true, 'size' => 10, 'color' => ['rgb' => '0F5132']],
            'fill'      => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => 'D1E7DD']],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER],
        ]);
        $sheet->getRowDimension(4)->setRowHeight(22);

        // Baris 5: Kosong pemisah
        $sheet->getRowDimension(5)->setRowHeight(8);

        // Baris 6: Header Tabel Data
        $sheet->getStyle('A6:H6')->applyFromArray([
            'font'      => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
            'fill'      => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => '212529']],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER],
        ]);
        $sheet->getRowDimension(6)->setRowHeight(22);

        // Styling data cells
        if ($lastRow >= 7) {
            $sheet->getStyle("A7:B{$lastRow}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
            $sheet->getStyle("F7:F{$lastRow}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
            $sheet->getStyle("H7:H{$lastRow}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);
            $sheet->getStyle("H7:H{$lastRow}")->getNumberFormat()->setFormatCode('#,##0');

            // Border tipis pada tabel data
            $sheet->getStyle("A6:H{$lastRow}")->applyFromArray([
                'borders' => [
                    'allBorders' => [
                        'borderStyle' => Border::BORDER_THIN,
                        'color'       => ['rgb' => 'D0D5DD'],
                    ],
                ],
            ]);
        }

        return [];
    }
}
