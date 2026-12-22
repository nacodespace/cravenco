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

$jenis = $_GET['jenis'] ?? '';

$tanggal_awal = $_GET['tanggal_awal'] ?? '';
$tanggal_akhir = $_GET['tanggal_akhir'] ?? '';

if (!in_array($jenis, ['persediaan', 'masuk', 'keluar'])) {
    die("Jenis laporan tidak valid.");
}

$filter = "";

if ($jenis !== 'persediaan' && !empty($tanggal_awal) && !empty($tanggal_akhir)) {
    $awal = mysqli_real_escape_string($conn, $tanggal_awal);
    $akhir = mysqli_real_escape_string($conn, $tanggal_akhir);

    if ($jenis === 'masuk') {
        $filter = " WHERE sm.tanggal_masuk BETWEEN '$awal' AND '$akhir' ";
    } else {
        $filter = " WHERE sk.tanggal_keluar BETWEEN '$awal' AND '$akhir' ";
    }
}

if ($jenis === 'persediaan') {

    $judul = "LAPORAN PERSEDIAAN BARANG";

    $query = mysqli_query($conn, "
        SELECT b.kode_barang, b.nama_barang,
               k.nama_kategori, b.stok, b.satuan,
               b.harga_beli, b.harga_jual, b.stok_minimum
        FROM barang b
        LEFT JOIN kategori k ON b.id_kategori = k.id_kategori
        ORDER BY b.nama_barang ASC
    ");

} elseif ($jenis === 'masuk') {

    $judul = "LAPORAN STOK MASUK";

    $query = mysqli_query($conn, "
        SELECT sm.tanggal_masuk, b.kode_barang,
               b.nama_barang, d.jumlah, d.harga_beli,
               d.tanggal_kedaluwarsa, u.nama_lengkap
        FROM stok_masuk sm
        LEFT JOIN detail_stok_masuk d ON sm.id_masuk = d.id_masuk
        LEFT JOIN barang b ON d.id_barang = b.id_barang
        LEFT JOIN users u ON sm.id_user = u.id_user
        $filter
        ORDER BY sm.tanggal_masuk DESC, sm.id_masuk DESC
    ");

} else {

    $judul = "LAPORAN STOK KELUAR";

    $query = mysqli_query($conn, "
        SELECT sk.tanggal_keluar, b.kode_barang,
               b.nama_barang, d.jumlah,
               sk.keterangan, u.nama_lengkap
        FROM stok_keluar sk
        LEFT JOIN detail_stok_keluar d ON sk.id_keluar = d.id_keluar
        LEFT JOIN barang b ON d.id_barang = b.id_barang
        LEFT JOIN users u ON sk.id_user = u.id_user
        $filter
        ORDER BY sk.tanggal_keluar DESC, sk.id_keluar DESC
    ");
}

if (!$query) {
    die("Gagal mengambil data laporan: " . e(mysqli_error($conn)));
}

$total_data = mysqli_num_rows($query);
?>

<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?= e($judul); ?> | Crave & Co.</title>

<style>
* {
    margin: 0;
    padding: 0;
    box-sizing: border-box;
    font-family: Arial, sans-serif;
}

body {
    background: #f5f7f6;
    color: #26352d;
    padding: 35px;
}

.container {
    max-width: 1100px;
    margin: auto;
    background: white;
    padding: 35px;
    border-radius: 10px;
}

.header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    border-bottom: 2px solid #198754;
    padding-bottom: 20px;
    margin-bottom: 25px;
}

.brand {
    display: flex;
    align-items: center;
    gap: 13px;
}

.brand-icon {
    width: 48px;
    height: 48px;
    border-radius: 12px;
    background: #198754;
    color: white;
    display: flex;
    justify-content: center;
    align-items: center;
    font-size: 24px;
}

.brand h2 {
    color: #123d2c;
    font-size: 21px;
}

.brand p {
    color: #89938d;
    font-size: 12px;
    margin-top: 4px;
}

.header-right {
    text-align: right;
    font-size: 12px;
    color: #89938d;
}

h3.judul {
    text-align: center;
    color: #20372b;
    font-size: 19px;
    margin: 25px 0 10px;
}

.periode {
    text-align: center;
    font-size: 12px;
    color: #89938d;
    margin-bottom: 25px;
}

.info {
    font-size: 12px;
    color: #52645a;
    margin-bottom: 12px;
}

.table-wrap {
    overflow-x: auto;
}

table {
    width: 100%;
    border-collapse: collapse;
}

th {
    background: #e8f5ec;
    color: #176b45;
    font-size: 11px;
    text-align: left;
    padding: 12px;
    border: 1px solid #dce8df;
}

td {
    font-size: 11px;
    padding: 11px 12px;
    border: 1px solid #e5eae6;
}

tbody tr:nth-child(even) {
    background: #f8faf8;
}

.footer {
    margin-top: 40px;
    display: flex;
    justify-content: space-between;
    align-items: flex-end;
    font-size: 11px;
    color: #89938d;
}

.signature {
    text-align: center;
    width: 180px;
}

.signature p {
    margin-bottom: 65px;
}

.actions {
    display: flex;
    justify-content: center;
    gap: 10px;
    margin-bottom: 20px;
}

.btn {
    border: none;
    padding: 10px 16px;
    border-radius: 7px;
    cursor: pointer;
    text-decoration: none;
    font-size: 12px;
    font-weight: bold;
}

.btn-print {
    background: #198754;
    color: white;
}

.btn-back {
    background: #edf1ee;
    color: #52645a;
}

@media print {
    body {
        background: white;
        padding: 0;
    }

    .container {
        max-width: none;
        padding: 0;
    }

    .actions {
        display: none;
    }

    @page {
        size: A4 landscape;
        margin: 15mm;
    }
}
</style>
</head>

<body>

<div class="actions">
    <button onclick="window.print()" class="btn btn-print">
        Cetak Laporan
    </button>

    <a href="index.php" class="btn btn-back">
        Kembali
    </a>
</div>

<div class="container">

    <div class="header">
        <div class="brand">
            <div class="brand-icon">❄</div>
            <div>
                <h2>Crave & Co.</h2>
                <p>Inventory Management System</p>
            </div>
        </div>

        <div class="header-right">
            <p>Dokumen Laporan</p>
            <p><?= date('d-m-Y'); ?></p>
        </div>
    </div>

    <h3 class="judul"><?= e($judul); ?></h3>

    <div class="periode">
        <?php if ($jenis === 'persediaan'): ?>
            Data persediaan barang saat ini
        <?php elseif (!empty($tanggal_awal) && !empty($tanggal_akhir)): ?>
            Periode:
            <?= date('d-m-Y', strtotime($tanggal_awal)); ?>
            sampai
            <?= date('d-m-Y', strtotime($tanggal_akhir)); ?>
        <?php else: ?>
            Seluruh periode transaksi
        <?php endif; ?>
    </div>

    <p class="info">
        Jumlah data: <strong><?= number_format($total_data); ?></strong>
    </p>

    <div class="table-wrap">
        <table>
            <thead>
                <?php if ($jenis === 'persediaan'): ?>
                    <tr>
                        <th>No</th>
                        <th>Kode Barang</th>
                        <th>Nama Barang</th>
                        <th>Kategori</th>
                        <th>Stok</th>
                        <th>Satuan</th>
                        <th>Harga Beli</th>
                        <th>Harga Jual</th>
                        <th>Stok Minimum</th>
                        <th>Status</th>
                    </tr>

                <?php elseif ($jenis === 'masuk'): ?>
                    <tr>
                        <th>No</th>
                        <th>Tanggal Masuk</th>
                        <th>Kode Barang</th>
                        <th>Nama Barang</th>
                        <th>Jumlah</th>
                        <th>Harga Beli</th>
                        <th>Kedaluwarsa</th>
                        <th>Petugas</th>
                    </tr>

                <?php else: ?>
                    <tr>
                        <th>No</th>
                        <th>Tanggal Keluar</th>
                        <th>Kode Barang</th>
                        <th>Nama Barang</th>
                        <th>Jumlah</th>
                        <th>Keterangan</th>
                        <th>Petugas</th>
                    </tr>
                <?php endif; ?>
            </thead>

            <tbody>
                <?php if ($total_data > 0): ?>
                    <?php $no = 1; ?>

                    <?php while ($row = mysqli_fetch_assoc($query)): ?>
                        <tr>
                            <td><?= $no++; ?></td>

                            <?php if ($jenis === 'persediaan'): ?>

                                <td><?= e($row['kode_barang']); ?></td>
                                <td><?= e($row['nama_barang']); ?></td>
                                <td><?= e($row['nama_kategori'] ?: '-'); ?></td>
                                <td><?= number_format($row['stok']); ?></td>
                                <td><?= e($row['satuan']); ?></td>
                                <td>Rp <?= number_format($row['harga_beli'], 0, ',', '.'); ?></td>
                                <td>Rp <?= number_format($row['harga_jual'], 0, ',', '.'); ?></td>
                                <td><?= number_format($row['stok_minimum']); ?></td>
                                <td>
                                    <?= $row['stok'] <= $row['stok_minimum']
                                        ? 'Stok Menipis'
                                        : 'Tersedia'; ?>
                                </td>

                            <?php elseif ($jenis === 'masuk'): ?>

                                <td><?= date('d-m-Y', strtotime($row['tanggal_masuk'])); ?></td>
                                <td><?= e($row['kode_barang'] ?: '-'); ?></td>
                                <td><?= e($row['nama_barang'] ?: '-'); ?></td>
                                <td><?= number_format($row['jumlah'] ?? 0); ?></td>
                                <td>Rp <?= number_format($row['harga_beli'] ?? 0, 0, ',', '.'); ?></td>
                                <td>
                                    <?= !empty($row['tanggal_kedaluwarsa'])
                                        ? date('d-m-Y', strtotime($row['tanggal_kedaluwarsa']))
                                        : '-'; ?>
                                </td>
                                <td><?= e($row['nama_lengkap'] ?: '-'); ?></td>

                            <?php else: ?>

                                <td><?= date('d-m-Y', strtotime($row['tanggal_keluar'])); ?></td>
                                <td><?= e($row['kode_barang'] ?: '-'); ?></td>
                                <td><?= e($row['nama_barang'] ?: '-'); ?></td>
                                <td><?= number_format($row['jumlah'] ?? 0); ?></td>
                                <td><?= e($row['keterangan'] ?: '-'); ?></td>
                                <td><?= e($row['nama_lengkap'] ?: '-'); ?></td>

                            <?php endif; ?>
                        </tr>
                    <?php endwhile; ?>

                <?php else: ?>
                    <tr>
                        <td colspan="<?= $jenis === 'persediaan' ? 10 : ($jenis === 'masuk' ? 8 : 7); ?>"
                            style="text-align:center;padding:25px;">
                            Tidak ada data laporan.
                        </td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>

    <div class="footer">
        <div>
            <p>Crave & Co. · Inventory Management System</p>
            <p>Dokumen dibuat pada <?= date('d-m-Y H:i'); ?></p>
        </div>

        <div class="signature">
            <p>Mengetahui,</p>
            <strong>( ................................ )</strong>
        </div>
    </div>

</div>

</body>
</html>
