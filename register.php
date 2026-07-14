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

// Handle registration
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nama = sanitize($conn, $_POST['nama_lengkap'] ?? '');
    $email = sanitize($conn, $_POST['email'] ?? '');
    $telepon = sanitize($conn, $_POST['no_telepon'] ?? '');
    $alamat = sanitize($conn, $_POST['alamat'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirm = $_POST['confirm_password'] ?? '';

    // Validation
    if (empty($nama) || empty($email) || empty($password)) {
        setFlash('error', 'Nama, email, dan password wajib diisi.');
        redirect(BASE_URL . '/register.php');
    }

    if ($password !== $confirm) {
        setFlash('error', 'Password dan konfirmasi tidak cocok.');
        redirect(BASE_URL . '/register.php');
    }

    if (strlen($password) < 6) {
        setFlash('error', 'Password minimal 6 karakter.');
        redirect(BASE_URL . '/register.php');
    }

    // Check if email already exists
    $check = $conn->prepare("SELECT id FROM users WHERE email = ?");
    $check->bind_param("s", $email);
    $check->execute();
    if ($check->get_result()->num_rows > 0) {
        setFlash('error', 'Email sudah terdaftar. Gunakan email lain.');
        redirect(BASE_URL . '/register.php');
    }
    $check->close();

    // Generate member ID
    $member_id = generateMemberId($conn);

    // Hash password
    $hashed = password_hash($password, PASSWORD_DEFAULT);

    // Insert new member
    $stmt = $conn->prepare("INSERT INTO users (member_id, nama_lengkap, email, password, no_telepon, alamat, role) VALUES (?, ?, ?, ?, ?, ?, 'Member')");
    $stmt->bind_param("ssssss", $member_id, $nama, $email, $hashed, $telepon, $alamat);

    if ($stmt->execute()) {
        setFlash('success', 'Registrasi berhasil! Silakan login dengan akun Anda.');
        redirect(BASE_URL . '/login.php');
    } else {
        setFlash('error', 'Terjadi kesalahan. Silakan coba lagi.');
        redirect(BASE_URL . '/register.php');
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
    <meta name="description" content="Daftar akun baru di Perpus-App - Sistem Manajemen Perpustakaan Digital">
    <title>Register — Perpus-App</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/style.css">
</head>
<body>
    <?php if ($flash): ?>
        <div id="flash-data" data-type="<?= $flash['type'] ?>" data-message="<?= htmlspecialchars($flash['message']) ?>"></div>
    <?php endif; ?>

    <div class="auth-wrapper">
        <div class="auth-card" style="max-width: 480px;">
            <div class="auth-logo">
                <span class="logo-emoji">📝</span>
                <h2>Daftar Akun</h2>
                <p>Buat akun baru untuk mengakses perpustakaan</p>
            </div>

            <form method="POST" action="">
                <div class="form-group">
                    <label class="form-label-perpus" for="nama_lengkap">Nama Lengkap</label>
                    <input type="text" id="nama_lengkap" name="nama_lengkap" class="form-control form-control-perpus w-100" placeholder="Masukkan nama lengkap" required>
                </div>
                <div class="form-group">
                    <label class="form-label-perpus" for="email">Email</label>
                    <input type="email" id="email" name="email" class="form-control form-control-perpus w-100" placeholder="Masukkan email" required>
                </div>
                <div class="form-group">
                    <label class="form-label-perpus" for="no_telepon">No. Telepon</label>
                    <input type="text" id="no_telepon" name="no_telepon" class="form-control form-control-perpus w-100" placeholder="Contoh: 0812-3456-7890">
                </div>
                <div class="form-group">
                    <label class="form-label-perpus" for="alamat">Alamat</label>
                    <textarea id="alamat" name="alamat" class="form-control form-control-perpus w-100" rows="2" placeholder="Masukkan alamat"></textarea>
                </div>
                <div class="form-group">
                    <label class="form-label-perpus" for="password">Password</label>
                    <input type="password" id="password" name="password" class="form-control form-control-perpus w-100" placeholder="Minimal 6 karakter" required>
                </div>
                <div class="form-group">
                    <label class="form-label-perpus" for="confirm_password">Konfirmasi Password</label>
                    <input type="password" id="confirm_password" name="confirm_password" class="form-control form-control-perpus w-100" placeholder="Ulangi password" required>
                </div>
                <button type="submit" class="btn-auth">Daftar Sekarang</button>
            </form>

            <div class="auth-footer">
                Sudah punya akun? <a href="<?= BASE_URL ?>/login.php">Masuk di sini</a>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="<?= BASE_URL ?>/assets/js/script.js"></script>
</body>
</html>
