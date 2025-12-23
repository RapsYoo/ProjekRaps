<?php
session_start();
include '../config.php';

// Pastikan admin sudah login (sesuaikan dengan sistem auth Anda)
// if (!isset($_SESSION['role']) || $_SESSION['role'] != 'admin') {
//     header("Location: ../login.php");
//     exit;
// }

// AUTO-CANCEL: Batalkan transaksi waiting yang sudah expired
mysqli_query($conn, "
    UPDATE transaksi 
    SET status_transaksi = 'dibatalkan',
        catatan = 'Transaksi dibatalkan otomatis karena melewati batas waktu pembayaran (24 jam)'
    WHERE status_transaksi = 'waiting' 
    AND expired_at < NOW()
    AND expired_at IS NOT NULL
");

// === STATISTIK UMUM ===
// Total transaksi
$q_total_transaksi = mysqli_query($conn, "SELECT COUNT(*) as total FROM transaksi");
$total_transaksi = mysqli_fetch_assoc($q_total_transaksi)['total'];

// Total pendapatan (transaksi success)
$q_total_pendapatan = mysqli_query($conn, "SELECT SUM(total_harga) as total FROM transaksi WHERE status_transaksi = 'success'");
$total_pendapatan = mysqli_fetch_assoc($q_total_pendapatan)['total'] ?? 0;

// Total user
$q_total_users = mysqli_query($conn, "SELECT COUNT(*) as total FROM users");
$total_users = mysqli_fetch_assoc($q_total_users)['total'];

// Transaksi waiting (belum upload bukti)
$q_waiting = mysqli_query($conn, "SELECT COUNT(*) as total FROM transaksi WHERE status_transaksi = 'waiting'");
$transaksi_waiting = mysqli_fetch_assoc($q_waiting)['total'];

// Transaksi pending (sudah upload bukti, menunggu verifikasi)
$q_pending = mysqli_query($conn, "SELECT COUNT(*) as total FROM transaksi WHERE status_transaksi = 'pending'");
$transaksi_pending = mysqli_fetch_assoc($q_pending)['total'];

// Transaksi success
$q_success = mysqli_query($conn, "SELECT COUNT(*) as total FROM transaksi WHERE status_transaksi = 'success'");
$transaksi_success = mysqli_fetch_assoc($q_success)['total'];

// Transaksi failed
$q_failed = mysqli_query($conn, "SELECT COUNT(*) as total FROM transaksi WHERE status_transaksi = 'failed'");
$transaksi_failed = mysqli_fetch_assoc($q_failed)['total'];

// === TRANSAKSI TERBARU ===
$q_transaksi_terbaru = mysqli_query($conn, "
    SELECT 
        t.*,
        u.nama as nama_user,
        g.nama_game,
        p.jumlah_diamond,
        m.nama_metode
    FROM transaksi t
    JOIN users u ON t.id_user = u.id_user
    JOIN games g ON t.id_game = g.id_game
    JOIN paket_topup p ON t.id_paket = p.id_paket
    JOIN metode_pembayaran m ON t.id_metode = m.id_metode
    ORDER BY t.tanggal_transaksi DESC
    LIMIT 10
");

// === GAME TERPOPULER ===
$q_game_populer = mysqli_query($conn, "
    SELECT 
        g.nama_game,
        COUNT(t.id_transaksi) as total_transaksi,
        SUM(t.total_harga) as total_pendapatan
    FROM transaksi t
    JOIN games g ON t.id_game = g.id_game
    WHERE t.status_transaksi = 'success'
    GROUP BY g.id_game
    ORDER BY total_transaksi DESC
    LIMIT 5
");

// === PENDAPATAN HARIAN (7 hari terakhir) ===
$q_pendapatan_harian = mysqli_query($conn, "
    SELECT 
        DATE(tanggal_transaksi) as tanggal,
        COUNT(*) as jumlah_transaksi,
        SUM(total_harga) as total
    FROM transaksi
    WHERE status_transaksi = 'success'
    AND tanggal_transaksi >= DATE_SUB(CURDATE(), INTERVAL 7 DAY)
    GROUP BY DATE(tanggal_transaksi)
    ORDER BY tanggal ASC
");

$pendapatan_chart = [];
while($row = mysqli_fetch_assoc($q_pendapatan_harian)) {
    $pendapatan_chart[] = [
        'tanggal' => date('d M', strtotime($row['tanggal'])),
        'total' => $row['total'],
        'jumlah' => $row['jumlah_transaksi']
    ];
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard - RapsStore</title>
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

        .main-content {
            margin-left: 250px;
            padding: 30px;
        }

        .top-bar {
            background: white;
            padding: 20px 30px;
            border-radius: 12px;
            margin-bottom: 30px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .top-bar h1 {
            color: #333;
            font-size: 1.8rem;
        }

        .user-info {
            display: flex;
            align-items: center;
            gap: 15px;
        }

        .user-avatar {
            width: 45px;
            height: 45px;
            border-radius: 50%;
            background: linear-gradient(135deg, #0D1B2A 0%, #7FD8BE 100%);
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-weight: bold;
            font-size: 1.2rem;
        }

        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }

        .stat-card {
            background: white;
            padding: 25px;
            border-radius: 12px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
            transition: all 0.3s ease;
            position: relative;
            overflow: hidden;
        }

        .stat-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            width: 4px;
            height: 100%;
            background: linear-gradient(135deg, #0D1B2A 0%, #7FD8BE 100%);
        }

        .stat-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 5px 20px rgba(0,0,0,0.1);
        }

        .stat-icon {
            width: 50px;
            height: 50px;
            border-radius: 10px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.5rem;
            margin-bottom: 15px;
        }

        .stat-card.blue .stat-icon { background: #e3f2fd; color: #2196f3; }
        .stat-card.green .stat-icon { background: #e8f5e9; color: #4caf50; }
        .stat-card.orange .stat-icon { background: #fff3e0; color: #ff9800; }
        .stat-card.purple .stat-icon { background: #f3e5f5; color: #9c27b0; }
        .stat-card.red .stat-icon { background: #ffebee; color: #f44336; }
        .stat-card.green .stat-icon { background: #e8f5e9; color: #4caf50; }

        .stat-card h3 {
            color: #999;
            font-size: 0.85rem;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            margin-bottom: 8px;
        }

        .stat-card .value {
            color: #333;
            font-size: 2rem;
            font-weight: 700;
        }

        .content-grid {
            display: grid;
            grid-template-columns: 2fr 1fr;
            gap: 20px;
            margin-bottom: 30px;
        }

        .card {
            background: white;
            padding: 25px;
            border-radius: 12px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
        }

        .card-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
            padding-bottom: 15px;
            border-bottom: 2px solid #f0f0f0;
        }

        .card-header h2 {
            color: #333;
            font-size: 1.3rem;
        }

        .card-header a {
            color: #667eea;
            text-decoration: none;
            font-size: 0.9rem;
            font-weight: 600;
        }

        .card-header a:hover {
            text-decoration: underline;
        }

        .transaction-list {
            list-style: none;
        }

        .transaction-item {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 15px;
            margin-bottom: 10px;
            background: #f8f9fa;
            border-radius: 8px;
            transition: all 0.3s ease;
        }

        .transaction-item:hover {
            background: #e9ecef;
            transform: translateX(5px);
        }

        .transaction-info {
            flex: 1;
        }

        .transaction-info .code {
            font-weight: 700;
            color: #333;
            margin-bottom: 3px;
        }

        .transaction-info .details {
            font-size: 0.85rem;
            color: #666;
        }

        .transaction-amount {
            font-weight: 700;
            font-size: 1.1rem;
            color: #4caf50;
            margin-right: 15px;
        }

        .badge {
            padding: 5px 12px;
            border-radius: 20px;
            font-size: 0.75rem;
            font-weight: 600;
            text-transform: uppercase;
        }

        .badge.waiting { background: #e0e0e0; color: #666; }
        .badge.pending { background: #fff3cd; color: #856404; }
        .badge.verifikasi { background: #cfe2ff; color: #084298; }
        .badge.success { background: #d1e7dd; color: #0f5132; }
        .badge.failed { background: #f8d7da; color: #842029; }

        .game-list {
            list-style: none;
        }

        .game-item {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 15px;
            margin-bottom: 10px;
            background: #f8f9fa;
            border-radius: 8px;
        }

        .game-item .name {
            font-weight: 600;
            color: #333;
            margin-bottom: 3px;
        }

        .game-item .stats {
            font-size: 0.85rem;
            color: #666;
        }

        .game-item .amount {
            font-weight: 700;
            color: #667eea;
            font-size: 1rem;
        }

        .chart-container {
            margin-top: 20px;
            padding: 20px;
            background: #f8f9fa;
            border-radius: 8px;
        }

        .chart-bars {
            display: flex;
            align-items: flex-end;
            justify-content: space-between;
            height: 200px;
            gap: 10px;
        }

        .chart-bar {
            flex: 1;
            background: linear-gradient(135deg, #0D1B2A 0%, #7FD8BE 100%);
            border-radius: 5px 5px 0 0;
            position: relative;
            transition: all 0.3s ease;
            cursor: pointer;
            min-width: 40px;
        }

        .chart-bar:hover {
            opacity: 0.8;
            transform: translateY(-5px);
        }

        .chart-bar .tooltip {
            position: absolute;
            bottom: 100%;
            left: 50%;
            transform: translateX(-50%);
            background: #333;
            color: white;
            padding: 5px 10px;
            border-radius: 5px;
            font-size: 0.75rem;
            white-space: nowrap;
            opacity: 0;
            pointer-events: none;
            transition: all 0.3s ease;
        }

        .chart-bar:hover .tooltip {
            opacity: 1;
            bottom: calc(100% + 5px);
        }

        .chart-labels {
            display: flex;
            justify-content: space-between;
            margin-top: 10px;
            gap: 10px;
        }

        .chart-label {
            flex: 1;
            text-align: center;
            font-size: 0.75rem;
            color: #666;
            min-width: 40px;
        }

        .quick-actions {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 15px;
            margin-top: 30px;
        }

        .action-btn {
            display: flex;
            align-items: center;
            padding: 15px 20px;
            background: white;
            border-radius: 10px;
            text-decoration: none;
            color: #333;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
            transition: all 0.3s ease;
        }

        .action-btn:hover {
            transform: translateY(-3px);
            box-shadow: 0 5px 20px rgba(0,0,0,0.1);
        }

        .action-btn span {
            font-size: 1.5rem;
            margin-right: 15px;
        }

        .action-btn .text {
            font-weight: 600;
            font-size: 0.95rem;
        }

        @media (max-width: 1024px) {
            .content-grid {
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

            .stats-grid {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>
<body>
    <aside class="sidebar">
        <div class="sidebar-header">
            <h2>🎮 RapsStore</h2>
            <p>Admin Dashboard</p>
        </div>
        <ul class="sidebar-menu">
            <li><a href="dashboard.php" class="active"><span>📊</span> Dashboard</a></li>
            <li><a href="manage_transactions.php"><span>📋</span> Transaksi</a></li>
            <li><a href="manage_games.php"><span>🎮</span> Kelola Game</a></li>
            <li><a href="manage_paket.php"><span>💎</span> Kelola Paket</a></li>
            <li><a href="manage_metode.php"><span>💳</span> Metode Pembayaran</a></li>
            <li><a href="manage_users.php"><span>👥</span> Kelola User</a></li>
            <li><a href="reports.php"><span>📈</span> Laporan</a></li>
            <li><a href="logout.php"><span>🚪</span> Logout</a></li>
        </ul>
    </aside>

    <main class="main-content">
        <div class="top-bar">
            <h1>Dashboard</h1>
            <div class="user-info">
                <div>
                    <div style="font-weight: 600; color: #333;">Admin</div>
                    <div style="font-size: 0.85rem; color: #999;">Administrator</div>
                </div>
                <div class="user-avatar">A</div>
            </div>
        </div>

        <div class="stats-grid">
            <div class="stat-card blue">
                <div class="stat-icon">📊</div>
                <h3>Total Transaksi</h3>
                <div class="value"><?= number_format($total_transaksi) ?></div>
            </div>
            <div class="stat-card green">
                <div class="stat-icon">💰</div>
                <h3>Total Pendapatan</h3>
                <div class="value">Rp <?= number_format($total_pendapatan, 0, ',', '.') ?></div>
            </div>
            <div class="stat-card orange">
                <div class="stat-icon">⏰</div>
                <h3>Waiting</h3>
                <div class="value"><?= number_format($transaksi_waiting) ?></div>
            </div>
            <div class="stat-card purple">
                <div class="stat-icon">⏳</div>
                <h3>Pending</h3>
                <div class="value"><?= number_format($transaksi_pending) ?></div>
            </div>
            <div class="stat-card red">
                <div class="stat-icon">✗</div>
                <h3>Failed</h3>
                <div class="value"><?= number_format($transaksi_failed) ?></div>
            </div>
            <div class="stat-card green">
                <div class="stat-icon">✓</div>
                <h3>Success</h3>
                <div class="value"><?= number_format($transaksi_success) ?></div>
            </div>
        </div>

        <div class="content-grid">
            <div class="card">
                <div class="card-header">
                    <h2>📋 Transaksi Terbaru</h2>
                    <a href="manage_transactions.php">Lihat Semua →</a>
                </div>
                <ul class="transaction-list">
                    <?php while($trx = mysqli_fetch_assoc($q_transaksi_terbaru)): ?>
                    <li class="transaction-item">
                        <div class="transaction-info">
                            <div class="code"><?= htmlspecialchars($trx['kode_transaksi']) ?></div>
                            <div class="details">
                                <?= htmlspecialchars($trx['nama_user']) ?> • <?= htmlspecialchars($trx['nama_game']) ?> • 
                                <?= date('d M Y H:i', strtotime($trx['tanggal_transaksi'])) ?>
                            </div>
                        </div>
                        <div class="transaction-amount">Rp <?= number_format($trx['total_harga'], 0, ',', '.') ?></div>
                        <span class="badge <?= $trx['status_transaksi'] ?>"><?= $trx['status_transaksi'] ?></span>
                    </li>
                    <?php endwhile; ?>
                </ul>
            </div>

            <div class="card">
                <div class="card-header">
                    <h2>🎮 Game Terpopuler</h2>
                </div>
                <ul class="game-list">
                    <?php while($game = mysqli_fetch_assoc($q_game_populer)): ?>
                    <li class="game-item">
                        <div>
                            <div class="name"><?= htmlspecialchars($game['nama_game']) ?></div>
                            <div class="stats"><?= number_format($game['total_transaksi']) ?> transaksi</div>
                        </div>
                        <div class="amount">Rp <?= number_format($game['total_pendapatan'], 0, ',', '.') ?></div>
                    </li>
                    <?php endwhile; ?>
                </ul>
            </div>
        </div>

        <div class="card">
            <div class="card-header">
                <h2>📈 Pendapatan 7 Hari Terakhir</h2>
            </div>
            <div class="chart-container">
                <div class="chart-bars">
                    <?php 
                    $max_value = 1;
                    foreach($pendapatan_chart as $data) {
                        if($data['total'] > $max_value) $max_value = $data['total'];
                    }
                    
                    foreach($pendapatan_chart as $data): 
                        $height = ($data['total'] / $max_value) * 100;
                    ?>
                    <div class="chart-bar" style="height: <?= $height ?>%;">
                        <div class="tooltip">
                            Rp <?= number_format($data['total'], 0, ',', '.') ?><br>
                            <?= $data['jumlah'] ?> transaksi
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
                <div class="chart-labels">
                    <?php foreach($pendapatan_chart as $data): ?>
                    <div class="chart-label"><?= $data['tanggal'] ?></div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
    </main>
</body>
</html>