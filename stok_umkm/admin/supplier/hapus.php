<?php
session_start();
require_once "../../config/database.php";
require_once "../../config/permission.php";

if (!isset($_SESSION['id_user'])) {
    header("Location: ../../auth/login.php");
    exit;
}

requirePermission($conn, 'supplier');

if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    header("Location: index.php");
    exit;
}

$id = (int) $_GET['id'];

// Memastikan supplier tersedia
$cek = mysqli_prepare($conn, "
    SELECT id_supplier
    FROM supplier
    WHERE id_supplier = ?
");

mysqli_stmt_bind_param($cek, "i", $id);
mysqli_stmt_execute($cek);
$hasil = mysqli_stmt_get_result($cek);

if (mysqli_num_rows($hasil) === 0) {
    echo "<script>
        alert('Data supplier tidak ditemukan!');
        window.location='index.php';
    </script>";
    exit;
}

// Memeriksa apakah supplier masih digunakan oleh barang
$cek_barang = mysqli_prepare($conn, "
    SELECT COUNT(*) AS total
    FROM barang
    WHERE id_supplier = ?
");

mysqli_stmt_bind_param($cek_barang, "i", $id);
mysqli_stmt_execute($cek_barang);
$data_barang = mysqli_fetch_assoc(
    mysqli_stmt_get_result($cek_barang)
);

if ($data_barang['total'] > 0) {
    echo "<script>
        alert('Supplier tidak dapat dihapus karena masih digunakan oleh data barang!');
        window.location='index.php';
    </script>";
    exit;
}

// Menghapus supplier
$hapus = mysqli_prepare($conn, "
    DELETE FROM supplier
    WHERE id_supplier = ?
");

mysqli_stmt_bind_param($hapus, "i", $id);

if (mysqli_stmt_execute($hapus)) {
    echo "<script>
        alert('Data supplier berhasil dihapus!');
        window.location='index.php';
    </script>";
} else {
    echo "<script>
        alert('Data supplier gagal dihapus!');
        window.location='index.php';
    </script>";
}

exit;
?>
