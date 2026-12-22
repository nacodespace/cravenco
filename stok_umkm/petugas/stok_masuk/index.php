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

$tanggal_awal = $_GET['tanggal_awal'] ?? '';
$tanggal_akhir = $_GET['tanggal_akhir'] ?? '';
$keyword = trim($_GET['cari'] ?? '');

$q_total = mysqli_query($conn, "
    SELECT COUNT(*) AS total FROM stok_masuk
");
$total_transaksi = mysqli_fetch_assoc($q_total)['total'];

$q_barang = mysqli_query($conn, "
    SELECT COALESCE(SUM(jumlah), 0) AS total
    FROM detail_stok_masuk
");
$total_barang_masuk = mysqli_fetch_assoc($q_barang)['total'];

$q_hari_ini = mysqli_query($conn, "
    SELECT COUNT(*) AS total
    FROM stok_masuk
    WHERE DATE(tanggal_masuk) = CURDATE()
");
$total_hari_ini = mysqli_fetch_assoc($q_hari_ini)['total'];

$sql = "
    SELECT
        sm.id_masuk,
        sm.tanggal_masuk,
        sm.keterangan,
        u.nama_lengkap,
        COUNT(dsm.id_detail_masuk) AS jumlah_jenis,
        COALESCE(SUM(dsm.jumlah), 0) AS total_barang
    FROM stok_masuk sm
    LEFT JOIN users u ON sm.id_user = u.id_user
    LEFT JOIN detail_stok_masuk dsm ON sm.id_masuk = dsm.id_masuk
    WHERE 1=1
";

$params = [];
$types = "";

if ($tanggal_awal !== '') {
    $sql .= " AND DATE(sm.tanggal_masuk) >= ?";
    $params[] = $tanggal_awal;
    $types .= "s";
}

if ($tanggal_akhir !== '') {
    $sql .= " AND DATE(sm.tanggal_masuk) <= ?";
    $params[] = $tanggal_akhir;
    $types .= "s";
}

if ($keyword !== '') {
    $sql .= " AND (
        sm.keterangan LIKE ?
        OR u.nama_lengkap LIKE ?
        OR CAST(sm.id_masuk AS CHAR) LIKE ?
    )";

    $cari = "%{$keyword}%";
    $params[] = $cari;
    $params[] = $cari;
    $params[] = $cari;
    $types .= "sss";
}

$sql .= "
    GROUP BY sm.id_masuk, sm.tanggal_masuk, sm.keterangan, u.nama_lengkap
    ORDER BY sm.id_masuk DESC
";

$stmt = mysqli_prepare($conn, $sql);

if (!empty($params)) {
    mysqli_stmt_bind_param($stmt, $types, ...$params);
}

mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);
?>

<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Stok Masuk | Crave & Co.</title>

<style>
* { margin:0; padding:0; box-sizing:border-box; font-family:'Segoe UI',Arial,sans-serif; }
body { background:#f5f7f6; color:#26352d; }
.sidebar { position:fixed; width:250px; height:100vh; background:#123d2c; color:white; padding:25px 18px; display:flex; flex-direction:column; overflow-y:auto; }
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
.welcome { background:linear-gradient(110deg,#176b45,#26965d); color:white; padding:23px 27px; border-radius:13px; margin-bottom:25px; }
.welcome h3 { font-size:18px; margin-bottom:7px; }
.welcome p { color:#e0f0e6; font-size:13px; }
.stats { display:grid; grid-template-columns:repeat(3,1fr); gap:17px; margin-bottom:25px; }
.stat-card { background:white; padding:19px; border-radius:12px; border:1px solid #edf0ed; box-shadow:0 3px 10px rgba(0,0,0,.025); }
.stat-top { display:flex; justify-content:space-between; align-items:center; margin-bottom:17px; }
.stat-icon { width:39px; height:39px; border-radius:10px; background:#e8f5ec; color:#198754; display:flex; justify-content:center; align-items:center; font-size:18px; }
.stat-card small { color:#89938d; font-size:12px; }
.stat-card h3 { font-size:25px; margin-top:5px; color:#20372b; }
.content-card { background:white; border-radius:13px; border:1px solid #edf0ed; box-shadow:0 3px 10px rgba(0,0,0,.025); overflow:hidden; }
.content-header { padding:22px 23px; display:flex; justify-content:space-between; align-items:center; gap:15px; }
.content-header h3 { font-size:16px; margin-bottom:5px; }
.content-header p { font-size:12px; color:#89938d; }
.btn { display:inline-flex; align-items:center; justify-content:center; gap:7px; padding:10px 15px; border-radius:8px; text-decoration:none; font-size:12px; font-weight:600; border:none; cursor:pointer; }
.btn-primary { background:#198754; color:white; }
.btn-primary:hover { background:#146c43; }
.btn-detail { background:#e8f5ec; color:#198754; }
.toolbar { padding:0 23px 18px; display:flex; justify-content:space-between; align-items:center; gap:12px; flex-wrap:wrap; }
.search-box { width:270px; }
.search-box input { width:100%; padding:10px 13px; border:1px solid #e5eae6; border-radius:8px; outline:none; font-size:12px; }
.search-box input:focus { border-color:#198754; }
.filter-group { display:flex; gap:8px; flex-wrap:wrap; }
.filter-group input { padding:9px 11px; border:1px solid #e5eae6; border-radius:8px; font-size:11px; color:#52645a; }
.total-info { font-size:12px; color:#89938d; }
.table-wrap { overflow-x:auto; }
table { width:100%; border-collapse:collapse; min-width:850px; }
th { background:#f8faf8; color:#78867d; font-size:11px; text-align:left; padding:14px 17px; font-weight:700; text-transform:uppercase; letter-spacing:.4px; }
td { padding:15px 17px; border-top:1px solid #f0f2f0; font-size:12px; }
tbody tr:hover { background:#fbfdfb; }
.transaction-code { font-weight:600; color:#294536; }
.transaction-date { color:#89938d; font-size:11px; margin-top:4px; }
.stock-badge { background:#e8f5ec; color:#198754; padding:5px 9px; border-radius:20px; font-size:10px; }
.empty { text-align:center; color:#89938d; padding:35px; }
.alert { padding:13px 16px; border-radius:8px; margin-bottom:18px; font-size:12px; }
.alert-success { background:#e8f5ec; color:#198754; }
.alert-error { background:#fff0f0; color:#dc3545; }
.footer { text-align:center; color:#a0aaa3; font-size:11px; margin-top:25px; }
@media(max-width:1100px) { .stats { grid-template-columns:repeat(2,1fr); } }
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
.stats { grid-template-columns:repeat(2,1fr); gap:10px; }
.topbar { align-items:flex-start; }
.user-info { padding:7px; }
.user-info div:last-child { display:none; }
.content-header { flex-direction:column; align-items:flex-start; }
.toolbar { flex-direction:column; align-items:flex-start; }
.search-box { width:100%; }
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
            <div class="breadcrumb">Menu Utama / <span>Stok Masuk</span></div>
            <h2>Stok Masuk</h2>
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
        <h3>Pengelolaan Stok Masuk</h3>
        <p>Catat dan pantau barang yang diterima untuk memperbarui persediaan Crave & Co.</p>
    </section>

    <section class="stats">
        <div class="stat-card">
            <div class="stat-top">
                <small>Total Transaksi Masuk</small>
                <div class="stat-icon">▤</div>
            </div>
            <h3><?= number_format($total_transaksi); ?></h3>
        </div>

        <div class="stat-card">
            <div class="stat-top">
                <small>Total Barang Masuk</small>
                <div class="stat-icon">↓</div>
            </div>
            <h3><?= number_format($total_barang_masuk); ?></h3>
        </div>

        <div class="stat-card">
            <div class="stat-top">
                <small>Transaksi Hari Ini</small>
                <div class="stat-icon">▦</div>
            </div>
            <h3><?= number_format($total_hari_ini); ?></h3>
        </div>
    </section>

    <?php if (isset($_SESSION['pesan'])): ?>
        <div class="alert alert-<?= e($_SESSION['jenis_pesan'] ?? 'success'); ?>">
            <?= e($_SESSION['pesan']); ?>
        </div>
        <?php unset($_SESSION['pesan'], $_SESSION['jenis_pesan']); ?>
    <?php endif; ?>

    <section class="content-card">

        <div class="content-header">
            <div>
                <h3>Riwayat Stok Masuk</h3>
                <p>Daftar transaksi penerimaan barang yang telah dicatat.</p>
            </div>

            <a href="tambah.php" class="btn btn-primary">＋ Tambah Stok Masuk</a>
        </div>

        <form method="GET" class="toolbar">
            <div class="search-box">
                <input
                    type="text"
                    name="cari"
                    placeholder="Cari nomor transaksi, petugas, atau keterangan..."
                    value="<?= e($keyword); ?>"
                >
            </div>

            <div class="filter-group">
                <input type="date" name="tanggal_awal" value="<?= e($tanggal_awal); ?>">
                <input type="date" name="tanggal_akhir" value="<?= e($tanggal_akhir); ?>">
                <button type="submit" class="btn btn-primary">Filter</button>
                <a href="index.php" class="btn btn-detail">Reset</a>
            </div>

            <div class="total-info">
                Menampilkan <?= mysqli_num_rows($result); ?> transaksi
            </div>
        </form>

        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>No.</th>
                        <th>Nomor Transaksi</th>
                        <th>Tanggal Masuk</th>
                        <th>Petugas</th>
                        <th>Jenis Barang</th>
                        <th>Total Jumlah</th>
                        <th>Keterangan</th>
                        <th>Detail</th>
                    </tr>
                </thead>

                <tbody>
                    <?php if (mysqli_num_rows($result) > 0): ?>
                        <?php $no = 1; ?>
                        <?php while ($row = mysqli_fetch_assoc($result)): ?>
                            <tr>
                                <td><?= $no++; ?></td>
                                <td>
                                    <div class="transaction-code">
                                        <?= 'SM-' . str_pad($row['id_masuk'], 5, '0', STR_PAD_LEFT); ?>
                                    </div>
                                </td>
                                <td><?= date('d-m-Y', strtotime($row['tanggal_masuk'])); ?></td>
                                <td><?= e($row['nama_lengkap'] ?: '-'); ?></td>
                                <td><?= number_format($row['jumlah_jenis']); ?> jenis</td>
                                <td>
                                    <span class="stock-badge">
                                        <?= number_format($row['total_barang']); ?> barang
                                    </span>
                                </td>
                                <td><?= e($row['keterangan'] ?: '-'); ?></td>
                                <td>
                                    <a href="detail.php?id=<?= (int)$row['id_masuk']; ?>" class="btn btn-detail">
                                        Lihat Detail
                                    </a>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="8" class="empty">
                                Belum ada transaksi stok masuk.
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
</body>
</html>
