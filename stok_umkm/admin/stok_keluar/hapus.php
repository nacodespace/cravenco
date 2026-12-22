<?php
session_start();
require_once "../../config/database.php";
require_once "../../config/permission.php";

if (!isset($_SESSION['id_user'])) {
    header("Location: ../../auth/login.php");
    exit;
}

requirePermission($conn, 'stok_keluar');

$id = (int)($_GET['id'] ?? 0);

if ($id <= 0) {
    header("Location: index.php");
    exit;
}

mysqli_begin_transaction($conn);

try {
    // Ambil seluruh detail transaksi yang akan dihapus.
    $stmt = mysqli_prepare($conn, "
        SELECT id_barang, SUM(jumlah) AS jumlah
        FROM detail_stok_keluar
        WHERE id_keluar = ?
        GROUP BY id_barang
    ");
    mysqli_stmt_bind_param($stmt, "i", $id);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);

    $detail_barang = [];
    while ($row = mysqli_fetch_assoc($result)) {
        $detail_barang[] = $row;
    }
    mysqli_stmt_close($stmt);

    if (empty($detail_barang)) {
        throw new Exception("Detail transaksi stok keluar tidak ditemukan.");
    }

    // Kunci barang berdasarkan urutan ID.
    usort($detail_barang, function ($a, $b) {
        return (int)$a['id_barang'] <=> (int)$b['id_barang'];
    });

    foreach ($detail_barang as $detail) {
        $id_barang = (int)$detail['id_barang'];
        $jumlah = (int)$detail['jumlah'];

        $stmt = mysqli_prepare($conn, "
            SELECT id_barang
            FROM barang
            WHERE id_barang = ?
            FOR UPDATE
        ");
        mysqli_stmt_bind_param($stmt, "i", $id_barang);
        mysqli_stmt_execute($stmt);
        $result_barang = mysqli_stmt_get_result($stmt);
        $barang = mysqli_fetch_assoc($result_barang);
        mysqli_stmt_close($stmt);

        if (!$barang) {
            throw new Exception("Data barang tidak ditemukan.");
        }

        // Kembalikan jumlah barang ke persediaan.
        $stmt = mysqli_prepare($conn, "
            UPDATE barang
            SET stok = stok + ?
            WHERE id_barang = ?
        ");
        mysqli_stmt_bind_param($stmt, "ii", $jumlah, $id_barang);
        mysqli_stmt_execute($stmt);
        mysqli_stmt_close($stmt);
    }

    // Hapus detail transaksi terlebih dahulu.
    $stmt = mysqli_prepare($conn, "
        DELETE FROM detail_stok_keluar
        WHERE id_keluar = ?
    ");
    mysqli_stmt_bind_param($stmt, "i", $id);
    mysqli_stmt_execute($stmt);
    mysqli_stmt_close($stmt);

    // Hapus data transaksi utama.
    $stmt = mysqli_prepare($conn, "
        DELETE FROM stok_keluar
        WHERE id_keluar = ?
    ");
    mysqli_stmt_bind_param($stmt, "i", $id);
    mysqli_stmt_execute($stmt);
    mysqli_stmt_close($stmt);

    mysqli_commit($conn);

    header("Location: index.php");
    exit;

} catch (Throwable $e) {
    mysqli_rollback($conn);

    echo "<script>
        alert(" . json_encode("Gagal menghapus transaksi: " . $e->getMessage()) . ");
        window.location.href = 'index.php';
    </script>";
    exit;
}
