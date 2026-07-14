<?php
require_once '../config/db.php';
define('REQUIRED_ROLE', 'Admin');
require_once '../includes/auth_check.php';

// Pagination
$per_page = 10;
$page = isset($_GET['page']) ? max(1, (int)$_GET['page']) : 1;
$offset = ($page - 1) * $per_page;

// Search
$search = isset($_GET['search']) ? sanitize($conn, $_GET['search']) : '';
$where = "WHERE role = 'Member'";
if (!empty($search)) {
    $where .= " AND (nama_lengkap LIKE '%$search%' OR member_id LIKE '%$search%' OR email LIKE '%$search%')";
}

// Count total
$countResult = $conn->query("SELECT COUNT(*) as total FROM users $where");
$totalRows = $countResult->fetch_assoc()['total'];
$totalPages = ceil($totalRows / $per_page);

// Fetch members
$query = "SELECT * FROM users $where ORDER BY created_at DESC LIMIT $per_page OFFSET $offset";
$members = $conn->query($query);

$flash = getFlash();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="Kelola Anggota - Manajemen data anggota perpustakaan">
    <title>Kelola Anggota — Perpus-App Admin</title>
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
            <h2>Data Anggota</h2>
            <p>Kelola data seluruh anggota perpustakaan yang terdaftar.</p>
        </div>

        <!-- Toolbar -->
        <div class="toolbar">
            <div class="search-container">
                <span class="search-icon">
                    <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" fill="currentColor" viewBox="0 0 16 16">
                        <path d="M11.742 10.344a6.5 6.5 0 1 0-1.397 1.398h-.001c.03.04.062.078.098.115l3.85 3.85a1 1 0 0 0 1.415-1.414l-3.85-3.85a1.007 1.007 0 0 0-.115-.1zM12 6.5a5.5 5.5 0 1 1-11 0 5.5 5.5 0 0 1 11 0z"/>
                    </svg>
                </span>
                <form method="GET" style="width:100%;">
                    <input type="text" name="search" class="form-control form-control-perpus" placeholder="Cari nama atau ID..." value="<?= htmlspecialchars($search) ?>">
                </form>
            </div>
        </div>

        <!-- Members Table -->
        <div class="table-container">
            <table class="table-perpus" id="membersTable">
                <thead>
                    <tr>
                        <th>No</th>
                        <th>ID Anggota</th>
                        <th>Nama Lengkap</th>
                        <th>Email</th>
                        <th>No. Telepon</th>
                        <th>Tanggal Daftar</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if ($members && $members->num_rows > 0): ?>
                        <?php $no = $offset + 1; while ($row = $members->fetch_assoc()): ?>
                            <tr>
                                <td><?= $no++ ?></td>
                                <td><?= htmlspecialchars($row['member_id']) ?></td>
                                <td class="fw-bold"><?= htmlspecialchars($row['nama_lengkap']) ?></td>
                                <td><?= htmlspecialchars($row['email']) ?></td>
                                <td><?= htmlspecialchars($row['no_telepon'] ?: '-') ?></td>
                                <td><?= formatTanggal($row['created_at']) ?></td>
                                <td>
                                    <button class="btn-action btn-action-edit" title="Edit" onclick="openEditModal('editMemberModal', {
                                        edit_id: '<?= $row['id'] ?>',
                                        edit_nama: '<?= addslashes($row['nama_lengkap']) ?>',
                                        edit_email: '<?= addslashes($row['email']) ?>',
                                        edit_telepon: '<?= addslashes($row['no_telepon'] ?? '') ?>',
                                        edit_alamat: '<?= addslashes($row['alamat'] ?? '') ?>'
                                    })">
                                        <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="currentColor" viewBox="0 0 16 16">
                                            <path d="M12.146.146a.5.5 0 0 1 .708 0l3 3a.5.5 0 0 1 0 .708l-10 10a.5.5 0 0 1-.168.11l-5 2a.5.5 0 0 1-.65-.65l2-5a.5.5 0 0 1 .11-.168l10-10zM11.207 2.5 13.5 4.793 14.793 3.5 12.5 1.207 11.207 2.5zm1.586 3L10.5 3.207 4 9.707V10h.5a.5.5 0 0 1 .5.5v.5h.5a.5.5 0 0 1 .5.5v.5h.293l6.5-6.5z"/>
                                        </svg>
                                    </button>
                                    <button class="btn-action btn-action-delete" title="Hapus" onclick="confirmDelete('<?= BASE_URL ?>/admin/kelola_anggota_action.php?action=delete&id=<?= $row['id'] ?>', '<?= addslashes($row['nama_lengkap']) ?>')">
                                        <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="currentColor" viewBox="0 0 16 16">
                                            <path d="M5.5 5.5A.5.5 0 0 1 6 6v6a.5.5 0 0 1-1 0V6a.5.5 0 0 1 .5-.5zm2.5 0a.5.5 0 0 1 .5.5v6a.5.5 0 0 1-1 0V6a.5.5 0 0 1 .5-.5zm3 .5a.5.5 0 0 0-1 0v6a.5.5 0 0 0 1 0V6z"/>
                                            <path fill-rule="evenodd" d="M14.5 3a1 1 0 0 1-1 1H13v9a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V4h-.5a1 1 0 0 1-1-1V2a1 1 0 0 1 1-1H6a1 1 0 0 1 1-1h2a1 1 0 0 1 1 1h3.5a1 1 0 0 1 1 1v1zM4.118 4 4 4.059V13a1 1 0 0 0 1 1h6a1 1 0 0 0 1-1V4.059L11.882 4H4.118zM2.5 3V2h11v1h-11z"/>
                                        </svg>
                                    </button>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="7" style="text-align:center; padding: 40px; color: var(--text-muted);">
                                <?= !empty($search) ? 'Tidak ada anggota yang cocok.' : 'Belum ada data anggota.' ?>
                            </td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
            <div class="table-footer">
                <span>Menampilkan <?= $offset + 1 ?>-<?= min($offset + $per_page, $totalRows) ?> dari <?= $totalRows ?> anggota</span>
                <?php if ($totalPages > 1): ?>
                    <ul class="pagination-perpus">
                        <li class="page-item <?= $page <= 1 ? 'disabled' : '' ?>">
                            <a class="page-link" href="?page=<?= $page - 1 ?>&search=<?= urlencode($search) ?>">‹</a>
                        </li>
                        <?php for ($i = 1; $i <= min($totalPages, 5); $i++): ?>
                            <li class="page-item <?= $i === $page ? 'active' : '' ?>">
                                <a class="page-link" href="?page=<?= $i ?>&search=<?= urlencode($search) ?>"><?= $i ?></a>
                            </li>
                        <?php endfor; ?>
                        <?php if ($totalPages > 5): ?>
                            <li class="page-item disabled"><span class="page-link">...</span></li>
                        <?php endif; ?>
                        <li class="page-item <?= $page >= $totalPages ? 'disabled' : '' ?>">
                            <a class="page-link" href="?page=<?= $page + 1 ?>&search=<?= urlencode($search) ?>">›</a>
                        </li>
                    </ul>
                <?php endif; ?>
            </div>
        </div>
    </main>

    <!-- Edit Member Modal -->
    <div class="modal fade" id="editMemberModal" tabindex="-1">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Edit Anggota</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST" action="<?= BASE_URL ?>/admin/kelola_anggota_action.php">
                    <input type="hidden" name="action" value="edit">
                    <input type="hidden" name="edit_id">
                    <div class="modal-body">
                        <div class="mb-3">
                            <label class="form-label-perpus">Nama Lengkap</label>
                            <input type="text" name="edit_nama" class="form-control form-control-perpus" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label-perpus">Email</label>
                            <input type="email" name="edit_email" class="form-control form-control-perpus" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label-perpus">No. Telepon</label>
                            <input type="text" name="edit_telepon" class="form-control form-control-perpus">
                        </div>
                        <div class="mb-3">
                            <label class="form-label-perpus">Alamat</label>
                            <textarea name="edit_alamat" class="form-control form-control-perpus" rows="2"></textarea>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn-secondary-perpus" data-bs-dismiss="modal">Batal</button>
                        <button type="submit" class="btn-primary-perpus">Simpan Perubahan</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Delete Confirmation Modal -->
    <div class="modal fade" id="deleteModal" tabindex="-1">
        <div class="modal-dialog modal-dialog-centered modal-sm">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Konfirmasi Hapus</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <p>Apakah Anda yakin ingin menghapus anggota <strong id="deleteItemName"></strong>?</p>
                    <p class="text-muted" style="font-size:13px;">Semua data terkait anggota ini akan dihapus.</p>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn-secondary-perpus" data-bs-dismiss="modal">Batal</button>
                    <a id="deleteForm" href="#" class="btn-danger-perpus" style="text-decoration:none;">Hapus</a>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="<?= BASE_URL ?>/assets/js/script.js"></script>
</body>
</html>
