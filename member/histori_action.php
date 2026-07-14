<?php
require_once '../config/db.php';
define('REQUIRED_ROLE', 'Member');
require_once '../includes/auth_check.php';

$user_id = $_SESSION['user_id'];

// Report return — this notifies admin by leaving the status as 'Dipinjam'
// The actual return validation happens on admin side
if (isset($_GET['action']) && $_GET['action'] === 'report_return' && isset($_GET['id'])) {
    $id = (int)$_GET['id'];

    // Verify this transaction belongs to the current user and is in 'Dipinjam' status
    $trans = $conn->query("SELECT * FROM transactions WHERE id = $id AND user_id = $user_id AND status = 'Dipinjam'")->fetch_assoc();

    if ($trans) {
        // Set tanggal_kembali as today to signal intent to return
        $today = date('Y-m-d');
        $conn->query("UPDATE transactions SET tanggal_kembali = '$today' WHERE id = $id");

        setFlash('success', 'Pengembalian buku telah dilaporkan. Menunggu validasi admin.');
    } else {
        setFlash('error', 'Transaksi tidak ditemukan atau status tidak valid.');
    }

    redirect(BASE_URL . '/member/histori_peminjaman.php');
}

redirect(BASE_URL . '/member/histori_peminjaman.php');
?>
