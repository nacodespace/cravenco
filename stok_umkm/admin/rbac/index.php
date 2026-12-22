<?php
session_start();

require_once "../../config/database.php";
require_once "../../config/permission.php";

if (!isset($_SESSION['id_user'])) {
    header("Location: ../../auth/login.php");
    exit;
}

requirePermission($conn, 'rbac');

function e($data)
{
    return htmlspecialchars($data ?? '', ENT_QUOTES, 'UTF-8');
}

if (empty($_SESSION['csrf_rbac'])) {
    $_SESSION['csrf_rbac'] = bin2hex(random_bytes(32));
}

$roles = mysqli_query($conn, "
    SELECT id_role, nama_role
    FROM roles
    ORDER BY id_role ASC
");

$role_list = [];
while ($row = mysqli_fetch_assoc($roles)) {
    $role_list[] = $row;
}

if (empty($role_list)) {
    die("Data role belum tersedia.");
}

$id_role = (int) ($_GET['role'] ?? $_POST['id_role'] ?? $role_list[0]['id_role']);

$cek_role = mysqli_prepare($conn, "
    SELECT id_role, nama_role
    FROM roles
    WHERE id_role = ?
    LIMIT 1
");

mysqli_stmt_bind_param($cek_role, "i", $id_role);
mysqli_stmt_execute($cek_role);

$result_role = mysqli_stmt_get_result($cek_role);
$role_aktif = mysqli_fetch_assoc($result_role);

if (!$role_aktif) {
    $id_role = (int) $role_list[0]['id_role'];
    $role_aktif = $role_list[0];
}

$pesan_error = '';

/*
|--------------------------------------------------------------------------
| PROSES SIMPAN HAK AKSES
|--------------------------------------------------------------------------
*/

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['simpan_permission'])) {

    $token = $_POST['csrf_token'] ?? '';

    if (!hash_equals($_SESSION['csrf_rbac'], $token)) {
        $pesan_error = "Permintaan tidak valid. Silakan muat ulang halaman.";
    } else {

        $id_role_post = (int) ($_POST['id_role'] ?? 0);

        $cek = mysqli_prepare($conn, "
            SELECT id_role, nama_role
            FROM roles
            WHERE id_role = ?
            LIMIT 1
        ");

        mysqli_stmt_bind_param($cek, "i", $id_role_post);
        mysqli_stmt_execute($cek);

        $hasil_cek = mysqli_stmt_get_result($cek);
        $role_post = mysqli_fetch_assoc($hasil_cek);

        if (!$role_post) {
            $pesan_error = "Role yang dipilih tidak ditemukan.";
        } else {

            $permission_terpilih = $_POST['permissions'] ?? [];

            if (!is_array($permission_terpilih)) {
                $permission_terpilih = [];
            }

            $permission_terpilih = array_values(
                array_unique(
                    array_filter(
                        array_map('intval', $permission_terpilih),
                        function ($id) {
                            return $id > 0;
                        }
                    )
                )
            );

            /*
             * Pastikan hanya permission yang benar-benar
             * tersedia di database yang dapat disimpan.
             */
            $permission_valid = [];

            $result_permission = mysqli_query($conn, "
                SELECT id_permission, nama_permission
                FROM permissions
            ");

            while ($permission = mysqli_fetch_assoc($result_permission)) {
                $permission_valid[(int) $permission['id_permission']] =
                    $permission['nama_permission'];
            }

            $permission_terpilih = array_values(
                array_filter(
                    $permission_terpilih,
                    function ($id) use ($permission_valid) {
                        return isset($permission_valid[$id]);
                    }
                )
            );

            /*
             * Admin harus tetap memiliki hak akses RBAC
             * agar pengaturan hak akses tidak terkunci.
             */
            if ($role_post['nama_role'] === 'Admin') {
                foreach ($permission_valid as $id => $nama) {
                    if ($nama === 'rbac') {
                        $permission_terpilih[] = (int) $id;
                    }
                }
            }

            $permission_terpilih = array_values(
                array_unique($permission_terpilih)
            );

            mysqli_begin_transaction($conn);

            try {

                $hapus = mysqli_prepare($conn, "
                    DELETE FROM role_permissions
                    WHERE id_role = ?
                ");

                mysqli_stmt_bind_param($hapus, "i", $id_role_post);

                if (!mysqli_stmt_execute($hapus)) {
                    throw new Exception("Gagal menghapus hak akses lama.");
                }

                $insert = mysqli_prepare($conn, "
                    INSERT INTO role_permissions
                    (id_role, id_permission)
                    VALUES (?, ?)
                ");

                foreach ($permission_terpilih as $id_permission) {

                    mysqli_stmt_bind_param(
                        $insert,
                        "ii",
                        $id_role_post,
                        $id_permission
                    );

                    if (!mysqli_stmt_execute($insert)) {
                        throw new Exception("Gagal menyimpan hak akses.");
                    }
                }

                mysqli_commit($conn);

                $_SESSION['pesan'] = "Hak akses role berhasil diperbarui.";
                $_SESSION['jenis_pesan'] = "success";

                header("Location: index.php?role=" . $id_role_post);
                exit;

            } catch (Exception $e) {

                mysqli_rollback($conn);
                $pesan_error = $e->getMessage();
            }
        }

        $id_role = $id_role_post;

        $cek_role = mysqli_prepare($conn, "
            SELECT id_role, nama_role
            FROM roles
            WHERE id_role = ?
            LIMIT 1
        ");

        mysqli_stmt_bind_param($cek_role, "i", $id_role);
        mysqli_stmt_execute($cek_role);

        $role_aktif = mysqli_fetch_assoc(
            mysqli_stmt_get_result($cek_role)
        );
    }
}

/*
|--------------------------------------------------------------------------
| AMBIL DATA PERMISSION
|--------------------------------------------------------------------------
*/

$permissions = mysqli_query($conn, "
    SELECT id_permission, nama_permission, deskripsi
    FROM permissions
    ORDER BY id_permission ASC
");

$permission_list = [];

while ($row = mysqli_fetch_assoc($permissions)) {
    $permission_list[] = $row;
}

/*
|--------------------------------------------------------------------------
| AMBIL HAK AKSES ROLE AKTIF
|--------------------------------------------------------------------------
*/

$permission_role = [];

$stmt_akses = mysqli_prepare($conn, "
    SELECT id_permission
    FROM role_permissions
    WHERE id_role = ?
");

mysqli_stmt_bind_param($stmt_akses, "i", $id_role);
mysqli_stmt_execute($stmt_akses);

$result_akses = mysqli_stmt_get_result($stmt_akses);

while ($row = mysqli_fetch_assoc($result_akses)) {
    $permission_role[] = (int) $row['id_permission'];
}

$pesan = $_SESSION['pesan'] ?? '';
$jenis_pesan = $_SESSION['jenis_pesan'] ?? '';

unset($_SESSION['pesan'], $_SESSION['jenis_pesan']);

$total_permission = count($permission_list);
$total_aktif = count($permission_role);
?>

<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Manajemen Hak Akses | Crave & Co.</title>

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
.welcome{background:linear-gradient(110deg,#176b45,#26965d);color:white;padding:23px 27px;border-radius:13px;margin-bottom:25px}
.welcome h3{font-size:18px;margin-bottom:7px}
.welcome p{color:#e0f0e6;font-size:13px}
.stats{display:grid;grid-template-columns:repeat(2,1fr);gap:17px;margin-bottom:25px}
.stat-card{background:white;padding:19px;border-radius:12px;border:1px solid #edf0ed;box-shadow:0 3px 10px rgba(0,0,0,.025)}
.stat-top{display:flex;justify-content:space-between;align-items:center;margin-bottom:17px}
.stat-icon{width:39px;height:39px;border-radius:10px;background:#e8f5ec;color:#198754;display:flex;justify-content:center;align-items:center;font-size:18px}
.stat-card small{color:#89938d;font-size:12px}
.stat-card h3{font-size:25px;margin-top:5px;color:#20372b}
.content-card{background:white;border-radius:13px;border:1px solid #edf0ed;box-shadow:0 3px 10px rgba(0,0,0,.025);overflow:hidden;margin-bottom:20px}
.content-header{padding:22px 23px;display:flex;justify-content:space-between;align-items:center;gap:15px}
.content-header h3{font-size:16px;margin-bottom:5px}
.content-header p{font-size:12px;color:#89938d}
.form-body{padding:0 23px 23px}
.form-group{margin-bottom:20px}
.form-group label{display:block;font-size:12px;font-weight:600;color:#405448;margin-bottom:8px}
.form-group select{width:100%;padding:12px 13px;border:1px solid #e5eae6;border-radius:8px;outline:none;font-size:13px;background:white;color:#26352d}
.form-group select:focus{border-color:#198754}
.btn{display:inline-flex;align-items:center;justify-content:center;gap:7px;padding:10px 15px;border-radius:8px;text-decoration:none;font-size:12px;font-weight:600;border:none;cursor:pointer}
.btn-primary{background:#198754;color:white}
.btn-primary:hover{background:#146c43}
.btn-back{background:#edf1ee;color:#52645a}
.permission-list{padding:0 23px 23px}
.permission-item{display:flex;align-items:center;justify-content:space-between;gap:15px;padding:16px 17px;border:1px solid #edf0ed;border-radius:9px;margin-bottom:10px}
.permission-info strong{display:block;font-size:13px;color:#304438;margin-bottom:5px}
.permission-info small{font-size:11px;color:#89938d}
.permission-check{display:flex;align-items:center;gap:9px;white-space:nowrap}
.permission-check input{width:17px;height:17px;accent-color:#198754;cursor:pointer}
.permission-check label{font-size:12px;color:#52645a;cursor:pointer}
.role-label{display:inline-block;padding:6px 11px;border-radius:20px;background:#e8f5ec;color:#198754;font-size:11px;font-weight:700}
.alert{padding:12px 16px;border-radius:8px;font-size:12px;margin:0 23px 20px}
.alert-success{background:#e8f5ec;color:#198754}
.alert-error{background:#fff0f0;color:#dc3545}
.form-actions{display:flex;gap:9px;margin-top:22px}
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
.stats{grid-template-columns:1fr 1fr}
.permission-item{align-items:flex-start}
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

        <a href="../users/index.php"><span>♧</span>Manajemen User</a>
        <a href="index.php" class="active"><span>⚙</span>Manajemen Hak Akses</a>
    </nav>

    <div class="sidebar-footer">
        <a href="../../auth/logout.php">↪ &nbsp; Keluar</a>
    </div>

</aside>

<main class="main">

    <div class="topbar">
        <div>
            <p class="breadcrumb">Pengaturan / <span>Manajemen Hak Akses</span></p>
            <h2>Manajemen Hak Akses</h2>
        </div>

        <div class="user-info">
            <div class="avatar">
                <?= strtoupper(substr($_SESSION['nama_role'] ?? 'A', 0, 1)); ?>
            </div>
            <div>
                <strong><?= e($_SESSION['nama_lengkap'] ?? 'Administrator'); ?></strong>
                <small>Administrator</small>
            </div>
        </div>
    </div>

    <div class="welcome">
        <h3>Pengaturan Hak Akses Pengguna</h3>
        <p>Atur hak akses setiap role untuk menentukan fitur yang dapat digunakan dalam sistem.</p>
    </div>

    <div class="stats">

        <div class="stat-card">
            <div class="stat-top">
                <small>Total Hak Akses</small>
                <div class="stat-icon">⚙</div>
            </div>
            <h3><?= number_format($total_permission); ?></h3>
        </div>

        <div class="stat-card">
            <div class="stat-top">
                <small>Hak Akses Role Terpilih</small>
                <div class="stat-icon">✓</div>
            </div>
            <h3><?= number_format($total_aktif); ?></h3>
        </div>

    </div>

    <section class="content-card">

        <div class="content-header">
            <div>
                <h3>Pilih Role Pengguna</h3>
                <p>Pilih role yang ingin diatur hak aksesnya.</p>
            </div>
        </div>

        <form method="GET" class="form-body">

            <div class="form-group">
                <label>Role Pengguna</label>

                <select name="role" onchange="this.form.submit()">
                    <?php foreach ($role_list as $role): ?>
                        <option value="<?= (int)$role['id_role']; ?>"
                            <?= $id_role === (int)$role['id_role'] ? 'selected' : ''; ?>>
                            <?= e($role['nama_role']); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

        </form>

        <div class="content-header">
            <div>
                <h3>Daftar Hak Akses</h3>
                <p>Centang hak akses yang diberikan kepada role <?= e($role_aktif['nama_role']); ?>.</p>
            </div>

            <span class="role-label"><?= e($role_aktif['nama_role']); ?></span>
        </div>

        <?php if ($pesan): ?>
            <div class="alert alert-<?= $jenis_pesan === 'success' ? 'success' : 'error'; ?>">
                <?= e($pesan); ?>
            </div>
        <?php endif; ?>

        <?php if ($pesan_error): ?>
            <div class="alert alert-error">
                <?= e($pesan_error); ?>
            </div>
        <?php endif; ?>

        <form method="POST">

            <input type="hidden" name="csrf_token" value="<?= e($_SESSION['csrf_rbac']); ?>">
            <input type="hidden" name="id_role" value="<?= (int)$id_role; ?>">

            <div class="permission-list">

                <?php foreach ($permission_list as $permission): ?>

                    <?php
                    $id_permission = (int) $permission['id_permission'];

                    $checked = in_array(
                        $id_permission,
                        $permission_role,
                        true
                    );

                    $admin_rbac = (
                        $role_aktif['nama_role'] === 'Admin'
                        && $permission['nama_permission'] === 'rbac'
                    );
                    ?>

                    <div class="permission-item">

                        <div class="permission-info">
                            <strong>
                                <?= e(ucwords(str_replace('_', ' ', $permission['nama_permission']))); ?>
                            </strong>

                            <small>
                                <?= e($permission['deskripsi']); ?>
                            </small>
                        </div>

                        <div class="permission-check">
                            <input
                                type="checkbox"
                                id="permission_<?= $id_permission; ?>"
                                name="permissions[]"
                                value="<?= $id_permission; ?>"
                                <?= $checked ? 'checked' : ''; ?>
                                <?= $admin_rbac ? 'disabled' : ''; ?>
                            >

                            <?php if ($admin_rbac): ?>
                                <input
                                    type="hidden"
                                    name="permissions[]"
                                    value="<?= $id_permission; ?>"
                                >
                            <?php endif; ?>

                            <label for="permission_<?= $id_permission; ?>">
                                <?= $checked ? 'Aktif' : 'Tidak Aktif'; ?>
                            </label>
                        </div>

                    </div>

                <?php endforeach; ?>

                <div class="form-actions">
                    <button
                        type="submit"
                        name="simpan_permission"
                        value="1"
                        class="btn btn-primary"
                    >
                        Simpan Hak Akses
                    </button>

                    <a href="../index.php" class="btn btn-back">
                        Kembali
                    </a>
                </div>

            </div>

        </form>

    </section>

    <div class="footer">
        © 2026 Crave & Co. · Inventory Management System
    </div>

</main>

</body>
</html>
