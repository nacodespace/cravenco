<?php
session_start();
require_once "../../config/database.php";
require_once "../../config/permission.php";

if (!isset($_SESSION['id_user'])) {
    header("Location: ../../auth/login.php");
    exit;
}

requirePermission($conn, 'barang');

$id_barang = isset($_GET['id']) ? (int) $_GET['id'] : 0;

if ($id_barang <= 0) {
    header("Location: index.php");
    exit;
}

// Memeriksa apakah barang memiliki riwayat transaksi
$cek = mysqli_prepare($conn, "
    SELECT
        (SELECT COUNT(*) FROM detail_stok_masuk WHERE id_barang = ?) +
        (SELECT COUNT(*) FROM detail_stok_keluar WHERE id_barang = ?)
    AS total_transaksi
");

mysqli_stmt_bind_param($cek, "ii", $id_barang, $id_barang);
mysqli_stmt_execute($cek);
$hasil = mysqli_stmt_get_result($cek);
$data = mysqli_fetch_assoc($hasil);

if ($data['total_transaksi'] > 0) {
    echo "<script>
        alert('Barang tidak dapat dihapus karena sudah memiliki riwayat transaksi stok.');
        window.location='index.php';
    </script>";
    exit;
}

// Menghapus barang jika belum memiliki riwayat transaksi
$hapus = mysqli_prepare($conn, "
    DELETE FROM barang WHERE id_barang = ?
");

mysqli_stmt_bind_param($hapus, "i", $id_barang);

if (mysqli_stmt_execute($hapus)) {
    echo "<script>
        alert('Data barang berhasil dihapus.');
        window.location='index.php';
    </script>";
} else {
    echo "<script>
        alert('Data barang gagal dihapus.');
        window.location='index.php';
    </script>";
}

exit;
?>
