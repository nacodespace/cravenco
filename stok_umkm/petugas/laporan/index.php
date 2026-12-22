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
$keyword = trim($_GET['cari'] ?? '');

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

// Ringkasan persediaan
$q_barang = mysqli_query($conn, "
    SELECT COUNT(*) AS total_jenis,
           COALESCE(SUM(stok), 0) AS total_stok
    FROM barang
");

$data_barang = mysqli_fetch_assoc($q_barang);
$total_jenis = $data_barang['total_jenis'];
$total_stok = $data_barang['total_stok'];

// Ringkasan stok masuk
$q_masuk = mysqli_query($conn, "
    SELECT COALESCE(SUM(dsm.jumlah), 0) AS total
    FROM stok_masuk sm
    JOIN detail_stok_masuk dsm ON sm.id_masuk = dsm.id_masuk
    WHERE 1=1 $filter_masuk
");

$total_masuk = mysqli_fetch_assoc($q_masuk)['total'];

// Ringkasan stok keluar
$q_keluar = mysqli_query($conn, "
    SELECT COALESCE(SUM(dsk.jumlah), 0) AS total
    FROM stok_keluar sk
    JOIN detail_stok_keluar dsk ON sk.id_keluar = dsk.id_keluar
    WHERE 1=1 $filter_keluar
");

$total_keluar = mysqli_fetch_assoc($q_keluar)['total'];

// Data persediaan barang
$sql_barang = "
    SELECT b.*, k.nama_kategori
    FROM barang b
    LEFT JOIN kategori k ON b.id_kategori = k.id_kategori
    WHERE (
        b.nama_barang LIKE ?
        OR b.kode_barang LIKE ?
        OR k.nama_kategori LIKE ?
    )
    ORDER BY b.nama_barang ASC
";

$stmt_barang = mysqli_prepare($conn, $sql_barang);
$cari_barang = "%{$keyword}%";

mysqli_stmt_bind_param(
    $stmt_barang,
    "sss",
    $cari_barang,
    $cari_barang,
    $cari_barang
);

mysqli_stmt_execute($stmt_barang);
$result_barang = mysqli_stmt_get_result($stmt_barang);

// Data stok masuk
$sql_masuk = "
    SELECT sm.id_masuk, sm.tanggal_masuk, sm.keterangan,
           u.nama_lengkap, b.kode_barang, b.nama_barang,
           dsm.jumlah, dsm.harga_beli, dsm.tanggal_kedaluwarsa
    FROM stok_masuk sm
    JOIN detail_stok_masuk dsm ON sm.id_masuk = dsm.id_masuk
    JOIN barang b ON dsm.id_barang = b.id_barang
    LEFT JOIN users u ON sm.id_user = u.id_user
    WHERE (
        b.nama_barang LIKE ?
        OR b.kode_barang LIKE ?
        OR u.nama_lengkap LIKE ?
        OR sm.keterangan LIKE ?
        OR CAST(sm.id_masuk AS CHAR) LIKE ?
    )
    $filter_masuk
    ORDER BY sm.tanggal_masuk DESC, sm.id_masuk DESC
";

$stmt_masuk = mysqli_prepare($conn, $sql_masuk);
mysqli_stmt_bind_param(
    $stmt_masuk,
    "sssss",
    $cari_barang,
    $cari_barang,
    $cari_barang,
    $cari_barang,
    $cari_barang
);

mysqli_stmt_execute($stmt_masuk);
$result_masuk = mysqli_stmt_get_result($stmt_masuk);

// Data stok keluar
$sql_keluar = "
    SELECT sk.id_keluar, sk.tanggal_keluar, sk.keterangan,
           u.nama_lengkap, b.kode_barang, b.nama_barang,
           dsk.jumlah
    FROM stok_keluar sk
    JOIN detail_stok_keluar dsk ON sk.id_keluar = dsk.id_keluar
    JOIN barang b ON dsk.id_barang = b.id_barang
    LEFT JOIN users u ON sk.id_user = u.id_user
    WHERE (
        b.nama_barang LIKE ?
        OR b.kode_barang LIKE ?
        OR u.nama_lengkap LIKE ?
        OR sk.keterangan LIKE ?
        OR CAST(sk.id_keluar AS CHAR) LIKE ?
    )
    $filter_keluar
    ORDER BY sk.tanggal_keluar DESC, sk.id_keluar DESC
";

$stmt_keluar = mysqli_prepare($conn, $sql_keluar);
mysqli_stmt_bind_param(
    $stmt_keluar,
    "sssss",
    $cari_barang,
    $cari_barang,
    $cari_barang,
    $cari_barang,
    $cari_barang
);

mysqli_stmt_execute($stmt_keluar);
$result_keluar = mysqli_stmt_get_result($stmt_keluar);
?>

<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Laporan | Crave & Co.</title>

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
.content-card { background:white; border-radius:13px; border:1px solid #edf0ed; box-shadow:0 3px 10px rgba(0,0,0,.025); overflow:hidden; margin-bottom:25px; }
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
.stock-badge { background:#e8f5ec; color:#198754; padding:5px 9px; border-radius:20px; font-size:10px; }
.stock-low { background:#fff0e0; color:#c07819; }
.empty { text-align:center; color:#89938d; padding:35px; }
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
        <a href="../stok_masuk/index.php"><span>↓</span>Stok Masuk</a>
        <a href="../stok_keluar/index.php"><span>↑</span>Stok Keluar</a>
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
            <h2>Laporan</h2>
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
        <h3>Laporan Persediaan dan Transaksi</h3>
        <p>Pantau kondisi persediaan serta riwayat barang masuk dan barang keluar Crave & Co.</p>
    </section>

    <section class="stats">
        <div class="stat-card">
            <div class="stat-top">
                <small>Total Jenis Barang</small>
                <div class="stat-icon">▣</div>
            </div>
            <h3><?= number_format($total_jenis); ?></h3>
        </div>

        <div class="stat-card">
            <div class="stat-top">
                <small>Total Stok Tersedia</small>
                <div class="stat-icon">▤</div>
            </div>
            <h3><?= number_format($total_stok); ?></h3>
        </div>

        <div class="stat-card">
            <div class="stat-top">
                <small>Total Barang Masuk</small>
                <div class="stat-icon">↓</div>
            </div>
            <h3><?= number_format($total_masuk); ?></h3>
        </div>
    </section>

    <section class="stats">
        <div class="stat-card">
            <div class="stat-top">
                <small>Total Barang Keluar</small>
                <div class="stat-icon">↑</div>
            </div>
            <h3><?= number_format($total_keluar); ?></h3>
        </div>
    </section>

    <section class="content-card">

        <div class="content-header">
            <div>
                <h3>Filter Periode Laporan</h3>
                <p>Pilih rentang tanggal untuk melihat laporan transaksi.</p>
            </div>
        </div>

        <form method="GET" class="toolbar">
            <div class="search-box">
                <input
                    type="text"
                    name="cari"
                    placeholder="Cari barang, kode, petugas, atau transaksi..."
                    value="<?= e($keyword); ?>"
                >
            </div>

            <div class="filter-group">
                <input type="date" name="tanggal_awal" value="<?= e($tanggal_awal); ?>">
                <input type="date" name="tanggal_akhir" value="<?= e($tanggal_akhir); ?>">
                <button type="submit" class="btn btn-primary">Filter</button>
                <a href="index.php" class="btn btn-detail">Reset</a>
            </div>
        </form>

    </section>

    <section class="content-card">

        <div class="content-header">
            <div>
                <h3>Laporan Persediaan Barang</h3>
                <p>Informasi seluruh barang dan jumlah stok yang tersedia saat ini.</p>
            </div>

            <button onclick="cetakLaporan('persediaan')" class="btn btn-primary">
                Cetak Laporan
            </button>
        </div>

        <div class="toolbar">
            <div class="total-info">
                Menampilkan <?= mysqli_num_rows($result_barang); ?> barang
            </div>
        </div>

        <div class="table-wrap" id="tabel-persediaan">
            <table>
                <thead>
                    <tr>
                        <th>No.</th>
                        <th>Kode Barang</th>
                        <th>Nama Barang</th>
                        <th>Kategori</th>
                        <th>Harga Beli</th>
                        <th>Harga Jual</th>
                        <th>Stok</th>
                        <th>Status Stok</th>
                    </tr>
                </thead>

                <tbody>
                    <?php if (mysqli_num_rows($result_barang) > 0): ?>
                        <?php $no = 1; ?>
                        <?php while ($row = mysqli_fetch_assoc($result_barang)): ?>
                            <tr>
                                <td><?= $no++; ?></td>
                                <td><?= e($row['kode_barang']); ?></td>
                                <td>
                                    <div class="transaction-code">
                                        <?= e($row['nama_barang']); ?>
                                    </div>
                                </td>
                                <td><?= e($row['nama_kategori'] ?: '-'); ?></td>
                                <td>Rp <?= number_format($row['harga_beli'], 0, ',', '.'); ?></td>
                                <td>Rp <?= number_format($row['harga_jual'], 0, ',', '.'); ?></td>
                                <td><?= number_format($row['stok']); ?> <?= e($row['satuan']); ?></td>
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
                            <td colspan="8" class="empty">Data barang tidak ditemukan.</td>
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

            <button onclick="cetakLaporan('masuk')" class="btn btn-primary">
                Cetak Laporan
            </button>
        </div>

        <div class="toolbar">
            <div class="total-info">
                Menampilkan <?= mysqli_num_rows($result_masuk); ?> transaksi detail
            </div>
        </div>

        <div class="table-wrap" id="tabel-masuk">
            <table>
                <thead>
                    <tr>
                        <th>No.</th>
                        <th>Nomor Transaksi</th>
                        <th>Tanggal Masuk</th>
                        <th>Kode Barang</th>
                        <th>Nama Barang</th>
                        <th>Jumlah</th>
                        <th>Harga Beli</th>
                        <th>Kedaluwarsa</th>
                        <th>Petugas</th>
                    </tr>
                </thead>

                <tbody>
                    <?php if (mysqli_num_rows($result_masuk) > 0): ?>
                        <?php $no = 1; ?>
                        <?php while ($row = mysqli_fetch_assoc($result_masuk)): ?>
                            <tr>
                                <td><?= $no++; ?></td>
                                <td>
                                    <div class="transaction-code">
                                        <?= 'SM-' . str_pad($row['id_masuk'], 5, '0', STR_PAD_LEFT); ?>
                                    </div>
                                </td>
                                <td><?= date('d-m-Y', strtotime($row['tanggal_masuk'])); ?></td>
                                <td><?= e($row['kode_barang']); ?></td>
                                <td><?= e($row['nama_barang']); ?></td>
                                <td><span class="stock-badge"><?= number_format($row['jumlah']); ?></span></td>
                                <td>Rp <?= number_format($row['harga_beli'], 0, ',', '.'); ?></td>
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
                            <td colspan="9" class="empty">Belum ada data stok masuk.</td>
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

            <button onclick="cetakLaporan('keluar')" class="btn btn-primary">
                Cetak Laporan
            </button>
        </div>

        <div class="toolbar">
            <div class="total-info">
                Menampilkan <?= mysqli_num_rows($result_keluar); ?> transaksi detail
            </div>
        </div>

        <div class="table-wrap" id="tabel-keluar">
            <table>
                <thead>
                    <tr>
                        <th>No.</th>
                        <th>Nomor Transaksi</th>
                        <th>Tanggal Keluar</th>
                        <th>Kode Barang</th>
                        <th>Nama Barang</th>
                        <th>Jumlah</th>
                        <th>Petugas</th>
                        <th>Keterangan</th>
                    </tr>
                </thead>

                <tbody>
                    <?php if (mysqli_num_rows($result_keluar) > 0): ?>
                        <?php $no = 1; ?>
                        <?php while ($row = mysqli_fetch_assoc($result_keluar)): ?>
                            <tr>
                                <td><?= $no++; ?></td>
                                <td>
                                    <div class="transaction-code">
                                        <?= 'SK-' . str_pad($row['id_keluar'], 5, '0', STR_PAD_LEFT); ?>
                                    </div>
                                </td>
                                <td><?= date('d-m-Y', strtotime($row['tanggal_keluar'])); ?></td>
                                <td><?= e($row['kode_barang']); ?></td>
                                <td><?= e($row['nama_barang']); ?></td>
                                <td><span class="stock-badge stock-low"><?= number_format($row['jumlah']); ?></span></td>
                                <td><?= e($row['nama_lengkap'] ?: '-'); ?></td>
                                <td><?= e($row['keterangan'] ?: '-'); ?></td>
                            </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="8" class="empty">Belum ada data stok keluar.</td>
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
function cetakLaporan(jenis) {
    const tabel = document.getElementById('tabel-' + jenis);

    const judul = {
        persediaan: 'Laporan Persediaan Barang',
        masuk: 'Laporan Stok Masuk',
        keluar: 'Laporan Stok Keluar'
    };

    const periodeAwal = <?= json_encode($tanggal_awal); ?>;
    const periodeAkhir = <?= json_encode($tanggal_akhir); ?>;

    const periode = (periodeAwal || periodeAkhir)
        ? `Periode: ${periodeAwal || 'Awal'} sampai ${periodeAkhir || 'Sekarang'}`
        : 'Periode: Seluruh Data';

    const jendela = window.open('', '', 'width=1100,height=700');

    jendela.document.write(`
        <!DOCTYPE html>
        <html>
        <head>
            <title>${judul[jenis]}</title>
            <style>
                body { font-family: Arial, sans-serif; padding: 25px; color: #26352d; }
                h2 { text-align: center; margin-bottom: 8px; }
                p { text-align: center; font-size: 12px; margin-bottom: 25px; }
                table { width: 100%; border-collapse: collapse; }
                th, td { border: 1px solid #ccc; padding: 9px; font-size: 11px; text-align: left; }
                th { background: #e8f5ec; }
                @media print {
                    body { padding: 0; }
                }
            </style>
        </head>
        <body>
            <h2>Crave & Co.</h2>
            <p>${judul[jenis]}<br>${periode}</p>
            ${tabel.innerHTML}
            <script>
                window.onload = function() {
                    window.print();
                };
            <\/script>
        </body>
        </html>
    `);

    jendela.document.close();
}
</script>

</body>
</html>
