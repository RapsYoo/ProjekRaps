<?php
session_start();
include '../config.php';

// Filter
$filter_status = isset($_GET['status']) ? $_GET['status'] : 'all';
$filter_game = isset($_GET['game']) ? $_GET['game'] : 'all';
$search = isset($_GET['search']) ? mysqli_real_escape_string($conn, $_GET['search']) : '';

// Build query
$where = "WHERE 1=1";

if ($filter_status != 'all') {
    $where .= " AND t.status_transaksi = '$filter_status'";
}

if ($filter_game != 'all') {
    $where .= " AND t.id_game = '$filter_game'";
}

if (!empty($search)) {
    $where .= " AND (t.kode_transaksi LIKE '%$search%' OR u.nama LIKE '%$search%' OR t.player_id LIKE '%$search%')";
}

// Pagination
$limit = 20;
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$offset = ($page - 1) * $limit;

// Count total
$count_query = "SELECT COUNT(*) as total FROM transaksi t 
                JOIN users u ON t.id_user = u.id_user 
                $where";
$count_result = mysqli_query($conn, $count_query);
$total_rows = mysqli_fetch_assoc($count_result)['total'];
$total_pages = ceil($total_rows / $limit);

// Get transactions
$query = "SELECT 
    t.*,
    u.nama as nama_user,
    u.email as email_user,
    g.nama_game,
    p.jumlah_diamond,
    m.nama_metode
FROM transaksi t
JOIN users u ON t.id_user = u.id_user
JOIN games g ON t.id_game = g.id_game
JOIN paket_topup p ON t.id_paket = p.id_paket
JOIN metode_pembayaran m ON t.id_metode = m.id_metode
$where
ORDER BY t.tanggal_transaksi DESC
LIMIT $limit OFFSET $offset";

$result = mysqli_query($conn, $query);

// Get games for filter
$games = mysqli_query($conn, "SELECT * FROM games ORDER BY nama_game");

// Action: Update Status Manual
if (isset($_POST['update_status'])) {
    $id_transaksi = mysqli_real_escape_string($conn, $_POST['id_transaksi']);
    $new_status = mysqli_real_escape_string($conn, $_POST['new_status']);
    
    $update = "UPDATE transaksi SET status_transaksi = '$new_status' WHERE id_transaksi = '$id_transaksi'";
    
    if (mysqli_query($conn, $update)) {
        echo "<script>alert('Status berhasil diupdate!'); window.location='';</script>";
    }
}

// Action: Delete Transaction
if (isset($_GET['delete'])) {
    $id = mysqli_real_escape_string($conn, $_GET['delete']);
    $delete = "DELETE FROM transaksi WHERE id_transaksi = '$id'";
    
    if (mysqli_query($conn, $delete)) {
        echo "<script>alert('Transaksi berhasil dihapus!'); window.location='manage_transactions.php';</script>";
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kelola Transaksi - Admin</title>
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

        /* SIDEBAR STYLES */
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
            max-width: 1400px;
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

        .filters {
            background: white;
            padding: 20px;
            border-radius: 12px;
            margin-bottom: 20px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
        }

        .filters form {
            display: grid;
            grid-template-columns: 2fr 1fr 1fr auto auto;
            gap: 15px;
            align-items: end;
        }

        .form-group {
            display: flex;
            flex-direction: column;
        }

        .form-group label {
            font-size: 0.85rem;
            color: #666;
            margin-bottom: 5px;
            font-weight: 600;
        }

        .form-group input,
        .form-group select {
            padding: 10px 15px;
            border: 2px solid #e0e0e0;
            border-radius: 8px;
            font-size: 0.95rem;
            transition: all 0.3s ease;
        }

        .form-group input:focus,
        .form-group select:focus {
            outline: none;
            border-color: #667eea;
        }

        .btn {
            padding: 10px 20px;
            border: none;
            border-radius: 8px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
            font-size: 0.95rem;
        }

        .btn-primary {
            background: linear-gradient(135deg, #0D1B2A 0%, #7FD8BE 100%);
            color: white;
        }

        .btn-primary:hover {
            background: linear-gradient(135deg, #0D1B2A 0%, #7FD8BE 100%);
            transform: translateY(-2px);
        }

        .btn-secondary {
            background: #6c757d;
            color: white;
        }

        .btn-secondary:hover {
            background: #5a6268;
        }

        .stats {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 15px;
            margin-bottom: 20px;
        }

        .stat-card {
            background: white;
            padding: 20px;
            border-radius: 10px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
            text-align: center;
        }

        .stat-card .label {
            font-size: 0.85rem;
            color: #999;
            margin-bottom: 8px;
        }

        .stat-card .value {
            font-size: 1.5rem;
            font-weight: 700;
            color: #333;
        }

        .card {
            background: white;
            border-radius: 12px;
            padding: 20px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
        }

        .table-container {
            overflow-x: auto;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            min-width: 1000px;
        }

        th {
            background: #f8f9fa;
            padding: 15px;
            text-align: left;
            font-weight: 600;
            color: #333;
            font-size: 0.9rem;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        td {
            padding: 15px;
            border-bottom: 1px solid #f0f0f0;
            color: #666;
        }

        tr:hover {
            background: #f8f9fa;
        }

        .badge {
            padding: 5px 12px;
            border-radius: 20px;
            font-size: 0.75rem;
            font-weight: 600;
            text-transform: uppercase;
            display: inline-block;
        }

        .badge.pending { background: #fff3cd; color: #856404; }
        .badge.verifikasi { background: #cfe2ff; color: #084298; }
        .badge.success { background: #d1e7dd; color: #0f5132; }
        .badge.failed { background: #f8d7da; color: #842029; }
        .badge.dibatalkan { background: #e2e3e5; color: #41464b; }

        .actions {
            display: flex;
            gap: 8px;
        }

        .btn-action {
            padding: 6px 12px;
            border: none;
            border-radius: 5px;
            font-size: 0.8rem;
            cursor: pointer;
            transition: all 0.3s ease;
            text-decoration: none;
            color: white;
            display: inline-block;
        }

        .btn-view {
            background: #17a2b8;
        }

        .btn-view:hover {
            background: #138496;
        }

        .btn-edit {
            background: #ffc107;
            color: #333;
        }

        .btn-edit:hover {
            background: #e0a800;
        }

        .btn-delete {
            background: #dc3545;
        }

        .btn-delete:hover {
            background: #c82333;
        }

        .pagination {
            display: flex;
            justify-content: center;
            align-items: center;
            gap: 10px;
            margin-top: 20px;
            padding: 20px;
        }

        .pagination a,
        .pagination span {
            padding: 8px 15px;
            border: 2px solid #e0e0e0;
            border-radius: 5px;
            text-decoration: none;
            color: #333;
            transition: all 0.3s ease;
        }

        .pagination a:hover {
            background: linear-gradient(135deg, #0D1B2A 0%, #7FD8BE 100%);
            color: white;
            border-color: #0D1B2A;
        }

        .pagination .active {
            background: #667eea;
            color: white;
            border-color: #667eea;
        }

        .modal {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0,0,0,0.7);
            z-index: 1000;
            justify-content: center;
            align-items: center;
        }

        .modal.active {
            display: flex;
        }

        .modal-content {
            background: white;
            padding: 30px;
            border-radius: 12px;
            max-width: 500px;
            width: 90%;
        }

        .modal-header {
            margin-bottom: 20px;
        }

        .modal-header h3 {
            color: #333;
        }

        .modal-actions {
            display: flex;
            gap: 10px;
            margin-top: 20px;
        }

        @media (max-width: 768px) {
            .sidebar {
                transform: translateX(-100%);
            }

            .main-content {
                margin-left: 0;
            }

            .filters form {
                grid-template-columns: 1fr;
            }

            .header {
                flex-direction: column;
                gap: 15px;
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
            <li><a href="manage_transactions.php" class="active"><span>📋</span> Transaksi</a></li>
            <li><a href="manage_games.php"><span>🎮</span> Kelola Game</a></li>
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
                <h1>📋 Kelola Transaksi</h1>
                <a href="dashboard.php" class="back-btn">← Kembali ke Dashboard</a>
            </div>

            <div class="stats">
                <div class="stat-card">
                    <div class="label">Total Transaksi</div>
                    <div class="value"><?= number_format($total_rows) ?></div>
                </div>
                <?php
                $stats_query = "SELECT status_transaksi, COUNT(*) as total FROM transaksi GROUP BY status_transaksi";
                $stats_result = mysqli_query($conn, $stats_query);
                while($stat = mysqli_fetch_assoc($stats_result)):
                ?>
                <div class="stat-card">
                    <div class="label"><?= ucfirst($stat['status_transaksi']) ?></div>
                    <div class="value"><?= number_format($stat['total']) ?></div>
                </div>
                <?php endwhile; ?>
            </div>

            <div class="filters">
                <form method="GET">
                    <div class="form-group">
                        <label>Cari Transaksi</label>
                        <input type="text" name="search" placeholder="Kode transaksi, nama user, player ID..." value="<?= htmlspecialchars($search) ?>">
                    </div>
                    <div class="form-group">
                        <label>Status</label>
                        <select name="status">
                            <option value="all" <?= $filter_status == 'all' ? 'selected' : '' ?>>Semua Status</option>
                            <option value="pending" <?= $filter_status == 'pending' ? 'selected' : '' ?>>Pending</option>
                            <option value="success" <?= $filter_status == 'success' ? 'selected' : '' ?>>Success</option>
                            <option value="failed" <?= $filter_status == 'failed' ? 'selected' : '' ?>>Failed</option>
                            <option value="dibatalkan" <?= $filter_status == 'dibatalkan' ? 'selected' : '' ?>>Dibatalkan</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Game</label>
                        <select name="game">
                            <option value="all">Semua Game</option>
                            <?php while($game = mysqli_fetch_assoc($games)): ?>
                            <option value="<?= $game['id_game'] ?>" <?= $filter_game == $game['id_game'] ? 'selected' : '' ?>>
                                <?= htmlspecialchars($game['nama_game']) ?>
                            </option>
                            <?php endwhile; ?>
                        </select>
                    </div>
                    <button type="submit" class="btn btn-primary">🔍 Filter</button>
                    <a href="manage_transactions.php" class="btn btn-secondary">Reset</a>
                </form>
            </div>

            <div class="card">
                <div class="table-container">
                    <table>
                        <thead>
                            <tr>
                                <th>Kode Transaksi</th>
                                <th>User</th>
                                <th>Game</th>
                                <th>Player ID</th>
                                <th>Diamond</th>
                                <th>Total</th>
                                <th>Metode</th>
                                <th>Status</th>
                                <th>Tanggal</th>
                                <th>Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if(mysqli_num_rows($result) > 0): ?>
                                <?php while($row = mysqli_fetch_assoc($result)): ?>
                                <tr>
                                    <td><strong><?= htmlspecialchars($row['kode_transaksi']) ?></strong></td>
                                    <td>
                                        <?= htmlspecialchars($row['nama_user']) ?><br>
                                        <small style="color: #999;"><?= htmlspecialchars($row['email_user']) ?></small>
                                    </td>
                                    <td><?= htmlspecialchars($row['nama_game']) ?></td>
                                    <td>
                                        <?= htmlspecialchars($row['player_id']) ?><br>
                                        <?php if(!empty($row['player_nickname'])): ?>
                                        <small style="color: #999;"><?= htmlspecialchars($row['player_nickname']) ?></small>
                                        <?php endif; ?>
                                    </td>
                                    <td><?= number_format($row['jumlah_diamond']) ?></td>
                                    <td><strong>Rp <?= number_format($row['total_harga'], 0, ',', '.') ?></strong></td>
                                    <td><?= htmlspecialchars($row['nama_metode']) ?></td>
                                    <td><span class="badge <?= $row['status_transaksi'] ?>"><?= $row['status_transaksi'] ?></span></td>
                                    <td><?= date('d/m/Y H:i', strtotime($row['tanggal_transaksi'])) ?></td>
                                    <td>
                                        <div class="actions">
                                            <button class="btn-action btn-edit" onclick="editStatus(<?= $row['id_transaksi'] ?>, '<?= $row['status_transaksi'] ?>')">✏️</button>
                                            <a href="?delete=<?= $row['id_transaksi'] ?>" class="btn-action btn-delete" onclick="return confirm('Yakin hapus transaksi ini?')">🗑️</a>
                                        </div>
                                    </td>
                                </tr>
                                <?php endwhile; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="10" style="text-align: center; padding: 40px; color: #999;">
                                        Tidak ada transaksi ditemukan
                                    </td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>

                <?php if($total_pages > 1): ?>
                <div class="pagination">
                    <?php if($page > 1): ?>
                        <a href="?page=<?= $page-1 ?>&status=<?= $filter_status ?>&game=<?= $filter_game ?>&search=<?= $search ?>">« Prev</a>
                    <?php endif; ?>

                    <?php for($i = 1; $i <= $total_pages; $i++): ?>
                        <?php if($i == $page): ?>
                            <span class="active"><?= $i ?></span>
                        <?php else: ?>
                            <a href="?page=<?= $i ?>&status=<?= $filter_status ?>&game=<?= $filter_game ?>&search=<?= $search ?>"><?= $i ?></a>
                        <?php endif; ?>
                    <?php endfor; ?>

                    <?php if($page < $total_pages): ?>
                        <a href="?page=<?= $page+1 ?>&status=<?= $filter_status ?>&game=<?= $filter_game ?>&search=<?= $search ?>">Next »</a>
                    <?php endif; ?>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- Modal Edit Status -->
    <div class="modal" id="editModal">
        <div class="modal-content">
            <div class="modal-header">
                <h3>Ubah Status Transaksi</h3>
            </div>
            <form method="POST">
                <input type="hidden" name="id_transaksi" id="editId">
                <div class="form-group">
                    <label>Status Baru</label>
                    <select name="new_status" id="editStatus" style="width: 100%; padding: 10px; border: 2px solid #e0e0e0; border-radius: 8px;">
                        <option value="pending">Pending</option>
                        <option value="verifikasi">Verifikasi</option>
                        <option value="success">Success</option>
                        <option value="failed">Failed</option>
                        <option value="dibatalkan">Dibatalkan</option>
                    </select>
                </div>
                <div class="modal-actions">
                    <button type="button" class="btn btn-secondary" onclick="closeModal()">Batal</button>
                    <button type="submit" name="update_status" class="btn btn-primary">Simpan</button>
                </div>
            </form>
        </div>
    </div>

    <script>
        function editStatus(id, currentStatus) {
            document.getElementById('editId').value = id;
            document.getElementById('editStatus').value = currentStatus;
            document.getElementById('editModal').classList.add('active');
        }

        function closeModal() {
            document.getElementById('editModal').classList.remove('active');
        }

        function viewDetail(id) {
            window.location.href = 'view_transaction.php?id=' + id;
        }

        document.getElementById('editModal').addEventListener('click', function(e) {
            if (e.target === this) {
                closeModal();
            }
        });
    </script>
</body>
</html>