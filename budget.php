<?php $pageTitle='Budgeting'; require_once 'includes/header.php';
$uid = $_SESSION['user_id']; $m = date('Y-m');
if ($_SERVER['REQUEST_METHOD']==='POST' && isset($_POST['set_budget'])) {
    $c=clean($conn,$_POST['category_id']); $l=clean($conn,$_POST['limit_amount']);
    mysqli_query($conn, "INSERT INTO budgets (user_id,category_id,month_year,limit_amount) VALUES ('$uid','$c','$m','$l')");
    redirect('budget.php');
}
if (isset($_GET['delete_budget'])) { mysqli_query($conn, "DELETE FROM budgets WHERE id='".clean($conn,$_GET['delete_budget'])."' AND user_id='$uid'"); redirect('budget.php'); }
$qb = mysqli_query($conn, "SELECT b.id, c.name cat, b.limit_amount, COALESCE(SUM(t.amount),0) spent FROM budgets b JOIN categories c ON b.category_id=c.id LEFT JOIN transactions t ON b.category_id=t.category_id AND t.user_id=b.user_id AND DATE_FORMAT(t.date,'%Y-%m')=b.month_year WHERE b.user_id='$uid' AND b.month_year='$m' GROUP BY b.id");
$qc = mysqli_query($conn, "SELECT * FROM categories WHERE type='expense'");
?>
<div class="card"><h3>Atur Budget <?= date('F Y') ?></h3>
<form method="POST" class="form-row">
    <div class="form-group"><label>Kategori</label><select name="category_id" required><option value="">Pilih</option>
    <?php while($c=mysqli_fetch_assoc($qc)): ?><option value="<?= $c['id'] ?>"><?= e($c['name']) ?></option><?php endwhile; ?></select></div>
    <div class="form-group"><label>Batas (Rp)</label><input type="number" name="limit_amount" step="0.01" required></div>
    <button type="submit" name="set_budget">Tambah</button>
</form></div>
<div class="card"><h3>Status Realisasi</h3><table>
    <thead><tr><th>Kategori</th><th>Batas</th><th>Terpakai</th><th>Sisa</th><th>Progress</th><th>Aksi</th></tr></thead><tbody>
    <?php while($b=mysqli_fetch_assoc($qb)):
        $pct = $b['limit_amount']>0 ? min(($b['spent']/$b['limit_amount'])*100, 100) : 0;
        $diff = $b['limit_amount'] - $b['spent'];
        $cls = $pct<70 ? '' : ($pct<90 ? 'warn' : 'crit');
    ?>
    <tr><td><?= e($b['cat']) ?></td><td class="format-currency" data-value="<?= $b['limit_amount'] ?>"></td>
    <td class="format-currency" data-value="<?= $b['spent'] ?>"></td>
    <td style="color:<?= $diff>=0?'var(--success)':'var(--danger)' ?>"><?= number_format($diff,0,',','.') ?></td>
    <td><div class="progress-bar"><div class="progress-fill <?= $cls ?>" style="width:<?= $pct ?>%"></div></div></td>
    <td><a href="?delete_budget=<?= $b['id'] ?>" class="btn-sm btn-danger btn-delete">Hapus</a></td></tr><?php endwhile; ?>
    </tbody></table></div>
<?php require_once 'includes/footer.php'; ?>