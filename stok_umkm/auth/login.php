
<?php
session_start();
require_once '../config/database.php';

// Mencegah halaman login menampilkan data dari cache browser
header("Cache-Control: no-store, no-cache, must-revalidate, max-age=0");
header("Cache-Control: post-check=0, pre-check=0", false);
header("Pragma: no-cache");
header("Expires: 0");

if (isset($_SESSION['id_user'])) {
    header("Location: ../index.php");
    exit;
}

$error = "";

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    $query = "SELECT users.*, roles.nama_role
              FROM users
              JOIN roles ON users.id_role = roles.id_role
              WHERE users.username = ?
              LIMIT 1";

    $stmt = mysqli_prepare($conn, $query);
    mysqli_stmt_bind_param($stmt, "s", $username);
    mysqli_stmt_execute($stmt);

    $result = mysqli_stmt_get_result($stmt);
    $user = mysqli_fetch_assoc($result);

    if ($user && password_verify($password, $user['password'])) {
        session_regenerate_id(true);

        $_SESSION['id_user'] = $user['id_user'];
        $_SESSION['nama_lengkap'] = $user['nama_lengkap'];
        $_SESSION['username'] = $user['username'];
        $_SESSION['id_role'] = $user['id_role'];
        $_SESSION['nama_role'] = $user['nama_role'];

        header("Location: ../index.php");
        exit;
    } else {
        $error = "Username atau password salah!";
    }

    mysqli_stmt_close($stmt);
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - Crave & Co.</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
          rel="stylesheet">

    <style>
        body {
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            background: #f1f5f9;
            font-family: Arial, sans-serif;
        }

        .login-card {
            width: 100%;
            max-width: 420px;
            background: white;
            padding: 35px;
            border-radius: 16px;
            box-shadow: 0 8px 30px rgba(0,0,0,0.08);
        }

        .login-icon {
            width: 60px;
            height: 60px;
            background: #dcfce7;
            color: #15803d;
            border-radius: 14px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 28px;
            margin: 0 auto 18px;
        }

        .btn-login {
            background: #15803d;
            color: white;
            border: none;
            padding: 11px;
            font-weight: bold;
        }

        .btn-login:hover {
            background: #166534;
            color: white;
        }
    </style>
</head>

<body>

<div class="login-card">

    <div class="login-icon">📦</div>

    <h4 class="text-center fw-bold">Crave & Co.</h4>
    <p class="text-center text-secondary mb-4">
        Silakan login untuk melanjutkan
    </p>

    <?php if ($error): ?>
        <div class="alert alert-danger">
            <?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8'); ?>
        </div>
    <?php endif; ?>

    <form method="POST" autocomplete="off" id="formLogin">

        <div class="mb-3">
            <label class="form-label">Username</label>
            <input
                type="text"
                name="username"
                id="username"
                class="form-control"
                placeholder="Masukkan username"
                autocomplete="off"
                autocapitalize="off"
                spellcheck="false"
                required
            >
        </div>

        <div class="mb-4">
            <label class="form-label">Password</label>
            <input
                type="password"
                name="password"
                id="password"
                class="form-control"
                placeholder="Masukkan password"
                autocomplete="new-password"
                required
            >
        </div>

        <button type="submit" class="btn btn-login w-100">
            Login
        </button>

    </form>

    <p class="text-center text-secondary mt-4 mb-0"
       style="font-size: 12px;">
        © 2026 Crave & Co.
    </p>

</div>

<script>
    // Kosongkan form saat halaman login dibuka atau dikembalikan browser
    function kosongkanFormLogin() {
        const username = document.getElementById('username');
        const password = document.getElementById('password');

        if (username) {
            username.value = '';
        }

        if (password) {
            password.value = '';
        }
    }

    window.addEventListener('pageshow', function() {
        kosongkanFormLogin();
    });

    window.addEventListener('load', function() {
        kosongkanFormLogin();
    });
</script>

</body>
</html>
