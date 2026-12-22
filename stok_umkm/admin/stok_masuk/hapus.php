<?php
session_start();
require_once "../../config/database.php";
require_once "../../config/permission.php";

if (!isset($_SESSION['id_user'])) {
    header("Location: ../../auth/login.php");
    exit;
}

requirePermission($conn, 'stok_masuk');

$id = (int)($_GET['id'] ?? 0);

if ($id <= 0) {
    header("Location: index.php");
    exit;
}

mysqli_begin_transaction($conn);

try {
    // Ambil detail transaksi.
    $stmt = mysqli_prepare($conn, "
        SELECT id_barang, jumlah
        FROM detail_stok_masuk
        WHERE id_masuk = ?
        FOR UPDATE
    ");
    mysqli_stmt_bind_param($stmt, "i", $id);
    mysqli_stmt_execute($stmt);
    $detail = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));

    if (!$detail) {
        throw new Exception("Detail transaksi tidak ditemukan.");
    }

    // Kunci data barang.
    $stmt = mysqli_prepare($conn, "
        SELECT stok
        FROM barang
        WHERE id_barang = ?
        FOR UPDATE
    ");
    mysqli_stmt_bind_param($stmt, "i", $detail['id_barang']);
    mysqli_stmt_execute($stmt);
    $barang = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));

    if (!$barang) {
        throw new Exception("Data barang tidak ditemukan.");
    }

    // Pastikan stok mencukupi sebelum dikurangi.
    if ((int)$barang['stok'] < (int)$detail['jumlah']) {
        throw new Exception("Stok barang tidak mencukupi untuk menghapus transaksi ini.");
    }

    // Kurangi stok barang.
    $stmt = mysqli_prepare($conn, "
        UPDATE barang
        SET stok = stok - ?
        WHERE id_barang = ?
    ");
    mysqli_stmt_bind_param($stmt, "ii", $detail['jumlah'], $detail['id_barang']);
    mysqli_stmt_execute($stmt);

    // Hapus detail transaksi terlebih dahulu.
    $stmt = mysqli_prepare($conn, "
        DELETE FROM detail_stok_masuk
        WHERE id_masuk = ?
    ");
    mysqli_stmt_bind_param($stmt, "i", $id);
    mysqli_stmt_execute($stmt);

    // Hapus data transaksi utama.
    $stmt = mysqli_prepare($conn, "
        DELETE FROM stok_masuk
        WHERE id_masuk = ?
    ");
    mysqli_stmt_bind_param($stmt, "i", $id);
    mysqli_stmt_execute($stmt);

    mysqli_commit($conn);

    header("Location: index.php");
    exit;

} catch (Throwable $ex) {
    mysqli_rollback($conn);
    die("Gagal menghapus transaksi: " . htmlspecialchars($ex->getMessage()));
}
?>
