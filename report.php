<?php $pageTitle='Laporan'; require_once 'includes/header.php';
$uid = $_SESSION['user_id'];
$start = $_GET['start'] ?? date('Y-m-01'); $end = $_GET['end'] ?? date('Y-m-t');
if (isset($_GET['filter'])) { $start=clean($conn,$_GET['start']); $end=clean($conn,$_GET['end']); }
$qs = mysqli_query($conn, "SELECT SUM(CASE WHEN type='income' THEN amount ELSE 0 END) tin, SUM(CASE WHEN type='expense' THEN amount ELSE 0 END) tex, COUNT(*) cnt FROM transactions WHERE user_id='$uid' AND date BETWEEN '$start' AND '$end'");
$s = mysqli_fetch_assoc($qs);
$qd = mysqli_query($conn, "SELECT c.name, t.type, SUM(t.amount) total FROM transactions t JOIN categories c ON t.category_id=c.id WHERE t.user_id='$uid' AND date BETWEEN '$start' AND '$end' GROUP BY t.type, t.category_id ORDER BY total DESC");
?>
<div class="card"><h3>Filter Periode</h3>
<form method="GET" class="form-row">
    <div class="form-group"><label>Dari</label><input type="date" name="start" value="<?= e($start) ?>"></div>
    <div class="form-group"><label>Sampai</label><input type="date" name="end" value="<?= e($end) ?>"></div>
    <button type="submit" name="filter">Tampilkan</button>
</form></div>
<div class="grid">
    <div class="card stat income"><div class="label">Total Masuk</div><div class="value format-currency" data-value="<?= $s['tin'] ?>"></div></div>
    <div class="card stat expense"><div class="label">Total Keluar</div><div class="value format-currency" data-value="<?= $s['tex'] ?>"></div></div>
    <div class="card stat"><div class="label">Transaksi</div><div class="value"><?= $s['cnt'] ?></div></div>
</div>
<div class="card"><h3>Ringkasan per Kategori</h3><table>
    <thead><tr><th>Kategori</th><th>Tipe</th><th>Total</th></tr></thead><tbody>
    <?php while($r=mysqli_fetch_assoc($qd)): ?>
    <tr><td><?= e($r['name']) ?></td><td><span class="badge <?= $r['type'] ?>"><?= $r['type']=='income'?'Masuk':'Keluar' ?></span></td>
    <td class="format-currency" data-value="<?= $r['total'] ?>"></td></tr><?php endwhile; ?>
    </tbody></table></div>
<?php require_once 'includes/footer.php'; ?>