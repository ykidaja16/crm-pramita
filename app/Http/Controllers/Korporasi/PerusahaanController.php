<?php

namespace App\Http\Controllers\Korporasi;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use App\Models\Perusahaan;
use App\Models\JenisBadanUsaha;
use App\Models\JenisKegiatanUsaha;
use App\Models\StatusKerjasama;
use App\Models\Cabang;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Style\Alignment;

class PerusahaanController extends Controller
{
    /**
     * Menampilkan daftar perusahaan rekanan korporasi
     */
    public function index(Request $request)
    {
        $tahun             = (int) $request->get('tahun', date('Y'));
        $search            = trim((string) $request->search);
        $grade             = $request->grade;
        $statusKerjasamaId = $request->status_kerjasama_id;
        $badanUsahaId      = $request->jenis_badan_usaha_id;
        $kegiatanUsahaId   = $request->jenis_kegiatan_usaha_id;
        $cabangId          = $request->cabang_id;
        $sort              = $request->get('sort', 'total_score');
        $direction         = strtolower((string) $request->get('direction', 'desc')) === 'asc' ? 'asc' : 'desc';

        $user = Auth::user();
        $isGlobalUser = in_array($user?->role?->name, ['Super Admin', 'Direktur', 'IT']);
        $accessibleCabangIds = $user ? $user->getAccessibleCabangIds() : [];

        $query = Perusahaan::with(['jenisBadanUsaha', 'jenisKegiatanUsaha', 'statusKerjasama', 'creator', 'cabangs'])
                           ->where('perusahaans.tahun', $tahun);

        // Scope cabang user non-global
        if (!$isGlobalUser && !empty($accessibleCabangIds)) {
            $query->whereHas('cabangs', function ($qc) use ($accessibleCabangIds) {
                $qc->whereIn('cabangs.id', $accessibleCabangIds);
            });
        }

        // Filter Cabang
        if ($cabangId) {
            $query->whereHas('cabangs', function ($qc) use ($cabangId) {
                $qc->where('cabangs.id', $cabangId);
            });
        }

        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('kode_rekanan', 'like', "%{$search}%")
                  ->orWhere('nama_perusahaan', 'like', "%{$search}%")
                  ->orWhere('alamat_perusahaan', 'like', "%{$search}%");
            });
        }

        if ($grade) {
            $query->where('grade', $grade);
        }

        if ($statusKerjasamaId) {
            $query->where('status_kerjasama_id', $statusKerjasamaId);
        }

        if ($badanUsahaId) {
            $query->where('jenis_badan_usaha_id', $badanUsahaId);
        }

        if ($kegiatanUsahaId) {
            $query->where('jenis_kegiatan_usaha_id', $kegiatanUsahaId);
        }

        // Sorting
        switch ($sort) {
            case 'kode_rekanan':
            case 'nama_perusahaan':
            case 'alamat_perusahaan':
            case 'jumlah_karyawan':
            case 'omset_per_tahun':
            case 'total_score':
            case 'grade':
            case 'created_at':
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

        $perusahaans = $query->paginate(20)->withQueryString();

        // Summary Stats (dibatasi sesuai scope cabang user dan tahun aktif)
        $statQuery = Perusahaan::query()->where('tahun', $tahun);
        if (!$isGlobalUser && !empty($accessibleCabangIds)) {
            $statQuery->whereHas('cabangs', function ($qc) use ($accessibleCabangIds) {
                $qc->whereIn('cabangs.id', $accessibleCabangIds);
            });
        }
        if ($cabangId) {
            $statQuery->whereHas('cabangs', function ($qc) use ($cabangId) {
                $qc->where('cabangs.id', $cabangId);
            });
        }

        $allPerusahaan = $statQuery->get();
        $stats = [
            'total'       => $allPerusahaan->count(),
            'grade_a'     => $allPerusahaan->where('grade', 'A')->count(),
            'grade_b'     => $allPerusahaan->where('grade', 'B')->count(),
            'grade_c'     => $allPerusahaan->where('grade', 'C')->count(),
            'grade_d'     => $allPerusahaan->where('grade', 'D')->count(),
            'total_omset' => $allPerusahaan->sum('omset_per_tahun'),
        ];

        $statusKerjasamaList = StatusKerjasama::orderBy('nama')->get();
        $badanUsahaList      = JenisBadanUsaha::orderBy('score')->orderBy('nama')->get();
        $kegiatanUsahaList   = JenisKegiatanUsaha::orderBy('score')->orderBy('nama')->get();
        $cabangList          = $isGlobalUser ? Cabang::orderBy('id')->get() : Cabang::whereIn('id', $accessibleCabangIds)->orderBy('id')->get();

        // Daftar perusahaan untuk searchable datalist & dropdown (tahun aktif)
        $perusahaanOptionsQuery = Perusahaan::where('tahun', $tahun)->orderBy('nama_perusahaan');
        if (!$isGlobalUser && !empty($accessibleCabangIds)) {
            $perusahaanOptionsQuery->whereHas('cabangs', fn($q) => $q->whereIn('cabangs.id', $accessibleCabangIds));
        }
        if ($cabangId) {
            $perusahaanOptionsQuery->whereHas('cabangs', fn($q) => $q->where('cabangs.id', $cabangId));
        }
        $perusahaanOptions = $perusahaanOptionsQuery->get(['id', 'kode_rekanan', 'nama_perusahaan', 'alamat_perusahaan', 'grade']);

        // Tahun mapping yang tersedia
        $availableYears = Perusahaan::distinct()->orderByDesc('tahun')->pluck('tahun')->toArray();
        $currY = (int) date('Y');
        if (!in_array($currY, $availableYears)) $availableYears[] = $currY;
        if (!in_array($currY + 1, $availableYears)) $availableYears[] = $currY + 1;
        rsort($availableYears);
        $availableYears = array_values(array_unique($availableYears));

        return view('korporasi.perusahaan.index', compact(
            'perusahaans',
            'stats',
            'statusKerjasamaList',
            'badanUsahaList',
            'kegiatanUsahaList',
            'cabangList',
            'perusahaanOptions',
            'search',
            'grade',
            'statusKerjasamaId',
            'badanUsahaId',
            'kegiatanUsahaId',
            'cabangId',
            'sort',
            'direction',
            'tahun',
            'availableYears'
        ));
    }

    /**
     * Form tambah perusahaan rekanan baru
     */
    public function create(Request $request)
    {
        $tahun = (int) $request->get('tahun', date('Y'));

        // Auto-generate kode rekanan berikutnya: RKN-0001, dst.
        $last = Perusahaan::withTrashed()->where('tahun', $tahun)->orderBy('id', 'desc')->first();
        $nextNum = $last ? ($last->id + 1) : 1;
        $suggestedKode = 'RKN-' . str_pad($nextNum, 4, '0', STR_PAD_LEFT);

        $badanUsahaList      = JenisBadanUsaha::orderBy('score')->orderBy('nama')->get();
        $kegiatanUsahaList   = JenisKegiatanUsaha::orderBy('score')->orderBy('nama')->get();
        $statusKerjasamaList = StatusKerjasama::all();
        $cabangs             = Cabang::orderBy('id')->get();

        $availableYears = Perusahaan::distinct()->orderByDesc('tahun')->pluck('tahun')->toArray();
        $currY = (int) date('Y');
        if (!in_array($currY, $availableYears)) $availableYears[] = $currY;
        if (!in_array($currY + 1, $availableYears)) $availableYears[] = $currY + 1;
        rsort($availableYears);
        $availableYears = array_values(array_unique($availableYears));

        return view('korporasi.perusahaan.create', compact(
            'suggestedKode',
            'badanUsahaList',
            'kegiatanUsahaList',
            'statusKerjasamaList',
            'cabangs',
            'tahun',
            'availableYears'
        ));
    }

    /**
     * Simpan perusahaan rekanan baru
     */
    public function store(Request $request)
    {
        $tahun = (int) $request->get('tahun', date('Y'));

        $request->validate([
            'kode_rekanan'            => [
                'required', 'string', 'max:50',
                \Illuminate\Validation\Rule::unique('perusahaans')->where(fn ($q) => $q->where('tahun', $tahun)->whereNull('deleted_at'))
            ],
            'tahun'                   => 'required|integer|min:2000|max:2100',
            'nama_perusahaan'         => 'required|string|max:255',
            'alamat_perusahaan'       => 'nullable|string',
            'jenis_badan_usaha_id'    => 'required|exists:jenis_badan_usahas,id',
            'jenis_kegiatan_usaha_id' => 'required|exists:jenis_kegiatan_usahas,id',
            'jumlah_karyawan'         => 'required|numeric|min:0',
            'omset_per_tahun'         => 'required|numeric|min:0',
            'status_kerjasama_id'     => 'required|exists:status_kerjasamas,id',
            'cabang_ids'              => 'required|array|min:1',
            'cabang_ids.*'            => 'exists:cabangs,id',
        ], [
            'kode_rekanan.required'            => 'Kode Rekanan wajib diisi.',
            'kode_rekanan.unique'              => "Kode Rekanan sudah terdaftar pada mapping tahun {$tahun}.",
            'tahun.required'                   => 'Tahun Mapping wajib diisi.',
            'nama_perusahaan.required'         => 'Nama Perusahaan wajib diisi.',
            'jenis_badan_usaha_id.required'    => 'Jenis Badan Usaha wajib dipilih.',
            'jenis_kegiatan_usaha_id.required' => 'Jenis Kegiatan Usaha wajib dipilih.',
            'jumlah_karyawan.required'         => 'Jumlah Karyawan wajib diisi.',
            'omset_per_tahun.required'         => 'Omset Per Tahun wajib diisi.',
            'status_kerjasama_id.required'     => 'Status Kerjasama wajib dipilih.',
            'cabang_ids.required'              => 'Pilih minimal satu Cabang yang dapat mengakses perusahaan ini.',
            'cabang_ids.min'                   => 'Pilih minimal satu Cabang yang dapat mengakses perusahaan ini.',
        ]);

        $badanUsaha    = JenisBadanUsaha::findOrFail($request->jenis_badan_usaha_id);
        $kegiatanUsaha = JenisKegiatanUsaha::findOrFail($request->jenis_kegiatan_usaha_id);

        $scoreBadan    = (int) $badanUsaha->score;
        $scoreKegiatan = (int) $kegiatanUsaha->score;
        $scoreKaryawan = Perusahaan::getScoreJumlahKaryawan((int) $request->jumlah_karyawan);
        $scoreOmset    = Perusahaan::getScoreOmsetPerTahun((float) $request->omset_per_tahun);
        $totalScore    = Perusahaan::calculateTotalScore($scoreBadan, $scoreKegiatan, $scoreKaryawan, $scoreOmset);

        $perusahaan = Perusahaan::create([
            'kode_rekanan'            => strtoupper(trim($request->kode_rekanan)),
            'nama_perusahaan'         => trim($request->nama_perusahaan),
            'tahun'                   => $tahun,
            'alamat_perusahaan'       => trim($request->alamat_perusahaan),
            'jenis_badan_usaha_id'    => $request->jenis_badan_usaha_id,
            'jenis_kegiatan_usaha_id' => $request->jenis_kegiatan_usaha_id,
            'jumlah_karyawan'         => (int) $request->jumlah_karyawan,
            'omset_per_tahun'         => (float) $request->omset_per_tahun,
            'score_badan_usaha'       => $scoreBadan,
            'score_kegiatan_usaha'    => $scoreKegiatan,
            'score_karyawan'          => $scoreKaryawan,
            'score_omset'             => $scoreOmset,
            'total_score'             => $totalScore,
            'status_kerjasama_id'     => $request->status_kerjasama_id,
            'created_by'              => Auth::id(),
        ]);

        // Attach Cabang yang dipilih
        $perusahaan->cabangs()->sync($request->cabang_ids);

        // Recalculate ranking & grade perusahaan untuk tahun ini
        Perusahaan::recalculateAllGrades($tahun);

        return redirect()->route('korporasi.perusahaan.index', ['tahun' => $tahun])
            ->with('success', "Data Perusahaan berhasil ditambahkan ke mapping tahun {$tahun} dan grade telah diperbarui.");
    }

    /**
     * Tampilkan rincian detail perusahaan & riwayat kunjungan
     */
    public function show($id)
    {
        $perusahaan = Perusahaan::with([
            'jenisBadanUsaha',
            'jenisKegiatanUsaha',
            'statusKerjasama',
            'creator',
            'cabangs',
            'kunjungans.statusKunjungan',
            'kunjungans.user',
            'kunjungans.cabang',
        ])->findOrFail($id);

        return view('korporasi.perusahaan.show', compact('perusahaan'));
    }

    /**
     * Form edit perusahaan
     */
    public function edit($id)
    {
        $perusahaan          = Perusahaan::with('cabangs')->findOrFail($id);
        $badanUsahaList      = JenisBadanUsaha::orderBy('score')->orderBy('nama')->get();
        $kegiatanUsahaList   = JenisKegiatanUsaha::orderBy('score')->orderBy('nama')->get();
        $statusKerjasamaList = StatusKerjasama::all();
        $cabangs             = Cabang::orderBy('id')->get();

        $availableYears = Perusahaan::distinct()->orderByDesc('tahun')->pluck('tahun')->toArray();
        $currY = (int) date('Y');
        if (!in_array($currY, $availableYears)) $availableYears[] = $currY;
        if (!in_array($currY + 1, $availableYears)) $availableYears[] = $currY + 1;
        rsort($availableYears);
        $availableYears = array_values(array_unique($availableYears));

        return view('korporasi.perusahaan.edit', compact(
            'perusahaan',
            'badanUsahaList',
            'kegiatanUsahaList',
            'statusKerjasamaList',
            'cabangs',
            'availableYears'
        ));
    }

    /**
     * Perbarui data perusahaan
     */
    public function update(Request $request, $id)
    {
        $perusahaan = Perusahaan::findOrFail($id);
        $tahun = (int) $request->get('tahun', $perusahaan->tahun);

        $request->validate([
            'kode_rekanan'            => [
                'required', 'string', 'max:50',
                \Illuminate\Validation\Rule::unique('perusahaans')->where(fn ($q) => $q->where('tahun', $tahun)->whereNull('deleted_at'))->ignore($id)
            ],
            'tahun'                   => 'required|integer|min:2000|max:2100',
            'nama_perusahaan'         => 'required|string|max:255',
            'alamat_perusahaan'       => 'nullable|string',
            'jenis_badan_usaha_id'    => 'required|exists:jenis_badan_usahas,id',
            'jenis_kegiatan_usaha_id' => 'required|exists:jenis_kegiatan_usahas,id',
            'jumlah_karyawan'         => 'required|numeric|min:0',
            'omset_per_tahun'         => 'required|numeric|min:0',
            'status_kerjasama_id'     => 'required|exists:status_kerjasamas,id',
            'cabang_ids'              => 'required|array|min:1',
            'cabang_ids.*'            => 'exists:cabangs,id',
        ], [
            'kode_rekanan.required'            => 'Kode Rekanan wajib diisi.',
            'kode_rekanan.unique'              => "Kode Rekanan sudah digunakan pada tahun mapping {$tahun}.",
            'tahun.required'                   => 'Tahun Mapping wajib diisi.',
            'nama_perusahaan.required'         => 'Nama Perusahaan wajib diisi.',
            'jenis_badan_usaha_id.required'    => 'Jenis Badan Usaha wajib dipilih.',
            'jenis_kegiatan_usaha_id.required' => 'Jenis Kegiatan Usaha wajib dipilih.',
            'jumlah_karyawan.required'         => 'Jumlah Karyawan wajib diisi.',
            'omset_per_tahun.required'         => 'Omset Per Tahun wajib diisi.',
            'status_kerjasama_id.required'     => 'Status Kerjasama wajib dipilih.',
            'cabang_ids.required'              => 'Pilih minimal satu Cabang yang dapat mengakses perusahaan ini.',
            'cabang_ids.min'                   => 'Pilih minimal satu Cabang yang dapat mengakses perusahaan ini.',
        ]);

        $badanUsaha    = JenisBadanUsaha::findOrFail($request->jenis_badan_usaha_id);
        $kegiatanUsaha = JenisKegiatanUsaha::findOrFail($request->jenis_kegiatan_usaha_id);

        $scoreBadan    = (int) $badanUsaha->score;
        $scoreKegiatan = (int) $kegiatanUsaha->score;
        $scoreKaryawan = Perusahaan::getScoreJumlahKaryawan((int) $request->jumlah_karyawan);
        $scoreOmset    = Perusahaan::getScoreOmsetPerTahun((float) $request->omset_per_tahun);
        $totalScore    = Perusahaan::calculateTotalScore($scoreBadan, $scoreKegiatan, $scoreKaryawan, $scoreOmset);

        $oldTahun = (int) $perusahaan->tahun;

        $perusahaan->update([
            'kode_rekanan'            => strtoupper(trim($request->kode_rekanan)),
            'nama_perusahaan'         => trim($request->nama_perusahaan),
            'tahun'                   => $tahun,
            'alamat_perusahaan'       => trim($request->alamat_perusahaan),
            'jenis_badan_usaha_id'    => $request->jenis_badan_usaha_id,
            'jenis_kegiatan_usaha_id' => $request->jenis_kegiatan_usaha_id,
            'jumlah_karyawan'         => (int) $request->jumlah_karyawan,
            'omset_per_tahun'         => (float) $request->omset_per_tahun,
            'score_badan_usaha'       => $scoreBadan,
            'score_kegiatan_usaha'    => $scoreKegiatan,
            'score_karyawan'          => $scoreKaryawan,
            'score_omset'             => $scoreOmset,
            'total_score'             => $totalScore,
            'status_kerjasama_id'     => $request->status_kerjasama_id,
        ]);

        // Sync Cabang
        $perusahaan->cabangs()->sync($request->cabang_ids);

        // Recalculate ranking & grade
        Perusahaan::recalculateAllGrades($tahun);
        if ($oldTahun !== $tahun) {
            Perusahaan::recalculateAllGrades($oldTahun);
        }

        return redirect()->route('korporasi.perusahaan.index', ['tahun' => $tahun])
            ->with('success', 'Data Perusahaan berhasil diperbarui.');
    }

    /**
     * Hapus perusahaan
     */
    public function destroy($id)
    {
        $perusahaan = Perusahaan::findOrFail($id);
        $tahun = (int) $perusahaan->tahun;
        $perusahaan->delete();

        // Recalculate ranking & grade setelah penghapusan
        Perusahaan::recalculateAllGrades($tahun);

        return redirect()->route('korporasi.perusahaan.index', ['tahun' => $tahun])
            ->with('success', 'Data Perusahaan berhasil dihapus.');
    }

    /**
     * Remapping tahunan: salin data rekanan dari tahun sumber ke tahun tujuan (Persiapan Tahun Baru)
     */
    public function remapping(Request $request)
    {
        $request->validate([
            'tahun_asal'             => 'required|integer|min:2000|max:2100',
            'tahun_tujuan'           => 'required|integer|min:2000|max:2100|different:tahun_asal',
            'status_kerjasama_ids'   => 'nullable|array',
            'status_kerjasama_ids.*' => 'exists:status_kerjasamas,id',
            'mode'                   => 'nullable|in:skip,overwrite',
        ], [
            'tahun_asal.required'    => 'Pilih tahun asal remapping.',
            'tahun_tujuan.required'  => 'Pilih tahun tujuan remapping.',
            'tahun_tujuan.different' => 'Tahun tujuan harus berbeda dari tahun asal.',
        ]);

        $tahunAsal   = (int) $request->tahun_asal;
        $tahunTujuan = (int) $request->tahun_tujuan;
        $statusIds   = $request->status_kerjasama_ids;
        $mode        = $request->get('mode', 'skip');

        $query = Perusahaan::with('cabangs')->where('tahun', $tahunAsal);
        if (!empty($statusIds)) {
            $query->whereIn('status_kerjasama_id', $statusIds);
        }
        $sourcePerusahaans = $query->get();

        if ($sourcePerusahaans->isEmpty()) {
            return back()->with('error', "Tidak ada data perusahaan pada tahun {$tahunAsal} dengan filter status yang dipilih.");
        }

        $totalCopied  = 0;
        $totalUpdated = 0;
        $totalSkipped = 0;
        $authId       = Auth::id();

        \Illuminate\Support\Facades\DB::beginTransaction();
        try {
            foreach ($sourcePerusahaans as $src) {
                $existing = Perusahaan::withTrashed()
                    ->where('kode_rekanan', $src->kode_rekanan)
                    ->where('tahun', $tahunTujuan)
                    ->first();

                if ($existing) {
                    if ($mode === 'overwrite') {
                        if ($existing->trashed()) {
                            $existing->restore();
                        }
                        $existing->update([
                            'nama_perusahaan'         => $src->nama_perusahaan,
                            'alamat_perusahaan'       => $src->alamat_perusahaan,
                            'jenis_badan_usaha_id'    => $src->jenis_badan_usaha_id,
                            'jenis_kegiatan_usaha_id' => $src->jenis_kegiatan_usaha_id,
                            'jumlah_karyawan'         => $src->jumlah_karyawan,
                            'omset_per_tahun'         => $src->omset_per_tahun,
                            'score_badan_usaha'       => $src->score_badan_usaha,
                            'score_kegiatan_usaha'    => $src->score_kegiatan_usaha,
                            'score_karyawan'          => $src->score_karyawan,
                            'score_omset'             => $src->score_omset,
                            'total_score'             => $src->total_score,
                            'status_kerjasama_id'     => $src->status_kerjasama_id,
                        ]);
                        $cabangIds = $src->cabangs->pluck('id')->toArray();
                        $existing->cabangs()->sync($cabangIds);
                        $totalUpdated++;
                    } else {
                        $totalSkipped++;
                    }
                } else {
                    $newP = Perusahaan::create([
                        'kode_rekanan'            => $src->kode_rekanan,
                        'nama_perusahaan'         => $src->nama_perusahaan,
                        'tahun'                   => $tahunTujuan,
                        'alamat_perusahaan'       => $src->alamat_perusahaan,
                        'jenis_badan_usaha_id'    => $src->jenis_badan_usaha_id,
                        'jenis_kegiatan_usaha_id' => $src->jenis_kegiatan_usaha_id,
                        'jumlah_karyawan'         => $src->jumlah_karyawan,
                        'omset_per_tahun'         => $src->omset_per_tahun,
                        'score_badan_usaha'       => $src->score_badan_usaha,
                        'score_kegiatan_usaha'    => $src->score_kegiatan_usaha,
                        'score_karyawan'          => $src->score_karyawan,
                        'score_omset'             => $src->score_omset,
                        'total_score'             => $src->total_score,
                        'status_kerjasama_id'     => $src->status_kerjasama_id,
                        'created_by'              => $authId,
                    ]);
                    $cabangIds = $src->cabangs->pluck('id')->toArray();
                    $newP->cabangs()->sync($cabangIds);
                    $totalCopied++;
                }
            }

            Perusahaan::recalculateAllGrades($tahunTujuan);
            \Illuminate\Support\Facades\DB::commit();

            $msg = "Remapping ke tahun {$tahunTujuan} berhasil diselesaikan! Sebanyak {$totalCopied} rekanan baru berhasil disalin";
            if ($totalUpdated > 0) $msg .= ", {$totalUpdated} diperbarui";
            if ($totalSkipped > 0) $msg .= ", {$totalSkipped} dilewati (sudah ada)";
            $msg .= ". Grade dan ranking tahun {$tahunTujuan} telah dihitung ulang.";

            return redirect()->route('korporasi.perusahaan.index', ['tahun' => $tahunTujuan])
                ->with('success', $msg);
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\DB::rollBack();
            return back()->with('error', 'Terjadi kesalahan saat remapping: ' . $e->getMessage());
        }
    }

    /**
     * Halaman upload / import Excel data perusahaan rekanan
     */
    public function importPage(Request $request)
    {
        $statusKerjasamaList = StatusKerjasama::all();
        $cabangs = Cabang::orderBy('id')->get();

        $defaultTahun = (int) $request->get('tahun', date('Y'));
        $availableYears = Perusahaan::distinct()->orderByDesc('tahun')->pluck('tahun')->toArray();
        $currY = (int) date('Y');
        if (!in_array($currY, $availableYears)) $availableYears[] = $currY;
        if (!in_array($currY + 1, $availableYears)) $availableYears[] = $currY + 1;
        rsort($availableYears);
        $availableYears = array_values(array_unique($availableYears));

        return view('korporasi.perusahaan.import', compact('statusKerjasamaList', 'cabangs', 'defaultTahun', 'availableYears'));
    }

    /**
     * Download template Excel untuk import perusahaan rekanan (7 kolom)
     */
    public function downloadTemplate()
    {
        $spreadsheet = new Spreadsheet();
        
        // Sheet 1: Template Data
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Data Perusahaan');

        $headers = [
            'A1' => 'Kode Rekanan',
            'B1' => 'Nama Perusahaan',
            'C1' => 'Alamat',
            'D1' => 'Jenis Badan Usaha',
            'E1' => 'Jenis Kegiatan Usaha',
            'F1' => 'Jumlah Pegawai',
            'G1' => 'Omset Pertahun',
        ];

        foreach ($headers as $cell => $text) {
            $sheet->setCellValue($cell, $text);
        }

        // Header style
        $headerRange = 'A1:G1';
        $sheet->getStyle($headerRange)->getFont()->setBold(true)->setColor(new \PhpOffice\PhpSpreadsheet\Style\Color('FFFFFFFF'));
        $sheet->getStyle($headerRange)->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setARGB('FF0D6EFD'); // Bootstrap Primary Blue
        $sheet->getStyle($headerRange)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER)->setVertical(Alignment::VERTICAL_CENTER);
        $sheet->getRowDimension(1)->setRowHeight(28);

        // Sample Rows
        $sampleData = [
            ['3411-2100336', 'BPJS KESEHATAN MALANG, PT', 'JL TUMENGGUNG SURYO NO 48', 'BUMN', 'Pelayanan Kesehatan', 646, 9149805000],
            ['3411-2100455', 'HM SAMPOERNA TBK. PT', 'Jl. Rungkut Industri Raya No.18, Surabaya', 'Perusahaan Swasta (PT) lokal', 'IT', 132, 595249000],
            ['3411212298', 'KLINIK NSM MAHAKAM', 'Jl. Mahakam No. 12', 'Lokal', 'Pelayanan Kesehatan', 1575, 511656200],
        ];

        $rowNum = 2;
        foreach ($sampleData as $row) {
            $sheet->setCellValueExplicit('A' . $rowNum, $row[0], \PhpOffice\PhpSpreadsheet\Cell\DataType::TYPE_STRING);
            $sheet->setCellValue('B' . $rowNum, $row[1]);
            $sheet->setCellValue('C' . $rowNum, $row[2]);
            $sheet->setCellValue('D' . $rowNum, $row[3]);
            $sheet->setCellValue('E' . $rowNum, $row[4]);
            $sheet->setCellValue('F' . $rowNum, $row[5]);
            $sheet->setCellValue('G' . $rowNum, $row[6]);
            $rowNum++;
        }

        // Auto size columns
        foreach (range('A', 'G') as $col) {
            $sheet->getColumnDimension($col)->setAutoSize(true);
        }

        // Sheet 2: Referensi Master (Badan Usaha & Kegiatan Usaha)
        $refSheet = $spreadsheet->createSheet();
        $refSheet->setTitle('Referensi Master');

        $refSheet->setCellValue('A1', 'No');
        $refSheet->setCellValue('B1', 'Jenis Badan Usaha (Master)');
        $refSheet->setCellValue('C1', 'Skor Bobot');
        $refSheet->setCellValue('E1', 'No');
        $refSheet->setCellValue('F1', 'Jenis Kegiatan Usaha (Master)');
        $refSheet->setCellValue('G1', 'Skor Bobot');

        $refSheet->getStyle('A1:C1')->getFont()->setBold(true)->setColor(new \PhpOffice\PhpSpreadsheet\Style\Color('FFFFFFFF'));
        $refSheet->getStyle('A1:C1')->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setARGB('FF198754');
        $refSheet->getStyle('E1:G1')->getFont()->setBold(true)->setColor(new \PhpOffice\PhpSpreadsheet\Style\Color('FFFFFFFF'));
        $refSheet->getStyle('E1:G1')->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setARGB('FF0DCAF0');

        $badanUsahas = JenisBadanUsaha::orderBy('score')->orderBy('nama')->get();
        $kegiatanUsahas = JenisKegiatanUsaha::orderBy('score')->orderBy('nama')->get();

        $r = 2;
        foreach ($badanUsahas as $idx => $bu) {
            $refSheet->setCellValue('A' . $r, $idx + 1);
            $refSheet->setCellValue('B' . $r, $bu->nama);
            $refSheet->setCellValue('C' . $r, $bu->score);
            $r++;
        }

        $r = 2;
        foreach ($kegiatanUsahas as $idx => $ku) {
            $refSheet->setCellValue('E' . $r, $idx + 1);
            $refSheet->setCellValue('F' . $r, $ku->nama);
            $refSheet->setCellValue('G' . $r, $ku->score);
            $r++;
        }

        foreach (['A', 'B', 'C', 'E', 'F', 'G'] as $col) {
            $refSheet->getColumnDimension($col)->setAutoSize(true);
        }

        // Return first sheet as active
        $spreadsheet->setActiveSheetIndex(0);

        $filename = 'Template_Import_Perusahaan_Korporasi_' . date('Ymd_His') . '.xlsx';
        $writer = new Xlsx($spreadsheet);

        return response()->streamDownload(function () use ($writer) {
            $writer->save('php://output');
        }, $filename, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Cache-Control' => 'max-age=0',
        ]);
    }

    /**
     * Proses import file Excel data perusahaan rekanan
     */
    public function import(Request $request)
    {
        $request->validate([
            'file_excel'          => 'required|file|mimes:xlsx,xls,csv|max:20480',
            'tahun'               => 'required|integer|min:2000|max:2100',
            'cabang_ids'          => 'required|array|min:1',
            'cabang_ids.*'        => 'exists:cabangs,id',
            'status_kerjasama_id' => 'required|exists:status_kerjasamas,id',
        ], [
            'file_excel.required'          => 'Pilih file Excel yang akan di-upload.',
            'file_excel.mimes'             => 'Format file harus berupa Excel (.xlsx, .xls) atau CSV.',
            'tahun.required'               => 'Pilih Tahun Mapping tujuan import.',
            'cabang_ids.required'          => 'Pilih minimal satu cabang yang memiliki hak akses ke data perusahaan ini.',
            'cabang_ids.min'               => 'Pilih minimal satu cabang yang memiliki hak akses ke data perusahaan ini.',
            'status_kerjasama_id.required' => 'Pilih default status kerjasama.',
        ]);

        $tahun       = (int) $request->tahun;
        $file        = $request->file('file_excel');
        $spreadsheet = IOFactory::load($file->getRealPath());
        $sheet = $spreadsheet->getActiveSheet();
        $rows = $sheet->toArray(null, true, true, false);

        if (count($rows) <= 1) {
            return back()->with('error', 'File Excel kosong atau hanya berisi baris header.');
        }

        // Preload masters for fuzzy/exact matching
        $allBU = JenisBadanUsaha::all();
        $allKU = JenisKegiatanUsaha::all();

        $normalizeStr = function ($str) {
            return strtolower((string) preg_replace('/[^a-zA-Z0-9]/', '', (string)$str));
        };

        $findBU = function ($input) use ($allBU, $normalizeStr) {
            $inputNorm = $normalizeStr($input);
            if ($inputNorm === '') return $allBU->first();

            // Direct check
            foreach ($allBU as $bu) {
                if ($normalizeStr($bu->nama) === $inputNorm) {
                    return $bu;
                }
            }
            // Substring or prefix check
            foreach ($allBU as $bu) {
                $buNorm = $normalizeStr($bu->nama);
                if (str_contains($inputNorm, $buNorm) || str_contains($buNorm, $inputNorm)) {
                    return $bu;
                }
            }
            // Keyword checks
            if (str_contains($inputNorm, 'bumn')) return $allBU->firstWhere('nama', 'BUMN');
            if (str_contains($inputNorm, 'pemerintah') || str_contains($inputNorm, 'dinas') || str_contains($inputNorm, 'puskesmas')) return $allBU->firstWhere('nama', 'Instansi Pemerintah');
            if (str_contains($inputNorm, 'pt') || str_contains($inputNorm, 'swasta')) return $allBU->firstWhere('nama', 'Perusahaan Swasta (PT) lokal');
            if (str_contains($inputNorm, 'universitas') || str_contains($inputNorm, 'sekolah') || str_contains($inputNorm, 'pendidikan') || str_contains($inputNorm, 'lpk')) return $allBU->firstWhere('nama', 'Lembaga Pendidikan');
            if (str_contains($inputNorm, 'yayasan')) return $allBU->firstWhere('nama', 'Yayasan');
            if (str_contains($inputNorm, 'koperasi')) return $allBU->firstWhere('nama', 'Koperasi');
            if (str_contains($inputNorm, 'umkm')) return $allBU->firstWhere('nama', 'UMKM');
            if (str_contains($inputNorm, 'lokal')) return $allBU->firstWhere('nama', 'Lokal');
            if (str_contains($inputNorm, 'nasional')) return $allBU->firstWhere('nama', 'Nasional');

            return $allBU->first();
        };

        $findKU = function ($input) use ($allKU, $normalizeStr) {
            $inputNorm = $normalizeStr($input);
            if ($inputNorm === '') return $allKU->first();

            foreach ($allKU as $ku) {
                if ($normalizeStr($ku->nama) === $inputNorm) {
                    return $ku;
                }
            }
            foreach ($allKU as $ku) {
                $kuNorm = $normalizeStr($ku->nama);
                if (str_contains($inputNorm, $kuNorm) || str_contains($kuNorm, $inputNorm)) {
                    return $ku;
                }
            }
            // Keyword checks
            if (str_contains($inputNorm, 'kesehatan') || str_contains($inputNorm, 'klinik') || str_contains($inputNorm, 'puskesmas')) return $allKU->firstWhere('nama', 'Pelayanan Kesehatan');
            if (str_contains($inputNorm, 'bank') || str_contains($inputNorm, 'finance') || str_contains($inputNorm, 'asuransi') || str_contains($inputNorm, 'insurance')) return $allKU->firstWhere('nama', 'Perbankan, Finance & Insurance');
            if (str_contains($inputNorm, 'manufaktur') || str_contains($inputNorm, 'manufacture') || str_contains($inputNorm, 'pabrik')) return $allKU->firstWhere('nama', 'Manufacture/industri');
            if (str_contains($inputNorm, 'listrik') || str_contains($inputNorm, 'energi')) return $allKU->firstWhere('nama', 'Energi Listrik');
            if (str_contains($inputNorm, 'tambang') || str_contains($inputNorm, 'mining')) return $allKU->firstWhere('nama', 'Pertambangan');
            if (str_contains($inputNorm, 'gas') || str_contains($inputNorm, 'oil')) return $allKU->firstWhere('nama', 'Oil & gas');
            if (str_contains($inputNorm, 'makanan') || str_contains($inputNorm, 'food')) return $allKU->firstWhere('nama', 'Food Industri');
            if (str_contains($inputNorm, 'pendidikan') || str_contains($inputNorm, 'konsultan')) return $allKU->firstWhere('nama', 'Pendidikan & konsultan');
            if (str_contains($inputNorm, 'birokrasi') || str_contains($inputNorm, 'administrasi')) return $allKU->firstWhere('nama', 'Birokrasi/administrasi');
            if (str_contains($inputNorm, 'layanan') || str_contains($inputNorm, 'business') || str_contains($inputNorm, 'service')) return $allKU->firstWhere('nama', 'Business services');
            if (str_contains($inputNorm, 'transport') || str_contains($inputNorm, 'travel')) return $allKU->firstWhere('nama', 'Transportasi');
            if (str_contains($inputNorm, 'kebun') || str_contains($inputNorm, 'agro')) return $allKU->firstWhere('nama', 'Perkebunan & Agroculture');
            if (str_contains($inputNorm, 'tani') || str_contains($inputNorm, 'ikan')) return $allKU->firstWhere('nama', 'Pertanian dan Perikanan');
            if (str_contains($inputNorm, 'konstruksi') || str_contains($inputNorm, 'bangunan')) return $allKU->firstWhere('nama', 'Konstruksi');
            if (str_contains($inputNorm, 'telekomunikasi') || str_contains($inputNorm, 'telko')) return $allKU->firstWhere('nama', 'Telekomunikasi');
            if (str_contains($inputNorm, 'it') || str_contains($inputNorm, 'software') || str_contains($inputNorm, 'komputer')) return $allKU->firstWhere('nama', 'IT');
            if (str_contains($inputNorm, 'sosial') || str_contains($inputNorm, 'masyarakat')) return $allKU->firstWhere('nama', 'Sosial');

            return $allKU->first();
        };

        $totalImported = 0;
        $totalUpdated = 0;
        $authId = Auth::id();
        $selectedCabangs = $request->cabang_ids;
        $defaultStatusId = $request->status_kerjasama_id;

        DB::beginTransaction();
        try {
            for ($i = 1; $i < count($rows); $i++) {
                $row = $rows[$i];
                $kode = trim((string)($row[0] ?? ''));
                $nama = trim((string)($row[1] ?? ''));

                if ($kode === '' && $nama === '') {
                    continue; // skip completely empty rows
                }

                if ($kode === '') {
                    $kode = 'RKN-' . str_pad($i, 5, '0', STR_PAD_LEFT);
                }

                $alamat        = trim((string)($row[2] ?? ''));
                $buInput       = trim((string)($row[3] ?? ''));
                $kuInput       = trim((string)($row[4] ?? ''));
                
                // Parse karyawan
                $karyawanRaw   = preg_replace('/[^0-9]/', '', (string)($row[5] ?? '0'));
                $karyawan      = (int) $karyawanRaw;

                // Parse omset
                $omsetRaw      = preg_replace('/[^0-9.]/', '', str_replace(',', '', (string)($row[6] ?? '0')));
                $omset         = (float) $omsetRaw;

                $buObj = $findBU($buInput);
                $kuObj = $findKU($kuInput);

                $scoreBadan    = (int) $buObj->score;
                $scoreKegiatan = (int) $kuObj->score;
                $scoreKaryawan = Perusahaan::getScoreJumlahKaryawan($karyawan);
                $scoreOmset    = Perusahaan::getScoreOmsetPerTahun($omset);
                $totalScore    = Perusahaan::calculateTotalScore($scoreBadan, $scoreKegiatan, $scoreKaryawan, $scoreOmset);

                $existing = Perusahaan::withTrashed()
                    ->where('kode_rekanan', $kode)
                    ->where('tahun', $tahun)
                    ->first();

                if ($existing) {
                    if ($existing->trashed()) {
                        $existing->restore();
                    }
                    $existing->update([
                        'nama_perusahaan'         => $nama ?: $existing->nama_perusahaan,
                        'alamat_perusahaan'       => $alamat ?: $existing->alamat_perusahaan,
                        'jenis_badan_usaha_id'    => $buObj->id,
                        'jenis_kegiatan_usaha_id' => $kuObj->id,
                        'jumlah_karyawan'         => $karyawan,
                        'omset_per_tahun'         => $omset,
                        'score_badan_usaha'       => $scoreBadan,
                        'score_kegiatan_usaha'    => $scoreKegiatan,
                        'score_karyawan'          => $scoreKaryawan,
                        'score_omset'             => $scoreOmset,
                        'total_score'             => $totalScore,
                    ]);
                    $existing->cabangs()->syncWithoutDetaching($selectedCabangs);
                    $totalUpdated++;
                } else {
                    $newPerusahaan = Perusahaan::create([
                        'kode_rekanan'            => $kode,
                        'nama_perusahaan'         => $nama,
                        'tahun'                   => $tahun,
                        'alamat_perusahaan'       => $alamat,
                        'jenis_badan_usaha_id'    => $buObj->id,
                        'jenis_kegiatan_usaha_id' => $kuObj->id,
                        'jumlah_karyawan'         => $karyawan,
                        'omset_per_tahun'         => $omset,
                        'score_badan_usaha'       => $scoreBadan,
                        'score_kegiatan_usaha'    => $scoreKegiatan,
                        'score_karyawan'          => $scoreKaryawan,
                        'score_omset'             => $scoreOmset,
                        'total_score'             => $totalScore,
                        'status_kerjasama_id'     => $defaultStatusId,
                        'created_by'              => $authId,
                    ]);
                    $newPerusahaan->cabangs()->sync($selectedCabangs);
                    $totalImported++;
                }
            }

            // Recalculate passing grade for companies in target year
            Perusahaan::recalculateAllGrades($tahun);

            DB::commit();

            $cabangNames = Cabang::whereIn('id', $selectedCabangs)->pluck('nama')->join(', ');
            $msg = "Import Excel Berhasil untuk tahun {$tahun}! {$totalImported} data baru ditambahkan, {$totalUpdated} data diperbarui. Hak akses dihubungkan ke cabang: {$cabangNames}. Passing grade (A/B/C/D) telah dihitung ulang.";

            return redirect()->route('korporasi.perusahaan.index', ['tahun' => $tahun])->with('success', $msg);
        } catch (\Exception $e) {
            DB::rollBack();
            return back()->with('error', 'Terjadi kesalahan saat memproses file Excel: ' . $e->getMessage());
        }
    }
}
