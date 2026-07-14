<?php
require_once '../config/db.php';
define('REQUIRED_ROLE', 'Member');
require_once '../includes/auth_check.php';

// Handle borrow request
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'borrow') {
    $book_id = (int)$_POST['book_id'];
    $user_id = $_SESSION['user_id'];

    // Check if book exists and has stock
    $book = $conn->query("SELECT * FROM books WHERE id = $book_id")->fetch_assoc();
    if (!$book) {
        setFlash('error', 'Buku tidak ditemukan.');
        redirect(BASE_URL . '/member/katalog_buku.php');
    }

    if ($book['stok'] <= 0) {
        setFlash('error', 'Stok buku habis. Tidak bisa mengajukan peminjaman.');
        redirect(BASE_URL . '/member/katalog_buku.php');
    }

    // Check if member already has a pending or active loan for this book
    $existing = $conn->query("SELECT id FROM transactions WHERE user_id = $user_id AND book_id = $book_id AND status IN ('Pending', 'Dipinjam')");
    if ($existing->num_rows > 0) {
        setFlash('warning', 'Anda sudah memiliki peminjaman aktif atau pending untuk buku ini.');
        redirect(BASE_URL . '/member/katalog_buku.php');
    }

    // Create pending transaction (stock NOT deducted yet)
    $stmt = $conn->prepare("INSERT INTO transactions (user_id, book_id, status) VALUES (?, ?, 'Pending')");
    $stmt->bind_param("ii", $user_id, $book_id);

    if ($stmt->execute()) {
        setFlash('success', 'Peminjaman berhasil diajukan! Menunggu persetujuan admin.');
    } else {
        setFlash('error', 'Gagal mengajukan peminjaman. Silakan coba lagi.');
    }
    $stmt->close();
    redirect(BASE_URL . '/member/katalog_buku.php');
}

redirect(BASE_URL . '/member/katalog_buku.php');
?>
