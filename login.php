<?php require_once 'includes/db.php'; require_once 'includes/functions.php'; $error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $u = clean($conn, $_POST['username']); $p = $_POST['password'];
    $q = mysqli_query($conn, "SELECT id, password FROM users WHERE username='$u'");
    if ($r = mysqli_fetch_assoc($q)) { if (password_verify($p, $r['password'])) {
        $_SESSION['user_id'] = $r['id']; $_SESSION['username'] = $u; redirect('index.php');
    } else $error = 'Password salah'; } else $error = 'Username tidak ditemukan'; } ?>
<!DOCTYPE html><html lang="id"><head><meta charset="UTF-8"><title>Login</title><link rel="stylesheet" href="assets/css/style.css"><link href="https://cdn.jsdelivr.net/npm/remixicon@3.5.0/fonts/remixicon.css" rel="stylesheet"></head>
<body class="auth-page"><div class="auth-card"><h2><i class="ri-wallet-3-line"></i> Expense Tracker</h2><p>Masuk untuk melanjutkan</p>
<?php if($error): ?><div class="alert error"><i class="ri-error-warning-line"></i> <?= e($error) ?></div><?php endif; ?>
<form method="POST"><input type="text" name="username" placeholder="Username" required>
<input type="password" name="password" placeholder="Password" required><button type="submit"><i class="ri-arrow-right-line"></i> Masuk</button></form>
<p class="hint">Demo: admin / password</p></div></body></html>