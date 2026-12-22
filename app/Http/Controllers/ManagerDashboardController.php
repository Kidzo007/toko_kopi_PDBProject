<?php

namespace App\Http\Controllers;

use Illuminate\Support\Facades\DB;

class ManagerDashboardController extends Controller
{
    public function index()
    {
        // ==========================================
        // STATISTIK MASTER
        // ==========================================

        // Total barang
        $totalBarang = DB::selectOne("
            SELECT COUNT(*) AS total
            FROM view_barang
        ")->total;

        // Total vendor
        $totalVendor = DB::selectOne("
            SELECT COUNT(*) AS total
            FROM view_vendor
        ")->total;

        // Total user
        $totalUser = DB::selectOne("
            SELECT COUNT(*) AS total
            FROM view_user
        ")->total;


        // ==========================================
        // STATISTIK TRANSAKSI
        // ==========================================

        // Total penjualan
        $totalPenjualan = DB::selectOne("
            SELECT COUNT(*) AS total
            FROM view_penjualan
        ")->total;

        // Total pengadaan
        $totalPengadaan = DB::selectOne("
            SELECT COUNT(*) AS total
            FROM view_pengadaan
        ")->total;


        // ==========================================
        // TOTAL PENDAPATAN PENJUALAN
        // ==========================================

        $pendapatan = DB::selectOne("
            SELECT COALESCE(SUM(total_nilai), 0) AS total
            FROM view_penjualan
        ")->total;


        // ==========================================
        // TOTAL NILAI PENGADAAN
        // ==========================================

        $nilaiPengadaan = DB::selectOne("
            SELECT COALESCE(SUM(total_nilai), 0) AS total
            FROM view_pengadaan
        ")->total;


        // ==========================================
        // 5 TRANSAKSI PENJUALAN TERBARU
        // ==========================================

        $penjualanTerbaru = DB::select("
            SELECT *
            FROM view_penjualan
            ORDER BY created_at DESC
            LIMIT 5
        ");

        // Menyesuaikan nama properti dengan Blade
        foreach ($penjualanTerbaru as $penjualan) {
            $penjualan->username = $penjualan->nama_kasir;
        }


        // ==========================================
        // 5 PENGADAAN TERBARU
        // ==========================================

        $pengadaanTerbaru = DB::select("
            SELECT *
            FROM view_pengadaan
            ORDER BY `timestamp` DESC
            LIMIT 5
        ");


        // ==========================================
        // MENAMPILKAN DASHBOARD MANAGER
        // ==========================================

        return view('dashboard.manager', compact(
            'totalBarang',
            'totalVendor',
            'totalUser',
            'totalPenjualan',
            'totalPengadaan',
            'pendapatan',
            'nilaiPengadaan',
            'penjualanTerbaru',
            'pengadaanTerbaru'
        ));
    }
}
