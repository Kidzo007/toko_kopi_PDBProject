<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class PenjualanController extends Controller
{
    // ==========================================
    // 1. MENAMPILKAN HALAMAN PENJUALAN
    // ==========================================
    public function index()
    {
        // Mengambil margin aktif melalui VIEW
        // COLLATE mencegah Illegal mix of collations
        $margin = DB::selectOne("
            SELECT *
            FROM view_margin_penjualan
            WHERE `Status` COLLATE utf8mb4_unicode_ci =
                  'Aktif' COLLATE utf8mb4_unicode_ci
            ORDER BY `No.` DESC
            LIMIT 1
        ");

        $persenMargin = $margin ? (float) $margin->Persen : 0;
        $idmargin = $margin ? $margin->{'No.'} : null;

        // Mengambil barang melalui VIEW
        $semuaBarang = DB::select("
            SELECT *
            FROM view_barang
        ");

        // Mengambil riwayat stok melalui VIEW
        $semuaStok = DB::select("
            SELECT *
            FROM view_kartu_stok
            ORDER BY idkartu_stok DESC
        ");

        $barang = [];

        foreach ($semuaBarang as $item) {

            // Hanya barang aktif yang ditampilkan
            if (
                strtolower(trim((string) $item->Status)) !== 'aktif'
            ) {
                continue;
            }

            $idbarang = $item->{'No.'};

            // Menghitung harga jual menggunakan FUNCTION
            $hasilHarga = DB::selectOne("
                SELECT fn_harga_jual(?, ?) AS harga_jual
            ", [
                $item->Harga,
                $persenMargin
            ]);

            // Mencari stok terakhir barang
            $stokTerakhir = 0;

            foreach ($semuaStok as $stok) {
                if ((int) $stok->idbarang === (int) $idbarang) {
                    $stokTerakhir = (int) $stok->stock;
                    break;
                }
            }

            // Menyesuaikan properti dengan Blade
            $item->idbarang = $idbarang;
            $item->nama = $item->{'Nama Barang'};
            $item->harga_modal = $item->Harga;
            $item->nama_satuan = $item->{'Nama Satuan'};
            $item->harga_jual = (int) round($hasilHarga->harga_jual);
            $item->stok = $stokTerakhir;

            $barang[] = $item;
        }

        return view('penjualan.index', compact(
            'barang',
            'margin',
            'persenMargin',
            'idmargin'
        ));
    }


    // ==========================================
    // 2. MENYIMPAN TRANSAKSI PENJUALAN
    // ==========================================
    public function store(Request $request)
    {
        $request->validate([
            'idbarang' => 'required|array|min:1',
            'idbarang.*' => 'required|integer',
            'jumlah' => 'required|array|min:1',
            'jumlah.*' => 'required|integer|min:1',
        ]);

        try {

            DB::beginTransaction();

            // Mengambil user yang sedang login
            $iduser = session('iduser');

            if (!$iduser) {
                throw new \Exception(
                    'Session user tidak ditemukan. Silakan login kembali.'
                );
            }

            // Mengambil margin aktif dari tabel asli
            // Status pada tabel margin_penjualan berupa angka
            $margin = DB::selectOne("
                SELECT idmargin_penjualan, persen
                FROM margin_penjualan
                WHERE status = 1
                ORDER BY created_at DESC
                LIMIT 1
            ");

            if (!$margin) {
                throw new \Exception(
                    'Margin penjualan aktif belum tersedia.'
                );
            }

            // Membuat ID penjualan
            $dataId = DB::selectOne("
                SELECT COALESCE(MAX(idpenjualan), 0) + 1 AS idbaru
                FROM penjualan
            ");

            $idpenjualan = $dataId->idbaru;

            $subtotalTotal = 0;
            $daftarDetail = [];

            // Memeriksa setiap barang
            foreach ($request->idbarang as $index => $idbarang) {

                $jumlah = (int) $request->jumlah[$index];

                if ($jumlah < 1) {
                    throw new \Exception(
                        'Jumlah barang minimal 1.'
                    );
                }

                // Mengambil barang dan mengunci baris barang
                $dataBarang = DB::selectOne("
                    SELECT
                        b.idbarang,
                        b.nama,
                        b.harga,
                        fn_harga_jual(b.harga, ?) AS harga_jual
                    FROM barang b
                    WHERE b.idbarang = ?
                      AND b.status = 1
                    FOR UPDATE
                ", [
                    $margin->persen,
                    $idbarang
                ]);

                if (!$dataBarang) {
                    throw new \Exception(
                        'Barang tidak ditemukan atau tidak aktif.'
                    );
                }

                // Mengunci catatan stok terakhir
                $stok = DB::selectOne("
                    SELECT stock
                    FROM kartu_stok
                    WHERE idbarang = ?
                    ORDER BY idkartu_stok DESC
                    LIMIT 1
                    FOR UPDATE
                ", [$idbarang]);

                $stokTersedia = $stok ? (int) $stok->stock : 0;

                // Memastikan stok mencukupi
                if ($stokTersedia < $jumlah) {
                    throw new \Exception(
                        'Stok ' . $dataBarang->nama .
                        ' tidak mencukupi. Stok tersedia: ' .
                        $stokTersedia
                    );
                }

                $hargaJual = (int) round($dataBarang->harga_jual);

                $subtotal = $hargaJual * $jumlah;

                $subtotalTotal += $subtotal;

                $daftarDetail[] = [
                    'idbarang' => $idbarang,
                    'harga' => $hargaJual,
                    'jumlah' => $jumlah,
                    'subtotal' => $subtotal
                ];
            }

            // Menghitung PPN menggunakan FUNCTION MySQL
            $hasilPPN = DB::selectOne("
                SELECT ROUND(fn_hitung_ppn(?)) AS ppn
            ", [$subtotalTotal]);

            $ppn = (int) $hasilPPN->ppn;

            $total = $subtotalTotal + $ppn;

            // Menyimpan transaksi utama
            DB::insert("
                INSERT INTO penjualan
                (
                    idpenjualan,
                    iduser,
                    idmargin_penjualan,
                    created_at,
                    subtotal_nilai,
                    ppn,
                    total_nilai
                )
                VALUES (?, ?, ?, NOW(), ?, ?, ?)
            ", [
                $idpenjualan,
                $iduser,
                $margin->idmargin_penjualan,
                $subtotalTotal,
                $ppn,
                $total
            ]);

            // Membuat ID detail
            $dataDetailId = DB::selectOne("
                SELECT COALESCE(MAX(iddetail_penjualan), 0) + 1 AS idbaru
                FROM detail_penjualan
            ");

            $idDetail = $dataDetailId->idbaru;

            // Menyimpan detail dan menjalankan trigger
            foreach ($daftarDetail as $detail) {

                DB::insert("
                    INSERT INTO detail_penjualan
                    (
                        iddetail_penjualan,
                        penjualan_idpenjualan,
                        idbarang,
                        harga_satuan,
                        jumlah,
                        subtotal
                    )
                    VALUES (?, ?, ?, ?, ?, ?)
                ", [
                    $idDetail,
                    $idpenjualan,
                    $detail['idbarang'],
                    $detail['harga'],
                    $detail['jumlah'],
                    $detail['subtotal']
                ]);

                // Trigger otomatis mengurangi stok
                $idDetail++;
            }

            DB::commit();

            return redirect()
                ->route('penjualan.index')
                ->with(
                    'success',
                    'Transaksi berhasil disimpan! Total pembayaran: Rp ' .
                    number_format($total, 0, ',', '.')
                );

        } catch (\Throwable $e) {

            DB::rollBack();

            return back()
                ->withInput()
                ->with(
                    'error',
                    'Transaksi gagal: ' . $e->getMessage()
                );
        }
    }
}
