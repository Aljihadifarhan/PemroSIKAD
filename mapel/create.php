<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

requireLogin('../index.php');
requireMenuAccess('mapel', 'tambah');

$pdo = getDbConnection();
$guruOptions = $pdo->query('SELECT id, nama FROM guru ORDER BY nama')->fetchAll();

$errors = [];
$form = ['kode_mapel' => '', 'nama_mapel' => '', 'guru_id' => '', 'kkm' => 75];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    requirePost();

    $form['kode_mapel'] = trim($_POST['kode_mapel'] ?? '');
    $form['nama_mapel'] = trim($_POST['nama_mapel'] ?? '');
    $form['guru_id'] = $_POST['guru_id'] ?? '';
    $form['kkm'] = (int) ($_POST['kkm'] ?? 75);

    if ($form['kode_mapel'] === '') $errors[] = 'Kode mapel wajib diisi.';
    if ($form['nama_mapel'] === '') $errors[] = 'Nama mapel wajib diisi.';
    if ($form['kkm'] < 0 || $form['kkm'] > 100) $errors[] = 'KKM harus di antara 0 - 100.';

    if (empty($errors)) {
        $check = $pdo->prepare('SELECT COUNT(*) FROM mapel WHERE kode_mapel = ?');
        $check->execute([$form['kode_mapel']]);
        if ($check->fetchColumn() > 0) {
            $errors[] = 'Kode mapel sudah terdaftar.';
        }
    }

    if (empty($errors)) {
        $guruId = $form['guru_id'] !== '' ? (int) $form['guru_id'] : null;
        $stmt = $pdo->prepare('INSERT INTO mapel (kode_mapel, nama_mapel, guru_id, kkm) VALUES (?, ?, ?, ?)');
        $stmt->execute([$form['kode_mapel'], $form['nama_mapel'], $guruId, $form['kkm']]);
        setFlash('success', 'Mata pelajaran berhasil ditambahkan.');
        redirectTo('index.php');
    }
}

$pageTitle = 'Tambah Mapel';
$pageSub = 'Form input mata pelajaran baru';
$activePage = 'mapel';
$base = '../';
require __DIR__ . '/../includes/header.php';
?>

<div class="card neu" style="max-width:720px;">
    <div class="card-header"><h2>Form Tambah Mata Pelajaran</h2></div>

    <?php foreach ($errors as $err): ?>
        <div class="alert alert-danger"><?= icon('warning', 18) ?><span><?= e($err) ?></span></div>
    <?php endforeach; ?>

    <form method="post" action="create.php">
        <input type="hidden" name="csrf_token" value="<?= e(csrfToken()) ?>">
        <div class="form-row">
            <div class="form-group">
                <label for="kode_mapel">Kode Mapel</label>
                <input type="text" id="kode_mapel" name="kode_mapel" class="form-control" required value="<?= e($form['kode_mapel']) ?>">
            </div>
            <div class="form-group">
                <label for="nama_mapel">Nama Mapel</label>
                <input type="text" id="nama_mapel" name="nama_mapel" class="form-control" required value="<?= e($form['nama_mapel']) ?>">
            </div>
        </div>
        <div class="form-row">
            <div class="form-group">
                <label for="guru_id">Guru Pengampu</label>
                <select id="guru_id" name="guru_id" class="form-control">
                    <option value="">-- Pilih Guru --</option>
                    <?php foreach ($guruOptions as $g): ?>
                        <option value="<?= (int) $g['id'] ?>" <?= (string) $form['guru_id'] === (string) $g['id'] ? 'selected' : '' ?>><?= e($g['nama']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-group">
                <label for="kkm">KKM</label>
                <input type="number" id="kkm" name="kkm" class="form-control" min="0" max="100" value="<?= e((string) $form['kkm']) ?>">
            </div>
        </div>
        <div class="btn-row">
            <button type="submit" class="btn btn-primary">Simpan</button>
            <a href="index.php" class="btn">Batal</a>
        </div>
    </form>
</div>

<?php require __DIR__ . '/../includes/footer.php'; ?>
