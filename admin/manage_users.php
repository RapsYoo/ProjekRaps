<?php
session_start();
include '../config.php';

// (Opsional) Cek apakah admin sudah login, sesuaikan dengan sistem auth Anda
// if (!isset($_SESSION['id_admin']) || $_SESSION['role'] !== 'admin') {
//     header("Location: login.php");
//     exit;
// }

$message = "";
$message_type = "";

// Tambah / Edit User
if (isset($_POST['save_user'])) {
    $id_user   = isset($_POST['id_user']) ? (int)$_POST['id_user'] : 0;
    $nama      = mysqli_real_escape_string($conn, $_POST['nama']);
    $email     = mysqli_real_escape_string($conn, $_POST['email']);
    $status    = mysqli_real_escape_string($conn, $_POST['status']);
    $password  = isset($_POST['password']) ? $_POST['password'] : '';

    if (empty($nama) || empty($email) || empty($status)) {
        $message = "Nama, email, dan status wajib diisi.";
        $message_type = "error";
    } else {
        // Cek email duplikat
        $cek_email_sql = "SELECT id_user FROM users WHERE email='$email'";
        if ($id_user > 0) {
            $cek_email_sql .= " AND id_user != $id_user";
        }
        $cek_email = mysqli_query($conn, $cek_email_sql);

        if (mysqli_num_rows($cek_email) > 0) {
            $message = "Email sudah terdaftar untuk user lain.";
            $message_type = "error";
        } else {
            if ($id_user > 0) {
                // UPDATE
                if (!empty($password)) {
                    $hashed = password_hash($password, PASSWORD_DEFAULT);
                    $sql = "UPDATE users 
                            SET nama='$nama', email='$email', status='$status', password='$hashed'
                            WHERE id_user=$id_user";
                } else {
                    $sql = "UPDATE users 
                            SET nama='$nama', email='$email', status='$status'
                            WHERE id_user=$id_user";
                }
            } else {
                // INSERT
                if (empty($password) || strlen($password) < 6) {
                    $message = "Password wajib diisi minimal 6 karakter untuk user baru.";
                    $message_type = "error";
                    goto skip_query;
                }
                $hashed = password_hash($password, PASSWORD_DEFAULT);
                $sql = "INSERT INTO users (nama, email, password, status, tanggal_daftar) 
                        VALUES ('$nama', '$email', '$hashed', '$status', NOW())";
            }

            if (mysqli_query($conn, $sql)) {
                $message = $id_user > 0 ? "Data user berhasil diupdate." : "User baru berhasil ditambahkan.";
                $message_type = "success";
            } else {
                $message = "Terjadi kesalahan: " . mysqli_error($conn);
                $message_type = "error";
            }
        }
    }
}
skip_query:

// Hapus User
if (isset($_GET['delete'])) {
    $id_delete = (int)$_GET['delete'];

    // Cek apakah user memiliki transaksi
    $cek_trx = mysqli_query($conn, "SELECT COUNT(*) as total FROM transaksi WHERE id_user=$id_delete");
    $total_trx = mysqli_fetch_assoc($cek_trx)['total'] ?? 0;

    if ($total_trx > 0) {
        $message = "User ini memiliki transaksi sehingga tidak dapat dihapus. Nonaktifkan saja status user.";
        $message_type = "error";
    } else {
        if (mysqli_query($conn, "DELETE FROM users WHERE id_user=$id_delete")) {
            $message = "User berhasil dihapus.";
            $message_type = "success";
        } else {
            $message = "Gagal menghapus user: " . mysqli_error($conn);
            $message_type = "error";
        }
    }
}

// Ambil data untuk edit
$edit_user = null;
if (isset($_GET['edit'])) {
    $id_edit = (int)$_GET['edit'];
    $res_edit = mysqli_query($conn, "SELECT * FROM users WHERE id_user=$id_edit");
    if (mysqli_num_rows($res_edit) > 0) {
        $edit_user = mysqli_fetch_assoc($res_edit);
    }
}

// Filter & Pencarian user
$search = isset($_GET['search']) ? mysqli_real_escape_string($conn, $_GET['search']) : '';
$filter_status = isset($_GET['status']) ? $_GET['status'] : 'all';

$where = "WHERE 1=1";
if (!empty($search)) {
    $where .= " AND (nama LIKE '%$search%' OR email LIKE '%$search%')";
}
if ($filter_status !== 'all') {
    $where .= " AND status='$filter_status'";
}

$users = mysqli_query($conn, "SELECT * FROM users $where ORDER BY tanggal_daftar DESC");
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kelola User - Admin</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: linear-gradient(135deg, #0D1B2A 0%, #7FD8BE 100%);
        }

        /* SIDEBAR */
        .sidebar {
            position: fixed;
            left: 0;
            top: 0;
            width: 250px;
            height: 100vh;
            background: linear-gradient(135deg, #0D1B2A 0%, #7FD8BE 100%);
            padding: 20px;
            color: white;
            overflow-y: auto;
            z-index: 1000;
        }

        .sidebar-header {
            text-align: center;
            padding: 20px 0;
            border-bottom: 1px solid rgba(255,255,255,0.2);
            margin-bottom: 30px;
        }

        .sidebar-header h2 {
            font-size: 1.5rem;
            margin-bottom: 5px;
        }

        .sidebar-header p {
            font-size: 0.85rem;
            opacity: 0.8;
        }

        .sidebar-menu {
            list-style: none;
        }

        .sidebar-menu li {
            margin-bottom: 10px;
        }

        .sidebar-menu a {
            display: flex;
            align-items: center;
            padding: 12px 15px;
            color: white;
            text-decoration: none;
            border-radius: 8px;
            transition: all 0.3s ease;
        }

        .sidebar-menu a:hover,
        .sidebar-menu a.active {
            background: rgba(255,255,255,0.2);
            transform: translateX(5px);
        }

        .sidebar-menu a span {
            margin-right: 10px;
            font-size: 1.2rem;
        }

        /* MAIN CONTENT */
        .main-content {
            margin-left: 250px;
            padding: 20px;
        }

        .container {
            max-width: 1300px;
            margin: 0 auto;
        }

        .header {
            background: white;
            padding: 25px 30px;
            border-radius: 12px;
            margin-bottom: 25px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .header h1 {
            color: #333;
            font-size: 1.8rem;
        }

        .back-btn {
            padding: 10px 20px;
            background: linear-gradient(135deg, #0D1B2A 0%, #7FD8BE 100%);
            color: white;
            text-decoration: none;
            border-radius: 8px;
            font-weight: 600;
            transition: all 0.3s ease;
        }

        .back-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(127, 216, 190, 0.4);
        }

        .layout {
            display: grid;
            grid-template-columns: 1.2fr 2fr;
            gap: 20px;
        }

        .card {
            background: white;
            border-radius: 12px;
            padding: 20px 25px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
        }

        .card-header {
            margin-bottom: 20px;
            padding-bottom: 15px;
            border-bottom: 2px solid #f0f0f0;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .card-header h2 {
            font-size: 1.3rem;
            color: #333;
        }

        .alert {
            padding: 12px 15px;
            border-radius: 8px;
            margin-bottom: 15px;
            font-size: 0.9rem;
        }

        .alert.success {
            background: #d1fae5;
            color: #065f46;
            border: 1px solid #6ee7b7;
        }

        .alert.error {
            background: #fee2e2;
            color: #991b1b;
            border: 1px solid #fecaca;
        }

        .form-group {
            margin-bottom: 15px;
        }

        .form-group label {
            display: block;
            margin-bottom: 6px;
            font-size: 0.9rem;
            color: #555;
            font-weight: 600;
        }

        .form-group input,
        .form-group select {
            width: 100%;
            padding: 10px 12px;
            border-radius: 8px;
            border: 2px solid #e5e7eb;
            font-size: 0.95rem;
            transition: all 0.2s ease;
        }

        .form-group input:focus,
        .form-group select:focus {
            outline: none;
            border-color: #0D1B2A;
        }

        .helper-text {
            font-size: 0.8rem;
            color: #6b7280;
            margin-top: 4px;
        }

        .btn {
            padding: 10px 18px;
            border-radius: 8px;
            border: none;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.2s ease;
            font-size: 0.95rem;
        }

        .btn-primary {
            background: linear-gradient(135deg, #0D1B2A 0%, #7FD8BE 100%);
            color: white;
        }

        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(127, 216, 190, 0.4);
        }

        .btn-danger {
            background: #dc2626;
            color: white;
        }

        .btn-danger:hover {
            background: #b91c1c;
        }

        .btn-secondary {
            background: #6b7280;
            color: white;
        }

        .filters {
            display: grid;
            grid-template-columns: 2fr 1fr auto;
            gap: 10px;
            margin-bottom: 15px;
            align-items: end;
        }

        .table-wrapper {
            overflow-x: auto;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            min-width: 700px;
        }

        th, td {
            padding: 10px 8px;
            border-bottom: 1px solid #e5e7eb;
            font-size: 0.9rem;
            text-align: left;
        }

        th {
            background: #f9fafb;
            font-weight: 700;
            color: #374151;
            text-transform: uppercase;
            font-size: 0.8rem;
        }

        tr:hover td {
            background: #f9fafb;
        }

        .badge {
            padding: 4px 10px;
            border-radius: 999px;
            font-size: 0.75rem;
            font-weight: 600;
            display: inline-block;
        }

        .badge-aktif {
            background: #dcfce7;
            color: #166534;
        }

        .badge-nonaktif {
            background: #fee2e2;
            color: #991b1b;
        }

        .actions {
            display: flex;
            gap: 6px;
        }

        .actions a {
            text-decoration: none;
        }

        .btn-small {
            padding: 6px 10px;
            font-size: 0.8rem;
        }

        @media (max-width: 992px) {
            .layout {
                grid-template-columns: 1fr;
            }
        }

        @media (max-width: 768px) {
            .sidebar {
                transform: translateX(-100%);
            }

            .main-content {
                margin-left: 0;
            }

            .filters {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>
<body>
    <!-- SIDEBAR -->
    <aside class="sidebar">
        <div class="sidebar-header">
            <h2>🎮 RapsStore</h2>
            <p>Admin Dashboard</p>
        </div>
        <ul class="sidebar-menu">
            <li><a href="dashboard.php"><span>📊</span> Dashboard</a></li>
            <li><a href="manage_transactions.php"><span>📋</span> Transaksi</a></li>
            <li><a href="manage_games.php"><span>🎮</span> Kelola Game</a></li>
            <li><a href="manage_paket.php"><span>💎</span> Kelola Paket</a></li>
            <li><a href="manage_metode.php"><span>💳</span> Metode Pembayaran</a></li>
            <li><a href="manage_users.php" class="active"><span>👥</span> Kelola User</a></li>
            <li><a href="reports.php"><span>📈</span> Laporan</a></li>
            <li><a href="logout.php"><span>🚪</span> Logout</a></li>
        </ul>
    </aside>

    <!-- MAIN CONTENT -->
    <div class="main-content">
        <div class="container">
            <div class="header">
                <h1>👥 Kelola User</h1>
                <a href="dashboard.php" class="back-btn">← Kembali ke Dashboard</a>
            </div>

            <div class="layout">
                <!-- FORM USER -->
                <div class="card">
                    <div class="card-header">
                        <h2><?= $edit_user ? 'Edit User' : 'Tambah User Baru' ?></h2>
                    </div>

                    <?php if (!empty($message)): ?>
                        <div class="alert <?= $message_type === 'success' ? 'success' : 'error' ?>">
                            <?= htmlspecialchars($message) ?>
                        </div>
                    <?php endif; ?>

                    <form method="POST">
                        <?php if ($edit_user): ?>
                            <input type="hidden" name="id_user" value="<?= (int)$edit_user['id_user'] ?>">
                        <?php endif; ?>

                        <div class="form-group">
                            <label>Nama Lengkap</label>
                            <input type="text" name="nama" required
                                   value="<?= $edit_user ? htmlspecialchars($edit_user['nama']) : '' ?>">
                        </div>

                        <div class="form-group">
                            <label>Email</label>
                            <input type="email" name="email" required
                                   value="<?= $edit_user ? htmlspecialchars($edit_user['email']) : '' ?>">
                        </div>

                        <div class="form-group">
                            <label>Password <?= $edit_user ? '(biarkan kosong jika tidak diubah)' : '' ?></label>
                            <input type="password" name="password" <?= $edit_user ? '' : 'required' ?>>
                            <?php if ($edit_user): ?>
                                <div class="helper-text">Isi hanya jika ingin mengganti password user.</div>
                            <?php else: ?>
                                <div class="helper-text">Minimal 6 karakter.</div>
                            <?php endif; ?>
                        </div>

                        <div class="form-group">
                            <label>Status</label>
                            <select name="status" required>
                                <option value="aktif" <?= $edit_user && $edit_user['status'] === 'aktif' ? 'selected' : '' ?>>Aktif</option>
                                <option value="nonaktif" <?= $edit_user && $edit_user['status'] === 'nonaktif' ? 'selected' : '' ?>>Nonaktif</option>
                            </select>
                        </div>

                        <button type="submit" name="save_user" class="btn btn-primary">
                            <?= $edit_user ? 'Simpan Perubahan' : 'Tambah User' ?>
                        </button>

                        <?php if ($edit_user): ?>
                            <a href="manage_users.php" class="btn btn-secondary" style="margin-left:10px; text-decoration:none; display:inline-block;">Batal Edit</a>
                        <?php endif; ?>
                    </form>
                </div>

                <!-- TABEL USER -->
                <div class="card">
                    <div class="card-header">
                        <h2>Daftar User</h2>
                    </div>

                    <form method="GET" class="filters">
                        <div class="form-group">
                            <label>Cari (nama / email)</label>
                            <input type="text" name="search" value="<?= htmlspecialchars($search) ?>">
                        </div>
                        <div class="form-group">
                            <label>Status</label>
                            <select name="status">
                                <option value="all" <?= $filter_status === 'all' ? 'selected' : '' ?>>Semua</option>
                                <option value="aktif" <?= $filter_status === 'aktif' ? 'selected' : '' ?>>Aktif</option>
                                <option value="nonaktif" <?= $filter_status === 'nonaktif' ? 'selected' : '' ?>>Nonaktif</option>
                            </select>
                        </div>
                        <button type="submit" class="btn btn-primary">Filter</button>
                    </form>

                    <div class="table-wrapper">
                        <table>
                            <thead>
                                <tr>
                                    <th>ID</th>
                                    <th>Nama</th>
                                    <th>Email</th>
                                    <th>Status</th>
                                    <th>Tanggal Daftar</th>
                                    <th>Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (mysqli_num_rows($users) > 0): ?>
                                    <?php while($u = mysqli_fetch_assoc($users)): ?>
                                        <tr>
                                            <td><?= (int)$u['id_user'] ?></td>
                                            <td><?= htmlspecialchars($u['nama']) ?></td>
                                            <td><?= htmlspecialchars($u['email']) ?></td>
                                            <td>
                                                <span class="badge badge-<?= $u['status'] === 'aktif' ? 'aktif' : 'nonaktif' ?>">
                                                    <?= htmlspecialchars(ucfirst($u['status'])) ?>
                                                </span>
                                            </td>
                                            <td><?= !empty($u['tanggal_daftar']) ? htmlspecialchars($u['tanggal_daftar']) : '-' ?></td>
                                            <td>
                                                <div class="actions">
                                                    <a href="manage_users.php?edit=<?= (int)$u['id_user'] ?>" class="btn btn-primary btn-small">Edit</a>
                                                    <a href="manage_users.php?delete=<?= (int)$u['id_user'] ?>"
                                                       class="btn btn-danger btn-small"
                                                       onclick="return confirm('Yakin ingin menghapus user ini? Jika user memiliki transaksi, gunakan status nonaktif saja.');">
                                                        Hapus
                                                    </a>
                                                </div>
                                            </td>
                                        </tr>
                                    <?php endwhile; ?>
                                <?php else: ?>
                                    <tr>
                                        <td colspan="6" style="text-align:center; padding:20px; color:#6b7280;">
                                            Tidak ada user ditemukan.
                                        </td>
                                    </tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
</body>
</html>


