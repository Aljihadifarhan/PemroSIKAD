<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

requireLogin('../index.php');
requireMenuAccess('kelas', 'edit');

$pdo = getDbConnection();
$id = (int) ($_GET['id'] ?? $_POST['id'] ?? 0);

$stmt = $pdo->prepare('SELECT * FROM kelas WHERE id = ?');
$stmt->execute([$id]);
$kelas = $stmt->fetch();

if (!$kelas) {
    setFlash('danger', 'Data kelas tidak ditemukan.');
    redirectTo('index.php');
}

$guruOptions = $pdo->query('SELECT id, nama FROM guru ORDER BY nama')->fetchAll();

$errors = [];
$form = $kelas;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    requirePost();

    $form['nama_kelas'] = trim($_POST['nama_kelas'] ?? '');
    $form['tingkat'] = trim($_POST['tingkat'] ?? '');
    $form['wali_kelas_id'] = $_POST['wali_kelas_id'] ?? '';

    if ($form['nama_kelas'] === '') $errors[] = 'Nama kelas wajib diisi.';

    if (empty($errors)) {
        $waliId = $form['wali_kelas_id'] !== '' ? (int) $form['wali_kelas_id'] : null;
        $stmt = $pdo->prepare('UPDATE kelas SET nama_kelas=?, tingkat=?, wali_kelas_id=? WHERE id=?');
        $stmt->execute([$form['nama_kelas'], $form['tingkat'], $waliId, $id]);
        setFlash('success', 'Data kelas berhasil diperbarui.');
        redirectTo('index.php');
    }
}

$pageTitle = 'Edit Kelas';
$pageSub = 'Perbarui data kelas';
$activePage = 'kelas';
$base = '../';
require __DIR__ . '/../includes/header.php';
?>

<div class="card neu" style="max-width:720px;">
    <div class="card-header"><h2>Form Edit Kelas</h2></div>

    <?php foreach ($errors as $err): ?>
        <div class="alert alert-danger"><?= icon('warning', 18) ?><span><?= e($err) ?></span></div>
    <?php endforeach; ?>

    <form method="post" action="edit.php?id=<?= (int) $id ?>">
        <input type="hidden" name="csrf_token" value="<?= e(csrfToken()) ?>">
        <input type="hidden" name="id" value="<?= (int) $id ?>">
        <div class="form-row">
            <div class="form-group">
                <label for="nama_kelas">Nama Kelas</label>
                <input type="text" id="nama_kelas" name="nama_kelas" class="form-control" required value="<?= e($form['nama_kelas']) ?>">
            </div>
            <div class="form-group">
                <label for="tingkat">Tingkat</label>
                <input type="text" id="tingkat" name="tingkat" class="form-control" value="<?= e($form['tingkat']) ?>">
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
            <button type="submit" class="btn btn-primary">Simpan Perubahan</button>
            <a href="index.php" class="btn">Batal</a>
        </div>
    </form>
</div>

<?php require __DIR__ . '/../includes/footer.php'; ?>
