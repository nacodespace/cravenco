<?php
session_start();

if (!isset($_SESSION['id_user'])) {
    header("Location: auth/login.php");
    exit;
}

$role = $_SESSION['nama_role'];

switch ($role) {
    case 'Admin':
        header("Location: admin/index.php");
        break;

    case 'Petugas':
        header("Location: petugas/index.php");
        break;

    case 'Pemilik':
        header("Location: pemilik/index.php");
        break;

    default:
        session_destroy();
        header("Location: auth/login.php");
        break;
}

exit;
?>