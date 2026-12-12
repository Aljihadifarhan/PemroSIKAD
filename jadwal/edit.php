<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

requireLogin('../index.php');
requireMenuAccess('jadwal', 'edit');

$pdo = getDbConnection();
$id = (int) ($_GET['id'] ?? $_POST['id'] ?? 0);

$stmt = $pdo->prepare('SELECT * FROM jadwal WHERE id = ?');
$stmt->execute([$id]);
$jadwal = $stmt->fetch();

if (!$jadwal) {
    setFlash('danger', 'Data jadwal tidak ditemukan.');
    redirectTo('index.php');
}

$kelasOptions = $pdo->query('SELECT id, nama_kelas FROM kelas ORDER BY nama_kelas')->fetchAll();
$mapelOptions = $pdo->query('SELECT id, nama_mapel FROM mapel ORDER BY nama_mapel')->fetchAll();
$hariOptions = ['Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'];

$errors = [];
$form = $jadwal;
$form['jam_mulai'] = substr($form['jam_mulai'], 0, 5);
$form['jam_selesai'] = substr($form['jam_selesai'], 0, 5);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    requirePost();

    $form['kelas_id'] = $_POST['kelas_id'] ?? '';
    $form['mapel_id'] = $_POST['mapel_id'] ?? '';
    $form['hari'] = in_array($_POST['hari'] ?? '', $hariOptions, true) ? $_POST['hari'] : 'Senin';
    $form['jam_mulai'] = trim($_POST['jam_mulai'] ?? '');
    $form['jam_selesai'] = trim($_POST['jam_selesai'] ?? '');

    if ($form['kelas_id'] === '') $errors[] = 'Kelas wajib dipilih.';
    if ($form['mapel_id'] === '') $errors[] = 'Mata pelajaran wajib dipilih.';
    if ($form['jam_mulai'] === '' || $form['jam_selesai'] === '') {
        $errors[] = 'Jam mulai dan jam selesai wajib diisi.';
    } elseif ($form['jam_selesai'] <= $form['jam_mulai']) {
        $errors[] = 'Jam selesai harus lebih besar dari jam mulai.';
    }

    if (empty($errors)) {
        $check = $pdo->prepare(
            'SELECT COUNT(*) FROM jadwal
             WHERE kelas_id = ? AND hari = ?
               AND jam_mulai < ? AND jam_selesai > ?
               AND id != ?'
        );
        $check->execute([(int) $form['kelas_id'], $form['hari'], $form['jam_selesai'], $form['jam_mulai'], $id]);
        if ($check->fetchColumn() > 0) {
            $errors[] = 'Jadwal bentrok dengan jadwal lain di kelas dan hari yang sama.';
        }
    }

    if (empty($errors)) {
        $stmt = $pdo->prepare(
            'UPDATE jadwal SET kelas_id=?, mapel_id=?, hari=?, jam_mulai=?, jam_selesai=? WHERE id=?'
        );
        $stmt->execute([(int) $form['kelas_id'], (int) $form['mapel_id'], $form['hari'], $form['jam_mulai'], $form['jam_selesai'], $id]);
        setFlash('success', 'Jadwal pelajaran berhasil diperbarui.');
        redirectTo('index.php');
    }
}

$pageTitle = 'Edit Jadwal';
$pageSub = 'Perbarui data jadwal pelajaran';
$activePage = 'jadwal';
$base = '../';
require __DIR__ . '/../includes/header.php';
?>

<div class="card neu" style="max-width:720px;">
    <div class="card-header"><h2>Form Edit Jadwal Pelajaran</h2></div>

    <?php foreach ($errors as $err): ?>
        <div class="alert alert-danger"><?= icon('warning', 18) ?><span><?= e($err) ?></span></div>
    <?php endforeach; ?>

    <form method="post" action="edit.php?id=<?= (int) $id ?>">
        <input type="hidden" name="csrf_token" value="<?= e(csrfToken()) ?>">
        <input type="hidden" name="id" value="<?= (int) $id ?>">
        <div class="form-row">
            <div class="form-group">
                <label for="kelas_id">Kelas</label>
                <select id="kelas_id" name="kelas_id" class="form-control" required>
                    <?php foreach ($kelasOptions as $k): ?>
                        <option value="<?= (int) $k['id'] ?>" <?= (string) $form['kelas_id'] === (string) $k['id'] ? 'selected' : '' ?>><?= e($k['nama_kelas']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-group">
                <label for="mapel_id">Mata Pelajaran</label>
                <select id="mapel_id" name="mapel_id" class="form-control" required>
                    <?php foreach ($mapelOptions as $m): ?>
                        <option value="<?= (int) $m['id'] ?>" <?= (string) $form['mapel_id'] === (string) $m['id'] ? 'selected' : '' ?>><?= e($m['nama_mapel']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
        </div>
        <div class="form-row">
            <div class="form-group">
                <label for="hari">Hari</label>
                <select id="hari" name="hari" class="form-control">
                    <?php foreach ($hariOptions as $h): ?>
                        <option value="<?= $h ?>" <?= $form['hari'] === $h ? 'selected' : '' ?>><?= $h ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-group"></div>
        </div>
        <div class="form-row">
            <div class="form-group">
                <label for="jam_mulai">Jam Mulai</label>
                <input type="time" id="jam_mulai" name="jam_mulai" class="form-control" required value="<?= e($form['jam_mulai']) ?>">
            </div>
            <div class="form-group">
                <label for="jam_selesai">Jam Selesai</label>
                <input type="time" id="jam_selesai" name="jam_selesai" class="form-control" required value="<?= e($form['jam_selesai']) ?>">
            </div>
        </div>
        <div class="btn-row">
            <button type="submit" class="btn btn-primary">Simpan Perubahan</button>
            <a href="index.php" class="btn">Batal</a>
        </div>
    </form>
</div>

<?php require __DIR__ . '/../includes/footer.php'; ?>
