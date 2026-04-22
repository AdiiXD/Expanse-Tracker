<?php $pageTitle='Dashboard'; require_once 'includes/header.php';
$uid = $_SESSION['user_id']; $m = date('Y-m');
$qin = mysqli_query($conn, "SELECT COALESCE(SUM(amount),0) t FROM transactions WHERE user_id='$uid' AND type='income' AND DATE_FORMAT(date,'%Y-%m')='$m'");
$qex = mysqli_query($conn, "SELECT COALESCE(SUM(amount),0) t FROM transactions WHERE user_id='$uid' AND type='expense' AND DATE_FORMAT(date,'%Y-%m')='$m'");
$in = mysqli_fetch_assoc($qin)['t']; $ex = mysqli_fetch_assoc($qex)['t']; $bal = $in-$ex;
$qrec = mysqli_query($conn, "SELECT t.date, t.description, t.amount, t.type, c.name cat FROM transactions t JOIN categories c ON t.category_id=c.id WHERE t.user_id='$uid' ORDER BY t.date DESC LIMIT 5");
?>
<div class="grid">
    <div class="card stat income">
        <div class="label">Pemasukan</div>
        <div class="value"><?= formatIDR($in) ?></div>
    </div>
    <div class="card stat expense">
        <div class="label">Pengeluaran</div>
        <div class="value"><?= formatIDR($ex) ?></div>
    </div>
    <div class="card stat">
        <div class="label">Saldo Bersih</div>
        <div class="value"><?= formatIDR($bal) ?></div>
    </div>
</div>
<div class="card"><h3>Transaksi Terakhir</h3><table>
    <thead><tr><th>Tanggal</th><th>Kategori</th><th>Deskripsi</th><th>Jumlah</th></tr></thead><tbody>
    <?php while($r=mysqli_fetch_assoc($qrec)): ?>
    <tr><td><?= e($r['date']) ?></td><td><?= e($r['cat']) ?></td><td><?= e($r['description']) ?></td>
    <td class="format-currency" data-value="<?= $r['amount'] ?>"></td></tr><?php endwhile; ?>
    </tbody></table></div>
<?php require_once 'includes/footer.php'; ?>