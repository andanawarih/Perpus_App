<?php
// ============================================
// Auth Check - Session Guard
// Include this at the top of protected pages
// ============================================

if (!defined('REQUIRED_ROLE')) {
    define('REQUIRED_ROLE', '');
}

if (!isLoggedIn()) {
    setFlash('error', 'Silakan login terlebih dahulu.');
    redirect(BASE_URL . '/login.php');
}

if (REQUIRED_ROLE !== '' && $_SESSION['role'] !== REQUIRED_ROLE) {
    if (isAdmin()) {
        redirect(BASE_URL . '/admin/index.php');
    } else {
        redirect(BASE_URL . '/member/katalog_buku.php');
    }
}
?>
