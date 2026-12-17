<?php

namespace App\Http\Controllers\Korporasi;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\StatusKerjasama;
use App\Models\StatusKunjungan;
use App\Models\JenisBadanUsaha;
use App\Models\JenisKegiatanUsaha;

class MasterKorporasiController extends Controller
{
    /**
     * Tampilkan halaman master data korporasi
     */
    public function index()
    {
        $statusKerjasamas   = StatusKerjasama::all();
        $statusKunjungans   = StatusKunjungan::all();
        $jenisBadanUsahas   = JenisBadanUsaha::orderBy('score')->orderBy('nama')->get();
        $jenisKegiatanUsahas= JenisKegiatanUsaha::orderBy('score')->orderBy('nama')->get();

        return view('korporasi.master.index', compact(
            'statusKerjasamas',
            'statusKunjungans',
            'jenisBadanUsahas',
            'jenisKegiatanUsahas'
        ));
    }

    // ── Status Kerjasama CRUD ───────────────────────────────────────────
    public function storeStatusKerjasama(Request $request)
    {
        $request->validate([
            'nama'        => 'required|string|max:100|unique:status_kerjasamas,nama',
            'badge_color' => 'required|string|max:255',
        ]);

        StatusKerjasama::create($request->only('nama', 'badge_color'));

        return redirect()->route('korporasi.master.index', ['tab' => 'kerjasama'])
            ->with('success', 'Status Kerjasama berhasil ditambahkan.');
    }

    public function updateStatusKerjasama(Request $request, $id)
    {
        $status = StatusKerjasama::findOrFail($id);
        $request->validate([
            'nama'        => 'required|string|max:100|unique:status_kerjasamas,nama,' . $id,
            'badge_color' => 'required|string|max:255',
        ]);

        $status->update($request->only('nama', 'badge_color'));

        return redirect()->route('korporasi.master.index', ['tab' => 'kerjasama'])
            ->with('success', 'Status Kerjasama berhasil diperbarui.');
    }

    public function destroyStatusKerjasama($id)
    {
        $status = StatusKerjasama::findOrFail($id);
        if ($status->perusahaans()->exists()) {
            return redirect()->route('korporasi.master.index', ['tab' => 'kerjasama'])
                ->with('error', 'Status Kerjasama tidak dapat dihapus karena masih digunakan pada data Perusahaan.');
        }

        $status->delete();

        return redirect()->route('korporasi.master.index', ['tab' => 'kerjasama'])
            ->with('success', 'Status Kerjasama berhasil dihapus.');
    }

    // ── Status Kunjungan CRUD ───────────────────────────────────────────
    public function storeStatusKunjungan(Request $request)
    {
        $request->validate([
            'nama'        => 'required|string|max:100|unique:status_kunjungans,nama',
            'badge_color' => 'required|string|max:255',
        ]);

        StatusKunjungan::create($request->only('nama', 'badge_color'));

        return redirect()->route('korporasi.master.index', ['tab' => 'kunjungan'])
            ->with('success', 'Status Kunjungan berhasil ditambahkan.');
    }

    public function updateStatusKunjungan(Request $request, $id)
    {
        $status = StatusKunjungan::findOrFail($id);
        $request->validate([
            'nama'        => 'required|string|max:100|unique:status_kunjungans,nama,' . $id,
            'badge_color' => 'required|string|max:255',
        ]);

        $status->update($request->only('nama', 'badge_color'));

        return redirect()->route('korporasi.master.index', ['tab' => 'kunjungan'])
            ->with('success', 'Status Kunjungan berhasil diperbarui.');
    }

    public function destroyStatusKunjungan($id)
    {
        $status = StatusKunjungan::findOrFail($id);
        if ($status->kunjungans()->exists()) {
            return redirect()->route('korporasi.master.index', ['tab' => 'kunjungan'])
                ->with('error', 'Status Kunjungan tidak dapat dihapus karena masih digunakan pada data Kunjungan Rekanan.');
        }

        $status->delete();

        return redirect()->route('korporasi.master.index', ['tab' => 'kunjungan'])
            ->with('success', 'Status Kunjungan berhasil dihapus.');
    }

    // ── Jenis Badan Usaha CRUD ──────────────────────────────────────────
    public function storeBadanUsaha(Request $request)
    {
        $request->validate([
            'nama'  => 'required|string|max:150|unique:jenis_badan_usahas,nama',
            'score' => 'required|integer|min:1|max:5',
        ]);

        JenisBadanUsaha::create($request->only('nama', 'score'));

        return redirect()->route('korporasi.master.index', ['tab' => 'badan-usaha'])
            ->with('success', 'Jenis Badan Usaha berhasil ditambahkan.');
    }

    public function updateBadanUsaha(Request $request, $id)
    {
        $item = JenisBadanUsaha::findOrFail($id);
        $request->validate([
            'nama'  => 'required|string|max:150|unique:jenis_badan_usahas,nama,' . $id,
            'score' => 'required|integer|min:1|max:5',
        ]);

        $item->update($request->only('nama', 'score'));

        return redirect()->route('korporasi.master.index', ['tab' => 'badan-usaha'])
            ->with('success', 'Jenis Badan Usaha berhasil diperbarui.');
    }

    // ── Jenis Kegiatan Usaha CRUD ───────────────────────────────────────
    public function storeKegiatanUsaha(Request $request)
    {
        $request->validate([
            'nama'  => 'required|string|max:150|unique:jenis_kegiatan_usahas,nama',
            'score' => 'required|integer|min:1|max:5',
        ]);

        JenisKegiatanUsaha::create($request->only('nama', 'score'));

        return redirect()->route('korporasi.master.index', ['tab' => 'kegiatan-usaha'])
            ->with('success', 'Jenis Kegiatan Usaha berhasil ditambahkan.');
    }

    public function updateKegiatanUsaha(Request $request, $id)
    {
        $item = JenisKegiatanUsaha::findOrFail($id);
        $request->validate([
            'nama'  => 'required|string|max:150|unique:jenis_kegiatan_usahas,nama,' . $id,
            'score' => 'required|integer|min:1|max:5',
        ]);

        $item->update($request->only('nama', 'score'));

        return redirect()->route('korporasi.master.index', ['tab' => 'kegiatan-usaha'])
            ->with('success', 'Jenis Kegiatan Usaha berhasil diperbarui.');
    }
}
