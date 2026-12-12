<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

requireLogin('../index.php');
requireMenuAccess('guru', 'tambah');

$pdo = getDbConnection();
$errors = [];
$form = ['nip' => '', 'nama' => '', 'jenis_kelamin' => 'L', 'alamat' => '', 'telepon' => '', 'email' => ''];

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
        $check = $pdo->prepare('SELECT COUNT(*) FROM guru WHERE nip = ?');
        $check->execute([$form['nip']]);
        if ($check->fetchColumn() > 0) {
            $errors[] = 'NIP sudah terdaftar.';
        }
    }

    if (empty($errors)) {
        $pdo->beginTransaction();

        $userId = buatAkunLogin($pdo, $form['nip'], $form['nama'], 'guru');
        if ($userId === null) {
            $pdo->rollBack();
            $errors[] = 'NIP sudah dipakai sebagai username akun login lain.';
        } else {
            $stmt = $pdo->prepare('INSERT INTO guru (nip, nama, jenis_kelamin, alamat, telepon, email, user_id) VALUES (?, ?, ?, ?, ?, ?, ?)');
            $stmt->execute([$form['nip'], $form['nama'], $form['jenis_kelamin'], $form['alamat'], $form['telepon'], $form['email'], $userId]);
            $pdo->commit();
            setFlash('success', 'Data guru berhasil ditambahkan. Akun login dibuat dengan username "' . $form['nip'] . '" dan password default "' . DEFAULT_LOGIN_PASSWORD . '".');
            redirectTo('index.php');
        }
    }
}

$pageTitle = 'Tambah Guru';
$pageSub = 'Form input data guru baru';
$activePage = 'guru';
$base = '../';
require __DIR__ . '/../includes/header.php';
?>

<div class="card neu" style="max-width:720px;">
    <div class="card-header"><h2>Form Tambah Guru</h2></div>

    <?php foreach ($errors as $err): ?>
        <div class="alert alert-danger"><?= icon('warning', 18) ?><span><?= e($err) ?></span></div>
    <?php endforeach; ?>

    <form method="post" action="create.php">
        <input type="hidden" name="csrf_token" value="<?= e(csrfToken()) ?>">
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
            <button type="submit" class="btn btn-primary">Simpan</button>
            <a href="index.php" class="btn">Batal</a>
        </div>
    </form>
</div>

<?php require __DIR__ . '/../includes/footer.php'; ?>
