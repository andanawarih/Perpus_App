<?php
require_once '../config/db.php';
define('REQUIRED_ROLE', 'Admin');
require_once '../includes/auth_check.php';

// ============================================
// APPROVE Pending → Dipinjam (Stock -= 1)
// ============================================
if (isset($_GET['action']) && $_GET['action'] === 'approve' && isset($_GET['id'])) {
    $id = (int)$_GET['id'];

    // Get transaction details
    $trans = $conn->query("SELECT * FROM transactions WHERE id = $id AND status = 'Pending'")->fetch_assoc();

    if ($trans) {
        $book_id = $trans['book_id'];

        // Check stock availability
        $book = $conn->query("SELECT stok FROM books WHERE id = $book_id")->fetch_assoc();
        if ($book && $book['stok'] > 0) {
            $today = date('Y-m-d');
            $tempo = date('Y-m-d', strtotime('+7 days'));

            // Update transaction: Pending → Dipinjam
            $conn->query("UPDATE transactions SET status = 'Dipinjam', tanggal_pinjam = '$today', tanggal_tempo = '$tempo' WHERE id = $id");

            // Deduct stock
            $conn->query("UPDATE books SET stok = stok - 1 WHERE id = $book_id");

            setFlash('success', 'Peminjaman berhasil disetujui! Stok buku dikurangi 1.');
        } else {
            setFlash('error', 'Stok buku habis. Peminjaman tidak bisa disetujui.');
        }
    } else {
        setFlash('error', 'Transaksi tidak ditemukan atau sudah diproses.');
    }

    redirect(BASE_URL . '/admin/validasi_sirkulasi.php');
}

// ============================================
// REJECT Pending → Ditolak (No stock change)
// ============================================
if (isset($_GET['action']) && $_GET['action'] === 'reject' && isset($_GET['id'])) {
    $id = (int)$_GET['id'];

    $result = $conn->query("UPDATE transactions SET status = 'Ditolak' WHERE id = $id AND status = 'Pending'");
    if ($conn->affected_rows > 0) {
        setFlash('success', 'Peminjaman ditolak.');
    } else {
        setFlash('error', 'Transaksi tidak ditemukan atau sudah diproses.');
    }

    redirect(BASE_URL . '/admin/validasi_sirkulasi.php');
}

// ============================================
// RETURN Dipinjam → Kembali (Stock += 1, Fine calc)
// ============================================
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'return') {
    $id = (int)$_POST['transaction_id'];

    // Get transaction
    $trans = $conn->query("SELECT * FROM transactions WHERE id = $id AND status = 'Dipinjam'")->fetch_assoc();

    if ($trans) {
        $book_id = $trans['book_id'];
        $tanggal_kembali = date('Y-m-d');
        $denda = 0;

        // Calculate fine if late
        if ($trans['tanggal_tempo']) {
            $due = strtotime($trans['tanggal_tempo']);
            $returned = strtotime($tanggal_kembali);

            if ($returned > $due) {
                $days_late = ceil(($returned - $due) / (60 * 60 * 24));
                $denda = $days_late * 5000; // Rp 5.000 per day
            }
        }

        // Update transaction: Dipinjam → Kembali
        $stmt = $conn->prepare("UPDATE transactions SET status = 'Kembali', tanggal_kembali = ?, denda = ? WHERE id = ?");
        $stmt->bind_param("sdi", $tanggal_kembali, $denda, $id);
        $stmt->execute();
        $stmt->close();

        // Add stock back
        $conn->query("UPDATE books SET stok = stok + 1 WHERE id = $book_id");

        // Insert fine record if applicable
        if ($denda > 0) {
            $stmt = $conn->prepare("INSERT INTO fines (transaction_id, jumlah, status_bayar) VALUES (?, ?, 'Belum')");
            $stmt->bind_param("id", $id, $denda);
            $stmt->execute();
            $stmt->close();

            setFlash('warning', "Buku dikembalikan terlambat. Denda: " . formatRupiah($denda));
        } else {
            setFlash('success', 'Buku berhasil dikembalikan tepat waktu!');
        }
    } else {
        setFlash('error', 'Transaksi tidak ditemukan atau sudah dikembalikan.');
    }

    redirect(BASE_URL . '/admin/validasi_sirkulasi.php');
}

redirect(BASE_URL . '/admin/validasi_sirkulasi.php');
?>
