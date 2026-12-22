<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Vendor - Toko Kopi</title>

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

<nav class="navbar navbar-dark shadow-sm">
    <div class="container-fluid px-4">
        <span class="navbar-brand text-white">
            ☕ TOKO KOPI - MASTER VENDOR
        </span>

        <span class="text-white">
            {{ session('username') }}
        </span>
    </div>
</nav>

<div class="container py-4">

    <div class="mb-4">
        <h2 class="page-title mb-2">Edit Vendor</h2>
        <p class="text-muted mb-0">
            Perbarui informasi vendor yang sudah terdaftar.
        </p>
    </div>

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

    <div class="card">

        <div class="card-header">
            Form Edit Vendor
        </div>

        <div class="card-body">

            <form action="{{ route('vendor.update', $vendor->{'No.'}) }}" method="POST">

                @csrf
                @method('PUT')

                {{-- ID VENDOR --}}

                <div class="mb-3">
                    <label class="form-label fw-semibold">ID Vendor</label>

                    <input type="text"
                           class="form-control"
                           value="{{ $vendor->{'No.'} }}"
                           readonly>
                </div>

                {{-- NAMA VENDOR --}}

                <div class="mb-3">
                    <label class="form-label fw-semibold">Nama Vendor</label>

                    <input type="text"
                           name="nama_vendor"
                           class="form-control"
                           value="{{ old('nama_vendor', $vendor->{'Nama Vendor'}) }}"
                           maxlength="100"
                           required>
                </div>

                {{-- BADAN HUKUM --}}

                <div class="mb-3">
                    <label class="form-label fw-semibold">Badan Hukum</label>

                    @php
                        $badanHukum = old(
                            'badan_hukum',
                            in_array($vendor->{'Badan Hukum'}, ['Y', 'Ya', 'Berbadan Hukum'])
                                ? 'Y'
                                : 'N'
                        );
                    @endphp

                    <select name="badan_hukum" class="form-select" required>

                        <option value="Y" {{ $badanHukum == 'Y' ? 'selected' : '' }}>
                            Ya, Berbadan Hukum
                        </option>

                        <option value="N" {{ $badanHukum == 'N' ? 'selected' : '' }}>
                            Tidak Berbadan Hukum
                        </option>

                    </select>
                </div>

                {{-- STATUS --}}

                <div class="mb-4">
                    <label class="form-label fw-semibold">Status</label>

                    @php
                        $statusVendor = old(
                            'status',
                            in_array($vendor->Status, ['A', 'Aktif', '1'])
                                ? 'A'
                                : 'N'
                        );
                    @endphp

                    <select name="status" class="form-select" required>

                        <option value="A" {{ $statusVendor == 'A' ? 'selected' : '' }}>
                            Aktif
                        </option>

                        <option value="N" {{ $statusVendor == 'N' ? 'selected' : '' }}>
                            Nonaktif
                        </option>

                    </select>
                </div>

                <button type="submit" class="btn btn-simpan">
                    Update Vendor
                </button>

                <a href="{{ route('vendor.index') }}" class="btn btn-secondary">
                    Kembali
                </a>

            </form>

        </div>
    </div>

</div>

</body>
</html>
