
<?php
session_start();
require_once "../../config/database.php";
require_once "../../config/permission.php";

if (!isset($_SESSION['id_user'])) {
    header("Location: ../../auth/login.php");
    exit;
}

requirePermission($conn, 'barang');

function e($data) {
    return htmlspecialchars($data ?? '', ENT_QUOTES, 'UTF-8');
}

$error = "";

$kode_barang = "";
$nama_barang = "";
$id_kategori = "";
$id_supplier = "";
$harga_beli = "";
$harga_jual = "";
$satuan = "";
$stok_minimum = "";

if (isset($_POST['simpan'])) {
    $kode_barang = trim($_POST['kode_barang']);
    $nama_barang = trim($_POST['nama_barang']);
    $id_kategori = (int) $_POST['id_kategori'];
    $id_supplier = (int) $_POST['id_supplier'];
    $harga_beli = (float) $_POST['harga_beli'];
    $harga_jual = (float) $_POST['harga_jual'];
    $satuan = trim($_POST['satuan']);
    $stok_minimum = (int) $_POST['stok_minimum'];

    if (
        $kode_barang === "" || $nama_barang === "" ||
        $id_kategori <= 0 || $id_supplier <= 0 ||
        $harga_beli < 0 || $harga_jual < 0 ||
        $satuan === "" || $stok_minimum < 0
    ) {
        $error = "Semua data wajib diisi dengan benar.";
    } else {
        $cek = mysqli_prepare($conn, "SELECT id_barang FROM barang WHERE kode_barang = ?");
        mysqli_stmt_bind_param($cek, "s", $kode_barang);
        mysqli_stmt_execute($cek);
        $hasil = mysqli_stmt_get_result($cek);

        if (mysqli_num_rows($hasil) > 0) {
            $error = "Kode barang sudah digunakan. Gunakan kode lain.";
        } else {
            $stmt = mysqli_prepare($conn, "
                INSERT INTO barang
                (id_kategori, id_supplier, kode_barang, nama_barang,
                 harga_beli, harga_jual, stok, satuan, stok_minimum)
                VALUES (?, ?, ?, ?, ?, ?, 0, ?, ?)
            ");

            mysqli_stmt_bind_param(
                $stmt,
                "iissddsi",
                $id_kategori,
                $id_supplier,
                $kode_barang,
                $nama_barang,
                $harga_beli,
                $harga_jual,
                $satuan,
                $stok_minimum
            );

            if (mysqli_stmt_execute($stmt)) {
                header("Location: index.php");
                exit;
            } else {
                $error = "Gagal menyimpan barang: " . mysqli_error($conn);
            }
        }
    }
}

$kategori = mysqli_query($conn, "SELECT * FROM kategori ORDER BY nama_kategori ASC");
$supplier = mysqli_query($conn, "SELECT * FROM supplier ORDER BY nama_supplier ASC");

?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Tambah Barang - Crave & Co.</title>

    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Segoe UI', Arial, sans-serif;
        }

        body {
            background: #f5f7f6;
            color: #26352d;
            padding: 35px 20px;
        }

        .container {
            max-width: 950px;
            margin: auto;
        }

        .breadcrumb {
            font-size: 12px;
            color: #89938d;
            margin-bottom: 10px;
        }

        .breadcrumb span {
            color: #198754;
            font-weight: 600;
        }

        .page-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 15px;
            margin-bottom: 25px;
        }

        .page-title {
            display: flex;
            align-items: center;
            gap: 15px;
        }

        .title-icon {
            width: 53px;
            height: 53px;
            border-radius: 13px;
            background: #e4f3e9;
            color: #198754;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 25px;
        }

        .page-title h2 {
            font-size: 23px;
            color: #20372b;
            margin-bottom: 5px;
        }

        .page-title p {
            font-size: 12px;
            color: #89938d;
        }

        .btn-back {
            display: inline-flex;
            align-items: center;
            gap: 7px;
            padding: 10px 16px;
            border-radius: 8px;
            background: white;
            border: 1px solid #e5eae6;
            color: #52645a;
            text-decoration: none;
            font-size: 12px;
            font-weight: 600;
            transition: .2s;
        }

        .btn-back:hover {
            background: #edf3ef;
        }

        .form-card {
            background: white;
            border: 1px solid #edf0ed;
            border-radius: 14px;
            box-shadow: 0 4px 15px rgba(0,0,0,.035);
            overflow: hidden;
        }

        .card-header {
            padding: 21px 26px;
            border-bottom: 1px solid #edf0ed;
            display: flex;
            align-items: center;
            justify-content: space-between;
        }

        .card-header h3 {
            font-size: 15px;
            color: #294536;
        }

        .required-info {
            font-size: 11px;
            color: #89938d;
        }

        .required-info span {
            color: #dc3545;
        }

        .form-body {
            padding: 26px;
        }

        .section-title {
            display: flex;
            align-items: center;
            gap: 10px;
            margin-bottom: 20px;
            padding-bottom: 12px;
            border-bottom: 1px solid #edf0ed;
        }

        .section-number {
            width: 29px;
            height: 29px;
            border-radius: 8px;
            background: #e8f5ec;
            color: #198754;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 12px;
            font-weight: 700;
        }

        .section-title h4 {
            font-size: 13px;
            color: #294536;
        }

        .section-title p {
            font-size: 11px;
            color: #89938d;
            margin-top: 3px;
        }

        .form-grid {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 19px;
        }

        .form-group {
            margin-bottom: 22px;
        }

        .form-group label {
            display: block;
            font-size: 12px;
            font-weight: 650;
            color: #405448;
            margin-bottom: 8px;
        }

        .form-group label span {
            color: #dc3545;
        }

        .form-group input,
        .form-group select {
            width: 100%;
            height: 44px;
            padding: 0 13px;
            border: 1px solid #e1e8e2;
            border-radius: 8px;
            background: #fcfdfc;
            color: #34483b;
            font-size: 12px;
            outline: none;
            transition: .2s;
        }

        .form-group input::placeholder {
            color: #aab3ac;
        }

        .form-group input:focus,
        .form-group select:focus {
            border-color: #198754;
            background: white;
            box-shadow: 0 0 0 3px rgba(25,135,84,.09);
        }

        .form-group small {
            display: block;
            margin-top: 7px;
            font-size: 10px;
            color: #929d95;
        }

        .info-stock {
            display: flex;
            align-items: flex-start;
            gap: 12px;
            background: #f0f8f2;
            border: 1px solid #dcefe1;
            padding: 15px 17px;
            border-radius: 9px;
            margin-top: 3px;
        }

        .info-stock-icon {
            font-size: 19px;
        }

        .info-stock strong {
            display: block;
            font-size: 12px;
            color: #267448;
            margin-bottom: 4px;
        }

        .info-stock p {
            font-size: 11px;
            line-height: 1.6;
            color: #65816d;
        }

        .error {
            display: flex;
            align-items: center;
            gap: 10px;
            background: #fff1f1;
            border: 1px solid #f5d0d0;
            color: #b02a37;
            padding: 13px 16px;
            border-radius: 8px;
            margin-bottom: 22px;
            font-size: 12px;
        }

        .card-footer {
            padding: 19px 26px;
            background: #fafcfb;
            border-top: 1px solid #edf0ed;
            display: flex;
            justify-content: flex-end;
            gap: 10px;
        }

        .btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            padding: 11px 19px;
            border-radius: 8px;
            border: none;
            cursor: pointer;
            text-decoration: none;
            font-size: 12px;
            font-weight: 650;
            transition: .2s;
        }

        .btn-save {
            background: #198754;
            color: white;
            box-shadow: 0 3px 8px rgba(25,135,84,.17);
        }

        .btn-save:hover {
            background: #146c43;
            transform: translateY(-1px);
        }

        .btn-cancel {
            background: white;
            color: #65736a;
            border: 1px solid #e1e8e2;
        }

        .btn-cancel:hover {
            background: #f0f3f1;
        }

        .footer {
            text-align: center;
            color: #a0aaa3;
            font-size: 11px;
            margin-top: 25px;
        }

        @media(max-width:650px) {
            body {
                padding: 22px 13px;
            }

            .page-header {
                align-items: flex-start;
            }

            .page-title h2 {
                font-size: 19px;
            }

            .form-body {
                padding: 20px 17px;
            }

            .card-header,
            .card-footer {
                padding: 17px;
            }

            .form-grid {
                grid-template-columns: 1fr;
                gap: 0;
            }

            .required-info {
                display: none;
            }

            .btn {
                flex: 1;
                padding: 11px 10px;
            }
        }
    </style>
</head>

<body>

<div class="container">

    <div class="breadcrumb">
        Dashboard / Data Barang / <span>Tambah Barang</span>
    </div>

    <div class="page-header">
        <div class="page-title">
            <div class="title-icon">＋</div>
            <div>
                <h2>Tambah Barang</h2>
                <p>Tambahkan produk baru ke dalam inventaris Crave & Co.</p>
            </div>
        </div>

        <a href="index.php" class="btn-back">
            ← Kembali
        </a>
    </div>

    <div class="form-card">

        <div class="card-header">
            <h3>Formulir Informasi Produk</h3>
            <div class="required-info"><span>*</span> Wajib diisi</div>
        </div>

        <form method="POST">

            <div class="form-body">

                <?php if ($error !== ""): ?>
                    <div class="error">
                        <span>⚠</span>
                        <?= e($error); ?>
                    </div>
                <?php endif; ?>

                <div class="section-title">
                    <div class="section-number">01</div>
                    <div>
                        <h4>Informasi Produk</h4>
                        <p>Masukkan identitas dan nama produk.</p>
                    </div>
                </div>

                <div class="form-grid">

                    <div class="form-group">
                        <label>Kode Barang <span>*</span></label>
                        <input type="text" name="kode_barang"
                            placeholder="Contoh: FF001"
                            value="<?= e($kode_barang); ?>" required>
                        <small>Gunakan kode unik untuk setiap produk.</small>
                    </div>

                    <div class="form-group">
                        <label>Nama Barang <span>*</span></label>
                        <input type="text" name="nama_barang"
                            placeholder="Contoh: Nugget Ayam"
                            value="<?= e($nama_barang); ?>" required>
                    </div>

                </div>

                <div class="section-title">
                    <div class="section-number">02</div>
                    <div>
                        <h4>Kategori dan Supplier</h4>
                        <p>Tentukan klasifikasi dan pemasok produk.</p>
                    </div>
                </div>

                <div class="form-grid">

                    <div class="form-group">
                        <label>Kategori <span>*</span></label>
                        <select name="id_kategori" required>
                            <option value="">-- Pilih Kategori --</option>
                            <?php while ($k = mysqli_fetch_assoc($kategori)): ?>
                                <option value="<?= $k['id_kategori']; ?>"
                                    <?= $id_kategori == $k['id_kategori'] ? 'selected' : ''; ?>>
                                    <?= e($k['nama_kategori']); ?>
                                </option>
                            <?php endwhile; ?>
                        </select>
                    </div>

                    <div class="form-group">
                        <label>Supplier <span>*</span></label>
                        <select name="id_supplier" required>
                            <option value="">-- Pilih Supplier --</option>
                            <?php while ($s = mysqli_fetch_assoc($supplier)): ?>
                                <option value="<?= $s['id_supplier']; ?>"
                                    <?= $id_supplier == $s['id_supplier'] ? 'selected' : ''; ?>>
                                    <?= e($s['nama_supplier']); ?>
                                </option>
                            <?php endwhile; ?>
                        </select>
                    </div>

                </div>

                <div class="section-title">
                    <div class="section-number">03</div>
                    <div>
                        <h4>Harga dan Persediaan</h4>
                        <p>Atur harga produk dan batas minimum stok.</p>
                    </div>
                </div>

                <div class="form-grid">

                    <div class="form-group">
                        <label>Harga Beli (Rp) <span>*</span></label>
                        <input type="number" name="harga_beli"
                            min="0" step="0.01"
                            placeholder="Contoh: 25000"
                            value="<?= e($harga_beli); ?>" required>
                    </div>

                    <div class="form-group">
                        <label>Harga Jual (Rp) <span>*</span></label>
                        <input type="number" name="harga_jual"
                            min="0" step="0.01"
                            placeholder="Contoh: 30000"
                            value="<?= e($harga_jual); ?>" required>
                    </div>

                    <div class="form-group">
                        <label>Satuan <span>*</span></label>
                        <select name="satuan" required>
                            <option value="">-- Pilih Satuan --</option>
                            <?php
                            $satuanList = ['Pack', 'Kg', 'Pcs', 'Box'];
                            foreach ($satuanList as $s):
                            ?>
                                <option value="<?= e($s); ?>"
                                    <?= $satuan == $s ? 'selected' : ''; ?>>
                                    <?= e($s); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="form-group">
                        <label>Stok Minimum <span>*</span></label>
                        <input type="number" name="stok_minimum"
                            min="0" placeholder="Contoh: 10"
                            value="<?= e($stok_minimum); ?>" required>
                        <small>Batas stok untuk menentukan produk hampir habis.</small>
                    </div>

                </div>

                <div class="info-stock">
                    <div class="info-stock-icon">ℹ️</div>
                    <div>
                        <strong>Informasi Stok Awal</strong>
                        <p>Produk baru akan otomatis memiliki stok awal 0. Jumlah stok akan bertambah ketika Petugas atau Admin melakukan transaksi stok masuk.</p>
                    </div>
                </div>

            </div>

            <div class="card-footer">
                <a href="index.php" class="btn btn-cancel">Batal</a>
                <button type="submit" name="simpan" class="btn btn-save">
                    ✓ Simpan Barang
                </button>
            </div>

        </form>
    </div>

    <div class="footer">
        © 2026 Crave & Co. · Inventory Management System
    </div>

</div>

</body>
</html>
