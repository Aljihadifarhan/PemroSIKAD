<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

requireLogin('../index.php');
requireAdmin('../dashboard.php');

$pdo = getDbConnection();
$errors = [];
$form = ['username' => '', 'nama_lengkap' => '', 'role' => 'siswa'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    requirePost();

    $form['username'] = trim($_POST['username'] ?? '');
    $form['nama_lengkap'] = trim($_POST['nama_lengkap'] ?? '');
    $form['role'] = in_array($_POST['role'] ?? '', ['admin', 'guru', 'siswa'], true) ? $_POST['role'] : 'siswa';
    $password = (string) ($_POST['password'] ?? '');

    if ($form['username'] === '') $errors[] = 'Username wajib diisi.';
    if ($form['nama_lengkap'] === '') $errors[] = 'Nama lengkap wajib diisi.';
    if (strlen($password) < 6) $errors[] = 'Password minimal 6 karakter.';

    if (empty($errors)) {
        $check = $pdo->prepare('SELECT COUNT(*) FROM users WHERE username = ?');
        $check->execute([$form['username']]);
        if ($check->fetchColumn() > 0) {
            $errors[] = 'Username sudah terdaftar.';
        }
    }

    if (empty($errors)) {
        $hash = password_hash($password, PASSWORD_BCRYPT, ['cost' => 12]);
        $stmt = $pdo->prepare('INSERT INTO users (username, password, nama_lengkap, role) VALUES (?, ?, ?, ?)');
        $stmt->execute([$form['username'], $hash, $form['nama_lengkap'], $form['role']]);
        setFlash('success', 'User berhasil ditambahkan.');
        redirectTo('index.php');
    }
}

$pageTitle = 'Tambah User';
$pageSub = 'Buat akun login baru untuk admin, guru, atau siswa';
$activePage = 'user';
$base = '../';
require __DIR__ . '/../includes/header.php';
?>

<div class="card neu" style="max-width:720px;">
    <div class="card-header"><h2>Form Tambah User</h2></div>

    <?php foreach ($errors as $err): ?>
        <div class="alert alert-danger"><?= icon('warning', 18) ?><span><?= e($err) ?></span></div>
    <?php endforeach; ?>

    <form method="post" action="create.php">
        <input type="hidden" name="csrf_token" value="<?= e(csrfToken()) ?>">
        <div class="form-row">
            <div class="form-group">
                <label for="username">Username</label>
                <input type="text" id="username" name="username" class="form-control" required value="<?= e($form['username']) ?>">
            </div>
            <div class="form-group">
                <label for="nama_lengkap">Nama Lengkap</label>
                <input type="text" id="nama_lengkap" name="nama_lengkap" class="form-control" required value="<?= e($form['nama_lengkap']) ?>">
            </div>
        </div>
        <div class="form-row">
            <div class="form-group">
                <label for="role">Role</label>
                <select id="role" name="role" class="form-control">
                    <option value="admin" <?= $form['role'] === 'admin' ? 'selected' : '' ?>>Admin</option>
                    <option value="guru" <?= $form['role'] === 'guru' ? 'selected' : '' ?>>Guru</option>
                    <option value="siswa" <?= $form['role'] === 'siswa' ? 'selected' : '' ?>>Siswa</option>
                </select>
            </div>
            <div class="form-group">
                <label for="password">Password</label>
                <input type="password" id="password" name="password" class="form-control" required minlength="6" autocomplete="new-password">
            </div>
        </div>
        <div class="btn-row">
            <button type="submit" class="btn btn-primary">Simpan</button>
            <a href="index.php" class="btn">Batal</a>
        </div>
    </form>
</div>

<?php require __DIR__ . '/../includes/footer.php'; ?>
