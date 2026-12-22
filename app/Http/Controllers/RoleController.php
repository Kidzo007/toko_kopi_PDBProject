<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class RoleController extends Controller
{
    // MENAMPILKAN DATA ROLE DARI VIEW
    public function index()
    {
        $role = DB::select("
            SELECT
                `No.` AS idrole,
                `Role` AS nama_role
            FROM view_role
            ORDER BY `No.` ASC
        ");

        return view('role.index', compact('role'));
    }

    // FORM TAMBAH ROLE
    public function create()
    {
        return view('role.create');
    }

    // MENYIMPAN ROLE KE TABEL ASLI
    public function store(Request $request)
    {
        $request->validate([
            'nama_role' => 'required|max:100'
        ]);

        // CEK NAMA ROLE MELALUI VIEW
        $cek = DB::selectOne("
            SELECT `No.` AS idrole
            FROM view_role
            WHERE `Role` = ?
        ", [
            $request->nama_role
        ]);

        if ($cek) {
            return back()->withInput()
                ->with('error', 'Nama role sudah tersedia.');
        }

        // MENGHASILKAN ID ROLE BARU DARI VIEW
        $id = DB::selectOne("
            SELECT COALESCE(MAX(`No.`), 0) + 1 AS idbaru
            FROM view_role
        ");

        // INSERT TETAP KE TABEL ASLI
        DB::insert("
            INSERT INTO `role` (idrole, nama_role)
            VALUES (?, ?)
        ", [
            $id->idbaru,
            $request->nama_role
        ]);

        return redirect()->route('role.index')
            ->with('success', 'Role berhasil ditambahkan!');
    }

    // FORM EDIT ROLE
    public function edit($id)
    {
        // MENGAMBIL DATA DARI VIEW
        $role = DB::selectOne("
            SELECT
                `No.` AS idrole,
                `Role` AS nama_role
            FROM view_role
            WHERE `No.` = ?
        ", [
            $id
        ]);

        if (!$role) {
            abort(404);
        }

        return view('role.edit', compact('role'));
    }

    // MEMPERBARUI ROLE KE TABEL ASLI
    public function update(Request $request, $id)
    {
        $request->validate([
            'nama_role' => 'required|max:100'
        ]);

        // CEK NAMA ROLE MELALUI VIEW
        $cek = DB::selectOne("
            SELECT `No.` AS idrole
            FROM view_role
            WHERE `Role` = ?
            AND `No.` != ?
        ", [
            $request->nama_role,
            $id
        ]);

        if ($cek) {
            return back()->withInput()
                ->with('error', 'Nama role sudah digunakan.');
        }

        // UPDATE TETAP KE TABEL ASLI
        DB::update("
            UPDATE `role`
            SET nama_role = ?
            WHERE idrole = ?
        ", [
            $request->nama_role,
            $id
        ]);

        return redirect()->route('role.index')
            ->with('success', 'Role berhasil diperbarui!');
    }

    // MENGHAPUS ROLE DARI TABEL ASLI
    public function destroy($id)
    {
        try {

            DB::delete("
                DELETE FROM `role`
                WHERE idrole = ?
            ", [
                $id
            ]);

            return redirect()->route('role.index')
                ->with('success', 'Role berhasil dihapus!');

        } catch (\Illuminate\Database\QueryException $e) {

            return redirect()->route('role.index')
                ->with('error', 'Role tidak bisa dihapus karena masih digunakan oleh user.');
        }
    }
}
