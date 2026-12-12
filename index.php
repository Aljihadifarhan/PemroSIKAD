<?php
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/functions.php';

if (isLoggedIn()) {
    redirectTo('dashboard.php');
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrf()) {
        $error = 'Sesi form kedaluwarsa, silakan coba lagi.';
    } else {
        $username = trim($_POST['username'] ?? '');
        $password = (string) ($_POST['password'] ?? '');

        if ($username === '' || $password === '') {
            $error = 'Username dan password wajib diisi.';
        } elseif (attemptLogin($username, $password)) {
            redirectTo('dashboard.php');
        } else {
            $error = 'Username atau password salah.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<meta name="robots" content="noindex, nofollow">
<title>Login &middot; SIKAD</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
<div class="login-page">
    <div class="login-card neu">
        <div class="logo-circle">
            <div class="logo-inner"><?= icon('guru', 26) ?></div>
        </div>
        <h1>Login Admin SIKAD</h1>
        <p class="sub">Silakan masuk untuk mengelola portal akademik sekolah</p>

        <?php if ($error): ?>
            <div class="alert alert-danger"><?= icon('warning', 18) ?><span><?= e($error) ?></span></div>
        <?php endif; ?>

        <form method="post" action="index.php">
            <input type="hidden" name="csrf_token" value="<?= e(csrfToken()) ?>">
            <div class="form-group">
                <label for="username">Username</label>
                <div class="input-icon">
                    <span class="icon"><?= icon('user', 18) ?></span>
                    <input type="text" id="username" name="username" required autofocus placeholder="Masukkan username" value="<?= e($_POST['username'] ?? '') ?>">
                </div>
            </div>
            <div class="form-group">
                <label for="password">Password</label>
                <div class="input-icon">
                    <span class="icon"><?= icon('lock', 18) ?></span>
                    <input type="password" id="password" name="password" required placeholder="••••••••">
                    <button type="button" class="toggle-visibility" id="togglePasswordBtn" aria-label="Tampilkan atau sembunyikan password">
                        <span id="passwordToggleIcon"><?= icon('eye', 18) ?></span>
                    </button>
                </div>
            </div>
            <button type="submit" class="btn btn-primary">
                <span>Masuk ke Sistem</span>
                <?= icon('arrow-right', 16) ?>
            </button>
        </form>

        <p class="hint">Demo: admin / admin123</p>
    </div>
    <p class="login-footnote">&copy; <?= date('Y') ?> SIKAD &mdash; Sistem Informasi Akademik Sekolah</p>
</div>
<script>
(function () {
    var passwordInput = document.getElementById('password');
    var toggleBtn = document.getElementById('togglePasswordBtn');
    var toggleIcon = document.getElementById('passwordToggleIcon');
    var eyeIcon = toggleIcon.innerHTML;
    var eyeOffIcon = <?= json_encode(icon('eye-off', 18)) ?>;

    toggleBtn.addEventListener('click', function () {
        var isPassword = passwordInput.getAttribute('type') === 'password';
        passwordInput.setAttribute('type', isPassword ? 'text' : 'password');
        toggleIcon.innerHTML = isPassword ? eyeOffIcon : eyeIcon;
    });
})();
</script>
</body>
</html>
