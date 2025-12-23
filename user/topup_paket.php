<?php
include('../config.php');

if (isset($_GET['id_game'])) {
    $id_game = $_GET['id_game'];
    $paket = mysqli_query($conn, "SELECT * FROM paket_topup WHERE id_game='$id_game' AND status='tersedia'");
    echo '<option value="">-- Pilih Paket --</option>';
    while ($p = mysqli_fetch_assoc($paket)) {
        echo "<option value='{$p['id_paket']}'>{$p['nama_paket']} - {$p['harga']} (Rp)</option>";
    }
}
?>