<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class MarginPenjualanController extends Controller
{
    // MENAMPILKAN DATA MARGIN
    public function index()
    {
        // Mengambil data dari VIEW MARGIN PENJUALAN
        $margin = DB::select("
            SELECT
                `No.` AS idmargin_penjualan,
                `Persen` AS persen,
                `Nama User` AS username,
                `Dibuat` AS created_at,
                `Status` AS status,
                `Update` AS updated_at
            FROM view_margin_penjualan
            ORDER BY `No.` ASC
        ");

        return view('margin.index', compact('margin'));
    }


    // FORM TAMBAH
    public function create()
    {
        // Mengambil data user dari VIEW USER
        $user = DB::select("
            SELECT
                `No.` AS iduser,
                `Nama User` AS username
            FROM view_user
        ");

        return view('margin.create', compact('user'));
    }


    // SIMPAN DATA
    public function store(Request $request)
    {
        $request->validate([
            'iduser' => 'required|integer',
            'persen' => 'required|numeric|min:0|max:100',
            'status' => 'required|in:0,1'
        ]);

        // Memeriksa user melalui VIEW USER
        $cekUser = DB::selectOne("
            SELECT `No.` AS iduser
            FROM view_user
            WHERE `No.` = ?
        ", [$request->iduser]);

        if (!$cekUser) {
            return back()->withInput()
                ->with('error', 'User tidak ditemukan.');
        }

        try {

            DB::transaction(function () use ($request) {

                // Jika margin baru diaktifkan,
                // nonaktifkan semua margin yang sebelumnya aktif.
                if ($request->status == 1) {

                    DB::update("
                        UPDATE margin_penjualan
                        SET status = 0,
                            updated_at = NOW()
                        WHERE status = 1
                    ");

                }

                // Membuat ID baru
                $id = DB::selectOne("
                    SELECT COALESCE(MAX(idmargin_penjualan), 0) + 1 AS idbaru
                    FROM margin_penjualan
                ");

                // INSERT ke tabel asli
                DB::insert("
                    INSERT INTO margin_penjualan
                    (
                        idmargin_penjualan,
                        iduser,
                        created_at,
                        persen,
                        status,
                        updated_at
                    )
                    VALUES (?, ?, NOW(), ?, ?, NOW())
                ", [
                    $id->idbaru,
                    $request->iduser,
                    $request->persen,
                    $request->status
                ]);

            });

            return redirect()->route('margin.index')
                ->with('success', 'Margin penjualan berhasil ditambahkan!');

        } catch (\Exception $e) {

            return back()->withInput()
                ->with('error', 'Gagal menambahkan margin penjualan: ' . $e->getMessage());
        }
    }


    // FORM EDIT
    public function edit($id)
    {
        /*
         * Mengambil data dari tabel asli.
         * VIEW margin tidak menyediakan iduser dan
         * status numerik yang dibutuhkan form edit.
         */
        $margin = DB::selectOne("
            SELECT *
            FROM margin_penjualan
            WHERE idmargin_penjualan = ?
        ", [$id]);

        if (!$margin) {
            abort(404);
        }

        // Mengambil daftar user melalui VIEW USER
        $user = DB::select("
            SELECT
                `No.` AS iduser,
                `Nama User` AS username
            FROM view_user
        ");

        return view('margin.edit', compact('margin', 'user'));
    }


    // UPDATE DATA
    public function update(Request $request, $id)
    {
        $request->validate([
            'iduser' => 'required|integer',
            'persen' => 'required|numeric|min:0|max:100',
            'status' => 'required|in:0,1'
        ]);

        // Memeriksa data margin
        $cekMargin = DB::selectOne("
            SELECT idmargin_penjualan
            FROM margin_penjualan
            WHERE idmargin_penjualan = ?
        ", [$id]);

        if (!$cekMargin) {
            return redirect()->route('margin.index')
                ->with('error', 'Data margin tidak ditemukan.');
        }

        // Memeriksa user melalui VIEW USER
        $cekUser = DB::selectOne("
            SELECT `No.` AS iduser
            FROM view_user
            WHERE `No.` = ?
        ", [$request->iduser]);

        if (!$cekUser) {
            return back()->withInput()
                ->with('error', 'User tidak ditemukan.');
        }

        try {

            DB::transaction(function () use ($request, $id) {

                // Jika margin yang diedit diaktifkan,
                // nonaktifkan semua margin aktif lainnya.
                if ($request->status == 1) {

                    DB::update("
                        UPDATE margin_penjualan
                        SET status = 0,
                            updated_at = NOW()
                        WHERE status = 1
                        AND idmargin_penjualan != ?
                    ", [$id]);

                }

                // UPDATE ke tabel asli
                DB::update("
                    UPDATE margin_penjualan
                    SET
                        iduser = ?,
                        persen = ?,
                        status = ?,
                        updated_at = NOW()
                    WHERE idmargin_penjualan = ?
                ", [
                    $request->iduser,
                    $request->persen,
                    $request->status,
                    $id
                ]);

            });

            return redirect()->route('margin.index')
                ->with('success', 'Margin penjualan berhasil diperbarui!');

        } catch (\Exception $e) {

            return back()->withInput()
                ->with('error', 'Gagal memperbarui margin penjualan: ' . $e->getMessage());
        }
    }


    // HAPUS DATA
    public function destroy($id)
    {
        try {

            // DELETE ke tabel asli
            DB::delete("
                DELETE FROM margin_penjualan
                WHERE idmargin_penjualan = ?
            ", [$id]);

            return redirect()->route('margin.index')
                ->with('success', 'Margin penjualan berhasil dihapus!');

        } catch (\Illuminate\Database\QueryException $e) {

            return redirect()->route('margin.index')
                ->with('error', 'Margin tidak bisa dihapus karena masih digunakan dalam transaksi.');
        }
    }
}
