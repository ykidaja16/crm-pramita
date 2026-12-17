<?php

namespace App\Http\Controllers;

use App\Exports\MarkomEvaluasiPromoExport;
use App\Models\Cabang;
use App\Models\KelompokPelanggan;
use App\Models\Kunjungan;
use App\Models\MarkomEvaluasiPromo;
use App\Models\MarkomJenisPromo;
use App\Models\MarkomPengaturan;
use App\Models\Pelanggan;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

/**
 * Evaluasi Promo Markom: mengukur efektivitas program promo (Terbuka, Silent, Special Day)
 * berdasarkan kunjungan ber-MOU dan kelompok pelanggan (Klinisi / Mandiri).
 */
class EvaluasiPromoMarkomController extends Controller
{
    private const PER_PAGE = 50;

    /**
     * Halaman utama: form + hasil evaluasi promo.
     */
    public function index(Request $request): View
    {
        $this->authorizeMenu();

        [$cabangs, $isMultiCabang, $selectedCabangId, $effectiveCabangIds] = $this->resolveCabang($request->input('cabang_id'));

        $isEvaluated = $request->boolean('evaluasi_submitted') || $request->has('evaluasi');
        $hasil = null;
        $errors = [];

        $rawOmset = str_replace(['Rp', 'rp', '.', ' '], '', (string) $request->input('target_omset', '0'));
        $rawOmset = str_replace(',', '.', $rawOmset);
        $targetOmset = max(0.0, (float) $rawOmset);

        $form = [
            'jenis_promo_id'     => $request->input('jenis_promo_id'),
            'nama_promo'         => trim((string) $request->input('nama_promo', '')),
            'tgl_mulai'          => $request->input('tgl_mulai', now()->startOfMonth()->format('Y-m-d')),
            'tgl_selesai'        => $request->input('tgl_selesai', now()->format('Y-m-d')),
            'cabang_id'          => $selectedCabangId,
            'kelompok_pelanggan' => (array) $request->input('kelompok_pelanggan', ['mandiri', 'klinisi']),
            'target_peserta'     => max(0, (int) $request->input('target_peserta', 0)),
            'target_omset'       => $targetOmset,
        ];

        if ($isEvaluated) {
            $validator = Validator::make($form, [
                'jenis_promo_id'     => ['required', 'exists:markom_jenis_promos,id'],
                'nama_promo'         => ['required', 'string', 'max:255'],
                'tgl_mulai'          => ['required', 'date'],
                'tgl_selesai'        => ['required', 'date', 'after_or_equal:tgl_mulai'],
                'target_peserta'     => ['nullable', 'integer', 'min:0'],
                'target_omset'       => ['nullable', 'numeric', 'min:0'],
                'kelompok_pelanggan' => ['required', 'array', 'min:1'],
                'kelompok_pelanggan.*' => ['in:klinisi,mandiri'],
            ], [
                'jenis_promo_id.required'     => 'Jenis Promo wajib dipilih.',
                'nama_promo.required'         => 'Nama Promo / Kata Kunci MOU wajib diisi.',
                'tgl_mulai.required'          => 'Tanggal mulai masa berlaku promo wajib diisi.',
                'tgl_selesai.required'        => 'Tanggal selesai masa berlaku promo wajib diisi.',
                'tgl_selesai.after_or_equal'  => 'Tanggal selesai tidak boleh lebih awal dari tanggal mulai.',
                'kelompok_pelanggan.required' => 'Pilih minimal satu Kelompok Pelanggan (Klinisi / Mandiri).',
            ]);

            if ($validator->fails()) {
                $errors = $validator->errors()->all();
            } else {
                $hasil = $this->runEvaluasi(
                    $form['nama_promo'],
                    $form['tgl_mulai'],
                    $form['tgl_selesai'],
                    $effectiveCabangIds,
                    $form['kelompok_pelanggan'],
                    $form['target_peserta'],
                    $form['target_omset'],
                    true
                );
            }
        }

        return view('evaluasi-promo-markom.index', [
            'cabangs'          => $cabangs,
            'isMultiCabang'    => $isMultiCabang,
            'jenisList'        => MarkomJenisPromo::where('is_active', true)->orderBy('nama')->get(),
            'mouOptions'       => $this->getMouOptions($effectiveCabangIds),
            'form'             => $form,
            'hasil'            => $hasil,
            'formErrors'       => $errors,
        ]);
    }

    /**
     * Ambil seluruh opsi unik MOU dari data kunjungan.
     *
     * @param array<int, int> $effectiveCabangIds
     * @return \Illuminate\Support\Collection<int, string>
     */
    private function getMouOptions(array $effectiveCabangIds = []): \Illuminate\Support\Collection
    {
        $query = Kunjungan::query()
            ->whereNotNull('mou')
            ->where('mou', '!=', '');

        if (!empty($effectiveCabangIds)) {
            $query->whereIn('cabang_id', $effectiveCabangIds);
        }

        $rawList = $query->distinct()->limit(500)->pluck('mou');

        $options = collect();
        foreach ($rawList as $item) {
            foreach (explode(',', (string) $item) as $part) {
                $trimmed = trim($part);
                if ($trimmed !== '') {
                    $options->push($trimmed);
                }
            }
        }

        return $options->unique()->sort()->values();
    }

    /**
     * Autocomplete nama promo dari kolom MOU pada tabel kunjungans.
     */
    public function mouSuggest(Request $request): JsonResponse
    {
        $this->authorizeMenu();

        $q = trim((string) $request->input('q', ''));
        if (mb_strlen($q) < 2) {
            return response()->json([]);
        }

        [, , , $effectiveCabangIds] = $this->resolveCabang($request->input('cabang_id'));

        $query = Kunjungan::query()
            ->whereNotNull('mou')
            ->where('mou', 'LIKE', '%' . $q . '%');
        if (!empty($effectiveCabangIds)) {
            $query->whereIn('cabang_id', $effectiveCabangIds);
        }

        $options = collect();
        foreach ($query->distinct()->limit(60)->pluck('mou') as $raw) {
            foreach (explode(',', (string) $raw) as $part) {
                $part = trim($part);
                if ($part !== '' && mb_stripos($part, $q) !== false) {
                    $options->push($part);
                }
            }
        }

        return response()->json($options->unique()->sort()->values()->take(15)->all());
    }

    /**
     * Simpan hasil evaluasi promo ke riwayat database.
     */
    public function store(Request $request): RedirectResponse
    {
        $this->authorizeMenu();

        $data = $request->validate([
            'jenis_promo_id'       => ['required', 'exists:markom_jenis_promos,id'],
            'nama_promo'           => ['required', 'string', 'max:255'],
            'tgl_mulai'            => ['required', 'date'],
            'tgl_selesai'          => ['required', 'date', 'after_or_equal:tgl_mulai'],
            'cabang_id'            => ['nullable', 'integer'],
            'target_peserta'       => ['nullable', 'integer', 'min:0'],
            'target_omset'         => ['nullable', 'numeric', 'min:0'],
            'kelompok_pelanggan'   => ['required', 'array', 'min:1'],
            'kelompok_pelanggan.*' => ['in:klinisi,mandiri'],
        ]);

        [$cabangs, $isMultiCabang, $selectedCabangId, $effectiveCabangIds] = $this->resolveCabang($data['cabang_id'] ?? null);

        $targetPeserta = max(0, (int) ($data['target_peserta'] ?? 0));
        $rawOmset = str_replace(['Rp', 'rp', '.', ' '], '', (string) ($data['target_omset'] ?? '0'));
        $rawOmset = str_replace(',', '.', $rawOmset);
        $targetOmset = max(0.0, (float) $rawOmset);
        $kelompok = array_values($data['kelompok_pelanggan']);

        $hasil = $this->runEvaluasi(
            $data['nama_promo'],
            $data['tgl_mulai'],
            $data['tgl_selesai'],
            $effectiveCabangIds,
            $kelompok,
            $targetPeserta,
            $targetOmset,
            false
        );

        $summary = $hasil['summary'];

        DB::transaction(function () use ($data, $selectedCabangId, $targetPeserta, $targetOmset, $kelompok, $summary) {
            MarkomEvaluasiPromo::create([
                'user_id'              => Auth::id(),
                'cabang_id'            => $selectedCabangId ?: null,
                'jenis_promo_id'       => (int) $data['jenis_promo_id'],
                'nama_promo'           => $data['nama_promo'],
                'masa_berlaku_mulai'   => $data['tgl_mulai'],
                'masa_berlaku_selesai' => $data['tgl_selesai'],
                'kelompok_pelanggan'   => $kelompok,
                'target_peserta'       => $targetPeserta,
                'target_omset'         => $targetOmset,
                'total_kedatangan'     => (int) $summary['total_kedatangan'],
                'total_omset'          => (float) $summary['total_omset'],
                'persentase'           => $summary['persentase'],
                'persentase_peserta'   => $summary['persentase_peserta'],
                'persentase_omset'     => $summary['persentase_omset'],
                'keputusan'            => $summary['keputusan'],
                'alasan_keputusan'     => $summary['alasan'],
            ]);
        });

        return redirect()->route('evaluasi-promo-markom.riwayat')
            ->with('success', 'Hasil evaluasi promo berhasil disimpan ke riwayat.');
    }

    /**
     * Riwayat evaluasi promo yang telah disimpan.
     */
    public function riwayat(Request $request): View
    {
        $this->authorizeMenu();

        /** @var \App\Models\User $user */
        $user = Auth::user();
        $accessibleCabangIds = $user->getAccessibleCabangIds();

        $query = MarkomEvaluasiPromo::with(['jenisPromo', 'cabang', 'user'])
            ->latest('id');

        if (!empty($accessibleCabangIds)) {
            $query->where(function ($q) use ($accessibleCabangIds) {
                $q->whereNull('cabang_id')
                  ->orWhereIn('cabang_id', $accessibleCabangIds);
            });
        }

        $search = trim((string) $request->input('search', ''));
        $jenisId = $request->input('jenis_promo_id');

        if ($search !== '') {
            $query->where('nama_promo', 'LIKE', '%' . $search . '%');
        }
        if (!empty($jenisId)) {
            $query->where('jenis_promo_id', (int) $jenisId);
        }

        return view('evaluasi-promo-markom.riwayat', [
            'riwayats'  => $query->paginate(20)->withQueryString(),
            'jenisList' => MarkomJenisPromo::orderBy('nama')->get(),
            'search'    => $search,
            'jenisId'   => $jenisId,
        ]);
    }

    /**
     * Detail riwayat evaluasi promo.
     */
    public function show(int $id): View
    {
        $this->authorizeMenu();

        $evaluasi = MarkomEvaluasiPromo::with(['jenisPromo', 'cabang', 'user'])->findOrFail($id);
        $effectiveCabangIds = $this->cabangIdsForEvaluasi($evaluasi);

        $kelompok = (array) ($evaluasi->kelompok_pelanggan ?: ['klinisi', 'mandiri']);
        $hasil = $this->runEvaluasi(
            $evaluasi->nama_promo,
            $evaluasi->masa_berlaku_mulai->format('Y-m-d'),
            $evaluasi->masa_berlaku_selesai->format('Y-m-d'),
            $effectiveCabangIds,
            $kelompok,
            (int) $evaluasi->target_peserta,
            (float) ($evaluasi->target_omset ?? 0),
            true
        );

        return view('evaluasi-promo-markom.show', compact('evaluasi', 'hasil'));
    }

    /**
     * Hapus riwayat evaluasi promo.
     */
    public function destroy(int $id): RedirectResponse
    {
        $this->authorizeMenu();

        $evaluasi = MarkomEvaluasiPromo::findOrFail($id);
        $this->cabangIdsForEvaluasi($evaluasi);
        $evaluasi->delete();

        return redirect()->route('evaluasi-promo-markom.riwayat')->with('success', 'Riwayat evaluasi promo berhasil dihapus.');
    }

    /**
     * Export hasil evaluasi promo ke Excel (.xlsx).
     */
    public function exportExcel(Request $request): BinaryFileResponse
    {
        $this->authorizeMenu();
        [$rows, $meta, $summary] = $this->prepareExportData($request);

        $filename = 'evaluasi-promo-' . Str::slug($meta['nama_promo'] ?? 'markom') . '-' . now()->format('Ymd_His') . '.xlsx';
        return Excel::download(new MarkomEvaluasiPromoExport($rows, $meta, $summary), $filename);
    }

    /**
     * Export / cetak hasil evaluasi promo ke PDF.
     */
    public function exportPdf(Request $request): View
    {
        $this->authorizeMenu();
        [$rows, $meta, $summary] = $this->prepareExportData($request);

        return view('evaluasi-promo-markom.pdf', compact('rows', 'meta', 'summary'));
    }

    // =========================================================================
    // PRIVATE HELPERS
    // =========================================================================

    private function authorizeMenu(): void
    {
        /** @var \App\Models\User|null $user */
        $user = Auth::user();
        abort_unless($user && ($user->canAccessMenu('evaluasi-promo-markom') || $user->canAccessMenu('evaluasi-markom')), 403, 'Anda tidak memiliki akses ke menu ini.');
    }

    /**
     * @return array{0: \Illuminate\Support\Collection, 1: bool, 2: int|string|null, 3: array<int, int>}
     */
    private function resolveCabang(mixed $requestedCabangId): array
    {
        /** @var \App\Models\User $user */
        $user = Auth::user();
        $accessibleCabangIds = $user->getAccessibleCabangIds();

        $cabangs = empty($accessibleCabangIds)
            ? Cabang::orderBy('nama')->get()
            : Cabang::whereIn('id', $accessibleCabangIds)->orderBy('nama')->get();

        $isMultiCabang = $cabangs->count() > 1;
        $cabangId = $requestedCabangId ?: null;

        if ($cabangId && !empty($accessibleCabangIds) && !in_array((int) $cabangId, $accessibleCabangIds)) {
            $cabangId = null;
        }

        if (!$isMultiCabang && $cabangs->isNotEmpty()) {
            $cabangId = $cabangs->first()->id;
        }

        if (!empty($cabangId)) {
            $effectiveCabangIds = [(int) $cabangId];
        } elseif (!empty($accessibleCabangIds)) {
            $effectiveCabangIds = array_map('intval', $accessibleCabangIds);
        } else {
            $effectiveCabangIds = [];
        }

        return [$cabangs, $isMultiCabang, $cabangId, $effectiveCabangIds];
    }

    /**
     * @return array<int, int>
     */
    private function cabangIdsForEvaluasi(MarkomEvaluasiPromo $evaluasi): array
    {
        /** @var \App\Models\User $user */
        $user = Auth::user();
        $accessibleCabangIds = $user->getAccessibleCabangIds();

        if ($evaluasi->cabang_id) {
            abort_if(
                !empty($accessibleCabangIds) && !in_array((int) $evaluasi->cabang_id, $accessibleCabangIds),
                403,
                'Anda tidak memiliki akses ke cabang evaluasi ini.'
            );
            return [(int) $evaluasi->cabang_id];
        }

        return array_map('intval', $accessibleCabangIds);
    }

    /**
     * Terapkan filter MOU: '+' = DAN, ',' = ATAU.
     */
    private function applyMouFilter(Builder $query, string $mou): void
    {
        if (str_contains($mou, '+')) {
            foreach (array_filter(array_map('trim', explode('+', $mou))) as $kw) {
                $query->where('mou', 'LIKE', '%' . $kw . '%');
            }
        } elseif (str_contains($mou, ',')) {
            $keywords = array_values(array_filter(array_map('trim', explode(',', $mou))));
            $query->where(function (Builder $q) use ($keywords) {
                foreach ($keywords as $i => $kw) {
                    $i === 0 ? $q->where('mou', 'LIKE', '%' . $kw . '%') : $q->orWhere('mou', 'LIKE', '%' . $kw . '%');
                }
            });
        } else {
            $query->where('mou', 'LIKE', '%' . $mou . '%');
        }
    }

    /**
     * Filter kunjungan berdasarkan kelompok pelanggan (Klinisi / Mandiri) dengan pencarian LIKE
     * pada nama maupun kode kelompok (contoh: "PASIEN KLINISI", "PASIEN MANDIRI", dll).
     *
     * @param array<int, string> $kelompokList
     */
    private function applyKelompokFilter(Builder $query, array $kelompokList): void
    {
        if (empty($kelompokList)) {
            return;
        }

        // Cari seluruh ID kelompok yang nama atau kodenya mengandung kata (LIKE %klinisi%, LIKE %mandiri%)
        $matchingIds = KelompokPelanggan::query()
            ->where(function (Builder $sub) use ($kelompokList) {
                foreach ($kelompokList as $i => $k) {
                    $k = trim(strtolower($k));
                    if ($i === 0) {
                        $sub->where('nama', 'LIKE', '%' . $k . '%')
                            ->orWhere('kode', 'LIKE', '%' . $k . '%');
                    } else {
                        $sub->orWhere('nama', 'LIKE', '%' . $k . '%')
                            ->orWhere('kode', 'LIKE', '%' . $k . '%');
                    }
                }
            })
            ->pluck('id')
            ->all();

        if (!empty($matchingIds)) {
            $query->whereIn('kunjungans.kelompok_pelanggan_id', $matchingIds);
        } else {
            // Fallback via relasi kelompokPelanggan jika ada data baru
            $query->whereHas('kelompokPelanggan', function (Builder $kpQuery) use ($kelompokList) {
                $kpQuery->where(function (Builder $sub) use ($kelompokList) {
                    foreach ($kelompokList as $i => $k) {
                        $k = trim(strtolower($k));
                        if ($i === 0) {
                            $sub->where('nama', 'LIKE', '%' . $k . '%')
                                ->orWhere('kode', 'LIKE', '%' . $k . '%');
                        } else {
                            $sub->orWhere('nama', 'LIKE', '%' . $k . '%')
                                ->orWhere('kode', 'LIKE', '%' . $k . '%');
                        }
                    }
                });
            });
        }
    }

    /**
     * Jalankan evaluasi promo.
     *
     * @param array<int, int> $cabangIds
     * @param array<int, string> $kelompok
     * @return array{summary: array<string, mixed>, rows: \Illuminate\Contracts\Pagination\LengthAwarePaginator|null}
     */
    private function runEvaluasi(
        string $mou,
        string $mulai,
        string $selesai,
        array $cabangIds,
        array $kelompok,
        int $targetPeserta,
        float $targetOmset,
        bool $withRows
    ): array {
        $query = Kunjungan::query()->whereNotNull('mou')->where('mou', '!=', '');
        $this->applyMouFilter($query, $mou);
        $this->applyKelompokFilter($query, $kelompok);
        $query->whereBetween('tanggal_kunjungan', [$mulai, $selesai]);
        if (!empty($cabangIds)) {
            $query->whereIn('cabang_id', $cabangIds);
        }

        $totalKedatangan = (clone $query)->count();
        $totalOmset      = (float) (clone $query)->sum('biaya');

        $persenPeserta = $targetPeserta > 0 ? round(($totalKedatangan / $targetPeserta) * 100, 2) : null;
        $persenOmset   = $targetOmset > 0 ? round(($totalOmset / $targetOmset) * 100, 2) : null;

        if ($persenPeserta !== null && $persenOmset !== null) {
            $persentase = round(($persenPeserta + $persenOmset) / 2, 2);
        } elseif ($persenPeserta !== null) {
            $persentase = $persenPeserta;
        } elseif ($persenOmset !== null) {
            $persentase = $persenOmset;
        } else {
            $persentase = null;
        }

        [$keputusan, $alasan] = $this->decide($targetPeserta, $targetOmset, $totalKedatangan, $totalOmset, $persenPeserta, $persenOmset, $persentase);

        $rows = null;
        if ($withRows) {
            $rows = $query
                ->with(['pelanggan:id,pid,nama', 'cabang:id,nama', 'kelompokPelanggan:id,nama,kode'])
                ->orderBy(
                    Pelanggan::select('pid')->whereColumn('pelanggans.id', 'kunjungans.pelanggan_id')->limit(1)
                )
                ->orderBy('tanggal_kunjungan')
                ->orderBy('id')
                ->paginate(self::PER_PAGE, ['*'], 'page')
                ->withQueryString();
        }

        return [
            'summary' => [
                'target_peserta'     => $targetPeserta,
                'target_omset'       => $targetOmset,
                'total_kedatangan'   => $totalKedatangan,
                'total_omset'        => $totalOmset,
                'persentase'         => $persentase,
                'persentase_peserta' => $persenPeserta,
                'persentase_omset'   => $persenOmset,
                'keputusan'          => $keputusan,
                'alasan'             => $alasan,
            ],
            'rows' => $rows,
        ];
    }

    /**
     * Rekomendasi semi-AI keputusan promo berdasarkan target peserta & target omset.
     *
     * @return array{0: string, 1: string}
     */
    private function decide(
        int $targetPeserta,
        float $targetOmset,
        int $datang,
        float $omset,
        ?float $persenPeserta,
        ?float $persenOmset,
        ?float $persen
    ): array {
        $layakThresh = MarkomPengaturan::nilai(MarkomPengaturan::AMBANG_LAYAK, 30.0);
        $pertimThresh = MarkomPengaturan::nilai(MarkomPengaturan::AMBANG_PERTIMBANGKAN, 10.0);

        if ($datang === 0) {
            return [
                'Tidak Perlu Diulang',
                'Tidak ada kunjungan tercatat yang menggunakan MOU promo ini pada kelompok pelanggan dan masa berlaku yang dipilih. Evaluasi kesesuaian materi promo atau segmen sasaran.',
            ];
        }

        $omsetStr = 'Rp ' . number_format($omset, 0, ',', '.');
        $targetOmsetStr = 'Rp ' . number_format($targetOmset, 0, ',', '.');

        if ($targetPeserta <= 0 && $targetOmset <= 0) {
            return [
                'Dipertimbangkan',
                "Promo berhasil mendatangkan {$datang} kunjungan dengan total omset {$omsetStr}. Tentukan target peserta dan/atau target omset promo untuk evaluasi capaian yang lebih terukur.",
            ];
        }

        // Kasus 1: Keduanya diisi (Target Peserta & Target Omset)
        if ($targetPeserta > 0 && $targetOmset > 0) {
            if ($persen >= $layakThresh) {
                return [
                    'Layak Diulang',
                    "Capaian kedatangan mencapai {$persenPeserta}% ({$datang} dari {$targetPeserta} peserta) dan capaian omset mencapai {$persenOmset}% ({$omsetStr} dari target {$targetOmsetStr}). Dengan rata-rata capaian {$persen}%, program promo ini sangat efektif dan sangat direkomendasikan untuk diulang.",
                ];
            }
            if ($persen >= $pertimThresh) {
                return [
                    'Dipertimbangkan',
                    "Capaian kedatangan sebesar {$persenPeserta}% ({$datang}/{$targetPeserta} peserta) dan capaian omset sebesar {$persenOmset}% ({$omsetStr}/{$targetOmsetStr}). Rata-rata capaian {$persen}% memberikan dampak moderat, layak dipertimbangkan kembali dengan optimalisasi strategi promo.",
                ];
            }
            return [
                'Tidak Perlu Diulang',
                "Rata-rata capaian hanya {$persen}% (Peserta: {$persenPeserta}%, Omset: {$persenOmset}%), di bawah ambang minimal ({$pertimThresh}%). Disarankan mengevaluasi ulang konsep promo atau menggantinya dengan skema lain.",
            ];
        }

        // Kasus 2: Hanya Target Omset diisi
        if ($targetOmset > 0) {
            if ($persenOmset >= $layakThresh) {
                return [
                    'Layak Diulang',
                    "Capaian omset mencapai {$persenOmset}% dari target ({$omsetStr} dari target {$targetOmsetStr}) dari {$datang} kedatangan. Program promo ini sangat efektif mencapai target finansial dan sangat direkomendasikan untuk diulang.",
                ];
            }
            if ($persenOmset >= $pertimThresh) {
                return [
                    'Dipertimbangkan',
                    "Capaian omset sebesar {$persenOmset}% ({$omsetStr} dari target {$targetOmsetStr}) dari {$datang} kedatangan. Hasil promo tergolong moderat, layak dipertimbangkan kembali.",
                ];
            }
            return [
                'Tidak Perlu Diulang',
                "Capaian omset hanya {$persenOmset}% ({$omsetStr} dari target {$targetOmsetStr}), berada di bawah ambang minimal ({$pertimThresh}%). Program kurang efektif memenuhi target omset.",
            ];
        }

        // Kasus 3: Hanya Target Peserta diisi
        if ($persenPeserta >= $layakThresh) {
            return [
                'Layak Diulang',
                "Capaian kedatangan mencapai {$persenPeserta}% dari target peserta ({$datang} dari {$targetPeserta} target) dengan total omset {$omsetStr}. Program promo ini sangat efektif menarik pelanggan dan sangat direkomendasikan untuk diulang.",
            ];
        }
        if ($persenPeserta >= $pertimThresh) {
            return [
                'Dipertimbangkan',
                "Capaian kedatangan sebesar {$persenPeserta}% ({$datang} dari {$targetPeserta} target) dengan omset {$omsetStr}. Program promo memberikan dampak moderat, layak dipertimbangkan kembali.",
            ];
        }
        return [
            'Tidak Perlu Diulang',
            "Capaian kedatangan hanya {$persenPeserta}% ({$datang} dari {$targetPeserta} target) dengan omset {$omsetStr}, berada di bawah ambang minimal ({$pertimThresh}%). Disarankan mengevaluasi ulang konsep promo.",
        ];
    }

    /**
     * Siapkan seluruh baris data dan ringkasan untuk export Excel / PDF.
     *
     * @return array{0: \Illuminate\Support\Collection, 1: array<string, mixed>, 2: array<string, mixed>}
     */
    private function prepareExportData(Request $request): array
    {
        if ($request->filled('evaluasi_id')) {
            $evaluasi = MarkomEvaluasiPromo::with(['jenisPromo', 'cabang'])->findOrFail((int) $request->input('evaluasi_id'));
            $effectiveCabangIds = $this->cabangIdsForEvaluasi($evaluasi);

            $namaPromo     = $evaluasi->nama_promo;
            $jenisNama     = $evaluasi->jenisPromo?->nama ?? '-';
            $mulai         = $evaluasi->masa_berlaku_mulai->format('Y-m-d');
            $selesai       = $evaluasi->masa_berlaku_selesai->format('Y-m-d');
            $cabangNama    = $evaluasi->cabang?->nama ?? 'Semua Cabang';
            $targetPeserta = (int) $evaluasi->target_peserta;
            $targetOmset   = (float) ($evaluasi->target_omset ?? 0);
            $kelompok      = (array) ($evaluasi->kelompok_pelanggan ?: ['klinisi', 'mandiri']);
        } else {
            $namaPromo       = trim((string) $request->input('nama_promo', ''));
            $jenisId         = (int) $request->input('jenis_promo_id');
            $mulai           = (string) $request->input('tgl_mulai');
            $selesai         = (string) $request->input('tgl_selesai');
            $targetPeserta   = max(0, (int) $request->input('target_peserta', 0));
            $rawOmset        = str_replace(['Rp', 'rp', '.', ' '], '', (string) $request->input('target_omset', '0'));
            $rawOmset        = str_replace(',', '.', $rawOmset);
            $targetOmset     = max(0.0, (float) $rawOmset);
            $kelompok        = (array) $request->input('kelompok_pelanggan', ['klinisi', 'mandiri']);
            $requestedCabang = $request->input('cabang_id');

            [$cabangs, $isMultiCabang, $selectedCabangId, $effectiveCabangIds] = $this->resolveCabang($requestedCabang);

            $jenisModel = MarkomJenisPromo::find($jenisId);
            $jenisNama = $jenisModel?->nama ?? '-';

            $cabangModel = $selectedCabangId ? Cabang::find($selectedCabangId) : null;
            $cabangNama = $cabangModel?->nama ?? 'Semua Cabang';
        }

        $query = Kunjungan::query()->whereNotNull('mou')->where('mou', '!=', '');
        $this->applyMouFilter($query, $namaPromo);
        $this->applyKelompokFilter($query, $kelompok);
        $query->whereBetween('tanggal_kunjungan', [$mulai, $selesai]);
        if (!empty($effectiveCabangIds)) {
            $query->whereIn('cabang_id', $effectiveCabangIds);
        }

        $totalKedatangan = (clone $query)->count();
        $totalOmset      = (float) (clone $query)->sum('biaya');

        $persenPeserta = $targetPeserta > 0 ? round(($totalKedatangan / $targetPeserta) * 100, 2) : null;
        $persenOmset   = $targetOmset > 0 ? round(($totalOmset / $targetOmset) * 100, 2) : null;

        if ($persenPeserta !== null && $persenOmset !== null) {
            $persentase = round(($persenPeserta + $persenOmset) / 2, 2);
        } elseif ($persenPeserta !== null) {
            $persentase = $persenPeserta;
        } elseif ($persenOmset !== null) {
            $persentase = $persenOmset;
        } else {
            $persentase = null;
        }

        [$keputusan, $alasan] = $this->decide($targetPeserta, $targetOmset, $totalKedatangan, $totalOmset, $persenPeserta, $persenOmset, $persentase);

        $rows = $query->with(['pelanggan:id,pid,nama', 'cabang:id,nama', 'kelompokPelanggan:id,nama,kode'])
            ->orderBy(
                Pelanggan::select('pid')->whereColumn('pelanggans.id', 'kunjungans.pelanggan_id')->limit(1)
            )
            ->orderBy('tanggal_kunjungan')
            ->orderBy('id')
            ->get();

        $kelompokText = implode(', ', array_map('ucfirst', $kelompok)) ?: 'Semua';

        $meta = [
            'nama_promo'     => $namaPromo,
            'jenis_promo'    => $jenisNama,
            'masa_berlaku'   => Carbon::parse($mulai)->format('d-m-Y') . ' s/d ' . Carbon::parse($selesai)->format('d-m-Y'),
            'cabang'         => $cabangNama,
            'kelompok_info'  => $kelompokText,
            'target_peserta' => $targetPeserta,
            'target_omset'   => $targetOmset,
        ];

        $summary = [
            'target_peserta'     => $targetPeserta,
            'target_omset'       => $targetOmset,
            'total_kedatangan'   => $totalKedatangan,
            'total_omset'        => $totalOmset,
            'persentase'         => $persentase,
            'persentase_peserta' => $persenPeserta,
            'persentase_omset'   => $persenOmset,
            'keputusan'          => $keputusan,
            'alasan'             => $alasan,
        ];

        return [$rows, $meta, $summary];
    }
}
