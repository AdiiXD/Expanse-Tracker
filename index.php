<?php 
$pageTitle = 'Dashboard'; 
require_once 'includes/header.php';
$uid = $_SESSION['user_id']; 
$m = date('Y-m');

// 1. Kalkulasi Saldo Dashboard
$qin = mysqli_query($conn, "SELECT COALESCE(SUM(amount),0) t FROM transactions WHERE user_id='$uid' AND type='income' AND DATE_FORMAT(date,'%Y-%m')='$m'");
$qex = mysqli_query($conn, "SELECT COALESCE(SUM(amount),0) t FROM transactions WHERE user_id='$uid' AND type='expense' AND DATE_FORMAT(date,'%Y-%m')='$m'");
$in = mysqli_fetch_assoc($qin)['t']; 
$ex = mysqli_fetch_assoc($qex)['t']; 
$bal = $in-$ex;

$qrec = mysqli_query($conn, "SELECT t.date, t.description, t.amount, t.type, c.name cat FROM transactions t JOIN categories c ON t.category_id=c.id WHERE t.user_id='$uid' ORDER BY t.date DESC LIMIT 5");

// 2. Data Chart Pie (Distribusi Pengeluaran Bulan Ini)
$q_pie = mysqli_query($conn, "SELECT c.name, SUM(t.amount) as total FROM transactions t JOIN categories c ON t.category_id = c.id WHERE t.user_id='$uid' AND t.type='expense' AND DATE_FORMAT(t.date, '%Y-%m')='$m' GROUP BY t.category_id ORDER BY total DESC");
$pie_labels = []; $pie_data = []; $pie_colors = [];
$colors = ['#3b82f6', '#10b981', '#f59e0b', '#ef4444', '#8b5cf6', '#ec4899', '#06b6d4', '#64748b', '#f97316', '#14b8a6'];
$i = 0;
while($row = mysqli_fetch_assoc($q_pie)) {
    $pie_labels[] = $row['name'];
    $pie_data[] = (float)$row['total'];
    $pie_colors[] = $colors[$i % count($colors)];
    $i++;
}

// 3. Data Chart Line (Trend 6 Bulan Terakhir)
$q_line = mysqli_query($conn, "SELECT DATE_FORMAT(t.date, '%Y-%m') as month, 
                                      SUM(CASE WHEN t.type='income' THEN t.amount ELSE 0 END) as income, 
                                      SUM(CASE WHEN t.type='expense' THEN t.amount ELSE 0 END) as expense 
                               FROM transactions t 
                               WHERE t.user_id='$uid' AND t.date >= DATE_SUB(CURDATE(), INTERVAL 6 MONTH) 
                               GROUP BY month ORDER BY month ASC");
$line_labels = []; $line_income = []; $line_expense = [];
while($row = mysqli_fetch_assoc($q_line)) {
    $line_labels[] = date('M Y', strtotime($row['month'] . '-01'));
    $line_income[] = (float)$row['income'];
    $line_expense[] = (float)$row['expense'];
}

// Fallback jika belum ada data (isi array dengan 0 agar panjang array sama dengan labels)
if (empty($line_labels)) {
    for ($j = 5; $j >= 0; $j--) {
        $d = date('Y-m', strtotime("-$j months"));
        $line_labels[] = date('M Y', strtotime($d . '-01'));
    }
    $line_income = array_fill(0, 6, 0);
    $line_expense = array_fill(0, 6, 0);
}
?>

<!-- Stat Cards -->
<div class="grid">
    <div class="card stat income"><div class="label">Pemasukan</div><div class="value"><?= formatIDR($in) ?></div></div>
    <div class="card stat expense"><div class="label">Pengeluaran</div><div class="value"><?= formatIDR($ex) ?></div></div>
    <div class="card stat"><div class="label">Saldo Bersih</div><div class="value"><?= formatIDR($bal) ?></div></div>
</div>

<!-- CHARTS SECTION -->
<div class="grid" style="grid-template-columns: repeat(auto-fit, minmax(340px, 1fr));">
    <div class="card">
        <h3>🍩 Distribusi Pengeluaran (Bulan Ini)</h3>
        <div style="max-height:300px; position:relative;">
            <canvas id="expensePie"></canvas>
        </div>
        <?php if(empty($pie_labels)): ?><p style="text-align:center; color:var(--muted); margin-top:1rem;">Belum ada data pengeluaran bulan ini.</p><?php endif; ?>
    </div>
    <div class="card">
        <h3>📈 Trend Pemasukan vs Pengeluaran (6 Bulan)</h3>
        <div style="max-height:300px; position:relative;">
            <canvas id="trendLine"></canvas>
        </div>
    </div>
</div>

<!-- Recent Transactions -->
<div class="card"><h3>📋 Transaksi Terakhir</h3><table>
    <thead><tr><th>Tanggal</th><th>Kategori</th><th>Deskripsi</th><th>Jumlah</th></tr></thead><tbody>
    <?php while($r=mysqli_fetch_assoc($qrec)): ?>
    <tr><td><?= e($r['date']) ?></td><td><?= e($r['cat']) ?></td><td><?= e($r['description']) ?></td>
    <td><?= formatIDR($r['amount']) ?></td></tr><?php endwhile; ?>
    </tbody></table></div>

<!-- Chart.js CDN & Script -->
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.7/dist/chart.umd.min.js"></script>
<script>
document.addEventListener('DOMContentLoaded', () => {
    // Pie Chart
    const ctxPie = document.getElementById('expensePie').getContext('2d');
    new Chart(ctxPie, {
        type: 'doughnut',
        data: {
            labels: <?= json_encode($pie_labels) ?>,
            datasets: [{
                data: <?= json_encode($pie_data) ?>,
                backgroundColor: <?= json_encode($pie_colors) ?>,
                borderWidth: 2,
                borderColor: '#ffffff'
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: { position: 'bottom', labels: { padding: 20 } },
                tooltip: { callbacks: { label: c => ` ${c.label}: Rp ${c.parsed.toLocaleString('id-ID')}` } }
            }
        }
    });

    // Line Chart
    const ctxLine = document.getElementById('trendLine').getContext('2d');
    new Chart(ctxLine, {
        type: 'line',
        data: {
            labels: <?= json_encode($line_labels) ?>,
            datasets: [
                { label: 'Pemasukan', data: <?= json_encode($line_income) ?>, borderColor: '#10b981', backgroundColor: 'rgba(16,185,129,0.1)', tension: 0.3, fill: true, pointRadius: 4 },
                { label: 'Pengeluaran', data: <?= json_encode($line_expense) ?>, borderColor: '#ef4444', backgroundColor: 'rgba(239,68,68,0.1)', tension: 0.3, fill: true, pointRadius: 4 }
            ]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: { position: 'bottom' },
                tooltip: { callbacks: { label: c => `${c.dataset.label}: Rp ${c.parsed.y.toLocaleString('id-ID')}` } }
            },
            scales: { y: { beginAtZero: true, ticks: { callback: v => 'Rp ' + v.toLocaleString('id-ID') } } }
        }
    });
});
</script>

<?php require_once 'includes/footer.php'; ?>