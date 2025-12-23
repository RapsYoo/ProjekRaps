<?php
// Script untuk auto-cancel transaksi yang sudah expired
include '../config.php';

// Update transaksi waiting yang sudah expired menjadi dibatalkan
$query_cancel = "UPDATE transaksi 
                 SET status_transaksi = 'dibatalkan',
                     catatan = 'Transaksi dibatalkan otomatis karena melewati batas waktu pembayaran (24 jam)'
                 WHERE status_transaksi = 'waiting' 
                 AND expired_at < NOW()
                 AND expired_at IS NOT NULL";

$result = mysqli_query($conn, $query_cancel);

if ($result) {
    $affected = mysqli_affected_rows($conn);
    echo "✅ Auto-cancel berhasil dijalankan!\n";
    echo "📊 Jumlah transaksi yang dibatalkan: $affected\n";
} else {
    echo "❌ Error: " . mysqli_error($conn) . "\n";
}
?>