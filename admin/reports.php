<?php
session_start();
include '../config.php';

// Default date range: bulan ini
$start_date = isset($_GET['start_date']) ? $_GET['start_date'] : date('Y-m-01');
$end_date = isset($_GET['end_date']) ? $_GET['end_date'] : date('Y-m-d');

// === LAPORAN PENDAPATAN ===
$q_pendapatan = mysqli_query($conn, "
    SELECT 
        SUM(total_harga) as total_pendapatan,
        COUNT(*) as total_transaksi,
        AVG(total_harga) as rata_rata
    FROM transaksi
    WHERE status_transaksi = 'success'
    AND DATE(tanggal_transaksi) BETWEEN '$start_date' AND '$end_date'
");
$pendapatan = mysqli_fetch_assoc($q_pendapatan);

// === LAPORAN PER STATUS ===
$q_status = mysqli_query($conn, "
    SELECT 
        status_transaksi,
        COUNT(*) as jumlah,
        SUM(total_harga) as total
    FROM transaksi
    WHERE DATE(tanggal_transaksi) BETWEEN '$start_date' AND '$end_date'
    GROUP BY status_transaksi
");

// === LAPORAN PER GAME ===
$q_game = mysqli_query($conn, "
    SELECT 
        g.nama_game,
        COUNT(t.id_transaksi) as jumlah_transaksi,
        SUM(t.total_harga) as total_pendapatan,
        SUM(t.jumlah_diamond) as total_diamond
    FROM transaksi t
    JOIN games g ON t.id_game = g.id_game
    WHERE t.status_transaksi = 'success'
    AND DATE(t.tanggal_transaksi) BETWEEN '$start_date' AND '$end_date'
    GROUP BY g.id_game
    ORDER BY total_pendapatan DESC
");

// === LAPORAN PER METODE PEMBAYARAN ===
$q_metode = mysqli_query($conn, "
    SELECT 
        m.nama_metode,
        m.jenis,
        COUNT(t.id_transaksi) as jumlah_transaksi,
        SUM(t.total_harga) as total_pendapatan
    FROM transaksi t
    JOIN metode_pembayaran m ON t.id_metode = m.id_metode
    WHERE t.status_transaksi = 'success'
    AND DATE(t.tanggal_transaksi) BETWEEN '$start_date' AND '$end_date'
    GROUP BY m.id_metode
    ORDER BY total_pendapatan DESC
");

// === LAPORAN HARIAN ===
$q_harian = mysqli_query($conn, "
    SELECT 
        DATE(tanggal_transaksi) as tanggal,
        COUNT(*) as jumlah_transaksi,
        SUM(CASE WHEN status_transaksi = 'success' THEN total_harga ELSE 0 END) as pendapatan,
        SUM(CASE WHEN status_transaksi = 'success' THEN 1 ELSE 0 END) as success,
        SUM(CASE WHEN status_transaksi = 'pending' THEN 1 ELSE 0 END) as pending,
        SUM(CASE WHEN status_transaksi = 'failed' THEN 1 ELSE 0 END) as failed
    FROM transaksi
    WHERE DATE(tanggal_transaksi) BETWEEN '$start_date' AND '$end_date'
    GROUP BY DATE(tanggal_transaksi)
    ORDER BY tanggal DESC
");

// === TOP 10 USER ===
$q_top_users = mysqli_query($conn, "
    SELECT 
        u.nama,
        u.email,
        COUNT(t.id_transaksi) as total_transaksi,
        SUM(t.total_harga) as total_belanja
    FROM transaksi t
    JOIN users u ON t.id_user = u.id_user
    WHERE t.status_transaksi = 'success'
    AND DATE(t.tanggal_transaksi) BETWEEN '$start_date' AND '$end_date'
    GROUP BY u.id_user
    ORDER BY total_belanja DESC
    LIMIT 10
");
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Laporan - Admin</title>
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

        .header-actions {
            display: flex;
            gap: 10px;
        }

        .btn {
            padding: 10px 20px;
            border: none;
            border-radius: 8px;
            font-weight: 600;
            cursor: pointer;
            text-decoration: none;
            display: inline-block;
            transition: all 0.3s ease;
        }

        .btn-primary {
            background: linear-gradient(135deg, #0D1B2A 0%, #7FD8BE 100%);
            color: white;
        }

        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(127, 216, 190, 0.4);
        }

        .btn-success {
            background: #28a745;
            color: white;
        }

        .btn-success:hover {
            background: #218838;
        }

        .filter-card {
            background: white;
            padding: 25px;
            border-radius: 12px;
            margin-bottom: 25px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
        }

        .filter-form {
            display: grid;
            grid-template-columns: 1fr 1fr auto auto;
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

        .form-group input {
            padding: 10px 15px;
            border: 2px solid #e0e0e0;
            border-radius: 8px;
            font-size: 0.95rem;
        }

        .summary-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }

        .summary-card {
            background: white;
            padding: 25px;
            border-radius: 12px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
            position: relative;
            overflow: hidden;
        }

        .summary-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            width: 4px;
            height: 100%;
            background: linear-gradient(135deg, #0D1B2A 0%, #7FD8BE 100%);
        }

        .summary-card .icon {
            width: 50px;
            height: 50px;
            border-radius: 10px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.5rem;
            margin-bottom: 15px;
        }

        .summary-card.blue .icon { background: #e3f2fd; }
        .summary-card.green .icon { background: #e8f5e9; }
        .summary-card.orange .icon { background: #fff3e0; }

        .summary-card h3 {
            color: #999;
            font-size: 0.85rem;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            margin-bottom: 8px;
        }

        .summary-card .value {
            color: #333;
            font-size: 2rem;
            font-weight: 700;
        }

        .card {
            background: white;
            padding: 25px;
            border-radius: 12px;
            margin-bottom: 25px;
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
            color: #333;
            font-size: 1.3rem;
        }

        table {
            width: 100%;
            border-collapse: collapse;
        }

        th {
            background: #f8f9fa;
            padding: 12px;
            text-align: left;
            font-weight: 600;
            color: #333;
            font-size: 0.85rem;
            text-transform: uppercase;
        }

        td {
            padding: 12px;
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
        }

        .badge.pending { background: #fff3cd; color: #856404; }
        .badge.success { background: #d1e7dd; color: #0f5132; }
        .badge.failed { background: #f8d7da; color: #842029; }

        .progress-bar {
            width: 100%;
            height: 25px;
            background: #e9ecef;
            border-radius: 12px;
            overflow: hidden;
            position: relative;
        }

        .progress-fill {
            height: 100%;
            background: linear-gradient(135deg, #0D1B2A 0%, #7FD8BE 100%);
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 0.75rem;
            font-weight: 600;
            transition: width 0.5s ease;
        }

        .grid-2 {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 25px;
        }

        @media print {
            .sidebar,
            .header-actions,
            .filter-card,
            .btn {
                display: none !important;
            }

            .main-content {
                margin-left: 0;
            }
        }

        @media (max-width: 768px) {
            .sidebar {
                transform: translateX(-100%);
            }

            .main-content {
                margin-left: 0;
            }

            .filter-form {
                grid-template-columns: 1fr;
            }

            .grid-2 {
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
            <li><a href="manage_transactions.php"><span>📋</span> Transaksi</a></li>
            <li><a href="manage_games.php"><span>🎮</span> Kelola Game</a></li>
            <li><a href="manage_paket.php"><span>💎</span> Kelola Paket</a></li>
            <li><a href="manage_metode.php"><span>💳</span> Metode Pembayaran</a></li>
            <li><a href="manage_users.php"><span>👥</span> Kelola User</a></li>
            <li><a href="reports.php" class="active"><span>📈</span> Laporan</a></li>
            <li><a href="logout.php"><span>🚪</span> Logout</a></li>
        </ul>
    </aside>

    <!-- MAIN CONTENT -->
    <div class="main-content">
        <div class="container">
            <div class="header">
                <h1>📈 Laporan Transaksi</h1>
                <div class="header-actions">
                    <button onclick="window.print()" class="btn btn-success">🖨️ Cetak</button>
                    <a href="dashboard.php" class="btn btn-primary">← Dashboard</a>
                </div>
            </div>

            <div class="filter-card">
                <form method="GET" class="filter-form">
                    <div class="form-group">
                        <label>Tanggal Mulai</label>
                        <input type="date" name="start_date" value="<?= $start_date ?>" required>
                    </div>
                    <div class="form-group">
                        <label>Tanggal Selesai</label>
                        <input type="date" name="end_date" value="<?= $end_date ?>" required>
                    </div>
                    <button type="submit" class="btn btn-primary">📊 Tampilkan</button>
                    <a href="reports.php" class="btn" style="background: #6c757d; color: white;">Reset</a>
                </form>
            </div>

            <div class="summary-grid">
                <div class="summary-card blue">
                    <div class="icon">💰</div>
                    <h3>Total Pendapatan</h3>
                    <div class="value">Rp <?= number_format($pendapatan['total_pendapatan'] ?? 0, 0, ',', '.') ?></div>
                </div>
                <div class="summary-card green">
                    <div class="icon">📊</div>
                    <h3>Total Transaksi</h3>
                    <div class="value"><?= number_format($pendapatan['total_transaksi'] ?? 0) ?></div>
                </div>
                <div class="summary-card orange">
                    <div class="icon">📈</div>
                    <h3>Rata-rata Transaksi</h3>
                    <div class="value">Rp <?= number_format($pendapatan['rata_rata'] ?? 0, 0, ',', '.') ?></div>
                </div>
            </div>

            <div class="card">
                <div class="card-header">
                    <h2>📋 Laporan Per Status</h2>
                </div>
                <table>
                    <thead>
                        <tr>
                            <th>Status</th>
                            <th>Jumlah Transaksi</th>
                            <th>Total Nominal</th>
                            <th>Persentase</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php 
                        $total_all = $pendapatan['total_transaksi'] ?? 1;
                        mysqli_data_seek($q_status, 0);
                        while($status = mysqli_fetch_assoc($q_status)): 
                            $percentage = ($status['jumlah'] / $total_all) * 100;
                        ?>
                        <tr>
                            <td><span class="badge <?= $status['status_transaksi'] ?>"><?= $status['status_transaksi'] ?></span></td>
                            <td><?= number_format($status['jumlah']) ?></td>
                            <td>Rp <?= number_format($status['total'], 0, ',', '.') ?></td>
                            <td>
                                <div class="progress-bar">
                                    <div class="progress-fill" style="width: <?= $percentage ?>%">
                                        <?= number_format($percentage, 1) ?>%
                                    </div>
                                </div>
                            </td>
                        </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>

            <div class="grid-2">
                <div class="card">
                    <div class="card-header">
                        <h2>🎮 Laporan Per Game</h2>
                    </div>
                    <table>
                        <thead>
                            <tr>
                                <th>Game</th>
                                <th>Transaksi</th>
                                <th>Pendapatan</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php while($game = mysqli_fetch_assoc($q_game)): ?>
                            <tr>
                                <td><?= htmlspecialchars($game['nama_game']) ?></td>
                                <td><?= number_format($game['jumlah_transaksi']) ?></td>
                                <td><strong>Rp <?= number_format($game['total_pendapatan'], 0, ',', '.') ?></strong></td>
                            </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                </div>

                <div class="card">
                    <div class="card-header">
                        <h2>💳 Laporan Per Metode Pembayaran</h2>
                    </div>
                    <table>
                        <thead>
                            <tr>
                                <th>Metode</th>
                                <th>Transaksi</th>
                                <th>Pendapatan</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php while($metode = mysqli_fetch_assoc($q_metode)): ?>
                            <tr>
                                <td>
                                    <?= htmlspecialchars($metode['nama_metode']) ?><br>
                                    <small style="color: #999;"><?= htmlspecialchars($metode['jenis']) ?></small>
                                </td>
                                <td><?= number_format($metode['jumlah_transaksi']) ?></td>
                                <td><strong>Rp <?= number_format($metode['total_pendapatan'], 0, ',', '.') ?></strong></td>
                            </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <div class="card">
                <div class="card-header">
                    <h2>📅 Laporan Harian</h2>
                </div>
                <table>
                    <thead>
                        <tr>
                            <th>Tanggal</th>
                            <th>Total Transaksi</th>
                            <th>Success</th>
                            <th>Pending</th>
                            <th>Failed</th>
                            <th>Pendapatan</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while($daily = mysqli_fetch_assoc($q_harian)): ?>
                        <tr>
                            <td><?= date('d M Y', strtotime($daily['tanggal'])) ?></td>
                            <td><?= number_format($daily['jumlah_transaksi']) ?></td>
                            <td><span class="badge success"><?= $daily['success'] ?></span></td>
                            <td><span class="badge pending"><?= $daily['pending'] ?></span></td>
                            <td><span class="badge failed"><?= $daily['failed'] ?></span></td>
                            <td><strong>Rp <?= number_format($daily['pendapatan'], 0, ',', '.') ?></strong></td>
                        </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>

            <div class="card">
                <div class="card-header">
                    <h2>👥 Top 10 User</h2>
                </div>
                <table>
                    <thead>
                        <tr>
                            <th>#</th>
                            <th>Nama User</th>
                            <th>Email</th>
                            <th>Total Transaksi</th>
                            <th>Total Belanja</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php 
                        $no = 1;
                        while($user = mysqli_fetch_assoc($q_top_users)): 
                        ?>
                        <tr>
                            <td><?= $no++ ?></td>
                            <td><?= htmlspecialchars($user['nama']) ?></td>
                            <td><?= htmlspecialchars($user['email']) ?></td>
                            <td><?= number_format($user['total_transaksi']) ?></td>
                            <td><strong>Rp <?= number_format($user['total_belanja'], 0, ',', '.') ?></strong></td>
                        </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>

            <div style="text-align: center; padding: 30px; color: #999;">
                <p>Laporan digenerate pada: <?= date('d F Y, H:i:s') ?></p>
                <p>Periode: <?= date('d M Y', strtotime($start_date)) ?> - <?= date('d M Y', strtotime($end_date)) ?></p>
            </div>
        </div>
    </div>
</body>
</html>