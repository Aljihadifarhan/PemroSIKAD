<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

requireLogin('../index.php');
requireMenuAccess('kelas', 'tambah');

$pdo = getDbConnection();
$guruOptions = $pdo->query('SELECT id, nama FROM guru ORDER BY nama')->fetchAll();

$errors = [];
$form = ['nama_kelas' => '', 'tingkat' => '', 'wali_kelas_id' => ''];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    requirePost();

    $form['nama_kelas'] = trim($_POST['nama_kelas'] ?? '');
    $form['tingkat'] = trim($_POST['tingkat'] ?? '');
    $form['wali_kelas_id'] = $_POST['wali_kelas_id'] ?? '';

    if ($form['nama_kelas'] === '') $errors[] = 'Nama kelas wajib diisi.';

    if (empty($errors)) {
        $waliId = $form['wali_kelas_id'] !== '' ? (int) $form['wali_kelas_id'] : null;
        $stmt = $pdo->prepare('INSERT INTO kelas (nama_kelas, tingkat, wali_kelas_id) VALUES (?, ?, ?)');
        $stmt->execute([$form['nama_kelas'], $form['tingkat'], $waliId]);
        setFlash('success', 'Data kelas berhasil ditambahkan.');
        redirectTo('index.php');
    }
}

$pageTitle = 'Tambah Kelas';
$pageSub = 'Form input data kelas baru';
$activePage = 'kelas';
$base = '../';
require __DIR__ . '/../includes/header.php';
?>

<div class="card neu" style="max-width:720px;">
    <div class="card-header"><h2>Form Tambah Kelas</h2></div>

    <?php foreach ($errors as $err): ?>
        <div class="alert alert-danger"><?= icon('warning', 18) ?><span><?= e($err) ?></span></div>
    <?php endforeach; ?>

    <form method="post" action="create.php">
        <input type="hidden" name="csrf_token" value="<?= e(csrfToken()) ?>">
        <div class="form-row">
            <div class="form-group">
                <label for="nama_kelas">Nama Kelas</label>
                <input type="text" id="nama_kelas" name="nama_kelas" class="form-control" required value="<?= e($form['nama_kelas']) ?>" placeholder="contoh: X IPA 2">
            </div>
            <div class="form-group">
                <label for="tingkat">Tingkat</label>
                <input type="text" id="tingkat" name="tingkat" class="form-control" value="<?= e($form['tingkat']) ?>" placeholder="contoh: X">
            </div>
        </div>
        <div class="form-group">
            <label for="wali_kelas_id">Wali Kelas</label>
            <select id="wali_kelas_id" name="wali_kelas_id" class="form-control">
                <option value="">-- Pilih Wali Kelas --</option>
                <?php foreach ($guruOptions as $g): ?>
                    <option value="<?= (int) $g['id'] ?>" <?= (string) $form['wali_kelas_id'] === (string) $g['id'] ? 'selected' : '' ?>><?= e($g['nama']) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="btn-row">
            <button type="submit" class="btn btn-primary">Simpan</button>
            <a href="index.php" class="btn">Batal</a>
        </div>
    </form>
</div>

<?php require __DIR__ . '/../includes/footer.php'; ?>
