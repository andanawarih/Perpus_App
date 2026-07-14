<?php
require_once '../config/db.php';
define('REQUIRED_ROLE', 'Member');
require_once '../includes/auth_check.php';

// Search & Category filter
$search = isset($_GET['search']) ? sanitize($conn, $_GET['search']) : '';
$kategori = isset($_GET['kategori']) ? sanitize($conn, $_GET['kategori']) : '';

$where = "WHERE 1=1";
if (!empty($search)) {
    $where .= " AND (judul LIKE '%$search%' OR pengarang LIKE '%$search%' OR kode_buku LIKE '%$search%')";
}
if (!empty($kategori)) {
    $where .= " AND kategori = '$kategori'";
}

// Fetch books
$books = $conn->query("SELECT * FROM books $where ORDER BY created_at DESC");

// Get categories for filter dropdown
$categories = $conn->query("SELECT DISTINCT kategori FROM books ORDER BY kategori");

$flash = getFlash();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="Katalog Buku - Jelajahi dan pinjam buku dari perpustakaan">
    <title>Katalog Buku — Perpus-App</title>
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
        <!-- Search Bar -->
        <div class="toolbar mb-4">
            <div class="search-container" style="max-width:100%;">
                <span class="search-icon">
                    <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" fill="currentColor" viewBox="0 0 16 16">
                        <path d="M11.742 10.344a6.5 6.5 0 1 0-1.397 1.398h-.001c.03.04.062.078.098.115l3.85 3.85a1 1 0 0 0 1.415-1.414l-3.85-3.85a1.007 1.007 0 0 0-.115-.1zM12 6.5a5.5 5.5 0 1 1-11 0 5.5 5.5 0 0 1 11 0z"/>
                    </svg>
                </span>
                <form method="GET" style="width:100%;">
                    <input type="text" name="search" class="form-control form-control-perpus" placeholder="Cari judul buku, penulis, atau ISBN..." value="<?= htmlspecialchars($search) ?>">
                    <?php if (!empty($kategori)): ?>
                        <input type="hidden" name="kategori" value="<?= htmlspecialchars($kategori) ?>">
                    <?php endif; ?>
                </form>
            </div>
        </div>

        <!-- Title + Category Filter -->
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h4 style="font-weight:700; margin:0;">Koleksi Terbaru</h4>
            <form method="GET">
                <?php if (!empty($search)): ?>
                    <input type="hidden" name="search" value="<?= htmlspecialchars($search) ?>">
                <?php endif; ?>
                <select name="kategori" class="category-filter" onchange="this.form.submit()">
                    <option value="">Semua Kategori</option>
                    <?php if ($categories): while ($cat = $categories->fetch_assoc()): ?>
                        <option value="<?= htmlspecialchars($cat['kategori']) ?>" <?= $kategori === $cat['kategori'] ? 'selected' : '' ?>>
                            <?= htmlspecialchars($cat['kategori']) ?>
                        </option>
                    <?php endwhile; endif; ?>
                </select>
            </form>
        </div>

        <!-- Book Cards Grid -->
        <div class="row g-4" id="bookGrid">
            <?php if ($books && $books->num_rows > 0): ?>
                <?php while ($book = $books->fetch_assoc()): ?>
                    <div class="col-xl-3 col-lg-4 col-md-6 book-col" data-category="<?= htmlspecialchars($book['kategori']) ?>">
                        <div class="book-card">
                            <div class="book-cover-wrapper">
                                <?php if ($book['cover_image'] && file_exists(__DIR__ . '/../assets/uploads/covers/' . $book['cover_image'])): ?>
                                    <img src="<?= BASE_URL ?>/assets/uploads/covers/<?= htmlspecialchars($book['cover_image']) ?>" alt="<?= htmlspecialchars($book['judul']) ?>">
                                <?php else: ?>
                                    <img src="https://placehold.co/400x300/FFD86A/8B6508?text=<?= urlencode($book['judul']) ?>&font=inter" alt="<?= htmlspecialchars($book['judul']) ?>">
                                <?php endif; ?>
                                <span class="availability-badge <?= $book['stok'] > 0 ? 'tersedia' : 'habis' ?>">
                                    <?= $book['stok'] > 0 ? 'Tersedia' : 'Habis' ?>
                                </span>
                            </div>
                            <div class="book-info">
                                <div class="book-title"><?= htmlspecialchars($book['judul']) ?></div>
                                <div class="book-author"><?= htmlspecialchars($book['pengarang']) ?></div>
                                <?php if ($book['stok'] > 0): ?>
                                    <button class="btn-borrow available" onclick="confirmBorrow(<?= $book['id'] ?>, '<?= addslashes($book['judul']) ?>')">
                                        <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" fill="currentColor" viewBox="0 0 16 16">
                                            <path d="M14 1a1 1 0 0 1 1 1v12a1 1 0 0 1-1 1H2a1 1 0 0 1-1-1V2a1 1 0 0 1 1-1h12zM2 0a2 2 0 0 0-2 2v12a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V2a2 2 0 0 0-2-2H2z"/>
                                            <path d="M8 4a.5.5 0 0 1 .5.5v3h3a.5.5 0 0 1 0 1h-3v3a.5.5 0 0 1-1 0v-3h-3a.5.5 0 0 1 0-1h3v-3A.5.5 0 0 1 8 4z"/>
                                        </svg>
                                        Ajukan Pinjam
                                    </button>
                                <?php else: ?>
                                    <button class="btn-borrow unavailable" disabled>Tidak Tersedia</button>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                <?php endwhile; ?>
            <?php else: ?>
                <div class="col-12">
                    <div class="text-center p-5" style="color: var(--text-muted);">
                        <p style="font-size:48px; margin-bottom:12px;">📚</p>
                        <p>Tidak ada buku yang ditemukan.</p>
                    </div>
                </div>
            <?php endif; ?>
        </div>
    </main>

    <!-- Borrow Confirmation Modal -->
    <div class="modal fade" id="borrowModal" tabindex="-1">
        <div class="modal-dialog modal-dialog-centered modal-sm">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Ajukan Peminjaman</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST" action="<?= BASE_URL ?>/member/katalog_buku_action.php">
                    <input type="hidden" name="action" value="borrow">
                    <input type="hidden" name="book_id" id="borrowBookId">
                    <div class="modal-body">
                        <p>Ajukan peminjaman untuk buku:</p>
                        <h5 id="borrowBookTitle" class="text-gold fw-bold"></h5>
                        <p class="text-muted" style="font-size:13px; margin-top:8px;">Peminjaman akan menunggu persetujuan admin.</p>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn-secondary-perpus" data-bs-dismiss="modal">Batal</button>
                        <button type="submit" class="btn-primary-perpus">Ajukan Pinjam</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="<?= BASE_URL ?>/assets/js/script.js"></script>
</body>
</html>
