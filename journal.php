<?php 
$pageTitle = 'Jurnal Umum'; 
require_once 'includes/header.php';

$uid = $_SESSION['user_id'];

// ==========================================
// HANDLE POST (Tambah & Update)
// ==========================================
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Tambah
    if (isset($_POST['add'])) {
        $c = clean($conn, $_POST['category_id']);
        $d = clean($conn, $_POST['date']);
        $desc = clean($conn, $_POST['description']);
        $a = clean($conn, $_POST['amount']);
        $t = clean($conn, $_POST['type']);
        mysqli_query($conn, "INSERT INTO transactions (user_id, category_id, date, description, amount, type) VALUES ('$uid', '$c', '$d', '$desc', '$a', '$t')");
    }
    // Update
    if (isset($_POST['update'])) {
        $id = (int)$_POST['edit_id'];
        $c = clean($conn, $_POST['category_id']);
        $d = clean($conn, $_POST['date']);
        $desc = clean($conn, $_POST['description']);
        $a = clean($conn, $_POST['amount']);
        $t = clean($conn, $_POST['type']);
        mysqli_query($conn, "UPDATE transactions SET category_id='$c', date='$d', description='$desc', amount='$a', type='$t' WHERE id='$id' AND user_id='$uid'");
    }
    // Redirect agar filter & page tetap terjaga
    $qs = http_build_query(['start'=>$start, 'end'=>$end, 'search'=>$search, 'type'=>$type_filter, 'page'=>$page ?? 1]);
    redirect('journal.php?' . $qs);
}

// ==========================================
// HANDLE GET (Hapus & Ambil Data Edit)
// ==========================================
if (isset($_GET['delete'])) {
    mysqli_query($conn, "DELETE FROM transactions WHERE id='".(int)$_GET['delete']."' AND user_id='$uid'");
    redirect('journal.php');
}

$edit_data = null;
if (isset($_GET['edit'])) {
    $edit_id = (int)$_GET['edit'];
    $res = mysqli_query($conn, "SELECT * FROM transactions WHERE id='$edit_id' AND user_id='$uid'");
    $edit_data = mysqli_fetch_assoc($res);
    if (!$edit_data) redirect('journal.php');
}

// ==========================================
// FILTER & PAGINATION
// ==========================================
$per_page = 10;
$page = isset($_GET['page']) ? max(1, (int)$_GET['page']) : 1;
$offset = ($page - 1) * $per_page;

$start = isset($_GET['start']) && $_GET['start'] !== '' ? clean($conn, $_GET['start']) : date('Y-m-01');
$end   = isset($_GET['end'])   && $_GET['end']   !== '' ? clean($conn, $_GET['end'])   : date('Y-m-t');
$search = isset($_GET['search']) ? clean($conn, $_GET['search']) : '';
$type_filter = isset($_GET['type']) && $_GET['type'] !== '' ? clean($conn, $_GET['type']) : '';

$where = "WHERE t.user_id = '$uid'";
if ($start && $end) $where .= " AND t.date BETWEEN '$start' AND '$end'";
if ($search)        $where .= " AND (t.description LIKE '%$search%' OR c.name LIKE '%$search%')";
if ($type_filter)   $where .= " AND t.type = '$type_filter'";

// Hitung total data
$count_sql = "SELECT COUNT(*) as total FROM transactions t JOIN categories c ON t.category_id = c.id $where";
$total = mysqli_fetch_assoc(mysqli_query($conn, $count_sql))['total'];
$total_pages = ceil($total / $per_page);

// Ambil data paginated
$sql = "SELECT t.*, c.name AS cat FROM transactions t JOIN categories c ON t.category_id = c.id $where ORDER BY t.date DESC LIMIT $per_page OFFSET $offset";
$qt = mysqli_query($conn, $sql);

// Hitung ringkasan (dari query paginated)
$total_income = 0; $total_expense = 0;
while ($r = mysqli_fetch_assoc($qt)) {
    if ($r['type'] === 'income') $total_income += $r['amount'];
    else $total_expense += $r['amount'];
}
mysqli_data_seek($qt, 0); // Reset pointer

// Simpan parameter filter untuk URL
$filter_qs = http_build_query(['start'=>$start, 'end'=>$end, 'search'=>$search, 'type'=>$type_filter]);

// Ambil kategori
$qc = mysqli_query($conn, "SELECT * FROM categories ORDER BY type, name");
?>

<!-- FORM EDIT (Muncul hanya saat ?edit=id) -->
<?php if ($edit_data): ?>
<div class="card" style="border: 2px solid var(--primary); margin-bottom: 1rem;">
    <h3>✏️ Edit Transaksi</h3>
    <form method="POST" class="form-row">
        <input type="hidden" name="edit_id" value="<?= $edit_data['id'] ?>">
        <div class="form-group"><label>Tanggal</label><input type="date" name="date" value="<?= e($edit_data['date']) ?>" required></div>
        <div class="form-group"><label>Kategori</label>
            <select name="category_id" required>
                <?php mysqli_data_seek($qc, 0); while($c=mysqli_fetch_assoc($qc)): ?>
                    <option value="<?= $c['id'] ?>" <?= $c['id']==$edit_data['category_id']?'selected':'' ?>><?= e($c['name']) ?></option>
                <?php endwhile; ?>
            </select>
        </div>
        <div class="form-group"><label>Deskripsi</label><input type="text" name="description" value="<?= e($edit_data['description']) ?>" required></div>
        <div class="form-group"><label>Jumlah</label><input type="number" name="amount" step="0.01" value="<?= $edit_data['amount'] ?>" required></div>
        <div class="form-group"><label>Tipe</label>
            <select name="type">
                <option value="income" <?= $edit_data['type']=='income'?'selected':'' ?>>Pemasukan</option>
                <option value="expense" <?= $edit_data['type']=='expense'?'selected':'' ?>>Pengeluaran</option>
            </select>
        </div>
        <button type="submit" name="update">💾 Update</button>
        <a href="journal.php?<?= $filter_qs ?>" class="btn-sm" style="background:#64748b;color:#fff;padding:0.65rem 1rem;border-radius:var(--radius);text-decoration:none;height:fit-content;">❌ Batal</a>
    </form>
</div>
<?php endif; ?>

<!-- FILTER -->
<div class="card">
    <h3>🔍 Filter Transaksi</h3>
    <form method="GET" class="form-row">
        <div class="form-group"><label>Dari Tanggal</label><input type="date" name="start" value="<?= e($start) ?>"></div>
        <div class="form-group"><label>Sampai Tanggal</label><input type="date" name="end" value="<?= e($end) ?>"></div>
        <div class="form-group"><label>Cari</label><input type="text" name="search" placeholder="Deskripsi/kategori..." value="<?= e($search) ?>"></div>
        <div class="form-group"><label>Tipe</label>
            <select name="type">
                <option value="">Semua</option>
                <option value="income" <?= $type_filter==='income'?'selected':'' ?>>Pemasukan</option>
                <option value="expense" <?= $type_filter==='expense'?'selected':'' ?>>Pengeluaran</option>
            </select>
        </div>
        <div style="display:flex;gap:0.5rem;align-items:flex-end;">
            <button type="submit">Filter</button>
            <a href="journal.php" class="btn-sm" style="background:#64748b;color:#fff;padding:0.65rem 1rem;border-radius:var(--radius);text-decoration:none;height:fit-content;">Reset</a>
            <a href="export.php?<?= $filter_qs ?>" class="btn-sm" style="background:var(--success);color:#fff;padding:0.65rem 1rem;border-radius:var(--radius);text-decoration:none;height:fit-content;">📥 Export CSV</a>
        </div>
    </form>
</div>

<!-- RINGKASAN -->
<div class="grid">
    <div class="card stat income"><div class="label">Total Masuk (Halaman Ini)</div><div class="value"><?= formatIDR($total_income) ?></div></div>
    <div class="card stat expense"><div class="label">Total Keluar (Halaman Ini)</div><div class="value"><?= formatIDR($total_expense) ?></div></div>
    <div class="card stat"><div class="label">Total Data</div><div class="value"><?= number_format($total,0,',','.') ?> transaksi</div></div>
</div>

<!-- TAMBAH TRANSAKSI -->
<div class="card">
    <h3>➕ Tambah Transaksi Baru</h3>
    <form method="POST" class="form-row">
        <div class="form-group"><label>Tanggal</label><input type="date" name="date" value="<?= date('Y-m-d') ?>" required></div>
        <div class="form-group"><label>Kategori</label>
            <select name="category_id" required>
                <option value="">Pilih Kategori</option>
                <?php mysqli_data_seek($qc, 0); while($c=mysqli_fetch_assoc($qc)): ?>
                    <option value="<?= $c['id'] ?>"><?= e($c['name']) ?> (<?= $c['type']=='income'?'Masuk':'Keluar' ?>)</option>
                <?php endwhile; ?>
            </select>
        </div>
        <div class="form-group"><label>Deskripsi</label><input type="text" name="description" placeholder="Contoh: Beli makan siang" required></div>
        <div class="form-group"><label>Jumlah (Rp)</label><input type="number" name="amount" step="0.01" min="0" placeholder="0" required></div>
        <div class="form-group"><label>Tipe</label>
            <select name="type"><option value="income">Pemasukan</option><option value="expense" selected>Pengeluaran</option></select>
        </div>
        <button type="submit" name="add">💾 Simpan</button>
    </form>
</div>

<!-- TABEL -->
<div class="card">
    <h3>📋 Riwayat Jurnal</h3>
    <?php if (mysqli_num_rows($qt) > 0): ?>
    <table>
        <thead><tr><th>Tanggal</th><th>Tipe</th><th>Kategori</th><th>Deskripsi</th><th>Jumlah</th><th>Aksi</th></tr></thead>
        <tbody>
            <?php while($r=mysqli_fetch_assoc($qt)): ?>
            <tr>
                <td><?= e($r['date']) ?></td>
                <td><span class="badge <?= $r['type'] ?>"><?= $r['type']=='income'?'Masuk':'Keluar' ?></span></td>
                <td><?= e($r['cat']) ?></td>
                <td><?= e($r['description']) ?></td>
                <td><?= formatIDR($r['amount']) ?></td>
                <td style="white-space:nowrap;">
                    <a href="?edit=<?= $r['id'] ?>&<?= $filter_qs ?>" class="btn-sm" style="background:#3b82f6;color:#fff;padding:0.4rem 0.8rem;border-radius:var(--radius);text-decoration:none;">✏️ Edit</a>
                    <a href="?delete=<?= $r['id'] ?>" class="btn-sm btn-danger btn-delete" style="margin-left:0.3rem;">🗑️ Hapus</a>
                </td>
            </tr>
            <?php endwhile; ?>
        </tbody>
    </table>

    <!-- PAGINATION -->
    <div class="pagination" style="margin-top:1rem;display:flex;justify-content:center;gap:0.4rem;flex-wrap:wrap;">
        <?php if($page > 1): ?>
            <a href="?page=<?= $page-1 ?>&<?= $filter_qs ?>" class="page-link">«</a>
        <?php endif; ?>
        
        <?php for($i=1; $i<=$total_pages; $i++): 
            if($i>3 && $i<$total_pages-2 && abs($page-$i)>1) { if(!isset($dots)) { echo '<span class="page-link dots">...</span>'; $dots=true; } continue; } $dots=false;
        ?>
            <a href="?page=<?= $i ?>&<?= $filter_qs ?>" class="page-link <?= $i==$page?'active':'' ?>"><?= $i ?></a>
        <?php endfor; ?>

        <?php if($page < $total_pages): ?>
            <a href="?page=<?= $page+1 ?>&<?= $filter_qs ?>" class="page-link">»</a>
        <?php endif; ?>
    </div>
    <?php else: ?>
    <p style="text-align:center;padding:2rem;color:var(--muted);">Tidak ada data.</p>
    <?php endif; ?>
</div>

<!-- CSS TAMBAHAN UNTUK PAGINATION -->
<style>
.page-link { padding:0.5rem 0.8rem; border:1px solid var(--border); border-radius:var(--radius); text-decoration:none; color:var(--text); font-weight:500; }
.page-link:hover { background:#eff6ff; border-color:var(--primary); }
.page-link.active { background:var(--primary); color:#fff; border-color:var(--primary); }
.page-link.dots { border:none; cursor:default; pointer-events:none; }
</style>

<?php require_once 'includes/footer.php'; ?>