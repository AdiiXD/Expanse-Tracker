<?php 
// Gunakan __DIR__ agar path selalu akurat dari manapun file dipanggil
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/functions.php';

requireLogin(); 
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= isset($pageTitle) ? e($pageTitle) : 'Expense Tracker' ?></title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
<div class="app-container">
    <aside class="sidebar">
        <h2>💰 Tracker</h2>
        <nav>
            <a href="index.php" class="<?= basename($_SERVER['PHP_SELF'])=='index.php'?'active':'' ?>">Dashboard</a>
            <a href="journal.php" class="<?= basename($_SERVER['PHP_SELF'])=='journal.php'?'active':'' ?>">Jurnal Umum</a>
            <a href="budget.php" class="<?= basename($_SERVER['PHP_SELF'])=='budget.php'?'active':'' ?>">Budgeting</a>
            <a href="report.php" class="<?= basename($_SERVER['PHP_SELF'])=='report.php'?'active':'' ?>">Laporan</a>
        </nav>
        <a href="logout.php" class="logout">Keluar</a>
    </aside>
    <main class="content">
        <header class="top-bar">
            <h1><?= isset($pageTitle) ? e($pageTitle) : 'Dashboard' ?></h1>
            <span>👤 <?= e($_SESSION['username'] ?? 'User') ?></span>
        </header>
        <div class="main-body">