<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

requireLogin('../index.php');
requireMenuAccess('absensi', 'tambah');

$pdo = getDbConnection();

$kelasOptions = $pdo->query('SELECT id, nama_kelas FROM kelas ORDER BY nama_kelas')->fetchAll();

$kelasId = (int) ($_GET['kelas_id'] ?? ($kelasOptions[0]['id'] ?? 0));
$tanggal = $_GET['tanggal'] ?? date('Y-m-d');
if (!strtotime($tanggal)) {
    $tanggal = date('Y-m-d');
}

$mapelOptions = mapelAbsensiOptions($pdo, $kelasId, $tanggal);
$mapelIds = array_map('intval', array_column($mapelOptions, 'id'));
$mapelId = (int) ($_GET['mapel_id'] ?? 0);
if (!in_array($mapelId, $mapelIds, true)) {
    $mapelId = $mapelIds[0] ?? 0;
}

$siswaStmt = $pdo->prepare('SELECT id, nis, nama FROM siswa WHERE kelas_id = ? ORDER BY nama');
$siswaStmt->execute([$kelasId]);
$siswaList = $siswaStmt->fetchAll();

$existing = [];
if (!empty($siswaList) && $mapelId > 0) {
    $existingStmt = $pdo->prepare('SELECT siswa_id, status, keterangan FROM absensi WHERE tanggal = ? AND mapel_id = ? AND siswa_id IN (' . implode(',', array_fill(0, count($siswaList), '?')) . ')');
    $existingStmt->execute(array_merge([$tanggal, $mapelId], array_column($siswaList, 'id')));
    foreach ($existingStmt->fetchAll() as $row) {
        $existing[$row['siswa_id']] = $row;
    }
}

$pageTitle = 'Input Absensi';
$pageSub = 'Catat kehadiran siswa per kelas per tanggal';
$activePage = 'absensi';
$base = '../';
require __DIR__ . '/../includes/header.php';
?>

<div class="card neu">
    <div class="card-header"><h2>Pilih Kelas &amp; Tanggal</h2></div>
    <form method="get" class="filter-bar">
        <select name="kelas_id" class="form-control">
            <?php foreach ($kelasOptions as $k): ?>
                <option value="<?= (int) $k['id'] ?>" <?= $kelasId === (int) $k['id'] ? 'selected' : '' ?>><?= e($k['nama_kelas']) ?></option>
            <?php endforeach; ?>
        </select>
        <input type="date" name="tanggal" class="form-control" value="<?= e($tanggal) ?>">
        <?php if ($mapelOptions): ?>
        <select name="mapel_id" class="form-control">
            <?php foreach ($mapelOptions as $m): ?>
                <option value="<?= (int) $m['id'] ?>" <?= $mapelId === (int) $m['id'] ? 'selected' : '' ?>><?= e($m['nama_mapel']) ?> (<?= e(substr($m['jam_mulai'], 0, 5)) ?>-<?= e(substr($m['jam_selesai'], 0, 5)) ?>)</option>
            <?php endforeach; ?>
        </select>
        <?php endif; ?>
        <button type="submit" class="btn">Tampilkan</button>
    </form>
</div>

<div class="card neu">
    <div class="card-header">
        <h2>Daftar Siswa &mdash; <?= e(formatTanggal($tanggal)) ?></h2>
    </div>

    <?php if (!$mapelOptions): ?>
        <div class="empty-state"><div class="icon"><?= icon('jadwal', 24) ?></div>Tidak ada jadwal pelajaran<?= ($_SESSION['role'] ?? '') === 'guru' ? ' yang Anda ampu' : '' ?> di kelas ini pada hari <?= e(namaHari($tanggal)) ?>.</div>
    <?php elseif (empty($siswaList)): ?>
        <div class="empty-state"><div class="icon"><?= icon('siswa', 24) ?></div>Belum ada siswa di kelas ini.</div>
    <?php else: ?>
    <form method="post" action="save.php">
        <input type="hidden" name="csrf_token" value="<?= e(csrfToken()) ?>">
        <input type="hidden" name="tanggal" value="<?= e($tanggal) ?>">
        <input type="hidden" name="kelas_id" value="<?= (int) $kelasId ?>">
        <input type="hidden" name="mapel_id" value="<?= (int) $mapelId ?>">
        <div class="table-wrap">
            <table class="neu-table">
                <thead>
                <tr>
                    <th>NIS</th>
                    <th>Nama</th>
                    <th>Status</th>
                    <th>Keterangan</th>
                </tr>
                </thead>
                <tbody>
                <?php foreach ($siswaList as $s): ?>
                <?php $cur = $existing[$s['id']] ?? ['status' => 'Hadir', 'keterangan' => '']; ?>
                <tr>
                    <td><?= e($s['nis']) ?></td>
                    <td>
                        <div class="table-avatar">
                            <div class="avatar-sm"><?= e(inisialNama($s['nama'])) ?></div>
                            <span class="name"><?= e($s['nama']) ?></span>
                        </div>
                    </td>
                    <td>
                        <select name="status[<?= (int) $s['id'] ?>]" class="form-control">
                            <?php foreach (['Hadir', 'Izin', 'Sakit', 'Alpa'] as $st): ?>
                                <option value="<?= $st ?>" <?= $cur['status'] === $st ? 'selected' : '' ?>><?= $st ?></option>
                            <?php endforeach; ?>
                        </select>
                    </td>
                    <td>
                        <input type="text" name="keterangan[<?= (int) $s['id'] ?>]" class="form-control" value="<?= e($cur['keterangan']) ?>">
                    </td>
                </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <div class="btn-row" style="margin-top:18px;">
            <button type="submit" class="btn btn-primary">Simpan Absensi</button>
            <a href="index.php" class="btn">Batal</a>
        </div>
    </form>
    <?php endif; ?>
</div>

<?php require __DIR__ . '/../includes/footer.php'; ?>
