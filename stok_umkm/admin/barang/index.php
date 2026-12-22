<?php
session_start();
require_once "../../config/database.php";
require_once "../../config/permission.php";

if (!isset($_SESSION['id_user'])) {
    header("Location: ../../auth/login.php");
    exit;
}

requirePermission($conn, 'barang');

// Mengambil data barang
$query = mysqli_query($conn, "
    SELECT 
        barang.*,
        kategori.nama_kategori,
        supplier.nama_supplier
    FROM barang
    LEFT JOIN kategori ON barang.id_kategori = kategori.id_kategori
    LEFT JOIN supplier ON barang.id_supplier = supplier.id_supplier
    ORDER BY barang.id_barang DESC
");

// Menghitung ringkasan data
$total_barang = mysqli_fetch_assoc(mysqli_query($conn, "
    SELECT COUNT(*) AS total FROM barang
"))['total'];

$total_stok = mysqli_fetch_assoc(mysqli_query($conn, "
    SELECT COALESCE(SUM(stok), 0) AS total FROM barang
"))['total'];

$stok_menipis = mysqli_fetch_assoc(mysqli_query($conn, "
    SELECT COUNT(*) AS total FROM barang
    WHERE stok <= stok_minimum
"))['total'];

$total_kategori = mysqli_fetch_assoc(mysqli_query($conn, "
    SELECT COUNT(*) AS total FROM kategori
"))['total'];

function e($value) {
    return htmlspecialchars($value ?? '', ENT_QUOTES, 'UTF-8');
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Data Barang | Crave & Co.</title>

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
    letter-spacing: .2px;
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

.stats {
    display: grid;
    grid-template-columns: repeat(3, 1fr);
    gap: 17px;
    margin-bottom: 25px;
}

.stat-card {
    background: white;
    padding: 19px;
    border-radius: 12px;
    border: 1px solid #edf0ed;
    box-shadow: 0 3px 10px rgba(0,0,0,.025);
}

.stat-top {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 17px;
}

.stat-icon {
    width: 39px;
    height: 39px;
    border-radius: 10px;
    background: #e8f5ec;
    color: #198754;
    display: flex;
    justify-content: center;
    align-items: center;
    font-size: 18px;
}

.stat-card small {
    color: #89938d;
    font-size: 12px;
}

.stat-card h3 {
    font-size: 25px;
    margin-top: 5px;
    color: #20372b;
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
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 15px;
}

.content-header h3 {
    font-size: 16px;
    margin-bottom: 5px;
}

.content-header p {
    font-size: 12px;
    color: #89938d;
}

.btn {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 7px;
    padding: 10px 15px;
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

.btn-edit {
    background: #fff4df;
    color: #b7791f;
}

.btn-delete {
    background: #fff0f0;
    color: #dc3545;
}

.btn-back {
    background: #edf1ee;
    color: #52645a;
}

.toolbar {
    padding: 0 23px 18px;
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 12px;
}

.search-box {
    width: 270px;
    position: relative;
}

.search-box input {
    width: 100%;
    padding: 10px 13px;
    border: 1px solid #e5eae6;
    border-radius: 8px;
    outline: none;
    font-size: 12px;
}

.search-box input:focus {
    border-color: #198754;
}

.total-info {
    font-size: 12px;
    color: #89938d;
}

.table-wrap {
    overflow-x: auto;
}

table {
    width: 100%;
    border-collapse: collapse;
    min-width: 850px;
}

th {
    background: #f8faf8;
    color: #78867d;
    font-size: 11px;
    text-align: left;
    padding: 14px 17px;
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: .4px;
}

td {
    padding: 15px 17px;
    border-top: 1px solid #f0f2f0;
    font-size: 12px;
}

tbody tr:hover {
    background: #fbfdfb;
}

.product-name {
    font-weight: 600;
    color: #294536;
}

.product-code {
    color: #89938d;
    font-size: 11px;
    margin-top: 4px;
}

.category-badge {
    background: #e8f5ec;
    color: #198754;
    padding: 5px 9px;
    border-radius: 20px;
    font-size: 10px;
}

.stock-badge {
    background: #e8f5ec;
    color: #198754;
    padding: 5px 9px;
    border-radius: 20px;
    font-size: 10px;
}

.stock-low {
    background: #fff0e0;
    color: #c07819;
}

.action {
    display: flex;
    gap: 6px;
}

.empty {
    text-align: center;
    color: #89938d;
    padding: 35px;
}

.footer {
    text-align: center;
    color: #a0aaa3;
    font-size: 11px;
    margin-top: 25px;
}

@media(max-width: 1100px) {
    .stats {
        grid-template-columns: repeat(2, 1fr);
    }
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
    .menu-title,
    .menu a:not(.active) {
        display: none;
    }

    .menu a {
        justify-content: center;
        padding: 12px 5px;
    }

    .menu a span {
        width: auto;
    }

    .menu a {
        font-size: 0;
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

    .stats {
        grid-template-columns: repeat(2, 1fr);
        gap: 10px;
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

    .content-header {
        flex-direction: column;
        align-items: flex-start;
    }

    .toolbar {
        flex-direction: column;
        align-items: flex-start;
    }

    .search-box {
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
            <h3>Crave & Co.</h3>
            <p>Inventory Management</p>
        </div>
    </div>

    <p class="menu-title">MENU UTAMA</p>

    <nav class="menu">
        <a href="../index.php"><span>▦</span>Dashboard</a>
        <a href="index.php" class="active"><span>▣</span>Data Barang</a>
        <a href="../kategori/index.php"><span>▤</span>Kategori</a>
        <a href="../supplier/index.php"><span>♙</span>Supplier</a>
        <a href="../stok_masuk/index.php"><span>↓</span>Stok Masuk</a>
        <a href="../stok_keluar/index.php"><span>↑</span>Stok Keluar</a>
        <a href="../laporan/index.php"><span>▧</span>Laporan</a>

        <?php if ($_SESSION['nama_role'] === 'Admin'): ?>
            <p class="menu-title">PENGATURAN</p>
            <a href="../users/index.php"><span>♧</span>Manajemen User</a>
            <a href="rbac/index.php"><span>⚙</span>Manajemen Hak Akses</a>
        <?php endif; ?>
    </nav>

    <div class="sidebar-footer">
        <a href="../../auth/logout.php">↪ &nbsp; Keluar</a>
    </div>

</aside>

<main class="main">

    <div class="topbar">
        <div>
            <p class="breadcrumb">Dashboard / <span>Data Barang</span></p>
            <h2>Data Barang</h2>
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
        <h3>Manajemen Data Barang</h3>
        <p>Kelola dan pantau seluruh persediaan produk Aneka Frozen Food.</p>
    </div>

    <div class="stats">

        <div class="stat-card">
            <div class="stat-top">
                <small>Total Jenis Barang</small>
                <div class="stat-icon">▣</div>
            </div>
            <h3><?= number_format($total_barang); ?></h3>
        </div>

        <div class="stat-card">
            <div class="stat-top">
                <small>Total Stok</small>
                <div class="stat-icon">▤</div>
            </div>
            <h3><?= number_format($total_stok); ?></h3>
        </div>

        <div class="stat-card">
            <div class="stat-top">
                <small>Stok Menipis</small>
                <div class="stat-icon">⚠</div>
            </div>
            <h3><?= number_format($stok_menipis); ?></h3>
        </div>

    </div>

    <section class="content-card">

        <div class="content-header">
            <div>
                <h3>Daftar Produk</h3>
                <p>Informasi seluruh produk yang terdaftar dalam sistem.</p>
            </div>

            <a href="tambah.php" class="btn btn-primary">
                + Tambah Barang
            </a>
        </div>

        <div class="toolbar">
            <div class="search-box">
                <input
                    type="text"
                    id="searchInput"
                    placeholder="Cari kode atau nama barang..."
                    onkeyup="searchTable()"
                >
            </div>

            <span class="total-info">
                Total <?= number_format($total_barang); ?> produk
            </span>
        </div>

        <div class="table-wrap">
            <table id="barangTable">

                <thead>
                    <tr>
                        <th>No</th>
                        <th>Informasi Produk</th>
                        <th>Kategori</th>
                        <th>Supplier</th>
                        <th>Harga Beli</th>
                        <th>Harga Jual</th>
                        <th>Stok</th>
                        <th>Aksi</th>
                    </tr>
                </thead>

                <tbody>

                    <?php if (mysqli_num_rows($query) > 0): ?>
                        <?php $no = 1; ?>

                        <?php while ($row = mysqli_fetch_assoc($query)): ?>
                            <tr>
                                <td><?= $no++; ?></td>

                                <td>
                                    <div class="product-name">
                                        <?= e($row['nama_barang']); ?>
                                    </div>
                                    <div class="product-code">
                                        <?= e($row['kode_barang']); ?>
                                    </div>
                                </td>

                                <td>
                                    <span class="category-badge">
                                        <?= e($row['nama_kategori']); ?>
                                    </span>
                                </td>

                                <td><?= e($row['nama_supplier']); ?></td>

                                <td>
                                    Rp <?= number_format($row['harga_beli'], 0, ',', '.'); ?>
                                </td>

                                <td>
                                    Rp <?= number_format($row['harga_jual'], 0, ',', '.'); ?>
                                </td>

                                <td>
                                    <span class="stock-badge <?= $row['stok'] <= $row['stok_minimum'] ? 'stock-low' : ''; ?>">
                                        <?= number_format($row['stok']); ?>
                                        <?= e($row['satuan']); ?>
                                    </span>
                                </td>

                                <td>
                                    <div class="action">
                                        <a href="edit.php?id=<?= $row['id_barang']; ?>"
                                           class="btn btn-edit">Edit</a>

                                        <a href="hapus.php?id=<?= $row['id_barang']; ?>"
                                           class="btn btn-delete"
                                           onclick="return confirm('Yakin ingin menghapus barang ini?')">
                                           Hapus
                                        </a>
                                    </div>
                                </td>
                            </tr>
                        <?php endwhile; ?>

                    <?php else: ?>
                        <tr>
                            <td colspan="8" class="empty">
                                Belum ada data barang. Silakan tambahkan produk terlebih dahulu.
                            </td>
                        </tr>
                    <?php endif; ?>

                </tbody>
            </table>
        </div>

    </section>

    <div class="footer">
        © 2026 Crave & Co. · Inventory Management System
    </div>

</main>

<script>
function searchTable() {
    const input = document.getElementById("searchInput");
    const filter = input.value.toLowerCase();
    const table = document.getElementById("barangTable");
    const rows = table.getElementsByTagName("tr");

    for (let i = 1; i < rows.length; i++) {
        const text = rows[i].textContent.toLowerCase();
        rows[i].style.display = text.includes(filter) ? "" : "none";
    }
}
</script>

</body>
</html>
