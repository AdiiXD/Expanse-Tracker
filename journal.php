<?php $pageTitle='Jurnal Umum'; require_once 'includes/header.php';
$uid = $_SESSION['user_id'];
if ($_SERVER['REQUEST_METHOD']==='POST' && isset($_POST['add'])) {
    $c=clean($conn,$_POST['category_id']); $d=clean($conn,$_POST['date']); $desc=clean($conn,$_POST['description']);
    $a=clean($conn,$_POST['amount']); $t=clean($conn,$_POST['type']);
    mysqli_query($conn, "INSERT INTO transactions (user_id,category_id,date,description,amount,type) VALUES ('$uid','$c','$d','$desc','$a','$t')");
    redirect('journal.php');
}
if (isset($_GET['delete'])) { mysqli_query($conn, "DELETE FROM transactions WHERE id='".clean($conn,$_GET['delete'])."' AND user_id='$uid'"); redirect('journal.php'); }
$qc = mysqli_query($conn, "SELECT * FROM categories");
$qt = mysqli_query($conn, "SELECT t.*, c.name cat FROM transactions t JOIN categories c ON t.category_id=c.id WHERE t.user_id='$uid' ORDER BY t.date DESC");
?>
<div class="card"><h3>Tambah Transaksi</h3>
<form method="POST" class="form-row">
    <div class="form-group"><label>Tanggal</label><input type="date" name="date" required></div>
    <div class="form-group"><label>Kategori</label><select name="category_id" required><option value="">Pilih</option>
    <?php while($c=mysqli_fetch_assoc($qc)): ?><option value="<?= $c['id'] ?>"><?= e($c['name']) ?></option><?php endwhile; ?></select></div>
    <div class="form-group"><label>Deskripsi</label><input type="text" name="description" required></div>
    <div class="form-group"><label>Jumlah</label><input type="number" name="amount" step="0.01" required></div>
    <div class="form-group"><label>Tipe</label><select name="type"><option value="income">Pemasukan</option><option value="expense">Pengeluaran</option></select></div>
    <button type="submit" name="add">Simpan</button>
</form></div>
<div class="card"><h3>Riwayat Jurnal</h3><table>
    <thead><tr><th>Tanggal</th><th>Tipe</th><th>Kategori</th><th>Deskripsi</th><th>Jumlah</th><th>Aksi</th></tr></thead><tbody>
    <?php while($r=mysqli_fetch_assoc($qt)): ?>
    <tr><td><?= e($r['date']) ?></td><td><span class="badge <?= $r['type'] ?>"><?= $r['type']=='income'?'Masuk':'Keluar' ?></span></td>
    <td><?= e($r['cat']) ?></td><td><?= e($r['description']) ?></td><td class="format-currency" data-value="<?= $r['amount'] ?>"></td>
    <td><a href="?delete=<?= $r['id'] ?>" class="btn-sm btn-danger btn-delete">Hapus</a></td></tr><?php endwhile; ?>
    </tbody></table></div>
<?php require_once 'includes/footer.php'; ?>