<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

requireLogin('../index.php');
requireAdmin('../dashboard.php');

$pdo = getDbConnection();
$id = (int) ($_GET['id'] ?? $_POST['id'] ?? 0);

$stmt = $pdo->prepare('SELECT * FROM users WHERE id = ?');
$stmt->execute([$id]);
$userRow = $stmt->fetch();

if (!$userRow) {
    setFlash('danger', 'User tidak ditemukan.');
    redirectTo('index.php');
}

$errors = [];
$form = $userRow;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    requirePost();

    $form['username'] = trim($_POST['username'] ?? '');
    $form['nama_lengkap'] = trim($_POST['nama_lengkap'] ?? '');
    $form['role'] = in_array($_POST['role'] ?? '', ['admin', 'guru', 'siswa'], true) ? $_POST['role'] : 'siswa';
    $password = (string) ($_POST['password'] ?? '');

    if ($form['username'] === '') $errors[] = 'Username wajib diisi.';
    if ($form['nama_lengkap'] === '') $errors[] = 'Nama lengkap wajib diisi.';
    if ($password !== '' && strlen($password) < 6) $errors[] = 'Password minimal 6 karakter.';
    if ($form['role'] !== 'admin' && (int) $userRow['id'] === (int) ($_SESSION['user_id'] ?? 0)) {
        $errors[] = 'Tidak bisa mengubah role akun sendiri keluar dari admin.';
    }

    if (empty($errors)) {
        $check = $pdo->prepare('SELECT COUNT(*) FROM users WHERE username = ? AND id != ?');
        $check->execute([$form['username'], $id]);
        if ($check->fetchColumn() > 0) {
            $errors[] = 'Username sudah dipakai user lain.';
        }
    }

    if (empty($errors)) {
        if ($password !== '') {
            $hash = password_hash($password, PASSWORD_BCRYPT, ['cost' => 12]);
            $stmt = $pdo->prepare('UPDATE users SET username=?, password=?, nama_lengkap=?, role=? WHERE id=?');
            $stmt->execute([$form['username'], $hash, $form['nama_lengkap'], $form['role'], $id]);
        } else {
            $stmt = $pdo->prepare('UPDATE users SET username=?, nama_lengkap=?, role=? WHERE id=?');
            $stmt->execute([$form['username'], $form['nama_lengkap'], $form['role'], $id]);
        }
        setFlash('success', 'User berhasil diperbarui.');
        redirectTo('index.php');
    }
}

$pageTitle = 'Edit User';
$pageSub = 'Perbarui akun login';
$activePage = 'user';
$base = '../';
require __DIR__ . '/../includes/header.php';
?>

<div class="card neu" style="max-width:720px;">
    <div class="card-header"><h2>Form Edit User</h2></div>

    <?php foreach ($errors as $err): ?>
        <div class="alert alert-danger"><?= icon('warning', 18) ?><span><?= e($err) ?></span></div>
    <?php endforeach; ?>

    <form method="post" action="edit.php?id=<?= (int) $id ?>">
        <input type="hidden" name="csrf_token" value="<?= e(csrfToken()) ?>">
        <input type="hidden" name="id" value="<?= (int) $id ?>">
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
                <label for="password">Password Baru</label>
                <input type="password" id="password" name="password" class="form-control" minlength="6" autocomplete="new-password" placeholder="Kosongkan jika tidak diganti">
            </div>
        </div>
        <div class="btn-row">
            <button type="submit" class="btn btn-primary">Simpan Perubahan</button>
            <a href="index.php" class="btn">Batal</a>
        </div>
    </form>
</div>

<?php require __DIR__ . '/../includes/footer.php'; ?>
