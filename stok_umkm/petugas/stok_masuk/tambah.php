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

$barang_result = mysqli_query($conn, "
    SELECT id_barang, kode_barang, nama_barang, satuan
    FROM barang
    ORDER BY nama_barang ASC
");

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id_barang = (int)($_POST['id_barang'] ?? 0);
    $jumlah = (int)($_POST['jumlah'] ?? 0);
    $harga_beli = (float)($_POST['harga_beli'] ?? 0);
    $tanggal_kedaluwarsa = trim($_POST['tanggal_kedaluwarsa'] ?? '');
    $keterangan = trim($_POST['keterangan'] ?? '');

    if ($id_barang <= 0 || $jumlah <= 0 || $harga_beli < 0) {
        $error = 'Barang, jumlah, dan harga beli harus diisi dengan benar.';
    } else {
        mysqli_begin_transaction($conn);

        try {
            // Pastikan barang tersedia dan kunci baris selama transaksi
            $stmt_barang = mysqli_prepare($conn, "
                SELECT id_barang
                FROM barang
                WHERE id_barang = ?
                FOR UPDATE
            ");
            mysqli_stmt_bind_param($stmt_barang, "i", $id_barang);
            mysqli_stmt_execute($stmt_barang);
            $barang = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt_barang));

            if (!$barang) {
                throw new Exception("Barang tidak ditemukan.");
            }

            // Simpan transaksi utama
            $stmt_masuk = mysqli_prepare($conn, "
                INSERT INTO stok_masuk (id_user, tanggal_masuk, keterangan)
                VALUES (?, NOW(), ?)
            ");

            $id_user = (int)$_SESSION['id_user'];
            mysqli_stmt_bind_param($stmt_masuk, "is", $id_user, $keterangan);

            if (!mysqli_stmt_execute($stmt_masuk)) {
                throw new Exception("Gagal menyimpan transaksi stok masuk.");
            }

            $id_masuk = mysqli_insert_id($conn);

            // Simpan detail transaksi
            $stmt_detail = mysqli_prepare($conn, "
                INSERT INTO detail_stok_masuk
                (id_masuk, id_barang, jumlah, harga_beli, tanggal_kedaluwarsa)
                VALUES (?, ?, ?, ?, ?)
            ");

            $tanggal_exp = ($tanggal_kedaluwarsa !== '')
                ? $tanggal_kedaluwarsa
                : null;

            mysqli_stmt_bind_param(
                $stmt_detail,
                "iiids",
                $id_masuk,
                $id_barang,
                $jumlah,
                $harga_beli,
                $tanggal_exp
            );

            if (!mysqli_stmt_execute($stmt_detail)) {
                throw new Exception("Gagal menyimpan detail stok masuk.");
            }

            // Tambahkan stok barang
            $stmt_update = mysqli_prepare($conn, "
                UPDATE barang
                SET stok = stok + ?
                WHERE id_barang = ?
            ");
            mysqli_stmt_bind_param($stmt_update, "ii", $jumlah, $id_barang);

            if (!mysqli_stmt_execute($stmt_update)) {
                throw new Exception("Gagal memperbarui stok barang.");
            }

            mysqli_commit($conn);

            $_SESSION['pesan'] = 'Transaksi stok masuk berhasil disimpan dan stok barang telah diperbarui.';
            $_SESSION['jenis_pesan'] = 'success';

            header("Location: index.php");
            exit;

        } catch (Throwable $e) {
            mysqli_rollback($conn);
            $error = $e->getMessage();
        }
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Tambah Stok Masuk | Crave & Co.</title>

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
.content-card { background:white; border-radius:13px; border:1px solid #edf0ed; box-shadow:0 3px 10px rgba(0,0,0,.025); overflow:hidden; }
.content-header { padding:22px 23px; border-bottom:1px solid #f0f2f0; }
.content-header h3 { font-size:16px; margin-bottom:5px; }
.content-header p { font-size:12px; color:#89938d; }
.form-body { padding:23px; }
.form-group { margin-bottom:19px; }
.form-group label { display:block; font-size:12px; font-weight:600; color:#52645a; margin-bottom:8px; }
.form-group input,.form-group select,.form-group textarea { width:100%; padding:11px 13px; border:1px solid #e5eae6; border-radius:8px; outline:none; font-size:12px; color:#26352d; background:white; }
.form-group input:focus,.form-group select:focus,.form-group textarea:focus { border-color:#198754; }
.form-group textarea { resize:vertical; min-height:90px; }
.form-note { color:#89938d; font-size:11px; margin-top:6px; }
.form-actions { display:flex; gap:9px; margin-top:25px; }
.btn { display:inline-flex; align-items:center; justify-content:center; gap:7px; padding:10px 15px; border-radius:8px; text-decoration:none; font-size:12px; font-weight:600; border:none; cursor:pointer; }
.btn-primary { background:#198754; color:white; }
.btn-primary:hover { background:#146c43; }
.btn-back { background:#edf1ee; color:#52645a; }
.alert { padding:13px 16px; border-radius:8px; margin:20px 23px 0; font-size:12px; background:#fff0f0; color:#dc3545; }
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
            <div class="breadcrumb">Stok Masuk / <span>Tambah Transaksi</span></div>
            <h2>Tambah Stok Masuk</h2>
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
            <h3>Form Penerimaan Barang</h3>
            <p>Isi informasi barang yang diterima untuk menambahkan stok persediaan.</p>
        </div>

        <?php if ($error !== ''): ?>
            <div class="alert"><?= e($error); ?></div>
        <?php endif; ?>

        <form method="POST" class="form-body">

            <div class="form-group">
                <label>Nama Barang <span style="color:red;">*</span></label>
                <select name="id_barang" required>
                    <option value="">-- Pilih Barang --</option>
                    <?php while ($barang = mysqli_fetch_assoc($barang_result)): ?>
                        <option
                            value="<?= (int)$barang['id_barang']; ?>"
                            <?= (isset($_POST['id_barang']) && (int)$_POST['id_barang'] === (int)$barang['id_barang']) ? 'selected' : ''; ?>
                        >
                            <?= e($barang['kode_barang']); ?> - <?= e($barang['nama_barang']); ?>
                        </option>
                    <?php endwhile; ?>
                </select>
            </div>

            <div class="form-group">
                <label>Jumlah Barang Masuk <span style="color:red;">*</span></label>
                <input
                    type="number"
                    name="jumlah"
                    min="1"
                    value="<?= e($_POST['jumlah'] ?? ''); ?>"
                    placeholder="Masukkan jumlah barang"
                    required
                >
            </div>

            <div class="form-group">
                <label>Harga Beli per Satuan <span style="color:red;">*</span></label>
                <input
                    type="number"
                    name="harga_beli"
                    min="0"
                    step="0.01"
                    value="<?= e($_POST['harga_beli'] ?? ''); ?>"
                    placeholder="Masukkan harga beli"
                    required
                >
            </div>

            <div class="form-group">
                <label>Tanggal Kedaluwarsa</label>
                <input
                    type="date"
                    name="tanggal_kedaluwarsa"
                    value="<?= e($_POST['tanggal_kedaluwarsa'] ?? ''); ?>"
                >
                <div class="form-note">
                    Kosongkan jika barang tidak memiliki tanggal kedaluwarsa.
                </div>
            </div>

            <div class="form-group">
                <label>Keterangan</label>
                <textarea
                    name="keterangan"
                    placeholder="Contoh: Pembelian stok tambahan dari supplier"
                ><?= e($_POST['keterangan'] ?? ''); ?></textarea>
            </div>

            <div class="form-actions">
                <button type="submit" class="btn btn-primary">Simpan Transaksi</button>
                <a href="index.php" class="btn btn-back">Kembali</a>
            </div>

        </form>

    </section>

    <div class="footer">
        © 2026 Crave & Co. · Inventory Management System
    </div>

</main>
</body>
</html>
