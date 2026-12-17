<?php

namespace App\Http\Controllers;

use App\Models\MarkomJenisKegiatan;
use App\Models\MarkomJenisPromo;
use App\Models\MarkomPengaturan;
use App\Models\MarkomVoucher;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Master data Evaluasi Program Markom (khusus role IT):
 * Jenis Kegiatan, Voucher, dan ambang batas keputusan.
 */
class MarkomMasterController extends Controller
{
    public function index(): View
    {
        return view('markom-master.index', [
            'jenisList'        => MarkomJenisKegiatan::withCount('evaluasis')->orderBy('nama')->get(),
            'jenisPromoList'   => MarkomJenisPromo::withCount('evaluasis')->orderBy('nama')->get(),
            'voucherList'      => MarkomVoucher::orderBy('id')->get(),
            'ambangLayak'      => MarkomPengaturan::nilai(MarkomPengaturan::AMBANG_LAYAK, 30),
            'ambangTimbang'    => MarkomPengaturan::nilai(MarkomPengaturan::AMBANG_PERTIMBANGKAN, 10),
        ]);
    }

    public function store(Request $request, string $type): RedirectResponse
    {
        [$modelClass, $table, $label] = $this->resolveType($type);

        $data = $request->validate([
            'nama' => ['required', 'string', 'max:100', Rule::unique($table, 'nama')],
        ], [
            'nama.required' => "Nama {$label} wajib diisi.",
            'nama.unique'   => "{$label} dengan nama tersebut sudah ada.",
        ]);

        $modelClass::create(['nama' => trim($data['nama']), 'is_active' => true]);

        return back()->with('success', "{$label} berhasil ditambahkan.");
    }

    public function update(Request $request, string $type, int $id): RedirectResponse
    {
        [$modelClass, $table, $label] = $this->resolveType($type);
        $item = $modelClass::findOrFail($id);

        $data = $request->validate([
            'nama' => ['required', 'string', 'max:100', Rule::unique($table, 'nama')->ignore($item->id)],
        ], [
            'nama.required' => "Nama {$label} wajib diisi.",
            'nama.unique'   => "{$label} dengan nama tersebut sudah ada.",
        ]);

        $item->update([
            'nama'      => trim($data['nama']),
            'is_active' => $request->boolean('is_active'),
        ]);

        return back()->with('success', "{$label} berhasil diperbarui.");
    }

    public function destroy(string $type, int $id): RedirectResponse
    {
        [$modelClass, , $label] = $this->resolveType($type);
        $item = $modelClass::findOrFail($id);

        if (($item instanceof MarkomJenisKegiatan || $item instanceof MarkomJenisPromo) && $item->evaluasis()->exists()) {
            return back()->with('error', "{$label} sudah dipakai pada riwayat evaluasi. Nonaktifkan saja, jangan dihapus.");
        }

        $item->delete();

        return back()->with('success', "{$label} berhasil dihapus.");
    }

    public function updateAmbang(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'ambang_layak'   => ['required', 'numeric', 'min:0', 'max:1000'],
            'ambang_timbang' => ['required', 'numeric', 'min:0', 'max:1000', 'lt:ambang_layak'],
        ], [
            'ambang_timbang.lt' => 'Ambang "Dipertimbangkan" harus lebih kecil dari ambang "Layak Diulang".',
        ]);

        MarkomPengaturan::simpan(MarkomPengaturan::AMBANG_LAYAK, (float) $data['ambang_layak']);
        MarkomPengaturan::simpan(MarkomPengaturan::AMBANG_PERTIMBANGKAN, (float) $data['ambang_timbang']);

        return back()->with('success', 'Ambang batas keputusan berhasil diperbarui.');
    }

    /**
     * @return array{0: class-string<\Illuminate\Database\Eloquent\Model>, 1: string, 2: string}
     */
    private function resolveType(string $type): array
    {
        return match ($type) {
            'jenis'       => [MarkomJenisKegiatan::class, 'markom_jenis_kegiatans', 'Jenis kegiatan'],
            'jenis-promo' => [MarkomJenisPromo::class, 'markom_jenis_promos', 'Jenis promo'],
            'voucher'     => [MarkomVoucher::class, 'markom_vouchers', 'Voucher'],
            default       => abort(404),
        };
    }
}
