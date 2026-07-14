<?php
require_once '../config/db.php';
define('REQUIRED_ROLE', 'Admin');
require_once '../includes/auth_check.php';

// Tab filter
$filter = isset($_GET['filter']) ? sanitize($conn, $_GET['filter']) : 'Semua';

// Pagination
$per_page = 10;
$page = isset($_GET['page']) ? max(1, (int)$_GET['page']) : 1;
$offset = ($page - 1) * $per_page;

$where = '';
if ($filter !== 'Semua') {
    $where = "WHERE t.status = '$filter'";
}

// Count total
$countResult = $conn->query("SELECT COUNT(*) as total FROM transactions t $where");
$totalRows = $countResult->fetch_assoc()['total'];
$totalPages = ceil($totalRows / $per_page);

// Fetch transactions
$query = "SELECT t.*, u.nama_lengkap, u.member_id, b.judul, b.kode_buku
          FROM transactions t
          JOIN users u ON t.user_id = u.id
          JOIN books b ON t.book_id = b.id
          $where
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
    <meta name="description" content="Validasi Sirkulasi - Kelola peminjaman dan pengembalian buku">
    <title>Validasi Sirkulasi — Perpus-App Admin</title>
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
            <h2>Validasi Sirkulasi</h2>
            <p>Kelola persetujuan peminjaman dan validasi pengembalian buku.</p>
        </div>

        <!-- Tab Filters -->
        <div class="tab-filters">
            <?php
            $tabs = ['Semua', 'Pending', 'Dipinjam', 'Kembali', 'Ditolak'];
            foreach ($tabs as $tab):
            ?>
                <a href="?filter=<?= $tab ?>" class="tab-filter-btn <?= $filter === $tab ? 'active' : '' ?>"><?= $tab ?></a>
            <?php endforeach; ?>
        </div>

        <!-- Transactions Table -->
        <div class="table-container">
            <table class="table-perpus">
                <thead>
                    <tr>
                        <th>No</th>
                        <th>Nama Peminjam</th>
                        <th>Judul Buku</th>
                        <th>Tanggal Pinjam</th>
                        <th>Jatuh Tempo</th>
                        <th>Status</th>
                        <th>Denda</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if ($transactions && $transactions->num_rows > 0): ?>
                        <?php $no = $offset + 1; while ($row = $transactions->fetch_assoc()): ?>
                            <?php
                            $isOverdue = false;
                            if ($row['status'] === 'Dipinjam' && $row['tanggal_tempo']) {
                                $isOverdue = strtotime($row['tanggal_tempo']) < strtotime('today');
                            }
                            ?>
                            <tr>
                                <td><?= $no++ ?></td>
                                <td class="fw-bold"><?= htmlspecialchars($row['nama_lengkap']) ?></td>
                                <td><?= htmlspecialchars($row['judul']) ?></td>
                                <td><?= formatTanggal($row['tanggal_pinjam']) ?></td>
                                <td><?= formatTanggal($row['tanggal_tempo']) ?></td>
                                <td>
                                    <?php if ($isOverdue): ?>
                                        <span class="badge-status badge-terlambat">Terlambat</span>
                                    <?php else: ?>
                                        <?php
                                        $badgeClass = '';
                                        switch ($row['status']) {
                                            case 'Dipinjam': $badgeClass = 'badge-dipinjam'; break;
                                            case 'Pending': $badgeClass = 'badge-pending'; break;
                                            case 'Kembali': $badgeClass = 'badge-kembali'; break;
                                            case 'Ditolak': $badgeClass = 'badge-ditolak'; break;
                                        }
                                        ?>
                                        <span class="badge-status <?= $badgeClass ?>"><?= $row['status'] ?></span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?php if ($row['denda'] > 0): ?>
                                        <span class="fine-amount"><?= formatRupiah($row['denda']) ?></span>
                                    <?php else: ?>
                                        <span class="text-muted">-</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?php if ($row['status'] === 'Pending'): ?>
                                        <a href="<?= BASE_URL ?>/admin/validasi_sirkulasi_action.php?action=approve&id=<?= $row['id'] ?>" class="btn-success-perpus" style="font-size:12px; padding:6px 12px; text-decoration:none;">Setujui</a>
                                        <a href="<?= BASE_URL ?>/admin/validasi_sirkulasi_action.php?action=reject&id=<?= $row['id'] ?>" class="btn-danger-perpus" style="font-size:12px; padding:6px 12px; text-decoration:none; margin-left:4px;">Tolak</a>
                                    <?php elseif ($row['status'] === 'Dipinjam'): ?>
                                        <button class="btn-return" onclick="showReturnModal('<?= $row['id'] ?>', '<?= addslashes($row['judul']) ?>', '<?= $row['tanggal_tempo'] ?>')">
                                            <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" fill="currentColor" viewBox="0 0 16 16">
                                                <path d="M14.5 3a.5.5 0 0 1 .5.5v9a.5.5 0 0 1-.5.5h-13a.5.5 0 0 1-.5-.5v-9a.5.5 0 0 1 .5-.5h13z"/>
                                            </svg>
                                            Validasi Kembali
                                        </button>
                                    <?php elseif ($row['status'] === 'Kembali'): ?>
                                        <span class="text-muted" style="font-size:13px;">Selesai</span>
                                    <?php elseif ($row['status'] === 'Ditolak'): ?>
                                        <span class="text-muted" style="font-size:13px;">Ditolak</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="8" style="text-align:center; padding: 40px; color: var(--text-muted);">Tidak ada transaksi.</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
            <div class="table-footer">
                <span>Menampilkan <?= min($offset + 1, $totalRows) ?>-<?= min($offset + $per_page, $totalRows) ?> dari <?= $totalRows ?> transaksi</span>
                <?php if ($totalPages > 1): ?>
                    <ul class="pagination-perpus">
                        <li class="page-item <?= $page <= 1 ? 'disabled' : '' ?>">
                            <a class="page-link" href="?filter=<?= $filter ?>&page=<?= $page - 1 ?>">‹</a>
                        </li>
                        <?php for ($i = 1; $i <= min($totalPages, 5); $i++): ?>
                            <li class="page-item <?= $i === $page ? 'active' : '' ?>">
                                <a class="page-link" href="?filter=<?= $filter ?>&page=<?= $i ?>"><?= $i ?></a>
                            </li>
                        <?php endfor; ?>
                        <li class="page-item <?= $page >= $totalPages ? 'disabled' : '' ?>">
                            <a class="page-link" href="?filter=<?= $filter ?>&page=<?= $page + 1 ?>">›</a>
                        </li>
                    </ul>
                <?php endif; ?>
            </div>
        </div>
    </main>

    <!-- Return Validation Modal -->
    <div class="modal fade" id="returnModal" tabindex="-1">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Validasi Pengembalian</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST" action="<?= BASE_URL ?>/admin/validasi_sirkulasi_action.php">
                    <input type="hidden" name="action" value="return">
                    <input type="hidden" name="transaction_id" id="returnTransactionId">
                    <div class="modal-body">
                        <p>Konfirmasi pengembalian buku:</p>
                        <h5 id="returnBookTitle" class="text-gold fw-bold mb-3"></h5>
                        <div id="finePreview" class="p-3 bg-gold-light" style="border-radius: var(--border-radius);"></div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn-secondary-perpus" data-bs-dismiss="modal">Batal</button>
                        <button type="submit" class="btn-primary-perpus">Konfirmasi Pengembalian</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="<?= BASE_URL ?>/assets/js/script.js"></script>
</body>
</html>
