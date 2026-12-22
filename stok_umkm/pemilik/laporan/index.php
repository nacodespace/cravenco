<?php
session_start();
require_once "../../config/database.php";
require_once "../../config/permission.php";

if (!isset($_SESSION['id_user'])) {
    header("Location: ../../auth/login.php");
    exit;
}

requirePermission($conn, 'laporan');

function e($data) {
    return htmlspecialchars($data ?? '', ENT_QUOTES, 'UTF-8');
}

$tanggal_awal = $_GET['tanggal_awal'] ?? '';
$tanggal_akhir = $_GET['tanggal_akhir'] ?? '';
$cari = trim($_GET['cari'] ?? '');

$filter_barang = "";
$filter_masuk = "";
$filter_keluar = "";

if ($tanggal_awal !== '') {
    $tanggal_awal_sql = mysqli_real_escape_string($conn, $tanggal_awal);
    $filter_masuk .= " AND DATE(sm.tanggal_masuk) >= '$tanggal_awal_sql'";
    $filter_keluar .= " AND DATE(sk.tanggal_keluar) >= '$tanggal_awal_sql'";
}

if ($tanggal_akhir !== '') {
    $tanggal_akhir_sql = mysqli_real_escape_string($conn, $tanggal_akhir);
    $filter_masuk .= " AND DATE(sm.tanggal_masuk) <= '$tanggal_akhir_sql'";
    $filter_keluar .= " AND DATE(sk.tanggal_keluar) <= '$tanggal_akhir_sql'";
}

if ($cari !== '') {
    $cari_sql = mysqli_real_escape_string($conn, $cari);

    $filter_barang .= " AND (
        b.kode_barang LIKE '%$cari_sql%'
        OR b.nama_barang LIKE '%$cari_sql%'
        OR k.nama_kategori LIKE '%$cari_sql%'
    )";

    $filter_masuk .= " AND (
        b.kode_barang LIKE '%$cari_sql%'
        OR b.nama_barang LIKE '%$cari_sql%'
        OR u.nama_lengkap LIKE '%$cari_sql%'
        OR sm.keterangan LIKE '%$cari_sql%'
        OR CAST(sm.id_masuk AS CHAR) LIKE '%$cari_sql%'
    )";

    $filter_keluar .= " AND (
        b.kode_barang LIKE '%$cari_sql%'
        OR b.nama_barang LIKE '%$cari_sql%'
        OR u.nama_lengkap LIKE '%$cari_sql%'
        OR sk.keterangan LIKE '%$cari_sql%'
        OR CAST(sk.id_keluar AS CHAR) LIKE '%$cari_sql%'
    )";
}

// Total jenis barang
$q_barang = mysqli_query($conn, "
    SELECT COUNT(*) AS total
    FROM barang b
    LEFT JOIN kategori k ON b.id_kategori = k.id_kategori
    WHERE 1=1 $filter_barang
");
$total_barang = mysqli_fetch_assoc($q_barang)['total'];

// Total persediaan
$q_stok = mysqli_query($conn, "
    SELECT COALESCE(SUM(b.stok), 0) AS total
    FROM barang b
    LEFT JOIN kategori k ON b.id_kategori = k.id_kategori
    WHERE 1=1 $filter_barang
");
$total_stok = mysqli_fetch_assoc($q_stok)['total'];

// Total transaksi stok masuk
$q_masuk = mysqli_query($conn, "
    SELECT COUNT(DISTINCT sm.id_masuk) AS total
    FROM stok_masuk sm
    LEFT JOIN users u ON sm.id_user = u.id_user
    LEFT JOIN detail_stok_masuk d ON sm.id_masuk = d.id_masuk
    LEFT JOIN barang b ON d.id_barang = b.id_barang
    LEFT JOIN kategori k ON b.id_kategori = k.id_kategori
    WHERE 1=1 $filter_masuk
");
$total_masuk = mysqli_fetch_assoc($q_masuk)['total'];

// Total transaksi stok keluar
$q_keluar = mysqli_query($conn, "
    SELECT COUNT(DISTINCT sk.id_keluar) AS total
    FROM stok_keluar sk
    LEFT JOIN users u ON sk.id_user = u.id_user
    LEFT JOIN detail_stok_keluar d ON sk.id_keluar = d.id_keluar
    LEFT JOIN barang b ON d.id_barang = b.id_barang
    LEFT JOIN kategori k ON b.id_kategori = k.id_kategori
    WHERE 1=1 $filter_keluar
");
$total_keluar = mysqli_fetch_assoc($q_keluar)['total'];

// Data persediaan barang
$data_barang = mysqli_query($conn, "
    SELECT
        b.kode_barang,
        b.nama_barang,
        k.nama_kategori,
        b.stok,
        b.satuan,
        b.stok_minimum
    FROM barang b
    LEFT JOIN kategori k ON b.id_kategori = k.id_kategori
    WHERE 1=1 $filter_barang
    ORDER BY b.nama_barang ASC
");

// Laporan stok masuk
$data_masuk = mysqli_query($conn, "
    SELECT
        sm.id_masuk,
        sm.tanggal_masuk,
        sm.keterangan,
        u.nama_lengkap,
        b.kode_barang,
        b.nama_barang,
        d.jumlah,
        d.harga_beli,
        d.tanggal_kedaluwarsa
    FROM stok_masuk sm
    LEFT JOIN users u ON sm.id_user = u.id_user
    LEFT JOIN detail_stok_masuk d ON sm.id_masuk = d.id_masuk
    LEFT JOIN barang b ON d.id_barang = b.id_barang
    LEFT JOIN kategori k ON b.id_kategori = k.id_kategori
    WHERE 1=1 $filter_masuk
    ORDER BY sm.tanggal_masuk DESC, sm.id_masuk DESC
");

// Laporan stok keluar
$data_keluar = mysqli_query($conn, "
    SELECT
        sk.id_keluar,
        sk.tanggal_keluar,
        sk.keterangan,
        u.nama_lengkap,
        b.kode_barang,
        b.nama_barang,
        d.jumlah
    FROM stok_keluar sk
    LEFT JOIN users u ON sk.id_user = u.id_user
    LEFT JOIN detail_stok_keluar d ON sk.id_keluar = d.id_keluar
    LEFT JOIN barang b ON d.id_barang = b.id_barang
    LEFT JOIN kategori k ON b.id_kategori = k.id_kategori
    WHERE 1=1 $filter_keluar
    ORDER BY sk.tanggal_keluar DESC, sk.id_keluar DESC
");
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Laporan Pemilik | Crave & Co.</title>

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
            overflow-y: auto;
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
            background: linear-gradient(110deg,#176b45,#26965d);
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
            grid-template-columns: repeat(3,1fr);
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
            margin-bottom: 22px;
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

        .toolbar {
            padding: 0 23px 18px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 12px;
            flex-wrap: wrap;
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

        .filter-form {
            display: flex;
            align-items: center;
            gap: 8px;
            flex-wrap: wrap;
        }

        .filter-form input {
            padding: 9px 11px;
            border: 1px solid #e5eae6;
            border-radius: 8px;
            font-size: 12px;
            outline: none;
            color: #52645a;
        }

        .filter-form input:focus {
            border-color: #198754;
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

        @media(max-width:1100px) {
            .stats {
                grid-template-columns: repeat(2,1fr);
            }
        }

        @media(max-width:750px) {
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
                grid-template-columns: repeat(2,1fr);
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
        <a href="index.php" class="active"><span>▧</span>Laporan</a>
    </nav>

    <div class="sidebar-footer">
        <a href="../../auth/logout.php">↪ &nbsp; Keluar</a>
    </div>
</aside>

<main class="main">

    <div class="topbar">
        <div>
            <div class="breadcrumb">Menu Utama / <span>Laporan</span></div>
            <h2>Laporan Persediaan</h2>
        </div>

        <div class="user-info">
            <div class="avatar">
                <?= strtoupper(substr($_SESSION['nama_role'], 0, 1)); ?>
            </div>
            <div>
                <strong><?= e($_SESSION['nama_lengkap']); ?></strong>
                <small>Pemilik</small>
            </div>
        </div>
    </div>

    <section class="welcome">
        <h3>Laporan Persediaan Crave & Co.</h3>
        <p>Pantau informasi barang, transaksi stok masuk, dan transaksi stok keluar.</p>
    </section>

    <section class="stats">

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
                <div class="stat-icon">▤</div>
            </div>
            <h3><?= number_format($total_stok); ?></h3>
        </div>

        <div class="stat-card">
            <div class="stat-top">
                <small>Total Transaksi Masuk</small>
                <div class="stat-icon">↓</div>
            </div>
            <h3><?= number_format($total_masuk); ?></h3>
        </div>

        <div class="stat-card">
            <div class="stat-top">
                <small>Total Transaksi Keluar</small>
                <div class="stat-icon">↑</div>
            </div>
            <h3><?= number_format($total_keluar); ?></h3>
        </div>

    </section>

    <section class="content-card">
        <div class="content-header">
            <div>
                <h3>Data Persediaan Barang</h3>
                <p>Informasi seluruh barang yang tersedia di Crave & Co.</p>
            </div>

            <button class="btn btn-primary" onclick="cetakTabel('tabelBarang', 'Laporan Persediaan Barang')">
                🖨 Cetak Laporan
            </button>
        </div>

        <div class="toolbar">
            <form method="GET" class="filter-form">
                <input type="date" name="tanggal_awal" value="<?= e($tanggal_awal); ?>">
                <input type="date" name="tanggal_akhir" value="<?= e($tanggal_akhir); ?>">

                <input type="text" name="cari" placeholder="Cari barang..." value="<?= e($cari); ?>">

                <button type="submit" class="btn btn-primary">Cari</button>
                <a href="index.php" class="btn" style="background:#edf1ee;color:#52645a;">Reset</a>
            </form>

            <span class="total-info">
                Total <?= number_format($total_barang); ?> jenis barang
            </span>
        </div>

        <div class="table-wrap">
            <table id="tabelBarang">
                <thead>
                    <tr>
                        <th>No.</th>
                        <th>Kode Barang</th>
                        <th>Nama Barang</th>
                        <th>Kategori</th>
                        <th>Stok</th>
                        <th>Stok Minimum</th>
                        <th>Status</th>
                    </tr>
                </thead>

                <tbody>
                    <?php if (mysqli_num_rows($data_barang) > 0): ?>
                        <?php $no = 1; ?>
                        <?php while ($row = mysqli_fetch_assoc($data_barang)): ?>
                            <tr>
                                <td><?= $no++; ?></td>
                                <td><?= e($row['kode_barang']); ?></td>
                                <td>
                                    <div class="product-name"><?= e($row['nama_barang']); ?></div>
                                </td>
                                <td>
                                    <span class="category-badge"><?= e($row['nama_kategori'] ?? '-'); ?></span>
                                </td>
                                <td><?= number_format($row['stok']); ?> <?= e($row['satuan']); ?></td>
                                <td><?= number_format($row['stok_minimum']); ?> <?= e($row['satuan']); ?></td>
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
                            <td colspan="7" class="empty">Data barang tidak ditemukan.</td>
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
                <p>Informasi seluruh transaksi barang masuk.</p>
            </div>

            <button class="btn btn-primary" onclick="cetakTabel('tabelMasuk', 'Laporan Stok Masuk')">
                🖨 Cetak Laporan
            </button>
        </div>

        <div class="table-wrap">
            <table id="tabelMasuk">
                <thead>
                    <tr>
                        <th>No.</th>
                        <th>ID Transaksi</th>
                        <th>Tanggal</th>
                        <th>Kode Barang</th>
                        <th>Nama Barang</th>
                        <th>Jumlah</th>
                        <th>Harga Beli</th>
                        <th>Kedaluwarsa</th>
                        <th>Petugas</th>
                        <th>Keterangan</th>
                    </tr>
                </thead>

                <tbody>
                    <?php if (mysqli_num_rows($data_masuk) > 0): ?>
                        <?php $no = 1; ?>
                        <?php while ($row = mysqli_fetch_assoc($data_masuk)): ?>
                            <tr>
                                <td><?= $no++; ?></td>
                                <td>#<?= e($row['id_masuk']); ?></td>
                                <td><?= date('d-m-Y', strtotime($row['tanggal_masuk'])); ?></td>
                                <td><?= e($row['kode_barang'] ?? '-'); ?></td>
                                <td><?= e($row['nama_barang'] ?? '-'); ?></td>
                                <td><?= number_format($row['jumlah']); ?></td>
                                <td>Rp <?= number_format($row['harga_beli'], 0, ',', '.'); ?></td>
                                <td>
                                    <?= !empty($row['tanggal_kedaluwarsa']) ? date('d-m-Y', strtotime($row['tanggal_kedaluwarsa'])) : '-'; ?>
                                </td>
                                <td><?= e($row['nama_lengkap'] ?? '-'); ?></td>
                                <td><?= e($row['keterangan'] ?: '-'); ?></td>
                            </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="10" class="empty">Belum ada transaksi stok masuk.</td>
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
                <p>Informasi seluruh transaksi barang keluar.</p>
            </div>

            <button class="btn btn-primary" onclick="cetakTabel('tabelKeluar', 'Laporan Stok Keluar')">
                🖨 Cetak Laporan
            </button>
        </div>

        <div class="table-wrap">
            <table id="tabelKeluar">
                <thead>
                    <tr>
                        <th>No.</th>
                        <th>ID Transaksi</th>
                        <th>Tanggal</th>
                        <th>Kode Barang</th>
                        <th>Nama Barang</th>
                        <th>Jumlah</th>
                        <th>Petugas</th>
                        <th>Keterangan</th>
                    </tr>
                </thead>

                <tbody>
                    <?php if (mysqli_num_rows($data_keluar) > 0): ?>
                        <?php $no = 1; ?>
                        <?php while ($row = mysqli_fetch_assoc($data_keluar)): ?>
                            <tr>
                                <td><?= $no++; ?></td>
                                <td>#<?= e($row['id_keluar']); ?></td>
                                <td><?= date('d-m-Y', strtotime($row['tanggal_keluar'])); ?></td>
                                <td><?= e($row['kode_barang'] ?? '-'); ?></td>
                                <td><?= e($row['nama_barang'] ?? '-'); ?></td>
                                <td><?= number_format($row['jumlah']); ?></td>
                                <td><?= e($row['nama_lengkap'] ?? '-'); ?></td>
                                <td><?= e($row['keterangan'] ?: '-'); ?></td>
                            </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="8" class="empty">Belum ada transaksi stok keluar.</td>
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
function cetakTabel(idTabel, judul) {
    const tabel = document.getElementById(idTabel);
    const jendela = window.open('', '', 'width=1000,height=700');

    jendela.document.write(`
        <!DOCTYPE html>
        <html lang="id">
        <head>
            <title>${judul}</title>
            <style>
                body {
                    font-family: Arial, sans-serif;
                    padding: 25px;
                    color: #26352d;
                }

                h2 {
                    text-align: center;
                    margin-bottom: 8px;
                }

                p {
                    text-align: center;
                    margin-bottom: 25px;
                    font-size: 12px;
                }

                table {
                    width: 100%;
                    border-collapse: collapse;
                    font-size: 11px;
                }

                th, td {
                    border: 1px solid #999;
                    padding: 9px;
                    text-align: left;
                }

                th {
                    background: #e8f5ec;
                }

                @media print {
                    body {
                        padding: 0;
                    }
                }
            </style>
        </head>
        <body>
            <h2>Crave & Co.</h2>
            <p>${judul}</p>
            ${tabel.outerHTML}
        </body>
        </html>
    `);

    jendela.document.close();
    jendela.focus();

    jendela.onload = function() {
        jendela.print();
        jendela.close();
    };
}
</script>

</body>
</html>
