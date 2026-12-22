<?php
session_start();
require_once "../../config/database.php";
require_once "../../config/permission.php";

if (!isset($_SESSION['id_user'])) {
    header("Location: ../../auth/login.php");
    exit;
}

requirePermission($conn, 'laporan');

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

    $nama_file = "laporan_persediaan_" . date('Ymd') . ".csv";

    $query = mysqli_query($conn, "
        SELECT b.kode_barang, b.nama_barang,
               k.nama_kategori, b.stok, b.satuan,
               b.harga_beli, b.harga_jual, b.stok_minimum
        FROM barang b
        LEFT JOIN kategori k ON b.id_kategori = k.id_kategori
        ORDER BY b.nama_barang ASC
    ");

} elseif ($jenis === 'masuk') {

    $nama_file = "laporan_stok_masuk_" . date('Ymd') . ".csv";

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

    $nama_file = "laporan_stok_keluar_" . date('Ymd') . ".csv";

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
    die("Gagal mengambil data laporan: " . mysqli_error($conn));
}

header("Content-Type: text/csv; charset=UTF-8");
header("Content-Disposition: attachment; filename=\"$nama_file\"");
header("Pragma: no-cache");
header("Expires: 0");

$output = fopen("php://output", "w");

// BOM agar karakter UTF-8 terbaca dengan baik di Excel.
fprintf($output, chr(0xEF) . chr(0xBB) . chr(0xBF));

// Judul laporan.
if ($jenis === 'persediaan') {

    fputcsv($output, [
        'LAPORAN PERSEDIAAN BARANG CRAVE & CO.'
    ], ';');

    fputcsv($output, [
        'No',
        'Kode Barang',
        'Nama Barang',
        'Kategori',
        'Stok',
        'Satuan',
        'Harga Beli',
        'Harga Jual',
        'Stok Minimum',
        'Status'
    ], ';');

} elseif ($jenis === 'masuk') {

    fputcsv($output, [
        'LAPORAN STOK MASUK CRAVE & CO.'
    ], ';');

    fputcsv($output, [
        'No',
        'Tanggal Masuk',
        'Kode Barang',
        'Nama Barang',
        'Jumlah',
        'Harga Beli',
        'Tanggal Kedaluwarsa',
        'Petugas'
    ], ';');

} else {

    fputcsv($output, [
        'LAPORAN STOK KELUAR CRAVE & CO.'
    ], ';');

    fputcsv($output, [
        'No',
        'Tanggal Keluar',
        'Kode Barang',
        'Nama Barang',
        'Jumlah',
        'Keterangan',
        'Petugas'
    ], ';');
}

$no = 1;

while ($row = mysqli_fetch_assoc($query)) {

    if ($jenis === 'persediaan') {

        $status = $row['stok'] <= $row['stok_minimum']
            ? 'Stok Menipis'
            : 'Tersedia';

        fputcsv($output, [
            $no++,
            $row['kode_barang'],
            $row['nama_barang'],
            $row['nama_kategori'] ?? '-',
            $row['stok'],
            $row['satuan'],
            $row['harga_beli'],
            $row['harga_jual'],
            $row['stok_minimum'],
            $status
        ], ';');

    } elseif ($jenis === 'masuk') {

        fputcsv($output, [
            $no++,
            $row['tanggal_masuk'],
            $row['kode_barang'] ?? '-',
            $row['nama_barang'] ?? '-',
            $row['jumlah'] ?? 0,
            $row['harga_beli'] ?? 0,
            $row['tanggal_kedaluwarsa'] ?? '-',
            $row['nama_lengkap'] ?? '-'
        ], ';');

    } else {

        fputcsv($output, [
            $no++,
            $row['tanggal_keluar'],
            $row['kode_barang'] ?? '-',
            $row['nama_barang'] ?? '-',
            $row['jumlah'] ?? 0,
            $row['keterangan'] ?? '-',
            $row['nama_lengkap'] ?? '-'
        ], ';');
    }
}

fclose($output);
exit;
?>
