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
$where = '';
if (!empty($search)) {
    $where = "WHERE judul LIKE '%$search%' OR pengarang LIKE '%$search%' OR kode_buku LIKE '%$search%' OR penerbit LIKE '%$search%'";
}

// Count total
$countResult = $conn->query("SELECT COUNT(*) as total FROM books $where");
$totalRows = $countResult->fetch_assoc()['total'];
$totalPages = ceil($totalRows / $per_page);

// Fetch books
$query = "SELECT * FROM books $where ORDER BY created_at DESC LIMIT $per_page OFFSET $offset";
$books = $conn->query($query);

$flash = getFlash();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="Kelola Buku - Manajemen katalog buku perpustakaan">
    <title>Kelola Buku — Perpus-App Admin</title>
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
        <div class="page-header-flex">
            <div>
                <h2>Kelola Buku</h2>
                <p>Manajemen katalog, stok, dan informasi buku perpustakaan.</p>
            </div>
            <button class="btn-primary-perpus" data-bs-toggle="modal" data-bs-target="#addBookModal">
                + Tambah Buku Baru
            </button>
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
                    <input type="text" name="search" id="searchBooks" class="form-control form-control-perpus" placeholder="Cari judul buku, pengarang, atau kode..." value="<?= htmlspecialchars($search) ?>">
                </form>
            </div>
        </div>

        <!-- Books Table -->
        <div class="table-container">
            <table class="table-perpus" id="booksTable">
                <thead>
                    <tr>
                        <th>No</th>
                        <th>Kode Buku</th>
                        <th>Judul</th>
                        <th>Pengarang</th>
                        <th>Penerbit</th>
                        <th>Stok</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if ($books && $books->num_rows > 0): ?>
                        <?php $no = $offset + 1; while ($row = $books->fetch_assoc()): ?>
                            <tr>
                                <td><?= $no++ ?></td>
                                <td><?= htmlspecialchars($row['kode_buku']) ?></td>
                                <td class="fw-bold"><?= htmlspecialchars($row['judul']) ?></td>
                                <td><?= htmlspecialchars($row['pengarang']) ?></td>
                                <td><?= htmlspecialchars($row['penerbit']) ?></td>
                                <td>
                                    <span class="stock-badge <?= $row['stok'] > 0 ? 'stock-available' : 'stock-empty' ?>">
                                        <?= $row['stok'] ?>
                                    </span>
                                </td>
                                <td>
                                    <button class="btn-action btn-action-edit" title="Edit" onclick="openEditModal('editBookModal', {
                                        edit_id: '<?= $row['id'] ?>',
                                        edit_judul: '<?= addslashes($row['judul']) ?>',
                                        edit_pengarang: '<?= addslashes($row['pengarang']) ?>',
                                        edit_penerbit: '<?= addslashes($row['penerbit']) ?>',
                                        edit_stok: '<?= $row['stok'] ?>',
                                        edit_tahun: '<?= $row['tahun_terbit'] ?>',
                                        edit_kategori: '<?= addslashes($row['kategori']) ?>'
                                    })">
                                        <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="currentColor" viewBox="0 0 16 16">
                                            <path d="M12.146.146a.5.5 0 0 1 .708 0l3 3a.5.5 0 0 1 0 .708l-10 10a.5.5 0 0 1-.168.11l-5 2a.5.5 0 0 1-.65-.65l2-5a.5.5 0 0 1 .11-.168l10-10zM11.207 2.5 13.5 4.793 14.793 3.5 12.5 1.207 11.207 2.5zm1.586 3L10.5 3.207 4 9.707V10h.5a.5.5 0 0 1 .5.5v.5h.5a.5.5 0 0 1 .5.5v.5h.293l6.5-6.5z"/>
                                        </svg>
                                    </button>
                                    <button class="btn-action btn-action-delete" title="Hapus" onclick="confirmDelete('<?= BASE_URL ?>/admin/kelola_buku_action.php?action=delete&id=<?= $row['id'] ?>', '<?= addslashes($row['judul']) ?>')">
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
                                <?= !empty($search) ? 'Tidak ada buku yang cocok dengan pencarian.' : 'Belum ada data buku.' ?>
                            </td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
            <div class="table-footer">
                <span>Menampilkan <?= $offset + 1 ?>-<?= min($offset + $per_page, $totalRows) ?> dari <?= $totalRows ?> buku</span>
                <?php if ($totalPages > 1): ?>
                    <ul class="pagination-perpus">
                        <li class="page-item <?= $page <= 1 ? 'disabled' : '' ?>">
                            <a class="page-link" href="?page=<?= $page - 1 ?>&search=<?= urlencode($search) ?>">‹</a>
                        </li>
                        <?php for ($i = 1; $i <= $totalPages; $i++): ?>
                            <li class="page-item <?= $i === $page ? 'active' : '' ?>">
                                <a class="page-link" href="?page=<?= $i ?>&search=<?= urlencode($search) ?>"><?= $i ?></a>
                            </li>
                        <?php endfor; ?>
                        <li class="page-item <?= $page >= $totalPages ? 'disabled' : '' ?>">
                            <a class="page-link" href="?page=<?= $page + 1 ?>&search=<?= urlencode($search) ?>">›</a>
                        </li>
                    </ul>
                <?php endif; ?>
            </div>
        </div>
    </main>

    <!-- Add Book Modal -->
    <div class="modal fade" id="addBookModal" tabindex="-1">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Tambah Buku Baru</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST" action="<?= BASE_URL ?>/admin/kelola_buku_action.php" enctype="multipart/form-data">
                    <input type="hidden" name="action" value="add">
                    <div class="modal-body">
                        <div class="mb-3">
                            <label class="form-label-perpus">Judul Buku</label>
                            <input type="text" name="judul" class="form-control form-control-perpus" required>
                        </div>
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label-perpus">Pengarang</label>
                                <input type="text" name="pengarang" class="form-control form-control-perpus" required>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label-perpus">Penerbit</label>
                                <input type="text" name="penerbit" class="form-control form-control-perpus" required>
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-md-4 mb-3">
                                <label class="form-label-perpus">Stok</label>
                                <input type="number" name="stok" class="form-control form-control-perpus" min="0" value="0" required>
                            </div>
                            <div class="col-md-4 mb-3">
                                <label class="form-label-perpus">Tahun Terbit</label>
                                <input type="number" name="tahun_terbit" class="form-control form-control-perpus" min="1900" max="2099">
                            </div>
                            <div class="col-md-4 mb-3">
                                <label class="form-label-perpus">Kategori</label>
                                <select name="kategori" class="form-control form-control-perpus">
                                    <option value="Umum">Umum</option>
                                    <option value="Fiksi">Fiksi</option>
                                    <option value="Non-Fiksi">Non-Fiksi</option>
                                    <option value="Teknologi">Teknologi</option>
                                    <option value="Sains">Sains</option>
                                    <option value="Sejarah">Sejarah</option>
                                </select>
                            </div>
                        </div>
                        <div class="mb-3">
                            <label class="form-label-perpus">Cover Buku</label>
                            <input type="file" name="cover_image" class="form-control form-control-perpus" accept="image/*">
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn-secondary-perpus" data-bs-dismiss="modal">Batal</button>
                        <button type="submit" class="btn-primary-perpus">Simpan Buku</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Edit Book Modal -->
    <div class="modal fade" id="editBookModal" tabindex="-1">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Edit Buku</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST" action="<?= BASE_URL ?>/admin/kelola_buku_action.php" enctype="multipart/form-data">
                    <input type="hidden" name="action" value="edit">
                    <input type="hidden" name="edit_id" id="edit_id_field">
                    <div class="modal-body">
                        <div class="mb-3">
                            <label class="form-label-perpus">Judul Buku</label>
                            <input type="text" name="edit_judul" class="form-control form-control-perpus" required>
                        </div>
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label-perpus">Pengarang</label>
                                <input type="text" name="edit_pengarang" class="form-control form-control-perpus" required>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label-perpus">Penerbit</label>
                                <input type="text" name="edit_penerbit" class="form-control form-control-perpus" required>
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-md-4 mb-3">
                                <label class="form-label-perpus">Stok</label>
                                <input type="number" name="edit_stok" class="form-control form-control-perpus" min="0" required>
                            </div>
                            <div class="col-md-4 mb-3">
                                <label class="form-label-perpus">Tahun Terbit</label>
                                <input type="number" name="edit_tahun" class="form-control form-control-perpus" min="1900" max="2099">
                            </div>
                            <div class="col-md-4 mb-3">
                                <label class="form-label-perpus">Kategori</label>
                                <select name="edit_kategori" class="form-control form-control-perpus">
                                    <option value="Umum">Umum</option>
                                    <option value="Fiksi">Fiksi</option>
                                    <option value="Non-Fiksi">Non-Fiksi</option>
                                    <option value="Teknologi">Teknologi</option>
                                    <option value="Sains">Sains</option>
                                    <option value="Sejarah">Sejarah</option>
                                </select>
                            </div>
                        </div>
                        <div class="mb-3">
                            <label class="form-label-perpus">Ganti Cover (opsional)</label>
                            <input type="file" name="cover_image" class="form-control form-control-perpus" accept="image/*">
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
                    <p>Apakah Anda yakin ingin menghapus <strong id="deleteItemName"></strong>?</p>
                    <p class="text-muted" style="font-size:13px;">Tindakan ini tidak dapat dibatalkan.</p>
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
