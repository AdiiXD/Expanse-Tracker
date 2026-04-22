<?php
$host = 'localhost';
$user = 'root';
$pass = ''; // Ganti jika password MySQL Anda berbeda
$dbname = 'expense_tracker';

$conn = mysqli_connect($host, $user, $pass, $dbname);
if (!$conn) {
    die("❌ Koneksi Database Gagal: " . mysqli_connect_error());
}
mysqli_set_charset($conn, "utf8mb4");
?>