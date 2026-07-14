<?php
require_once '../config/db.php';
define('REQUIRED_ROLE', 'Member');
require_once '../includes/auth_check.php';

$user_id = $_SESSION['user_id'];

// Fetch user data
$user = $conn->query("SELECT * FROM users WHERE id = $user_id")->fetch_assoc();

// Handle profile update
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nama = sanitize($conn, $_POST['nama_lengkap']);
    $telepon = sanitize($conn, $_POST['no_telepon']);
    $alamat = sanitize($conn, $_POST['alamat']);
    $password_baru = $_POST['password_baru'] ?? '';
    $confirm_pass = $_POST['confirm_password'] ?? '';

    // Update basic info
    $stmt = $conn->prepare("UPDATE users SET nama_lengkap = ?, no_telepon = ?, alamat = ? WHERE id = ?");
    $stmt->bind_param("sssi", $nama, $telepon, $alamat, $user_id);
    $stmt->execute();
    $stmt->close();

    // Update password if provided
    if (!empty($password_baru)) {
        if ($password_baru !== $confirm_pass) {
            setFlash('error', 'Password baru dan konfirmasi tidak cocok.');
            redirect(BASE_URL . '/member/profil_saya.php');
        }
        if (strlen($password_baru) < 6) {
            setFlash('error', 'Password minimal 6 karakter.');
            redirect(BASE_URL . '/member/profil_saya.php');
        }
        $hashed = password_hash($password_baru, PASSWORD_DEFAULT);
        $conn->query("UPDATE users SET password = '$hashed' WHERE id = $user_id");
    }

    // Update session name
    $_SESSION['nama_lengkap'] = $nama;

    setFlash('success', 'Profil berhasil diperbarui!');
    redirect(BASE_URL . '/member/profil_saya.php');
}

$flash = getFlash();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="Profil Saya - Kelola informasi pribadi Anda">
    <title>Profil Saya — Perpus-App</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/style.css">
</head>
<body>
    <?php if ($flash): ?>
        <div id="flash-data" data-type="<?= $flash['type'] ?>" data-message="<?= htmlspecialchars($flash['message']) ?>"></div>
    <?php endif; ?>

    <?php include '../includes/member_sidebar.php'; ?>
    <?php include '../includes/topbar.php'; ?>

    <main class="main-content">
        <div class="page-header">
            <h2>Profil Saya</h2>
            <p>Lihat dan kelola informasi pribadi Anda.</p>
        </div>

        <div class="row g-4">
            <!-- Profile Info Card -->
            <div class="col-lg-5">
                <div class="profile-card text-center">
                    <img src="https://ui-avatars.com/api/?name=<?= urlencode($user['nama_lengkap']) ?>&background=D89A00&color=fff&size=120&rounded=true&bold=true&font-size=0.4" alt="Avatar" class="profile-avatar">
                    <h4 style="font-weight:700; margin-bottom:4px;"><?= htmlspecialchars($user['nama_lengkap']) ?></h4>
                    <p class="text-muted" style="font-size:13px; margin-bottom: 24px;"><?= htmlspecialchars($user['member_id']) ?></p>

                    <div class="text-start">
                        <div class="profile-info-item">
                            <span class="info-label">Email</span>
                            <span class="info-value"><?= htmlspecialchars($user['email']) ?></span>
                        </div>
                        <div class="profile-info-item">
                            <span class="info-label">No. Telepon</span>
                            <span class="info-value"><?= htmlspecialchars($user['no_telepon'] ?: '-') ?></span>
                        </div>
                        <div class="profile-info-item">
                            <span class="info-label">Alamat</span>
                            <span class="info-value"><?= htmlspecialchars($user['alamat'] ?: '-') ?></span>
                        </div>
                        <div class="profile-info-item">
                            <span class="info-label">Terdaftar Sejak</span>
                            <span class="info-value"><?= formatTanggal($user['created_at']) ?></span>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Edit Profile Form -->
            <div class="col-lg-7">
                <div class="profile-card">
                    <h4 style="font-weight:700; margin-bottom:24px;">Edit Profil</h4>
                    <form method="POST" action="">
                        <div class="mb-3">
                            <label class="form-label-perpus">Nama Lengkap</label>
                            <input type="text" name="nama_lengkap" class="form-control form-control-perpus" value="<?= htmlspecialchars($user['nama_lengkap']) ?>" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label-perpus">Email</label>
                            <input type="email" class="form-control form-control-perpus" value="<?= htmlspecialchars($user['email']) ?>" disabled>
                            <small class="text-muted">Email tidak dapat diubah.</small>
                        </div>
                        <div class="mb-3">
                            <label class="form-label-perpus">No. Telepon</label>
                            <input type="text" name="no_telepon" class="form-control form-control-perpus" value="<?= htmlspecialchars($user['no_telepon'] ?? '') ?>" placeholder="Contoh: 0812-3456-7890">
                        </div>
                        <div class="mb-3">
                            <label class="form-label-perpus">Alamat</label>
                            <textarea name="alamat" class="form-control form-control-perpus" rows="3" placeholder="Masukkan alamat lengkap"><?= htmlspecialchars($user['alamat'] ?? '') ?></textarea>
                        </div>
                        <hr style="border-color: #F0E8D8;">
                        <h5 style="font-weight:600; font-size:15px; margin-bottom:16px;">Ganti Password <span class="text-muted" style="font-weight:400; font-size:13px;">(opsional)</span></h5>
                        <div class="mb-3">
                            <label class="form-label-perpus">Password Baru</label>
                            <input type="password" name="password_baru" class="form-control form-control-perpus" placeholder="Minimal 6 karakter">
                        </div>
                        <div class="mb-3">
                            <label class="form-label-perpus">Konfirmasi Password</label>
                            <input type="password" name="confirm_password" class="form-control form-control-perpus" placeholder="Ulangi password baru">
                        </div>
                        <div class="d-flex justify-content-end mt-4">
                            <button type="submit" class="btn-primary-perpus">Simpan Perubahan</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </main>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="<?= BASE_URL ?>/assets/js/script.js"></script>
</body>
</html>
