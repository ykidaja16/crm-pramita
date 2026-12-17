<?php

namespace App\Http\Controllers;

use App\Exports\MarkomEvaluasiVoucherExport;
use App\Models\Cabang;
use App\Models\Kunjungan;
use App\Models\MarkomEvaluasi;
use App\Models\MarkomJenisKegiatan;
use App\Models\MarkomPengaturan;
use App\Models\MarkomVoucher;
use App\Models\Pelanggan;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\View\View;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

/**
 * Evaluasi Program Markom: mengukur efektivitas voucher (Event, Komunitas, Merchant, Residential, dll)
 * berdasarkan kunjungan ber-MOU yang mirip nama kegiatan pada masa berlaku voucher.
 */
class EvaluasiMarkomController extends Controller
{
    private const PER_PAGE = 50;

    /**
     * Halaman utama: form + hasil evaluasi.
     */
    public function index(Request $request): View
    {
        $this->authorizeMenu();

        [$cabangs, $isMultiCabang, $cabangId, $effectiveCabangIds] = $this->resolveCabang($request->input('cabang_id'));

        $form = [
            'jenis_kegiatan_id' => (string) $request->input('jenis_kegiatan_id', ''),
            'nama_kegiatan'     => trim((string) $request->input('nama_kegiatan', '')),
            'tgl_mulai'         => (string) $request->input('tgl_mulai', ''),
            'tgl_selesai'       => (string) $request->input('tgl_selesai', ''),
            'cabang_id'         => $cabangId,
        ];

        $vouchers = $this->parseVouchersFromForm($request);

        $selectedVouchers = [];
        foreach ($vouchers as $v) {
            if ($v['voucher_id'] !== null) {
                $selectedVouchers[$v['voucher_id']] = $v['jumlah'];
            }
        }
        $voucherLain = collect($vouchers)->first(fn (array $v) => $v['voucher_id'] === null);

        $hasil = null;
        $errors = null;

        if ($request->filled('evaluasi')) {
            $validator = Validator::make($request->all(), [
                'jenis_kegiatan_id' => ['required', 'exists:markom_jenis_kegiatans,id'],
                'nama_kegiatan'     => ['required', 'string', 'max:255'],
                'tgl_mulai'         => ['required', 'date'],
                'tgl_selesai'       => ['required', 'date', 'after_or_equal:tgl_mulai'],
            ], [
                'jenis_kegiatan_id.required' => 'Jenis kegiatan wajib dipilih.',
                'nama_kegiatan.required'     => 'Nama kegiatan wajib diisi.',
                'tgl_mulai.required'         => 'Tanggal mulai masa berlaku wajib diisi.',
                'tgl_selesai.required'       => 'Tanggal selesai masa berlaku wajib diisi.',
                'tgl_selesai.after_or_equal' => 'Tanggal selesai tidak boleh sebelum tanggal mulai.',
            ]);

            $totalVoucher = array_sum(array_column($vouchers, 'jumlah'));
            $validator->after(function ($v) use ($totalVoucher) {
                if ($totalVoucher < 1) {
                    $v->errors()->add('voucher', 'Pilih minimal satu voucher dan isi jumlah voucher yang keluar.');
                }
            });

            if ($validator->fails()) {
                $errors = $validator->errors();
            } else {
                $hasil = $this->runEvaluasi(
                    $form['nama_kegiatan'],
                    $form['tgl_mulai'],
                    $form['tgl_selesai'],
                    $effectiveCabangIds,
                    $vouchers,
                    true
                );
            }
        }

        return view('evaluasi-markom.index', [
            'cabangs'          => $cabangs,
            'isMultiCabang'    => $isMultiCabang,
            'jenisList'        => MarkomJenisKegiatan::where('is_active', true)->orderBy('nama')->get(),
            'voucherList'      => MarkomVoucher::where('is_active', true)->orderBy('id')->get(),
            'mouOptions'       => $this->getMouOptions($effectiveCabangIds),
            'form'             => $form,
            'selectedVouchers' => $selectedVouchers,
            'voucherLain'      => $voucherLain,
            'vouchers'         => $vouchers,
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
     * Autocomplete nama kegiatan dari kolom MOU pada tabel kunjungans.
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
     * Simpan hasil evaluasi ke riwayat (dihitung ulang di server agar akurat).
     */
    public function store(Request $request): RedirectResponse
    {
        $this->authorizeMenu();

        $data = $request->validate([
            'jenis_kegiatan_id'      => ['required', 'exists:markom_jenis_kegiatans,id'],
            'nama_kegiatan'          => ['required', 'string', 'max:255'],
            'tgl_mulai'              => ['required', 'date'],
            'tgl_selesai'            => ['required', 'date', 'after_or_equal:tgl_mulai'],
            'cabang_id'              => ['nullable', 'integer'],
            'vouchers'               => ['required', 'array', 'min:1'],
            'vouchers.*.voucher_id'  => ['nullable', 'integer'],
            'vouchers.*.nama'        => ['required', 'string', 'max:100'],
            'vouchers.*.jumlah'      => ['required', 'integer', 'min:0'],
        ]);

        $validIds = MarkomVoucher::pluck('id')->all();
        $vouchers = [];
        foreach ($data['vouchers'] as $v) {
            $voucherId = isset($v['voucher_id']) && in_array((int) $v['voucher_id'], $validIds, true)
                ? (int) $v['voucher_id']
                : null;
            $vouchers[] = [
                'voucher_id' => $voucherId,
                'nama'       => trim($v['nama']),
                'jumlah'     => (int) $v['jumlah'],
            ];
        }

        if (array_sum(array_column($vouchers, 'jumlah')) < 1) {
            return back()->with('error', 'Jumlah voucher keluar belum diisi.');
        }

        [, , $cabangId, $effectiveCabangIds] = $this->resolveCabang($data['cabang_id'] ?? null);

        $hasil = $this->runEvaluasi(
            trim($data['nama_kegiatan']),
            $data['tgl_mulai'],
            $data['tgl_selesai'],
            $effectiveCabangIds,
            $vouchers,
            false
        );
        $summary = $hasil['summary'];

        DB::transaction(function () use ($data, $vouchers, $summary, $cabangId) {
            $evaluasi = MarkomEvaluasi::create([
                'jenis_kegiatan_id'    => (int) $data['jenis_kegiatan_id'],
                'nama_kegiatan'        => trim($data['nama_kegiatan']),
                'cabang_id'            => $cabangId ? (int) $cabangId : null,
                'masa_berlaku_mulai'   => $data['tgl_mulai'],
                'masa_berlaku_selesai' => $data['tgl_selesai'],
                'total_voucher'        => $summary['total_voucher'],
                'total_kedatangan'     => $summary['total_kedatangan'],
                'total_omset'          => $summary['total_omset'],
                'persentase'           => $summary['persentase'],
                'keputusan'            => $summary['keputusan'],
                'alasan'               => $summary['alasan'],
                'created_by'           => Auth::id(),
            ]);

            foreach ($vouchers as $v) {
                $evaluasi->vouchers()->create([
                    'voucher_id'   => $v['voucher_id'],
                    'nama_voucher' => $v['nama'],
                    'jumlah'       => $v['jumlah'],
                ]);
            }
        });

        return redirect()->route('evaluasi-markom.riwayat')->with('success', 'Evaluasi berhasil disimpan ke riwayat.');
    }

    /**
     * Riwayat evaluasi yang tersimpan.
     */
    public function riwayat(Request $request): View
    {
        $this->authorizeMenu();

        /** @var \App\Models\User $user */
        $user = Auth::user();
        $accessibleCabangIds = $user->getAccessibleCabangIds();

        $search  = trim((string) $request->input('search', ''));
        $jenisId = $request->input('jenis_kegiatan_id');

        $query = MarkomEvaluasi::with(['jenisKegiatan', 'cabang', 'user', 'vouchers'])->latest('id');

        if (!empty($accessibleCabangIds)) {
            $query->where(function (Builder $q) use ($accessibleCabangIds, $user) {
                $q->whereIn('cabang_id', $accessibleCabangIds)->orWhere('created_by', $user->id);
            });
        }
        if ($search !== '') {
            $query->where('nama_kegiatan', 'LIKE', '%' . $search . '%');
        }
        if (!empty($jenisId)) {
            $query->where('jenis_kegiatan_id', (int) $jenisId);
        }

        return view('evaluasi-markom.riwayat', [
            'riwayats'  => $query->paginate(20)->withQueryString(),
            'jenisList' => MarkomJenisKegiatan::orderBy('nama')->get(),
            'search'    => $search,
            'jenisId'   => $jenisId,
        ]);
    }

    /**
     * Detail riwayat: ringkasan tersimpan + tabel kunjungan dari data asli saat ini.
     */
    public function show(int $id): View
    {
        $this->authorizeMenu();

        $evaluasi = MarkomEvaluasi::with(['jenisKegiatan', 'cabang', 'user', 'vouchers'])->findOrFail($id);
        $effectiveCabangIds = $this->cabangIdsForEvaluasi($evaluasi);

        $vouchers = $evaluasi->vouchers
            ->map(fn ($v) => ['voucher_id' => $v->voucher_id, 'nama' => $v->nama_voucher, 'jumlah' => (int) $v->jumlah])
            ->all();

        $hasil = $this->runEvaluasi(
            $evaluasi->nama_kegiatan,
            $evaluasi->masa_berlaku_mulai->format('Y-m-d'),
            $evaluasi->masa_berlaku_selesai->format('Y-m-d'),
            $effectiveCabangIds,
            $vouchers,
            true
        );

        return view('evaluasi-markom.show', compact('evaluasi', 'hasil'));
    }

    public function destroy(int $id): RedirectResponse
    {
        $this->authorizeMenu();

        $evaluasi = MarkomEvaluasi::findOrFail($id);
        $this->cabangIdsForEvaluasi($evaluasi); // validasi akses cabang
        $evaluasi->delete();

        return redirect()->route('evaluasi-markom.riwayat')->with('success', 'Riwayat evaluasi berhasil dihapus.');
    }

    /**
     * Export hasil evaluasi voucher ke Excel (.xlsx).
     */
    public function exportExcel(Request $request): BinaryFileResponse
    {
        $this->authorizeMenu();
        [$rows, $meta, $summary] = $this->prepareExportData($request);

        $filename = 'evaluasi-voucher-' . \Illuminate\Support\Str::slug($meta['nama_kegiatan'] ?? 'markom') . '-' . now()->format('Ymd_His') . '.xlsx';
        return Excel::download(new MarkomEvaluasiVoucherExport($rows, $meta, $summary), $filename);
    }

    /**
     * Export / cetak hasil evaluasi voucher ke PDF (A4 landscape print layout).
     */
    public function exportPdf(Request $request): View
    {
        $this->authorizeMenu();
        [$rows, $meta, $summary] = $this->prepareExportData($request);

        return view('evaluasi-markom.pdf', compact('rows', 'meta', 'summary'));
    }

    /**
     * Siapkan seluruh data baris (tanpa limit pagination) dan ringkasan untuk export Excel/PDF.
     *
     * @return array{0: \Illuminate\Support\Collection, 1: array<string, mixed>, 2: array<string, mixed>}
     */
    private function prepareExportData(Request $request): array
    {
        if ($request->filled('evaluasi_id')) {
            $evaluasi = MarkomEvaluasi::with(['jenisKegiatan', 'cabang', 'vouchers'])->findOrFail((int) $request->input('evaluasi_id'));
            $effectiveCabangIds = $this->cabangIdsForEvaluasi($evaluasi);

            $vouchers = $evaluasi->vouchers
                ->map(fn ($v) => ['voucher_id' => $v->voucher_id, 'nama' => $v->nama_voucher, 'jumlah' => (int) $v->jumlah])
                ->all();

            $namaKegiatan  = $evaluasi->nama_kegiatan;
            $jenisNama     = $evaluasi->jenisKegiatan?->nama ?? '-';
            $mulai         = $evaluasi->masa_berlaku_mulai->format('Y-m-d');
            $selesai       = $evaluasi->masa_berlaku_selesai->format('Y-m-d');
            $cabangNama    = $evaluasi->cabang?->nama ?? 'Semua Cabang';
        } else {
            $namaKegiatan  = trim((string) $request->input('nama_kegiatan', ''));
            $jenisId       = (int) $request->input('jenis_kegiatan_id');
            $mulai         = (string) $request->input('tgl_mulai');
            $selesai       = (string) $request->input('tgl_selesai');
            $requestedCabang = $request->input('cabang_id');

            [$cabangs, $isMultiCabang, $selectedCabangId, $effectiveCabangIds] = $this->resolveCabang($requestedCabang);

            $vouchers = $this->parseVouchersFromForm($request);
            $jenisModel = MarkomJenisKegiatan::find($jenisId);
            $jenisNama = $jenisModel?->nama ?? '-';

            $cabangModel = $selectedCabangId ? Cabang::find($selectedCabangId) : null;
            $cabangNama = $cabangModel?->nama ?? 'Semua Cabang';
        }

        // Query data kunjungan (semua baris ber-MOU dalam periode, urut PID asc)
        $query = Kunjungan::query()->whereNotNull('mou')->where('mou', '!=', '');
        $this->applyMouFilter($query, $namaKegiatan);
        $query->whereBetween('tanggal_kunjungan', [$mulai, $selesai]);
        if (!empty($effectiveCabangIds)) {
            $query->whereIn('cabang_id', $effectiveCabangIds);
        }

        $totalKedatangan = (clone $query)->count();
        $totalOmset      = (float) (clone $query)->sum('biaya');
        $totalVoucher    = (int) array_sum(array_column($vouchers, 'jumlah'));
        $persentase      = $totalVoucher > 0 ? round(($totalKedatangan / $totalVoucher) * 100, 2) : null;
        [$keputusan, $alasan] = $this->decide($totalVoucher, $totalKedatangan, $totalOmset, $persentase);

        $rows = $query->with(['pelanggan:id,pid,nama', 'cabang:id,nama'])
            ->orderBy(
                Pelanggan::select('pid')->whereColumn('pelanggans.id', 'kunjungans.pelanggan_id')->limit(1)
            )
            ->orderBy('tanggal_kunjungan')
            ->orderBy('id')
            ->get();

        $voucherStrings = [];
        foreach ($vouchers as $v) {
            $voucherStrings[] = $v['nama'] . ' (' . number_format($v['jumlah']) . ')';
        }

        $meta = [
            'nama_kegiatan'  => $namaKegiatan,
            'jenis_kegiatan' => $jenisNama,
            'masa_berlaku'   => \Carbon\Carbon::parse($mulai)->format('d-m-Y') . ' s/d ' . \Carbon\Carbon::parse($selesai)->format('d-m-Y'),
            'cabang'         => $cabangNama,
            'vouchers_info'  => implode(', ', $voucherStrings) ?: '-',
        ];

        $summary = [
            'total_voucher'    => $totalVoucher,
            'total_kedatangan' => $totalKedatangan,
            'total_omset'      => $totalOmset,
            'persentase'       => $persentase,
            'keputusan'        => $keputusan,
            'alasan'           => $alasan,
        ];

        return [$rows, $meta, $summary];
    }

    // =========================================================================
    // PRIVATE HELPERS
    // =========================================================================

    private function authorizeMenu(): void
    {
        /** @var \App\Models\User|null $user */
        $user = Auth::user();
        abort_unless($user && $user->canAccessMenu('evaluasi-markom'), 403, 'Anda tidak memiliki akses ke menu ini.');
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
            $effective = [(int) $cabangId];
        } elseif (!empty($accessibleCabangIds)) {
            $effective = array_map('intval', $accessibleCabangIds);
        } else {
            $effective = [];
        }

        return [$cabangs, $isMultiCabang, $cabangId, $effective];
    }

    /**
     * @return array<int, int>
     */
    private function cabangIdsForEvaluasi(MarkomEvaluasi $evaluasi): array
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
     * Baca voucher dari form evaluasi (checkbox + jumlah per voucher + voucher lainnya manual).
     *
     * @return array<int, array{voucher_id: int|null, nama: string, jumlah: int}>
     */
    private function parseVouchersFromForm(Request $request): array
    {
        $ids       = array_map('intval', (array) $request->input('voucher_ids', []));
        $jumlahMap = (array) $request->input('voucher_jumlah', []);
        $list      = [];

        if (!empty($ids)) {
            foreach (MarkomVoucher::where('is_active', true)->whereIn('id', $ids)->orderBy('id')->get() as $v) {
                $list[] = [
                    'voucher_id' => $v->id,
                    'nama'       => $v->nama,
                    'jumlah'     => max(0, (int) ($jumlahMap[$v->id] ?? 0)),
                ];
            }
        }

        if ($request->boolean('voucher_lain_aktif')) {
            $nama = trim((string) $request->input('voucher_lain_nama', ''));
            if ($nama !== '') {
                $list[] = [
                    'voucher_id' => null,
                    'nama'       => mb_substr($nama, 0, 100),
                    'jumlah'     => max(0, (int) $request->input('voucher_lain_jumlah', 0)),
                ];
            }
        }

        return $list;
    }

    /**
     * Terapkan filter MOU: '+' = DAN, ',' = ATAU (sama dengan Evaluasi Event/Promo).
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
     * Jalankan evaluasi: hitung ringkasan + keputusan, dan (opsional) ambil baris kunjungan terpaginasi.
     *
     * @param array<int, int> $cabangIds
     * @param array<int, array{voucher_id: int|null, nama: string, jumlah: int}> $vouchers
     * @return array{summary: array<string, mixed>, rows: \Illuminate\Contracts\Pagination\LengthAwarePaginator|null}
     */
    private function runEvaluasi(
        string $mou,
        string $mulai,
        string $selesai,
        array $cabangIds,
        array $vouchers,
        bool $withRows
    ): array {
        $query = Kunjungan::query()->whereNotNull('mou')->where('mou', '!=', '');
        $this->applyMouFilter($query, $mou);
        $query->whereBetween('tanggal_kunjungan', [$mulai, $selesai]);
        if (!empty($cabangIds)) {
            $query->whereIn('cabang_id', $cabangIds);
        }

        $totalKedatangan = (clone $query)->count();
        $totalOmset      = (float) (clone $query)->sum('biaya');
        $totalVoucher    = (int) array_sum(array_column($vouchers, 'jumlah'));

        $persentase = $totalVoucher > 0 ? round(($totalKedatangan / $totalVoucher) * 100, 2) : null;
        [$keputusan, $alasan] = $this->decide($totalVoucher, $totalKedatangan, $totalOmset, $persentase);

        $rows = null;
        if ($withRows) {
            $rows = $query
                ->with(['pelanggan:id,pid,nama', 'cabang:id,nama'])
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
                'total_voucher'    => $totalVoucher,
                'total_kedatangan' => $totalKedatangan,
                'total_omset'      => $totalOmset,
                'persentase'       => $persentase,
                'keputusan'        => $keputusan,
                'alasan'           => $alasan,
            ],
            'rows' => $rows,
        ];
    }

    /**
     * Rekomendasi berbasis aturan (semi-AI) memakai ambang batas dari pengaturan.
     *
     * @return array{0: string, 1: string}
     */
    private function decide(int $totalVoucher, int $kedatangan, float $omset, ?float $persentase): array
    {
        if ($totalVoucher <= 0 || $persentase === null) {
            return [
                MarkomEvaluasi::KEPUTUSAN_BELUM_CUKUP,
                'Jumlah voucher keluar belum diisi, sehingga persentase penggunaan tidak dapat dihitung.',
            ];
        }

        $ambangLayak = MarkomPengaturan::nilai(MarkomPengaturan::AMBANG_LAYAK, 30);
        $ambangTimbang = MarkomPengaturan::nilai(MarkomPengaturan::AMBANG_PERTIMBANGKAN, 10);
        $omsetPerVoucher = $omset / $totalVoucher;

        $fakta = sprintf(
            'Dari %s voucher keluar tercatat %s kedatangan (%s%%) dengan total omset Rp %s (rata-rata Rp %s per voucher).',
            number_format($totalVoucher, 0, ',', '.'),
            number_format($kedatangan, 0, ',', '.'),
            number_format($persentase, 2, ',', '.'),
            number_format($omset, 0, ',', '.'),
            number_format($omsetPerVoucher, 0, ',', '.')
        );

        if ($persentase >= $ambangLayak) {
            return [
                MarkomEvaluasi::KEPUTUSAN_LAYAK,
                $fakta . sprintf(' Tingkat penggunaan mencapai ambang layak diulang (≥ %s%%), program efektif menarik kunjungan.', $this->fmtAmbang($ambangLayak)),
            ];
        }

        if ($persentase >= $ambangTimbang) {
            return [
                MarkomEvaluasi::KEPUTUSAN_PERTIMBANGKAN,
                $fakta . sprintf(' Tingkat penggunaan berada di antara %s%% dan %s%%, pertimbangkan evaluasi nilai voucher, target peserta, atau durasi sebelum diulang.', $this->fmtAmbang($ambangTimbang), $this->fmtAmbang($ambangLayak)),
            ];
        }

        return [
            MarkomEvaluasi::KEPUTUSAN_TIDAK_ULANG,
            $fakta . sprintf(' Tingkat penggunaan di bawah %s%%, program kurang efektif dan tidak disarankan untuk diulang dalam bentuk yang sama.', $this->fmtAmbang($ambangTimbang)),
        ];
    }

    private function fmtAmbang(float $value): string
    {
        return rtrim(rtrim(number_format($value, 2, ',', '.'), '0'), ',');
    }
}
