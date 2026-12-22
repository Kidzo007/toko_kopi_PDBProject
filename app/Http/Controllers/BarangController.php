<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class BarangController extends Controller
{
    // MENAMPILKAN DATA BARANG
    public function index()
    {
        // Mengambil data dari VIEW BARANG
        $barang = DB::select("
            SELECT
                `No.` AS idbarang,
                `Nama Barang` AS nama,
                `Jenis Barang` AS jenis,
                `Nama Satuan` AS nama_satuan,
                `Harga` AS harga,
                `Status` AS status
            FROM view_barang
            ORDER BY `No.` ASC
        ");

        return view('barang.index', compact('barang'));
    }


    // MENAMPILKAN FORM TAMBAH
    public function create()
    {
        // Mengambil data satuan dari VIEW SATUAN
        $satuan = DB::select("
            SELECT
                `No` AS idsatuan,
                `Satuan` AS nama_satuan
            FROM view_satuan
            WHERE `Status` = 'Aktif'
        ");

        return view('barang.create', compact('satuan'));
    }


    // MENYIMPAN DATA BARANG
    public function store(Request $request)
    {
        $request->validate([
            'nama' => 'required|max:45',
            'jenis' => 'required|in:J,B',
            'idsatuan' => 'required|integer',
            'harga' => 'required|integer|min:0',
            'status' => 'required|in:0,1'
        ]);

        // Memeriksa satuan melalui VIEW
        $cekSatuan = DB::selectOne("
            SELECT `No` AS idsatuan
            FROM view_satuan
            WHERE `No` = ?
        ", [$request->idsatuan]);

        if (!$cekSatuan) {
            return back()->withInput()
                ->with('error', 'Satuan tidak ditemukan.');
        }

        // Mengambil ID barang berikutnya melalui VIEW
        $id = DB::selectOne("
            SELECT COALESCE(MAX(`No.`), 0) + 1 AS idbaru
            FROM view_barang
        ");

        // INSERT ke tabel asli
        DB::insert("
            INSERT INTO barang
            (
                idbarang,
                idsatuan,
                jenis,
                nama,
                status,
                harga
            )
            VALUES (?, ?, ?, ?, ?, ?)
        ", [
            $id->idbaru,
            $request->idsatuan,
            $request->jenis,
            $request->nama,
            $request->status,
            $request->harga
        ]);

        return redirect()->route('barang.index')
            ->with('success', 'Data barang berhasil ditambahkan!');
    }


    // MENAMPILKAN FORM EDIT
    public function edit($id)
    {
        /*
         * Mengambil data dari tabel barang.
         * VIEW view_barang tidak menyediakan idsatuan
         * dalam bentuk ID asli dan status numerik.
         * Keduanya dibutuhkan oleh form edit.
         */
        $barang = DB::selectOne("
            SELECT
                idbarang,
                idsatuan,
                jenis,
                nama,
                status,
                harga
            FROM barang
            WHERE idbarang = ?
        ", [$id]);

        if (!$barang) {
            abort(404);
        }

        // Mengambil satuan dari VIEW SATUAN
        $satuan = DB::select("
            SELECT
                `No` AS idsatuan,
                `Satuan` AS nama_satuan
            FROM view_satuan
        ");

        return view('barang.edit', compact('barang', 'satuan'));
    }


    // MEMPERBARUI DATA BARANG
    public function update(Request $request, $id)
    {
        $request->validate([
            'nama' => 'required|max:45',
            'jenis' => 'required|in:J,B',
            'idsatuan' => 'required|integer',
            'harga' => 'required|integer|min:0',
            'status' => 'required|in:0,1'
        ]);

        // Memperbarui data pada tabel asli
        DB::update("
            UPDATE barang
            SET
                idsatuan = ?,
                jenis = ?,
                nama = ?,
                status = ?,
                harga = ?
            WHERE idbarang = ?
        ", [
            $request->idsatuan,
            $request->jenis,
            $request->nama,
            $request->status,
            $request->harga,
            $id
        ]);

        return redirect()->route('barang.index')
            ->with('success', 'Data barang berhasil diperbarui!');
    }


    // MENGHAPUS DATA BARANG
    public function destroy($id)
    {
        try {

            // Menghapus data dari tabel asli
            DB::delete("
                DELETE FROM barang
                WHERE idbarang = ?
            ", [$id]);

            return redirect()->route('barang.index')
                ->with('success', 'Data barang berhasil dihapus!');

        } catch (\Illuminate\Database\QueryException $e) {

            return redirect()->route('barang.index')
                ->with('error', 'Barang tidak bisa dihapus karena masih digunakan pada transaksi.');
        }
    }
}
