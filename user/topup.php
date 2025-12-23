<?php
session_start();
include('../config.php');

// pastikan user sudah login
if (!isset($_SESSION['id_user'])) {
    header("Location: login.php");
    exit;
}

$id_user = $_SESSION['id_user'];
$nama_user = $_SESSION['nama'];
$message = "";

// === Ambil daftar game ===
$games = mysqli_query($conn, "SELECT * FROM games WHERE status='tersedia'");

// === Jika user mengirim form top-up ===
if (isset($_POST['submit_topup'])) {
    $id_game = $_POST['id_game'];
    $id_paket = $_POST['id_paket'];
    $id_metode = $_POST['id_metode'];
    $player_id = $_POST['player_id'];
    $nickname = $_POST['nickname'];

    // Ambil harga dan diamond
    $q_paket = mysqli_query($conn, "SELECT * FROM paket_topup WHERE id_paket='$id_paket'");
    $paket = mysqli_fetch_assoc($q_paket);
    $harga = $paket['harga'];
    $diamond = $paket['jumlah_diamond'];

    // Generate kode transaksi
    $tanggal = date("YmdHis");
    $kode_transaksi = "TRX" . $tanggal . rand(100, 999);
    
    // Set waktu expired (24 jam dari sekarang)
    $expired_at = date('Y-m-d H:i:s', strtotime('+24 hours'));

    // Simpan ke tabel transaksi (DENGAN bukti_pembayaran dan status_transaksi)
    $sql = "INSERT INTO transaksi (
                kode_transaksi, 
                id_user, 
                id_game, 
                id_paket, 
                id_metode, 
                player_id, 
                player_nickname, 
                jumlah_diamond, 
                total_harga, 
                bukti_pembayaran, 
                status_transaksi,
                expired_at
            )
            VALUES (
                '$kode_transaksi', 
                '$id_user', 
                '$id_game', 
                '$id_paket', 
                '$id_metode', 
                '$player_id', 
                '$nickname', 
                '$diamond', 
                '$harga', 
                NULL, 
                'waiting',
                '$expired_at'
            )";
    
    if (mysqli_query($conn, $sql)) {
        header("Location: pembayaran.php?trx=" . $kode_transaksi);
        exit;
    } else {
        $message = "Gagal membuat transaksi: " . mysqli_error($conn);
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Top Up Game - RapsStore</title>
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

        .floating-icon:nth-child(5) {
            top: 25%;
            left: 80%;
            animation-delay: 2s;
            color: #0D1B2A;
        }

        .floating-icon:nth-child(6) {
            top: 50%;
            left: 5%;
            animation-delay: 2.5s;
            color: #FFFFFF;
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

        .nav-buttons {
            display: flex;
            gap: 12px;
        }

        .history-btn {
            padding: 10px 25px;
            background: rgba(127, 216, 190, 0.1);
            color: #7FD8BE;
            border: 2px solid #7FD8BE;
            border-radius: 10px;
            text-decoration: none;
            font-weight: 600;
            font-size: 14px;
            transition: all 0.3s;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .history-btn:hover {
            background: #7FD8BE;
            color: #0D1B2A;
            transform: translateY(-2px);
            box-shadow: 0 4px 15px rgba(127, 216, 190, 0.4);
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

        /* Page Header with Stats */
        .page-header-wrapper {
            display: flex;
            gap: 30px;
            margin-bottom: 50px;
            align-items: stretch;
        }

        .page-header {
            flex: 1;
            background: linear-gradient(135deg, #0D1B2A 0%, #7FD8BE 100%);
            padding: 40px;
            border-radius: 25px;
            color: white;
            position: relative;
            overflow: hidden;
            box-shadow: 
                0 20px 60px rgba(127, 216, 190, 0.4),
                0 0 40px rgba(127, 216, 190, 0.2);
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
            letter-spacing: 1px;
        }

        .page-header p {
            font-size: 16px;
            opacity: 0.95;
        }

        .stats-grid {
            flex: 1;
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 20px;
        }

        .stat-card {
            background: rgba(255, 255, 255, 0.98);
            padding: 25px;
            border-radius: 20px;
            box-shadow: 0 10px 40px rgba(0, 0, 0, 0.3);
            display: flex;
            align-items: center;
            gap: 20px;
            transition: all 0.3s;
        }

        .stat-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 15px 50px rgba(127, 216, 190, 0.3);
        }

        .stat-icon {
            width: 60px;
            height: 60px;
            background: linear-gradient(135deg, #0D1B2A 0%, #7FD8BE 100%);
            border-radius: 15px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 28px;
            color: white;
        }

        .stat-content h3 {
            font-size: 24px;
            font-weight: 800;
            color: #1e293b;
            margin-bottom: 3px;
        }

        .stat-content p {
            font-size: 13px;
            color: #64748b;
            font-weight: 500;
        }

        /* Form Section */
        .form-section {
            display: flex;
            gap: 30px;
        }

        .form-main {
            flex: 2;
        }

        .form-sidebar {
            flex: 1;
        }

        .form-card, .info-card {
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

        .form-header {
            margin-bottom: 35px;
            padding-bottom: 20px;
            border-bottom: 2px solid #e2e8f0;
        }

        .form-header h2 {
            font-size: 26px;
            font-weight: 800;
            color: #1e293b;
            margin-bottom: 8px;
            display: flex;
            align-items: center;
            gap: 12px;
        }

        .form-header h2 i {
            color: #7FD8BE;
        }

        .form-header p {
            color: #64748b;
            font-size: 14px;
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

        .form-group {
            margin-bottom: 28px;
        }

        .form-group label {
            display: block;
            margin-bottom: 10px;
            color: #1e293b;
            font-weight: 600;
            font-size: 15px;
        }

        .form-group label i {
            margin-right: 8px;
            color: #7FD8BE;
        }

        select, input {
            width: 100%;
            padding: 16px 20px;
            border: 2px solid #e2e8f0;
            border-radius: 12px;
            font-size: 15px;
            font-family: 'Poppins', sans-serif;
            background: #f8fafc;
            transition: all 0.3s;
            font-weight: 500;
        }

        select:focus, input:focus {
            outline: none;
            border-color: #7FD8BE;
            box-shadow: 0 0 0 4px rgba(127, 216, 190, 0.15);
            background: white;
        }

        select {
            cursor: pointer;
            appearance: none;
            background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='12' height='12' viewBox='0 0 12 12'%3E%3Cpath fill='%23667eea' d='M6 9L1 4h10z'/%3E%3C/svg%3E");
            background-repeat: no-repeat;
            background-position: right 20px center;
            padding-right: 45px;
        }

        .form-row {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 20px;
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
            margin-top: 20px;
        }

        button:hover {
            transform: translateY(-3px);
            box-shadow: 0 10px 35px rgba(127, 216, 190, 0.6);
        }

        button:active {
            transform: translateY(-1px);
        }

        button i {
            margin-right: 10px;
        }

        .helper-text {
            font-size: 13px;
            color: #64748b;
            margin-top: 6px;
            font-style: italic;
        }

        /* Info Sidebar */
        .info-card {
            position: sticky;
            top: 100px;
        }

        .info-card h3 {
            font-size: 20px;
            font-weight: 700;
            color: #1e293b;
            margin-bottom: 20px;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .info-card h3 i {
            color: #7FD8BE;
        }

        .info-list {
            display: flex;
            flex-direction: column;
            gap: 15px;
        }

        .info-item {
            display: flex;
            align-items: start;
            gap: 12px;
            padding: 15px;
            background: #f8fafc;
            border-radius: 12px;
            transition: all 0.3s;
        }

        .info-item:hover {
            background: #f1f5f9;
            transform: translateX(5px);
        }

        .info-item i {
            color: #7FD8BE;
            font-size: 18px;
            margin-top: 2px;
        }

        .info-item-text h4 {
            font-size: 14px;
            font-weight: 700;
            color: #1e293b;
            margin-bottom: 3px;
        }

        .info-item-text p {
            font-size: 12px;
            color: #64748b;
            line-height: 1.5;
        }

        .promo-banner {
            margin-top: 25px;
            padding: 25px;
            background: linear-gradient(135deg, #0D1B2A 0%, #7FD8BE 100%);
            border-radius: 15px;
            color: white;
            text-align: center;
        }

        .promo-banner h4 {
            font-size: 18px;
            font-weight: 800;
            margin-bottom: 8px;
        }

        .promo-banner p {
            font-size: 13px;
            opacity: 0.95;
        }

        /* Responsive */
        @media (max-width: 1200px) {
            .page-header-wrapper {
                flex-direction: column;
            }

            .stats-grid {
                grid-template-columns: repeat(2, 1fr);
            }

            .form-section {
                flex-direction: column;
            }

            .info-card {
                position: relative;
                top: 0;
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
                width: 100%;
            }

            .nav-buttons {
                width: 100%;
                justify-content: center;
            }

            .history-btn, .logout-btn {
                flex: 1;
                justify-content: center;
            }

            .main-container {
                padding: 30px 20px;
            }

            .page-header h1 {
                font-size: 28px;
            }

            .stats-grid {
                grid-template-columns: 1fr;
            }

            .form-card, .info-card {
                padding: 30px 20px;
            }

            .form-row {
                grid-template-columns: 1fr;
            }

            button {
                padding: 16px;
                font-size: 16px;
            }
        }
    </style>

    <script>
        function loadPaket(gameId) {
            if (gameId) {
                fetch("topup_paket.php?id_game=" + gameId)
                    .then(response => response.text())
                    .then(data => document.getElementById("paket").innerHTML = data)
                    .catch(error => {
                        console.error('Error:', error);
                        document.getElementById("paket").innerHTML = '<option value="">Error loading paket</option>';
                    });
            } else {
                document.getElementById("paket").innerHTML = '<option value="">-- Pilih Game Terlebih Dahulu --</option>';
            }
        }
    </script>
</head>
<body>
    <!-- Floating Elements -->
    <div class="floating-elements">
        <i class="fas fa-gamepad floating-icon"></i>
        <i class="fas fa-gem floating-icon"></i>
        <i class="fas fa-trophy floating-icon"></i>
        <i class="fas fa-star floating-icon"></i>
        <i class="fas fa-crown floating-icon"></i>
        <i class="fas fa-fire floating-icon"></i>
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
                <div class="nav-buttons">
                    <a href="riwayat_transaksi.php" class="history-btn">
                        <i class="fas fa-history"></i> Riwayat
                    </a>
                    <a href="login.php" class="logout-btn">
                        <i class="fas fa-sign-out-alt"></i> Logout
                    </a>
                </div>
            </div>
        </div>
    </nav>

    <!-- Main Container -->
    <div class="main-container">
        <!-- Page Header with Stats -->
        <div class="page-header-wrapper">
            <div class="page-header">
                <div class="page-header-content">
                    <h1>🎮 Top Up Game</h1>
                    <p>Isi saldo game favorit kamu dengan cepat, aman, dan terpercaya. Proses otomatis 24/7!</p>
                </div>
            </div>
            <div class="stats-grid">
                <div class="stat-card">
                    <div class="stat-icon">
                        <i class="fas fa-bolt"></i>
                    </div>
                    <div class="stat-content">
                        <h3>Instant</h3>
                        <p>Proses Otomatis</p>
                    </div>
                </div>
                <div class="stat-card">
                    <div class="stat-icon">
                        <i class="fas fa-shield-check"></i>
                    </div>
                    <div class="stat-content">
                        <h3>100%</h3>
                        <p>Aman & Terpercaya</p>
                    </div>
                </div>
                <div class="stat-card">
                    <div class="stat-icon">
                        <i class="fas fa-users"></i>
                    </div>
                    <div class="stat-content">
                        <h3>10K+</h3>
                        <p>Member Aktif</p>
                    </div>
                </div>
                <div class="stat-card">
                    <div class="stat-icon">
                        <i class="fas fa-clock"></i>
                    </div>
                    <div class="stat-content">
                        <h3>24/7</h3>
                        <p>Layanan Non-Stop</p>
                    </div>
                </div>
            </div>
        </div>

        <!-- Form Section -->
        <div class="form-section">
            <!-- Main Form -->
            <div class="form-main">
                <div class="form-card">
                    <div class="form-header">
                        <h2><i class="fas fa-file-alt"></i> Formulir Top Up</h2>
                        <p>Lengkapi data berikut untuk melanjutkan transaksi</p>
                    </div>

                    <?php if ($message != ""): ?>
                        <div class="alert">
                            <i class="fas fa-exclamation-circle"></i>
                            <span><?php echo $message; ?></span>
                        </div>
                    <?php endif; ?>

                    <form method="POST">
                        <div class="form-group">
                            <label><i class="fas fa-gamepad"></i> Pilih Game</label>
                            <select name="id_game" required onchange="loadPaket(this.value)">
                                <option value="">-- Pilih Game yang Ingin di Top Up --</option>
                                <?php while($g = mysqli_fetch_assoc($games)) { ?>
                                    <option value="<?= $g['id_game'] ?>"><?= $g['nama_game'] ?></option>
                                <?php } ?>
                            </select>
                        </div>

                        <div class="form-group">
                            <label><i class="fas fa-gem"></i> Paket Top Up</label>
                            <select name="id_paket" id="paket" required>
                                <option value="">-- Pilih Game Terlebih Dahulu --</option>
                            </select>
                        </div>

                        <div class="form-row">
                            <div class="form-group">
                                <label><i class="fas fa-id-card"></i> ID Player</label>
                                <input type="text" name="player_id" placeholder="Contoh: 123456789" required>
                                <div class="helper-text">Masukkan User ID game kamu</div>
                            </div>

                            <div class="form-group">
                                <label><i class="fas fa-user"></i> Nickname (Opsional)</label>
                                <input type="text" name="nickname" placeholder="Contoh: ProGamer123">
                                <div class="helper-text">Untuk verifikasi akun</div>
                            </div>
                        </div>

                        <div class="form-group">
                            <label><i class="fas fa-credit-card"></i> Metode Pembayaran</label>
                            <select name="id_metode" required>
                                <option value="">-- Pilih Metode Pembayaran --</option>
                                <?php
                                $metode = mysqli_query($conn, "SELECT * FROM metode_pembayaran WHERE status='aktif'");
                                while($m = mysqli_fetch_assoc($metode)) {
                                    echo "<option value='{$m['id_metode']}'>{$m['nama_metode']} ({$m['jenis']})</option>";
                                }
                                ?>
                            </select>
                        </div>

                        <button type="submit" name="submit_topup">
                            <i class="fas fa-arrow-right"></i> Lanjut ke Pembayaran
                        </button>
                    </form>
                </div>
            </div>

            <!-- Sidebar Info -->
            <div class="form-sidebar">
                <div class="info-card">
                    <h3><i class="fas fa-info-circle"></i> Cara Top Up</h3>
                    <div class="info-list">
                        <div class="info-item">
                            <i class="fas fa-check-circle"></i>
                            <div class="info-item-text">
                                <h4>Pilih Game & Paket</h4>
                                <p>Pilih game dan nominal diamond yang diinginkan</p>
                            </div>
                        </div>
                        <div class="info-item">
                            <i class="fas fa-check-circle"></i>
                            <div class="info-item-text">
                                <h4>Masukkan Data</h4>
                                <p>Isi ID Player dan nickname untuk verifikasi</p>
                            </div>
                        </div>
                        <div class="info-item">
                            <i class="fas fa-check-circle"></i>
                            <div class="info-item-text">
                                <h4>Pilih Pembayaran</h4>
                                <p>Pilih metode pembayaran yang tersedia</p>
                            </div>
                        </div>
                        <div class="info-item">
                            <i class="fas fa-check-circle"></i>
                            <div class="info-item-text">
                                <h4>Selesaikan Transaksi</h4>
                                <p>Lakukan pembayaran dan diamond otomatis masuk</p>
                            </div>
                        </div>
                    </div>

                    <div class="promo-banner">
                        <h4>🎉 Promo Spesial!</h4>
                        <p>Dapatkan bonus diamond untuk pembelian paket tertentu. Buruan cek sekarang!</p>
                    </div>
                </div>
            </div>
        </div>
    </div>
</body>
</html>