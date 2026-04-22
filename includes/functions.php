<?php
if (session_status() === PHP_SESSION_NONE) session_start();

function requireLogin() {
    if (!isset($_SESSION['user_id'])) {
        header('Location: login.php');
        exit;
    }
}

function e($str) {
    return htmlspecialchars($str, ENT_QUOTES, 'UTF-8');
}

function clean($conn, $str) {
    return mysqli_real_escape_string($conn, trim($str));
}

function redirect($url) {
    header("Location: $url");
    exit;
}
function formatIDR($amount) {
    return 'Rp ' . number_format((float)$amount, 0, ',', '.');
}
?>