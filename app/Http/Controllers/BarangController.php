<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Database\QueryException;

class BarangController extends Controller
{
    // MENAMPILKAN DATA BARANG
    public function index()
    {
        $barang = DB::select("
            SELECT *
            FROM view_barang
            ORDER BY `No.` ASC
        ");

        // Menyesuaikan nama kolom VIEW dengan Blade
        foreach ($barang as $item) {
            $item->idbarang = $item->{'No.'};
            $item->nama = $item->{'Nama Barang'};
            $item->jenis = $item->{'Jenis Barang'};
            $item->nama_satuan = $item->{'Nama Satuan'};
            $item->harga = $item->Harga;
            $item->status = $item->Status;
        }

        return view('barang.index', compact('barang'));
    }

    // MENAMPILKAN FORM TAMBAH BARANG
    public function create()
    {
        // COLLATE digunakan untuk menyamakan collation
        // agar tidak terjadi Illegal mix of collations
        $satuan = DB::select("
            SELECT *
            FROM view_satuan
            WHERE `Status` COLLATE utf8mb4_unicode_ci =
                  'Aktif' COLLATE utf8mb4_unicode_ci
        ");

        foreach ($satuan as $item) {
            $item->idsatuan = $item->No;
            $item->nama_satuan = $item->Satuan;
        }

        return view('barang.create', compact('satuan'));
    }

    // MENYIMPAN BARANG BARU
    public function store(Request $request)
    {
        $request->validate([
            'nama' => 'required|string|max:45',
            'jenis' => 'required|in:J,B',
            'idsatuan' => 'required|integer',
            'harga' => 'required|integer|min:0',
            'status' => 'required|in:0,1',
        ]);

        // Memastikan satuan tersedia
        $cekSatuan = DB::selectOne("
            SELECT *
            FROM view_satuan
            WHERE `No` = ?
        ", [$request->idsatuan]);

        if (!$cekSatuan) {
            return back()
                ->withInput()
                ->with('error', 'Satuan tidak ditemukan.');
        }

        // Mengambil ID barang berikutnya
        $id = DB::selectOne("
            SELECT COALESCE(MAX(idbarang), 0) + 1 AS idbaru
            FROM barang
        ");

        // Menyimpan ke tabel barang
        DB::insert("
            INSERT INTO barang
                (idbarang, idsatuan, jenis, nama, status, harga)
            VALUES (?, ?, ?, ?, ?, ?)
        ", [
            $id->idbaru,
            $request->idsatuan,
            $request->jenis,
            $request->nama,
            $request->status,
            $request->harga
        ]);

        return redirect()
            ->route('barang.index')
            ->with('success', 'Barang berhasil ditambahkan.');
    }

    // MENAMPILKAN FORM EDIT BARANG
    public function edit($id)
    {
        // Mengambil data asli dari tabel barang
        $barang = DB::selectOne("
            SELECT *
            FROM barang
            WHERE idbarang = ?
        ", [$id]);

        if (!$barang) {
            abort(404);
        }

        // Mengambil pilihan satuan dari VIEW
        $satuan = DB::select("
            SELECT *
            FROM view_satuan
        ");

        foreach ($satuan as $item) {
            $item->idsatuan = $item->No;
            $item->nama_satuan = $item->Satuan;
        }

        return view('barang.edit', compact('barang', 'satuan'));
    }

    // MEMPERBARUI DATA BARANG
    public function update(Request $request, $id)
    {
        $request->validate([
            'nama' => 'required|string|max:45',
            'jenis' => 'required|in:J,B',
            'idsatuan' => 'required|integer',
            'harga' => 'required|integer|min:0',
            'status' => 'required|in:0,1',
        ]);

        // Memastikan satuan tersedia
        $cekSatuan = DB::selectOne("
            SELECT *
            FROM view_satuan
            WHERE `No` = ?
        ", [$request->idsatuan]);

        if (!$cekSatuan) {
            return back()
                ->withInput()
                ->with('error', 'Satuan tidak ditemukan.');
        }

        // Memperbarui tabel barang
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

        return redirect()
            ->route('barang.index')
            ->with('success', 'Data barang berhasil diperbarui.');
    }

    // MENGHAPUS BARANG
    public function destroy($id)
    {
        try {
            DB::delete("
                DELETE FROM barang
                WHERE idbarang = ?
            ", [$id]);

            return redirect()
                ->route('barang.index')
                ->with('success', 'Barang berhasil dihapus.');

        } catch (QueryException $e) {
            return redirect()
                ->route('barang.index')
                ->with(
                    'error',
                    'Barang tidak dapat dihapus karena masih digunakan pada transaksi atau data lainnya.'
                );
        }
    }
}
