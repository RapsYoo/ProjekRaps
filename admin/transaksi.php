<?php
session_start();
include '../config/database.php';

// Cek apakah admin sudah login
if (!isset($_SESSION['admin_id'])) {
    header("Location: login.php");
    exit;
}

// Proses verifikasi / tolak
if (isset($_GET['aksi']) && isset($_GET['id'])) {
    $id = intval($_GET['id']);
    $aksi = $_GET['aksi'];

    if ($aksi === 'verifikasi') {
        $query = "UPDATE transaksi SET status='Terverifikasi' WHERE id_transaksi='$id'";
    } elseif ($aksi === 'tolak') {
        $query = "UPDATE transaksi SET status='Ditolak' WHERE id_transaksi='$id'";
    }

    if (isset($query) && mysqli_query($conn, $query)) {
        echo "<script>alert('Status transaksi berhasil diperbarui!'); window.location='transaksi.php';</script>";
        exit;
    } else {
        echo "<script>alert('Gagal memperbarui status transaksi!');</script>";
    }
}

// Ambil semua transaksi
$query = mysqli_query($conn, "
    SELECT t.*, u.username, g.nama_game, p.jumlah_diamond, p.harga, m.nama_metode 
    FROM transaksi t
    JOIN users u ON t.id_user = u.id_user
    JOIN games g ON t.id_game = g.id_game
    JOIN paket_topup p ON t.id_paket = p.id_paket
    JOIN metode_pembayaran m ON t.id_metode = m.id_metode
    ORDER BY t.tanggal DESC
");
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Data Transaksi</title>
    <style>
        body { font-family: Arial, sans-serif; background: linear-gradient(135deg, #0D1B2A 0%, #7FD8BE 100%); }
        .container { width: 90%; margin: 30px auto; background: white; padding: 20px; border-radius: 10px; box-shadow: 0 0 10px rgba(0,0,0,0.1); }
        table { width: 100%; border-collapse: collapse; }
        th, td { padding: 10px; border-bottom: 1px solid #ddd; text-align: center; }
        th { background: #27ae60; color: white; }
        a.btn { padding: 6px 12px; border-radius: 4px; text-decoration: none; color: white; }
        .verif { background: #27ae60; }
        .tolak { background: #e74c3c; }
        .disabled { background: #ccc; cursor: not-allowed; }
        img { width: 80px; border-radius: 6px; }
    </style>
</head>
<body>
    <div class="container">
        <h2>📋 Data Transaksi</h2>
        <table>
            <tr>
                <th>No</th>
                <th>Kode Transaksi</th>
                <th>User</th>
                <th>Game</th>
                <th>Diamond</th>
                <th>Harga</th>
                <th>Metode</th>
                <th>Bukti</th>
                <th>Status</th>
                <th>Aksi</th>
            </tr>

            <?php $no = 1; while ($row = mysqli_fetch_assoc($query)): ?>
            <tr>
                <td><?= $no++ ?></td>
                <td><?= htmlspecialchars($row['kode_transaksi']) ?></td>
                <td><?= htmlspecialchars($row['username']) ?></td>
                <td><?= htmlspecialchars($row['nama_game']) ?></td>
                <td><?= htmlspecialchars($row['jumlah_diamond']) ?></td>
                <td>Rp<?= number_format($row['total_harga'], 0, ',', '.') ?></td>
                <td><?= htmlspecialchars($row['nama_metode']) ?></td>
                <td>
                    <?php if ($row['bukti_pembayaran']): ?>
                        <a href="../uploads/<?= $row['bukti_pembayaran'] ?>" target="_blank">
                            <img src="../uploads/<?= $row['bukti_pembayaran'] ?>" alt="Bukti">
                        </a>
                    <?php else: ?>
                        <em>Belum upload</em>
                    <?php endif; ?>
                </td>
                <td><?= htmlspecialchars($row['status']) ?></td>
                <td>
                    <?php if ($row['status'] == 'Menunggu Verifikasi'): ?>
                        <a href="?aksi=verifikasi&id=<?= $row['id_transaksi'] ?>" class="btn verif">Verifikasi</a>
                        <a href="?aksi=tolak&id=<?= $row['id_transaksi'] ?>" class="btn tolak">Tolak</a>
                    <?php else: ?>
                        <span class="btn disabled"><?= htmlspecialchars($row['status']) ?></span>
                    <?php endif; ?>
                </td>
            </tr>
            <?php endwhile; ?>
        </table>
    </div>
</body>
</html>
