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

// Tambah / Edit metode pembayaran
if (isset($_POST['save_metode'])) {
    $id_metode       = isset($_POST['id_metode']) ? (int)$_POST['id_metode'] : 0;
    $nama_metode     = mysqli_real_escape_string($conn, $_POST['nama_metode']);
    $jenis           = mysqli_real_escape_string($conn, $_POST['jenis']);
    $nomor_rekening  = mysqli_real_escape_string($conn, $_POST['nomor_rekening'] ?? '');
    $atas_nama       = mysqli_real_escape_string($conn, $_POST['atas_nama'] ?? '');
    $kode_pembayaran = mysqli_real_escape_string($conn, $_POST['kode_pembayaran'] ?? '');
    $instruksi       = mysqli_real_escape_string($conn, $_POST['instruksi'] ?? '');
    $status          = mysqli_real_escape_string($conn, $_POST['status']);
    $icon            = mysqli_real_escape_string($conn, $_POST['icon'] ?? '');

    if (empty($nama_metode) || empty($jenis) || empty($status)) {
        $message = "Nama metode, jenis, dan status wajib diisi.";
        $message_type = "error";
    } else {
        // Siapkan nilai yang boleh NULL
        $nomor_rekening_sql  = $nomor_rekening !== ''  ? "'$nomor_rekening'"  : "NULL";
        $atas_nama_sql       = $atas_nama !== ''       ? "'$atas_nama'"       : "NULL";
        $kode_pembayaran_sql = $kode_pembayaran !== '' ? "'$kode_pembayaran'" : "NULL";
        $instruksi_sql       = $instruksi !== ''       ? "'$instruksi'"       : "NULL";
        $icon_sql            = $icon !== ''            ? "'$icon'"            : "NULL";

        if ($id_metode > 0) {
            $sql = "UPDATE metode_pembayaran 
                    SET nama_metode = '$nama_metode',
                        jenis = '$jenis',
                        nomor_rekening = $nomor_rekening_sql,
                        atas_nama = $atas_nama_sql,
                        kode_pembayaran = $kode_pembayaran_sql,
                        instruksi = $instruksi_sql,
                        status = '$status',
                        icon = $icon_sql
                    WHERE id_metode = $id_metode";
        } else {
            $sql = "INSERT INTO metode_pembayaran 
                        (nama_metode, jenis, nomor_rekening, atas_nama, kode_pembayaran, instruksi, status, icon)
                    VALUES
                        ('$nama_metode', '$jenis', $nomor_rekening_sql, $atas_nama_sql, 
                         $kode_pembayaran_sql, $instruksi_sql, '$status', $icon_sql)";
        }

        if (mysqli_query($conn, $sql)) {
            $message = $id_metode > 0 ? "Metode pembayaran berhasil diupdate." : "Metode pembayaran baru berhasil ditambahkan.";
            $message_type = "success";
        } else {
            $message = "Terjadi kesalahan: " . mysqli_error($conn);
            $message_type = "error";
        }
    }
}

// Hapus metode pembayaran
if (isset($_GET['delete'])) {
    $id_delete = (int)$_GET['delete'];

    // Cek apakah sudah digunakan transaksi
    $cek_trx = mysqli_query($conn, "SELECT COUNT(*) as total FROM transaksi WHERE id_metode = $id_delete");
    $total_trx = mysqli_fetch_assoc($cek_trx)['total'] ?? 0;

    if ($total_trx > 0) {
        $message = "Metode ini sudah digunakan pada transaksi sehingga tidak dapat dihapus. Ubah status menjadi nonaktif saja.";
        $message_type = "error";
    } else {
        if (mysqli_query($conn, "DELETE FROM metode_pembayaran WHERE id_metode = $id_delete")) {
            $message = "Metode pembayaran berhasil dihapus.";
            $message_type = "success";
        } else {
            $message = "Gagal menghapus metode: " . mysqli_error($conn);
            $message_type = "error";
        }
    }
}

// Ambil data untuk edit
$edit_metode = null;
if (isset($_GET['edit'])) {
    $id_edit = (int)$_GET['edit'];
    $res_edit = mysqli_query($conn, "SELECT * FROM metode_pembayaran WHERE id_metode = $id_edit");
    if ($res_edit && mysqli_num_rows($res_edit) > 0) {
        $edit_metode = mysqli_fetch_assoc($res_edit);
    }
}

// Filter & pencarian daftar metode
$search        = isset($_GET['search']) ? mysqli_real_escape_string($conn, $_GET['search']) : '';
$filter_status = isset($_GET['status']) ? $_GET['status'] : 'all';
$filter_jenis  = isset($_GET['jenis']) ? $_GET['jenis'] : 'all';

$where = "WHERE 1=1";
if (!empty($search)) {
    $where .= " AND (nama_metode LIKE '%$search%' OR jenis LIKE '%$search%' OR nomor_rekening LIKE '%$search%')";
}
if ($filter_status !== 'all') {
    $where .= " AND status = '$filter_status'";
}
if ($filter_jenis !== 'all') {
    $where .= " AND jenis = '$filter_jenis'";
}

$metode_list = mysqli_query($conn, "
    SELECT * 
    FROM metode_pembayaran
    $where
    ORDER BY jenis, nama_metode
");
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kelola Metode Pembayaran - Admin</title>
    <style>
        * { margin:0; padding:0; box-sizing:border-box; }
        body {
            font-family:'Segoe UI',Tahoma,Geneva,Verdana,sans-serif;
            background:linear-gradient(135deg,#0D1B2A 0%,#7FD8BE 100%);
        }
        .sidebar {
            position:fixed; left:0; top:0; width:250px; height:100vh;
            background:linear-gradient(135deg,#0D1B2A 0%,#7FD8BE 100%);
            padding:20px; color:white; overflow-y:auto; z-index:1000;
        }
        .sidebar-header {
            text-align:center; padding:20px 0;
            border-bottom:1px solid rgba(255,255,255,0.2); margin-bottom:30px;
        }
        .sidebar-header h2 { font-size:1.5rem; margin-bottom:5px; }
        .sidebar-header p { font-size:0.85rem; opacity:0.8; }
        .sidebar-menu { list-style:none; }
        .sidebar-menu li { margin-bottom:10px; }
        .sidebar-menu a {
            display:flex; align-items:center; padding:12px 15px;
            color:white; text-decoration:none; border-radius:8px;
            transition:all 0.3s ease;
        }
        .sidebar-menu a span { margin-right:10px; font-size:1.2rem; }
        .sidebar-menu a:hover,
        .sidebar-menu a.active {
            background:rgba(255,255,255,0.2); transform:translateX(5px);
        }
        .main-content { margin-left:250px; padding:20px; }
        .container { max-width:1300px; margin:0 auto; }
        .header {
            background:white; padding:25px 30px; border-radius:12px;
            margin-bottom:25px; box-shadow:0 2px 10px rgba(0,0,0,0.05);
            display:flex; justify-content:space-between; align-items:center;
        }
        .header h1 { color:#333; font-size:1.8rem; }
        .back-btn {
            padding:10px 20px; background:linear-gradient(135deg,#0D1B2A 0%,#7FD8BE 100%);
            color:white; text-decoration:none; border-radius:8px; font-weight:600;
            transition:all 0.3s ease;
        }
        .back-btn:hover { transform:translateY(-2px); box-shadow:0 5px 15px rgba(127,216,190,0.4); }
        .layout { display:grid; grid-template-columns:1.2fr 2fr; gap:20px; }
        .card {
            background:white; border-radius:12px; padding:20px 25px;
            box-shadow:0 2px 10px rgba(0,0,0,0.05);
        }
        .card-header {
            margin-bottom:20px; padding-bottom:15px; border-bottom:2px solid #f0f0f0;
            display:flex; justify-content:space-between; align-items:center;
        }
        .card-header h2 { font-size:1.3rem; color:#333; }
        .alert {
            padding:12px 15px; border-radius:8px; margin-bottom:15px; font-size:0.9rem;
        }
        .alert.success { background:#d1fae5; color:#065f46; border:1px solid #6ee7b7; }
        .alert.error { background:#fee2e2; color:#991b1b; border:1px solid #fecaca; }
        .form-group { margin-bottom:15px; }
        .form-group label {
            display:block; margin-bottom:6px; font-size:0.9rem;
            color:#555; font-weight:600;
        }
        .form-group input,
        .form-group select,
        .form-group textarea {
            width:100%; padding:10px 12px; border-radius:8px;
            border:2px solid #e5e7eb; font-size:0.95rem; transition:all 0.2s ease;
            font-family:inherit;
        }
        .form-group textarea { min-height:80px; resize:vertical; }
        .form-group input:focus,
        .form-group select:focus,
        .form-group textarea:focus {
            outline:none; border-color:#0D1B2A;
        }
        .helper-text { font-size:0.8rem; color:#6b7280; margin-top:4px; }
        .btn {
            padding:10px 18px; border-radius:8px; border:none;
            font-weight:600; cursor:pointer; transition:all 0.2s ease;
            font-size:0.95rem;
        }
        .btn-primary {
            background:linear-gradient(135deg,#0D1B2A 0%,#7FD8BE 100%);
            color:white;
        }
        .btn-primary:hover { transform:translateY(-2px); box-shadow:0 5px 15px rgba(127,216,190,0.4); }
        .btn-danger { background:#dc2626; color:white; }
        .btn-danger:hover { background:#b91c1c; }
        .btn-secondary { background:#6b7280; color:white; }
        .filters {
            display:grid; grid-template-columns:2fr 1fr 1fr auto;
            gap:10px; margin-bottom:15px; align-items:end;
        }
        .table-wrapper { overflow-x:auto; }
        table { width:100%; border-collapse:collapse; min-width:900px; }
        th,td { padding:10px 8px; border-bottom:1px solid #e5e7eb; font-size:0.9rem; text-align:left; }
        th {
            background:#f9fafb; font-weight:700; color:#374151;
            text-transform:uppercase; font-size:0.8rem;
        }
        tr:hover td { background:#f9fafb; }
        .badge {
            padding:4px 10px; border-radius:999px; font-size:0.75rem;
            font-weight:600; display:inline-block;
        }
        .badge-aktif { background:#dcfce7; color:#166534; }
        .badge-nonaktif { background:#fee2e2; color:#991b1b; }
        .actions { display:flex; gap:6px; }
        .actions a { text-decoration:none; }
        .btn-small { padding:6px 10px; font-size:0.8rem; }
        @media(max-width:992px){ .layout{grid-template-columns:1fr;} }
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
            <li><a href="manage_paket.php"><span>💎</span> Kelola Paket</a></li>
            <li><a href="manage_metode.php" class="active"><span>💳</span> Metode Pembayaran</a></li>
            <li><a href="manage_users.php"><span>👥</span> Kelola User</a></li>
            <li><a href="reports.php"><span>📈</span> Laporan</a></li>
            <li><a href="logout.php"><span>🚪</span> Logout</a></li>
        </ul>
    </aside>

    <!-- MAIN CONTENT -->
    <div class="main-content">
        <div class="container">
            <div class="header">
                <h1>💳 Kelola Metode Pembayaran</h1>
                <a href="dashboard.php" class="back-btn">← Kembali ke Dashboard</a>
            </div>

            <div class="layout">
                <!-- FORM METODE -->
                <div class="card">
                    <div class="card-header">
                        <h2><?= $edit_metode ? 'Edit Metode' : 'Tambah Metode Baru' ?></h2>
                    </div>

                    <?php if (!empty($message)): ?>
                        <div class="alert <?= $message_type === 'success' ? 'success' : 'error' ?>">
                            <?= htmlspecialchars($message) ?>
                        </div>
                    <?php endif; ?>

                    <form method="POST">
                        <?php if ($edit_metode): ?>
                            <input type="hidden" name="id_metode" value="<?= (int)$edit_metode['id_metode'] ?>">
                        <?php endif; ?>

                        <div class="form-group">
                            <label>Nama Metode</label>
                            <input type="text" name="nama_metode" required
                                   value="<?= $edit_metode ? htmlspecialchars($edit_metode['nama_metode']) : '' ?>">
                        </div>

                        <div class="form-group">
                            <label>Jenis</label>
                            <select name="jenis" required>
                                <?php
                                $jenis_options = ['transfer' => 'Transfer Bank', 'e-wallet' => 'E-Wallet', 'pulsa' => 'Pulsa'];
                                $current_jenis = $edit_metode['jenis'] ?? 'transfer';
                                foreach ($jenis_options as $val => $label):
                                ?>
                                    <option value="<?= $val ?>" <?= $current_jenis === $val ? 'selected' : '' ?>>
                                        <?= $label ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div class="form-group">
                            <label>Nomor Rekening / No. Tujuan (Opsional)</label>
                            <input type="text" name="nomor_rekening"
                                   value="<?= $edit_metode ? htmlspecialchars($edit_metode['nomor_rekening']) : '' ?>">
                        </div>

                        <div class="form-group">
                            <label>Atas Nama (Opsional)</label>
                            <input type="text" name="atas_nama"
                                   value="<?= $edit_metode ? htmlspecialchars($edit_metode['atas_nama']) : '' ?>">
                        </div>

                        <div class="form-group">
                            <label>Kode Pembayaran (Opsional)</label>
                            <input type="text" name="kode_pembayaran"
                                   value="<?= $edit_metode ? htmlspecialchars($edit_metode['kode_pembayaran']) : '' ?>">
                            <div class="helper-text">Boleh dikosongkan jika channel tidak membutuhkan kode unik.</div>
                        </div>

                        <div class="form-group">
                            <label>Instruksi Pembayaran (Opsional)</label>
                            <textarea name="instruksi"><?= $edit_metode ? htmlspecialchars($edit_metode['instruksi']) : '' ?></textarea>
                        </div>

                        <div class="form-group">
                            <label>Icon (Opsional)</label>
                            <input type="text" name="icon"
                                   value="<?= $edit_metode ? htmlspecialchars($edit_metode['icon']) : '' ?>">
                            <div class="helper-text">Bisa isi nama file gambar atau nama class icon.</div>
                        </div>

                        <div class="form-group">
                            <label>Status</label>
                            <select name="status" required>
                                <option value="aktif" <?= $edit_metode && $edit_metode['status'] === 'aktif' ? 'selected' : '' ?>>Aktif</option>
                                <option value="nonaktif" <?= $edit_metode && $edit_metode['status'] === 'nonaktif' ? 'selected' : '' ?>>Nonaktif</option>
                            </select>
                        </div>

                        <button type="submit" name="save_metode" class="btn btn-primary">
                            <?= $edit_metode ? 'Simpan Perubahan' : 'Tambah Metode' ?>
                        </button>
                        <?php if ($edit_metode): ?>
                            <a href="manage_metode.php" class="btn btn-secondary" style="margin-left:10px; text-decoration:none; display:inline-block;">Batal Edit</a>
                        <?php endif; ?>
                    </form>
                </div>

                <!-- TABEL METODE -->
                <div class="card">
                    <div class="card-header">
                        <h2>Daftar Metode Pembayaran</h2>
                    </div>

                    <form method="GET" class="filters">
                        <div class="form-group">
                            <label>Cari (metode / rekening)</label>
                            <input type="text" name="search" value="<?= htmlspecialchars($search) ?>">
                        </div>
                        <div class="form-group">
                            <label>Jenis</label>
                            <select name="jenis">
                                <option value="all" <?= $filter_jenis === 'all' ? 'selected' : '' ?>>Semua</option>
                                <option value="transfer" <?= $filter_jenis === 'transfer' ? 'selected' : '' ?>>Transfer</option>
                                <option value="e-wallet" <?= $filter_jenis === 'e-wallet' ? 'selected' : '' ?>>E-Wallet</option>
                                <option value="pulsa" <?= $filter_jenis === 'pulsa' ? 'selected' : '' ?>>Pulsa</option>
                            </select>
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
                                    <th>Nama Metode</th>
                                    <th>Jenis</th>
                                    <th>Rekening / Tujuan</th>
                                    <th>Atas Nama</th>
                                    <th>Status</th>
                                    <th>Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if ($metode_list && mysqli_num_rows($metode_list) > 0): ?>
                                    <?php while($m = mysqli_fetch_assoc($metode_list)): ?>
                                        <tr>
                                            <td><?= (int)$m['id_metode'] ?></td>
                                            <td><?= htmlspecialchars($m['nama_metode']) ?></td>
                                            <td><?= htmlspecialchars($m['jenis']) ?></td>
                                            <td><?= htmlspecialchars($m['nomor_rekening'] ?? '-') ?></td>
                                            <td><?= htmlspecialchars($m['atas_nama'] ?? '-') ?></td>
                                            <td>
                                                <span class="badge <?= $m['status'] === 'aktif' ? 'badge-aktif' : 'badge-nonaktif' ?>">
                                                    <?= htmlspecialchars(ucfirst($m['status'])) ?>
                                                </span>
                                            </td>
                                            <td>
                                                <div class="actions">
                                                    <a href="manage_metode.php?edit=<?= (int)$m['id_metode'] ?>" class="btn btn-primary btn-small">Edit</a>
                                                    <a href="manage_metode.php?delete=<?= (int)$m['id_metode'] ?>"
                                                       class="btn btn-danger btn-small"
                                                       onclick="return confirm('Yakin ingin menghapus metode ini? Jika sudah digunakan transaksi, ubah status saja.');">
                                                        Hapus
                                                    </a>
                                                </div>
                                            </td>
                                        </tr>
                                    <?php endwhile; ?>
                                <?php else: ?>
                                    <tr>
                                        <td colspan="7" style="text-align:center; padding:20px; color:#6b7280;">
                                            Tidak ada data metode pembayaran.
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


