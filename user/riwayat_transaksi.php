<?php
session_start();
include '../config.php';

// Pastikan user sudah login
if (!isset($_SESSION['id_user'])) {
    header("Location: login.php");
    exit;
}

$id_user = $_SESSION['id_user'];
$nama_user = $_SESSION['nama'];

// Ambil semua transaksi user
$query = mysqli_query($conn, "SELECT t.*, g.nama_game, m.nama_metode 
    FROM transaksi t
    JOIN games g ON t.id_game = g.id_game
    JOIN metode_pembayaran m ON t.id_metode = m.id_metode
    WHERE t.id_user='$id_user'
    ORDER BY t.tanggal_transaksi DESC");
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Riwayat Transaksi - RapsStore</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700;800;900&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Poppins', sans-serif;
            background: #0D1B2A;
            background-image: 
                radial-gradient(at 20% 20%, rgba(127, 216, 190, 0.2) 0px, transparent 50%),
                radial-gradient(at 80% 80%, rgba(13, 27, 42, 0.2) 0px, transparent 50%);
            min-height: 100vh;
            position: relative;
        }

        body::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: 
                linear-gradient(45deg, transparent 30%, rgba(127, 216, 190, 0.05) 30%, rgba(127, 216, 190, 0.05) 70%, transparent 70%),
                linear-gradient(-45deg, transparent 30%, rgba(13, 27, 42, 0.05) 30%, rgba(13, 27, 42, 0.05) 70%, transparent 70%);
            background-size: 60px 60px;
            pointer-events: none;
        }

        /* Floating Elements */
        .floating-elements {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            overflow: hidden;
            pointer-events: none;
            z-index: 1;
        }

        .floating-icon {
            position: absolute;
            font-size: 40px;
            opacity: 0.08;
            animation: float 20s infinite ease-in-out;
        }

        .floating-icon:nth-child(1) {
            top: 15%;
            left: 8%;
            animation-delay: 0s;
            color: #7FD8BE;
        }

        .floating-icon:nth-child(2) {
            top: 65%;
            left: 85%;
            animation-delay: 3s;
            color: #0D1B2A;
        }

        .floating-icon:nth-child(3) {
            top: 35%;
            left: 90%;
            animation-delay: 1.5s;
            color: #FFFFFF;
        }

        .floating-icon:nth-child(4) {
            top: 75%;
            left: 10%;
            animation-delay: 4s;
            color: #7FD8BE;
        }

        @keyframes float {
            0%, 100% {
                transform: translateY(0px) rotate(0deg);
            }
            50% {
                transform: translateY(-30px) rotate(10deg);
            }
        }

        /* Navbar */
        .navbar {
            background: rgba(15, 23, 42, 0.95);
            backdrop-filter: blur(20px);
            padding: 20px 0;
            box-shadow: 0 4px 30px rgba(0, 0, 0, 0.3);
            border-bottom: 1px solid rgba(127, 216, 190, 0.1);
            position: sticky;
            top: 0;
            z-index: 100;
        }

        .navbar-container {
            max-width: 1400px;
            margin: 0 auto;
            padding: 0 40px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .logo {
            font-size: 32px;
            font-weight: 900;
            background: linear-gradient(135deg, #0D1B2A 0%, #7FD8BE 50%, #FFFFFF 100%);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
            letter-spacing: 2px;
            animation: glow 3s ease-in-out infinite;
        }

        @keyframes glow {
            0%, 100% { filter: brightness(1) drop-shadow(0 0 20px rgba(127, 216, 190, 0.3)); }
            50% { filter: brightness(1.3) drop-shadow(0 0 30px rgba(127, 216, 190, 0.5)); }
        }

        .user-info {
            display: flex;
            align-items: center;
            gap: 20px;
        }

        .welcome-text {
            color: #e2e8f0;
            font-weight: 600;
            font-size: 15px;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .welcome-text i {
            font-size: 20px;
            color: #7FD8BE;
        }

        .welcome-text span {
            background: linear-gradient(135deg, #0D1B2A 0%, #7FD8BE 100%);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
            font-weight: 700;
        }

        .logout-btn {
            padding: 10px 25px;
            background: rgba(239, 68, 68, 0.1);
            color: #ef4444;
            border: 2px solid #ef4444;
            border-radius: 10px;
            text-decoration: none;
            font-weight: 600;
            font-size: 14px;
            transition: all 0.3s;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .logout-btn:hover {
            background: #ef4444;
            color: white;
            transform: translateY(-2px);
            box-shadow: 0 4px 15px rgba(239, 68, 68, 0.4);
        }

        /* Main Container */
        .main-container {
            max-width: 1400px;
            margin: 0 auto;
            padding: 40px 40px 60px 40px;
            position: relative;
            z-index: 10;
        }

        /* Page Header */
        .page-header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            padding: 40px;
            border-radius: 25px;
            color: white;
            margin-bottom: 40px;
            position: relative;
            overflow: hidden;
            box-shadow: 
                0 20px 60px rgba(102, 126, 234, 0.4),
                0 0 40px rgba(102, 126, 234, 0.2);
            animation: fadeInDown 0.6s ease;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        @keyframes fadeInDown {
            from {
                opacity: 0;
                transform: translateY(-30px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .page-header::before {
            content: '';
            position: absolute;
            top: -50%;
            right: -50%;
            width: 200%;
            height: 200%;
            background: radial-gradient(circle, rgba(255,255,255,0.1) 0%, transparent 70%);
            animation: rotate 20s linear infinite;
        }

        @keyframes rotate {
            from { transform: rotate(0deg); }
            to { transform: rotate(360deg); }
        }

        .page-header-content {
            position: relative;
            z-index: 2;
        }

        .page-header h1 {
            font-size: 36px;
            font-weight: 800;
            margin-bottom: 10px;
        }

        .page-header p {
            font-size: 16px;
            opacity: 0.95;
        }

        .back-to-topup {
            position: relative;
            z-index: 2;
            padding: 12px 25px;
            background: rgba(255, 255, 255, 0.2);
            border: 2px solid white;
            border-radius: 12px;
            text-decoration: none;
            color: white;
            font-weight: 600;
            font-size: 15px;
            transition: all 0.3s;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .back-to-topup:hover {
            background: white;
            color: #0D1B2A;
            transform: translateY(-2px);
            box-shadow: 0 4px 15px rgba(255, 255, 255, 0.3);
        }

        /* Content Card */
        .content-card {
            background: rgba(255, 255, 255, 0.98);
            border-radius: 25px;
            padding: 40px;
            box-shadow: 
                0 20px 60px rgba(0, 0, 0, 0.4),
                0 0 40px rgba(102, 126, 234, 0.2);
            animation: fadeInUp 0.6s ease;
        }

        @keyframes fadeInUp {
            from {
                opacity: 0;
                transform: translateY(30px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        /* Table Styles */
        .table-wrapper {
            overflow-x: auto;
            border-radius: 15px;
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.1);
        }

        table {
            width: 100%;
            border-collapse: collapse;
            background: white;
        }

        th {
            background: linear-gradient(135deg, #0D1B2A 0%, #7FD8BE 100%);
            color: white;
            padding: 18px 15px;
            text-align: left;
            font-weight: 700;
            font-size: 14px;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        td {
            padding: 18px 15px;
            border-bottom: 1px solid #e2e8f0;
            font-size: 14px;
            color: #1e293b;
        }

        tr:hover {
            background: linear-gradient(135deg, #f8fafc 0%, #f1f5f9 100%);
        }

        tr:last-child td {
            border-bottom: none;
        }

        /* Status Badges */
        .status-badge {
            padding: 6px 14px;
            border-radius: 20px;
            font-weight: 600;
            font-size: 12px;
            display: inline-block;
            text-transform: capitalize;
        }

        .status-waiting {
            background: linear-gradient(135deg, #fef3c7 0%, #fde68a 100%);
            color: #92400e;
        }

        .status-pending {
            background: linear-gradient(135deg, #fed7aa 0%, #fdba74 100%);
            color: #9a3412;
        }

        .status-sukses {
            background: linear-gradient(135deg, #d1fae5 0%, #a7f3d0 100%);
            color: #065f46;
        }

        .status-gagal {
            background: linear-gradient(135deg, #fee2e2 0%, #fecaca 100%);
            color: #991b1b;
        }

        .status-dibatalkan {
            background: linear-gradient(135deg, #e5e7eb 0%, #d1d5db 100%);
            color: #374151;
        }

        /* Action Buttons */
        .action-btn {
            padding: 8px 16px;
            border-radius: 8px;
            text-decoration: none;
            font-weight: 600;
            font-size: 13px;
            transition: all 0.3s;
            display: inline-flex;
            align-items: center;
            gap: 6px;
            border: 2px solid transparent;
        }

        .btn-upload {
            background: linear-gradient(135deg, #10b981 0%, #059669 100%);
            color: white;
        }

        .btn-upload:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 15px rgba(16, 185, 129, 0.4);
        }

        .btn-detail {
            background: linear-gradient(135deg, #3b82f6 0%, #2563eb 100%);
            color: white;
        }

        .btn-detail:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 15px rgba(59, 130, 246, 0.4);
        }

        .proof-link {
            color: #7FD8BE;
            text-decoration: none;
            font-weight: 600;
            display: inline-flex;
            align-items: center;
            gap: 5px;
            transition: all 0.3s;
        }

        .proof-link:hover {
            color: #0D1B2A;
            text-decoration: underline;
        }

        /* Empty State */
        .empty-state {
            text-align: center;
            padding: 60px 20px;
        }

        .empty-icon {
            width: 120px;
            height: 120px;
            background: linear-gradient(135deg, #f1f5f9 0%, #e2e8f0 100%);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 25px;
        }

        .empty-icon i {
            font-size: 60px;
            color: #94a3b8;
        }

        .empty-state h3 {
            font-size: 24px;
            font-weight: 700;
            color: #1e293b;
            margin-bottom: 10px;
        }

        .empty-state p {
            font-size: 15px;
            color: #64748b;
            margin-bottom: 25px;
        }

        .empty-state .action-btn {
            padding: 12px 30px;
            font-size: 15px;
        }

        /* Responsive */
        @media (max-width: 1024px) {
            .page-header {
                flex-direction: column;
                text-align: center;
                gap: 20px;
            }
        }

        @media (max-width: 768px) {
            .navbar-container {
                padding: 0 20px;
                flex-direction: column;
                gap: 15px;
            }

            .logo {
                font-size: 24px;
            }

            .user-info {
                flex-direction: column;
                gap: 10px;
            }

            .main-container {
                padding: 30px 20px;
            }

            .page-header h1 {
                font-size: 28px;
            }

            .content-card {
                padding: 25px 15px;
            }

            table {
                font-size: 12px;
            }

            th, td {
                padding: 12px 8px;
            }

            .action-btn {
                padding: 6px 12px;
                font-size: 11px;
            }

            .status-badge {
                padding: 4px 10px;
                font-size: 11px;
            }
        }

        /* Scrollbar Style */
        .table-wrapper::-webkit-scrollbar {
            height: 8px;
        }

        .table-wrapper::-webkit-scrollbar-track {
            background: #f1f5f9;
            border-radius: 10px;
        }

        .table-wrapper::-webkit-scrollbar-thumb {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            border-radius: 10px;
        }

        .table-wrapper::-webkit-scrollbar-thumb:hover {
            background: linear-gradient(135deg, #764ba2 0%, #667eea 100%);
        }
    </style>
</head>
<body>
    <!-- Floating Elements -->
    <div class="floating-elements">
        <i class="fas fa-receipt floating-icon"></i>
        <i class="fas fa-history floating-icon"></i>
        <i class="fas fa-file-invoice floating-icon"></i>
        <i class="fas fa-chart-line floating-icon"></i>
    </div>

    <!-- Navbar -->
    <nav class="navbar">
        <div class="navbar-container">
            <div class="logo">RapsStore</div>
            <div class="user-info">
                <div class="welcome-text">
                    <i class="fas fa-user-circle"></i>
                    Halo, <span><?php echo htmlspecialchars($nama_user); ?></span>
                </div>
                <a href="login.php" class="logout-btn">
                    <i class="fas fa-sign-out-alt"></i> Logout
                </a>
            </div>
        </div>
    </nav>

    <!-- Main Container -->
    <div class="main-container">
        <!-- Page Header -->
        <div class="page-header">
            <div class="page-header-content">
                <h1>📜 Riwayat Transaksi</h1>
                <p>Lihat semua transaksi top-up yang pernah kamu lakukan</p>
            </div>
            <a href="topup.php" class="back-to-topup">
                <i class="fas fa-arrow-left"></i>
                Kembali ke Top Up
            </a>
        </div>

        <!-- Content Card -->
        <div class="content-card">
            <?php if (mysqli_num_rows($query) > 0): ?>
                <div class="table-wrapper">
                    <table>
                        <thead>
                            <tr>
                                <th><i class="fas fa-hashtag"></i> Kode</th>
                                <th><i class="fas fa-gamepad"></i> Game</th>
                                <th><i class="fas fa-credit-card"></i> Metode</th>
                                <th><i class="fas fa-money-bill-wave"></i> Total (Rp)</th>
                                <th><i class="fas fa-info-circle"></i> Status</th>
                                <th><i class="fas fa-calendar"></i> Tanggal</th>
                                <th><i class="fas fa-file-image"></i> Bukti</th>
                                <th><i class="fas fa-cog"></i> Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php while($row = mysqli_fetch_assoc($query)): ?>
                                <tr>
                                    <td><strong><?= htmlspecialchars($row['kode_transaksi']) ?></strong></td>
                                    <td><?= htmlspecialchars($row['nama_game']) ?></td>
                                    <td><?= htmlspecialchars($row['nama_metode']) ?></td>
                                    <td><strong><?= number_format($row['total_harga'], 0, ',', '.') ?></strong></td>
                                    <td>
                                        <span class="status-badge status-<?= strtolower($row['status_transaksi']) ?>">
                                            <?= ucfirst($row['status_transaksi']) ?>
                                        </span>
                                    </td>
                                    <td><?= date("d/m/Y H:i", strtotime($row['tanggal_transaksi'])) ?></td>
                                    <td>
                                        <?php if ($row['bukti_pembayaran']): ?>
                                            <a href="../uploads/<?= htmlspecialchars($row['bukti_pembayaran']) ?>" 
                                               target="_blank" 
                                               class="proof-link">
                                                <i class="fas fa-eye"></i> Lihat
                                            </a>
                                        <?php else: ?>
                                            <em style="color: #94a3b8;">Belum ada</em>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <?php if (!$row['bukti_pembayaran'] && $row['status_transaksi'] == 'waiting'): ?>
                                            <a href="pembayaran.php?trx=<?= htmlspecialchars($row['kode_transaksi']) ?>" 
                                               class="action-btn btn-upload">
                                                <i class="fas fa-upload"></i> Upload Bukti
                                            </a>
                                        <?php else: ?>
                                            <a href="pembayaran.php?trx=<?= htmlspecialchars($row['kode_transaksi']) ?>" 
                                               class="action-btn btn-detail">
                                                <i class="fas fa-eye"></i> Detail
                                            </a>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                </div>
            <?php else: ?>
                <div class="empty-state">
                    <div class="empty-icon">
                        <i class="fas fa-inbox"></i>
                    </div>
                    <h3>Belum Ada Transaksi</h3>
                    <p>Kamu belum memiliki riwayat transaksi. Yuk mulai top-up sekarang!</p>
                    <a href="topup.php" class="action-btn btn-upload">
                        <i class="fas fa-plus-circle"></i> Mulai Top Up
                    </a>
                </div>
            <?php endif; ?>
        </div>
    </div>
</body>
</html>