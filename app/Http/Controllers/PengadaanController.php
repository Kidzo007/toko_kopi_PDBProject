<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class PengadaanController extends Controller
{
    // MENAMPILKAN DATA PENGADAAN
    public function index()
    {
        $pengadaan = DB::select("
            SELECT *
            FROM view_pengadaan
            ORDER BY `timestamp` DESC
        ");

        // Menyesuaikan nama kolom VIEW dengan Blade
        foreach ($pengadaan as $item) {
            $item->username = $item->nama_petugas;
        }

        return view('pengadaan.index', compact('pengadaan'));
    }

    // MENAMPILKAN FORM TAMBAH PENGADAAN
    public function create()
    {
        // Mengambil vendor melalui VIEW
        $semuaVendor = DB::select("
            SELECT *
            FROM view_vendor
        ");

        // Mengambil barang melalui VIEW
        $semuaBarang = DB::select("
            SELECT *
            FROM view_barang
        ");

        // Memilih vendor aktif
        $vendor = [];

        foreach ($semuaVendor as $item) {
            if (strtolower(trim((string) $item->Status)) === 'aktif') {
                $item->idvendor = $item->{'No.'};
                $item->nama_vendor = $item->{'Nama Vendor'};

                $vendor[] = $item;
            }
        }

        // Memilih barang aktif
        $barang = [];

        foreach ($semuaBarang as $item) {
            if (strtolower(trim((string) $item->Status)) === 'aktif') {
                $item->idbarang = $item->{'No.'};
                $item->nama = $item->{'Nama Barang'};
                $item->harga = $item->Harga;
                $item->nama_satuan = $item->{'Nama Satuan'};

                $barang[] = $item;
            }
        }

        return view('pengadaan.create', compact('vendor', 'barang'));
    }

    // MENYIMPAN DATA PENGADAAN
    public function store(Request $request)
    {
        $request->validate([
            'idvendor' => 'required|integer',
            'idbarang' => 'required|array|min:1',
            'idbarang.*' => 'required|integer',
            'jumlah' => 'required|array|min:1',
            'jumlah.*' => 'required|integer|min:1',
        ]);

        try {
            DB::beginTransaction();

            // Memeriksa vendor aktif
            $semuaVendor = DB::select("
                SELECT *
                FROM view_vendor
            ");

            $vendorAktif = false;

            foreach ($semuaVendor as $v) {
                if (
                    $v->{'No.'} == $request->idvendor &&
                    strtolower(trim((string) $v->Status)) === 'aktif'
                ) {
                    $vendorAktif = true;
                    break;
                }
            }

            if (!$vendorAktif) {
                throw new \Exception(
                    'Vendor tidak ditemukan atau tidak aktif.'
                );
            }

            // Mengambil ID user dari session
            $iduser = session('iduser');

            if (!$iduser) {
                throw new \Exception(
                    'Session user tidak ditemukan. Silakan login kembali.'
                );
            }

            // Membuat ID pengadaan
            $dataId = DB::selectOne("
                SELECT COALESCE(MAX(idpengadaan), 0) + 1 AS idbaru
                FROM pengadaan
            ");

            $idpengadaan = $dataId->idbaru;

            $subtotalTotal = 0;
            $daftarDetail = [];

            // Mengambil barang dari VIEW
            $semuaBarang = DB::select("
                SELECT *
                FROM view_barang
            ");

            foreach ($request->idbarang as $index => $idbarang) {

                $jumlah = (int) $request->jumlah[$index];

                if ($jumlah < 1) {
                    throw new \Exception(
                        'Jumlah barang minimal 1.'
                    );
                }

                $dataBarang = null;

                foreach ($semuaBarang as $b) {
                    if (
                        $b->{'No.'} == $idbarang &&
                        strtolower(trim((string) $b->Status)) === 'aktif'
                    ) {
                        $dataBarang = $b;
                        break;
                    }
                }

                if (!$dataBarang) {
                    throw new \Exception(
                        'Barang dengan ID ' . $idbarang .
                        ' tidak ditemukan atau tidak aktif.'
                    );
                }

                $harga = (int) $dataBarang->Harga;
                $subtotal = $harga * $jumlah;

                $subtotalTotal += $subtotal;

                $daftarDetail[] = [
                    'idbarang' => $idbarang,
                    'harga' => $harga,
                    'jumlah' => $jumlah,
                    'subtotal' => $subtotal
                ];
            }

            // Menghitung PPN menggunakan function
            $hasilPPN = DB::selectOne("
                SELECT ROUND(fn_hitung_ppn(?)) AS ppn
            ", [$subtotalTotal]);

            $ppn = (int) $hasilPPN->ppn;
            $total = $subtotalTotal + $ppn;

            // Menyimpan header pengadaan
            DB::insert("
                INSERT INTO pengadaan
                (
                    idpengadaan,
                    user_iduser,
                    vendor_idvendor,
                    `timestamp`,
                    status,
                    subtotal_nilai,
                    ppn,
                    total_nilai
                )
                VALUES (?, ?, ?, NOW(), 'S', ?, ?, ?)
            ", [
                $idpengadaan,
                $iduser,
                $request->idvendor,
                $subtotalTotal,
                $ppn,
                $total
            ]);

            // Mengambil ID detail berikutnya
            $dataDetailId = DB::selectOne("
                SELECT COALESCE(MAX(iddetail_pengadaan), 0) + 1 AS idbaru
                FROM detail_pengadaan
            ");

            $idDetail = $dataDetailId->idbaru;

            // Menyimpan detail pengadaan
            foreach ($daftarDetail as $detail) {

                DB::insert("
                    INSERT INTO detail_pengadaan
                    (
                        iddetail_pengadaan,
                        idbarang,
                        idpengadaan,
                        harga_satuan,
                        jumlah,
                        sub_total
                    )
                    VALUES (?, ?, ?, ?, ?, ?)
                ", [
                    $idDetail,
                    $detail['idbarang'],
                    $idpengadaan,
                    $detail['harga'],
                    $detail['jumlah'],
                    $detail['subtotal']
                ]);

                $idDetail++;
            }

            DB::commit();

            return redirect()
                ->route('pengadaan.index')
                ->with('success', 'Pengadaan berhasil disimpan!');

        } catch (\Throwable $e) {

            DB::rollBack();

            return back()
                ->withInput()
                ->with(
                    'error',
                    'Pengadaan gagal disimpan: ' . $e->getMessage()
                );
        }
    }

    // MENAMPILKAN DETAIL DARI STORED PROCEDURE
    public function detailSP()
    {
        $data = DB::select("
            CALL sp_detail_pengadaan()
        ");

        return view('pengadaan.detail-sp', compact('data'));
    }
}
