<?php
$host = 'localhost';
$user = 'root';
$pass = '';
$dbname = 'expense_tracker';

$conn = mysqli_connect($host, $user, $pass, $dbname);
if (!$conn) die("Koneksi DB gagal: " . mysqli_connect_error());
?>