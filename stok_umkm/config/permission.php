
<?php

/**
 * Mengambil ID role pengguna yang sedang login.
 */
function getUserRoleId($conn)
{
    if (!isset($_SESSION['id_user'])) {
        return 0;
    }

    $id_user = (int) $_SESSION['id_user'];

    $stmt = mysqli_prepare($conn, "
        SELECT id_role
        FROM users
        WHERE id_user = ?
        LIMIT 1
    ");

    if (!$stmt) {
        return 0;
    }

    mysqli_stmt_bind_param($stmt, "i", $id_user);
    mysqli_stmt_execute($stmt);

    $result = mysqli_stmt_get_result($stmt);
    $user = mysqli_fetch_assoc($result);

    mysqli_stmt_close($stmt);

    return $user ? (int) $user['id_role'] : 0;
}


/**
 * Memeriksa apakah pengguna memiliki permission tertentu.
 */
function hasPermission($conn, $permission)
{
    if (!isset($_SESSION['id_user'])) {
        return false;
    }

    $id_role = getUserRoleId($conn);

    if ($id_role <= 0) {
        return false;
    }

    $stmt = mysqli_prepare($conn, "
        SELECT rp.id_permission
        FROM role_permissions rp
        INNER JOIN permissions p
            ON rp.id_permission = p.id_permission
        WHERE rp.id_role = ?
          AND p.nama_permission = ?
        LIMIT 1
    ");

    if (!$stmt) {
        return false;
    }

    mysqli_stmt_bind_param($stmt, "is", $id_role, $permission);
    mysqli_stmt_execute($stmt);

    $result = mysqli_stmt_get_result($stmt);
    $allowed = mysqli_num_rows($result) > 0;

    mysqli_stmt_close($stmt);

    return $allowed;
}


/**
 * Melindungi halaman berdasarkan permission.
 */
function requirePermission($conn, $permission)
{
    if (!isset($_SESSION['id_user'])) {
        header("Location: ../../auth/login.php");
        exit;
    }

    if (!hasPermission($conn, $permission)) {
        http_response_code(403);

        echo "<!DOCTYPE html>
        <html lang='id'>
        <head>
            <meta charset='UTF-8'>
            <meta name='viewport' content='width=device-width, initial-scale=1.0'>
            <title>Akses Ditolak | Crave & Co.</title>
            <style>
                * {
                    box-sizing: border-box;
                    font-family: 'Segoe UI', Arial, sans-serif;
                }

                body {
                    margin: 0;
                    background: #f5f7f6;
                    color: #26352d;
                    min-height: 100vh;
                    display: flex;
                    align-items: center;
                    justify-content: center;
                }

                .access-card {
                    background: white;
                    padding: 40px;
                    border-radius: 13px;
                    text-align: center;
                    max-width: 420px;
                    width: 90%;
                    border: 1px solid #edf0ed;
                    box-shadow: 0 3px 10px rgba(0,0,0,.025);
                }

                .access-icon {
                    width: 65px;
                    height: 65px;
                    border-radius: 50%;
                    background: #fff0f0;
                    color: #dc3545;
                    display: flex;
                    align-items: center;
                    justify-content: center;
                    font-size: 30px;
                    margin: 0 auto 20px;
                }

                h2 {
                    font-size: 21px;
                    margin-bottom: 10px;
                }

                p {
                    color: #89938d;
                    font-size: 13px;
                    line-height: 1.6;
                    margin-bottom: 25px;
                }

                a {
                    display: inline-block;
                    background: #198754;
                    color: white;
                    padding: 11px 18px;
                    border-radius: 8px;
                    text-decoration: none;
                    font-size: 12px;
                    font-weight: 600;
                }
            </style>
        </head>
        <body>
            <div class='access-card'>
                <div class='access-icon'>!</div>
                <h2>Akses Ditolak</h2>
                <p>
                    Maaf, akun Anda tidak memiliki hak akses
                    untuk membuka halaman ini.
                </p>
                <a href='../index.php'>Kembali ke Dashboard</a>
            </div>
        </body>
        </html>";

        exit;
    }
}
