<?php

namespace App\Http\Controllers\Korporasi;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use App\Models\KunjunganRekanan;
use App\Models\Perusahaan;
use App\Models\StatusKunjungan;
use App\Models\StatusKerjasama;
use App\Models\Cabang;
use Carbon\Carbon;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;

class KunjunganRekananController extends Controller
{
    /**
     * Menampilkan dashboard matriks pemetaan kunjungan rekanan korporasi & log riwayat
     */
    public function index(Request $request)
    {
        $tahun             = $request->get('tahun', date('Y'));
        $bulan             = $request->bulan;
        $exactPerusahaanId = $request->get('perusahaan_id_exact');
        $perusahaanFilter  = trim((string) $request->get('perusahaan_id', $request->get('perusahaan', '')));
        $statusKunjunganId = $request->status_kunjungan_id;
        $statusKerjasamaId = $request->status_kerjasama_id;
        $grade             = $request->grade;
        $cabangId          = $request->cabang_id;
        $search            = trim((string) $request->search);
        $viewMode          = $request->get('view', 'matriks'); // matriks | log
        $sort              = $request->get('sort', 'total_score');
        $direction         = strtolower((string) $request->get('direction', 'desc')) === 'asc' ? 'asc' : 'desc';

        $user = Auth::user();
        $isGlobalUser = in_array($user?->role?->name, ['Super Admin', 'Direktur', 'IT']);
        $accessibleCabangIds = $user ? $user->getAccessibleCabangIds() : [];

        // ── 1. QUERY MATRIKS PEMETAAN KORPORASI TAHUNAN (Perusahaan x 12 Bulan) ──
        $matriksQuery = Perusahaan::with([
            'jenisBadanUsaha',
            'jenisKegiatanUsaha',
            'statusKerjasama',
            'cabangs',
            'kunjungans' => function ($qk) use ($tahun, $cabangId) {
                if ($tahun) {
                    $qk->whereYear('tanggal_kunjungan', $tahun);
                }
                if ($cabangId) {
                    $qk->where('cabang_id', $cabangId);
                }
                $qk->with(['statusKunjungan', 'user', 'cabang'])->orderBy('tanggal_kunjungan', 'asc');
            }
        ])->where('perusahaans.tahun', $tahun);

        if (!$isGlobalUser && !empty($accessibleCabangIds)) {
            $matriksQuery->whereHas('cabangs', fn($q) => $q->whereIn('cabangs.id', $accessibleCabangIds));
        }

        if ($cabangId) {
            $matriksQuery->whereHas('cabangs', fn($q) => $q->where('cabangs.id', $cabangId));
        }

        if ($exactPerusahaanId && is_numeric($exactPerusahaanId)) {
            $matriksQuery->where('id', $exactPerusahaanId);
        } elseif ($perusahaanFilter !== '') {
            $matriksQuery->where(function ($qp) use ($perusahaanFilter) {
                $qp->where('nama_perusahaan', 'like', "%{$perusahaanFilter}%")
                   ->orWhere('kode_rekanan', 'like', "%{$perusahaanFilter}%");
            });
        }

        if ($grade) {
            $matriksQuery->where('grade', $grade);
        }

        if ($statusKerjasamaId) {
            $matriksQuery->where('status_kerjasama_id', $statusKerjasamaId);
        }

        // Sorting Matriks Rekanan
        switch ($sort) {
            case 'kode_rekanan':
            case 'nama_perusahaan':
            case 'alamat_perusahaan':
            case 'jumlah_karyawan':
            case 'omset_per_tahun':
            case 'total_score':
            case 'grade':
                $matriksQuery->orderBy($sort, $direction);
                break;
            case 'badan_usaha':
                $matriksQuery->leftJoin('jenis_badan_usahas', 'perusahaans.jenis_badan_usaha_id', '=', 'jenis_badan_usahas.id')
                             ->orderBy('jenis_badan_usahas.nama', $direction)
                             ->select('perusahaans.*');
                break;
            case 'kegiatan_usaha':
                $matriksQuery->leftJoin('jenis_kegiatan_usahas', 'perusahaans.jenis_kegiatan_usaha_id', '=', 'jenis_kegiatan_usahas.id')
                             ->orderBy('jenis_kegiatan_usahas.nama', $direction)
                             ->select('perusahaans.*');
                break;
            case 'status_kerjasama':
                $matriksQuery->leftJoin('status_kerjasamas', 'perusahaans.status_kerjasama_id', '=', 'status_kerjasamas.id')
                             ->orderBy('status_kerjasamas.nama', $direction)
                             ->select('perusahaans.*');
                break;
            default:
                $matriksQuery->orderBy('total_score', 'desc')->orderBy('omset_per_tahun', 'desc');
                break;
        }

        $matriksPerusahaans = $matriksQuery->paginate(20)
                                           ->withQueryString();

        // ── 2. QUERY LOG RIWAYAT KUNJUNGAN (Flat Transaction Log) ──
        $query = KunjunganRekanan::with(['perusahaan.cabangs', 'statusKunjungan', 'user', 'cabang']);

        // Scope non-global user
        if (!$isGlobalUser && !empty($accessibleCabangIds)) {
            $query->where(function ($q) use ($accessibleCabangIds) {
                $q->whereIn('cabang_id', $accessibleCabangIds)
                  ->orWhereHas('perusahaan.cabangs', function ($qc) use ($accessibleCabangIds) {
                      $qc->whereIn('cabangs.id', $accessibleCabangIds);
                  });
            });
        }

        if ($cabangId) {
            $query->where(function ($q) use ($cabangId) {
                $q->where('cabang_id', $cabangId)
                  ->orWhereHas('perusahaan.cabangs', function ($qc) use ($cabangId) {
                      $qc->where('cabangs.id', $cabangId);
                  });
            });
        }

        if ($tahun) {
            $query->whereYear('tanggal_kunjungan', $tahun);
        }

        if ($bulan) {
            $query->whereMonth('tanggal_kunjungan', $bulan);
        }

        // Filter Perusahaan Rekanan (bisa exact ID atau pencarian nama/kode)
        if ($exactPerusahaanId && is_numeric($exactPerusahaanId)) {
            $query->where('perusahaan_id', $exactPerusahaanId);
        } elseif ($perusahaanFilter !== '') {
            if (is_numeric($perusahaanFilter)) {
                $query->where('perusahaan_id', $perusahaanFilter);
            } else {
                $query->whereHas('perusahaan', function ($qp) use ($perusahaanFilter) {
                    $qp->where('nama_perusahaan', 'like', "%{$perusahaanFilter}%")
                       ->orWhere('kode_rekanan', 'like', "%{$perusahaanFilter}%");
                });
            }
        }

        if ($statusKunjunganId) {
            $query->where('status_kunjungan_id', $statusKunjunganId);
        }

        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('laporan_kunjungan', 'like', "%{$search}%")
                  ->orWhereHas('perusahaan', function ($qp) use ($search) {
                      $qp->where('nama_perusahaan', 'like', "%{$search}%")
                         ->orWhere('kode_rekanan', 'like', "%{$search}%");
                  });
            });
        }

        $kunjungans = $query->orderBy('tanggal_kunjungan', 'desc')->paginate(20)->withQueryString();

        // Dropdown data
        $perusahaanQuery = Perusahaan::where('tahun', $tahun)->orderBy('nama_perusahaan');
        if (!$isGlobalUser && !empty($accessibleCabangIds)) {
            $perusahaanQuery->whereHas('cabangs', fn($q) => $q->whereIn('cabangs.id', $accessibleCabangIds));
        }
        $perusahaanList      = $perusahaanQuery->get();
        $statusKunjunganList = StatusKunjungan::all();
        $statusKerjasamaList = StatusKerjasama::orderBy('nama')->get();
        $cabangList          = $isGlobalUser ? Cabang::orderBy('id')->get() : Cabang::whereIn('id', $accessibleCabangIds)->orderBy('id')->get();

        // Summary stats tahun terpilih
        $baseStatQuery = KunjunganRekanan::whereYear('tanggal_kunjungan', $tahun);
        if (!$isGlobalUser && !empty($accessibleCabangIds)) {
            $baseStatQuery->where(function ($q) use ($accessibleCabangIds) {
                $q->whereIn('cabang_id', $accessibleCabangIds)
                  ->orWhereHas('perusahaan.cabangs', fn($qc) => $qc->whereIn('cabangs.id', $accessibleCabangIds));
            });
        }
        if ($cabangId) {
            $baseStatQuery->where(function ($q) use ($cabangId) {
                $q->where('cabang_id', $cabangId)
                  ->orWhereHas('perusahaan.cabangs', fn($qc) => $qc->where('cabangs.id', $cabangId));
            });
        }

        $stats = [
            'total_kunjungan'       => (clone $baseStatQuery)->count(),
            'perusahaan_dikunjungi' => (clone $baseStatQuery)->distinct('perusahaan_id')->count('perusahaan_id'),
            'maintenance'           => (clone $baseStatQuery)->whereHas('statusKunjungan', fn($q) => $q->where('nama', 'Maintenance'))->count(),
            'penawaran'             => (clone $baseStatQuery)->whereHas('statusKunjungan', fn($q) => $q->where('nama', 'Penawaran'))->count(),
            'follow_up'             => (clone $baseStatQuery)->whereHas('statusKunjungan', fn($q) => $q->where('nama', 'Follow Up'))->count(),
        ];

        // Format nama perusahaan terpilih untuk input
        $selectedPerusahaanNama = '';
        if ($exactPerusahaanId && is_numeric($exactPerusahaanId)) {
            $found = $perusahaanList->firstWhere('id', $exactPerusahaanId);
            $selectedPerusahaanNama = $found ? $found->nama_perusahaan : '';
        } elseif ($perusahaanFilter !== '') {
            if (is_numeric($perusahaanFilter)) {
                $found = $perusahaanList->firstWhere('id', $perusahaanFilter);
                $selectedPerusahaanNama = $found ? $found->nama_perusahaan : '';
            } else {
                $selectedPerusahaanNama = $perusahaanFilter;
            }
        }
        $perusahaanId = $selectedPerusahaanNama ?: ($exactPerusahaanId ?: '');

        return view('korporasi.kunjungan.index', compact(
            'matriksPerusahaans',
            'kunjungans',
            'perusahaanList',
            'statusKunjunganList',
            'statusKerjasamaList',
            'cabangList',
            'stats',
            'tahun',
            'bulan',
            'perusahaanId',
            'exactPerusahaanId',
            'selectedPerusahaanNama',
            'statusKunjunganId',
            'statusKerjasamaId',
            'grade',
            'cabangId',
            'search',
            'viewMode',
            'sort',
            'direction'
        ));
    }

    /**
     * Export Matriks Pemetaan Kunjungan Rekanan ke Excel (.xlsx)
     */
    public function exportExcel(Request $request)
    {
        ini_set('max_execution_time', 300);
        ini_set('memory_limit', '512M');

        $tahun             = $request->get('tahun', date('Y'));
        $exactPerusahaanId = $request->get('perusahaan_id_exact');
        $perusahaanFilter  = trim((string) $request->get('perusahaan_id', $request->get('perusahaan', '')));
        $statusKerjasamaId = $request->status_kerjasama_id;
        $grade             = $request->grade;
        $cabangId          = $request->cabang_id;
        $sort              = $request->get('sort', 'total_score');
        $direction         = strtolower((string) $request->get('direction', 'desc')) === 'asc' ? 'asc' : 'desc';

        $user = Auth::user();
        $isGlobalUser = in_array($user?->role?->name, ['Super Admin', 'Direktur', 'IT']);
        $accessibleCabangIds = $user ? $user->getAccessibleCabangIds() : [];

        $query = Perusahaan::with([
            'jenisBadanUsaha',
            'jenisKegiatanUsaha',
            'statusKerjasama',
            'cabangs',
            'kunjungans' => function ($qk) use ($tahun, $cabangId) {
                if ($tahun) {
                    $qk->whereYear('tanggal_kunjungan', $tahun);
                }
                if ($cabangId) {
                    $qk->where('cabang_id', $cabangId);
                }
                $qk->with(['statusKunjungan', 'user'])->orderBy('tanggal_kunjungan', 'asc');
            }
        ])->where('perusahaans.tahun', $tahun);

        if (!$isGlobalUser && !empty($accessibleCabangIds)) {
            $query->whereHas('cabangs', fn($q) => $q->whereIn('cabangs.id', $accessibleCabangIds));
        }

        if ($cabangId) {
            $query->whereHas('cabangs', fn($q) => $q->where('cabangs.id', $cabangId));
        }

        if ($exactPerusahaanId && is_numeric($exactPerusahaanId)) {
            $query->where('id', $exactPerusahaanId);
        } elseif ($perusahaanFilter !== '') {
            $query->where(function ($qp) use ($perusahaanFilter) {
                $qp->where('nama_perusahaan', 'like', "%{$perusahaanFilter}%")
                   ->orWhere('kode_rekanan', 'like', "%{$perusahaanFilter}%");
            });
        }

        if ($grade) {
            $query->where('grade', $grade);
        }

        if ($statusKerjasamaId) {
            $query->where('status_kerjasama_id', $statusKerjasamaId);
        }

        // Sorting Matriks Export
        switch ($sort) {
            case 'kode_rekanan':
            case 'nama_perusahaan':
            case 'alamat_perusahaan':
            case 'jumlah_karyawan':
            case 'omset_per_tahun':
            case 'total_score':
            case 'grade':
                $query->orderBy($sort, $direction);
                break;
            case 'badan_usaha':
                $query->leftJoin('jenis_badan_usahas', 'perusahaans.jenis_badan_usaha_id', '=', 'jenis_badan_usahas.id')
                      ->orderBy('jenis_badan_usahas.nama', $direction)
                      ->select('perusahaans.*');
                break;
            case 'kegiatan_usaha':
                $query->leftJoin('jenis_kegiatan_usahas', 'perusahaans.jenis_kegiatan_usaha_id', '=', 'jenis_kegiatan_usahas.id')
                      ->orderBy('jenis_kegiatan_usahas.nama', $direction)
                      ->select('perusahaans.*');
                break;
            case 'status_kerjasama':
                $query->leftJoin('status_kerjasamas', 'perusahaans.status_kerjasama_id', '=', 'status_kerjasamas.id')
                      ->orderBy('status_kerjasamas.nama', $direction)
                      ->select('perusahaans.*');
                break;
            default:
                $query->orderBy('total_score', 'desc')->orderBy('omset_per_tahun', 'desc');
                break;
        }

        $perusahaans = $query->get();

        // Wilayah Pemasaran
        $wilayah = 'SEMUA WILAYAH / NASIONAL';
        if ($cabangId) {
            $c = Cabang::find($cabangId);
            if ($c) {
                $wilayah = strtoupper($c->nama);
            }
        } elseif (!$isGlobalUser && !empty($accessibleCabangIds)) {
            $cNames = Cabang::whereIn('id', $accessibleCabangIds)->pluck('nama')->toArray();
            $wilayah = strtoupper(implode(' / ', $cNames));
        }

        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle("Matriks Kunjungan $tahun");

        // Title Block (Baris 1 - 3)
        $sheet->setCellValue('A1', 'PEMETAAN POTENSI PASAR KORPORASI');
        $sheet->setCellValue('A2', "WILAYAH PEMASARAN $wilayah");
        $sheet->setCellValue('A3', "TAHUN: $tahun");

        $sheet->mergeCells('A1:AU1');
        $sheet->mergeCells('A2:AU2');

        $sheet->getStyle('A1')->getFont()->setBold(true)->setSize(14);
        $sheet->getStyle('A2')->getFont()->setBold(true)->setSize(12);
        $sheet->getStyle('A3')->getFont()->setBold(true)->setSize(11);
        $sheet->getStyle('A1:A2')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);

        // Header Tetap Perusahaan (Kolom 1 s/d 11: A - K)
        $fixedHeaders = [
            1  => 'No',
            2  => 'Kode Rekanan',
            3  => 'Nama Perusahaan',
            4  => 'Alamat',
            5  => 'Jenis Badan Usaha',
            6  => 'Jenis Kegiatan Usaha',
            7  => 'Jumlah',
            8  => 'Omset / Tahun',
            9  => 'Total Score',
            10 => 'Grade',
            11 => "Status Kerjasama\nAktif/Potensial/\nNon Aktif/Lose"
        ];

        foreach ($fixedHeaders as $colIdx => $text) {
            $colLetter = Coordinate::stringFromColumnIndex($colIdx);
            $sheet->setCellValue("{$colLetter}4", $text);
            $sheet->mergeCells("{$colLetter}4:{$colLetter}5");
        }

        // Header Bulan (12 Bulan x 3 Kolom = Kolom 12 s/d 47: L - AU)
        $namaBulan = [
            1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
            5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
            9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember'
        ];

        $startCol = 12;
        foreach ($namaBulan as $mNum => $mName) {
            $colTgl     = Coordinate::stringFromColumnIndex($startCol);
            $colStatus  = Coordinate::stringFromColumnIndex($startCol + 1);
            $colLaporan = Coordinate::stringFromColumnIndex($startCol + 2);

            // Baris 4: Nama Bulan (Merge 3 Kolom)
            $sheet->setCellValue("{$colTgl}4", $mName);
            $sheet->mergeCells("{$colTgl}4:{$colLaporan}4");

            // Baris 5: Sub Header
            $sheet->setCellValue("{$colTgl}5", 'Tgl Kunjungan');
            $sheet->setCellValue("{$colStatus}5", 'Status');
            $sheet->setCellValue("{$colLaporan}5", 'Laporan');

            $startCol += 3;
        }

        // Header Formatting
        $headerRange = 'A4:AU5';
        $sheet->getStyle($headerRange)->getFont()->setBold(true);
        $sheet->getStyle($headerRange)->getAlignment()
              ->setHorizontal(Alignment::HORIZONTAL_CENTER)
              ->setVertical(Alignment::VERTICAL_CENTER)
              ->setWrapText(true);
        $sheet->getStyle($headerRange)->getFill()
              ->setFillType(Fill::FILL_SOLID)
              ->getStartColor()->setARGB('FFF2F2F2');

        // Kolom E & F (Jenis Badan Usaha & Jenis Kegiatan Usaha) highlight kuning soft seperti di excel
        $sheet->getStyle('E4:F5')->getFill()
              ->setFillType(Fill::FILL_SOLID)
              ->getStartColor()->setARGB('FFFFFF00');

        // Mengisi Data Baris per Perusahaan (Baris 6+)
        $rowNum = 6;
        foreach ($perusahaans as $idx => $p) {
            $sheet->setCellValue("A{$rowNum}", $idx + 1);
            $sheet->setCellValueExplicit("B{$rowNum}", (string) $p->kode_rekanan, \PhpOffice\PhpSpreadsheet\Cell\DataType::TYPE_STRING);
            $sheet->setCellValue("C{$rowNum}", $p->nama_perusahaan);
            $sheet->setCellValue("D{$rowNum}", $p->alamat_perusahaan ?: '-');
            $sheet->setCellValue("E{$rowNum}", $p->jenisBadanUsaha?->nama ?: '-');
            $sheet->setCellValue("F{$rowNum}", $p->jenisKegiatanUsaha?->nama ?: '-');
            $sheet->setCellValue("G{$rowNum}", $p->jumlah_karyawan ?: 0);
            $sheet->setCellValue("H{$rowNum}", $p->omset_per_tahun ?: 0);
            $sheet->setCellValue("I{$rowNum}", $p->total_score ?: 0);
            $sheet->setCellValue("J{$rowNum}", $p->grade ?: '-');
            $sheet->setCellValue("K{$rowNum}", $p->statusKerjasama?->nama ?: '-');

            // Kelompokkan kunjungan per bulan (1 - 12)
            $visitsByMonth = $p->kunjungans->groupBy(function ($k) {
                return (int) date('n', strtotime($k->tanggal_kunjungan));
            });

            $mCol = 12;
            for ($m = 1; $m <= 12; $m++) {
                $colTgl     = Coordinate::stringFromColumnIndex($mCol);
                $colStatus  = Coordinate::stringFromColumnIndex($mCol + 1);
                $colLaporan = Coordinate::stringFromColumnIndex($mCol + 2);

                $mVisits = $visitsByMonth->get($m);
                if ($mVisits && $mVisits->count() > 0) {
                    $tglArr  = [];
                    $statArr = [];
                    $lapArr  = [];
                    foreach ($mVisits as $v) {
                        $tglArr[]  = Carbon::parse($v->tanggal_kunjungan)->format('d/m/Y');
                        $statArr[] = $v->statusKunjungan?->nama ?: '-';
                        $lapArr[]  = $v->laporan_kunjungan ?: '-';
                    }
                    $sheet->setCellValue("{$colTgl}{$rowNum}", implode("\n", $tglArr));
                    $sheet->setCellValue("{$colStatus}{$rowNum}", implode("\n", $statArr));
                    $sheet->setCellValue("{$colLaporan}{$rowNum}", implode("\n", $lapArr));
                } else {
                    $sheet->setCellValue("{$colTgl}{$rowNum}", '');
                    $sheet->setCellValue("{$colStatus}{$rowNum}", '');
                    $sheet->setCellValue("{$colLaporan}{$rowNum}", '');
                }

                $mCol += 3;
            }

            // Cell styling per row
            $sheet->getStyle("A{$rowNum}:B{$rowNum}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
            $sheet->getStyle("G{$rowNum}")->getNumberFormat()->setFormatCode('#,##0');
            $sheet->getStyle("H{$rowNum}")->getNumberFormat()->setFormatCode('"Rp "#,##0');
            $sheet->getStyle("I{$rowNum}:K{$rowNum}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);

            $rowNum++;
        }

        $lastRow = $rowNum - 1;
        if ($lastRow >= 6) {
            $sheet->getStyle("A4:AU{$lastRow}")->getBorders()->getAllBorders()->setBorderStyle(Border::BORDER_THIN)->getColor()->setARGB('FFBFBFBF');
            $sheet->getStyle("A4:AU{$lastRow}")->getAlignment()->setWrapText(true);
            $sheet->getStyle("A6:AU{$lastRow}")->getAlignment()->setVertical(Alignment::VERTICAL_CENTER);
        }

        // Lebar Kolom
        $sheet->getColumnDimension('A')->setWidth(6);
        $sheet->getColumnDimension('B')->setWidth(16);
        $sheet->getColumnDimension('C')->setWidth(32);
        $sheet->getColumnDimension('D')->setWidth(26);
        $sheet->getColumnDimension('E')->setWidth(22);
        $sheet->getColumnDimension('F')->setWidth(24);
        $sheet->getColumnDimension('G')->setWidth(10);
        $sheet->getColumnDimension('H')->setWidth(18);
        $sheet->getColumnDimension('I')->setWidth(12);
        $sheet->getColumnDimension('J')->setWidth(8);
        $sheet->getColumnDimension('K')->setWidth(16);

        for ($c = 12; $c <= 47; $c++) {
            $cLetter = Coordinate::stringFromColumnIndex($c);
            $remainder = ($c - 12) % 3;
            if ($remainder === 0) {
                $sheet->getColumnDimension($cLetter)->setWidth(13); // Tgl
            } elseif ($remainder === 1) {
                $sheet->getColumnDimension($cLetter)->setWidth(15); // Status
            } else {
                $sheet->getColumnDimension($cLetter)->setWidth(28); // Laporan
            }
        }

        $filename = "Pemetaan_Potensi_Korporasi_{$tahun}_" . date('Ymd_His') . ".xlsx";
        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header('Content-Disposition: attachment;filename="' . $filename . '"');
        header('Cache-Control: max-age=0');

        $writer = new Xlsx($spreadsheet);
        $writer->save('php://output');
        exit;
    }

    /**
     * Form tambah kunjungan baru
     */
    public function create(Request $request)
    {
        $selectedPerusahaanId = $request->perusahaan_id;
        $tahun = $request->get('tahun', date('Y'));
        $bulan = $request->get('bulan');
        
        $defaultDate = date('Y-m-d');
        if ($bulan && $tahun) {
            $day = min((int)date('d'), 28);
            $defaultDate = sprintf('%04d-%02d-%02d', $tahun, $bulan, $day);
        }

        $user = Auth::user();
        $isGlobalUser = in_array($user?->role?->name, ['Super Admin', 'Direktur', 'IT']);
        $accessibleCabangIds = $user ? $user->getAccessibleCabangIds() : [];

        $perusahaanQuery = Perusahaan::with('cabangs')->where('tahun', $tahun)->orderBy('nama_perusahaan');
        if (!$isGlobalUser && !empty($accessibleCabangIds)) {
            $perusahaanQuery->whereHas('cabangs', fn($q) => $q->whereIn('cabangs.id', $accessibleCabangIds));
        }
        $perusahaanList      = $perusahaanQuery->get();
        $statusKunjunganList = StatusKunjungan::all();
        $cabangs             = $isGlobalUser ? Cabang::orderBy('id')->get() : Cabang::whereIn('id', $accessibleCabangIds)->orderBy('id')->get();

        $selectedPerusahaan = $selectedPerusahaanId ? $perusahaanList->firstWhere('id', $selectedPerusahaanId) : null;

        return view('korporasi.kunjungan.create', compact(
            'selectedPerusahaanId',
            'selectedPerusahaan',
            'perusahaanList',
            'statusKunjunganList',
            'cabangs',
            'defaultDate',
            'tahun'
        ));
    }

    /**
     * Simpan data kunjungan
     */
    /**
     * Simpan data kunjungan
     */
    public function store(Request $request)
    {
        $user = Auth::user();
        $isGlobalUser = in_array($user?->role?->name, ['Super Admin', 'Direktur', 'IT']);
        $accessibleCabangIds = $user ? $user->getAccessibleCabangIds() : [];

        // Fallback jika perusahaan_id kosong tapi perusahaan_search diisi
        if (!$request->filled('perusahaan_id') && $request->filled('perusahaan_search')) {
            $searchVal = trim($request->perusahaan_search);
            $found = Perusahaan::where('nama_perusahaan', $searchVal)
                ->orWhere('kode_rekanan', $searchVal)
                ->first();
            if ($found) {
                $request->merge(['perusahaan_id' => $found->id]);
            }
        }

        // 2 Langkah Verifikasi Cabang Pelaksana:
        // 1. Verifikasi cabang yang dapat mengakses Perusahaan
        // 2. Verifikasi cabang yang dapat diakses oleh User
        $perusahaan = $request->filled('perusahaan_id') ? Perusahaan::with('cabangs')->find($request->perusahaan_id) : null;
        $intersectCabangIds = [];
        if ($perusahaan) {
            $pCabangIds = $perusahaan->cabangs->pluck('id')->toArray();
            $userCabangIds = $isGlobalUser ? Cabang::pluck('id')->toArray() : $accessibleCabangIds;
            $intersectCabangIds = !empty($pCabangIds) ? array_values(array_intersect($pCabangIds, $userCabangIds)) : $userCabangIds;

            // Jika belum dipilih tapi hanya ada 1 cabang beririsan, auto-set
            if (!$request->filled('cabang_id') && count($intersectCabangIds) === 1) {
                $request->merge(['cabang_id' => $intersectCabangIds[0]]);
            }
        }

        $request->validate([
            'perusahaan_id'       => 'required|exists:perusahaans,id',
            'cabang_id'           => 'required|exists:cabangs,id',
            'tanggal_kunjungan'   => 'required|date',
            'status_kunjungan_id' => 'required|exists:status_kunjungans,id',
            'laporan_kunjungan'   => 'nullable|string',
        ], [
            'perusahaan_id.required'       => 'Perusahaan Rekanan wajib dipilih.',
            'perusahaan_id.exists'         => 'Perusahaan Rekanan tidak valid. Silakan pilih dari daftar pencarian.',
            'cabang_id.required'           => 'Cabang Pelaksana Kunjungan wajib dipilih.',
            'cabang_id.exists'             => 'Cabang Pelaksana tidak valid.',
            'tanggal_kunjungan.required'   => 'Tanggal Kunjungan wajib diisi.',
            'status_kunjungan_id.required' => 'Status Kunjungan wajib dipilih.',
        ]);

        if (!empty($intersectCabangIds) && !in_array((int)$request->cabang_id, $intersectCabangIds)) {
            return back()->withInput()->withErrors([
                'cabang_id' => 'Cabang yang dipilih tidak valid. Hanya cabang yang dapat mengakses perusahaan ini dan tercakup dalam akses akun Anda yang diizinkan.'
            ]);
        }

        KunjunganRekanan::create([
            'perusahaan_id'       => $request->perusahaan_id,
            'tanggal_kunjungan'   => $request->tanggal_kunjungan,
            'status_kunjungan_id' => $request->status_kunjungan_id,
            'cabang_id'           => $request->cabang_id,
            'laporan_kunjungan'   => $request->laporan_kunjungan,
            'user_id'             => Auth::id(),
        ]);

        return redirect()->route('korporasi.kunjungan.index', ['tahun' => date('Y', strtotime($request->tanggal_kunjungan))])
            ->with('success', 'Data Kunjungan Rekanan berhasil dicatat.');
    }

    /**
     * Form edit kunjungan
     */
    public function edit($id)
    {
        $kunjungan = KunjunganRekanan::with('perusahaan.cabangs')->findOrFail($id);
        $user = Auth::user();
        $isGlobalUser = in_array($user?->role?->name, ['Super Admin', 'Direktur', 'IT']);
        $accessibleCabangIds = $user ? $user->getAccessibleCabangIds() : [];

        $perusahaanQuery = Perusahaan::with('cabangs')->orderBy('nama_perusahaan');
        if (!$isGlobalUser && !empty($accessibleCabangIds)) {
            $perusahaanQuery->whereHas('cabangs', fn($q) => $q->whereIn('cabangs.id', $accessibleCabangIds));
        }
        $perusahaanList      = $perusahaanQuery->get();
        $statusKunjunganList = StatusKunjungan::all();
        $cabangs             = $isGlobalUser ? Cabang::orderBy('id')->get() : Cabang::whereIn('id', $accessibleCabangIds)->orderBy('id')->get();

        return view('korporasi.kunjungan.edit', compact(
            'kunjungan',
            'perusahaanList',
            'statusKunjunganList',
            'cabangs'
        ));
    }

    /**
     * Update data kunjungan
     */
    public function update(Request $request, $id)
    {
        $kunjungan = KunjunganRekanan::findOrFail($id);
        $user = Auth::user();
        $isGlobalUser = in_array($user?->role?->name, ['Super Admin', 'Direktur', 'IT']);
        $accessibleCabangIds = $user ? $user->getAccessibleCabangIds() : [];

        // Fallback jika perusahaan_id kosong tapi perusahaan_search diisi
        if (!$request->filled('perusahaan_id') && $request->filled('perusahaan_search')) {
            $searchVal = trim($request->perusahaan_search);
            $found = Perusahaan::where('nama_perusahaan', $searchVal)
                ->orWhere('kode_rekanan', $searchVal)
                ->first();
            if ($found) {
                $request->merge(['perusahaan_id' => $found->id]);
            }
        }

        // 2 Langkah Verifikasi Cabang Pelaksana:
        $perusahaan = $request->filled('perusahaan_id') ? Perusahaan::with('cabangs')->find($request->perusahaan_id) : null;
        $intersectCabangIds = [];
        if ($perusahaan) {
            $pCabangIds = $perusahaan->cabangs->pluck('id')->toArray();
            $userCabangIds = $isGlobalUser ? Cabang::pluck('id')->toArray() : $accessibleCabangIds;
            $intersectCabangIds = !empty($pCabangIds) ? array_values(array_intersect($pCabangIds, $userCabangIds)) : $userCabangIds;

            if (!$request->filled('cabang_id') && count($intersectCabangIds) === 1) {
                $request->merge(['cabang_id' => $intersectCabangIds[0]]);
            }
        }

        $request->validate([
            'perusahaan_id'       => 'required|exists:perusahaans,id',
            'cabang_id'           => 'required|exists:cabangs,id',
            'tanggal_kunjungan'   => 'required|date',
            'status_kunjungan_id' => 'required|exists:status_kunjungans,id',
            'laporan_kunjungan'   => 'nullable|string',
        ], [
            'perusahaan_id.required'       => 'Perusahaan Rekanan wajib dipilih.',
            'perusahaan_id.exists'         => 'Perusahaan Rekanan tidak valid. Silakan pilih dari daftar pencarian.',
            'cabang_id.required'           => 'Cabang Pelaksana Kunjungan wajib dipilih.',
            'cabang_id.exists'             => 'Cabang Pelaksana tidak valid.',
            'tanggal_kunjungan.required'   => 'Tanggal Kunjungan wajib diisi.',
            'status_kunjungan_id.required' => 'Status Kunjungan wajib dipilih.',
        ]);

        if (!empty($intersectCabangIds) && !in_array((int)$request->cabang_id, $intersectCabangIds)) {
            return back()->withInput()->withErrors([
                'cabang_id' => 'Cabang yang dipilih tidak valid. Hanya cabang yang dapat mengakses perusahaan ini dan tercakup dalam akses akun Anda yang diizinkan.'
            ]);
        }

        $kunjungan->update([
            'perusahaan_id'       => $request->perusahaan_id,
            'tanggal_kunjungan'   => $request->tanggal_kunjungan,
            'status_kunjungan_id' => $request->status_kunjungan_id,
            'cabang_id'           => $request->cabang_id,
            'laporan_kunjungan'   => $request->laporan_kunjungan,
        ]);

        return redirect()->route('korporasi.kunjungan.index', ['tahun' => date('Y', strtotime($request->tanggal_kunjungan))])
            ->with('success', 'Data Kunjungan Rekanan berhasil diperbarui.');
    }

    /**
     * Hapus data kunjungan
     */
    public function destroy($id)
    {
        $kunjungan = KunjunganRekanan::findOrFail($id);
        $kunjungan->delete();

        return redirect()->route('korporasi.kunjungan.index')
            ->with('success', 'Data Kunjungan Rekanan berhasil dihapus.');
    }
}
