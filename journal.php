<?php 
$pageTitle = 'Jurnal Umum'; 
require_once 'includes/header.php';

$uid = $_SESSION['user_id'];

// Handle tambah transaksi
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add'])) {
    $c = clean($conn, $_POST['category_id']);
    $d = clean($conn, $_POST['date']);
    $desc = clean($conn, $_POST['description']);
    $a = clean($conn, $_POST['amount']);
    $t = clean($conn, $_POST['type']);
    
    mysqli_query($conn, "INSERT INTO transactions (user_id, category_id, date, description, amount, type) 
                         VALUES ('$uid', '$c', '$d', '$desc', '$a', '$t')");
    redirect('journal.php');
}

// Handle hapus transaksi
if (isset($_GET['delete'])) {
    mysqli_query($conn, "DELETE FROM transactions WHERE id='" . clean($conn, $_GET['delete']) . "' AND user_id='$uid'");
    redirect('journal.php');
}

// Filter parameters
$start = isset($_GET['start']) && $_GET['start'] !== '' ? clean($conn, $_GET['start']) : date('Y-m-01');
$end = isset($_GET['end']) && $_GET['end'] !== '' ? clean($conn, $_GET['end']) : date('Y-m-t');
$search = isset($_GET['search']) ? clean($conn, $_GET['search']) : '';
$type_filter = isset($_GET['type']) && $_GET['type'] !== '' ? clean($conn, $_GET['type']) : '';

// Build query dengan filter
$sql = "SELECT t.*, c.name AS cat 
        FROM transactions t 
        JOIN categories c ON t.category_id = c.id 
        WHERE t.user_id = '$uid'";

if ($start && $end) {
    $sql .= " AND t.date BETWEEN '$start' AND '$end'";
}
if ($search) {
    $sql .= " AND (t.description LIKE '%$search%' OR c.name LIKE '%$search%')";
}
if ($type_filter) {
    $sql .= " AND t.type = '$type_filter'";
}

$sql .= " ORDER BY t.date DESC";
$qt = mysqli_query($conn, $sql);

// Ambil kategori untuk form
$qc = mysqli_query($conn, "SELECT * FROM categories ORDER BY type, name");

// Hitung total dari hasil filter
$total_income = 0;
$total_expense = 0;
mysqli_data_seek($qt, 0);
while ($r = mysqli_fetch_assoc($qt)) {
    if ($r['type'] === 'income') {
        $total_income += $r['amount'];
    } else {
        $total_expense += $r['amount'];
    }
}
mysqli_data_seek($qt, 0);
?>

<!-- Filter Section -->
<div class="card">
    <h3>🔍 Filter Transaksi</h3>
    <form method="GET" class="form-row">
        <div class="form-group">
            <label>Dari Tanggal</label>
            <input type="date" name="start" value="<?= e($start) ?>">
        </div>
        <div class="form-group">
            <label>Sampai Tanggal</label>
            <input type="date" name="end" value="<?= e($end) ?>">
        </div>
        <div class="form-group">
            <label>Cari</label>
            <input type="text" name="search" placeholder="Deskripsi/kategori..." value="<?= e($search) ?>">
        </div>
        <div class="form-group">
            <label>Tipe</label>
            <select name="type">
                <option value="">Semua</option>
                <option value="income" <?= $type_filter === 'income' ? 'selected' : '' ?>>Pemasukan</option>
                <option value="expense" <?= $type_filter === 'expense' ? 'selected' : '' ?>>Pengeluaran</option>
            </select>
        </div>
        <div style="display: flex; gap: 0.5rem; align-items: flex-end;">
            <button type="submit">Filter</button>
            <a href="journal.php" class="btn-sm" style="background: #64748b; color: white; padding: 0.65rem 1rem; border-radius: var(--radius); text-decoration: none; height: fit-content;">Reset</a>
            <a href="export.php?start=<?= e($start) ?>&end=<?= e($end) ?>&search=<?= urlencode($search) ?>&type=<?= e($type_filter) ?>" 
               class="btn-sm" style="background: var(--success); color: white; padding: 0.65rem 1rem; border-radius: var(--radius); text-decoration: none; height: fit-content;">📥 Export CSV</a>
        </div>
    </form>
</div>

<!-- Ringkasan Filter -->
<div class="grid">
    <div class="card stat income">
        <div class="label">Total Pemasukan (Filter)</div>
        <div class="value format-currency" data-value="<?= $total_income ?>"></div>
    </div>
    <div class="card stat expense">
        <div class="label">Total Pengeluaran (Filter)</div>
        <div class="value format-currency" data-value="<?= $total_expense ?>"></div>
    </div>
    <div class="card stat">
        <div class="label">Saldo Bersih (Filter)</div>
        <div class="value format-currency" data-value="<?= $total_income - $total_expense ?>"></div>
    </div>
</div>

<!-- Form Tambah Transaksi -->
<div class="card">
    <h3>➕ Tambah Transaksi</h3>
    <form method="POST" class="form-row">
        <div class="form-group">
            <label>Tanggal</label>
            <input type="date" name="date" value="<?= date('Y-m-d') ?>" required>
        </div>
        <div class="form-group">
            <label>Kategori</label>
            <select name="category_id" required>
                <option value="">Pilih Kategori</option>
                <?php 
                mysqli_data_seek($qc, 0);
                while ($c = mysqli_fetch_assoc($qc)): 
                ?>
                    <option value="<?= $c['id'] ?>"><?= e($c['name']) ?> (<?= $c['type'] === 'income' ? 'Masuk' : 'Keluar' ?>)</option>
                <?php endwhile; ?>
            </select>
        </div>
        <div class="form-group">
            <label>Deskripsi</label>
            <input type="text" name="description" placeholder="Contoh: Beli makan siang" required>
        </div>
        <div class="form-group">
            <label>Jumlah (Rp)</label>
            <input type="number" name="amount" step="0.01" min="0" placeholder="0" required>
        </div>
        <div class="form-group">
            <label>Tipe</label>
            <select name="type">
                <option value="income">Pemasukan</option>
                <option value="expense" selected>Pengeluaran</option>
            </select>
        </div>
        <button type="submit" name="add">💾 Simpan</button>
    </form>
</div>

<!-- Tabel Transaksi -->
<div class="card">
    <h3>📋 Riwayat Jurnal (<?= mysqli_num_rows($qt) ?> data)</h3>
    <?php if (mysqli_num_rows($qt) > 0): ?>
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
            <?php while ($r = mysqli_fetch_assoc($qt)): ?>
            <tr>
                <td><?= e($r['date']) ?></td>
                <td><span class="badge <?= $r['type'] ?>"><?= $r['type'] === 'income' ? 'Masuk' : 'Keluar' ?></span></td>
                <td><?= e($r['cat']) ?></td>
                <td><?= e($r['description']) ?></td>
                <td class="format-currency" data-value="<?= $r['amount'] ?>"></td>
                <td>
                    <a href="?delete=<?= $r['id'] ?>" class="btn-sm btn-danger btn-delete" 
                       onclick="return confirm('Yakin hapus transaksi ini?')">🗑️ Hapus</a>
                </td>
            </tr>
            <?php endwhile; ?>
        </tbody>
    </table>
    <?php else: ?>
    <p style="text-align: center; padding: 2rem; color: var(--muted);">
        Tidak ada transaksi yang sesuai dengan filter.
    </p>
    <?php endif; ?>
</div>

<?php require_once 'includes/footer.php'; ?>