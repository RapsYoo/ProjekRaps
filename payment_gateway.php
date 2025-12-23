<?php
session_start();

// Include file database dari folder config
require_once 'config/database.php';

// Cek apakah user sudah login
if (!isset($_SESSION['id_user'])) {
    header('Location: login.php');
    exit();
}

// Ambil data dari session atau POST
$id_game = $_POST['id_game'] ?? $_SESSION['temp_game'] ?? 0;
$id_paket = $_POST['id_paket'] ?? $_SESSION['temp_paket'] ?? 0;
$player_id = $_POST['player_id'] ?? $_SESSION['temp_player_id'] ?? '';
$player_nickname = $_POST['player_nickname'] ?? $_SESSION['temp_player_nickname'] ?? '';

// Validasi data
if ($id_game == 0 || $id_paket == 0 || empty($player_id)) {
    echo "<script>alert('Data tidak lengkap!'); window.location.href='topup_paket.php';</script>";
    exit();
}

// Simpan ke session untuk keperluan proses pembayaran
$_SESSION['temp_game'] = $id_game;
$_SESSION['temp_paket'] = $id_paket;
$_SESSION['temp_player_id'] = $player_id;
$_SESSION['temp_player_nickname'] = $player_nickname;

// Ambil detail game
$query_game = "SELECT * FROM games WHERE id_game = ?";
$stmt_game = $conn->prepare($query_game);
$stmt_game->bind_param("i", $id_game);
$stmt_game->execute();
$game = $stmt_game->get_result()->fetch_assoc();

if (!$game) {
    echo "<script>alert('Game tidak ditemukan!'); window.location.href='topup_paket.php';</script>";
    exit();
}

// Ambil detail paket
$query_paket = "SELECT * FROM paket_topup WHERE id_paket = ? AND id_game = ?";
$stmt_paket = $conn->prepare($query_paket);
$stmt_paket->bind_param("ii", $id_paket, $id_game);
$stmt_paket->execute();
$paket = $stmt_paket->get_result()->fetch_assoc();

if (!$paket) {
    echo "<script>alert('Paket tidak ditemukan!'); window.location.href='topup_paket.php';</script>";
    exit();
}

// Ambil semua metode pembayaran yang aktif
$query_metode = "SELECT * FROM metode_pembayaran WHERE status = 'aktif' ORDER BY jenis, nama_metode";
$result_metode = $conn->query($query_metode);

// Proses pembayaran jika form di-submit
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['id_metode'])) {
    $id_metode = $_POST['id_metode'];
    
    // Generate kode transaksi
    $tanggal = date('Ymd');
    $query_count = "SELECT COUNT(*) as total FROM transaksi WHERE DATE(tanggal_transaksi) = CURDATE()";
    $result_count = $conn->query($query_count);
    $count = $result_count->fetch_assoc()['total'] + 1;
    $kode_transaksi = 'TRX' . $tanggal . str_pad($count, 4, '0', STR_PAD_LEFT);
    
    // Insert transaksi
    $query_insert = "INSERT INTO transaksi 
                     (kode_transaksi, id_user, id_game, id_paket, id_metode, player_id, player_nickname, 
                      jumlah_diamond, total_harga, status_transaksi) 
                     VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, 'pending')";
    $stmt_insert = $conn->prepare($query_insert);
    $stmt_insert->bind_param("siiiiisid", 
        $kode_transaksi, 
        $_SESSION['id_user'], 
        $id_game, 
        $id_paket, 
        $id_metode, 
        $player_id, 
        $player_nickname, 
        $paket['jumlah_diamond'], 
        $paket['harga']
    );
    
    if ($stmt_insert->execute()) {
        $id_transaksi = $stmt_insert->insert_id;
        
        // Hapus session temporary
        unset($_SESSION['temp_game']);
        unset($_SESSION['temp_paket']);
        unset($_SESSION['temp_player_id']);
        unset($_SESSION['temp_player_nickname']);
        
        // Redirect ke halaman konfirmasi
        echo "<script>
                alert('Transaksi berhasil dibuat!\\nKode Transaksi: $kode_transaksi');
                window.location.href='pembayaran.php?id=$id_transaksi';
              </script>";
        exit();
    } else {
        $error = "Gagal membuat transaksi. Silakan coba lagi.";
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Payment Gateway - Top Up Game</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            padding: 20px;
        }

        .container {
            max-width: 900px;
            margin: 0 auto;
        }

        .header {
            text-align: center;
            color: white;
            margin-bottom: 30px;
        }

        .header h1 {
            font-size: 2rem;
            margin-bottom: 10px;
        }

        .card {
            background: white;
            border-radius: 15px;
            padding: 30px;
            box-shadow: 0 10px 40px rgba(0,0,0,0.1);
            margin-bottom: 20px;
        }

        .order-summary {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 15px;
            padding: 20px;
            background: #f8f9fa;
            border-radius: 10px;
            margin-bottom: 30px;
        }

        .order-item {
            padding: 10px;
        }

        .order-item label {
            display: block;
            font-size: 0.85rem;
            color: #6c757d;
            margin-bottom: 5px;
            font-weight: 600;
        }

        .order-item .value {
            font-size: 1rem;
            color: #333;
            font-weight: 500;
        }

        .total-section {
            grid-column: 1 / -1;
            text-align: right;
            padding-top: 15px;
            border-top: 2px solid #dee2e6;
        }

        .total-section .total-label {
            font-size: 1.1rem;
            color: #495057;
            font-weight: 600;
        }

        .total-section .total-value {
            font-size: 1.8rem;
            color: #667eea;
            font-weight: 700;
            margin-top: 5px;
        }

        .section-title {
            font-size: 1.3rem;
            color: #333;
            margin-bottom: 20px;
            padding-bottom: 10px;
            border-bottom: 2px solid #667eea;
        }

        .payment-methods {
            display: grid;
            gap: 15px;
        }

        .payment-category {
            margin-bottom: 20px;
        }

        .category-title {
            font-size: 1rem;
            color: #667eea;
            font-weight: 600;
            margin-bottom: 12px;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .payment-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(200px, 1fr));
            gap: 12px;
        }

        .payment-option {
            position: relative;
        }

        .payment-option input[type="radio"] {
            position: absolute;
            opacity: 0;
            cursor: pointer;
        }

        .payment-label {
            display: flex;
            align-items: center;
            padding: 15px;
            border: 2px solid #e0e0e0;
            border-radius: 10px;
            cursor: pointer;
            transition: all 0.3s ease;
            background: white;
        }

        .payment-label:hover {
            border-color: #667eea;
            background: #f8f9ff;
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(102, 126, 234, 0.1);
        }

        .payment-option input[type="radio"]:checked + .payment-label {
            border-color: #667eea;
            background: #f0f3ff;
            box-shadow: 0 5px 15px rgba(102, 126, 234, 0.2);
        }

        .payment-icon {
            width: 40px;
            height: 40px;
            margin-right: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            background: #f8f9fa;
            border-radius: 8px;
            font-size: 1.2rem;
        }

        .payment-info {
            flex: 1;
        }

        .payment-name {
            font-weight: 600;
            color: #333;
            margin-bottom: 3px;
        }

        .payment-detail {
            font-size: 0.8rem;
            color: #6c757d;
        }

        .btn-submit {
            width: 100%;
            padding: 15px;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            border: none;
            border-radius: 10px;
            font-size: 1.1rem;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
            margin-top: 20px;
        }

        .btn-submit:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 25px rgba(102, 126, 234, 0.3);
        }

        .btn-submit:disabled {
            background: #ccc;
            cursor: not-allowed;
            transform: none;
        }

        .btn-submit:active {
            transform: translateY(0);
        }

        .btn-back {
            display: inline-block;
            color: white;
            text-decoration: none;
            padding: 10px 20px;
            background: rgba(255,255,255,0.2);
            border-radius: 8px;
            margin-bottom: 20px;
            transition: all 0.3s ease;
        }

        .btn-back:hover {
            background: rgba(255,255,255,0.3);
        }

        .alert {
            padding: 15px;
            background: #f8d7da;
            color: #721c24;
            border-radius: 10px;
            margin-bottom: 20px;
            border-left: 4px solid #dc3545;
        }

        @media (max-width: 768px) {
            .order-summary {
                grid-template-columns: 1fr;
            }

            .payment-grid {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <a href="topup_paket.php" class="btn-back">← Kembali</a>
            <h1>💳 Payment Gateway</h1>
            <p>Pilih metode pembayaran untuk menyelesaikan transaksi</p>
        </div>

        <?php if (isset($error)): ?>
            <div class="alert"><?= $error ?></div>
        <?php endif; ?>

        <div class="card">
            <div class="order-summary">
                <div class="order-item">
                    <label>Game</label>
                    <div class="value"><?= htmlspecialchars($game['nama_game']) ?></div>
                </div>
                <div class="order-item">
                    <label>Paket</label>
                    <div class="value"><?= htmlspecialchars($paket['nama_paket']) ?></div>
                </div>
                <div class="order-item">
                    <label>Player ID</label>
                    <div class="value"><?= htmlspecialchars($player_id) ?></div>
                </div>
                <div class="order-item">
                    <label>Nickname</label>
                    <div class="value"><?= htmlspecialchars($player_nickname ?: '-') ?></div>
                </div>
                <div class="total-section">
                    <div class="total-label">Total Pembayaran</div>
                    <div class="total-value">Rp <?= number_format($paket['harga'], 0, ',', '.') ?></div>
                </div>
            </div>

            <h2 class="section-title">Pilih Metode Pembayaran</h2>

            <form method="POST" action="" id="paymentForm">
                <input type="hidden" name="id_game" value="<?= $id_game ?>">
                <input type="hidden" name="id_paket" value="<?= $id_paket ?>">
                <input type="hidden" name="player_id" value="<?= htmlspecialchars($player_id) ?>">
                <input type="hidden" name="player_nickname" value="<?= htmlspecialchars($player_nickname) ?>">

                <?php
                $methods_by_type = [
                    'transfer' => [],
                    'e-wallet' => [],
                    'pulsa' => []
                ];

                while ($metode = $result_metode->fetch_assoc()) {
                    $methods_by_type[$metode['jenis']][] = $metode;
                }

                $icons = [
                    'transfer' => '🏦',
                    'e-wallet' => '💰',
                    'pulsa' => '📱'
                ];

                $type_labels = [
                    'transfer' => 'Transfer Bank',
                    'e-wallet' => 'E-Wallet',
                    'pulsa' => 'Pulsa'
                ];

                foreach ($methods_by_type as $type => $methods):
                    if (count($methods) > 0):
                ?>
                    <div class="payment-category">
                        <div class="category-title"><?= $type_labels[$type] ?></div>
                        <div class="payment-grid">
                            <?php foreach ($methods as $metode): ?>
                                <div class="payment-option">
                                    <input type="radio" 
                                           name="id_metode" 
                                           id="metode_<?= $metode['id_metode'] ?>" 
                                           value="<?= $metode['id_metode'] ?>" 
                                           required>
                                    <label for="metode_<?= $metode['id_metode'] ?>" class="payment-label">
                                        <div class="payment-icon"><?= $icons[$type] ?></div>
                                        <div class="payment-info">
                                            <div class="payment-name"><?= htmlspecialchars($metode['nama_metode']) ?></div>
                                            <div class="payment-detail"><?= htmlspecialchars($metode['atas_nama']) ?></div>
                                        </div>
                                    </label>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                <?php 
                    endif;
                endforeach; 
                ?>

                <button type="submit" class="btn-submit" id="btnSubmit">Lanjutkan Pembayaran</button>
            </form>
        </div>
    </div>

    <script>
        // Validasi form sebelum submit
        document.getElementById('paymentForm').addEventListener('submit', function(e) {
            const selectedPayment = document.querySelector('input[name="id_metode"]:checked');
            if (!selectedPayment) {
                e.preventDefault();
                alert('Silakan pilih metode pembayaran terlebih dahulu!');
                return false;
            }
            
            // Disable button untuk mencegah double submit
            document.getElementById('btnSubmit').disabled = true;
            document.getElementById('btnSubmit').textContent = 'Memproses...';
        });
    </script>
</body>
</html>