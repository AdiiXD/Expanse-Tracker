<?php require_once __DIR__ . '/db.php'; require_once __DIR__ . '/functions.php'; requireLogin(); ?>
<!DOCTYPE html><html lang="id"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0"><title><?= isset($pageTitle) ? e($pageTitle) : 'Expense Tracker' ?></title>
<link rel="stylesheet" href="assets/css/style.css?v=<?php echo time(); ?>">
<link href="https://cdn.jsdelivr.net/npm/remixicon@3.5.0/fonts/remixicon.css" rel="stylesheet">
<div class="app-container"><aside class="sidebar"><h2><i class="ri-wallet-3-line"></i> Expense Tracker</h2><nav>
<a href="index.php" class="<?= basename($_SERVER['PHP_SELF'])=='index.php'?'active':'' ?>"><i class="ri-dashboard-line"></i> Dashboard</a>
<a href="journal.php" class="<?= basename($_SERVER['PHP_SELF'])=='journal.php'?'active':'' ?>"><i class="ri-file-list-3-line"></i> Jurnal Umum</a>
<a href="budget.php" class="<?= basename($_SERVER['PHP_SELF'])=='budget.php'?'active':'' ?>"><i class="ri-pie-chart-2-line"></i> Budgeting</a>
<a href="report.php" class="<?= basename($_SERVER['PHP_SELF'])=='report.php'?'active':'' ?>"><i class="ri-bar-chart-line"></i> Laporan</a></nav>
<a href="logout.php" class="logout"><i class="ri-logout-box-r-line"></i> Keluar</a></aside>
<main class="content"><header class="top-bar"><h1><?= isset($pageTitle) ? e($pageTitle) : 'Dashboard' ?></h1>
<span class="user-info"><i class="ri-user-3-line"></i> <?= e($_SESSION['username'] ?? 'User') ?></span></header><div class="main-body">