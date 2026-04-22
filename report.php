<?php 
$pageTitle = 'Laporan'; 
require_once 'includes/header.php';

$uid = $_SESSION['user_id'];

// Get filter parameters
$start = isset($_GET['start']) && $_GET['start'] !== '' ? clean($conn, $_GET['start']) : date('Y-m-01');
$end = isset($_GET['end']) && $_GET['end'] !== '' ? clean($conn, $_GET['end']) : date('Y-m-t');

// Query total income and expense
$qs = mysqli_query($conn, "
    SELECT 
        SUM(CASE WHEN type='income' THEN amount ELSE 0 END) as tin, 
        SUM(CASE WHEN type='expense' THEN amount ELSE 0 END) as tex, 
        COUNT(*) as cnt 
    FROM transactions 
    WHERE user_id='$uid' AND date BETWEEN '$start' AND '$end'
");
$s = mysqli_fetch_assoc($qs);

// Query breakdown by category
$qd = mysqli_query($conn, "
    SELECT c.name, t.type, SUM(t.amount) as total 
    FROM transactions t 
    JOIN categories c ON t.category_id = c.id 
    WHERE t.user_id='$uid' AND date BETWEEN '$start' AND '$end' 
    GROUP BY t.type, t.category_id 
    ORDER BY total DESC
");

// Query monthly trend
$qm = mysqli_query($conn, "
    SELECT 
        DATE_FORMAT(date, '%Y-%m') as month,
        SUM(CASE WHEN type='income' THEN amount ELSE 0 END) as income,
        SUM(CASE WHEN type='expense' THEN amount ELSE 0 END) as expense
    FROM transactions 
    WHERE user_id='$uid' AND date BETWEEN '$start' AND '$end'
    GROUP BY month
    ORDER BY month ASC
");
?>

<!-- Filter Section -->
<div class="card">
    <h3><i class="ri-calendar-line"></i> Filter Periode</h3>
    <form method="GET" class="form-row">
        <div class="form-group">
            <label>Dari Tanggal</label>
            <input type="date" name="start" value="<?= e($start) ?>" required>
        </div>
        <div class="form-group">
            <label>Sampai Tanggal</label>
            <input type="date" name="end" value="<?= e($end) ?>" required>
        </div>
        <div style="display:flex; gap:0.5rem; align-items:flex-end;">
            <button type="submit" class="btn-sm"><i class="ri-search-line"></i> Tampilkan</button>
            <a href="report.php" class="btn-secondary btn-sm"><i class="ri-refresh-line"></i> Reset</a>
        </div>
    </form>
</div>

<!-- Summary Cards -->
<div class="grid">
    <div class="card stat income">
        <div class="label"><i class="ri-arrow-right-up-line"></i> Total Pemasukan</div>
        <div class="value"><?= formatIDR($s['tin'] ?? 0) ?></div>
    </div>
    <div class="card stat expense">
        <div class="label"><i class="ri-arrow-right-down-line"></i> Total Pengeluaran</div>
        <div class="value"><?= formatIDR($s['tex'] ?? 0) ?></div>
    </div>
    <div class="card stat">
        <div class="label"><i class="ri-wallet-line"></i> Saldo Bersih</div>
        <div class="value"><?= formatIDR(($s['tin'] ?? 0) - ($s['tex'] ?? 0)) ?></div>
    </div>
    <div class="card stat">
        <div class="label"><i class="ri-file-list-3-line"></i> Total Transaksi</div>
        <div class="value"><?= number_format($s['cnt'] ?? 0, 0, ',', '.') ?></div>
    </div>
</div>

<!-- Category Breakdown -->
<div class="card">
    <h3><i class="ri-pie-chart-2-line"></i> Ringkasan per Kategori</h3>
    <?php if (mysqli_num_rows($qd) > 0): ?>
    <table>
        <thead>
            <tr>
                <th>Kategori</th>
                <th>Tipe</th>
                <th>Total</th>
            </tr>
        </thead>
        <tbody>
            <?php while ($r = mysqli_fetch_assoc($qd)): ?>
            <tr>
                <td><?= e($r['name']) ?></td>
                <td>
                    <span class="badge <?= $r['type'] ?>">
                        <?= $r['type'] == 'income' ? '<i class="ri-arrow-right-up-line"></i> Pemasukan' : '<i class="ri-arrow-right-down-line"></i> Pengeluaran' ?>
                    </span>
                </td>
                <td><strong><?= formatIDR($r['total']) ?></strong></td>
            </tr>
            <?php endwhile; ?>
        </tbody>
    </table>
    <?php else: ?>
    <p style="text-align:center; padding:2rem; color:var(--muted);">
        <i class="ri-inbox-line" style="font-size:2rem; display:block; margin-bottom:0.5rem;"></i>
        Tidak ada transaksi pada periode yang dipilih.
    </p>
    <?php endif; ?>
</div>

<!-- Monthly Trend -->
<?php if (mysqli_num_rows($qm) > 0): ?>
<div class="card">
    <h3><i class="ri-line-chart-line"></i> Trend Bulanan</h3>
    <table>
        <thead>
            <tr>
                <th>Bulan</th>
                <th>Pemasukan</th>
                <th>Pengeluaran</th>
                <th>Saldo</th>
            </tr>
        </thead>
        <tbody>
            <?php while ($m = mysqli_fetch_assoc($qm)): 
                $saldo = $m['income'] - $m['expense'];
            ?>
            <tr>
                <td><strong><?= date('F Y', strtotime($m['month'] . '-01')) ?></strong></td>
                <td style="color:var(--success);"><?= formatIDR($m['income']) ?></td>
                <td style="color:var(--danger);"><?= formatIDR($m['expense']) ?></td>
                <td style="color:<?= $saldo >= 0 ? 'var(--success)' : 'var(--danger)' ?>; font-weight:600;">
                    <?= formatIDR($saldo) ?>
                </td>
            </tr>
            <?php endwhile; ?>
        </tbody>
    </table>
</div>
<?php endif; ?>

<?php require_once 'includes/footer.php'; ?>