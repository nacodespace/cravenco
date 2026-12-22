<?php
session_start();
require_once "../../config/database.php";
require_once "../../config/permission.php";

if (!isset($_SESSION['id_user'])) {
    header("Location: ../../auth/login.php");
    exit;
}

requirePermission($conn, 'kategori');

$id_kategori = isset($_GET['id']) ? (int) $_GET['id'] : 0;

if ($id_kategori <= 0) {
    header("Location: index.php");
    exit;
}

// Memeriksa apakah kategori masih digunakan oleh barang
$cek = mysqli_prepare($conn, "
    SELECT COUNT(*) AS total
    FROM barang
    WHERE id_kategori = ?
");

mysqli_stmt_bind_param($cek, "i", $id_kategori);
mysqli_stmt_execute($cek);
$hasil = mysqli_stmt_get_result($cek);
$data = mysqli_fetch_assoc($hasil);

if ($data['total'] > 0) {
    echo "<script>
        alert('Kategori tidak dapat dihapus karena masih digunakan oleh data barang.');
        window.location='index.php';
    </script>";
    exit;
}

// Menghapus kategori
$hapus = mysqli_prepare($conn, "
    DELETE FROM kategori WHERE id_kategori = ?
");

mysqli_stmt_bind_param($hapus, "i", $id_kategori);

if (mysqli_stmt_execute($hapus)) {
    echo "<script>
        alert('Kategori berhasil dihapus.');
        window.location='index.php';
    </script>";
} else {
    echo "<script>
        alert('Kategori gagal dihapus.');
        window.location='index.php';
    </script>";
}

exit;
?>
