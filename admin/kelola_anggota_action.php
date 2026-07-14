<?php
require_once '../config/db.php';
define('REQUIRED_ROLE', 'Admin');
require_once '../includes/auth_check.php';

// EDIT MEMBER
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'edit') {
    $id = (int)$_POST['edit_id'];
    $nama = sanitize($conn, $_POST['edit_nama']);
    $email = sanitize($conn, $_POST['edit_email']);
    $telepon = sanitize($conn, $_POST['edit_telepon']);
    $alamat = sanitize($conn, $_POST['edit_alamat']);

    // Check email uniqueness (exclude current user)
    $check = $conn->prepare("SELECT id FROM users WHERE email = ? AND id != ?");
    $check->bind_param("si", $email, $id);
    $check->execute();
    if ($check->get_result()->num_rows > 0) {
        setFlash('error', 'Email sudah digunakan oleh anggota lain.');
        redirect(BASE_URL . '/admin/kelola_anggota.php');
    }
    $check->close();

    $stmt = $conn->prepare("UPDATE users SET nama_lengkap = ?, email = ?, no_telepon = ?, alamat = ? WHERE id = ? AND role = 'Member'");
    $stmt->bind_param("ssssi", $nama, $email, $telepon, $alamat, $id);

    if ($stmt->execute()) {
        setFlash('success', 'Data anggota berhasil diperbarui!');
    } else {
        setFlash('error', 'Gagal memperbarui data anggota.');
    }
    $stmt->close();
    redirect(BASE_URL . '/admin/kelola_anggota.php');
}

// DELETE MEMBER
if (isset($_GET['action']) && $_GET['action'] === 'delete' && isset($_GET['id'])) {
    $id = (int)$_GET['id'];

    // Check if member has active loans
    $check = $conn->query("SELECT COUNT(*) as c FROM transactions WHERE user_id = $id AND status IN ('Pending', 'Dipinjam')");
    $activeCount = $check->fetch_assoc()['c'];

    if ($activeCount > 0) {
        setFlash('error', 'Anggota tidak bisa dihapus karena masih memiliki peminjaman aktif.');
    } else {
        if ($conn->query("DELETE FROM users WHERE id = $id AND role = 'Member'")) {
            setFlash('success', 'Anggota berhasil dihapus!');
        } else {
            setFlash('error', 'Gagal menghapus anggota.');
        }
    }
    redirect(BASE_URL . '/admin/kelola_anggota.php');
}

redirect(BASE_URL . '/admin/kelola_anggota.php');
?>
