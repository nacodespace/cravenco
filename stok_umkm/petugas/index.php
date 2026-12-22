<?php
session_start();
require_once "../config/database.php";
require_once "../config/permission.php";

if (!isset($_SESSION['id_user'])) {
    header("Location: ../auth/login.php");
    exit;
}

requirePermission($conn, 'dashboard');

function e($data) {
    return htmlspecialchars($data ?? '', ENT_QUOTES, 'UTF-8');
}

// Total jenis barang
$q_barang = mysqli_query($conn, "SELECT COUNT(*) AS total FROM barang");
$total_barang = mysqli_fetch_assoc($q_barang)['total'];

// Total seluruh persediaan
$q_stok = mysqli_query($conn, "SELECT COALESCE(SUM(stok), 0) AS total FROM barang");
$total_stok = mysqli_fetch_assoc($q_stok)['total'];

// Barang dengan stok menipis
$q_menipis = mysqli_query($conn, "
    SELECT COUNT(*) AS total
    FROM barang
    WHERE stok <= stok_minimum
");
$total_menipis = mysqli_fetch_assoc($q_menipis)['total'];

// Transaksi stok masuk bulan ini
$q_masuk = mysqli_query($conn, "
    SELECT COUNT(*) AS total
    FROM stok_masuk
    WHERE MONTH(tanggal_masuk) = MONTH(CURDATE())
    AND YEAR(tanggal_masuk) = YEAR(CURDATE())
");
$total_masuk = mysqli_fetch_assoc($q_masuk)['total'];

// Transaksi stok keluar bulan ini
$q_keluar = mysqli_query($conn, "
    SELECT COUNT(*) AS total
    FROM stok_keluar
    WHERE MONTH(tanggal_keluar) = MONTH(CURDATE())
    AND YEAR(tanggal_keluar) = YEAR(CURDATE())
");
$total_keluar = mysqli_fetch_assoc($q_keluar)['total'];

// Riwayat stok masuk terbaru
$riwayat_masuk = mysqli_query($conn, "
    SELECT sm.id_masuk, sm.tanggal_masuk, sm.keterangan,
           u.nama_lengkap,
           COALESCE(SUM(d.jumlah), 0) AS total_barang
    FROM stok_masuk sm
    LEFT JOIN users u ON sm.id_user = u.id_user
    LEFT JOIN detail_stok_masuk d ON sm.id_masuk = d.id_masuk
    GROUP BY sm.id_masuk
    ORDER BY sm.tanggal_masuk DESC, sm.id_masuk DESC
    LIMIT 5
");

// Riwayat stok keluar terbaru
$riwayat_keluar = mysqli_query($conn, "
    SELECT sk.id_keluar, sk.tanggal_keluar, sk.keterangan,
           u.nama_lengkap,
           COALESCE(SUM(d.jumlah), 0) AS total_barang
    FROM stok_keluar sk
    LEFT JOIN users u ON sk.id_user = u.id_user
    LEFT JOIN detail_stok_keluar d ON sk.id_keluar = d.id_keluar
    GROUP BY sk.id_keluar
    ORDER BY sk.tanggal_keluar DESC, sk.id_keluar DESC
    LIMIT 5
");
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard Petugas | Crave & Co.</title>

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
        }

        .content-header h3 {
            font-size: 16px;
            margin-bottom: 5px;
        }

        .content-header p {
            font-size: 12px;
            color: #89938d;
        }

        .table-wrap {
            overflow-x: auto;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            min-width: 650px;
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

        .badge {
            background: #e8f5ec;
            color: #198754;
            padding: 5px 9px;
            border-radius: 20px;
            font-size: 10px;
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
        <a href="index.php" class="active"><span>▦</span>Dashboard</a>
        <a href="barang/index.php"><span>▣</span>Data Barang</a>
        <a href="kategori/index.php"><span>▤</span>Kategori</a>
        <a href="supplier/index.php"><span>♙</span>Supplier</a>
        <a href="stok_masuk/index.php"><span>↓</span>Stok Masuk</a>
        <a href="stok_keluar/index.php"><span>↑</span>Stok Keluar</a>
        <a href="laporan/index.php"><span>▧</span>Laporan</a>
    </nav>

    <div class="sidebar-footer">
        <a href="../auth/logout.php">↪ &nbsp; Keluar</a>
    </div>
</aside>

<main class="main">

    <div class="topbar">
        <div>
            <div class="breadcrumb">Menu Utama / <span>Dashboard</span></div>
            <h2>Dashboard Petugas</h2>
        </div>

        <div class="user-info">
            <div class="avatar">
                <?= strtoupper(substr($_SESSION['nama_role'], 0, 1)); ?>
            </div>
            <div>
                <strong><?= e($_SESSION['nama_lengkap']); ?></strong>
                <small>Petugas</small>
            </div>
        </div>
    </div>

    <section class="welcome">
        <h3>Selamat Datang, <?= e($_SESSION['nama_lengkap']); ?>! 👋</h3>
        <p>Kelola aktivitas persediaan barang Crave & Co. dengan mudah melalui halaman petugas.</p>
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
                <small>Stok Menipis</small>
                <div class="stat-icon">⚠</div>
            </div>
            <h3><?= number_format($total_menipis); ?></h3>
        </div>

        <div class="stat-card">
            <div class="stat-top">
                <small>Transaksi Masuk Bulan Ini</small>
                <div class="stat-icon">↓</div>
            </div>
            <h3><?= number_format($total_masuk); ?></h3>
        </div>

        <div class="stat-card">
            <div class="stat-top">
                <small>Transaksi Keluar Bulan Ini</small>
                <div class="stat-icon">↑</div>
            </div>
            <h3><?= number_format($total_keluar); ?></h3>
        </div>

    </section>

    <section class="content-card">
        <div class="content-header">
            <h3>Riwayat Stok Masuk Terbaru</h3>
            <p>Informasi transaksi barang masuk yang terakhir dicatat.</p>
        </div>

        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>No.</th>
                        <th>Tanggal</th>
                        <th>Petugas</th>
                        <th>Total Barang</th>
                        <th>Keterangan</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (mysqli_num_rows($riwayat_masuk) > 0): ?>
                        <?php $no = 1; ?>
                        <?php while ($row = mysqli_fetch_assoc($riwayat_masuk)): ?>
                            <tr>
                                <td><?= $no++; ?></td>
                                <td><?= date('d-m-Y', strtotime($row['tanggal_masuk'])); ?></td>
                                <td><?= e($row['nama_lengkap']); ?></td>
                                <td><span class="badge"><?= number_format($row['total_barang']); ?> unit</span></td>
                                <td><?= e($row['keterangan'] ?: '-'); ?></td>
                            </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="5" class="empty">Belum ada transaksi stok masuk.</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </section>

    <section class="content-card">
        <div class="content-header">
            <h3>Riwayat Stok Keluar Terbaru</h3>
            <p>Informasi transaksi barang keluar yang terakhir dicatat.</p>
        </div>

        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>No.</th>
                        <th>Tanggal</th>
                        <th>Petugas</th>
                        <th>Total Barang</th>
                        <th>Keterangan</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (mysqli_num_rows($riwayat_keluar) > 0): ?>
                        <?php $no = 1; ?>
                        <?php while ($row = mysqli_fetch_assoc($riwayat_keluar)): ?>
                            <tr>
                                <td><?= $no++; ?></td>
                                <td><?= date('d-m-Y', strtotime($row['tanggal_keluar'])); ?></td>
                                <td><?= e($row['nama_lengkap']); ?></td>
                                <td><span class="badge"><?= number_format($row['total_barang']); ?> unit</span></td>
                                <td><?= e($row['keterangan'] ?: '-'); ?></td>
                            </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="5" class="empty">Belum ada transaksi stok keluar.</td>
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

</body>
</html>
