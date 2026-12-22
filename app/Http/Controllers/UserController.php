<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class UserController extends Controller
{
    // MENAMPILKAN DATA USER DARI VIEW
    public function index()
    {
        $user = DB::select("
            SELECT *
            FROM view_user
        ");

        return view('user.index', compact('user'));
    }

    // FORM TAMBAH USER
    public function create()
    {
        // MENGAMBIL DATA ROLE DARI VIEW
        $role = DB::select("
            SELECT *
            FROM view_role
        ");

        // MENYESUAIKAN NAMA PROPERTI UNTUK BLADE
        foreach ($role as $r) {
            $r->idrole = $r->{'No.'};
            $r->nama_role = $r->Role;
        }

        return view('user.create', compact('role'));
    }

    // MENYIMPAN USER
    public function store(Request $request)
    {
        $request->validate([
            'username' => 'required|max:45',
            'password' => 'required|min:6',
            'idrole' => 'required|integer'
        ]);

        // CEK USERNAME MELALUI VIEW
        $cekUsername = DB::selectOne("
            SELECT *
            FROM view_user
            WHERE `Nama User` = ?
        ", [
            $request->username
        ]);

        if ($cekUsername) {
            return back()->withInput()
                ->with('error', 'Username sudah digunakan.');
        }

        // CEK ROLE MELALUI VIEW
        $cekRole = DB::selectOne("
            SELECT *
            FROM view_role
            WHERE `No.` = ?
        ", [
            $request->idrole
        ]);

        if (!$cekRole) {
            return back()->withInput()
                ->with('error', 'Role tidak ditemukan.');
        }

        // MENCARI ID USER BARU MELALUI VIEW
        $id = DB::selectOne("
            SELECT COALESCE(MAX(`No.`), 0) + 1 AS idbaru
            FROM view_user
        ");

        // INSERT KE TABEL ASLI
        DB::insert("
            INSERT INTO `user`
            (iduser, username, password, idrole)
            VALUES (?, ?, ?, ?)
        ", [
            $id->idbaru,
            $request->username,
            Hash::make($request->password),
            $request->idrole
        ]);

        return redirect()->route('user.index')
            ->with('success', 'User berhasil ditambahkan!');
    }

    // FORM EDIT USER
    public function edit($id)
    {
        // MENGAMBIL DATA USER DARI VIEW
        $user = DB::selectOne("
            SELECT *
            FROM view_user
            WHERE `No.` = ?
        ", [
            $id
        ]);

        if (!$user) {
            abort(404);
        }

        // MENGAMBIL DAFTAR ROLE DARI VIEW
        $role = DB::select("
            SELECT *
            FROM view_role
        ");

        // MENYESUAIKAN PROPERTI ROLE UNTUK BLADE
        foreach ($role as $r) {
            $r->idrole = $r->{'No.'};
            $r->nama_role = $r->Role;
        }

        // MENCARI ID ROLE USER BERDASARKAN NAMA ROLE
        $roleUser = DB::selectOne("
            SELECT *
            FROM view_role
            WHERE `Role` = ?
        ", [
            $user->Role
        ]);

        if (!$roleUser) {
            abort(404, 'Role user tidak ditemukan.');
        }

        // MENYESUAIKAN PROPERTI USER UNTUK BLADE
        $user->iduser = $user->{'No.'};
        $user->username = $user->{'Nama User'};
        $user->idrole = $roleUser->{'No.'};

        return view('user.edit', compact('user', 'role'));
    }

    // MEMPERBARUI USER
    public function update(Request $request, $id)
    {
        $request->validate([
            'username' => 'required|max:45',
            'password' => 'nullable|min:6',
            'idrole' => 'required|integer'
        ]);

        // CEK USERNAME MELALUI VIEW
        $cekUsername = DB::selectOne("
            SELECT *
            FROM view_user
            WHERE `Nama User` = ?
            AND `No.` != ?
        ", [
            $request->username,
            $id
        ]);

        if ($cekUsername) {
            return back()->withInput()
                ->with('error', 'Username sudah digunakan.');
        }

        // CEK ROLE MELALUI VIEW
        $cekRole = DB::selectOne("
            SELECT *
            FROM view_role
            WHERE `No.` = ?
        ", [
            $request->idrole
        ]);

        if (!$cekRole) {
            return back()->withInput()
                ->with('error', 'Role tidak ditemukan.');
        }

        // JIKA PASSWORD DIISI
        if ($request->filled('password')) {

            DB::update("
                UPDATE `user`
                SET username = ?,
                    password = ?,
                    idrole = ?
                WHERE iduser = ?
            ", [
                $request->username,
                Hash::make($request->password),
                $request->idrole,
                $id
            ]);

        } else {

            // JIKA PASSWORD TIDAK DIUBAH
            DB::update("
                UPDATE `user`
                SET username = ?,
                    idrole = ?
                WHERE iduser = ?
            ", [
                $request->username,
                $request->idrole,
                $id
            ]);
        }

        return redirect()->route('user.index')
            ->with('success', 'User berhasil diperbarui!');
    }

    // MENGHAPUS USER
    public function destroy($id)
    {
        try {

            DB::delete("
                DELETE FROM `user`
                WHERE iduser = ?
            ", [
                $id
            ]);

            return redirect()->route('user.index')
                ->with('success', 'User berhasil dihapus!');

        } catch (\Illuminate\Database\QueryException $e) {

            return redirect()->route('user.index')
                ->with('error', 'User tidak dapat dihapus karena masih digunakan pada transaksi atau data lain.');
        }
    }
}
