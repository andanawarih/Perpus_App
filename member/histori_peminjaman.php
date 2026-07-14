<?php
require_once '../config/db.php';
define('REQUIRED_ROLE', 'Member');
require_once '../includes/auth_check.php';

$user_id = $_SESSION['user_id'];

// Stats
$sedangDipinjam = $conn->query("SELECT COUNT(*) as c FROM transactions WHERE user_id = $user_id AND status = 'Dipinjam'")->fetch_assoc()['c'];
$selesaiKembali = $conn->query("SELECT COUNT(*) as c FROM transactions WHERE user_id = $user_id AND status = 'Kembali'")->fetch_assoc()['c'];
$totalDenda = $conn->query("SELECT COALESCE(SUM(f.jumlah), 0) as total FROM fines f JOIN transactions t ON f.transaction_id = t.id WHERE t.user_id = $user_id AND f.status_bayar = 'Belum'")->fetch_assoc()['total'];

// Pagination
$per_page = 10;
$page = isset($_GET['page']) ? max(1, (int)$_GET['page']) : 1;
$offset = ($page - 1) * $per_page;

$countResult = $conn->query("SELECT COUNT(*) as total FROM transactions WHERE user_id = $user_id");
$totalRows = $countResult->fetch_assoc()['total'];
$totalPages = ceil($totalRows / $per_page);

// Fetch transactions
$query = "SELECT t.*, b.judul, b.kode_buku 
          FROM transactions t 
          JOIN books b ON t.book_id = b.id 
          WHERE t.user_id = $user_id 
          ORDER BY t.created_at DESC 
          LIMIT $per_page OFFSET $offset";
$transactions = $conn->query($query);

$flash = getFlash();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="Histori Peminjaman - Lacak status buku yang dipinjam">
    <title>Histori Peminjaman — Perpus-App</title>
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
            <h2>Histori Peminjaman</h2>
            <p>Lacak status buku yang Anda pinjam dan kembalikan.</p>
        </div>

        <!-- Stat Cards -->
        <div class="row g-4 mb-4">
            <div class="col-md-4">
                <div class="stat-card">
                    <div class="stat-circle"></div>
                    <div class="stat-icon">
                        <svg xmlns="http://www.w3.org/2000/svg" width="22" height="22" fill="currentColor" viewBox="0 0 16 16">
                            <path d="M1 2.828c.885-.37 2.154-.769 3.388-.893 1.33-.134 2.458.063 3.112.752v9.746c-.935-.53-2.12-.603-3.213-.493-1.18.12-2.37.461-3.287.811V2.828zm7.5-.141c.654-.689 1.782-.886 3.112-.752 1.234.124 2.503.523 3.388.893v9.923c-.918-.35-2.107-.692-3.287-.81-1.094-.111-2.278-.039-3.213.492V2.687z"/>
                        </svg>
                    </div>
                    <div class="stat-label">Sedang Dipinjam</div>
                    <div class="stat-value"><?= $sedangDipinjam ?></div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="stat-card">
                    <div class="stat-circle"></div>
                    <div class="stat-icon" style="background: #E8F5E9; color: #28A745;">
                        <svg xmlns="http://www.w3.org/2000/svg" width="22" height="22" fill="currentColor" viewBox="0 0 16 16">
                            <path d="M10.97 4.97a.75.75 0 0 1 1.07 1.05l-3.99 4.99a.75.75 0 0 1-1.08.02L4.324 8.384a.75.75 0 1 1 1.06-1.06l2.094 2.093 3.473-4.425z"/>
                        </svg>
                    </div>
                    <div class="stat-label">Selesai Dikembalikan</div>
                    <div class="stat-value"><?= $selesaiKembali ?></div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="stat-card">
                    <div class="stat-circle"></div>
                    <div class="stat-icon" style="background: #FFEBEE; color: #DC3545;">
                        <svg xmlns="http://www.w3.org/2000/svg" width="22" height="22" fill="currentColor" viewBox="0 0 16 16">
                            <path d="M4 10.781c.148 1.667 1.513 2.85 3.591 3.003V15h1.043v-1.216c2.27-.179 3.678-1.438 3.678-3.3 0-1.59-.947-2.51-2.956-3.028l-.722-.187V3.467c1.122.11 1.879.714 2.07 1.616h1.47c-.166-1.6-1.54-2.748-3.54-2.875V1h-1.043v1.21C5.127 2.363 3.735 3.638 3.735 5.429c0 1.424.89 2.386 2.69 2.87l.614.16v4.016c-1.161-.144-1.896-.786-2.053-1.695H4z"/>
                        </svg>
                    </div>
                    <div class="stat-label">Total Denda (Aktif)</div>
                    <div class="stat-value text-danger"><?= formatRupiah($totalDenda) ?></div>
                </div>
            </div>
        </div>

        <!-- Transactions Table -->
        <div class="table-container">
            <table class="table-perpus">
                <thead>
                    <tr>
                        <th>No</th>
                        <th>Judul Buku</th>
                        <th>Tanggal Pinjam</th>
                        <th>Tanggal Jatuh Tempo</th>
                        <th>Status</th>
                        <th>Denda</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if ($transactions && $transactions->num_rows > 0): ?>
                        <?php $no = $offset + 1; while ($row = $transactions->fetch_assoc()): ?>
                            <tr>
                                <td><?= $no++ ?></td>
                                <td class="fw-bold"><?= htmlspecialchars($row['judul']) ?></td>
                                <td><?= formatTanggal($row['tanggal_pinjam']) ?></td>
                                <td><?= formatTanggal($row['tanggal_tempo']) ?></td>
                                <td>
                                    <?php
                                    $badgeClass = '';
                                    $statusText = $row['status'];
                                    switch ($row['status']) {
                                        case 'Dipinjam': $badgeClass = 'badge-dipinjam'; break;
                                        case 'Pending': $badgeClass = 'badge-pending'; break;
                                        case 'Kembali': $badgeClass = 'badge-kembali'; break;
                                        case 'Ditolak': $badgeClass = 'badge-ditolak'; break;
                                    }
                                    ?>
                                    <span class="badge-status <?= $badgeClass ?>"><?= $statusText ?></span>
                                </td>
                                <td>
                                    <?php if ($row['denda'] > 0): ?>
                                        <span class="fine-amount"><?= formatRupiah($row['denda']) ?></span>
                                    <?php else: ?>
                                        <span class="text-muted">-</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?php if ($row['status'] === 'Dipinjam'): ?>
                                        <a href="<?= BASE_URL ?>/member/histori_action.php?action=report_return&id=<?= $row['id'] ?>" class="btn-return">
                                            <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" fill="currentColor" viewBox="0 0 16 16">
                                                <path d="M14.5 3a.5.5 0 0 1 .5.5v9a.5.5 0 0 1-.5.5h-13a.5.5 0 0 1-.5-.5v-9a.5.5 0 0 1 .5-.5h13z"/>
                                            </svg>
                                            Laporkan Kembali
                                        </a>
                                    <?php elseif ($row['status'] === 'Pending'): ?>
                                        <span class="text-muted" style="font-size:13px;">Menunggu Approval</span>
                                    <?php elseif ($row['status'] === 'Kembali'): ?>
                                        <button class="btn-action btn-action-view" title="Detail">
                                            <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="currentColor" viewBox="0 0 16 16">
                                                <path d="M16 8s-3-5.5-8-5.5S0 8 0 8s3 5.5 8 5.5S16 8 16 8zM1.173 8a13.133 13.133 0 0 1 1.66-2.043C4.12 4.668 5.88 3.5 8 3.5c2.12 0 3.879 1.168 5.168 2.457A13.133 13.133 0 0 1 14.828 8c-.058.087-.122.183-.195.288-.335.48-.83 1.12-1.465 1.755C11.879 11.332 10.119 12.5 8 12.5c-2.12 0-3.879-1.168-5.168-2.457A13.134 13.134 0 0 1 1.172 8z"/>
                                                <path d="M8 5.5a2.5 2.5 0 1 0 0 5 2.5 2.5 0 0 0 0-5zM4.5 8a3.5 3.5 0 1 1 7 0 3.5 3.5 0 0 1-7 0z"/>
                                            </svg>
                                        </button>
                                    <?php elseif ($row['status'] === 'Ditolak'): ?>
                                        <span class="text-muted" style="font-size:13px;">Ditolak</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="7" style="text-align:center; padding: 40px; color: var(--text-muted);">Belum ada riwayat peminjaman.</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
            <div class="table-footer">
                <span>Menampilkan <?= min($offset + 1, $totalRows) ?> hingga <?= min($offset + $per_page, $totalRows) ?> dari <?= $totalRows ?> data</span>
                <?php if ($totalPages > 1): ?>
                    <ul class="pagination-perpus">
                        <li class="page-item <?= $page <= 1 ? 'disabled' : '' ?>">
                            <a class="page-link" href="?page=<?= $page - 1 ?>">‹</a>
                        </li>
                        <?php for ($i = 1; $i <= min($totalPages, 5); $i++): ?>
                            <li class="page-item <?= $i === $page ? 'active' : '' ?>">
                                <a class="page-link" href="?page=<?= $i ?>"><?= $i ?></a>
                            </li>
                        <?php endfor; ?>
                        <li class="page-item <?= $page >= $totalPages ? 'disabled' : '' ?>">
                            <a class="page-link" href="?page=<?= $page + 1 ?>">›</a>
                        </li>
                    </ul>
                <?php endif; ?>
            </div>
        </div>
    </main>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="<?= BASE_URL ?>/assets/js/script.js"></script>
</body>
</html>
