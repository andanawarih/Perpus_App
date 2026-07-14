// ============================================
// Perpus-App — JavaScript Interactions
// Toast Notifications, Modals, Search, Sidebar
// ============================================

document.addEventListener('DOMContentLoaded', function() {
    // ---- Sidebar Toggle (Mobile) ----
    initSidebarToggle();

    // ---- Auto-dismiss PHP flash toasts ----
    autoShowFlashToast();
});

// ============================================
// Toast Notification System
// ============================================

/**
 * Show a toast notification
 * @param {string} message - The message to display
 * @param {string} type - 'success' | 'error' | 'warning' | 'info'
 * @param {number} duration - Auto-dismiss time in ms (default 4000)
 */
function showToast(message, type = 'success', duration = 4000) {
    // Create container if not exists
    let container = document.querySelector('.toast-container');
    if (!container) {
        container = document.createElement('div');
        container.className = 'toast-container';
        document.body.appendChild(container);
    }

    // Icon map
    const icons = {
        success: '✅',
        error: '❌',
        warning: '⚠️',
        info: 'ℹ️'
    };

    // Create toast element
    const toast = document.createElement('div');
    toast.className = `toast-perpus toast-${type}`;
    toast.innerHTML = `
        <span class="toast-icon">${icons[type] || icons.info}</span>
        <span class="toast-message">${message}</span>
        <button class="toast-close" onclick="this.parentElement.remove()">&times;</button>
    `;

    container.appendChild(toast);

    // Auto-dismiss
    setTimeout(() => {
        toast.style.animation = 'toastSlideOut 0.3s ease forwards';
        setTimeout(() => toast.remove(), 300);
    }, duration);
}

/**
 * Auto-show toast from PHP flash session (rendered in HTML)
 */
function autoShowFlashToast() {
    const flashEl = document.getElementById('flash-data');
    if (flashEl) {
        const type = flashEl.dataset.type;
        const message = flashEl.dataset.message;
        if (message) {
            showToast(message, type);
        }
        flashEl.remove();
    }
}

// ============================================
// Sidebar Toggle
// ============================================

function initSidebarToggle() {
    const toggleBtn = document.getElementById('sidebarToggle');
    const sidebar = document.getElementById('sidebar');

    if (toggleBtn && sidebar) {
        // Create overlay
        let overlay = document.querySelector('.sidebar-overlay');
        if (!overlay) {
            overlay = document.createElement('div');
            overlay.className = 'sidebar-overlay';
            document.body.appendChild(overlay);
        }

        toggleBtn.addEventListener('click', function() {
            sidebar.classList.toggle('show');
            overlay.classList.toggle('show');
        });

        overlay.addEventListener('click', function() {
            sidebar.classList.remove('show');
            overlay.classList.remove('show');
        });
    }
}

// ============================================
// Modal Helpers
// ============================================

/**
 * Open edit modal and pre-fill form fields
 * @param {string} modalId - The modal element ID
 * @param {object} data - Key-value pairs to fill inputs
 */
function openEditModal(modalId, data) {
    const modal = document.getElementById(modalId);
    if (!modal) return;

    // Fill form fields
    Object.keys(data).forEach(key => {
        const input = modal.querySelector(`[name="${key}"]`);
        if (input) {
            input.value = data[key];
        }
    });

    // Show modal using Bootstrap
    const bsModal = new bootstrap.Modal(modal);
    bsModal.show();
}

/**
 * Confirm delete action
 * @param {string} formAction - URL to submit delete form
 * @param {string} itemName - Name of item being deleted for display
 */
function confirmDelete(formAction, itemName) {
    const modal = document.getElementById('deleteModal');
    if (!modal) return;

    const nameEl = modal.querySelector('#deleteItemName');
    const formEl = modal.querySelector('#deleteForm');

    if (nameEl) nameEl.textContent = itemName;
    if (formEl) formEl.action = formAction;

    const bsModal = new bootstrap.Modal(modal);
    bsModal.show();
}

// ============================================
// Search / Filter
// ============================================

/**
 * Live search filter for tables
 * @param {string} inputId - Search input element ID
 * @param {string} tableId - Table element ID
 * @param {number[]} columns - Array of column indexes to search (0-based)
 */
function initTableSearch(inputId, tableId, columns) {
    const input = document.getElementById(inputId);
    const table = document.getElementById(tableId);

    if (!input || !table) return;

    input.addEventListener('input', function() {
        const query = this.value.toLowerCase().trim();
        const rows = table.querySelectorAll('tbody tr');

        rows.forEach(row => {
            let match = false;
            columns.forEach(colIndex => {
                const cell = row.cells[colIndex];
                if (cell && cell.textContent.toLowerCase().includes(query)) {
                    match = true;
                }
            });
            row.style.display = match || query === '' ? '' : 'none';
        });
    });
}

/**
 * Category filter for book catalog
 */
function initCategoryFilter(selectId, cardContainerId) {
    const select = document.getElementById(selectId);
    const container = document.getElementById(cardContainerId);

    if (!select || !container) return;

    select.addEventListener('change', function() {
        const category = this.value.toLowerCase();
        const cards = container.querySelectorAll('.book-col');

        cards.forEach(card => {
            const cardCategory = card.dataset.category ? card.dataset.category.toLowerCase() : '';
            if (category === '' || cardCategory === category) {
                card.style.display = '';
            } else {
                card.style.display = 'none';
            }
        });
    });
}

// ============================================
// Confirm Borrow
// ============================================
function confirmBorrow(bookId, bookTitle) {
    const modal = document.getElementById('borrowModal');
    if (!modal) return;

    const titleEl = modal.querySelector('#borrowBookTitle');
    const inputEl = modal.querySelector('#borrowBookId');

    if (titleEl) titleEl.textContent = bookTitle;
    if (inputEl) inputEl.value = bookId;

    const bsModal = new bootstrap.Modal(modal);
    bsModal.show();
}

// ============================================
// Fine Calculation Preview
// ============================================
function showReturnModal(transactionId, bookTitle, dueDate) {
    const modal = document.getElementById('returnModal');
    if (!modal) return;

    const titleEl = modal.querySelector('#returnBookTitle');
    const inputEl = modal.querySelector('#returnTransactionId');
    const fineEl = modal.querySelector('#finePreview');

    if (titleEl) titleEl.textContent = bookTitle;
    if (inputEl) inputEl.value = transactionId;

    // Calculate fine preview
    if (fineEl) {
        const today = new Date();
        const due = new Date(dueDate);
        today.setHours(0,0,0,0);
        due.setHours(0,0,0,0);

        const diffTime = today - due;
        const diffDays = Math.ceil(diffTime / (1000 * 60 * 60 * 24));

        if (diffDays > 0) {
            const fine = diffDays * 5000;
            fineEl.innerHTML = `<span class="text-danger fw-bold">Terlambat ${diffDays} hari — Denda: Rp ${fine.toLocaleString('id-ID')}</span>`;
        } else {
            fineEl.innerHTML = `<span class="text-success fw-bold">Tepat waktu — Tidak ada denda</span>`;
        }
    }

    const bsModal = new bootstrap.Modal(modal);
    bsModal.show();
}
