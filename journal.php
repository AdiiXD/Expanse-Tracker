<?php 
$pageTitle = 'Jurnal Umum'; 
require_once 'includes/header.php';

$uid = $_SESSION['user_id'];

// ==========================================
// HANDLE POST (Tambah & Update)
// ==========================================
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['add'])) {
        $c = clean($conn, $_POST['category_id']);
        $d = clean($conn, $_POST['date']);
        $desc = clean($conn, $_POST['description']);
        $a = clean($conn, $_POST['amount']);
        $t = clean($conn, $_POST['type']);
        mysqli_query($conn, "INSERT INTO transactions (user_id, category_id, date, description, amount, type) VALUES ('$uid', '$c', '$d', '$desc', '$a', '$t')");
    }
    if (isset($_POST['update'])) {
        $id = (int)$_POST['edit_id'];
        $c = clean($conn, $_POST['category_id']);
        $d = clean($conn, $_POST['date']);
        $desc = clean($conn, $_POST['description']);
        $a = clean($conn, $_POST['amount']);
        $t = clean($conn, $_POST['type']);
        mysqli_query($conn, "UPDATE transactions SET category_id='$c', date='$d', description='$desc', amount='$a', type='$t' WHERE id='$id' AND user_id='$uid'");
    }
    // Redirect dengan mempertahankan filter & halaman
    $qs = http_build_query([
        'start' => $_GET['start'] ?? '',
        'end' => $_GET['end'] ?? '',
        'search' => $_GET['search'] ?? '',
        'type' => $_GET['type'] ?? '',
        'page' => $_GET['page'] ?? 1
    ]);
    header("Location: journal.php?$qs");
    exit;
}

// ==========================================
// HANDLE GET (Hapus & Ambil Data Edit)
// ==========================================
if (isset($_GET['delete'])) {
    mysqli_query($conn, "DELETE FROM transactions WHERE id='" . (int)$_GET['delete'] . "' AND user_id='$uid'");
    header("Location: journal.php");
    exit;
}

$edit_data = null;
if (isset($_GET['edit'])) {
    $edit_id = (int)$_GET['edit'];
    $res = mysqli_query($conn, "SELECT * FROM transactions WHERE id='$edit_id' AND user_id='$uid'");
    $edit_data = mysqli_fetch_assoc($res);
    if (!$edit_data) {
        header("Location: journal.php");
        exit;
    }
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

// Hitung ringkasan & simpan ke array agar tidak perlu query ulang
$data_rows = [];
$total_income = 0; 
$total_expense = 0;
while ($r = mysqli_fetch_assoc($qt)) {
    $data_rows[] = $r;
    if ($r['type'] === 'income') $total_income += $r['amount'];
    else $total_expense += $r['amount'];
}
mysqli_free_result($qt);

$filter_qs = http_build_query(['start'=>$start, 'end'=>$end, 'search'=>$search, 'type'=>$type_filter]);
$qc = mysqli_query($conn, "SELECT * FROM categories ORDER BY type, name");
?>

<!-- ================= FORM EDIT ================= -->
<?php if ($edit_data): ?>
<div class="card" style="border: 2px solid var(--primary); margin-bottom: 1.5rem;">
    <h3><i class="ri-pencil-line"></i> Edit Transaksi</h3>
    <form method="POST" class="form-row">
        <input type="hidden" name="edit_id" value="<?= $edit_data['id'] ?>">
        <div class="form-group"><label>Tanggal</label><input type="date" name="date" value="<?= e($edit_data['date']) ?>" required></div>
        <div class="form-group"><label>Kategori</label>
            <select name="category_id" required>
                <?php mysqli_data_seek($qc, 0); while($c = mysqli_fetch_assoc($qc)): ?>
                    <option value="<?= $c['id'] ?>" <?= $c['id'] == $edit_data['category_id'] ? 'selected' : '' ?>><?= e($c['name']) ?></option>
                <?php endwhile; ?>
            </select>
        </div>
        <div class="form-group"><label>Deskripsi</label><input type="text" name="description" value="<?= e($edit_data['description']) ?>" required></div>
        <div class="form-group"><label>Jumlah</label><input type="number" name="amount" step="0.01" value="<?= $edit_data['amount'] ?>" required></div>
        <div class="form-group"><label>Tipe</label>
            <select name="type">
                <option value="income" <?= $edit_data['type'] == 'income' ? 'selected' : '' ?>>Pemasukan</option>
                <option value="expense" <?= $edit_data['type'] == 'expense' ? 'selected' : '' ?>>Pengeluaran</option>
            </select>
        </div>
        <div style="display:flex; gap:0.5rem; align-items:flex-end;">
            <button type="submit" name="update" class="btn-sm"><i class="ri-save-line"></i> Update</button>
            <a href="journal.php?<?= $filter_qs ?>" class="btn-secondary btn-sm"><i class="ri-close-line"></i> Batal</a>
        </div>
    </form>
</div>
<?php endif; ?>

<!-- ================= FORM FILTER ================= -->
<div class="card">
    <h3><i class="ri-filter-3-line"></i> Filter Transaksi</h3>
    <form method="GET" class="form-row">
        <div class="form-group"><label>Dari Tanggal</label><input type="date" name="start" value="<?= e($start) ?>"></div>
        <div class="form-group"><label>Sampai Tanggal</label><input type="date" name="end" value="<?= e($end) ?>"></div>
        <div class="form-group"><label>Cari</label><input type="text" name="search" placeholder="Deskripsi/kategori..." value="<?= e($search) ?>"></div>
        <div class="form-group"><label>Tipe</label>
            <select name="type">
                <option value="">Semua</option>
                <option value="income" <?= $type_filter === 'income' ? 'selected' : '' ?>>Pemasukan</option>
                <option value="expense" <?= $type_filter === 'expense' ? 'selected' : '' ?>>Pengeluaran</option>
            </select>
        </div>
         <div class="btn-group" style="display:flex; gap:0.5rem; margin-top:1rem;">
            <button type="submit" class="btn-sm btn-primary"><i class="ri-search-line"></i> Filter</button>
            <a href="journal.php" class="btn-sm btn-secondary"><i class="ri-refresh-line"></i> Reset</a>
            <a href="export.php?<?= $filter_qs ?>" class="btn-sm btn-success"><i class="ri-download-cloud-2-line"></i> Export CSV</a>
        </div>
    </form>
</div>

<!-- ================= RINGKASAN ================= -->
<div class="grid">
    <div class="card stat income"><div class="label">Total Masuk</div><div class="value"><?= formatIDR($total_income) ?></div></div>
    <div class="card stat expense"><div class="label">Total Keluar</div><div class="value"><?= formatIDR($total_expense) ?></div></div>
    <div class="card stat"><div class="label">Total Data</div><div class="value"><?= number_format($total, 0, ',', '.') ?> transaksi</div></div>
</div>

<!-- ================= TAMBAH TRANSAKSI ================= -->
<div class="card">
    <h3><i class="ri-add-circle-line"></i> Tambah Transaksi</h3>
    <form method="POST" class="form-row">
        <div class="form-group"><label>Tanggal</label><input type="date" name="date" value="<?= date('Y-m-d') ?>" required></div>
        <div class="form-group"><label>Kategori</label>
            <select name="category_id" required>
                <option value="">Pilih Kategori</option>
                <?php mysqli_data_seek($qc, 0); while($c = mysqli_fetch_assoc($qc)): ?>
                    <option value="<?= $c['id'] ?>"><?= e($c['name']) ?> (<?= $c['type'] == 'income' ? 'Masuk' : 'Keluar' ?>)</option>
                <?php endwhile; ?>
            </select>
        </div>
        <div class="form-group"><label>Deskripsi</label><input type="text" name="description" placeholder="Contoh: Beli makan siang" required></div>
        <div class="form-group"><label>Jumlah (Rp)</label><input type="number" name="amount" step="0.01" min="0" placeholder="0" required></div>
        <div class="form-group"><label>Tipe</label>
            <select name="type">
                <option value="income">Pemasukan</option>
                <option value="expense" selected>Pengeluaran</option>
            </select>
        </div>
        <button type="submit" name="add" class="btn-sm"><i class="ri-save-line"></i> Simpan</button>
    </form>
</div>

<!-- ================= TABEL DATA ================= -->
<div class="card">
    <h3><i class="ri-list-check-2"></i> Riwayat Jurnal</h3>
    <?php if ($total > 0): ?>
    <table>
        <thead>
            <tr>
                <th>Tanggal</th>
                <th>Tipe</th>
                <th>Kategori</th>
                <th>Deskripsi</th>
                <th>Jumlah</th>
                <th>Aksi</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($data_rows as $r): ?>
            <tr>
                <td><?= e($r['date']) ?></td>
                <td><span class="badge <?= $r['type'] ?>"><?= $r['type'] == 'income' ? '<i class="ri-arrow-right-up-line"></i> Masuk' : '<i class="ri-arrow-right-down-line"></i> Keluar' ?></span></td>
                <td><?= e($r['cat']) ?></td>
                <td><?= e($r['description']) ?></td>
                <td><?= formatIDR($r['amount']) ?></td>
                <td style="white-space:nowrap;">
                    <a href="?edit=<?= $r['id'] ?>&<?= $filter_qs ?>" class="btn-sm"><i class="ri-pencil-line"></i> Edit</a>
                    <a href="?delete=<?= $r['id'] ?>" class="btn-sm btn-danger" onclick="return confirm('Yakin hapus data ini?')"><i class="ri-delete-bin-line"></i> Hapus</a>
                </td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>

    <!-- ================= PAGINATION ================= -->
    <div class="pagination">
        <?php if ($page > 1): ?>
            <a href="?page=<?= $page - 1 ?>&<?= $filter_qs ?>" class="page-link"><i class="ri-arrow-left-s-line"></i></a>
        <?php endif; ?>
        <?php
        $dots = false;
        for ($i = 1; $i <= $total_pages; $i++):
            if ($i > 3 && $i < $total_pages - 2 && abs($page - $i) > 1) {
                if (!$dots) { echo '<span class="page-link dots">...</span>'; $dots = true; }
                continue;
            }
            $dots = false;
        ?>
            <a href="?page=<?= $i ?>&<?= $filter_qs ?>" class="page-link <?= $i == $page ? 'active' : '' ?>"><?= $i ?></a>
        <?php endfor; ?>
        <?php if ($page < $total_pages): ?>
            <a href="?page=<?= $page + 1 ?>&<?= $filter_qs ?>" class="page-link"><i class="ri-arrow-right-s-line"></i></a>
        <?php endif; ?>
    </div>
    <?php else: ?>
        <p style="text-align:center; padding:2rem; color:var(--muted);">Tidak ada data transaksi yang sesuai.</p>
    <?php endif; ?>
</div>

<?php require_once 'includes/footer.php'; ?>