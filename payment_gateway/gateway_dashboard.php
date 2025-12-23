<?php
session_start();
include '../config.php';

// Pastikan gateway sudah login DAN role-nya gateway (bukan admin/user)
if (!isset($_SESSION['id_gateway']) || $_SESSION['role'] != 'gateway') {
    header("Location: login.php");
    exit;
}

$nama_gateway = $_SESSION['nama_gateway'] ?? 'Gateway Admin';

// Simulasi Payment Gateway Dashboard
// Halaman untuk Payment Gateway memproses dan memvalidasi pembayaran

// Ambil semua transaksi yang menunggu konfirmasi gateway (pending dengan bukti pembayaran)
$query = "SELECT 
    t.*,
    u.nama as nama_user,
    u.email as email_user,
    g.nama_game,
    p.jumlah_diamond,
    p.harga,
    m.nama_metode,
    m.jenis as jenis_pembayaran
FROM transaksi t
JOIN users u ON t.id_user = u.id_user
JOIN games g ON t.id_game = g.id_game
JOIN paket_topup p ON t.id_paket = p.id_paket
JOIN metode_pembayaran m ON t.id_metode = m.id_metode
WHERE t.bukti_pembayaran IS NOT NULL 
AND t.status_transaksi = 'pending'
ORDER BY t.tanggal_transaksi DESC";

$result = mysqli_query($conn, $query);

// Proses konfirmasi pembayaran dari Gateway
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['action'])) {
    $id_transaksi = mysqli_real_escape_string($conn, $_POST['id_transaksi']);
    $action = $_POST['action']; // approve atau reject
    $catatan_gateway = mysqli_real_escape_string($conn, $_POST['catatan'] ?? '');
    
    if ($action == 'approve') {
        // Gateway approve → status success
        $status_baru = 'success';
        $tanggal_selesai = date('Y-m-d H:i:s');
        $catatan = "Pembayaran berhasil divalidasi oleh Payment Gateway. " . $catatan_gateway;
        
        $query_update = "UPDATE transaksi SET 
                        status_transaksi = '$status_baru',
                        tanggal_selesai = '$tanggal_selesai',
                        catatan = '$catatan'
                        WHERE id_transaksi = '$id_transaksi'";
        
        if (mysqli_query($conn, $query_update)) {
            echo "<script>alert('✅ Pembayaran berhasil dikonfirmasi!'); window.location.href='';</script>";
        } else {
            echo "<script>alert('Gagal mengupdate: " . mysqli_error($conn) . "');</script>";
        }
        
    } elseif ($action == 'reject') {
        // Gateway reject → status failed
        $status_baru = 'failed';
        $catatan = "Pembayaran ditolak oleh Payment Gateway. Alasan: " . $catatan_gateway;
        
        $query_update = "UPDATE transaksi SET 
                        status_transaksi = '$status_baru',
                        catatan = '$catatan'
                        WHERE id_transaksi = '$id_transaksi'";
        
        if (mysqli_query($conn, $query_update)) {
            echo "<script>alert('❌ Pembayaran ditolak!'); window.location.href='';</script>";
        } else {
            echo "<script>alert('Gagal mengupdate: " . mysqli_error($conn) . "');</script>";
        }
    }
}

// Hitung statistik
$query_stats = "SELECT 
    COUNT(*) as total_pending,
    SUM(total_harga) as total_nominal
FROM transaksi 
WHERE status_transaksi = 'pending' 
AND bukti_pembayaran IS NOT NULL";
$stats = mysqli_fetch_assoc(mysqli_query($conn, $query_stats));
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Payment Gateway Dashboard</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: linear-gradient(135deg, #1e3c72 0%, #2a5298 100%);
            min-height: 100vh;
            padding: 20px;
        }

        .container {
            max-width: 1400px;
            margin: 0 auto;
        }

        .header {
            background: white;
            padding: 30px;
            border-radius: 15px;
            margin-bottom: 30px;
            box-shadow: 0 5px 20px rgba(0,0,0,0.1);
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .header h1 {
            color: #1e3c72;
            font-size: 2rem;
            margin-bottom: 5px;
        }

        .header p {
            color: #666;
            font-size: 0.95rem;
        }

        .stats {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }

        .stat-card {
            background: white;
            padding: 25px;
            border-radius: 12px;
            box-shadow: 0 5px 20px rgba(0,0,0,0.1);
        }

        .stat-card h3 {
            color: #666;
            font-size: 0.9rem;
            margin-bottom: 10px;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .stat-card .value {
            color: #1e3c72;
            font-size: 1.8rem;
            font-weight: 700;
        }

        .card {
            background: white;
            border-radius: 15px;
            padding: 30px;
            box-shadow: 0 5px 20px rgba(0,0,0,0.1);
        }

        .card-header {
            margin-bottom: 25px;
            padding-bottom: 15px;
            border-bottom: 2px solid #f0f0f0;
        }

        .card-header h2 {
            color: #333;
            font-size: 1.5rem;
        }

        .transaction-grid {
            display: grid;
            gap: 20px;
        }

        .transaction-item {
            background: #f8f9fa;
            border-radius: 12px;
            padding: 20px;
            border-left: 4px solid #ffc107;
            transition: all 0.3s ease;
        }

        .transaction-item:hover {
            transform: translateX(5px);
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
        }

        .transaction-header {
            display: flex;
            justify-content: space-between;
            align-items: start;
            margin-bottom: 15px;
            flex-wrap: wrap;
            gap: 10px;
        }

        .transaction-code {
            font-size: 1.2rem;
            font-weight: 700;
            color: #1e3c72;
        }

        .transaction-date {
            color: #666;
            font-size: 0.85rem;
        }

        .transaction-body {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 15px;
            margin-bottom: 15px;
        }

        .transaction-info {
            display: flex;
            flex-direction: column;
        }

        .transaction-info label {
            font-size: 0.8rem;
            color: #999;
            margin-bottom: 3px;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .transaction-info .value {
            font-size: 0.95rem;
            color: #333;
            font-weight: 600;
        }

        .transaction-amount {
            font-size: 1.3rem;
            color: #28a745;
            font-weight: 700;
        }

        .bukti-pembayaran {
            margin: 15px 0;
            padding: 15px;
            background: white;
            border-radius: 8px;
        }

        .bukti-pembayaran img {
            max-width: 300px;
            border-radius: 8px;
            border: 2px solid #ddd;
            cursor: pointer;
            transition: all 0.3s ease;
        }

        .bukti-pembayaran img:hover {
            transform: scale(1.05);
            border-color: #1e3c72;
        }

        .transaction-actions {
            display: flex;
            gap: 10px;
            margin-top: 15px;
        }

        .btn {
            flex: 1;
            padding: 12px 20px;
            border: none;
            border-radius: 8px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
            font-size: 0.95rem;
        }

        .btn-approve {
            background: #28a745;
            color: white;
        }

        .btn-approve:hover {
            background: #218838;
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(40, 167, 69, 0.3);
        }

        .btn-reject {
            background: #dc3545;
            color: white;
        }

        .btn-reject:hover {
            background: #c82333;
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(220, 53, 69, 0.3);
        }

        .empty-state {
            text-align: center;
            padding: 60px 20px;
            color: #999;
        }

        .empty-state img {
            width: 150px;
            opacity: 0.5;
            margin-bottom: 20px;
        }

        .modal {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0,0,0,0.8);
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
            border-radius: 15px;
            max-width: 500px;
            width: 90%;
        }

        .modal-header {
            margin-bottom: 20px;
        }

        .modal-header h3 {
            color: #333;
            margin-bottom: 10px;
        }

        .form-group {
            margin-bottom: 20px;
        }

        .form-group label {
            display: block;
            margin-bottom: 8px;
            color: #333;
            font-weight: 600;
        }

        .form-group textarea {
            width: 100%;
            padding: 12px;
            border: 2px solid #e0e0e0;
            border-radius: 8px;
            font-family: inherit;
            resize: vertical;
            min-height: 100px;
        }

        .modal-actions {
            display: flex;
            gap: 10px;
        }

        .btn-cancel {
            background: #6c757d;
            color: white;
        }

        .btn-cancel:hover {
            background: #5a6268;
        }

        .badge {
            display: inline-block;
            padding: 5px 12px;
            border-radius: 20px;
            font-size: 0.8rem;
            font-weight: 600;
        }

        .badge-warning {
            background: #ffc107;
            color: #333;
        }

        @media (max-width: 768px) {
            .transaction-body {
                grid-template-columns: 1fr;
            }

            .transaction-actions {
                flex-direction: column;
            }
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <div>
                <h1>💳 Payment Gateway Dashboard</h1>
                <p>Validasi dan konfirmasi pembayaran dari user</p>
            </div>
            <div style="text-align: right;">
                <div style="font-weight: 600; color: #1e3c72; margin-bottom: 5px;">
                    👤 <?= htmlspecialchars($nama_gateway) ?>
                </div>
                <a href="login.php" style="color: #dc3545; text-decoration: none; font-size: 0.9rem;">
                    🚪 Logout
                </a>
            </div>
        </div>

        <div class="stats">
            <div class="stat-card">
                <h3>Transaksi Menunggu</h3>
                <div class="value"><?= $stats['total_pending'] ?? 0 ?></div>
            </div>
            <div class="stat-card">
                <h3>Total Nominal</h3>
                <div class="value">Rp <?= number_format($stats['total_nominal'] ?? 0, 0, ',', '.') ?></div>
            </div>
        </div>

        <div class="card">
            <div class="card-header">
                <h2>📋 Daftar Pembayaran Menunggu Konfirmasi</h2>
            </div>

            <?php if ($result && mysqli_num_rows($result) > 0): ?>
                <div class="transaction-grid">
                    <?php while ($row = mysqli_fetch_assoc($result)): ?>
                        <div class="transaction-item">
                            <div class="transaction-header">
                                <div>
                                    <div class="transaction-code"><?= htmlspecialchars($row['kode_transaksi']) ?></div>
                                    <div class="transaction-date">
                                        <?= date('d M Y H:i', strtotime($row['tanggal_transaksi'])) ?>
                                    </div>
                                </div>
                                <span class="badge badge-warning">PENDING</span>
                            </div>

                            <div class="transaction-body">
                                <div class="transaction-info">
                                    <label>User</label>
                                    <div class="value"><?= htmlspecialchars($row['nama_user']) ?></div>
                                    <small style="color: #666;"><?= htmlspecialchars($row['email_user']) ?></small>
                                </div>

                                <div class="transaction-info">
                                    <label>Game</label>
                                    <div class="value"><?= htmlspecialchars($row['nama_game']) ?></div>
                                    <small style="color: #666;"><?= number_format($row['jumlah_diamond']) ?> Diamond</small>
                                </div>

                                <div class="transaction-info">
                                    <label>Player ID</label>
                                    <div class="value"><?= htmlspecialchars($row['player_id']) ?></div>
                                    <?php if(!empty($row['player_nickname'])): ?>
                                    <small style="color: #666;"><?= htmlspecialchars($row['player_nickname']) ?></small>
                                    <?php endif; ?>
                                </div>

                                <div class="transaction-info">
                                    <label>Metode Pembayaran</label>
                                    <div class="value"><?= htmlspecialchars($row['nama_metode']) ?></div>
                                    <small style="color: #666;"><?= htmlspecialchars($row['jenis_pembayaran']) ?></small>
                                </div>

                                <div class="transaction-info">
                                    <label>Total Pembayaran</label>
                                    <div class="transaction-amount">
                                        Rp <?= number_format($row['total_harga'], 0, ',', '.') ?>
                                    </div>
                                </div>
                            </div>

                            <div class="bukti-pembayaran">
                                <label style="display: block; margin-bottom: 10px; font-weight: 600;">Bukti Pembayaran:</label>
                                <a href="../uploads/<?= htmlspecialchars($row['bukti_pembayaran']) ?>" target="_blank">
                                    <img src="../uploads/<?= htmlspecialchars($row['bukti_pembayaran']) ?>" 
                                         alt="Bukti Pembayaran"
                                         onerror="this.src='https://via.placeholder.com/300x200?text=Gambar+Tidak+Ditemukan'">
                                </a>
                            </div>

                            <div class="transaction-actions">
                                <button class="btn btn-approve" 
                                        onclick="showModal(<?= $row['id_transaksi'] ?>, 'approve', '<?= htmlspecialchars($row['kode_transaksi']) ?>')">
                                    ✓ Approve Pembayaran
                                </button>
                                <button class="btn btn-reject" 
                                        onclick="showModal(<?= $row['id_transaksi'] ?>, 'reject', '<?= htmlspecialchars($row['kode_transaksi']) ?>')">
                                    ✗ Reject Pembayaran
                                </button>
                            </div>
                        </div>
                    <?php endwhile; ?>
                </div>
            <?php else: ?>
                <div class="empty-state">
                    <h3>📭 Tidak Ada Transaksi</h3>
                    <p>Belum ada pembayaran yang menunggu konfirmasi</p>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <!-- Modal Konfirmasi -->
    <div class="modal" id="confirmModal">
        <div class="modal-content">
            <div class="modal-header">
                <h3 id="modalTitle"></h3>
                <p id="modalSubtitle" style="color: #666;"></p>
            </div>

            <form method="POST" action="">
                <input type="hidden" name="id_transaksi" id="modalTransaksiId">
                <input type="hidden" name="action" id="modalAction">

                <div class="form-group">
                    <label>Catatan (Opsional)</label>
                    <textarea name="catatan" id="modalCatatan" 
                              placeholder="Tambahkan catatan jika diperlukan..."></textarea>
                </div>

                <div class="modal-actions">
                    <button type="button" class="btn btn-cancel" onclick="closeModal()">Batal</button>
                    <button type="submit" class="btn" id="modalSubmitBtn">Konfirmasi</button>
                </div>
            </form>
        </div>
    </div>

    <script>
        function showModal(idTransaksi, action, kodeTransaksi) {
            const modal = document.getElementById('confirmModal');
            const title = document.getElementById('modalTitle');
            const subtitle = document.getElementById('modalSubtitle');
            const submitBtn = document.getElementById('modalSubmitBtn');
            const catatan = document.getElementById('modalCatatan');
            
            document.getElementById('modalTransaksiId').value = idTransaksi;
            document.getElementById('modalAction').value = action;
            
            if (action === 'approve') {
                title.textContent = '✓ Approve Pembayaran';
                subtitle.textContent = 'Transaksi: ' + kodeTransaksi;
                submitBtn.className = 'btn btn-approve';
                submitBtn.textContent = 'Approve';
                catatan.placeholder = 'Contoh: Pembayaran valid, nomor rekening sesuai';
            } else {
                title.textContent = '✗ Reject Pembayaran';
                subtitle.textContent = 'Transaksi: ' + kodeTransaksi;
                submitBtn.className = 'btn btn-reject';
                submitBtn.textContent = 'Reject';
                catatan.placeholder = 'Contoh: Nominal tidak sesuai, rekening tidak valid';
            }
            
            modal.classList.add('active');
        }

        function closeModal() {
            document.getElementById('confirmModal').classList.remove('active');
            document.getElementById('modalCatatan').value = '';
        }

        // Close modal saat klik di luar
        document.getElementById('confirmModal').addEventListener('click', function(e) {
            if (e.target === this) {
                closeModal();
            }
        });
    </script>
</body>
</html>