<?php
require_once '../config/db.php';
define('REQUIRED_ROLE', 'Admin');
require_once '../includes/auth_check.php';

// Handle mark as paid (must run before any output)
if (isset($_GET['pay'])) {
    $fineId = (int)$_GET['pay'];
    $conn->query("UPDATE fines SET status_bayar = 'Lunas', tanggal_bayar = CURDATE() WHERE id = $fineId");
    setFlash('success', 'Denda ditandai lunas.');
    $from = isset($_GET['from']) ? $_GET['from'] : date('Y-m-01');
    $to = isset($_GET['to']) ? $_GET['to'] : date('Y-m-d');
    redirect(BASE_URL . "/admin/laporan_keuangan.php?from=$from&to=$to");
}

// Date filter
$date_from = isset($_GET['from']) ? sanitize($conn, $_GET['from']) : date('Y-m-01');
$date_to = isset($_GET['to']) ? sanitize($conn, $_GET['to']) : date('Y-m-d');

// Total collected fines
$totalCollected = $conn->query("SELECT COALESCE(SUM(jumlah), 0) as total FROM fines WHERE status_bayar = 'Lunas' AND created_at BETWEEN '$date_from 00:00:00' AND '$date_to 23:59:59'")->fetch_assoc()['total'];

// Total unpaid fines
$totalUnpaid = $conn->query("SELECT COALESCE(SUM(jumlah), 0) as total FROM fines WHERE status_bayar = 'Belum'")->fetch_assoc()['total'];

// Total all fines in range
$totalAll = $conn->query("SELECT COALESCE(SUM(jumlah), 0) as total FROM fines WHERE created_at BETWEEN '$date_from 00:00:00' AND '$date_to 23:59:59'")->fetch_assoc()['total'];

// Fine records
$query = "SELECT f.*, t.tanggal_pinjam, t.tanggal_tempo, t.tanggal_kembali, 
                 u.nama_lengkap, u.member_id, b.judul
          FROM fines f
          JOIN transactions t ON f.transaction_id = t.id
          JOIN users u ON t.user_id = u.id
          JOIN books b ON t.book_id = b.id
          WHERE f.created_at BETWEEN '$date_from 00:00:00' AND '$date_to 23:59:59'
          ORDER BY f.created_at DESC";
$fines = $conn->query($query);

$flash = getFlash();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="Laporan Keuangan - Rekapitulasi denda perpustakaan">
    <title>Laporan Keuangan — Perpus-App Admin</title>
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
            <h2>Laporan Keuangan</h2>
            <p>Rekapitulasi denda keterlambatan pengembalian buku.</p>
        </div>

        <!-- Date Filter -->
        <div class="filter-bar">
            <form method="GET" class="d-flex align-items-end gap-3 flex-wrap">
                <div class="form-group">
                    <label class="form-label-perpus">Dari Tanggal</label>
                    <input type="date" name="from" class="form-control form-control-perpus" value="<?= $date_from ?>">
                </div>
                <div class="form-group">
                    <label class="form-label-perpus">Sampai Tanggal</label>
                    <input type="date" name="to" class="form-control form-control-perpus" value="<?= $date_to ?>">
                </div>
                <button type="submit" class="btn-primary-perpus">Filter</button>
            </form>
        </div>

        <!-- Summary Cards -->
        <div class="row g-4 mb-4">
            <div class="col-md-4">
                <div class="stat-card">
                    <div class="stat-circle"></div>
                    <div class="stat-icon">
                        <svg xmlns="http://www.w3.org/2000/svg" width="22" height="22" fill="currentColor" viewBox="0 0 16 16">
                            <path d="M4 10.781c.148 1.667 1.513 2.85 3.591 3.003V15h1.043v-1.216c2.27-.179 3.678-1.438 3.678-3.3 0-1.59-.947-2.51-2.956-3.028l-.722-.187V3.467c1.122.11 1.879.714 2.07 1.616h1.47c-.166-1.6-1.54-2.748-3.54-2.875V1h-1.043v1.21C5.127 2.363 3.735 3.638 3.735 5.429c0 1.424.89 2.386 2.69 2.87l.614.16v4.016c-1.161-.144-1.896-.786-2.053-1.695H4z"/>
                        </svg>
                    </div>
                    <div class="stat-label">Total Denda (Periode)</div>
                    <div class="stat-value"><?= formatRupiah($totalAll) ?></div>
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
                    <div class="stat-label">Denda Terkumpul (Lunas)</div>
                    <div class="stat-value text-success"><?= formatRupiah($totalCollected) ?></div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="stat-card">
                    <div class="stat-circle"></div>
                    <div class="stat-icon" style="background: #FFEBEE; color: #DC3545;">
                        <svg xmlns="http://www.w3.org/2000/svg" width="22" height="22" fill="currentColor" viewBox="0 0 16 16">
                            <path d="M8.982 1.566a1.13 1.13 0 0 0-1.96 0L.165 13.233c-.457.778.091 1.767.98 1.767h13.713c.889 0 1.438-.99.98-1.767L8.982 1.566z"/>
                        </svg>
                    </div>
                    <div class="stat-label">Denda Belum Dibayar</div>
                    <div class="stat-value text-danger"><?= formatRupiah($totalUnpaid) ?></div>
                </div>
            </div>
        </div>

        <!-- Fine Records Table -->
        <div class="table-container">
            <table class="table-perpus">
                <thead>
                    <tr>
                        <th>No</th>
                        <th>Nama Anggota</th>
                        <th>Judul Buku</th>
                        <th>Tgl Pinjam</th>
                        <th>Tgl Kembali</th>
                        <th>Jumlah Denda</th>
                        <th>Status Bayar</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if ($fines && $fines->num_rows > 0): ?>
                        <?php $no = 1; while ($row = $fines->fetch_assoc()): ?>
                            <tr>
                                <td><?= $no++ ?></td>
                                <td class="fw-bold"><?= htmlspecialchars($row['nama_lengkap']) ?></td>
                                <td><?= htmlspecialchars($row['judul']) ?></td>
                                <td><?= formatTanggal($row['tanggal_pinjam']) ?></td>
                                <td><?= formatTanggal($row['tanggal_kembali']) ?></td>
                                <td><span class="fine-amount"><?= formatRupiah($row['jumlah']) ?></span></td>
                                <td>
                                    <?php if ($row['status_bayar'] === 'Lunas'): ?>
                                        <span class="badge-status badge-kembali">Lunas</span>
                                    <?php else: ?>
                                        <span class="badge-status badge-terlambat">Belum</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?php if ($row['status_bayar'] === 'Belum'): ?>
                                        <a href="<?= BASE_URL ?>/admin/laporan_keuangan.php?pay=<?= $row['id'] ?>&from=<?= $date_from ?>&to=<?= $date_to ?>" class="btn-success-perpus" style="font-size:12px; padding:6px 12px; text-decoration:none;">Tandai Lunas</a>
                                    <?php else: ?>
                                        <span class="text-muted" style="font-size:13px;">✓ Dibayar</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="8" style="text-align:center; padding: 40px; color: var(--text-muted);">Tidak ada data denda pada periode ini.</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </main>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="<?= BASE_URL ?>/assets/js/script.js"></script>
</body>
</html>
