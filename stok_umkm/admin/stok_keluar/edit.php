<?php
session_start();
require_once "../../config/database.php";
require_once "../../config/permission.php";

if (!isset($_SESSION['id_user'])) {
    header("Location: ../../auth/login.php");
    exit;
}

requirePermission($conn, 'stok_keluar');

function e($value) {
    return htmlspecialchars($value ?? '', ENT_QUOTES, 'UTF-8');
}

$id = (int)($_GET['id'] ?? 0);

$stmt = mysqli_prepare($conn, "
    SELECT sk.id_keluar, sk.tanggal_keluar, sk.keterangan,
           d.id_barang, d.jumlah
    FROM stok_keluar sk
    INNER JOIN detail_stok_keluar d ON sk.id_keluar = d.id_keluar
    WHERE sk.id_keluar = ?
    LIMIT 1
");
mysqli_stmt_bind_param($stmt, "i", $id);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);
$data = mysqli_fetch_assoc($result);
mysqli_stmt_close($stmt);

if (!$data) {
    header("Location: index.php");
    exit;
}

$error = "";

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $tanggal_keluar = $_POST['tanggal_keluar'] ?? '';
    $id_barang_baru = (int)($_POST['id_barang'] ?? 0);
    $jumlah_baru = (int)($_POST['jumlah'] ?? 0);
    $keterangan = trim($_POST['keterangan'] ?? '');

    if (empty($tanggal_keluar) || $id_barang_baru <= 0 || $jumlah_baru <= 0) {
        $error = "Mohon lengkapi data dengan benar. Jumlah barang harus lebih dari 0.";
    } else {
        mysqli_begin_transaction($conn);

        try {
            $id_barang_lama = (int)$data['id_barang'];
            $jumlah_lama = (int)$data['jumlah'];

            // Kunci data barang berdasarkan urutan ID agar konsisten.
            $daftar_id = array_unique([$id_barang_lama, $id_barang_baru]);
            sort($daftar_id);

            $stok_barang = [];

            foreach ($daftar_id as $barang_id) {
                $stmt = mysqli_prepare($conn, "
                    SELECT stok
                    FROM barang
                    WHERE id_barang = ?
                    FOR UPDATE
                ");
                mysqli_stmt_bind_param($stmt, "i", $barang_id);
                mysqli_stmt_execute($stmt);
                $result = mysqli_stmt_get_result($stmt);
                $row_barang = mysqli_fetch_assoc($result);
                mysqli_stmt_close($stmt);

                if (!$row_barang) {
                    throw new Exception("Barang tidak ditemukan.");
                }

                $stok_barang[$barang_id] = (int)$row_barang['stok'];
            }

            if ($id_barang_lama === $id_barang_baru) {
                $stok_tersedia = $stok_barang[$id_barang_lama] + $jumlah_lama;

                if ($jumlah_baru > $stok_tersedia) {
                    throw new Exception("Stok tidak mencukupi. Stok yang dapat digunakan: " . $stok_tersedia);
                }

                $stok_akhir = $stok_tersedia - $jumlah_baru;

                $stmt = mysqli_prepare($conn, "
                    UPDATE barang SET stok = ? WHERE id_barang = ?
                ");
                mysqli_stmt_bind_param($stmt, "ii", $stok_akhir, $id_barang_lama);
                mysqli_stmt_execute($stmt);
                mysqli_stmt_close($stmt);

            } else {
                $stok_barang_lama = $stok_barang[$id_barang_lama] + $jumlah_lama;
                $stok_barang_baru = $stok_barang[$id_barang_baru];

                if ($stok_barang_baru < $jumlah_baru) {
                    throw new Exception("Stok barang pengganti tidak mencukupi. Stok tersedia: " . $stok_barang_baru);
                }

                $stmt = mysqli_prepare($conn, "
                    UPDATE barang SET stok = ? WHERE id_barang = ?
                ");
                mysqli_stmt_bind_param($stmt, "ii", $stok_barang_lama, $id_barang_lama);
                mysqli_stmt_execute($stmt);
                mysqli_stmt_close($stmt);

                $stok_akhir_baru = $stok_barang_baru - $jumlah_baru;

                $stmt = mysqli_prepare($conn, "
                    UPDATE barang SET stok = ? WHERE id_barang = ?
                ");
                mysqli_stmt_bind_param($stmt, "ii", $stok_akhir_baru, $id_barang_baru);
                mysqli_stmt_execute($stmt);
                mysqli_stmt_close($stmt);
            }

            $stmt = mysqli_prepare($conn, "
                UPDATE stok_keluar
                SET tanggal_keluar = ?, keterangan = ?
                WHERE id_keluar = ?
            ");
            mysqli_stmt_bind_param($stmt, "ssi", $tanggal_keluar, $keterangan, $id);
            mysqli_stmt_execute($stmt);
            mysqli_stmt_close($stmt);

            $stmt = mysqli_prepare($conn, "
                UPDATE detail_stok_keluar
                SET id_barang = ?, jumlah = ?
                WHERE id_keluar = ?
            ");
            mysqli_stmt_bind_param($stmt, "iii", $id_barang_baru, $jumlah_baru, $id);
            mysqli_stmt_execute($stmt);
            mysqli_stmt_close($stmt);

            mysqli_commit($conn);

            header("Location: index.php");
            exit;

        } catch (Throwable $e) {
            mysqli_rollback($conn);
            $error = "Gagal mengubah stok keluar: " . $e->getMessage();
        }
    }

    // Pertahankan isian form jika terjadi kesalahan.
    $data['tanggal_keluar'] = $tanggal_keluar;
    $data['id_barang'] = $id_barang_baru;
    $data['jumlah'] = $jumlah_baru;
    $data['keterangan'] = $keterangan;
}

$barang_query = mysqli_query($conn, "
    SELECT id_barang, kode_barang, nama_barang, stok, satuan
    FROM barang
    ORDER BY nama_barang ASC
");

$total_transaksi = mysqli_fetch_assoc(mysqli_query($conn, "
    SELECT COUNT(*) AS total FROM stok_keluar
"))['total'];

$total_barang = mysqli_fetch_assoc(mysqli_query($conn, "
    SELECT COALESCE(SUM(jumlah), 0) AS total FROM detail_stok_keluar
"))['total'];

$jenis_barang = mysqli_fetch_assoc(mysqli_query($conn, "
    SELECT COUNT(DISTINCT id_barang) AS total FROM detail_stok_keluar
"))['total'];
?>

<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Edit Stok Keluar | Crave & Co.</title>
<style>
* { margin: 0; padding: 0; box-sizing: border-box; font-family: 'Segoe UI', Arial, sans-serif; }
body { background: #f5f7f6; color: #26352d; }
.sidebar { position: fixed; width: 250px; height: 100vh; background: #123d2c; color: white; padding: 25px 18px; display: flex; flex-direction: column; }
.brand { display: flex; align-items: center; gap: 12px; padding: 5px 10px 30px; border-bottom: 1px solid rgba(255,255,255,.12); }
.brand-icon { width: 42px; height: 42px; border-radius: 12px; background: #198754; display: flex; align-items: center; justify-content: center; font-size: 21px; }
.brand h3 { font-size: 16px; letter-spacing: .2px; }
.brand p { color: #b4c9bd; font-size: 11px; margin-top: 4px; }
.menu-title { color: #8fa99a; font-size: 10px; font-weight: 700; letter-spacing: 1.2px; margin: 27px 10px 12px; }
.menu a { display: flex; align-items: center; gap: 13px; padding: 12px 14px; margin-bottom: 5px; color: #c7d7ce; text-decoration: none; font-size: 13px; border-radius: 8px; transition: .2s; }
.menu a:hover, .menu a.active { background: #198754; color: white; }
.menu a span { width: 20px; text-align: center; font-size: 16px; }
.sidebar-footer { margin-top: auto; padding: 15px 10px 0; border-top: 1px solid rgba(255,255,255,.12); }
.sidebar-footer a { color: #e2eee6; text-decoration: none; font-size: 13px; }
.main { margin-left: 250px; padding: 28px 35px; }
.topbar { display: flex; justify-content: space-between; align-items: center; margin-bottom: 30px; gap: 15px; }
.breadcrumb { color: #8b9690; font-size: 12px; margin-bottom: 7px; }
.breadcrumb span { color: #198754; }
.topbar h2 { font-size: 23px; color: #20372b; }
.user-info { display: flex; align-items: center; gap: 11px; background: white; padding: 9px 15px; border-radius: 10px; border: 1px solid #edf0ed; }
.avatar { width: 37px; height: 37px; border-radius: 50%; background: #e3f3e8; color: #198754; display: flex; align-items: center; justify-content: center; font-weight: bold; }
.user-info strong { display: block; font-size: 12px; }
.user-info small { color: #89938d; font-size: 11px; }
.welcome { background: linear-gradient(110deg, #176b45, #26965d); color: white; padding: 23px 27px; border-radius: 13px; margin-bottom: 25px; }
.welcome h3 { font-size: 18px; margin-bottom: 7px; }
.welcome p { color: #e0f0e6; font-size: 13px; }
.stats { display: grid; grid-template-columns: repeat(3, 1fr); gap: 17px; margin-bottom: 25px; }
.stat-card { background: white; padding: 19px; border-radius: 12px; border: 1px solid #edf0ed; box-shadow: 0 3px 10px rgba(0,0,0,.025); }
.stat-top { display: flex; justify-content: space-between; align-items: center; margin-bottom: 17px; }
.stat-icon { width: 39px; height: 39px; border-radius: 10px; background: #e8f5ec; color: #198754; display: flex; justify-content: center; align-items: center; font-size: 18px; }
.stat-card small { color: #89938d; font-size: 12px; }
.stat-card h3 { font-size: 25px; margin-top: 5px; color: #20372b; }
.content-card { background: white; border-radius: 13px; border: 1px solid #edf0ed; box-shadow: 0 3px 10px rgba(0,0,0,.025); overflow: hidden; }
.content-header { padding: 22px 23px; display: flex; justify-content: space-between; align-items: center; gap: 15px; }
.content-header h3 { font-size: 16px; margin-bottom: 5px; }
.content-header p { font-size: 12px; color: #89938d; }
.btn { display: inline-flex; align-items: center; justify-content: center; gap: 7px; padding: 10px 15px; border-radius: 8px; text-decoration: none; font-size: 12px; font-weight: 600; border: none; cursor: pointer; }
.btn-primary { background: #198754; color: white; }
.btn-primary:hover { background: #146c43; }
.btn-edit { background: #fff4df; color: #b7791f; }
.btn-delete { background: #fff0f0; color: #dc3545; }
.btn-back { background: #edf1ee; color: #52645a; }
.footer { text-align: center; color: #a0aaa3; font-size: 11px; margin-top: 25px; }
.form-body { padding: 5px 23px 23px; }
.form-grid { display: grid; grid-template-columns: repeat(2, 1fr); gap: 20px; }
.form-group { display: flex; flex-direction: column; gap: 8px; }
.form-group.full { grid-column: 1 / -1; }
.form-group label { font-size: 12px; font-weight: 600; color: #294536; }
.form-group input, .form-group select, .form-group textarea { width: 100%; padding: 11px 13px; border: 1px solid #e5eae6; border-radius: 8px; outline: none; font-size: 12px; color: #26352d; background: white; }
.form-group input:focus, .form-group select:focus, .form-group textarea:focus { border-color: #198754; }
.form-group textarea { resize: vertical; min-height: 90px; }
.form-group small { font-size: 11px; color: #89938d; }
.form-actions { display: flex; justify-content: flex-end; gap: 10px; margin-top: 25px; padding-top: 20px; border-top: 1px solid #f0f2f0; }
.alert { margin: 0 23px 20px; padding: 12px 15px; border-radius: 8px; background: #fff0f0; color: #dc3545; font-size: 12px; }
@media(max-width: 1100px) { .stats { grid-template-columns: repeat(2, 1fr); } }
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
    .form-grid { grid-template-columns: 1fr; }
    .form-group.full { grid-column: auto; }
    .form-actions { flex-direction: column-reverse; }
    .form-actions .btn { width: 100%; }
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
        <a href="index.php" class="active"><span>↑</span>Stok Keluar</a>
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
            <p class="breadcrumb">Dashboard / Stok Keluar / <span>Edit Stok Keluar</span></p>
            <h2>Edit Stok Keluar</h2>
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
        <h3>Edit Data Stok Keluar</h3>
        <p>Perbarui informasi transaksi barang keluar Crave & Co.</p>
    </div>

    <div class="stats">
        <div class="stat-card">
            <div class="stat-top">
                <small>Total Transaksi</small>
                <div class="stat-icon">↑</div>
            </div>
            <h3><?= number_format($total_transaksi); ?></h3>
        </div>

        <div class="stat-card">
            <div class="stat-top">
                <small>Total Barang Keluar</small>
                <div class="stat-icon">📦</div>
            </div>
            <h3><?= number_format($total_barang); ?></h3>
        </div>

        <div class="stat-card">
            <div class="stat-top">
                <small>Jenis Barang</small>
                <div class="stat-icon">▣</div>
            </div>
            <h3><?= number_format($jenis_barang); ?></h3>
        </div>
    </div>

    <section class="content-card">
        <div class="content-header">
            <div>
                <h3>Form Edit Stok Keluar</h3>
                <p>Ubah informasi transaksi barang keluar yang dipilih.</p>
            </div>
            <a href="index.php" class="btn btn-back">← Kembali</a>
        </div>

        <?php if ($error): ?>
            <div class="alert"><?= e($error); ?></div>
        <?php endif; ?>

        <div class="form-body">
            <form method="POST">
                <div class="form-grid">

                    <div class="form-group">
                        <label for="tanggal_keluar">Tanggal Keluar</label>
                        <input
                            type="date"
                            id="tanggal_keluar"
                            name="tanggal_keluar"
                            value="<?= e($data['tanggal_keluar']); ?>"
                            required
                        >
                    </div>

                    <div class="form-group">
                        <label for="id_barang">Pilih Barang</label>
                        <select id="id_barang" name="id_barang" required>
                            <option value="">-- Pilih Barang --</option>
                            <?php while ($row = mysqli_fetch_assoc($barang_query)): ?>
                                <option
                                    value="<?= $row['id_barang']; ?>"
                                    <?= ((int)$data['id_barang'] === (int)$row['id_barang']) ? 'selected' : ''; ?>
                                >
                                    <?= e($row['kode_barang']); ?> - <?= e($row['nama_barang']); ?>
                                    (Stok: <?= number_format($row['stok']); ?> <?= e($row['satuan']); ?>)
                                </option>
                            <?php endwhile; ?>
                        </select>
                    </div>

                    <div class="form-group">
                        <label for="jumlah">Jumlah Barang Keluar</label>
                        <input
                            type="number"
                            id="jumlah"
                            name="jumlah"
                            min="1"
                            value="<?= e($data['jumlah']); ?>"
                            required
                        >
                        <small>Jumlah tidak boleh melebihi stok yang tersedia setelah penyesuaian transaksi lama.</small>
                    </div>

                    <div class="form-group full">
                        <label for="keterangan">Keterangan</label>
                        <textarea
                            id="keterangan"
                            name="keterangan"
                            placeholder="Masukkan keterangan transaksi"
                        ><?= e($data['keterangan']); ?></textarea>
                    </div>

                </div>

                <div class="form-actions">
                    <a href="index.php" class="btn btn-back">Batal</a>
                    <button type="submit" class="btn btn-primary">Simpan Perubahan</button>
                </div>
            </form>
        </div>
    </section>

    <div class="footer">
        © 2026 Crave & Co. · Inventory Management System
    </div>
</main>

</body>
</html>
