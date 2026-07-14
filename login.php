<?php
require_once 'config/db.php';

// Redirect if already logged in
if (isLoggedIn()) {
    if (isAdmin()) {
        redirect(BASE_URL . '/admin/index.php');
    } else {
        redirect(BASE_URL . '/member/katalog_buku.php');
    }
}

// Handle login form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = sanitize($conn, $_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    if (empty($email) || empty($password)) {
        setFlash('error', 'Email dan password harus diisi.');
        redirect(BASE_URL . '/login.php');
    }

    $stmt = $conn->prepare("SELECT id, nama_lengkap, email, password, role, member_id FROM users WHERE email = ?");
    $stmt->bind_param("s", $email);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows === 1) {
        $user = $result->fetch_assoc();
        if (password_verify($password, $user['password'])) {
            // Set session
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['nama_lengkap'] = $user['nama_lengkap'];
            $_SESSION['email'] = $user['email'];
            $_SESSION['role'] = $user['role'];
            $_SESSION['member_id'] = $user['member_id'];

            setFlash('success', 'Selamat datang, ' . $user['nama_lengkap'] . '!');

            if ($user['role'] === 'Admin') {
                redirect(BASE_URL . '/admin/index.php');
            } else {
                redirect(BASE_URL . '/member/katalog_buku.php');
            }
        } else {
            setFlash('error', 'Password salah. Silakan coba lagi.');
            redirect(BASE_URL . '/login.php');
        }
    } else {
        setFlash('error', 'Akun tidak ditemukan. Periksa email Anda.');
        redirect(BASE_URL . '/login.php');
    }

    $stmt->close();
}

$flash = getFlash();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="Login ke Perpus-App - Sistem Manajemen Perpustakaan Digital">
    <title>Login — Perpus-App</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/style.css">
</head>
<body>
    <!-- Flash data for JS toast -->
    <?php if ($flash): ?>
        <div id="flash-data" data-type="<?= $flash['type'] ?>" data-message="<?= htmlspecialchars($flash['message']) ?>"></div>
    <?php endif; ?>

    <div class="auth-wrapper">
        <div class="auth-card">
            <div class="auth-logo">
                <span class="logo-emoji">📚</span>
                <h2>Perpus-App</h2>
                <p>Sistem Manajemen Perpustakaan</p>
            </div>

            <form method="POST" action="">
                <div class="form-group">
                    <label class="form-label-perpus" for="email">Email</label>
                    <input type="email" id="email" name="email" class="form-control form-control-perpus w-100" placeholder="Masukkan email Anda" required>
                </div>
                <div class="form-group">
                    <label class="form-label-perpus" for="password">Password</label>
                    <input type="password" id="password" name="password" class="form-control form-control-perpus w-100" placeholder="Masukkan password" required>
                </div>
                <button type="submit" class="btn-auth">Masuk</button>
            </form>

            <div class="auth-footer">
                Belum punya akun? <a href="<?= BASE_URL ?>/register.php">Daftar di sini</a>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="<?= BASE_URL ?>/assets/js/script.js"></script>
</body>
</html>
