<?php
require_once '../config/db.php';
define('REQUIRED_ROLE', 'Admin');
require_once '../includes/auth_check.php';

// Fetch stats
$totalBuku = $conn->query("SELECT COUNT(*) as c FROM books")->fetch_assoc()['c'];
$totalAnggota = $conn->query("SELECT COUNT(*) as c FROM users WHERE role='Member'")->fetch_assoc()['c'];
$transaksiPending = $conn->query("SELECT COUNT(*) as c FROM transactions WHERE status='Pending'")->fetch_assoc()['c'];
$transaksiSelesai = $conn->query("SELECT COUNT(*) as c FROM transactions WHERE status='Kembali'")->fetch_assoc()['c'];

// Recent activities
$recentQuery = "SELECT t.*, u.nama_lengkap, b.judul 
                FROM transactions t 
                JOIN users u ON t.user_id = u.id 
                JOIN books b ON t.book_id = b.id 
                ORDER BY t.created_at DESC LIMIT 10";
$recentResult = $conn->query($recentQuery);

$flash = getFlash();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="Dashboard Admin - Perpus-App Library Management System">
    <title>Dashboard — Perpus-App Admin</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/style.css">
</head>
<body>
    <?php if ($flash): ?>
        <div id="flash-data" data-type="<?= $flash['type'] ?>" data-message="<?= htmlspecialchars($flash['message']) ?>"></div>
    <?php endif; ?>

    <?php include '../includes/admin_sidebar.php'; ?>
    <?php include '../includes/topbar.php'; ?>

    <main class="main-content">
        <div class="page-header">
            <h2>Dashboard Overview</h2>
            <p>Welcome to the Perpus-App library administration center.</p>
        </div>

        <!-- Stat Cards -->
        <div class="row g-4 mb-4">
            <div class="col-lg-3 col-md-6">
                <div class="stat-card">
                    <div class="stat-circle"></div>
                    <div class="stat-icon">
                        <svg xmlns="http://www.w3.org/2000/svg" width="22" height="22" fill="currentColor" viewBox="0 0 16 16">
                            <path d="M1 2.828c.885-.37 2.154-.769 3.388-.893 1.33-.134 2.458.063 3.112.752v9.746c-.935-.53-2.12-.603-3.213-.493-1.18.12-2.37.461-3.287.811V2.828zm7.5-.141c.654-.689 1.782-.886 3.112-.752 1.234.124 2.503.523 3.388.893v9.923c-.918-.35-2.107-.692-3.287-.81-1.094-.111-2.278-.039-3.213.492V2.687z"/>
                        </svg>
                    </div>
                    <div class="stat-label">Total Buku</div>
                    <div class="stat-value"><?= number_format($totalBuku) ?></div>
                </div>
            </div>
            <div class="col-lg-3 col-md-6">
                <div class="stat-card">
                    <div class="stat-circle"></div>
                    <div class="stat-icon">
                        <svg xmlns="http://www.w3.org/2000/svg" width="22" height="22" fill="currentColor" viewBox="0 0 16 16">
                            <path d="M15 14s1 0 1-1-1-4-5-4-5 3-5 4 1 1 1 1h8zm-7.978-1A.261.261 0 0 1 7 12.996c.001-.264.167-1.03.76-1.72C8.312 10.629 9.282 10 11 10c1.717 0 2.687.63 3.24 1.276.593.69.758 1.457.76 1.72l-.008.002a.274.274 0 0 1-.014.002H7.022zM11 7a2 2 0 1 0 0-4 2 2 0 0 0 0 4z"/>
                            <path d="M5.338 15.542a1.21 1.21 0 0 1-.104-.117 6.204 6.204 0 0 1-.074-.094A4.998 4.998 0 0 1 5 13c0-1.246.61-2.32 1.505-3.07A5.024 5.024 0 0 0 5 9c-4 0-5 3-5 4 0 .667.333 1 1 1h4.338z"/>
                        </svg>
                    </div>
                    <div class="stat-label">Total Anggota</div>
                    <div class="stat-value"><?= number_format($totalAnggota) ?></div>
                </div>
            </div>
            <div class="col-lg-3 col-md-6">
                <div class="stat-card">
                    <div class="stat-circle"></div>
                    <div class="stat-icon">
                        <svg xmlns="http://www.w3.org/2000/svg" width="22" height="22" fill="currentColor" viewBox="0 0 16 16">
                            <path d="M5.5 5.5A.5.5 0 0 1 6 6v6a.5.5 0 0 1-1 0V6a.5.5 0 0 1 .5-.5zm2.5 0a.5.5 0 0 1 .5.5v6a.5.5 0 0 1-1 0V6a.5.5 0 0 1 .5-.5zm3 .5a.5.5 0 0 0-1 0v6a.5.5 0 0 0 1 0V6z"/>
                            <path d="M14.5 3a1 1 0 0 1-1 1H13v9a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V4h-.5a1 1 0 0 1-1-1V2a1 1 0 0 1 1-1H6a1 1 0 0 1 1-1h2a1 1 0 0 1 1 1h3.5a1 1 0 0 1 1 1v1z"/>
                        </svg>
                    </div>
                    <div class="stat-label">Transaksi Pending</div>
                    <div class="stat-value text-success"><?= $transaksiPending ?></div>
                </div>
            </div>
            <div class="col-lg-3 col-md-6">
                <div class="stat-card">
                    <div class="stat-circle"></div>
                    <div class="stat-icon">
                        <svg xmlns="http://www.w3.org/2000/svg" width="22" height="22" fill="currentColor" viewBox="0 0 16 16">
                            <path d="M10.97 4.97a.75.75 0 0 1 1.07 1.05l-3.99 4.99a.75.75 0 0 1-1.08.02L4.324 8.384a.75.75 0 1 1 1.06-1.06l2.094 2.093 3.473-4.425a.267.267 0 0 1 .02-.022z"/>
                        </svg>
                    </div>
                    <div class="stat-label">Transaksi Selesai</div>
                    <div class="stat-value"><?= number_format($transaksiSelesai) ?></div>
                </div>
            </div>
        </div>

        <!-- Recent Activity Table -->
        <div class="card-perpus p-4">
            <div class="section-header">
                <h4>Tabel Aktivitas Terbaru</h4>
                <a href="<?= BASE_URL ?>/admin/validasi_sirkulasi.php">View All</a>
            </div>
            <div class="table-container">
                <table class="table-perpus" id="recentTable">
                    <thead>
                        <tr>
                            <th>Nama</th>
                            <th>Judul Buku</th>
                            <th>Tanggal Pinjam</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if ($recentResult && $recentResult->num_rows > 0): ?>
                            <?php while ($row = $recentResult->fetch_assoc()): ?>
                                <tr>
                                    <td class="fw-bold"><?= htmlspecialchars($row['nama_lengkap']) ?></td>
                                    <td><?= htmlspecialchars($row['judul']) ?></td>
                                    <td><?= formatTanggal($row['tanggal_pinjam']) ?></td>
                                    <td>
                                        <?php
                                        $statusClass = '';
                                        $statusLabel = $row['status'];
                                        switch ($row['status']) {
                                            case 'Dipinjam': $statusClass = 'badge-dipinjam'; break;
                                            case 'Kembali': $statusClass = 'badge-kembali'; $statusLabel = 'Dikembalikan'; break;
                                            case 'Pending': $statusClass = 'badge-pending'; break;
                                            case 'Ditolak': $statusClass = 'badge-ditolak'; break;
                                        }
                                        // Check if overdue
                                        if ($row['status'] === 'Dipinjam' && $row['tanggal_tempo'] && strtotime($row['tanggal_tempo']) < time()) {
                                            $statusClass = 'badge-terlambat';
                                            $statusLabel = 'Terlambat';
                                        }
                                        ?>
                                        <span class="badge-status <?= $statusClass ?>"><?= $statusLabel ?></span>
                                    </td>
                                </tr>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="4" style="text-align:center; padding: 40px; color: var(--text-muted);">Belum ada aktivitas.</td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </main>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="<?= BASE_URL ?>/assets/js/script.js"></script>
</body>
</html>
