<?php
session_start();
require_once "../../config/database.php";
require_once "../../config/permission.php";

if (!isset($_SESSION['id_user'])) {
    header("Location: ../../auth/login.php");
    exit;
}

requirePermission($conn, 'supplier');

$error = "";

if (isset($_POST['simpan'])) {
    $nama_supplier = trim($_POST['nama_supplier']);
    $no_telepon = trim($_POST['no_telepon']);
    $alamat = trim($_POST['alamat']);

    if ($nama_supplier === "") {
        $error = "Nama supplier wajib diisi.";
    } else {
        // Memeriksa nama supplier yang sama
        $cek = mysqli_prepare($conn, "
            SELECT id_supplier
            FROM supplier
            WHERE nama_supplier = ?
        ");

        mysqli_stmt_bind_param($cek, "s", $nama_supplier);
        mysqli_stmt_execute($cek);
        $hasil_cek = mysqli_stmt_get_result($cek);

        if (mysqli_num_rows($hasil_cek) > 0) {
            $error = "Nama supplier sudah terdaftar.";
        } else {
            $query = mysqli_prepare($conn, "
                INSERT INTO supplier
                (nama_supplier, no_telepon, alamat)
                VALUES (?, ?, ?)
            ");

            mysqli_stmt_bind_param(
                $query,
                "sss",
                $nama_supplier,
                $no_telepon,
                $alamat
            );

            if (mysqli_stmt_execute($query)) {
                echo "<script>
                    alert('Data supplier berhasil ditambahkan!');
                    window.location='index.php';
                </script>";
                exit;
            } else {
                $error = "Data supplier gagal ditambahkan.";
            }
        }
    }
}

function e($value) {
    return htmlspecialchars($value ?? '', ENT_QUOTES, 'UTF-8');
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Tambah Supplier | Aneka Frozen Food</title>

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
}

.sidebar {
    position: fixed;
    width: 250px;
    height: 100vh;
    background: #123d2c;
    color: white;
    padding: 25px 18px;
    display: flex;
    flex-direction: column;
}

.brand {
    display: flex;
    align-items: center;
    gap: 12px;
    padding: 5px 10px 30px;
    border-bottom: 1px solid rgba(255,255,255,.12);
}

.brand-icon {
    width: 42px;
    height: 42px;
    border-radius: 12px;
    background: #198754;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 21px;
}

.brand h3 {
    font-size: 16px;
}

.brand p {
    color: #b4c9bd;
    font-size: 11px;
    margin-top: 4px;
}

.menu-title {
    color: #8fa99a;
    font-size: 10px;
    font-weight: 700;
    letter-spacing: 1.2px;
    margin: 27px 10px 12px;
}

.menu a {
    display: flex;
    align-items: center;
    gap: 13px;
    padding: 12px 14px;
    margin-bottom: 5px;
    color: #c7d7ce;
    text-decoration: none;
    font-size: 13px;
    border-radius: 8px;
    transition: .2s;
}

.menu a:hover,
.menu a.active {
    background: #198754;
    color: white;
}

.menu a span {
    width: 20px;
    text-align: center;
    font-size: 16px;
}

.sidebar-footer {
    margin-top: auto;
    padding: 15px 10px 0;
    border-top: 1px solid rgba(255,255,255,.12);
}

.sidebar-footer a {
    color: #e2eee6;
    text-decoration: none;
    font-size: 13px;
}

.main {
    margin-left: 250px;
    padding: 28px 35px;
}

.topbar {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 30px;
    gap: 15px;
}

.breadcrumb {
    color: #8b9690;
    font-size: 12px;
    margin-bottom: 7px;
}

.breadcrumb span {
    color: #198754;
}

.topbar h2 {
    font-size: 23px;
    color: #20372b;
}

.user-info {
    display: flex;
    align-items: center;
    gap: 11px;
    background: white;
    padding: 9px 15px;
    border-radius: 10px;
    border: 1px solid #edf0ed;
}

.avatar {
    width: 37px;
    height: 37px;
    border-radius: 50%;
    background: #e3f3e8;
    color: #198754;
    display: flex;
    align-items: center;
    justify-content: center;
    font-weight: bold;
}

.user-info strong {
    display: block;
    font-size: 12px;
}

.user-info small {
    color: #89938d;
    font-size: 11px;
}

.welcome {
    background: linear-gradient(110deg, #176b45, #26965d);
    color: white;
    padding: 23px 27px;
    border-radius: 13px;
    margin-bottom: 25px;
}

.welcome h3 {
    font-size: 18px;
    margin-bottom: 7px;
}

.welcome p {
    color: #e0f0e6;
    font-size: 13px;
}

.content-card {
    background: white;
    border-radius: 13px;
    border: 1px solid #edf0ed;
    box-shadow: 0 3px 10px rgba(0,0,0,.025);
    overflow: hidden;
}

.content-header {
    padding: 22px 23px;
    border-bottom: 1px solid #f0f2f0;
}

.content-header h3 {
    font-size: 16px;
    margin-bottom: 5px;
}

.content-header p {
    font-size: 12px;
    color: #89938d;
}

.form-body {
    padding: 25px 23px;
}

.form-group {
    margin-bottom: 21px;
}

.form-group label {
    display: block;
    font-size: 12px;
    font-weight: 600;
    color: #35483d;
    margin-bottom: 9px;
}

.required {
    color: #dc3545;
}

.form-group input,
.form-group textarea {
    width: 100%;
    padding: 12px 14px;
    border: 1px solid #e1e8e2;
    border-radius: 8px;
    outline: none;
    font-size: 13px;
    color: #26352d;
    background: #fff;
}

.form-group textarea {
    resize: vertical;
    min-height: 110px;
}

.form-group input:focus,
.form-group textarea:focus {
    border-color: #198754;
    box-shadow: 0 0 0 3px rgba(25,135,84,.08);
}

.form-group input::placeholder,
.form-group textarea::placeholder {
    color: #aab3ad;
}

.form-note {
    color: #89938d;
    font-size: 11px;
    margin-top: 7px;
}

.form-actions {
    display: flex;
    justify-content: flex-end;
    gap: 10px;
    padding-top: 15px;
    border-top: 1px solid #f0f2f0;
}

.btn {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    padding: 11px 17px;
    border-radius: 8px;
    text-decoration: none;
    font-size: 12px;
    font-weight: 600;
    border: none;
    cursor: pointer;
}

.btn-primary {
    background: #198754;
    color: white;
}

.btn-primary:hover {
    background: #146c43;
}

.btn-back {
    background: #edf1ee;
    color: #52645a;
}

.alert {
    padding: 13px 16px;
    background: #fff0f0;
    color: #c0392b;
    border: 1px solid #f5cccc;
    border-radius: 8px;
    font-size: 12px;
    margin-bottom: 20px;
}

.footer {
    text-align: center;
    color: #a0aaa3;
    font-size: 11px;
    margin-top: 25px;
}

@media(max-width: 750px) {
    .sidebar {
        width: 65px;
        padding: 20px 8px;
    }

    .brand {
        justify-content: center;
        padding: 5px 0 25px;
    }

    .brand div:last-child,
    .menu-title {
        display: none;
    }

    .menu a {
        justify-content: center;
        padding: 12px 5px;
        font-size: 0;
    }

    .menu a span {
        width: auto;
    }

    .sidebar-footer {
        text-align: center;
    }

    .sidebar-footer a {
        font-size: 0;
    }

    .main {
        margin-left: 65px;
        padding: 20px 15px;
    }

    .topbar {
        align-items: flex-start;
    }

    .user-info {
        padding: 7px;
    }

    .user-info div:last-child {
        display: none;
    }

    .form-actions {
        flex-direction: column-reverse;
    }

    .form-actions .btn {
        width: 100%;
    }
}
</style>
</head>

<body>

<aside class="sidebar">

    <div class="brand">
        <div class="brand-icon">❄</div>
        <div>
            <h3>Frozen Food</h3>
            <p>Inventory Management</p>
        </div>
    </div>

    <p class="menu-title">MENU UTAMA</p>

    <nav class="menu">
        <a href="../index.php"><span>▦</span>Dashboard</a>
        <a href="../barang/index.php"><span>▣</span>Data Barang</a>
        <a href="../kategori/index.php"><span>▤</span>Kategori</a>
        <a href="index.php" class="active"><span>♙</span>Supplier</a>
        <a href="../stok_masuk/index.php"><span>↓</span>Stok Masuk</a>
        <a href="../stok_keluar/index.php"><span>↑</span>Stok Keluar</a>
        <a href="../laporan/index.php"><span>▧</span>Laporan</a>

        <?php if ($_SESSION['nama_role'] === 'Admin'): ?>
            <p class="menu-title">PENGATURAN</p>
            <a href="../users/index.php"><span>♧</span>Manajemen User</a>
        <?php endif; ?>
    </nav>

    <div class="sidebar-footer">
        <a href="../../auth/logout.php">↪ &nbsp; Keluar</a>
    </div>

</aside>

<main class="main">

    <div class="topbar">
        <div>
            <p class="breadcrumb">
                Dashboard / Data Supplier / <span>Tambah Supplier</span>
            </p>
            <h2>Tambah Supplier</h2>
        </div>

        <div class="user-info">
            <div class="avatar">
                <?= strtoupper(substr($_SESSION['nama_role'], 0, 1)); ?>
            </div>
            <div>
                <strong><?= e($_SESSION['nama_role']); ?></strong>
                <small>Pengguna Sistem</small>
            </div>
        </div>
    </div>

    <div class="welcome">
        <h3>Tambah Data Supplier</h3>
        <p>Masukkan informasi pemasok baru ke dalam sistem persediaan barang.</p>
    </div>

    <section class="content-card">

        <div class="content-header">
            <h3>Formulir Supplier</h3>
            <p>Lengkapi informasi supplier pada formulir berikut.</p>
        </div>

        <div class="form-body">

            <?php if ($error !== ""): ?>
                <div class="alert">
                    <?= e($error); ?>
                </div>
            <?php endif; ?>

            <form method="POST">

                <div class="form-group">
                    <label>
                        Nama Supplier <span class="required">*</span>
                    </label>
                    <input
                        type="text"
                        name="nama_supplier"
                        placeholder="Masukkan nama supplier"
                        value="<?= e($_POST['nama_supplier'] ?? ''); ?>"
                        required
                    >
                    <p class="form-note">
                        Nama supplier wajib diisi dan tidak boleh sama dengan supplier lain.
                    </p>
                </div>

                <div class="form-group">
                    <label>No. Telepon</label>
                    <input
                        type="text"
                        name="no_telepon"
                        placeholder="Contoh: 081234567890"
                        value="<?= e($_POST['no_telepon'] ?? ''); ?>"
                    >
                </div>

                <div class="form-group">
                    <label>Alamat Supplier</label>
                    <textarea
                        name="alamat"
                        placeholder="Masukkan alamat lengkap supplier"
                    ><?= e($_POST['alamat'] ?? ''); ?></textarea>
                </div>

                <div class="form-actions">
                    <a href="index.php" class="btn btn-back">
                        Kembali
                    </a>

                    <button
                        type="submit"
                        name="simpan"
                        class="btn btn-primary"
                    >
                        Simpan Supplier
                    </button>
                </div>

            </form>

        </div>

    </section>

    <div class="footer">
        © 2026 Aneka Frozen Food · Inventory Management System
    </div>

</main>

</body>
</html>
