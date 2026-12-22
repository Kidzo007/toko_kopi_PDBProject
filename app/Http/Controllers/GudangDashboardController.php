<?php

namespace App\Http\Controllers;

use Illuminate\Support\Facades\DB;

class GudangDashboardController extends Controller
{
    // MENAMPILKAN DASHBOARD GUDANG
    public function index()
    {
        // Mengambil seluruh barang dari VIEW
        $semuaBarang = DB::select("
            SELECT *
            FROM view_barang
            ORDER BY `Nama Barang` ASC
        ");

        // Mengambil riwayat kartu stok dari VIEW
        $riwayatStok = DB::select("
            SELECT *
            FROM view_kartu_stok
            ORDER BY idkartu_stok DESC
        ");

        // Menghitung jumlah barang
        $totalBarang = count($semuaBarang);

        // Menyimpan barang aktif
        $barangAktif = [];

        foreach ($semuaBarang as $item) {
            if (strtolower(trim((string) $item->Status)) === 'aktif') {
                $barangAktif[] = $item;
            }
        }

        // Menghitung total barang aktif
        $jumlahBarangAktif = count($barangAktif);

        // Menghitung total barang masuk dan keluar
        $totalMasuk = 0;
        $totalKeluar = 0;

        foreach ($riwayatStok as $stok) {
            $totalMasuk += (int) $stok->masuk;
            $totalKeluar += (int) $stok->keluar;
        }

        // Membuat daftar stok barang
        $daftarStok = [];

        foreach ($barangAktif as $item) {
            $idbarang = (int) $item->{'No.'};

            $stokTerakhir = 0;

            foreach ($riwayatStok as $stok) {
                if ((int) $stok->idbarang === $idbarang) {
                    $stokTerakhir = (int) $stok->stock;
                    break;
                }
            }

            $daftarStok[] = (object) [
                'idbarang' => $idbarang,
                'nama' => $item->{'Nama Barang'},
                'jenis' => $item->{'Jenis Barang'},
                'nama_satuan' => $item->{'Nama Satuan'},
                'harga' => $item->Harga,
                'stok' => $stokTerakhir
            ];
        }

        // Menghitung total stok keseluruhan
        $totalStok = 0;

        foreach ($daftarStok as $item) {
            $totalStok += $item->stok;
        }

        // Mengambil barang dengan stok menipis (maksimal 5)
        $stokMenipis = [];

        foreach ($daftarStok as $item) {
            if ($item->stok <= 5) {
                $stokMenipis[] = $item;
            }
        }

        return view('dashboard.gudang', compact(
            'totalBarang',
            'jumlahBarangAktif',
            'totalMasuk',
            'totalKeluar',
            'totalStok',
            'daftarStok',
            'riwayatStok',
            'stokMenipis'
        ));
    }

    // MENAMPILKAN HALAMAN LIHAT STOK BARANG
    public function stokBarang()
    {
        // Mengambil seluruh barang dari VIEW
        $semuaBarang = DB::select("
            SELECT *
            FROM view_barang
            ORDER BY `Nama Barang` ASC
        ");

        // Mengambil riwayat stok dari VIEW
        $riwayatStok = DB::select("
            SELECT *
            FROM view_kartu_stok
            ORDER BY idkartu_stok DESC
        ");

        $barang = [];

        foreach ($semuaBarang as $item) {

            // Filter barang aktif melalui PHP
            if (strtolower(trim((string) $item->Status)) !== 'aktif') {
                continue;
            }

            $idbarang = (int) $item->{'No.'};

            $stokTerakhir = 0;

            foreach ($riwayatStok as $stok) {
                if ((int) $stok->idbarang === $idbarang) {
                    $stokTerakhir = (int) $stok->stock;
                    break;
                }
            }

            $barang[] = (object) [
                'idbarang' => $idbarang,
                'nama' => $item->{'Nama Barang'},
                'jenis' => $item->{'Jenis Barang'},
                'nama_satuan' => $item->{'Nama Satuan'},
                'harga' => $item->Harga,
                'stok' => $stokTerakhir
            ];
        }

        return view('gudang.stok', compact(
            'barang',
            'riwayatStok'
        ));
    }
}
