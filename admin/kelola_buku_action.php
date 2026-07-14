<?php
require_once '../config/db.php';
define('REQUIRED_ROLE', 'Admin');
require_once '../includes/auth_check.php';

// ============================================
// Book CRUD Action Handler
// ============================================

// ADD BOOK
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'add') {
    $judul = sanitize($conn, $_POST['judul']);
    $pengarang = sanitize($conn, $_POST['pengarang']);
    $penerbit = sanitize($conn, $_POST['penerbit']);
    $stok = (int)$_POST['stok'];
    $tahun = !empty($_POST['tahun_terbit']) ? (int)$_POST['tahun_terbit'] : null;
    $kategori = sanitize($conn, $_POST['kategori'] ?? 'Umum');
    $kode_buku = generateBookCode($conn);

    // Handle cover image upload
    $cover = null;
    if (isset($_FILES['cover_image']) && $_FILES['cover_image']['error'] === 0) {
        $allowed = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
        $ext = strtolower(pathinfo($_FILES['cover_image']['name'], PATHINFO_EXTENSION));
        if (in_array($ext, $allowed)) {
            $filename = 'cover_' . time() . '_' . rand(1000, 9999) . '.' . $ext;
            $uploadDir = __DIR__ . '/../assets/uploads/covers/';
            if (!is_dir($uploadDir)) {
                mkdir($uploadDir, 0777, true);
            }
            if (move_uploaded_file($_FILES['cover_image']['tmp_name'], $uploadDir . $filename)) {
                $cover = $filename;
            }
        }
    }

    $stmt = $conn->prepare("INSERT INTO books (kode_buku, judul, pengarang, penerbit, stok, tahun_terbit, kategori, cover_image) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
    $stmt->bind_param("ssssisss", $kode_buku, $judul, $pengarang, $penerbit, $stok, $tahun, $kategori, $cover);

    if ($stmt->execute()) {
        setFlash('success', 'Buku berhasil ditambahkan!');
    } else {
        setFlash('error', 'Gagal menambahkan buku.');
    }
    $stmt->close();
    redirect(BASE_URL . '/admin/kelola_buku.php');
}

// EDIT BOOK
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'edit') {
    $id = (int)$_POST['edit_id'];
    $judul = sanitize($conn, $_POST['edit_judul']);
    $pengarang = sanitize($conn, $_POST['edit_pengarang']);
    $penerbit = sanitize($conn, $_POST['edit_penerbit']);
    $stok = (int)$_POST['edit_stok'];
    $tahun = !empty($_POST['edit_tahun']) ? (int)$_POST['edit_tahun'] : null;
    $kategori = sanitize($conn, $_POST['edit_kategori'] ?? 'Umum');

    // Handle cover image upload
    $coverUpdate = '';
    if (isset($_FILES['cover_image']) && $_FILES['cover_image']['error'] === 0) {
        $allowed = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
        $ext = strtolower(pathinfo($_FILES['cover_image']['name'], PATHINFO_EXTENSION));
        if (in_array($ext, $allowed)) {
            $filename = 'cover_' . time() . '_' . rand(1000, 9999) . '.' . $ext;
            $uploadDir = __DIR__ . '/../assets/uploads/covers/';
            if (!is_dir($uploadDir)) {
                mkdir($uploadDir, 0777, true);
            }
            if (move_uploaded_file($_FILES['cover_image']['tmp_name'], $uploadDir . $filename)) {
                $coverUpdate = ", cover_image = '$filename'";
            }
        }
    }

    $query = "UPDATE books SET judul = ?, pengarang = ?, penerbit = ?, stok = ?, tahun_terbit = ?, kategori = ? $coverUpdate WHERE id = ?";
    $stmt = $conn->prepare("UPDATE books SET judul = ?, pengarang = ?, penerbit = ?, stok = ?, tahun_terbit = ?, kategori = ? WHERE id = ?");
    $stmt->bind_param("sssissi", $judul, $pengarang, $penerbit, $stok, $tahun, $kategori, $id);

    if ($stmt->execute()) {
        // If there's a cover update, do it separately
        if ($coverUpdate) {
            $conn->query("UPDATE books SET cover_image = '$filename' WHERE id = $id");
        }
        setFlash('success', 'Buku berhasil diperbarui!');
    } else {
        setFlash('error', 'Gagal memperbarui buku.');
    }
    $stmt->close();
    redirect(BASE_URL . '/admin/kelola_buku.php');
}

// DELETE BOOK
if (isset($_GET['action']) && $_GET['action'] === 'delete' && isset($_GET['id'])) {
    $id = (int)$_GET['id'];

    // Check if book has active transactions
    $check = $conn->query("SELECT COUNT(*) as c FROM transactions WHERE book_id = $id AND status IN ('Pending', 'Dipinjam')");
    $activeCount = $check->fetch_assoc()['c'];

    if ($activeCount > 0) {
        setFlash('error', 'Buku tidak bisa dihapus karena masih ada transaksi aktif.');
    } else {
        // Delete cover file
        $bookData = $conn->query("SELECT cover_image FROM books WHERE id = $id")->fetch_assoc();
        if ($bookData && $bookData['cover_image']) {
            $coverPath = __DIR__ . '/../assets/uploads/covers/' . $bookData['cover_image'];
            if (file_exists($coverPath)) {
                unlink($coverPath);
            }
        }

        if ($conn->query("DELETE FROM books WHERE id = $id")) {
            setFlash('success', 'Buku berhasil dihapus!');
        } else {
            setFlash('error', 'Gagal menghapus buku.');
        }
    }
    redirect(BASE_URL . '/admin/kelola_buku.php');
}

// Default redirect
redirect(BASE_URL . '/admin/kelola_buku.php');
?>
