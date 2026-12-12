<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

requireLogin('../index.php');
requireMenuAccess('siswa', 'tambah');

$pdo = getDbConnection();
$kelasOptions = $pdo->query('SELECT id, nama_kelas FROM kelas ORDER BY nama_kelas')->fetchAll();

$errors = [];
$form = [
    'nis' => '', 'nama' => '', 'jenis_kelamin' => 'L', 'kelas_id' => '',
    'tempat_lahir' => '', 'tanggal_lahir' => '', 'alamat' => '', 'telepon' => '', 'nama_wali' => '',
    'status' => 'Aktif',
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    requirePost();

    foreach (['nis', 'nama', 'tempat_lahir', 'tanggal_lahir', 'alamat', 'telepon', 'nama_wali'] as $field) {
        $form[$field] = trim($_POST[$field] ?? '');
    }
    $form['jenis_kelamin'] = ($_POST['jenis_kelamin'] ?? 'L') === 'P' ? 'P' : 'L';
    $form['kelas_id'] = $_POST['kelas_id'] ?? '';
    $form['status'] = ($_POST['status'] ?? 'Aktif') === 'Nonaktif' ? 'Nonaktif' : 'Aktif';

    if ($form['nis'] === '') $errors[] = 'NIS wajib diisi.';
    if ($form['nama'] === '') $errors[] = 'Nama wajib diisi.';
    if ($form['tanggal_lahir'] !== '' && !strtotime($form['tanggal_lahir'])) $errors[] = 'Tanggal lahir tidak valid.';

    if (empty($errors)) {
        $check = $pdo->prepare('SELECT COUNT(*) FROM siswa WHERE nis = ?');
        $check->execute([$form['nis']]);
        if ($check->fetchColumn() > 0) {
            $errors[] = 'NIS sudah terdaftar.';
        }
    }

    if (empty($errors)) {
        $kelasId = $form['kelas_id'] !== '' ? (int) $form['kelas_id'] : null;
        $tglLahir = $form['tanggal_lahir'] !== '' ? $form['tanggal_lahir'] : null;

        $pdo->beginTransaction();

        $userId = buatAkunLogin($pdo, $form['nis'], $form['nama'], 'siswa');
        if ($userId === null) {
            $pdo->rollBack();
            $errors[] = 'NIS sudah dipakai sebagai username akun login lain.';
        } else {
            $stmt = $pdo->prepare(
                'INSERT INTO siswa (nis, nama, jenis_kelamin, kelas_id, tempat_lahir, tanggal_lahir, alamat, telepon, nama_wali, status, user_id)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
            );
            $stmt->execute([
                $form['nis'], $form['nama'], $form['jenis_kelamin'], $kelasId,
                $form['tempat_lahir'], $tglLahir, $form['alamat'], $form['telepon'], $form['nama_wali'], $form['status'], $userId,
            ]);
            $pdo->commit();
            setFlash('success', 'Data siswa berhasil ditambahkan. Akun login dibuat dengan username "' . $form['nis'] . '" dan password default "' . DEFAULT_LOGIN_PASSWORD . '".');
            redirectTo('index.php');
        }
    }
}

$pageTitle = 'Tambah Siswa';
$pageSub = 'Form input data siswa baru';
$activePage = 'siswa';
$base = '../';
require __DIR__ . '/../includes/header.php';
?>

<div class="card neu" style="max-width:820px;">
    <div class="card-header"><h2>Form Tambah Siswa</h2></div>

    <?php foreach ($errors as $err): ?>
        <div class="alert alert-danger"><?= icon('warning', 18) ?><span><?= e($err) ?></span></div>
    <?php endforeach; ?>

    <form method="post" action="create.php">
        <input type="hidden" name="csrf_token" value="<?= e(csrfToken()) ?>">
        <div class="form-row">
            <div class="form-group">
                <label for="nis">NIS</label>
                <input type="text" id="nis" name="nis" class="form-control" required value="<?= e($form['nis']) ?>">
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
                <label for="kelas_id">Kelas</label>
                <select id="kelas_id" name="kelas_id" class="form-control">
                    <option value="">-- Pilih Kelas --</option>
                    <?php foreach ($kelasOptions as $k): ?>
                        <option value="<?= (int) $k['id'] ?>" <?= (string) $form['kelas_id'] === (string) $k['id'] ? 'selected' : '' ?>><?= e($k['nama_kelas']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
        </div>
        <div class="form-row">
            <div class="form-group">
                <label for="tempat_lahir">Tempat Lahir</label>
                <input type="text" id="tempat_lahir" name="tempat_lahir" class="form-control" value="<?= e($form['tempat_lahir']) ?>">
            </div>
            <div class="form-group">
                <label for="tanggal_lahir">Tanggal Lahir</label>
                <input type="date" id="tanggal_lahir" name="tanggal_lahir" class="form-control" value="<?= e($form['tanggal_lahir']) ?>">
            </div>
        </div>
        <div class="form-row">
            <div class="form-group">
                <label for="telepon">Telepon</label>
                <input type="text" id="telepon" name="telepon" class="form-control" value="<?= e($form['telepon']) ?>">
            </div>
            <div class="form-group">
                <label for="nama_wali">Nama Wali/Orang Tua</label>
                <input type="text" id="nama_wali" name="nama_wali" class="form-control" value="<?= e($form['nama_wali']) ?>">
            </div>
        </div>
        <div class="form-row">
            <div class="form-group">
                <label for="status">Status</label>
                <select id="status" name="status" class="form-control">
                    <option value="Aktif" <?= $form['status'] === 'Aktif' ? 'selected' : '' ?>>Aktif</option>
                    <option value="Nonaktif" <?= $form['status'] === 'Nonaktif' ? 'selected' : '' ?>>Nonaktif</option>
                </select>
            </div>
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
