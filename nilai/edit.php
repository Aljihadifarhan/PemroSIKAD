<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

requireLogin('../index.php');
requireMenuAccess('nilai', 'edit');

$pdo = getDbConnection();
$id = (int) ($_GET['id'] ?? $_POST['id'] ?? 0);

$stmt = $pdo->prepare('SELECT * FROM nilai WHERE id = ?');
$stmt->execute([$id]);
$nilai = $stmt->fetch();

if (!$nilai) {
    setFlash('danger', 'Data nilai tidak ditemukan.');
    redirectTo('index.php');
}

$siswaOptions = $pdo->query('SELECT id, nis, nama, kelas_id FROM siswa ORDER BY nama')->fetchAll();
$kelasOptions = $pdo->query('SELECT id, nama_kelas FROM kelas ORDER BY nama_kelas')->fetchAll();

// Guru hanya bisa mengubah nilai untuk mapel yang diampunya; admin semua mapel.
if (($_SESSION['role'] ?? '') === 'guru') {
    $stmt = $pdo->prepare('SELECT id, nama_mapel FROM mapel WHERE guru_id = ? ORDER BY nama_mapel');
    $stmt->execute([currentGuruId()]);
    $mapelOptions = $stmt->fetchAll();
} else {
    $mapelOptions = $pdo->query('SELECT id, nama_mapel FROM mapel ORDER BY nama_mapel')->fetchAll();
}
$mapelIds = array_map('strval', array_column($mapelOptions, 'id'));

if (($_SESSION['role'] ?? '') === 'guru' && !in_array((string) $nilai['mapel_id'], $mapelIds, true)) {
    setFlash('danger', 'Anda tidak berhak mengubah nilai mata pelajaran ini.');
    redirectTo('index.php');
}

$errors = [];
$form = $nilai;
$form['kelas_id'] = '';
foreach ($siswaOptions as $s) {
    if ((int) $s['id'] === (int) $nilai['siswa_id']) {
        $form['kelas_id'] = $s['kelas_id'];
        break;
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    requirePost();

    $form['kelas_id'] = $_POST['kelas_id'] ?? '';
    $form['siswa_id'] = $_POST['siswa_id'] ?? '';
    $form['mapel_id'] = $_POST['mapel_id'] ?? '';
    $form['jenis_nilai'] = in_array($_POST['jenis_nilai'] ?? '', ['Tugas', 'UTS', 'UAS'], true) ? $_POST['jenis_nilai'] : 'Tugas';
    $form['nilai'] = trim($_POST['nilai'] ?? '');
    $form['semester'] = ($_POST['semester'] ?? 'Ganjil') === 'Genap' ? 'Genap' : 'Ganjil';
    $form['tahun_ajaran'] = trim($_POST['tahun_ajaran'] ?? '');

    if ($form['siswa_id'] === '') $errors[] = 'Siswa wajib dipilih.';
    if ($form['mapel_id'] === '') {
        $errors[] = 'Mata pelajaran wajib dipilih.';
    } elseif (!in_array((string) $form['mapel_id'], $mapelIds, true)) {
        $errors[] = 'Mata pelajaran tidak valid untuk Anda.';
    }
    if ($form['tahun_ajaran'] === '') $errors[] = 'Tahun ajaran wajib diisi.';
    if (!is_numeric($form['nilai']) || (float) $form['nilai'] < 0 || (float) $form['nilai'] > 100) {
        $errors[] = 'Nilai harus berupa angka antara 0 - 100.';
    }

    if (empty($errors)) {
        $stmt = $pdo->prepare(
            'UPDATE nilai SET siswa_id=?, mapel_id=?, jenis_nilai=?, nilai=?, semester=?, tahun_ajaran=? WHERE id=?'
        );
        $stmt->execute([
            (int) $form['siswa_id'], (int) $form['mapel_id'], $form['jenis_nilai'],
            (float) $form['nilai'], $form['semester'], $form['tahun_ajaran'], $id,
        ]);
        setFlash('success', 'Nilai berhasil diperbarui.');
        redirectTo('index.php');
    }
}

$pageTitle = 'Edit Nilai';
$pageSub = 'Perbarui data nilai siswa';
$activePage = 'nilai';
$base = '../';
require __DIR__ . '/../includes/header.php';
?>

<div class="card neu" style="max-width:720px;">
    <div class="card-header"><h2>Form Edit Nilai</h2></div>

    <?php foreach ($errors as $err): ?>
        <div class="alert alert-danger"><?= icon('warning', 18) ?><span><?= e($err) ?></span></div>
    <?php endforeach; ?>

    <form method="post" action="edit.php?id=<?= (int) $id ?>">
        <input type="hidden" name="csrf_token" value="<?= e(csrfToken()) ?>">
        <input type="hidden" name="id" value="<?= (int) $id ?>">
        <div class="form-row">
            <div class="form-group">
                <label for="kelas_id">Kelas</label>
                <select id="kelas_id" name="kelas_id" class="form-control">
                    <option value="">-- Semua Kelas --</option>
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
                <label for="siswa_id">Siswa</label>
                <select id="siswa_id" name="siswa_id" class="form-control" required>
                    <?php foreach ($siswaOptions as $s): ?>
                        <option value="<?= (int) $s['id'] ?>" data-kelas="<?= (int) $s['kelas_id'] ?>" <?= (string) $form['siswa_id'] === (string) $s['id'] ? 'selected' : '' ?>><?= e($s['nama']) ?> (<?= e($s['nis']) ?>)</option>
                    <?php endforeach; ?>
                </select>
            </div>
        </div>
        <div class="form-row">
            <div class="form-group">
                <label for="jenis_nilai">Jenis Nilai</label>
                <select id="jenis_nilai" name="jenis_nilai" class="form-control">
                    <?php foreach (['Tugas', 'UTS', 'UAS'] as $jn): ?>
                        <option value="<?= $jn ?>" <?= $form['jenis_nilai'] === $jn ? 'selected' : '' ?>><?= $jn ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-group">
                <label for="nilai">Nilai (0-100)</label>
                <input type="number" id="nilai" name="nilai" class="form-control" step="0.01" min="0" max="100" required value="<?= e($form['nilai']) ?>">
            </div>
        </div>
        <div class="form-row">
            <div class="form-group">
                <label for="semester">Semester</label>
                <select id="semester" name="semester" class="form-control">
                    <option value="Ganjil" <?= $form['semester'] === 'Ganjil' ? 'selected' : '' ?>>Ganjil</option>
                    <option value="Genap" <?= $form['semester'] === 'Genap' ? 'selected' : '' ?>>Genap</option>
                </select>
            </div>
            <div class="form-group">
                <label for="tahun_ajaran">Tahun Ajaran</label>
                <input type="text" id="tahun_ajaran" name="tahun_ajaran" class="form-control" required value="<?= e($form['tahun_ajaran']) ?>">
            </div>
        </div>
        <div class="btn-row">
            <button type="submit" class="btn btn-primary">Simpan Perubahan</button>
            <a href="index.php" class="btn">Batal</a>
        </div>
    </form>
</div>

<script>
(function () {
    var kelas = document.getElementById('kelas_id');
    var siswa = document.getElementById('siswa_id');
    var all = Array.prototype.slice.call(siswa.options);

    function filterSiswa() {
        var selected = siswa.value;
        while (siswa.options.length) siswa.remove(0);
        all.forEach(function (opt) {
            if (!kelas.value || opt.dataset.kelas === kelas.value) siswa.add(opt);
        });
        siswa.value = selected;
    }

    kelas.addEventListener('change', filterSiswa);
    filterSiswa();
})();
</script>

<?php require __DIR__ . '/../includes/footer.php'; ?>
