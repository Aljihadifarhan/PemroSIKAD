<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

requireLogin('../index.php');
requireMenuAccess('guru', 'edit');

$pdo = getDbConnection();
$id = (int) ($_GET['id'] ?? $_POST['id'] ?? 0);

$stmt = $pdo->prepare('SELECT * FROM guru WHERE id = ?');
$stmt->execute([$id]);
$guru = $stmt->fetch();

if (!$guru) {
    setFlash('danger', 'Data guru tidak ditemukan.');
    redirectTo('index.php');
}

$errors = [];
$form = $guru;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    requirePost();

    $form['nip'] = trim($_POST['nip'] ?? '');
    $form['nama'] = trim($_POST['nama'] ?? '');
    $form['jenis_kelamin'] = ($_POST['jenis_kelamin'] ?? 'L') === 'P' ? 'P' : 'L';
    $form['alamat'] = trim($_POST['alamat'] ?? '');
    $form['telepon'] = trim($_POST['telepon'] ?? '');
    $form['email'] = trim($_POST['email'] ?? '');

    if ($form['nip'] === '') $errors[] = 'NIP wajib diisi.';
    if ($form['nama'] === '') $errors[] = 'Nama wajib diisi.';
    if ($form['email'] !== '' && !filter_var($form['email'], FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Format email tidak valid.';
    }

    if (empty($errors)) {
        $check = $pdo->prepare('SELECT COUNT(*) FROM guru WHERE nip = ? AND id != ?');
        $check->execute([$form['nip'], $id]);
        if ($check->fetchColumn() > 0) {
            $errors[] = 'NIP sudah terdaftar guru lain.';
        }
    }

    if (empty($errors)) {
        $pdo->beginTransaction();
        $stmt = $pdo->prepare('UPDATE guru SET nip=?, nama=?, jenis_kelamin=?, alamat=?, telepon=?, email=? WHERE id=?');
        $stmt->execute([$form['nip'], $form['nama'], $form['jenis_kelamin'], $form['alamat'], $form['telepon'], $form['email'], $id]);
        syncAkunLogin($pdo, $guru['user_id'] !== null ? (int) $guru['user_id'] : null, $form['nip'], $form['nama']);
        $pdo->commit();
        setFlash('success', 'Data guru berhasil diperbarui.');
        redirectTo('index.php');
    }
}

$pageTitle = 'Edit Guru';
$pageSub = 'Perbarui data guru';
$activePage = 'guru';
$base = '../';
require __DIR__ . '/../includes/header.php';
?>

<div class="card neu" style="max-width:720px;">
    <div class="card-header"><h2>Form Edit Guru</h2></div>

    <?php foreach ($errors as $err): ?>
        <div class="alert alert-danger"><?= icon('warning', 18) ?><span><?= e($err) ?></span></div>
    <?php endforeach; ?>

    <form method="post" action="edit.php?id=<?= (int) $id ?>">
        <input type="hidden" name="csrf_token" value="<?= e(csrfToken()) ?>">
        <input type="hidden" name="id" value="<?= (int) $id ?>">
        <div class="form-row">
            <div class="form-group">
                <label for="nip">NIP</label>
                <input type="text" id="nip" name="nip" class="form-control" required value="<?= e($form['nip']) ?>">
            </div>
            <div class="form-group">
                <label for="nama">Nama Lengkap</label>
                <input type="text" id="nama" name="nama" class="form-control" required value="<?= e($form['nama']) ?>">
            </div>
        </div>
        <div class="form-row">
            <div class="form-group">
                <label for="jenis_kelamin">Jenis Kelamin</label>
                <select id="jenis_kelamin" name="jenis_kelamin" class="form-control">
                    <option value="L" <?= $form['jenis_kelamin'] === 'L' ? 'selected' : '' ?>>Laki-laki</option>
                    <option value="P" <?= $form['jenis_kelamin'] === 'P' ? 'selected' : '' ?>>Perempuan</option>
                </select>
            </div>
            <div class="form-group">
                <label for="telepon">Telepon</label>
                <input type="text" id="telepon" name="telepon" class="form-control" value="<?= e($form['telepon']) ?>">
            </div>
        </div>
        <div class="form-group">
            <label for="email">Email</label>
            <input type="email" id="email" name="email" class="form-control" value="<?= e($form['email']) ?>">
        </div>
        <div class="form-group">
            <label for="alamat">Alamat</label>
            <textarea id="alamat" name="alamat" class="form-control"><?= e($form['alamat']) ?></textarea>
        </div>
        <div class="btn-row">
            <button type="submit" class="btn btn-primary">Simpan Perubahan</button>
            <a href="index.php" class="btn">Batal</a>
        </div>
    </form>
</div>

<?php require __DIR__ . '/../includes/footer.php'; ?>
