<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class KartuStokController extends Controller
{
    // ==========================================
    // 1. MENAMPILKAN RIWAYAT KARTU STOK
    // ==========================================
    public function index(Request $request)
    {
        $keyword = trim((string) $request->input('keyword'));

        // Mengambil riwayat stok melalui VIEW
        $semuaStok = DB::select("
            SELECT *
            FROM view_kartu_stok
            ORDER BY idkartu_stok DESC
        ");

        // Mengambil data barang melalui VIEW
        $semuaBarang = DB::select("
            SELECT *
            FROM view_barang
        ");

        // Membuat daftar satuan berdasarkan ID barang
        $dataBarang = [];

        foreach ($semuaBarang as $barang) {
            $idbarang = (int) $barang->{'No.'};

            $dataBarang[$idbarang] = [
                'nama_barang' => $barang->{'Nama Barang'},
                'nama_satuan' => $barang->{'Nama Satuan'}
            ];
        }

        $kartuStok = [];
        $daftarBarang = [];

        $totalMasuk = 0;
        $totalKeluar = 0;

        foreach ($semuaStok as $stok) {

            $idbarang = (int) $stok->idbarang;

            $namaBarang = $dataBarang[$idbarang]['nama_barang'] ?? '-';
            $namaSatuan = $dataBarang[$idbarang]['nama_satuan'] ?? '-';

            $stok->nama_barang = $namaBarang;
            $stok->nama_satuan = $namaSatuan;

            $totalMasuk += (int) $stok->masuk;
            $totalKeluar += (int) $stok->keluar;

            $daftarBarang[$idbarang] = true;

            // Filter pencarian dilakukan di PHP
            if ($keyword !== '') {
                $cocokNama = stripos($namaBarang, $keyword) !== false;
                $cocokTransaksi = stripos(
                    (string) $stok->idtransaksi,
                    $keyword
                ) !== false;

                if (!$cocokNama && !$cocokTransaksi) {
                    continue;
                }
            }

            $kartuStok[] = $stok;
        }

        $jumlahBarang = (object) [
            'total' => count($daftarBarang)
        ];

        $totalMasuk = (object) [
            'total' => $totalMasuk
        ];

        $totalKeluar = (object) [
            'total' => $totalKeluar
        ];

        return view('kartu_stok.index', compact(
            'kartuStok',
            'jumlahBarang',
            'totalMasuk',
            'totalKeluar',
            'keyword'
        ));
    }


    // ==========================================
    // 2. MENAMPILKAN STOK TERAKHIR SETIAP BARANG
    // ==========================================
    public function stokBarang()
    {
        // Mengambil seluruh barang melalui VIEW
        // Tidak menggunakan WHERE Status = 'Aktif'
        $semuaBarang = DB::select("
            SELECT *
            FROM view_barang
            ORDER BY `Nama Barang` ASC
        ");

        // Mengambil seluruh riwayat stok melalui VIEW
        $semuaStok = DB::select("
            SELECT *
            FROM view_kartu_stok
            ORDER BY idkartu_stok DESC
        ");

        // Menyimpan stok terakhir setiap barang
        $stokTerakhir = [];

        foreach ($semuaStok as $stok) {
            $idbarang = (int) $stok->idbarang;

            // Karena data sudah diurutkan DESC,
            // data pertama adalah stok terbaru.
            if (!array_key_exists($idbarang, $stokTerakhir)) {
                $stokTerakhir[$idbarang] = (int) $stok->stock;
            }
        }

        $stokBarang = [];

        foreach ($semuaBarang as $barang) {

            // Filter barang aktif dilakukan di PHP
            $status = strtolower(trim((string) $barang->Status));

            if ($status !== 'aktif') {
                continue;
            }

            $idbarang = (int) $barang->{'No.'};

            // Menyesuaikan nama properti dengan Blade
            $stokBarang[] = (object) [
                'idbarang' => $idbarang,
                'nama' => $barang->{'Nama Barang'},
                'nama_satuan' => $barang->{'Nama Satuan'},
                'stok_terakhir' => $stokTerakhir[$idbarang] ?? 0
            ];
        }

        return view('kartu_stok.stok', compact('stokBarang'));
    }
}
