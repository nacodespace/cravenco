<?php
session_start();
require_once "../../config/database.php";
require_once "../../config/permission.php";

if (!isset($_SESSION['id_user'])) {
    header("Location: ../../auth/login.php");
    exit;
}

requirePermission($conn, 'users');

function e($data) {
    return htmlspecialchars($data ?? '', ENT_QUOTES, 'UTF-8');
}

$id_user = (int)($_GET['id'] ?? 0);

if ($id_user <= 0) {
    header("Location: index.php");
    exit;
}

$stmt_user = mysqli_prepare($conn, "
    SELECT id_user, id_role, nama_lengkap, username
    FROM users
    WHERE id_user = ?
");
mysqli_stmt_bind_param($stmt_user, "i", $id_user);
mysqli_stmt_execute($stmt_user);
$result_user = mysqli_stmt_get_result($stmt_user);
$user = mysqli_fetch_assoc($result_user);

if (!$user) {
    $_SESSION['pesan'] = 'Data pengguna tidak ditemukan.';
    $_SESSION['jenis_pesan'] = 'error';
    header("Location: index.php");
    exit;
}

$pesan_error = '';
$nama_lengkap = $user['nama_lengkap'];
$username = $user['username'];
$id_role = (int)$user['id_role'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nama_lengkap = trim($_POST['nama_lengkap'] ?? '');
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';
    $konfirmasi = $_POST['konfirmasi_password'] ?? '';
    $id_role = (int)($_POST['id_role'] ?? 0);

    if ($nama_lengkap === '' || $username === '' || $id_role <= 0) {
        $pesan_error = 'Nama lengkap, username, dan role wajib diisi.';
    } elseif (strlen($nama_lengkap) > 100) {
        $pesan_error = 'Nama lengkap maksimal 100 karakter.';
    } elseif (strlen($username) > 50) {
        $pesan_error = 'Username maksimal 50 karakter.';
    } elseif ($password !== '' && strlen($password) < 6) {
        $pesan_error = 'Password minimal 6 karakter.';
    } elseif ($password !== $konfirmasi) {
        $pesan_error = 'Konfirmasi password tidak sama.';
    } elseif ($id_user === (int)$_SESSION['id_user'] && $id_role !== (int)$user['id_role']) {
        $pesan_error = 'Role akun yang sedang digunakan tidak dapat diubah.';
    } else {
        $cek_role = mysqli_prepare($conn, "SELECT id_role FROM roles WHERE id_role = ?");
        mysqli_stmt_bind_param($cek_role, "i", $id_role);
        mysqli_stmt_execute($cek_role);
        $hasil_role = mysqli_stmt_get_result($cek_role);

        $cek_username = mysqli_prepare($conn, "
            SELECT id_user FROM users
            WHERE username = ? AND id_user != ?
        ");
        mysqli_stmt_bind_param($cek_username, "si", $username, $id_user);
        mysqli_stmt_execute($cek_username);
        $hasil_username = mysqli_stmt_get_result($cek_username);

        if (mysqli_num_rows($hasil_role) === 0) {
            $pesan_error = 'Role yang dipilih tidak valid.';
        } elseif (mysqli_num_rows($hasil_username) > 0) {
            $pesan_error = 'Username sudah digunakan pengguna lain.';
        } else {
            if ($password !== '') {
                $hash_password = password_hash($password, PASSWORD_DEFAULT);

                $stmt = mysqli_prepare($conn, "
                    UPDATE users
                    SET id_role = ?, nama_lengkap = ?, username = ?, password = ?
                    WHERE id_user = ?
                ");

                mysqli_stmt_bind_param(
                    $stmt,
                    "isssi",
                    $id_role,
                    $nama_lengkap,
                    $username,
                    $hash_password,
                    $id_user
                );
            } else {
                $stmt = mysqli_prepare($conn, "
                    UPDATE users
                    SET id_role = ?, nama_lengkap = ?, username = ?
                    WHERE id_user = ?
                ");

                mysqli_stmt_bind_param(
                    $stmt,
                    "issi",
                    $id_role,
                    $nama_lengkap,
                    $username,
                    $id_user
                );
            }

            if (mysqli_stmt_execute($stmt)) {
                if ($id_user === (int)$_SESSION['id_user']) {
                    $_SESSION['nama_lengkap'] = $nama_lengkap;
                }

                $_SESSION['pesan'] = 'Data pengguna berhasil diperbarui.';
                $_SESSION['jenis_pesan'] = 'success';
                header("Location: index.php");
                exit;
            } else {
                $pesan_error = 'Gagal memperbarui data pengguna.';
            }
        }
    }
}

$roles = mysqli_query($conn, "SELECT id_role, nama_role FROM roles ORDER BY id_role ASC");
?>

<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Edit Pengguna | Crave & Co.</title>

<style>
*{margin:0;padding:0;box-sizing:border-box;font-family:'Segoe UI',Arial,sans-serif}
body{background:#f5f7f6;color:#26352d}
.sidebar{position:fixed;width:250px;height:100vh;background:#123d2c;color:white;padding:25px 18px;display:flex;flex-direction:column;overflow-y:auto}
.brand{display:flex;align-items:center;gap:12px;padding:5px 10px 30px;border-bottom:1px solid rgba(255,255,255,.12)}
.brand-icon{width:42px;height:42px;border-radius:12px;background:#198754;display:flex;align-items:center;justify-content:center;font-size:21px}
.brand h3{font-size:16px;letter-spacing:.2px}
.brand p{color:#b4c9bd;font-size:11px;margin-top:4px}
.menu-title{color:#8fa99a;font-size:10px;font-weight:700;letter-spacing:1.2px;margin:27px 10px 12px}
.menu a{display:flex;align-items:center;gap:13px;padding:12px 14px;margin-bottom:5px;color:#c7d7ce;text-decoration:none;font-size:13px;border-radius:8px;transition:.2s}
.menu a:hover,.menu a.active{background:#198754;color:white}
.menu a span{width:20px;text-align:center;font-size:16px}
.sidebar-footer{margin-top:auto;padding:15px 10px 0;border-top:1px solid rgba(255,255,255,.12)}
.sidebar-footer a{color:#e2eee6;text-decoration:none;font-size:13px}
.main{margin-left:250px;padding:28px 35px}
.topbar{display:flex;justify-content:space-between;align-items:center;margin-bottom:30px;gap:15px}
.breadcrumb{color:#8b9690;font-size:12px;margin-bottom:7px}
.breadcrumb span{color:#198754}
.topbar h2{font-size:23px;color:#20372b}
.user-info{display:flex;align-items:center;gap:11px;background:white;padding:9px 15px;border-radius:10px;border:1px solid #edf0ed}
.avatar{width:37px;height:37px;border-radius:50%;background:#e3f3e8;color:#198754;display:flex;align-items:center;justify-content:center;font-weight:bold}
.user-info strong{display:block;font-size:12px}
.user-info small{color:#89938d;font-size:11px}
.content-card{background:white;border-radius:13px;border:1px solid #edf0ed;box-shadow:0 3px 10px rgba(0,0,0,.025);overflow:hidden}
.content-header{padding:22px 23px;border-bottom:1px solid #f0f2f0}
.content-header h3{font-size:16px;margin-bottom:5px}
.content-header p{font-size:12px;color:#89938d}
.form-body{padding:25px 23px}
.form-group{margin-bottom:20px}
.form-group label{display:block;font-size:12px;font-weight:600;color:#405448;margin-bottom:8px}
.form-group input,.form-group select{width:100%;padding:12px 13px;border:1px solid #e5eae6;border-radius:8px;outline:none;font-size:13px;background:white;color:#26352d}
.form-group input:focus,.form-group select:focus{border-color:#198754}
.form-group small{display:block;color:#89938d;font-size:11px;margin-top:6px}
.form-row{display:grid;grid-template-columns:1fr 1fr;gap:18px}
.btn{display:inline-flex;align-items:center;justify-content:center;gap:7px;padding:10px 15px;border-radius:8px;text-decoration:none;font-size:12px;font-weight:600;border:none;cursor:pointer}
.btn-primary{background:#198754;color:white}
.btn-primary:hover{background:#146c43}
.btn-back{background:#edf1ee;color:#52645a}
.form-actions{display:flex;gap:9px;margin-top:25px}
.alert{padding:12px 16px;border-radius:8px;font-size:12px;margin:20px 23px 0}
.alert-error{background:#fff0f0;color:#dc3545}
.footer{text-align:center;color:#a0aaa3;font-size:11px;margin-top:25px}
@media(max-width:750px){
.sidebar{width:65px;padding:20px 8px}
.brand{justify-content:center;padding:5px 0 25px}
.brand div:last-child,.menu-title,.menu a:not(.active){display:none}
.menu a{justify-content:center;padding:12px 5px;font-size:0}
.menu a span{width:auto}
.sidebar-footer{text-align:center}
.sidebar-footer a{font-size:0}
.main{margin-left:65px;padding:20px 15px}
.topbar{align-items:flex-start}
.user-info{padding:7px}
.user-info div:last-child{display:none}
.form-row{grid-template-columns:1fr;gap:0}
}
</style>
</head>

<body>

<aside class="sidebar">
    <div class="brand">
        <div class="brand-icon">❄</div>
        <div>
            <h3>Crave & Co.</h3>
            <p>Inventory Management</p>
        </div>
    </div>

    <p class="menu-title">MENU UTAMA</p>
    <nav class="menu">
        <a href="../index.php"><span>▦</span>Dashboard</a>
        <a href="../barang/index.php"><span>▣</span>Data Barang</a>
        <a href="../kategori/index.php"><span>▤</span>Kategori</a>
        <a href="../supplier/index.php"><span>♙</span>Supplier</a>
        <a href="../stok_masuk/index.php"><span>↓</span>Stok Masuk</a>
        <a href="../stok_keluar/index.php"><span>↑</span>Stok Keluar</a>
        <a href="../laporan/index.php"><span>▧</span>Laporan</a>
        <p class="menu-title">PENGATURAN</p>
        <a href="index.php" class="active"><span>♧</span>Manajemen User</a>
    </nav>

    <div class="sidebar-footer">
        <a href="../../auth/logout.php">↪ &nbsp; Keluar</a>
    </div>
</aside>

<main class="main">

    <div class="topbar">
        <div>
            <div class="breadcrumb">Pengaturan / Manajemen User / <span>Edit Pengguna</span></div>
            <h2>Edit Pengguna</h2>
        </div>

        <div class="user-info">
            <div class="avatar"><?= strtoupper(substr($_SESSION['nama_role'],0,1)); ?></div>
            <div>
                <strong><?= e($_SESSION['nama_lengkap']); ?></strong>
                <small>Administrator</small>
            </div>
        </div>
    </div>

    <section class="content-card">
        <div class="content-header">
            <h3>Form Edit Pengguna</h3>
            <p>Perbarui informasi akun pengguna yang dipilih.</p>
        </div>

        <?php if ($pesan_error): ?>
            <div class="alert alert-error"><?= e($pesan_error); ?></div>
        <?php endif; ?>

        <form method="POST" class="form-body">

            <div class="form-group">
                <label>Nama Lengkap</label>
                <input type="text" name="nama_lengkap" maxlength="100"
                       value="<?= e($nama_lengkap); ?>" required>
            </div>

            <div class="form-group">
                <label>Username</label>
                <input type="text" name="username" maxlength="50"
                       value="<?= e($username); ?>" required>
            </div>

            <div class="form-row">
                <div class="form-group">
                    <label>Password Baru</label>
                    <input type="password" name="password"
                           placeholder="Kosongkan jika tidak diubah">
                    <small>Isi hanya jika ingin mengganti password.</small>
                </div>

                <div class="form-group">
                    <label>Konfirmasi Password Baru</label>
                    <input type="password" name="konfirmasi_password"
                           placeholder="Ulangi password baru">
                </div>
            </div>

            <div class="form-group">
                <label>Role Pengguna</label>
                <select name="id_role" required>
                    <option value="">-- Pilih Role --</option>
                    <?php while ($role = mysqli_fetch_assoc($roles)): ?>
                        <option value="<?= $role['id_role']; ?>"
                            <?= $id_role === (int)$role['id_role'] ? 'selected' : ''; ?>>
                            <?= e($role['nama_role']); ?>
                        </option>
                    <?php endwhile; ?>
                </select>
                <?php if ($id_user === (int)$_SESSION['id_user']): ?>
                    <small>Role akun yang sedang digunakan tidak dapat diubah.</small>
                <?php endif; ?>
            </div>

            <div class="form-actions">
                <button type="submit" class="btn btn-primary">Simpan Perubahan</button>
                <a href="index.php" class="btn btn-back">Kembali</a>
            </div>

        </form>
    </section>

    <div class="footer">© 2026 Crave & Co. · Inventory Management System</div>

</main>
</body>
</html>
