<?php
// Root redirect — send to login
require_once 'config/db.php';

if (isLoggedIn()) {
    if (isAdmin()) {
        redirect(BASE_URL . '/admin/index.php');
    } else {
        redirect(BASE_URL . '/member/katalog_buku.php');
    }
} else {
    redirect(BASE_URL . '/login.php');
}
?>
