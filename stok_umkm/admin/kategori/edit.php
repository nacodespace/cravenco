<?php
session_start();
require_once "../../config/database.php";
require_once "../../config/permission.php";

if (!isset($_SESSION['id_user'])) {
    header("Location: ../../auth/login.php");
    exit;
}

requirePermission($conn, 'kategori');

$id_kategori = isset($_GET['id']) ? (int) $_GET['id'] : 0;

$stmt = mysqli_prepare($conn, "
    SELECT * FROM kategori WHERE id_kategori = ?
");
mysqli_stmt_bind_param($stmt, "i", $id_kategori);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);
$kategori = mysqli_fetch_assoc($result);

if (!$kategori) {
    echo "<script>
        alert('Data kategori tidak ditemukan.');
        window.location='index.php';
    </script>";
    exit;
}

$error = "";
$nama_kategori = $kategori['nama_kategori'];

if (isset($_POST['simpan'])) {
    $nama_kategori = trim($_POST['nama_kategori']);

    if ($nama_kategori === "") {
        $error = "Nama kategori wajib diisi.";
    } else {
        $cek = mysqli_prepare($conn, "
            SELECT id_kategori FROM kategori
            WHERE nama_kategori = ? AND id_kategori != ?
        ");

        mysqli_stmt_bind_param(
            $cek,
            "si",
            $nama_kategori,
            $id_kategori
        );

        mysqli_stmt_execute($cek);
        $hasil = mysqli_stmt_get_result($cek);

        if (mysqli_num_rows($hasil) > 0) {
            $error = "Nama kategori sudah digunakan.";
        } else {
            $update = mysqli_prepare($conn, "
                UPDATE kategori
                SET nama_kategori = ?
                WHERE id_kategori = ?
            ");

            mysqli_stmt_bind_param(
                $update,
                "si",
                $nama_kategori,
                $id_kategori
            );

            if (mysqli_stmt_execute($update)) {
                header("Location: index.php");
                exit;
            } else {
                $error = "Gagal memperbarui kategori.";
            }
        }
    }
}

function e($data) {
    return htmlspecialchars($data ?? '', ENT_QUOTES, 'UTF-8');
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Kategori - Crave & Co.</title>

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
            max-width: 800px;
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
            font-size: 24px;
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

        .form-group input {
            width: 100%;
            height: 46px;
            padding: 0 14px;
            border: 1px solid #e1e8e2;
            border-radius: 8px;
            background: #fcfdfc;
            color: #34483b;
            font-size: 12px;
            outline: none;
            transition: .2s;
        }

        .form-group input:focus {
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

        .info-box {
            display: flex;
            align-items: flex-start;
            gap: 12px;
            background: #f0f8f2;
            border: 1px solid #dcefe1;
            padding: 15px 17px;
            border-radius: 9px;
            margin-top: 5px;
        }

        .info-icon {
            font-size: 19px;
        }

        .info-box strong {
            display: block;
            font-size: 12px;
            color: #267448;
            margin-bottom: 4px;
        }

        .info-box p {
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

        @media(max-width:600px) {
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
        Dashboard / Kategori / <span>Edit Kategori</span>
    </div>

    <div class="page-header">
        <div class="page-title">
            <div class="title-icon">✎</div>
            <div>
                <h2>Edit Kategori</h2>
                <p>Perbarui informasi kategori produk Crave & Co.</p>
            </div>
        </div>

        <a href="index.php" class="btn-back">
            ← Kembali
        </a>
    </div>

    <div class="form-card">

        <div class="card-header">
            <h3>Formulir Perubahan Informasi Kategori</h3>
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
                        <h4>Informasi Kategori</h4>
                        <p>Perbarui nama kategori produk yang sudah tersedia.</p>
                    </div>
                </div>

                <div class="form-group">
                    <label>Nama Kategori <span>*</span></label>
                    <input
                        type="text"
                        name="nama_kategori"
                        value="<?= e($nama_kategori); ?>"
                        placeholder="Contoh: Olahan Ikan"
                        required
                    >
                    <small>Pastikan nama kategori mudah dikenali dan tidak sama dengan kategori lainnya.</small>
                </div>

                <div class="info-box">
                    <div class="info-icon">ℹ️</div>
                    <div>
                        <strong>Informasi Perubahan Kategori</strong>
                        <p>Perubahan nama kategori akan diperbarui pada data kategori. Produk yang menggunakan kategori ini tetap terhubung dengan kategori tersebut.</p>
                    </div>
                </div>

            </div>

            <div class="card-footer">
                <a href="index.php" class="btn btn-cancel">Batal</a>
                <button type="submit" name="simpan" class="btn btn-save">
                    ✓ Simpan Perubahan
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
