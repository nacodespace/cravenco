
<?php
session_start();
require_once "../../config/database.php";
require_once "../../config/permission.php";

if (!isset($_SESSION['id_user'])) {
    header("Location: ../../auth/login.php");
    exit;
}

requirePermission($conn, 'users');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: index.php");
    exit;
}

$id_user = (int)($_POST['id_user'] ?? 0);

if ($id_user <= 0) {
    $_SESSION['pesan'] = 'ID pengguna tidak valid.';
    $_SESSION['jenis_pesan'] = 'error';
    header("Location: index.php");
    exit;
}

// Mencegah Admin menghapus akun sendiri
if ($id_user === (int)$_SESSION['id_user']) {
    $_SESSION['pesan'] = 'Akun yang sedang digunakan tidak dapat dihapus.';
    $_SESSION['jenis_pesan'] = 'error';
    header("Location: index.php");
    exit;
}

// Periksa apakah pengguna tersedia
$stmt = mysqli_prepare($conn, "
    SELECT u.id_user, r.nama_role
    FROM users u
    INNER JOIN roles r ON u.id_role = r.id_role
    WHERE u.id_user = ?
");
mysqli_stmt_bind_param($stmt, "i", $id_user);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);
$user = mysqli_fetch_assoc($result);

if (!$user) {
    $_SESSION['pesan'] = 'Data pengguna tidak ditemukan.';
    $_SESSION['jenis_pesan'] = 'error';
    header("Location: index.php");
    exit;
}

// Mencegah penghapusan Admin terakhir
if ($user['nama_role'] === 'Admin') {
    $cek_admin = mysqli_query($conn, "
        SELECT COUNT(*) AS total
        FROM users u
        INNER JOIN roles r ON u.id_role = r.id_role
        WHERE r.nama_role = 'Admin'
    ");

    $jumlah_admin = mysqli_fetch_assoc($cek_admin)['total'];

    if ($jumlah_admin <= 1) {
        $_SESSION['pesan'] = 'Admin terakhir tidak dapat dihapus.';
        $_SESSION['jenis_pesan'] = 'error';
        header("Location: index.php");
        exit;
    }
}

// Hapus akun pengguna
$hapus = mysqli_prepare($conn, "DELETE FROM users WHERE id_user = ?");
mysqli_stmt_bind_param($hapus, "i", $id_user);

if (mysqli_stmt_execute($hapus)) {
    $_SESSION['pesan'] = 'Akun pengguna berhasil dihapus.';
    $_SESSION['jenis_pesan'] = 'success';
} else {
    $_SESSION['pesan'] = 'Gagal menghapus akun pengguna.';
    $_SESSION['jenis_pesan'] = 'error';
}

header("Location: index.php");
exit;
