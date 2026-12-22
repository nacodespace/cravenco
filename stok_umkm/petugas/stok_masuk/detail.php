<?php
session_start();
require_once "../../config/database.php";
require_once "../../config/permission.php";

if (!isset($_SESSION['id_user'])) {
    header("Location: ../../auth/login.php");
    exit;
}

requirePermission($conn, 'stok_masuk');

function e($data) {
    return htmlspecialchars($data ?? '', ENT_QUOTES, 'UTF-8');
}

$id_masuk = (int)($_GET['id'] ?? 0);

if ($id_masuk <= 0) {
    header("Location: index.php");
    exit;
}

// Ambil informasi transaksi
$stmt = mysqli_prepare($conn, "
    SELECT
        sm.id_masuk,
        sm.tanggal_masuk,
        sm.keterangan,
        u.nama_lengkap
    FROM stok_masuk sm
    LEFT JOIN users u ON sm.id_user = u.id_user
    WHERE sm.id_masuk = ?
");

mysqli_stmt_bind_param($stmt, "i", $id_masuk);
mysqli_stmt_execute($stmt);
$transaksi = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));

if (!$transaksi) {
    $_SESSION['pesan'] = 'Transaksi stok masuk tidak ditemukan.';
    $_SESSION['jenis_pesan'] = 'error';
    header("Location: index.php");
    exit;
}

// Ambil detail barang
$stmt_detail = mysqli_prepare($conn, "
    SELECT
        dsm.jumlah,
        dsm.harga_beli,
        dsm.tanggal_kedaluwarsa,
        b.kode_barang,
        b.nama_barang,
        b.satuan
    FROM detail_stok_masuk dsm
    INNER JOIN barang b ON dsm.id_barang = b.id_barang
    WHERE dsm.id_masuk = ?
    ORDER BY dsm.id_detail_masuk ASC
");

mysqli_stmt_bind_param($stmt_detail, "i", $id_masuk);
mysqli_stmt_execute($stmt_detail);
$result = mysqli_stmt_get_result($stmt_detail);

$total_jumlah = 0;
$total_harga = 0;
$details = [];

while ($row = mysqli_fetch_assoc($result)) {
    $details[] = $row;
    $total_jumlah += (int)$row['jumlah'];
    $total_harga += (float)$row['harga_beli'] * (int)$row['jumlah'];
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Detail Stok Masuk | Crave & Co.</title>

<style>
* { margin:0; padding:0; box-sizing:border-box; font-family:'Segoe UI',Arial,sans-serif; }
body { background:#f5f7f6; color:#26352d; }
.sidebar { position:fixed; width:250px; height:100vh; background:#123d2c; color:white; padding:25px 18px; display:flex; flex-direction:column; }
.brand { display:flex; align-items:center; gap:12px; padding:5px 10px 30px; border-bottom:1px solid rgba(255,255,255,.12); }
.brand-icon { width:42px; height:42px; border-radius:12px; background:#198754; display:flex; align-items:center; justify-content:center; font-size:21px; }
.brand h3 { font-size:16px; letter-spacing:.2px; }
.brand p { color:#b4c9bd; font-size:11px; margin-top:4px; }
.menu-title { color:#8fa99a; font-size:10px; font-weight:700; letter-spacing:1.2px; margin:27px 10px 12px; }
.menu a { display:flex; align-items:center; gap:13px; padding:12px 14px; margin-bottom:5px; color:#c7d7ce; text-decoration:none; font-size:13px; border-radius:8px; transition:.2s; }
.menu a:hover,.menu a.active { background:#198754; color:white; }
.menu a span { width:20px; text-align:center; font-size:16px; }
.sidebar-footer { margin-top:auto; padding:15px 10px 0; border-top:1px solid rgba(255,255,255,.12); }
.sidebar-footer a { color:#e2eee6; text-decoration:none; font-size:13px; }
.main { margin-left:250px; padding:28px 35px; }
.topbar { display:flex; justify-content:space-between; align-items:center; margin-bottom:30px; gap:15px; }
.breadcrumb { color:#8b9690; font-size:12px; margin-bottom:7px; }
.breadcrumb span { color:#198754; }
.topbar h2 { font-size:23px; color:#20372b; }
.user-info { display:flex; align-items:center; gap:11px; background:white; padding:9px 15px; border-radius:10px; border:1px solid #edf0ed; }
.avatar { width:37px; height:37px; border-radius:50%; background:#e3f3e8; color:#198754; display:flex; align-items:center; justify-content:center; font-weight:bold; }
.user-info strong { display:block; font-size:12px; }
.user-info small { color:#89938d; font-size:11px; }
.content-card { background:white; border-radius:13px; border:1px solid #edf0ed; box-shadow:0 3px 10px rgba(0,0,0,.025); overflow:hidden; margin-bottom:22px; }
.content-header { padding:22px 23px; border-bottom:1px solid #f0f2f0; }
.content-header h3 { font-size:16px; margin-bottom:5px; }
.content-header p { font-size:12px; color:#89938d; }
.info-grid { display:grid; grid-template-columns:repeat(2,1fr); gap:20px; padding:23px; }
.info-item small { display:block; color:#89938d; font-size:11px; margin-bottom:6px; }
.info-item strong { font-size:13px; color:#294536; }
.table-wrap { overflow-x:auto; }
table { width:100%; border-collapse:collapse; min-width:700px; }
th { background:#f8faf8; color:#78867d; font-size:11px; text-align:left; padding:14px 17px; font-weight:700; text-transform:uppercase; letter-spacing:.4px; }
td { padding:15px 17px; border-top:1px solid #f0f2f0; font-size:12px; }
tbody tr:hover { background:#fbfdfb; }
.product-name { font-weight:600; color:#294536; }
.product-code { color:#89938d; font-size:11px; margin-top:4px; }
.total-box { padding:20px 23px; display:flex; justify-content:flex-end; background:#fbfdfb; border-top:1px solid #f0f2f0; }
.total-box div { text-align:right; }
.total-box small { color:#89938d; font-size:11px; }
.total-box h3 { color:#198754; font-size:20px; margin-top:5px; }
.btn { display:inline-flex; align-items:center; justify-content:center; gap:7px; padding:10px 15px; border-radius:8px; text-decoration:none; font-size:12px; font-weight:600; border:none; cursor:pointer; }
.btn-back { background:#edf1ee; color:#52645a; }
.footer { text-align:center; color:#a0aaa3; font-size:11px; margin-top:25px; }
@media(max-width:750px) {
.sidebar { width:65px; padding:20px 8px; }
.brand { justify-content:center; padding:5px 0 25px; }
.brand div:last-child,.menu-title,.menu a:not(.active) { display:none; }
.menu a { justify-content:center; padding:12px 5px; }
.menu a span { width:auto; }
.menu a { font-size:0; }
.sidebar-footer { text-align:center; }
.sidebar-footer a { font-size:0; }
.main { margin-left:65px; padding:20px 15px; }
.topbar { align-items:flex-start; }
.user-info { padding:7px; }
.user-info div:last-child { display:none; }
.info-grid { grid-template-columns:1fr; }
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
        <a href="index.php" class="active"><span>↓</span>Stok Masuk</a>
        <a href="../stok_keluar/index.php"><span>↑</span>Stok Keluar</a>
        <a href="../laporan/index.php"><span>▧</span>Laporan</a>
    </nav>

    <div class="sidebar-footer">
        <a href="../../auth/logout.php">↪ &nbsp; Keluar</a>
    </div>
</aside>

<main class="main">

    <div class="topbar">
        <div>
            <div class="breadcrumb">Stok Masuk / <span>Detail Transaksi</span></div>
            <h2>Detail Stok Masuk</h2>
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

    <section class="content-card">
        <div class="content-header">
            <h3>Informasi Transaksi</h3>
            <p>Rincian informasi penerimaan barang.</p>
        </div>

        <div class="info-grid">
            <div class="info-item">
                <small>Nomor Transaksi</small>
                <strong>
                    <?= 'SM-' . str_pad($transaksi['id_masuk'], 5, '0', STR_PAD_LEFT); ?>
                </strong>
            </div>

            <div class="info-item">
                <small>Tanggal Masuk</small>
                <strong><?= date('d-m-Y H:i', strtotime($transaksi['tanggal_masuk'])); ?></strong>
            </div>

            <div class="info-item">
                <small>Petugas</small>
                <strong><?= e($transaksi['nama_lengkap'] ?: '-'); ?></strong>
            </div>

            <div class="info-item">
                <small>Keterangan</small>
                <strong><?= e($transaksi['keterangan'] ?: '-'); ?></strong>
            </div>
        </div>
    </section>

    <section class="content-card">
        <div class="content-header">
            <h3>Rincian Barang Masuk</h3>
            <p>Daftar barang yang tercatat dalam transaksi ini.</p>
        </div>

        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>No.</th>
                        <th>Informasi Barang</th>
                        <th>Jumlah</th>
                        <th>Harga Beli</th>
                        <th>Subtotal</th>
                        <th>Kedaluwarsa</th>
                    </tr>
                </thead>

                <tbody>
                    <?php if (count($details) > 0): ?>
                        <?php $no = 1; ?>
                        <?php foreach ($details as $row): ?>
                            <tr>
                                <td><?= $no++; ?></td>
                                <td>
                                    <div class="product-name"><?= e($row['nama_barang']); ?></div>
                                    <div class="product-code"><?= e($row['kode_barang']); ?></div>
                                </td>
                                <td><?= number_format($row['jumlah']); ?> <?= e($row['satuan']); ?></td>
                                <td>Rp <?= number_format($row['harga_beli'], 0, ',', '.'); ?></td>
                                <td>
                                    Rp <?= number_format($row['harga_beli'] * $row['jumlah'], 0, ',', '.'); ?>
                                </td>
                                <td>
                                    <?= $row['tanggal_kedaluwarsa']
                                        ? date('d-m-Y', strtotime($row['tanggal_kedaluwarsa']))
                                        : '-'; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="6" style="text-align:center;padding:30px;color:#89938d;">
                                Tidak ada rincian barang pada transaksi ini.
                            </td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>

        <div class="total-box">
            <div>
                <small>Total Jumlah Barang: <?= number_format($total_jumlah); ?> barang</small>
                <h3>Rp <?= number_format($total_harga, 0, ',', '.'); ?></h3>
            </div>
        </div>
    </section>

    <a href="index.php" class="btn btn-back">← Kembali ke Stok Masuk</a>

    <div class="footer">
        © 2026 Crave & Co. · Inventory Management System
    </div>

</main>
</body>
</html>
