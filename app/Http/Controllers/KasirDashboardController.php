<?php

namespace App\Http\Controllers;

use Illuminate\Support\Facades\DB;

class KasirDashboardController extends Controller
{
    public function index()
    {
        // TOTAL SELURUH TRANSAKSI
        $totalTransaksi = DB::selectOne("
            SELECT COUNT(*) AS total
            FROM view_penjualan
        ")->total;

        // TRANSAKSI HARI INI
        $transaksiHariIni = DB::selectOne("
            SELECT COUNT(*) AS total
            FROM view_penjualan
            WHERE DATE(created_at) = CURDATE()
        ")->total;

        // TOTAL PENJUALAN HARI INI
        $penjualanHariIni = DB::selectOne("
            SELECT COALESCE(SUM(total_nilai), 0) AS total
            FROM view_penjualan
            WHERE DATE(created_at) = CURDATE()
        ")->total;

        // TOTAL PENDAPATAN KESELURUHAN
        $totalPendapatan = DB::selectOne("
            SELECT COALESCE(SUM(total_nilai), 0) AS total
            FROM view_penjualan
        ")->total;

        // 10 TRANSAKSI TERBARU
        $transaksiTerbaru = DB::select("
            SELECT *
            FROM view_penjualan
            ORDER BY created_at DESC
            LIMIT 10
        ");

        // MENYESUAIKAN NAMA KOLOM VIEW DENGAN BLADE
        foreach ($transaksiTerbaru as $transaksi) {
            $transaksi->username = $transaksi->nama_kasir;
        }

        // DAFTAR BARANG AKTIF
        $daftarBarang = DB::select("
            SELECT *
            FROM view_barang
            WHERE Status = 'Aktif'
            ORDER BY `Nama Barang` ASC
        ");

        // MENYESUAIKAN NAMA KOLOM VIEW DENGAN BLADE
        foreach ($daftarBarang as $barang) {
            $barang->idbarang = $barang->{'No.'};
            $barang->nama = $barang->{'Nama Barang'};
            $barang->harga = $barang->Harga;
            $barang->nama_satuan = $barang->{'Nama Satuan'};
        }

        return view('dashboard.kasir', compact(
            'totalTransaksi',
            'transaksiHariIni',
            'penjualanHariIni',
            'totalPendapatan',
            'transaksiTerbaru',
            'daftarBarang'
        ));
    }
}
