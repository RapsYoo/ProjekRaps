<?php
session_start();
include '../config.php';

// (Opsional) Cek login admin
// if (!isset($_SESSION['id_admin']) || $_SESSION['role'] !== 'admin') {
//     header("Location: login.php");
//     exit;
// }

$message = "";
$message_type = "";

// Data games untuk dropdown
$games_all = mysqli_query($conn, "SELECT * FROM games ORDER BY nama_game");

// Tambah / Edit paket
if (isset($_POST['save_paket'])) {
    $id_paket   = isset($_POST['id_paket']) ? (int)$_POST['id_paket'] : 0;
    $id_game    = (int)$_POST['id_game'];
    $nama_paket = mysqli_real_escape_string($conn, $_POST['nama_paket']);
    $jumlah     = (int)$_POST['jumlah_diamond'];
    $harga      = (int)$_POST['harga'];
    $status     = mysqli_real_escape_string($conn, $_POST['status']);

    if ($id_game <= 0 || empty($nama_paket) || $jumlah <= 0 || $harga <= 0 || empty($status)) {
        $message = "Game, nama paket, jumlah diamond, harga, dan status wajib diisi dengan benar.";
        $message_type = "error";
    } else {
        if ($id_paket > 0) {
            $sql = "UPDATE paket_topup 
                    SET id_game=$id_game,
                        nama_paket='$nama_paket',
                        jumlah_diamond=$jumlah,
                        harga=$harga,
                        status='$status'
                    WHERE id_paket=$id_paket";
        } else {
            $sql = "INSERT INTO paket_topup (id_game, nama_paket, jumlah_diamond, harga, status)
                    VALUES ($id_game, '$nama_paket', $jumlah, $harga, '$status')";
        }

        if (mysqli_query($conn, $sql)) {
            $message = $id_paket > 0 ? "Paket top up berhasil diupdate." : "Paket top up baru berhasil ditambahkan.";
            $message_type = "success";
        } else {
            $message = "Terjadi kesalahan: " . mysqli_error($conn);
            $message_type = "error";
        }
    }
}

// Hapus paket
if (isset($_GET['delete'])) {
    $id_delete = (int)$_GET['delete'];

    // Cek apakah paket sudah dipakai transaksi
    $cek_trx = mysqli_query($conn, "SELECT COUNT(*) as total FROM transaksi WHERE id_paket=$id_delete");
    $total_trx = mysqli_fetch_assoc($cek_trx)['total'] ?? 0;

    if ($total_trx > 0) {
        $message = "Paket ini sudah digunakan pada transaksi sehingga tidak dapat dihapus. Ubah status menjadi tidak_tersedia saja.";
        $message_type = "error";
    } else {
        if (mysqli_query($conn, "DELETE FROM paket_topup WHERE id_paket=$id_delete")) {
            $message = "Paket berhasil dihapus.";
            $message_type = "success";
        } else {
            $message = "Gagal menghapus paket: " . mysqli_error($conn);
            $message_type = "error";
        }
    }
}

// Ambil data untuk edit
$edit_paket = null;
if (isset($_GET['edit'])) {
    $id_edit = (int)$_GET['edit'];
    $res_edit = mysqli_query($conn, "SELECT * FROM paket_topup WHERE id_paket=$id_edit");
    if ($res_edit && mysqli_num_rows($res_edit) > 0) {
        $edit_paket = mysqli_fetch_assoc($res_edit);
    }
}

// Filter & pencarian daftar paket
$search        = isset($_GET['search']) ? mysqli_real_escape_string($conn, $_GET['search']) : '';
$filter_status = isset($_GET['status']) ? $_GET['status'] : 'all';
$filter_game   = isset($_GET['game']) ? (int)$_GET['game'] : 0;

$where = "WHERE 1=1";
if (!empty($search)) {
    $where .= " AND (p.nama_paket LIKE '%$search%' OR g.nama_game LIKE '%$search%')";
}
if ($filter_status !== 'all') {
    $where .= " AND p.status='$filter_status'";
}
if ($filter_game > 0) {
    $where .= " AND p.id_game=$filter_game";
}

$paket_list = mysqli_query($conn, "
    SELECT p.*, g.nama_game 
    FROM paket_topup p
    JOIN games g ON p.id_game = g.id_game
    $where
    ORDER BY g.nama_game, p.jumlah_diamond ASC
");
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kelola Paket Top Up - Admin</title>
    <style>
        *{margin:0;padding:0;box-sizing:border-box;}
        body{
            font-family:'Segoe UI',Tahoma,Geneva,Verdana,sans-serif;
            background:linear-gradient(135deg,#0D1B2A 0%,#7FD8BE 100%);
        }
        .sidebar{
            position:fixed;left:0;top:0;width:250px;height:100vh;
            background:linear-gradient(135deg,#0D1B2A 0%,#7FD8BE 100%);
            padding:20px;color:white;overflow-y:auto;z-index:1000;
        }
        .sidebar-header{text-align:center;padding:20px 0;border-bottom:1px solid rgba(255,255,255,.2);margin-bottom:30px;}
        .sidebar-header h2{font-size:1.5rem;margin-bottom:5px;}
        .sidebar-header p{font-size:.85rem;opacity:.8;}
        .sidebar-menu{list-style:none;}
        .sidebar-menu li{margin-bottom:10px;}
        .sidebar-menu a{
            display:flex;align-items:center;padding:12px 15px;
            color:white;text-decoration:none;border-radius:8px;
            transition:all .3s ease;
        }
        .sidebar-menu a span{margin-right:10px;font-size:1.2rem;}
        .sidebar-menu a:hover,.sidebar-menu a.active{background:rgba(255,255,255,.2);transform:translateX(5px);}
        .main-content{margin-left:250px;padding:20px;}
        .container{max-width:1300px;margin:0 auto;}
        .header{
            background:white;padding:25px 30px;border-radius:12px;
            margin-bottom:25px;box-shadow:0 2px 10px rgba(0,0,0,.05);
            display:flex;justify-content:space-between;align-items:center;
        }
        .header h1{color:#333;font-size:1.8rem;}
        .back-btn{
            padding:10px 20px;background:linear-gradient(135deg,#0D1B2A 0%,#7FD8BE 100%);
            color:white;text-decoration:none;border-radius:8px;font-weight:600;
            transition:all .3s ease;
        }
        .back-btn:hover{transform:translateY(-2px);box-shadow:0 5px 15px rgba(127,216,190,.4);}
        .layout{
            display:grid;
            grid-template-columns:1.4fr 2fr; /* perlebar kolom form Tambah Paket Baru */
            gap:20px;
        }
        .card{
            background:white;border-radius:12px;padding:20px 25px;
            box-shadow:0 2px 10px rgba(0,0,0,.05);
        }
        .card-header{
            margin-bottom:20px;padding-bottom:15px;border-bottom:2px solid #f0f0f0;
            display:flex;justify-content:space-between;align-items:center;
        }
        .card-header h2{font-size:1.3rem;color:#333;}
        .alert{padding:12px 15px;border-radius:8px;margin-bottom:15px;font-size:.9rem;}
        .alert.success{background:#d1fae5;color:#065f46;border:1px solid #6ee7b7;}
        .alert.error{background:#fee2e2;color:#991b1b;border:1px solid #fecaca;}
        .form-group{margin-bottom:15px;}
        .form-group label{
            display:block;margin-bottom:6px;font-size:.9rem;
            color:#555;font-weight:600;
        }
        .form-group input,.form-group select{
            width:100%;padding:10px 12px;border-radius:8px;
            border:2px solid #e5e7eb;font-size:.95rem;transition:all .2s ease;
            font-family:inherit;
        }
        .form-group input:focus,.form-group select:focus{outline:none;border-color:#0D1B2A;}
        .helper-text{font-size:.8rem;color:#6b7280;margin-top:4px;}
        .btn{
            padding:10px 18px;border-radius:8px;border:none;font-weight:600;
            cursor:pointer;transition:all .2s ease;font-size:.95rem;
        }
        .btn-primary{
            background:linear-gradient(135deg,#0D1B2A 0%,#7FD8BE 100%);
            color:white;
        }
        .btn-primary:hover{transform:translateY(-2px);box-shadow:0 5px 15px rgba(127,216,190,.4);}
        .btn-danger{background:#dc2626;color:white;}
        .btn-danger:hover{background:#b91c1c;}
        .btn-secondary{background:#6b7280;color:white;}
        .filters{
            display:grid;grid-template-columns:2fr 1fr 1fr auto;
            gap:10px;margin-bottom:15px;align-items:end;
        }
        .table-wrapper{overflow-x:auto;}
        table{width:100%;border-collapse:collapse;min-width:850px;}
        th,td{padding:10px 8px;border-bottom:1px solid #e5e7eb;font-size:.9rem;text-align:left;}
        th{
            background:#f9fafb;font-weight:700;color:#374151;
            text-transform:uppercase;font-size:.8rem;
        }
        tr:hover td{background:#f9fafb;}
        .badge{
            padding:4px 10px;border-radius:999px;font-size:.75rem;
            font-weight:600;display:inline-block;
        }
        .badge-tersedia{background:#dcfce7;color:#166534;}
        .badge-tidak{background:#fee2e2;color:#991b1b;}
        .actions{display:flex;gap:6px;}
        .actions a{text-decoration:none;}
        .btn-small{padding:6px 10px;font-size:.8rem;}
        @media(max-width:992px){.layout{grid-template-columns:1fr;}}
        @media(max-width:768px){
            .sidebar{transform:translateX(-100%);}
            .main-content{margin-left:0;}
            .filters{grid-template-columns:1fr;}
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
            <li><a href="manage_paket.php" class="active"><span>💎</span> Kelola Paket</a></li>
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
                <h1>💎 Kelola Paket Top Up</h1>
                <a href="dashboard.php" class="back-btn">← Kembali ke Dashboard</a>
            </div>

            <div class="layout">
                <!-- FORM PAKET -->
                <div class="card">
                    <div class="card-header">
                        <h2><?= $edit_paket ? 'Edit Paket' : 'Tambah Paket Baru' ?></h2>
                    </div>

                    <?php if (!empty($message)): ?>
                        <div class="alert <?= $message_type === 'success' ? 'success' : 'error' ?>">
                            <?= htmlspecialchars($message) ?>
                        </div>
                    <?php endif; ?>

                    <form method="POST">
                        <?php if ($edit_paket): ?>
                            <input type="hidden" name="id_paket" value="<?= (int)$edit_paket['id_paket'] ?>">
                        <?php endif; ?>

                        <div class="form-group">
                            <label>Game</label>
                            <select name="id_game" required>
                                <option value="">-- Pilih Game --</option>
                                <?php mysqli_data_seek($games_all, 0); ?>
                                <?php while($g = mysqli_fetch_assoc($games_all)): ?>
                                    <option value="<?= (int)$g['id_game'] ?>"
                                        <?= $edit_paket && $edit_paket['id_game'] == $g['id_game'] ? 'selected' : '' ?>>
                                        <?= htmlspecialchars($g['nama_game']) ?>
                                    </option>
                                <?php endwhile; ?>
                            </select>
                        </div>

                        <div class="form-group">
                            <label>Nama Paket</label>
                            <input type="text" name="nama_paket" required
                                   value="<?= $edit_paket ? htmlspecialchars($edit_paket['nama_paket']) : '' ?>">
                            <div class="helper-text">Contoh: 50 Diamonds, 100 UC, dll.</div>
                        </div>

                        <div class="form-group">
                            <label>Jumlah Diamond/Item</label>
                            <input type="number" name="jumlah_diamond" min="1" required
                                   value="<?= $edit_paket ? (int)$edit_paket['jumlah_diamond'] : '' ?>">
                        </div>

                        <div class="form-group">
                            <label>Harga (Rp)</label>
                            <input type="number" name="harga" min="1" required
                                   value="<?= $edit_paket ? (int)$edit_paket['harga'] : '' ?>">
                        </div>

                        <div class="form-group">
                            <label>Status</label>
                            <select name="status" required>
                                <option value="tersedia" <?= $edit_paket && $edit_paket['status'] === 'tersedia' ? 'selected' : '' ?>>Tersedia</option>
                                <option value="tidak_tersedia" <?= $edit_paket && $edit_paket['status'] === 'tidak_tersedia' ? 'selected' : '' ?>>Tidak Tersedia</option>
                            </select>
                        </div>

                        <button type="submit" name="save_paket" class="btn btn-primary">
                            <?= $edit_paket ? 'Simpan Perubahan' : 'Tambah Paket' ?>
                        </button>
                        <?php if ($edit_paket): ?>
                            <a href="manage_paket.php" class="btn btn-secondary" style="margin-left:10px;text-decoration:none;display:inline-block;">Batal Edit</a>
                        <?php endif; ?>
                    </form>
                </div>

                <!-- TABEL PAKET -->
                <div class="card">
                    <div class="card-header">
                        <h2>Daftar Paket</h2>
                    </div>

                    <form method="GET" class="filters">
                        <div class="form-group">
                            <label>Cari (paket / game)</label>
                            <input type="text" name="search" value="<?= htmlspecialchars($search) ?>">
                        </div>
                        <div class="form-group">
                            <label>Game</label>
                            <select name="game">
                                <option value="0">Semua Game</option>
                                <?php mysqli_data_seek($games_all, 0); ?>
                                <?php while($g = mysqli_fetch_assoc($games_all)): ?>
                                    <option value="<?= (int)$g['id_game'] ?>" <?= $filter_game == $g['id_game'] ? 'selected' : '' ?>>
                                        <?= htmlspecialchars($g['nama_game']) ?>
                                    </option>
                                <?php endwhile; ?>
                            </select>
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
                                    <th>Nama Paket</th>
                                    <th>Jumlah</th>
                                    <th>Harga (Rp)</th>
                                    <th>Status</th>
                                    <th>Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if ($paket_list && mysqli_num_rows($paket_list) > 0): ?>
                                    <?php while($p = mysqli_fetch_assoc($paket_list)): ?>
                                        <tr>
                                            <td><?= (int)$p['id_paket'] ?></td>
                                            <td><?= htmlspecialchars($p['nama_game']) ?></td>
                                            <td><?= htmlspecialchars($p['nama_paket']) ?></td>
                                            <td><?= (int)$p['jumlah_diamond'] ?></td>
                                            <td><strong><?= number_format($p['harga'], 0, ',', '.') ?></strong></td>
                                            <td>
                                                <span class="badge <?= $p['status'] === 'tersedia' ? 'badge-tersedia' : 'badge-tidak' ?>">
                                                    <?= htmlspecialchars(ucfirst(str_replace('_',' ',$p['status']))) ?>
                                                </span>
                                            </td>
                                            <td>
                                                <div class="actions">
                                                    <a href="manage_paket.php?edit=<?= (int)$p['id_paket'] ?>" class="btn btn-primary btn-small">Edit</a>
                                                    <a href="manage_paket.php?delete=<?= (int)$p['id_paket'] ?>"
                                                       class="btn btn-danger btn-small"
                                                       onclick="return confirm('Yakin ingin menghapus paket ini? Jika sudah digunakan transaksi, ubah status saja.');">
                                                        Hapus
                                                    </a>
                                                </div>
                                            </td>
                                        </tr>
                                    <?php endwhile; ?>
                                <?php else: ?>
                                    <tr>
                                        <td colspan="7" style="text-align:center;padding:20px;color:#6b7280;">
                                            Tidak ada data paket.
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


