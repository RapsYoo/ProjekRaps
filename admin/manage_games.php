<?php
session_start();
include '../config.php';

// (Opsional) Cek apakah admin sudah login
// if (!isset($_SESSION['id_admin']) || $_SESSION['role'] !== 'admin') {
//     header("Location: login.php");
//     exit;
// }

$message = "";
$message_type = "";

// Direktori upload gambar game
$upload_dir = "../assets/img/";
if (!is_dir($upload_dir)) {
    @mkdir($upload_dir, 0777, true);
}

// Tambah / Edit Game
if (isset($_POST['save_game'])) {
    $id_game    = isset($_POST['id_game']) ? (int)$_POST['id_game'] : 0;
    $nama_game  = mysqli_real_escape_string($conn, $_POST['nama_game']);
    $deskripsi  = mysqli_real_escape_string($conn, $_POST['deskripsi']);
    $status     = mysqli_real_escape_string($conn, $_POST['status']);

    $gambar_baru = null;
    $hapus_gambar = isset($_POST['hapus_gambar']);

    if (empty($nama_game) || empty($status)) {
        $message = "Nama game dan status wajib diisi.";
        $message_type = "error";
    } else {
        // Handle upload gambar (opsional)
        if (isset($_FILES['gambar']) && $_FILES['gambar']['error'] === UPLOAD_ERR_OK) {
            $tmp_name = $_FILES['gambar']['tmp_name'];
            $orig_name = $_FILES['gambar']['name'];
            $ext = strtolower(pathinfo($orig_name, PATHINFO_EXTENSION));
            $allowed_ext = ['jpg','jpeg','png','gif','webp'];

            if (!in_array($ext, $allowed_ext)) {
                $message = "Format gambar tidak valid. Gunakan JPG, PNG, GIF, atau WEBP.";
                $message_type = "error";
                goto skip_game_query;
            }

            $gambar_baru = 'game_' . time() . '_' . rand(100,999) . '.' . $ext;
            $dest = $upload_dir . $gambar_baru;

            if (!move_uploaded_file($tmp_name, $dest)) {
                $message = "Gagal mengupload gambar.";
                $message_type = "error";
                $gambar_baru = null;
                goto skip_game_query;
            }
        }

        if ($id_game > 0) {
            // Ambil data lama untuk mengetahui gambar sebelumnya
            $old = mysqli_query($conn, "SELECT gambar FROM games WHERE id_game=$id_game");
            $old_data = mysqli_fetch_assoc($old);
            $old_image = $old_data['gambar'] ?? null;

            $set_image_sql = "";
            if ($hapus_gambar) {
                $set_image_sql = ", gambar = NULL";
                if (!empty($old_image) && file_exists($upload_dir . $old_image)) {
                    @unlink($upload_dir . $old_image);
                }
            }
            if ($gambar_baru !== null) {
                $set_image_sql = ", gambar = '" . mysqli_real_escape_string($conn, $gambar_baru) . "'";
                if (!empty($old_image) && file_exists($upload_dir . $old_image)) {
                    @unlink($upload_dir . $old_image);
                }
            }

            $sql = "UPDATE games 
                    SET nama_game='$nama_game',
                        deskripsi='$deskripsi',
                        status='$status'
                        $set_image_sql
                    WHERE id_game=$id_game";
        } else {
            $gambar_field = $gambar_baru ? "'" . mysqli_real_escape_string($conn, $gambar_baru) . "'" : "NULL";
            $sql = "INSERT INTO games (nama_game, deskripsi, gambar, status, tanggal_ditambahkan)
                    VALUES ('$nama_game', '$deskripsi', $gambar_field, '$status', NOW())";
        }

        if (mysqli_query($conn, $sql)) {
            $message = $id_game > 0 ? "Data game berhasil diupdate." : "Game baru berhasil ditambahkan.";
            $message_type = "success";
        } else {
            $message = "Terjadi kesalahan: " . mysqli_error($conn);
            $message_type = "error";
        }
    }
}
skip_game_query:

// Hapus Game
if (isset($_GET['delete'])) {
    $id_delete = (int)$_GET['delete'];

    // Cek apakah game punya transaksi
    $cek_trx = mysqli_query($conn, "SELECT COUNT(*) as total FROM transaksi WHERE id_game=$id_delete");
    $total_trx = mysqli_fetch_assoc($cek_trx)['total'] ?? 0;

    if ($total_trx > 0) {
        $message = "Game ini sudah memiliki transaksi sehingga tidak dapat dihapus. Ubah status menjadi nonaktif / tidak tersedia saja.";
        $message_type = "error";
    } else {
        // Hapus gambar fisik jika ada
        $old = mysqli_query($conn, "SELECT gambar FROM games WHERE id_game=$id_delete");
        if ($old && mysqli_num_rows($old) > 0) {
            $old_data = mysqli_fetch_assoc($old);
            if (!empty($old_data['gambar']) && file_exists($upload_dir . $old_data['gambar'])) {
                @unlink($upload_dir . $old_data['gambar']);
            }
        }

        if (mysqli_query($conn, "DELETE FROM games WHERE id_game=$id_delete")) {
            $message = "Game berhasil dihapus.";
            $message_type = "success";
        } else {
            $message = "Gagal menghapus game: " . mysqli_error($conn);
            $message_type = "error";
        }
    }
}

// Ambil data untuk edit
$edit_game = null;
if (isset($_GET['edit'])) {
    $id_edit = (int)$_GET['edit'];
    $res_edit = mysqli_query($conn, "SELECT * FROM games WHERE id_game=$id_edit");
    if ($res_edit && mysqli_num_rows($res_edit) > 0) {
        $edit_game = mysqli_fetch_assoc($res_edit);
    }
}

// Filter & pencarian games
$search = isset($_GET['search']) ? mysqli_real_escape_string($conn, $_GET['search']) : '';
$filter_status = isset($_GET['status']) ? $_GET['status'] : 'all';

$where = "WHERE 1=1";
if (!empty($search)) {
    $where .= " AND (nama_game LIKE '%$search%' OR deskripsi LIKE '%$search%')";
}
if ($filter_status !== 'all') {
    $where .= " AND status='$filter_status'";
}

$games = mysqli_query($conn, "SELECT * FROM games $where ORDER BY tanggal_ditambahkan DESC");
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kelola Game - Admin</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: linear-gradient(135deg, #0D1B2A 0%, #7FD8BE 100%);
        }
        .sidebar {
            position: fixed; left: 0; top: 0; width: 250px; height: 100vh;
            background: linear-gradient(135deg, #0D1B2A 0%, #7FD8BE 100%);
            padding: 20px; color: white; overflow-y: auto; z-index: 1000;
        }
        .sidebar-header {
            text-align: center; padding: 20px 0;
            border-bottom: 1px solid rgba(255,255,255,0.2); margin-bottom: 30px;
        }
        .sidebar-header h2 { font-size: 1.5rem; margin-bottom: 5px; }
        .sidebar-header p { font-size: 0.85rem; opacity: 0.8; }
        .sidebar-menu { list-style: none; }
        .sidebar-menu li { margin-bottom: 10px; }
        .sidebar-menu a {
            display: flex; align-items: center; padding: 12px 15px;
            color: white; text-decoration: none; border-radius: 8px;
            transition: all 0.3s ease;
        }
        .sidebar-menu a span { margin-right: 10px; font-size: 1.2rem; }
        .sidebar-menu a:hover, .sidebar-menu a.active {
            background: rgba(255,255,255,0.2); transform: translateX(5px);
        }
        .main-content { margin-left: 250px; padding: 20px; }
        .container { max-width: 1300px; margin: 0 auto; }
        .header {
            background: white; padding: 25px 30px; border-radius: 12px;
            margin-bottom: 25px; box-shadow: 0 2px 10px rgba(0,0,0,0.05);
            display: flex; justify-content: space-between; align-items: center;
        }
        .header h1 { color: #333; font-size: 1.8rem; }
        .back-btn {
            padding: 10px 20px; background: linear-gradient(135deg, #0D1B2A 0%, #7FD8BE 100%);
            color: white; text-decoration: none; border-radius: 8px; font-weight: 600;
            transition: all 0.3s ease;
        }
        .back-btn:hover { transform: translateY(-2px); box-shadow: 0 5px 15px rgba(127,216,190,0.4); }
        .layout { display: grid; grid-template-columns: 1.1fr 2fr; gap: 20px; }
        .card {
            background: white; border-radius: 12px; padding: 20px 25px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
        }
        .card-header {
            margin-bottom: 20px; padding-bottom: 15px; border-bottom: 2px solid #f0f0f0;
            display: flex; justify-content: space-between; align-items: center;
        }
        .card-header h2 { font-size: 1.3rem; color: #333; }
        .alert {
            padding: 12px 15px; border-radius: 8px; margin-bottom: 15px; font-size: 0.9rem;
        }
        .alert.success { background: #d1fae5; color: #065f46; border: 1px solid #6ee7b7; }
        .alert.error { background: #fee2e2; color: #991b1b; border: 1px solid #fecaca; }
        .form-group { margin-bottom: 15px; }
        .form-group label {
            display: block; margin-bottom: 6px; font-size: 0.9rem;
            color: #555; font-weight: 600;
        }
        .form-group input, .form-group select, .form-group textarea {
            width: 100%; padding: 10px 12px; border-radius: 8px;
            border: 2px solid #e5e7eb; font-size: 0.95rem; transition: all 0.2s ease;
            font-family: inherit;
        }
        .form-group textarea { min-height: 80px; resize: vertical; }
        .form-group input:focus, .form-group select:focus, .form-group textarea:focus {
            outline: none; border-color: #0D1B2A;
        }
        .helper-text { font-size: 0.8rem; color: #6b7280; margin-top: 4px; }
        .btn {
            padding: 10px 18px; border-radius: 8px; border: none;
            font-weight: 600; cursor: pointer; transition: all 0.2s ease;
            font-size: 0.95rem;
        }
        .btn-primary {
            background: linear-gradient(135deg, #0D1B2A 0%, #7FD8BE 100%);
            color: white;
        }
        .btn-primary:hover { transform: translateY(-2px); box-shadow: 0 5px 15px rgba(127,216,190,0.4); }
        .btn-danger { background: #dc2626; color: white; }
        .btn-danger:hover { background: #b91c1c; }
        .btn-secondary { background: #6b7280; color: white; }
        .filters {
            display: grid; grid-template-columns: 2fr 1fr auto;
            gap: 10px; margin-bottom: 15px; align-items: end;
        }
        .table-wrapper { overflow-x: auto; }
        table { width: 100%; border-collapse: collapse; min-width: 750px; }
        th, td { padding: 10px 8px; border-bottom: 1px solid #e5e7eb; font-size: 0.9rem; text-align: left; }
        th {
            background: #f9fafb; font-weight: 700; color: #374151;
            text-transform: uppercase; font-size: 0.8rem;
        }
        tr:hover td { background: #f9fafb; }
        .badge {
            padding: 4px 10px; border-radius: 999px; font-size: 0.75rem;
            font-weight: 600; display: inline-block;
        }
        .badge-tersedia { background: #dcfce7; color: #166534; }
        .badge-tidak { background: #fee2e2; color: #991b1b; }
        .thumb-img { width: 60px; height: 40px; object-fit: cover; border-radius: 6px; border: 1px solid #e5e7eb; }
        .actions { display: flex; gap: 6px; }
        .actions a { text-decoration: none; }
        .btn-small { padding: 6px 10px; font-size: 0.8rem; }
        @media (max-width: 992px) { .layout { grid-template-columns: 1fr; } }
        @media (max-width: 768px) {
            .sidebar { transform: translateX(-100%); }
            .main-content { margin-left: 0; }
            .filters { grid-template-columns: 1fr; }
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
            <li><a href="manage_games.php" class="active"><span>🎮</span> Kelola Game</a></li>
            <li><a href="manage_paket.php"><span>💎</span> Kelola Paket</a></li>
            <li><a href="manage_metode.php"><span>💳</span> Metode Pembayaran</a></li>
            <li><a href="manage_users.php"><span>👥</span> Kelola User</a></li>
            <li><a href="reports.php"><span>📈</span> Laporan</a></li>
            <li><a href="logout.php"><span>🚪</span> Logout</a></li>
        </ul>
    </aside>

    <!-- MAIN CONTENT -->
    <div class="main-content">
        <div class="container">
            <div class="header">
                <h1>🎮 Kelola Game</h1>
                <a href="dashboard.php" class="back-btn">← Kembali ke Dashboard</a>
            </div>

            <div class="layout">
                <!-- FORM GAME -->
                <div class="card">
                    <div class="card-header">
                        <h2><?= $edit_game ? 'Edit Game' : 'Tambah Game Baru' ?></h2>
                    </div>

                    <?php if (!empty($message)): ?>
                        <div class="alert <?= $message_type === 'success' ? 'success' : 'error' ?>">
                            <?= htmlspecialchars($message) ?>
                        </div>
                    <?php endif; ?>

                    <form method="POST" enctype="multipart/form-data">
                        <?php if ($edit_game): ?>
                            <input type="hidden" name="id_game" value="<?= (int)$edit_game['id_game'] ?>">
                        <?php endif; ?>

                        <div class="form-group">
                            <label>Nama Game</label>
                            <input type="text" name="nama_game" required
                                   value="<?= $edit_game ? htmlspecialchars($edit_game['nama_game']) : '' ?>">
                        </div>

                        <div class="form-group">
                            <label>Deskripsi</label>
                            <textarea name="deskripsi"><?= $edit_game ? htmlspecialchars($edit_game['deskripsi']) : '' ?></textarea>
                        </div>

                        <div class="form-group">
                            <label>Gambar (opsional)</label>
                            <input type="file" name="gambar" accept=".jpg,.jpeg,.png,.gif,.webp">
                            <div class="helper-text">Boleh dikosongkan. Jika diisi akan mengganti gambar lama.</div>
                            <?php if ($edit_game && !empty($edit_game['gambar'])): ?>
                                <div style="margin-top:8px; display:flex; align-items:center; gap:10px;">
                                    <img src="../assets/img/<?= htmlspecialchars($edit_game['gambar']) ?>" class="thumb-img" alt="Gambar game">
                                    <label style="font-size:0.85rem;">
                                        <input type="checkbox" name="hapus_gambar" value="1">
                                        Hapus gambar ini
                                    </label>
                                </div>
                            <?php endif; ?>
                        </div>

                        <div class="form-group">
                            <label>Status</label>
                            <select name="status" required>
                                <option value="tersedia" <?= $edit_game && $edit_game['status'] === 'tersedia' ? 'selected' : '' ?>>Tersedia</option>
                                <option value="tidak_tersedia" <?= $edit_game && $edit_game['status'] === 'tidak_tersedia' ? 'selected' : '' ?>>Tidak Tersedia</option>
                            </select>
                        </div>

                        <button type="submit" name="save_game" class="btn btn-primary">
                            <?= $edit_game ? 'Simpan Perubahan' : 'Tambah Game' ?>
                        </button>
                        <?php if ($edit_game): ?>
                            <a href="manage_games.php" class="btn btn-secondary" style="margin-left:10px; text-decoration:none; display:inline-block;">Batal Edit</a>
                        <?php endif; ?>
                    </form>
                </div>

                <!-- TABEL GAME -->
                <div class="card">
                    <div class="card-header">
                        <h2>Daftar Game</h2>
                    </div>

                    <form method="GET" class="filters">
                        <div class="form-group">
                            <label>Cari (nama / deskripsi)</label>
                            <input type="text" name="search" value="<?= htmlspecialchars($search) ?>">
                        </div>
                        <div class="form-group">
                            <label>Status</label>
                            <select name="status">
                                <option value="all" <?= $filter_status === 'all' ? 'selected' : '' ?>>Semua</option>
                                <option value="tersedia" <?= $filter_status === 'tersedia' ? 'selected' : '' ?>>Tersedia</option>
                                <option value="tidak_tersedia" <?= $filter_status === 'tidak_tersedia' ? 'selected' : '' ?>>Tidak Tersedia</option>
                            </select>
                        </div>
                        <button type="submit" class="btn btn-primary">Filter</button>
                    </form>

                    <div class="table-wrapper">
                        <table>
                            <thead>
                                <tr>
                                    <th>ID</th>
                                    <th>Game</th>
                                    <th>Deskripsi</th>
                                    <th>Gambar</th>
                                    <th>Status</th>
                                    <th>Tanggal Ditambahkan</th>
                                    <th>Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if ($games && mysqli_num_rows($games) > 0): ?>
                                    <?php while($g = mysqli_fetch_assoc($games)): ?>
                                        <tr>
                                            <td><?= (int)$g['id_game'] ?></td>
                                            <td><?= htmlspecialchars($g['nama_game']) ?></td>
                                            <td style="max-width:260px; white-space:nowrap; overflow:hidden; text-overflow:ellipsis;">
                                                <?= htmlspecialchars($g['deskripsi']) ?>
                                            </td>
                                            <td>
                                                <?php if (!empty($g['gambar'])): ?>
                                                    <img src="../assets/img/<?= htmlspecialchars($g['gambar']) ?>" class="thumb-img" alt="Gambar game">
                                                <?php else: ?>
                                                    <span style="font-size:0.8rem; color:#6b7280;">(Tidak ada)</span>
                                                <?php endif; ?>
                                            </td>
                                            <td>
                                                <span class="badge <?= $g['status'] === 'tersedia' ? 'badge-tersedia' : 'badge-tidak' ?>">
                                                    <?= htmlspecialchars(ucfirst($g['status'])) ?>
                                                </span>
                                            </td>
                                            <td><?= htmlspecialchars($g['tanggal_ditambahkan'] ?? '-') ?></td>
                                            <td>
                                                <div class="actions">
                                                    <a href="manage_games.php?edit=<?= (int)$g['id_game'] ?>" class="btn btn-primary btn-small">Edit</a>
                                                    <a href="manage_games.php?delete=<?= (int)$g['id_game'] ?>" 
                                                       class="btn btn-danger btn-small"
                                                       onclick="return confirm('Yakin ingin menghapus game ini? Jika sudah dipakai transaksi, ubah status saja.');">
                                                        Hapus
                                                    </a>
                                                </div>
                                            </td>
                                        </tr>
                                    <?php endwhile; ?>
                                <?php else: ?>
                                    <tr>
                                        <td colspan="7" style="text-align:center; padding:20px; color:#6b7280;">
                                            Tidak ada data game.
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


