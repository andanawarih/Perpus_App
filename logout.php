<?php
require_once 'config/db.php';

// Destroy session and redirect to login
session_unset();
session_destroy();

header("Location: " . BASE_URL . "/login.php");
exit();
?>
