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
$message = "";

// Pastikan kode transaksi ada
if (!isset($_GET['trx'])) {
    echo "<script>alert('Kode transaksi tidak ditemukan!'); window.location='topup.php';</script>";
    exit;
}

$kode_trx = mysqli_real_escape_string($conn, $_GET['trx']);

// Ambil data transaksi
$query = mysqli_query($conn, "
    SELECT t.*, g.nama_game, p.jumlah_diamond, p.harga, m.nama_metode 
    FROM transaksi t
    JOIN games g ON t.id_game = g.id_game
    JOIN paket_topup p ON t.id_paket = p.id_paket
    JOIN metode_pembayaran m ON t.id_metode = m.id_metode
    WHERE t.kode_transaksi='$kode_trx' AND t.id_user='$id_user'
");

$transaksi = mysqli_fetch_assoc($query);

if (!$transaksi) {
    echo "<script>alert('Transaksi tidak ditemukan!'); window.location='riwayat_transaksi.php';</script>";
    exit;
}

// Cek apakah transaksi sudah expired
if ($transaksi['status_transaksi'] == 'waiting' && !empty($transaksi['expired_at'])) {
    $expired_time = strtotime($transaksi['expired_at']);
    $current_time = time();
    
    if ($current_time > $expired_time) {
        // Auto-cancel transaksi yang sudah expired
        mysqli_query($conn, "
            UPDATE transaksi 
            SET status_transaksi = 'dibatalkan',
                catatan = 'Transaksi dibatalkan otomatis karena melewati batas waktu pembayaran'
            WHERE kode_transaksi = '$kode_trx'
        ");
        
        echo "<script>alert('Transaksi ini telah melewati batas waktu pembayaran (24 jam) dan telah dibatalkan.'); window.location='topup.php';</script>";
        exit;
    }
}

// Batalkan transaksi secara manual oleh user
if (isset($_POST['cancel'])) {
    // Hanya bisa dibatalkan jika masih waiting
    if ($transaksi['status_transaksi'] === 'waiting') {
        $cancel = mysqli_query($conn, "
            UPDATE transaksi 
            SET status_transaksi = 'dibatalkan',
                catatan = 'Transaksi dibatalkan oleh user'
            WHERE kode_transaksi = '$kode_trx' AND id_user = '$id_user'
        ");

        if ($cancel) {
            echo "<script>alert('Transaksi berhasil dibatalkan.'); window.location='riwayat_transaksi.php';</script>";
            exit;
        } else {
            $message = 'Gagal membatalkan transaksi. Silakan coba lagi.';
        }
    } else {
        $message = 'Transaksi ini sudah tidak dapat dibatalkan.';
    }
}

// Upload bukti pembayaran
if (isset($_POST['upload'])) {
    // Cegah upload jika transaksi sudah tidak dalam status waiting
    if ($transaksi['status_transaksi'] !== 'waiting') {
        $message = "Transaksi ini sudah tidak dapat diupload bukti pembayarannya.";
    } else {
        $bukti = $_FILES['bukti']['name'];
        $tmp = $_FILES['bukti']['tmp_name'];
        $folder = "../uploads/";

        // Validasi ekstensi
        $allowed_ext = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
        $ext = strtolower(pathinfo($bukti, PATHINFO_EXTENSION));

        if (!in_array($ext, $allowed_ext)) {
            $message = "Format file tidak valid! Hanya boleh JPG, PNG, atau GIF.";
        } else {
            // Pastikan folder tersedia
            if (!file_exists($folder)) {
                mkdir($folder, 0777, true);
            }

            // Rename file bukti (biar unik)
            $nama_bukti = "bukti_" . $kode_trx . "_" . time() . "." . $ext;
            $path = $folder . $nama_bukti;

            if (move_uploaded_file($tmp, $path)) {
                // Update data transaksi - ubah status jadi pending setelah upload bukti
                $update = mysqli_query($conn, "
                    UPDATE transaksi 
                    SET bukti_pembayaran='$nama_bukti', status_transaksi='pending'
                    WHERE kode_transaksi='$kode_trx'
                ");

                if ($update) {
                    echo "<script>alert('Bukti pembayaran berhasil dikirim!'); window.location='riwayat_transaksi.php';</script>";
                    exit;
                } else {
                    $message = "Gagal menyimpan ke database.";
                }
            } else {
                $message = "Upload bukti gagal! Silakan coba lagi.";
            }
        }
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pembayaran - RapsStore</title>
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
            max-width: 900px;
            margin: 0 auto;
            padding: 40px 40px 60px 40px;
            position: relative;
            z-index: 10;
        }

        /* Page Header */
        .page-header {
            background: linear-gradient(135deg, #0D1B2A 0%, #7FD8BE 100%);
            padding: 40px;
            border-radius: 25px;
            color: white;
            text-align: center;
            margin-bottom: 40px;
            position: relative;
            overflow: hidden;
            box-shadow: 
                0 20px 60px rgba(127, 216, 190, 0.4),
                0 0 40px rgba(127, 216, 190, 0.2);
            animation: fadeInDown 0.6s ease;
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

        .alert {
            background: linear-gradient(135deg, #fff5f5 0%, #fee 100%);
            border-left: 5px solid #f56565;
            padding: 16px 20px;
            border-radius: 12px;
            margin-bottom: 30px;
            color: #c53030;
            font-size: 14px;
            display: flex;
            align-items: center;
            gap: 12px;
            box-shadow: 0 4px 15px rgba(245, 101, 101, 0.2);
            font-weight: 500;
            animation: shake 0.5s ease;
        }

        @keyframes shake {
            0%, 100% { transform: translateX(0); }
            25% { transform: translateX(-10px); }
            75% { transform: translateX(10px); }
        }

        .alert i {
            font-size: 20px;
        }

        /* Transaction Details */
        .transaction-details {
            background: linear-gradient(135deg, #f8fafc 0%, #f1f5f9 100%);
            border-radius: 15px;
            padding: 30px;
            margin-bottom: 30px;
            border: 2px solid #e2e8f0;
        }

        .detail-row {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 15px 0;
            border-bottom: 1px solid #e2e8f0;
        }

        .detail-row:last-child {
            border-bottom: none;
        }

        .detail-label {
            font-weight: 600;
            color: #64748b;
            font-size: 14px;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .detail-label i {
            color: #7FD8BE;
            font-size: 18px;
        }

        .detail-value {
            font-weight: 700;
            color: #1e293b;
            font-size: 15px;
        }

        .total-row {
            background: linear-gradient(135deg, #0D1B2A 0%, #7FD8BE 100%);
            margin: 20px -30px -30px -30px;
            padding: 20px 30px;
            border-radius: 0 0 15px 15px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .total-row .detail-label,
        .total-row .detail-value {
            color: white;
            font-size: 18px;
        }

        /* Upload Section */
        .upload-section {
            margin-top: 30px;
        }

        .section-header {
            font-size: 20px;
            font-weight: 700;
            color: #1e293b;
            margin-bottom: 20px;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .section-header i {
            color: #7FD8BE;
        }

        .file-upload-wrapper {
            position: relative;
            margin-bottom: 20px;
        }

        .file-upload-label {
            display: block;
            padding: 30px;
            background: linear-gradient(135deg, #f8fafc 0%, #f1f5f9 100%);
            border: 3px dashed #cbd5e1;
            border-radius: 15px;
            text-align: center;
            cursor: pointer;
            transition: all 0.3s;
        }

        .file-upload-label:hover {
            background: linear-gradient(135deg, #f1f5f9 0%, #e2e8f0 100%);
            border-color: #7FD8BE;
        }

        .file-upload-label i {
            font-size: 48px;
            color: #7FD8BE;
            margin-bottom: 15px;
            display: block;
        }

        .file-upload-label span {
            display: block;
            font-size: 16px;
            font-weight: 600;
            color: #1e293b;
            margin-bottom: 5px;
        }

        .file-upload-label small {
            font-size: 13px;
            color: #64748b;
        }

        input[type="file"] {
            position: absolute;
            opacity: 0;
            width: 100%;
            height: 100%;
            top: 0;
            left: 0;
            cursor: pointer;
        }

        button {
            width: 100%;
            padding: 18px;
            background: linear-gradient(135deg, #0D1B2A 0%, #7FD8BE 100%);
            color: white;
            border: none;
            border-radius: 14px;
            font-size: 17px;
            font-weight: 700;
            cursor: pointer;
            transition: all 0.3s;
            font-family: 'Poppins', sans-serif;
            box-shadow: 0 6px 25px rgba(127, 216, 190, 0.4);
            letter-spacing: 0.5px;
            text-transform: uppercase;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
        }

        button:hover {
            transform: translateY(-3px);
            box-shadow: 0 10px 35px rgba(127, 216, 190, 0.6);
        }

        button:active {
            transform: translateY(-1px);
        }

        /* Success State */
        .success-state {
            text-align: center;
            padding: 40px 20px;
        }

        .success-icon {
            width: 100px;
            height: 100px;
            background: linear-gradient(135deg, #10b981 0%, #059669 100%);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 25px;
            animation: scaleIn 0.5s ease;
        }

        @keyframes scaleIn {
            from {
                transform: scale(0);
                opacity: 0;
            }
            to {
                transform: scale(1);
                opacity: 1;
            }
        }

        .success-icon i {
            font-size: 50px;
            color: white;
        }

        .success-state h3 {
            font-size: 24px;
            font-weight: 800;
            color: #10b981;
            margin-bottom: 10px;
        }

        .success-state h3.completed {
            color: #8b5cf6;
        }

        .success-state p {
            font-size: 15px;
            color: #64748b;
            margin-bottom: 25px;
            line-height: 1.6;
        }

        .proof-image {
            margin-top: 25px;
            text-align: center;
        }

        .proof-image img {
            max-width: 100%;
            width: 350px;
            border-radius: 15px;
            box-shadow: 0 10px 40px rgba(0, 0, 0, 0.2);
            border: 3px solid #e2e8f0;
        }

        /* Back Link */
        .back-link {
            display: block;
            text-align: center;
            margin-top: 25px;
            padding: 15px;
            background: rgba(127, 216, 190, 0.1);
            color: #7FD8BE;
            text-decoration: none;
            border-radius: 12px;
            font-weight: 600;
            transition: all 0.3s;
            border: 2px solid transparent;
        }

        .back-link:hover {
            background: rgba(127, 216, 190, 0.2);
            border-color: #7FD8BE;
            transform: translateY(-2px);
        }

        .back-link i {
            margin-right: 8px;
        }

        /* Responsive */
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
                padding: 30px 20px;
            }

            .transaction-details {
                padding: 20px;
            }

            .total-row {
                margin: 20px -20px -20px -20px;
                padding: 15px 20px;
            }

            .detail-row {
                flex-direction: column;
                align-items: flex-start;
                gap: 5px;
            }

            button {
                padding: 16px;
                font-size: 16px;
            }
        }
    </style>
</head>
<body>
    <!-- Floating Elements -->
    <div class="floating-elements">
        <i class="fas fa-credit-card floating-icon"></i>
        <i class="fas fa-wallet floating-icon"></i>
        <i class="fas fa-money-bill-wave floating-icon"></i>
        <i class="fas fa-receipt floating-icon"></i>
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
                <a href="logout.php" class="logout-btn">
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
                <h1>💳 Pembayaran</h1>
                <p>Upload bukti pembayaran untuk memproses transaksi Anda</p>
            </div>
        </div>

        <!-- Content Card -->
        <div class="content-card">
            <?php if ($message != ""): ?>
                <div class="alert">
                    <i class="fas fa-exclamation-circle"></i>
                    <span><?php echo $message; ?></span>
                </div>
            <?php endif; ?>

            <!-- Transaction Details -->
            <div class="transaction-details">
                <div class="detail-row">
                    <div class="detail-label">
                        <i class="fas fa-hashtag"></i>
                        <span>Kode Transaksi</span>
                    </div>
                    <div class="detail-value"><?= htmlspecialchars($transaksi['kode_transaksi']) ?></div>
                </div>

                <div class="detail-row">
                    <div class="detail-label">
                        <i class="fas fa-gamepad"></i>
                        <span>Game</span>
                    </div>
                    <div class="detail-value"><?= htmlspecialchars($transaksi['nama_game']) ?></div>
                </div>

                <div class="detail-row">
                    <div class="detail-label">
                        <i class="fas fa-gem"></i>
                        <span>Jumlah Diamond</span>
                    </div>
                    <div class="detail-value"><?= htmlspecialchars($transaksi['jumlah_diamond']) ?> Diamond</div>
                </div>

                <div class="detail-row">
                    <div class="detail-label">
                        <i class="fas fa-credit-card"></i>
                        <span>Metode Pembayaran</span>
                    </div>
                    <div class="detail-value"><?= htmlspecialchars($transaksi['nama_metode']) ?></div>
                </div>

                <div class="total-row">
                    <div class="detail-label">
                        <i class="fas fa-money-bill-wave"></i>
                        <span>Total Pembayaran</span>
                    </div>
                    <div class="detail-value">Rp<?= number_format($transaksi['total_harga'], 0, ',', '.') ?></div>
                </div>
            </div>

            <?php if (empty($transaksi['bukti_pembayaran']) && $transaksi['status_transaksi'] == 'waiting'): ?>
                <!-- Upload Form -->
                <div class="upload-section">
                    <div class="section-header">
                        <i class="fas fa-cloud-upload-alt"></i>
                        Upload Bukti Pembayaran
                    </div>

                    <form method="POST" enctype="multipart/form-data">
                        <div class="file-upload-wrapper">
                            <label class="file-upload-label">
                                <i class="fas fa-file-upload"></i>
                                <span>Pilih File Bukti Pembayaran</span>
                                <small>Format: JPG, JPEG, PNG, GIF, WEBP (Maks. 5MB)</small>
                                <input type="file" name="bukti" accept=".jpg,.jpeg,.png,.gif,.webp" required>
                            </label>
                        </div>

                        <button type="submit" name="upload">
                            <i class="fas fa-paper-plane"></i>
                            Kirim Bukti Pembayaran
                        </button>
                    </form>

                    <!-- Tombol Batalkan Transaksi -->
                    <form method="POST" style="margin-top: 15px;">
                        <button type="submit" name="cancel" style="background: linear-gradient(135deg, #991b1b 0%, #ef4444 100%); box-shadow: 0 6px 25px rgba(239, 68, 68, 0.4);">
                            <i class="fas fa-times-circle"></i>
                            Batalkan Transaksi
                        </button>
                    </form>
                </div>
            <?php elseif ($transaksi['status_transaksi'] == 'dibatalkan'): ?>
                <!-- State jika transaksi sudah dibatalkan -->
                <div class="success-state">
                    <div class="success-icon" style="background: linear-gradient(135deg, #6b7280 0%, #4b5563 100%);">
                        <i class="fas fa-ban"></i>
                    </div>
                    <h3 class="completed" style="color: #4b5563;">Transaksi Dibatalkan</h3>
                    <p>Transaksi ini telah dibatalkan, sehingga kamu sudah <strong>tidak dapat mengupload bukti pembayaran</strong> lagi untuk kode transaksi ini.</p>
                </div>
            <?php else: ?>
                <!-- Success State -->
                <div class="success-state">
                    <?php if ($transaksi['status_transaksi'] == 'success' || $transaksi['status_transaksi'] == 'sukses'): ?>
                        <!-- Transaksi Sukses -->
                        <div class="success-icon" style="background: linear-gradient(135deg, #8b5cf6 0%, #7c3aed 100%);">
                            <i class="fas fa-check-circle"></i>
                        </div>
                        <h3 class="completed" style="color: #8b5cf6;">🎉 Transaksi Berhasil!</h3>
                        <p>Selamat! Transaksi Anda telah berhasil diproses. Diamond sudah masuk ke akun game Anda. Terima kasih telah menggunakan layanan kami!</p>
                    <?php else: ?>
                        <!-- Menunggu Verifikasi -->
                        <div class="success-icon">
                            <i class="fas fa-check"></i>
                        </div>
                        <h3>✅ Bukti Pembayaran Terkirim!</h3>
                        <p>Bukti pembayaran Anda sudah berhasil dikirim dan sedang menunggu verifikasi dari admin. Kami akan segera memproses transaksi Anda.</p>
                    <?php endif; ?>

                    <div class="proof-image">
                        <img src="../uploads/<?= htmlspecialchars($transaksi['bukti_pembayaran']) ?>" alt="Bukti Pembayaran">
                    </div>
                </div>
            <?php endif; ?>

            <a href="riwayat_transaksi.php" class="back-link">
                <i class="fas fa-history"></i>
                Lihat Riwayat Transaksi
            </a>
        </div>
    </div>
</body>
</html>