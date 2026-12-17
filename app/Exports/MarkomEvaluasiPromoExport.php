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

class MarkomEvaluasiPromoExport implements FromCollection, WithHeadings, WithStyles, WithColumnWidths, WithTitle, WithCustomStartCell
{
    protected Collection $rows;
    protected array $meta;
    protected array $summary;

    /**
     * @param Collection $rows Collection of Kunjungan
     * @param array{
     *     nama_promo: string,
     *     jenis_promo: string,
     *     masa_berlaku: string,
     *     cabang: string,
     *     kelompok_info: string,
     *     target_peserta: int
     * } $meta
     * @param array{
     *     target_peserta: int,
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

            $kelompokNama = $k->kelompokPelanggan?->nama ?? ucfirst((string) ($k->pelanggan?->kelompok_pelanggan ?? '-'));

            return [
                'no'                => $idx + 1,
                'pid'               => $k->pelanggan?->pid ?? '-',
                'nama_pelanggan'    => $k->pelanggan?->nama ?? '-',
                'kelompok'          => $kelompokNama ?: '-',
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
            'Kelompok',
            'Cabang',
            'MOU / Agreement',
            'Tanggal Kunjungan',
            'Pemeriksaan',
            'Biaya (Rp)',
        ];
    }

    public function title(): string
    {
        return 'Evaluasi Promo Markom';
    }

    public function columnWidths(): array
    {
        return [
            'A' => 6,
            'B' => 16,
            'C' => 28,
            'D' => 14,
            'E' => 18,
            'F' => 28,
            'G' => 18,
            'H' => 34,
            'I' => 18,
        ];
    }

    public function styles(Worksheet $sheet): array
    {
        $lastRow = max(6, $sheet->getHighestRow());

        // Baris 1: Judul
        $sheet->mergeCells('A1:I1');
        $sheet->setCellValue('A1', 'EVALUASI PROGRAM MARKOM - PROMO');
        $sheet->getStyle('A1')->applyFromArray([
            'font'      => ['bold' => true, 'size' => 14, 'color' => ['rgb' => 'FFFFFF']],
            'fill'      => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => '198754']],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER],
        ]);
        $sheet->getRowDimension(1)->setRowHeight(28);

        // Baris 2: Sub-metadata
        $metaText = sprintf(
            'Nama Promo: %s | Jenis: %s | Periode: %s | Cabang: %s | Kelompok: %s | Dicetak: %s',
            $this->meta['nama_promo'] ?? '-',
            $this->meta['jenis_promo'] ?? '-',
            $this->meta['masa_berlaku'] ?? '-',
            $this->meta['cabang'] ?? 'Semua Cabang',
            $this->meta['kelompok_info'] ?? 'Semua Kelompok',
            now()->format('d-m-Y H:i')
        );
        $sheet->mergeCells('A2:I2');
        $sheet->setCellValue('A2', $metaText);
        $sheet->getStyle('A2')->applyFromArray([
            'font'      => ['italic' => true, 'size' => 9, 'color' => ['rgb' => '333333']],
            'fill'      => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => 'E8F5E9']],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER],
        ]);
        $sheet->getRowDimension(2)->setRowHeight(18);

        // Baris 3: Info Target
        $targetParts = [];
        if (($this->meta['target_peserta'] ?? 0) > 0) {
            $targetParts[] = 'Target Peserta: ' . number_format($this->meta['target_peserta']) . ' orang';
        }
        if (($this->meta['target_omset'] ?? 0) > 0) {
            $targetParts[] = 'Target Omset: Rp ' . number_format($this->meta['target_omset'], 0, ',', '.');
        }
        $targetText = !empty($targetParts) ? implode(' | ', $targetParts) : 'Target Promo: Belum ditentukan';
        $sheet->mergeCells('A3:I3');
        $sheet->setCellValue('A3', $targetText);
        $sheet->getStyle('A3')->applyFromArray([
            'font'      => ['size' => 9, 'color' => ['rgb' => '222222']],
            'fill'      => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => 'F8F9FA']],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_LEFT],
        ]);
        $sheet->getRowDimension(3)->setRowHeight(18);

        // Baris 4: Ringkasan KPI
        $kpiParts = [];
        if (($this->summary['target_peserta'] ?? 0) > 0) {
            $kpiParts[] = 'Target Peserta: ' . number_format($this->summary['target_peserta']);
        }
        $kpiParts[] = 'Total Kedatangan: ' . number_format($this->summary['total_kedatangan'] ?? 0);
        if (($this->summary['target_omset'] ?? 0) > 0) {
            $kpiParts[] = 'Target Omset: Rp ' . number_format($this->summary['target_omset'], 0, ',', '.');
        }
        $kpiParts[] = 'Total Omset: Rp ' . number_format($this->summary['total_omset'] ?? 0, 0, ',', '.');
        if (($this->summary['persentase_peserta'] ?? null) !== null) {
            $kpiParts[] = 'Capaian Peserta: ' . number_format($this->summary['persentase_peserta'], 2) . '%';
        }
        if (($this->summary['persentase_omset'] ?? null) !== null) {
            $kpiParts[] = 'Capaian Omset: ' . number_format($this->summary['persentase_omset'], 2) . '%';
        }
        $kpiParts[] = 'Keputusan: ' . ($this->summary['keputusan'] ?? '-');
        $kpiText = implode(' | ', $kpiParts);

        $sheet->mergeCells('A4:I4');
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
        $sheet->getStyle('A6:I6')->applyFromArray([
            'font'      => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
            'fill'      => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => '212529']],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER],
        ]);
        $sheet->getRowDimension(6)->setRowHeight(22);

        // Styling data cells
        if ($lastRow >= 7) {
            $sheet->getStyle("A7:B{$lastRow}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
            $sheet->getStyle("D7:D{$lastRow}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
            $sheet->getStyle("G7:G{$lastRow}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
            $sheet->getStyle("I7:I{$lastRow}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);
            $sheet->getStyle("I7:I{$lastRow}")->getNumberFormat()->setFormatCode('#,##0');

            // Border tipis pada tabel data
            $sheet->getStyle("A6:I{$lastRow}")->applyFromArray([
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
