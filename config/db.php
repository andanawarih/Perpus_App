<?php
// ============================================
// Database Configuration & Helper Functions
// Perpus-App Library Management System
// ============================================

session_start();

// Database credentials
$db_host = 'localhost';
$db_user = 'root';
$db_pass = '';
$db_name = 'perpus_db';

// Create connection
$conn = new mysqli($db_host, $db_user, $db_pass, $db_name);

// Check connection
if ($conn->connect_error) {
    die("Koneksi database gagal: " . $conn->connect_error);
}

// Set charset
$conn->set_charset("utf8mb4");

// Auto-detect base URL from project directory name
// This allows the app to work whether it's in /Perpus_App/, /perpus/, etc.
$scriptDir = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME']));
// Walk up to find the Perpus_App root
$parts = explode('/', trim($scriptDir, '/'));
$baseUrl = '';
foreach ($parts as $i => $part) {
    $baseUrl .= '/' . $part;
    if (stripos($part, 'Perpus_App') !== false || stripos($part, 'perpus') !== false) {
        break;
    }
}
// Fallback: if we're in a subdirectory like /admin or /member, go up one level
if (in_array(end($parts), ['admin', 'member', 'config', 'includes'])) {
    $baseUrl = dirname($scriptDir);
}
// Ensure no trailing slash for consistency
$baseUrl = rtrim($baseUrl, '/');
define('BASE_URL', $baseUrl);

// ============================================
// Helper Functions
// ============================================

/**
 * Redirect to a URL
 */
function redirect($url) {
    header("Location: $url");
    exit();
}

/**
 * Check if user is logged in
 */
function isLoggedIn() {
    return isset($_SESSION['user_id']);
}

/**
 * Check if current user is Admin
 */
function isAdmin() {
    return isset($_SESSION['role']) && $_SESSION['role'] === 'Admin';
}

/**
 * Check if current user is Member
 */
function isMember() {
    return isset($_SESSION['role']) && $_SESSION['role'] === 'Member';
}

/**
 * Sanitize input
 */
function sanitize($conn, $data) {
    return $conn->real_escape_string(htmlspecialchars(trim($data)));
}

/**
 * Format currency to Indonesian Rupiah
 */
function formatRupiah($amount) {
    return 'Rp ' . number_format($amount, 0, ',', '.');
}

/**
 * Format date to Indonesian format
 */
function formatTanggal($date) {
    if (!$date) return '-';
    $bulan = [
        1 => 'Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun',
        'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'
    ];
    $timestamp = strtotime($date);
    $d = date('d', $timestamp);
    $m = (int)date('m', $timestamp);
    $y = date('Y', $timestamp);
    return "$d {$bulan[$m]} $y";
}

/**
 * Generate auto member ID
 */
function generateMemberId($conn) {
    $year = date('Y');
    $result = $conn->query("SELECT COUNT(*) as total FROM users WHERE role = 'Member'");
    $row = $result->fetch_assoc();
    $next = $row['total'] + 1;
    return 'MBR-' . $year . '-' . str_pad($next, 3, '0', STR_PAD_LEFT);
}

/**
 * Generate auto book code
 */
function generateBookCode($conn) {
    $year = date('Y');
    $result = $conn->query("SELECT COUNT(*) as total FROM books");
    $row = $result->fetch_assoc();
    $next = $row['total'] + 1;
    return 'BK-' . $year . '-' . str_pad($next, 3, '0', STR_PAD_LEFT);
}

/**
 * Set flash message for toast notifications
 */
function setFlash($type, $message) {
    $_SESSION['flash'] = [
        'type' => $type,
        'message' => $message
    ];
}

/**
 * Get and clear flash message
 */
function getFlash() {
    if (isset($_SESSION['flash'])) {
        $flash = $_SESSION['flash'];
        unset($_SESSION['flash']);
        return $flash;
    }
    return null;
}
?>
