<?php

namespace App\Http\Controllers;

use Illuminate\Support\Facades\DB;

class PembelianDashboardController extends Controller
{
    public function index()
    {
        // ==========================================
        // TOTAL PENGADAAN
        // ==========================================

        $totalPengadaan = DB::selectOne("
            SELECT COUNT(*) AS total
            FROM view_pengadaan
        ")->total;


        // ==========================================
        // TOTAL NILAI PENGADAAN
        // ==========================================

        $totalNilaiPengadaan = DB::selectOne("
            SELECT COALESCE(SUM(total_nilai), 0) AS total
            FROM view_pengadaan
        ")->total;


        // ==========================================
        // TOTAL VENDOR
        // ==========================================

        $totalVendor = DB::selectOne("
            SELECT COUNT(*) AS total
            FROM view_vendor
        ")->total;


        // ==========================================
        // TOTAL PENGADAAN HARI INI
        // ==========================================

        $pengadaanHariIni = DB::selectOne("
            SELECT COUNT(*) AS total
            FROM view_pengadaan
            WHERE DATE(`timestamp`) = CURDATE()
        ")->total;


        // ==========================================
        // RIWAYAT PENGADAAN TERBARU
        // ==========================================

        $pengadaanTerbaru = DB::select("
            SELECT *
            FROM view_pengadaan
            ORDER BY `timestamp` DESC
            LIMIT 10
        ");

        // Menyesuaikan nama properti untuk Blade
        foreach ($pengadaanTerbaru as $pengadaan) {
            $pengadaan->username = $pengadaan->nama_petugas;
        }


        // ==========================================
        // DETAIL BARANG YANG DIBELI
        // ==========================================

        $detailPembelian = DB::select("
            SELECT *
            FROM view_detail_pengadaan
            ORDER BY `timestamp` DESC
            LIMIT 10
        ");


        // ==========================================
        // MENAMPILKAN DASHBOARD PEMBELIAN
        // ==========================================

        return view('dashboard.pembelian', compact(
            'totalPengadaan',
            'totalNilaiPengadaan',
            'totalVendor',
            'pengadaanHariIni',
            'pengadaanTerbaru',
            'detailPembelian'
        ));
    }
}
