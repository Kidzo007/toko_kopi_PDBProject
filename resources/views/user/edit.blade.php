<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit User - Toko Kopi</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">

    <style>
        body {
            background-color: #f5f6fa;
        }

        .navbar {
            background-color: #3e2723;
        }

        .navbar-brand {
            font-size: 23px;
            font-weight: bold;
        }

        .page-title {
            color: #3e2723;
            font-size: 32px;
            font-weight: bold;
        }

        .card {
            border: none;
            border-radius: 12px;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.08);
            overflow: hidden;
        }

        .card-header {
            background-color: #5d4037;
            color: white;
            padding: 20px;
            font-size: 18px;
            font-weight: bold;
            border: none;
        }

        .card-body {
            padding: 25px;
        }

        .btn-simpan {
            background-color: #5d4037;
            color: white;
        }

        .btn-simpan:hover {
            background-color: #3e2723;
            color: white;
        }
    </style>
</head>

<body>

{{-- NAVBAR --}}

<nav class="navbar navbar-dark shadow-sm">
    <div class="container-fluid px-4">

        <span class="navbar-brand text-white">
            ☕ TOKO KOPI - MASTER USER
        </span>

        <span class="text-white">
            {{ session('username') }}
        </span>

    </div>
</nav>

<div class="container py-4">

    {{-- HEADER --}}

    <div class="mb-4">

        <h2 class="page-title mb-2">
            Edit User
        </h2>

        <p class="text-muted mb-0">
            Perbarui informasi pengguna sistem toko kopi.
        </p>

    </div>

    {{-- NOTIFIKASI --}}

    @if(session('error'))
        <div class="alert alert-danger">
            {{ session('error') }}
        </div>
    @endif

    @if($errors->any())
        <div class="alert alert-danger">
            <ul class="mb-0">

                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach

            </ul>
        </div>
    @endif

    {{-- FORM EDIT --}}

    <div class="card">

        <div class="card-header">
            Form Edit User
        </div>

        <div class="card-body">

            <form action="{{ route('user.update', $user->{'No.'}) }}" method="POST">

                @csrf
                @method('PUT')

                {{-- ID USER --}}

                <div class="mb-3">

                    <label class="form-label fw-semibold">
                        ID User
                    </label>

                    <input type="text"
                           class="form-control"
                           value="{{ $user->{'No.'} }}"
                           readonly>

                </div>

                {{-- USERNAME --}}

                <div class="mb-3">

                    <label class="form-label fw-semibold">
                        Username
                    </label>

                    <input type="text"
                           name="username"
                           class="form-control"
                           value="{{ old('username', $user->{'Nama User'}) }}"
                           placeholder="Masukkan username"
                           maxlength="45"
                           required>

                </div>

                {{-- PASSWORD --}}

                <div class="mb-3">

                    <label class="form-label fw-semibold">
                        Password Baru
                    </label>

                    <input type="password"
                           name="password"
                           class="form-control"
                           placeholder="Masukkan password baru">

                    <small class="text-muted">
                        Kosongkan jika tidak ingin mengganti password.
                    </small>

                </div>

                {{-- ROLE --}}

                <div class="mb-4">

                    <label class="form-label fw-semibold">
                        Role
                    </label>

                    <select name="idrole" class="form-select" required>

                        @foreach($role as $r)

                            <option value="{{ $r->{'No.'} }}"
                                {{ old('idrole', $user->idrole) == $r->{'No.'} ? 'selected' : '' }}>

                                {{ $r->Role }}

                            </option>

                        @endforeach

                    </select>

                </div>

                {{-- TOMBOL --}}

                <button type="submit" class="btn btn-simpan">
                    Update User
                </button>

                <a href="{{ route('user.index') }}" class="btn btn-secondary">
                    Kembali
                </a>

            </form>

        </div>
    </div>

</div>

</body>
</html>
