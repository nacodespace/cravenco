<?php
session_start();
require_once "../../config/database.php";
require_once "../../config/permission.php";

if (!isset($_SESSION['id_user'])) {
    header("Location: ../../auth/login.php");
    exit;
}

requirePermission($conn, 'laporan');

function e($value) {
    return htmlspecialchars($value ?? '', ENT_QUOTES, 'UTF-8');
}

$tanggal_awal = $_GET['tanggal_awal'] ?? '';
$tanggal_akhir = $_GET['tanggal_akhir'] ?? '';

$filter_masuk = "";
$filter_keluar = "";

if (!empty($tanggal_awal) && !empty($tanggal_akhir)) {
    $awal = mysqli_real_escape_string($conn, $tanggal_awal);
    $akhir = mysqli_real_escape_string($conn, $tanggal_akhir);

    $filter_masuk = " WHERE sm.tanggal_masuk BETWEEN '$awal' AND '$akhir' ";
    $filter_keluar = " WHERE sk.tanggal_keluar BETWEEN '$awal' AND '$akhir' ";
}

$query_barang = mysqli_query($conn, "
    SELECT b.id_barang, b.kode_barang, b.nama_barang,
           b.stok, b.satuan, b.harga_beli, b.harga_jual,
           b.stok_minimum, k.nama_kategori
    FROM barang b
    LEFT JOIN kategori k ON b.id_kategori = k.id_kategori
    ORDER BY b.nama_barang ASC
");

$query_masuk = mysqli_query($conn, "
    SELECT sm.id_masuk, sm.tanggal_masuk, sm.keterangan,
           u.nama_lengkap, b.kode_barang, b.nama_barang,
           d.jumlah, d.harga_beli, d.tanggal_kedaluwarsa
    FROM stok_masuk sm
    LEFT JOIN users u ON sm.id_user = u.id_user
    LEFT JOIN detail_stok_masuk d ON sm.id_masuk = d.id_masuk
    LEFT JOIN barang b ON d.id_barang = b.id_barang
    $filter_masuk
    ORDER BY sm.tanggal_masuk DESC, sm.id_masuk DESC
");

$query_keluar = mysqli_query($conn, "
    SELECT sk.id_keluar, sk.tanggal_keluar, sk.keterangan,
           u.nama_lengkap, b.kode_barang, b.nama_barang,
           d.jumlah
    FROM stok_keluar sk
    LEFT JOIN users u ON sk.id_user = u.id_user
    LEFT JOIN detail_stok_keluar d ON sk.id_keluar = d.id_keluar
    LEFT JOIN barang b ON d.id_barang = b.id_barang
    $filter_keluar
    ORDER BY sk.tanggal_keluar DESC, sk.id_keluar DESC
");

$total_barang = mysqli_fetch_assoc(mysqli_query($conn, "
    SELECT COUNT(*) AS total FROM barang
"))['total'];

$total_persediaan = mysqli_fetch_assoc(mysqli_query($conn, "
    SELECT COALESCE(SUM(stok), 0) AS total FROM barang
"))['total'];

$total_masuk = mysqli_fetch_assoc(mysqli_query($conn, "
    SELECT COALESCE(SUM(d.jumlah), 0) AS total
    FROM stok_masuk sm
    LEFT JOIN detail_stok_masuk d ON sm.id_masuk = d.id_masuk
    $filter_masuk
"))['total'];

$total_keluar = mysqli_fetch_assoc(mysqli_query($conn, "
    SELECT COALESCE(SUM(d.jumlah), 0) AS total
    FROM stok_keluar sk
    LEFT JOIN detail_stok_keluar d ON sk.id_keluar = d.id_keluar
    $filter_keluar
"))['total'];

?>

<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Laporan | Crave & Co.</title>
<style>
* {
    margin: 0;
    padding: 0;
    box-sizing: border-box;
    font-family: 'Segoe UI', Arial, sans-serif;
}

body { background: #f5f7f6; color: #26352d; }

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

.brand h3 { font-size: 16px; letter-spacing: .2px; }
.brand p { color: #b4c9bd; font-size: 11px; margin-top: 4px; }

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

.menu a:hover, .menu a.active { background: #198754; color: white; }
.menu a span { width: 20px; text-align: center; font-size: 16px; }

.sidebar-footer {
    margin-top: auto;
    padding: 15px 10px 0;
    border-top: 1px solid rgba(255,255,255,.12);
}

.sidebar-footer a { color: #e2eee6; text-decoration: none; font-size: 13px; }

.main { margin-left: 250px; padding: 28px 35px; }

.topbar {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 30px;
    gap: 15px;
}

.breadcrumb { color: #8b9690; font-size: 12px; margin-bottom: 7px; }
.breadcrumb span { color: #198754; }
.topbar h2 { font-size: 23px; color: #20372b; }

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

.user-info strong { display: block; font-size: 12px; }
.user-info small { color: #89938d; font-size: 11px; }

.welcome {
    background: linear-gradient(110deg, #176b45, #26965d);
    color: white;
    padding: 23px 27px;
    border-radius: 13px;
    margin-bottom: 25px;
}

.welcome h3 { font-size: 18px; margin-bottom: 7px; }
.welcome p { color: #e0f0e6; font-size: 13px; }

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

.stat-card small { color: #89938d; font-size: 12px; }
.stat-card h3 { font-size: 25px; margin-top: 5px; color: #20372b; }

.content-card {
    background: white;
    border-radius: 13px;
    border: 1px solid #edf0ed;
    box-shadow: 0 3px 10px rgba(0,0,0,.025);
    overflow: hidden;
    margin-bottom: 25px;
}

.content-header {
    padding: 22px 23px;
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 15px;
}

.content-header h3 { font-size: 16px; margin-bottom: 5px; }
.content-header p { font-size: 12px; color: #89938d; }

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

.btn-primary { background: #198754; color: white; }
.btn-primary:hover { background: #146c43; }
.btn-edit { background: #fff4df; color: #b7791f; }
.btn-delete { background: #fff0f0; color: #dc3545; }
.btn-back { background: #edf1ee; color: #52645a; }

.toolbar {
    padding: 0 23px 18px;
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 12px;
    flex-wrap: wrap;
}

.search-box { width: 270px; position: relative; }

.search-box input {
    width: 100%;
    padding: 10px 13px;
    border: 1px solid #e5eae6;
    border-radius: 8px;
    outline: none;
    font-size: 12px;
}

.search-box input:focus { border-color: #198754; }
.total-info { font-size: 12px; color: #89938d; }
.table-wrap { overflow-x: auto; }

table { width: 100%; border-collapse: collapse; min-width: 850px; }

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

td { padding: 15px 17px; border-top: 1px solid #f0f2f0; font-size: 12px; }
tbody tr:hover { background: #fbfdfb; }
.product-name { font-weight: 600; color: #294536; }

.category-badge, .stock-badge {
    background: #e8f5ec;
    color: #198754;
    padding: 5px 9px;
    border-radius: 20px;
    font-size: 10px;
}

.stock-low { background: #fff0e0; color: #c07819; }

.empty { text-align: center; color: #89938d; padding: 35px; }

.filter-form {
    display: flex;
    align-items: center;
    gap: 10px;
    flex-wrap: wrap;
}

.filter-form input {
    padding: 10px 12px;
    border: 1px solid #e5eae6;
    border-radius: 8px;
    outline: none;
    font-size: 12px;
}

.filter-form input:focus { border-color: #198754; }

.footer { text-align: center; color: #a0aaa3; font-size: 11px; margin-top: 25px; }

@media(max-width: 1100px) {
    .stats { grid-template-columns: repeat(2, 1fr); }
}

@media(max-width: 750px) {
    .sidebar { width: 65px; padding: 20px 8px; }
    .brand { justify-content: center; padding: 5px 0 25px; }
    .brand div:last-child, .menu-title, .menu a:not(.active) { display: none; }
    .menu a { justify-content: center; padding: 12px 5px; }
    .menu a span { width: auto; }
    .menu a { font-size: 0; }
    .sidebar-footer { text-align: center; }
    .sidebar-footer a { font-size: 0; }
    .main { margin-left: 65px; padding: 20px 15px; }
    .stats { grid-template-columns: repeat(2, 1fr); gap: 10px; }
    .topbar { align-items: flex-start; }
    .user-info { padding: 7px; }
    .user-info div:last-child { display: none; }
    .content-header { flex-direction: column; align-items: flex-start; }
    .toolbar { flex-direction: column; align-items: flex-start; }
    .search-box { width: 100%; }
    .filter-form { width: 100%; }
    .filter-form input { width: 100%; }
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
        <a href="../barang/index.php"><span>▣</span>Data Barang</a>
        <a href="../kategori/index.php"><span>▤</span>Kategori</a>
        <a href="../supplier/index.php"><span>♙</span>Supplier</a>
        <a href="../stok_masuk/index.php"><span>↓</span>Stok Masuk</a>
        <a href="../stok_keluar/index.php"><span>↑</span>Stok Keluar</a>
        <a href="index.php" class="active"><span>▧</span>Laporan</a>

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
            <p class="breadcrumb">Dashboard / <span>Laporan</span></p>
            <h2>Laporan</h2>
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
        <h3>Laporan Persediaan dan Transaksi</h3>
        <p>Pantau informasi persediaan, barang masuk, dan barang keluar Crave & Co.</p>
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
                <small>Total Persediaan</small>
                <div class="stat-icon">📦</div>
            </div>
            <h3><?= number_format($total_persediaan); ?></h3>
        </div>

        <div class="stat-card">
            <div class="stat-top">
                <small>Total Barang Masuk</small>
                <div class="stat-icon">↓</div>
            </div>
            <h3><?= number_format($total_masuk); ?></h3>
        </div>
    </div>

    <section class="content-card">
        <div class="content-header">
            <div>
                <h3>Filter Periode Laporan</h3>
                <p>Pilih tanggal untuk melihat laporan transaksi masuk dan keluar.</p>
            </div>
        </div>

        <div class="toolbar">
            <form method="GET" class="filter-form">
                <input
                    type="date"
                    name="tanggal_awal"
                    value="<?= e($tanggal_awal); ?>"
                    required
                >

                <span class="total-info">sampai</span>

                <input
                    type="date"
                    name="tanggal_akhir"
                    value="<?= e($tanggal_akhir); ?>"
                    required
                >

                <button type="submit" class="btn btn-primary">Terapkan</button>
                <a href="index.php" class="btn btn-back">Reset</a>
            </form>
        </div>
    </section>

    <section class="content-card">
        <div class="content-header">
            <div>
                <h3>Laporan Persediaan Barang</h3>
                <p>Informasi jumlah stok barang yang tersedia saat ini.</p>
            </div>
            <a href="cetak.php?jenis=persediaan" target="_blank" class="btn btn-primary">
                Cetak Laporan
            </a>
        </div>

        <div class="toolbar">
            <div class="search-box">
                <input type="text" id="searchPersediaan"
                       placeholder="Cari barang..."
                       onkeyup="searchTable('searchPersediaan','persediaanTable')">
            </div>
            <span class="total-info">
                Total <?= number_format($total_barang); ?> jenis barang
            </span>
        </div>

        <div class="table-wrap">
            <table id="persediaanTable">
                <thead>
                    <tr>
                        <th>No</th>
                        <th>Kode Barang</th>
                        <th>Nama Barang</th>
                        <th>Kategori</th>
                        <th>Stok</th>
                        <th>Harga Beli</th>
                        <th>Harga Jual</th>
                        <th>Status Stok</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (mysqli_num_rows($query_barang) > 0): ?>
                        <?php $no = 1; ?>
                        <?php while ($row = mysqli_fetch_assoc($query_barang)): ?>
                        <tr>
                            <td><?= $no++; ?></td>
                            <td><?= e($row['kode_barang']); ?></td>
                            <td><div class="product-name"><?= e($row['nama_barang']); ?></div></td>
                            <td><?= e($row['nama_kategori'] ?: '-'); ?></td>
                            <td>
                                <?= number_format($row['stok']); ?>
                                <?= e($row['satuan']); ?>
                            </td>
                            <td>Rp <?= number_format($row['harga_beli'], 0, ',', '.'); ?></td>
                            <td>Rp <?= number_format($row['harga_jual'], 0, ',', '.'); ?></td>
                            <td>
                                <?php if ($row['stok'] <= $row['stok_minimum']): ?>
                                    <span class="stock-badge stock-low">Stok Menipis</span>
                                <?php else: ?>
                                    <span class="stock-badge">Tersedia</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="8" class="empty">Belum ada data barang.</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </section>

    <section class="content-card">
        <div class="content-header">
            <div>
                <h3>Laporan Stok Masuk</h3>
                <p>Riwayat transaksi barang yang masuk ke persediaan.</p>
            </div>
            <a
                href="cetak.php?jenis=masuk&tanggal_awal=<?= urlencode($tanggal_awal); ?>&tanggal_akhir=<?= urlencode($tanggal_akhir); ?>"
                target="_blank"
                class="btn btn-primary"
            >
                Cetak Laporan
            </a>
        </div>

        <div class="toolbar">
            <div class="search-box">
                <input type="text" id="searchMasuk"
                       placeholder="Cari transaksi stok masuk..."
                       onkeyup="searchTable('searchMasuk','masukTable')">
            </div>
            <span class="total-info">
                Total <?= number_format($total_masuk); ?> item masuk
            </span>
        </div>

        <div class="table-wrap">
            <table id="masukTable">
                <thead>
                    <tr>
                        <th>No</th>
                        <th>Tanggal</th>
                        <th>Kode Barang</th>
                        <th>Nama Barang</th>
                        <th>Jumlah</th>
                        <th>Harga Beli</th>
                        <th>Kedaluwarsa</th>
                        <th>Petugas</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (mysqli_num_rows($query_masuk) > 0): ?>
                        <?php $no = 1; ?>
                        <?php while ($row = mysqli_fetch_assoc($query_masuk)): ?>
                        <tr>
                            <td><?= $no++; ?></td>
                            <td><?= date('d-m-Y', strtotime($row['tanggal_masuk'])); ?></td>
                            <td><?= e($row['kode_barang'] ?: '-'); ?></td>
                            <td><div class="product-name"><?= e($row['nama_barang'] ?: '-'); ?></div></td>
                            <td><?= number_format($row['jumlah'] ?? 0); ?></td>
                            <td>Rp <?= number_format($row['harga_beli'] ?? 0, 0, ',', '.'); ?></td>
                            <td>
                                <?= !empty($row['tanggal_kedaluwarsa'])
                                    ? date('d-m-Y', strtotime($row['tanggal_kedaluwarsa']))
                                    : '-'; ?>
                            </td>
                            <td><?= e($row['nama_lengkap'] ?: '-'); ?></td>
                        </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="8" class="empty">Belum ada transaksi stok masuk pada periode ini.</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </section>

    <section class="content-card">
        <div class="content-header">
            <div>
                <h3>Laporan Stok Keluar</h3>
                <p>Riwayat transaksi barang yang keluar dari persediaan.</p>
            </div>
            <a
                href="cetak.php?jenis=keluar&tanggal_awal=<?= urlencode($tanggal_awal); ?>&tanggal_akhir=<?= urlencode($tanggal_akhir); ?>"
                target="_blank"
                class="btn btn-primary"
            >
                Cetak Laporan
            </a>
        </div>

        <div class="toolbar">
            <div class="search-box">
                <input type="text" id="searchKeluar"
                       placeholder="Cari transaksi stok keluar..."
                       onkeyup="searchTable('searchKeluar','keluarTable')">
            </div>
            <span class="total-info">
                Total <?= number_format($total_keluar); ?> item keluar
            </span>
        </div>

        <div class="table-wrap">
            <table id="keluarTable">
                <thead>
                    <tr>
                        <th>No</th>
                        <th>Tanggal</th>
                        <th>Kode Barang</th>
                        <th>Nama Barang</th>
                        <th>Jumlah</th>
                        <th>Keterangan</th>
                        <th>Petugas</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (mysqli_num_rows($query_keluar) > 0): ?>
                        <?php $no = 1; ?>
                        <?php while ($row = mysqli_fetch_assoc($query_keluar)): ?>
                        <tr>
                            <td><?= $no++; ?></td>
                            <td><?= date('d-m-Y', strtotime($row['tanggal_keluar'])); ?></td>
                            <td><?= e($row['kode_barang'] ?: '-'); ?></td>
                            <td><div class="product-name"><?= e($row['nama_barang'] ?: '-'); ?></div></td>
                            <td><?= number_format($row['jumlah'] ?? 0); ?></td>
                            <td><?= e($row['keterangan'] ?: '-'); ?></td>
                            <td><?= e($row['nama_lengkap'] ?: '-'); ?></td>
                        </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="7" class="empty">Belum ada transaksi stok keluar pada periode ini.</td>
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
function searchTable(inputId, tableId) {
    const input = document.getElementById(inputId);
    const filter = input.value.toLowerCase();
    const table = document.getElementById(tableId);
    const rows = table.getElementsByTagName("tr");

    for (let i = 1; i < rows.length; i++) {
        const text = rows[i].textContent.toLowerCase();
        rows[i].style.display = text.includes(filter) ? "" : "none";
    }
}
</script>

</body>
</html>
