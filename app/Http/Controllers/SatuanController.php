<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Database\QueryException;

class SatuanController extends Controller
{
    // MENAMPILKAN DATA SATUAN
    public function index()
    {
        $satuan = DB::select("
            SELECT *
            FROM view_satuan
            ORDER BY `No` ASC
        ");

        // Menyesuaikan properti VIEW dengan Blade
        foreach ($satuan as $item) {
            $item->idsatuan = $item->No;
            $item->nama_satuan = $item->Satuan;

            // Mengubah status teks VIEW menjadi angka
            // Aktif = 1, Non Aktif = 0
            $status = strtolower(trim((string) $item->Status));

            $item->status = ($status === 'aktif') ? 1 : 0;
        }

        return view('satuan.index', compact('satuan'));
    }

    // MENAMPILKAN FORM TAMBAH SATUAN
    public function create()
    {
        return view('satuan.create');
    }

    // MENYIMPAN SATUAN BARU
    public function store(Request $request)
    {
        $request->validate([
            'nama_satuan' => 'required|string|max:45',
            'status' => 'required|in:0,1',
        ]);

        // Mengecek nama satuan yang sama
        $cek = DB::selectOne("
            SELECT *
            FROM satuan
            WHERE nama_satuan COLLATE utf8mb4_unicode_ci =
                  ? COLLATE utf8mb4_unicode_ci
        ", [$request->nama_satuan]);

        if ($cek) {
            return back()
                ->withInput()
                ->with('error', 'Nama satuan sudah tersedia.');
        }

        // Mengambil ID satuan berikutnya
        $id = DB::selectOne("
            SELECT COALESCE(MAX(idsatuan), 0) + 1 AS idbaru
            FROM satuan
        ");

        // Menyimpan data ke tabel satuan
        DB::insert("
            INSERT INTO satuan (idsatuan, nama_satuan, status)
            VALUES (?, ?, ?)
        ", [
            $id->idbaru,
            $request->nama_satuan,
            $request->status
        ]);

        return redirect()
            ->route('satuan.index')
            ->with('success', 'Satuan berhasil ditambahkan.');
    }

    // MENAMPILKAN FORM EDIT SATUAN
    public function edit($id)
    {
        $satuan = DB::selectOne("
            SELECT *
            FROM satuan
            WHERE idsatuan = ?
        ", [$id]);

        if (!$satuan) {
            abort(404);
        }

        return view('satuan.edit', compact('satuan'));
    }

    // MEMPERBARUI DATA SATUAN
    public function update(Request $request, $id)
    {
        $request->validate([
            'nama_satuan' => 'required|string|max:45',
            'status' => 'required|in:0,1',
        ]);

        // Mengecek nama satuan duplikat selain data yang sedang diedit
        $cek = DB::selectOne("
            SELECT *
            FROM satuan
            WHERE nama_satuan COLLATE utf8mb4_unicode_ci =
                  ? COLLATE utf8mb4_unicode_ci
              AND idsatuan <> ?
        ", [
            $request->nama_satuan,
            $id
        ]);

        if ($cek) {
            return back()
                ->withInput()
                ->with('error', 'Nama satuan sudah digunakan.');
        }

        // Memperbarui data satuan
        DB::update("
            UPDATE satuan
            SET nama_satuan = ?,
                status = ?
            WHERE idsatuan = ?
        ", [
            $request->nama_satuan,
            $request->status,
            $id
        ]);

        return redirect()
            ->route('satuan.index')
            ->with('success', 'Data satuan berhasil diperbarui.');
    }

    // MENGHAPUS DATA SATUAN
    public function destroy($id)
    {
        try {
            DB::delete("
                DELETE FROM satuan
                WHERE idsatuan = ?
            ", [$id]);

            return redirect()
                ->route('satuan.index')
                ->with('success', 'Satuan berhasil dihapus.');

        } catch (QueryException $e) {
            return redirect()
                ->route('satuan.index')
                ->with(
                    'error',
                    'Satuan tidak dapat dihapus karena masih digunakan oleh data barang.'
                );
        }
    }
}
