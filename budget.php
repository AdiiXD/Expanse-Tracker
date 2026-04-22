<?php 
$pageTitle = 'Budgeting & Tabungan'; 
require_once 'includes/header.php';

$uid = $_SESSION['user_id']; 
$m = date('Y-m');

// ==========================================
// HANDLE BUDGET (Existing Feature)
// ==========================================
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['set_budget'])) {
    $c = clean($conn, $_POST['category_id']);
    $l = clean($conn, $_POST['limit_amount']);
    mysqli_query($conn, "INSERT INTO budgets (user_id, category_id, month_year, limit_amount) 
                         VALUES ('$uid', '$c', '$m', '$l') 
                         ON DUPLICATE KEY UPDATE limit_amount='$l'");
    header("Location: budget.php");
    exit;
}

if (isset($_GET['delete_budget'])) {
    mysqli_query($conn, "DELETE FROM budgets WHERE id='" . (int)$_GET['delete_budget'] . "' AND user_id='$uid'");
    header("Location: budget.php");
    exit;
}

// ==========================================
// HANDLE SAVINGS GOALS
// ==========================================
// Tambah Goal Baru
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_goal'])) {
    $name = clean($conn, $_POST['goal_name']);
    $target = clean($conn, $_POST['target_amount']);
    $deadline = clean($conn, $_POST['deadline']);
    $desc = clean($conn, $_POST['description']);
    
    // Upload Gambar
    $image_name = '';
    if (isset($_FILES['goal_image']) && $_FILES['goal_image']['error'] === 0) {
        $allowed = ['jpg', 'jpeg', 'png', 'gif'];
        $filename = $_FILES['goal_image']['name'];
        $ext = strtolower(pathinfo($filename, PATHINFO_EXTENSION));
        
        if (in_array($ext, $allowed)) {
            $new_name = uniqid('goal_', true) . '.' . $ext;
            $upload_path = 'uploads/goals/' . $new_name;
            
            if (!file_exists('uploads/goals')) {
                mkdir('uploads/goals', 0777, true);
            }
            
            if (move_uploaded_file($_FILES['goal_image']['tmp_name'], $upload_path)) {
                $image_name = $upload_path;
            }
        }
    }
    
    mysqli_query($conn, "INSERT INTO savings_goals (user_id, name, target_amount, deadline, image, description) 
                         VALUES ('$uid', '$name', '$target', '$deadline', '$image_name', '$desc')");
    header("Location: budget.php");
    exit;
}

// Update Saldo Tabungan
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_savings'])) {
    $goal_id = (int)$_POST['goal_id'];
    $amount = clean($conn, $_POST['savings_amount']);
    $type = clean($conn, $_POST['transaction_type']);
    $desc = clean($conn, $_POST['transaction_desc']);
    
    mysqli_query($conn, "INSERT INTO savings_transactions (goal_id, amount, type, description) 
                         VALUES ('$goal_id', '$amount', '$type', '$desc')");
    
    // Update current amount
    $total_deposits = mysqli_fetch_assoc(mysqli_query($conn, 
        "SELECT COALESCE(SUM(CASE WHEN type='deposit' THEN amount ELSE -amount END), 0) as total 
         FROM savings_transactions WHERE goal_id='$goal_id'"))['total'];
    
    mysqli_query($conn, "UPDATE savings_goals SET current_amount='$total_deposits' WHERE id='$goal_id'");
    
    header("Location: budget.php");
    exit;
}

// Hapus Goal
if (isset($_GET['delete_goal'])) {
    $goal_id = (int)$_GET['delete_goal'];
    $img = mysqli_fetch_assoc(mysqli_query($conn, "SELECT image FROM savings_goals WHERE id='$goal_id' AND user_id='$uid'"));
    if ($img && $img['image'] && file_exists($img['image'])) {
        unlink($img['image']);
    }
    mysqli_query($conn, "DELETE FROM savings_goals WHERE id='$goal_id' AND user_id='$uid'");
    header("Location: budget.php");
    exit;
}

// ==========================================
// AMBIL DATA BUDGET
// ==========================================
$qb = mysqli_query($conn, "
    SELECT b.id, c.name cat, b.limit_amount, 
           COALESCE(SUM(t.amount), 0) spent 
    FROM budgets b 
    JOIN categories c ON b.category_id = c.id 
    LEFT JOIN transactions t ON b.category_id = t.category_id 
        AND t.user_id = b.user_id 
        AND DATE_FORMAT(t.date, '%Y-%m') = b.month_year 
    WHERE b.user_id='$uid' AND b.month_year='$m' 
    GROUP BY b.id 
    ORDER BY c.name
");

$qc = mysqli_query($conn, "SELECT * FROM categories WHERE type='expense' ORDER BY name");

// ==========================================
// AMBIL DATA SAVINGS GOALS
// ==========================================
$qg = mysqli_query($conn, "SELECT * FROM savings_goals WHERE user_id='$uid' ORDER BY created_at DESC");

// Hitung total tabungan
$total_savings = mysqli_fetch_assoc(mysqli_query($conn, 
    "SELECT COALESCE(SUM(current_amount), 0) as total FROM savings_goals WHERE user_id='$uid'"))['total'];

// Hitung total target
$total_target = mysqli_fetch_assoc(mysqli_query($conn, 
    "SELECT COALESCE(SUM(target_amount), 0) as total FROM savings_goals WHERE user_id='$uid'"))['total'];
?>

<!-- ==================== TABS NAVIGATION ==================== -->
<div class="card" style="padding: 0; overflow: hidden;">
    <div style="display: flex; border-bottom: 1px solid var(--border);">
        <button onclick="switchTab('budget')" id="tab-budget" class="tab-btn active" style="flex: 1; padding: 1rem; background: var(--primary-light); color: var(--primary); border: none; cursor: pointer; font-weight: 600; transition: 0.2s;">
            <i class="ri-pie-chart-2-line"></i> Budget Bulanan
        </button>
        <button onclick="switchTab('savings')" id="tab-savings" class="tab-btn" style="flex: 1; padding: 1rem; background: var(--surface); color: var(--text-secondary); border: none; cursor: pointer; font-weight: 600; transition: 0.2s;">
            <i class="ri-piggy-bank-line"></i> Tabungan & Goals
        </button>
    </div>
</div>

<!-- ==================== TAB: BUDGET ==================== -->
<div id="content-budget" class="tab-content">
    <!-- Form Budget -->
    <div class="card">
        <h3><i class="ri-add-circle-line"></i> Atur Budget <?= date('F Y') ?></h3>
        <form method="POST" class="form-row">
            <div class="form-group">
                <label>Kategori</label>
                <select name="category_id" required>
                    <option value="">Pilih Kategori</option>
                    <?php while($c = mysqli_fetch_assoc($qc)): ?>
                        <option value="<?= $c['id'] ?>"><?= e($c['name']) ?></option>
                    <?php endwhile; ?>
                </select>
            </div>
            <div class="form-group">
                <label>Batas Pengeluaran (Rp)</label>
                <input type="number" name="limit_amount" step="0.01" min="0" placeholder="0" required>
            </div>
            <button type="submit" name="set_budget" class="btn-sm">
                <i class="ri-save-line"></i> Simpan Budget
            </button>
        </form>
    </div>

    <!-- Budget Status -->
    <div class="grid">
        <div class="card stat">
            <div class="label">Total Budget</div>
            <div class="value" style="color: var(--primary);">
                <?= formatIDR(mysqli_fetch_assoc(mysqli_query($conn, "SELECT COALESCE(SUM(limit_amount),0) t FROM budgets WHERE user_id='$uid' AND month_year='$m'"))['t']) ?>
            </div>
        </div>
        <div class="card stat">
            <div class="label">Total Terpakai</div>
            <div class="value" style="color: var(--danger);">
                <?= formatIDR(mysqli_fetch_assoc(mysqli_query($conn, "SELECT COALESCE(SUM(amount),0) t FROM transactions WHERE user_id='$uid' AND type='expense' AND DATE_FORMAT(date,'%Y-%m')='$m'"))['t']) ?>
            </div>
        </div>
    </div>

    <!-- Budget List -->
    <div class="card">
        <h3><i class="ri-list-check-2"></i> Status Budget</h3>
        <?php if (mysqli_num_rows($qb) > 0): ?>
        <table>
            <thead>
                <tr>
                    <th>Kategori</th>
                    <th>Batas</th>
                    <th>Terpakai</th>
                    <th>Sisa</th>
                    <th>Progress</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php while($b = mysqli_fetch_assoc($qb)): 
                    $pct = $b['limit_amount'] > 0 ? min(($b['spent'] / $b['limit_amount']) * 100, 100) : 0;
                    $diff = $b['limit_amount'] - $b['spent'];
                    $cls = $pct < 70 ? '' : ($pct < 90 ? 'warn' : 'crit');
                ?>
                <tr>
                    <td><strong><?= e($b['cat']) ?></strong></td>
                    <td><?= formatIDR($b['limit_amount']) ?></td>
                    <td><?= formatIDR($b['spent']) ?></td>
                    <td style="color: <?= $diff >= 0 ? 'var(--success)' : 'var(--danger)' ?>; font-weight: 600;">
                        <?= formatIDR($diff) ?>
                    </td>
                    <td style="min-width: 150px;">
                        <div class="progress-bar">
                            <div class="progress-fill <?= $cls ?>" style="width: <?= $pct ?>%"></div>
                        </div>
                        <small style="color: var(--muted);"><?= number_format($pct, 1) ?>%</small>
                    </td>
                    <td>
                        <a href="?delete_budget=<?= $b['id'] ?>" class="btn-sm btn-danger" onclick="return confirm('Hapus budget ini?')">
                            <i class="ri-delete-bin-line"></i>
                        </a>
                    </td>
                </tr>
                <?php endwhile; ?>
            </tbody>
        </table>
        <?php else: ?>
        <p style="text-align: center; padding: 2rem; color: var(--muted);">
            <i class="ri-information-line"></i> Belum ada budget yang diatur untuk bulan ini.
        </p>
        <?php endif; ?>
    </div>
</div>

<!-- ==================== TAB: SAVINGS ==================== -->
<div id="content-savings" class="tab-content" style="display: none;">
    <!-- Summary -->
    <div class="grid">
        <div class="card stat income">
            <div class="label"><i class="ri-piggy-bank-line"></i> Total Tabungan</div>
            <div class="value"><?= formatIDR($total_savings) ?></div>
        </div>
        <div class="card stat">
            <div class="label"><i class="ri-target-line"></i> Total Target</div>
            <div class="value"><?= formatIDR($total_target) ?></div>
        </div>
        <div class="card stat expense">
            <div class="label"><i class="ri-percent-line"></i> Pencapaian</div>
            <div class="value"><?= $total_target > 0 ? number_format(($total_savings / $total_target) * 100, 1) : 0 ?>%</div>
        </div>
    </div>

    <!-- Add New Goal -->
    <div class="card">
        <h3><i class="ri-add-circle-line"></i> Tambah Goals Tabungan</h3>
        <form method="POST" enctype="multipart/form-data" class="form-row">
            <div class="form-group">
                <label>Nama Goals</label>
                <input type="text" name="goal_name" placeholder="Contoh: Beli Laptop" required>
            </div>
            <div class="form-group">
                <label>Target Jumlah (Rp)</label>
                <input type="number" name="target_amount" step="0.01" min="0" placeholder="0" required>
            </div>
            <div class="form-group">
                <label>Target Tanggal</label>
                <input type="date" name="deadline" required>
            </div>
            <div class="form-group">
                <label>Gambar Goals</label>
                <input type="file" name="goal_image" accept="image/*" style="padding: 0.5rem;">
            </div>
            <div class="form-group" style="flex-basis: 100%;">
                <label>Deskripsi</label>
                <textarea name="description" rows="2" placeholder="Deskripsi goals..."></textarea>
            </div>
            <button type="submit" name="add_goal" class="btn-sm">
                <i class="ri-save-line"></i> Simpan Goals
            </button>
        </form>
    </div>

    <!-- Goals List -->
    <div class="grid" style="grid-template-columns: repeat(auto-fill, minmax(320px, 1fr));">
        <?php while($goal = mysqli_fetch_assoc($qg)): 
            $progress = $goal['target_amount'] > 0 ? ($goal['current_amount'] / $goal['target_amount']) * 100 : 0;
            $remaining = $goal['target_amount'] - $goal['current_amount'];
            $days_left = $goal['deadline'] ? floor((strtotime($goal['deadline']) - time()) / 86400) : null;
        ?>
        <div class="card" style="padding: 0; overflow: hidden;">
            <?php if ($goal['image']): ?>
            <div style="height: 180px; background: linear-gradient(135deg, var(--primary-light), var(--success-light)); display: flex; align-items: center; justify-content: center; overflow: hidden;">
                <img src="<?= e($goal['image']) ?>" alt="<?= e($goal['name']) ?>" style="width: 100%; height: 100%; object-fit: cover;">
            </div>
            <?php else: ?>
            <div style="height: 180px; background: linear-gradient(135deg, var(--primary-light), var(--success-light)); display: flex; align-items: center; justify-content: center;">
                <i class="ri-trophy-line" style="font-size: 4rem; color: var(--primary); opacity: 0.5;"></i>
            </div>
            <?php endif; ?>
            
            <div style="padding: 1.25rem;">
                <h3 style="margin-bottom: 0.5rem;"><?= e($goal['name']) ?></h3>
                <?php if ($goal['description']): ?>
                <p style="color: var(--text-secondary); font-size: 0.85rem; margin-bottom: 1rem;"><?= e($goal['description']) ?></p>
                <?php endif; ?>
                
                <div style="display: flex; justify-content: space-between; margin-bottom: 0.5rem; font-size: 0.9rem;">
                    <span style="color: var(--text-secondary);">Terkumpul</span>
                    <strong><?= formatIDR($goal['current_amount']) ?></strong>
                </div>
                <div style="display: flex; justify-content: space-between; margin-bottom: 0.5rem; font-size: 0.9rem;">
                    <span style="color: var(--text-secondary);">Target</span>
                    <strong><?= formatIDR($goal['target_amount']) ?></strong>
                </div>
                <?php if ($days_left !== null): ?>
                <div style="display: flex; justify-content: space-between; margin-bottom: 1rem; font-size: 0.85rem; color: <?= $days_left < 30 ? 'var(--danger)' : 'var(--muted)' ?>;">
                    <span><i class="ri-time-line"></i> Sisa Waktu</span>
                    <strong><?= $days_left > 0 ? $days_left . ' hari' : 'Habis!' ?></strong>
                </div>
                <?php endif; ?>
                
                <div class="progress-bar" style="margin-bottom: 1rem;">
                    <div class="progress-fill" style="width: <?= min($progress, 100) ?>%; background: <?= $progress >= 100 ? 'var(--success)' : 'var(--primary)' ?>"></div>
                </div>
                <div style="text-align: center; font-weight: 600; color: var(--primary); margin-bottom: 1rem;">
                    <?= number_format($progress, 1) ?>%
                </div>
                
                <!-- Form Update Saldo -->
                <form method="POST" class="form-row" style="margin-bottom: 0.75rem;">
                    <input type="hidden" name="goal_id" value="<?= $goal['id'] ?>">
                    <div class="form-group" style="flex: 2;">
                        <input type="number" name="savings_amount" step="0.01" min="0" placeholder="Jumlah" required>
                    </div>
                    <div class="form-group" style="flex: 1;">
                        <select name="transaction_type" style="width: 100%;">
                            <option value="deposit">Setor</option>
                            <option value="withdraw">Ambil</option>
                        </select>
                    </div>
                    <div class="form-group" style="flex: 3;">
                        <input type="text" name="transaction_desc" placeholder="Keterangan">
                    </div>
                    <button type="submit" name="update_savings" class="btn-sm btn-success">
                        <i class="ri-arrow-up-down-line"></i>
                    </button>
                </form>
                
                <div style="display: flex; gap: 0.5rem;">
                    <?php if ($remaining > 0): ?>
                    <small style="color: var(--muted); flex: 1;">
                        Butuh <?= formatIDR($remaining) ?> lagi
                    </small>
                    <?php else: ?>
                    <small style="color: var(--success); flex: 1; font-weight: 600;">
                        <i class="ri-checkbox-circle-line"></i> Tercapai!
                    </small>
                    <?php endif; ?>
                    <a href="?delete_goal=<?= $goal['id'] ?>" class="btn-sm btn-danger" onclick="return confirm('Hapus goals ini beserta semua transaksinya?')">
                        <i class="ri-delete-bin-line"></i>
                    </a>
                </div>
            </div>
        </div>
        <?php endwhile; ?>
        
        <?php if (mysqli_num_rows($qg) === 0): ?>
        <div class="card" style="grid-column: 1 / -1; text-align: center; padding: 3rem;">
            <i class="ri-piggy-bank-line" style="font-size: 4rem; color: var(--muted); opacity: 0.5; display: block; margin-bottom: 1rem;"></i>
            <h3 style="color: var(--text-secondary); margin-bottom: 0.5rem;">Belum Ada Goals Tabungan</h3>
            <p style="color: var(--muted); margin-bottom: 1.5rem;">Mulai tabung untuk impian Anda!</p>
            <button onclick="document.querySelector('input[name=goal_name]').focus()" class="btn-sm">
                <i class="ri-add-circle-line"></i> Buat Goals Pertama
            </button>
        </div>
        <?php endif; ?>
    </div>
</div>

<!-- ==================== JAVASCRIPT ==================== -->
<script>
function switchTab(tab) {
    // Hide all contents
    document.querySelectorAll('.tab-content').forEach(el => el.style.display = 'none');
    document.querySelectorAll('.tab-btn').forEach(el => {
        el.classList.remove('active');
        el.style.background = 'var(--surface)';
        el.style.color = 'var(--text-secondary)';
    });
    
    // Show selected
    document.getElementById('content-' + tab).style.display = 'block';
    const activeBtn = document.getElementById('tab-' + tab);
    activeBtn.classList.add('active');
    activeBtn.style.background = 'var(--primary-light)';
    activeBtn.style.color = 'var(--primary)';
    
    // Save to localStorage
    localStorage.setItem('activeTab', tab);
}

// Restore tab on load
document.addEventListener('DOMContentLoaded', function() {
    const savedTab = localStorage.getItem('activeTab') || 'budget';
    switchTab(savedTab);
});
</script>

<?php require_once 'includes/footer.php'; ?>