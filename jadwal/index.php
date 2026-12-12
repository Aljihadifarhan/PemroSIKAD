<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

requireLogin('../index.php');
requireMenuAccess('jadwal', 'view');
$canTambah = canAccessMenu('jadwal', 'tambah');
$canEdit = canAccessMenu('jadwal', 'edit');
$canHapus = canAccessMenu('jadwal', 'hapus');

$pdo = getDbConnection();

$kelasFilter = isSiswaRole() ? currentSiswaKelasId() : (int) ($_GET['kelas_id'] ?? 0);
$hariFilter = $_GET['hari'] ?? '';

$sql = 'SELECT j.*, k.nama_kelas, m.nama_mapel, g.nama AS nama_guru
        FROM jadwal j
        JOIN kelas k ON k.id = j.kelas_id
        JOIN mapel m ON m.id = j.mapel_id
        LEFT JOIN guru g ON g.id = m.guru_id
        WHERE 1=1';
$params = [];

if ($kelasFilter > 0 || isSiswaRole()) {
    $sql .= ' AND j.kelas_id = ?';
    $params[] = $kelasFilter;
}
if ($hariFilter !== '') {
    $sql .= ' AND j.hari = ?';
    $params[] = $hariFilter;
}
$sql .= " ORDER BY FIELD(j.hari, 'Senin','Selasa','Rabu','Kamis','Jumat','Sabtu'), j.jam_mulai";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$jadwalList = $stmt->fetchAll();

$kelasOptions = isSiswaRole() ? [] : $pdo->query('SELECT id, nama_kelas FROM kelas ORDER BY nama_kelas')->fetchAll();
$hariOptions = ['Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'];

$pageTitle = 'Jadwal Pelajaran';
$pageSub = 'Kelola jadwal pelajaran per kelas';
$activePage = 'jadwal';
$base = '../';
require __DIR__ . '/../includes/header.php';
?>

<div class="card neu">
    <div class="card-header">
        <h2>Daftar Jadwal Pelajaran</h2>
        <div class="btn-row">
            <a href="cetak.php?kelas_id=<?= (int) $kelasFilter ?>&hari=<?= e($hariFilter) ?>" target="_blank" class="btn"><?= icon('print', 16) ?> Cetak / Export PDF</a>
            <?php if ($canTambah): ?><a href="create.php" class="btn btn-primary">+ Tambah Jadwal</a><?php endif; ?>
        </div>
    </div>

    <form method="get" class="filter-bar">
        <?php if (!isSiswaRole()): ?>
        <select name="kelas_id" class="form-control">
            <option value="0">Semua Kelas</option>
            <?php foreach ($kelasOptions as $k): ?>
                <option value="<?= (int) $k['id'] ?>" <?= $kelasFilter === (int) $k['id'] ? 'selected' : '' ?>><?= e($k['nama_kelas']) ?></option>
            <?php endforeach; ?>
        </select>
        <?php endif; ?>
        <select name="hari" class="form-control">
            <option value="">Semua Hari</option>
            <?php foreach ($hariOptions as $h): ?>
                <option value="<?= $h ?>" <?= $hariFilter === $h ? 'selected' : '' ?>><?= $h ?></option>
            <?php endforeach; ?>
        </select>
        <button type="submit" class="btn">Filter</button>
        <?php if ((!isSiswaRole() && $kelasFilter) || $hariFilter): ?><a href="index.php" class="btn">Reset</a><?php endif; ?>
    </form>

    <?php if (empty($jadwalList)): ?>
        <div class="empty-state"><div class="icon"><?= icon('jadwal', 24) ?></div>Belum ada data jadwal pelajaran.</div>
    <?php else: ?>
    <div class="table-wrap">
        <table class="neu-table">
            <thead>
            <tr>
                <th>Hari</th>
                <th>Jam</th>
                <th>Kelas</th>
                <th>Mata Pelajaran</th>
                <th>Guru Pengajar</th>
                <th class="text-right">Aksi</th>
            </tr>
            </thead>
            <tbody>
            <?php foreach ($jadwalList as $j): ?>
            <tr>
                <td><span class="badge badge-info"><?= e($j['hari']) ?></span></td>
                <td><?= e(substr($j['jam_mulai'], 0, 5)) ?> - <?= e(substr($j['jam_selesai'], 0, 5)) ?></td>
                <td><span class="badge badge-info"><?= e($j['nama_kelas']) ?></span></td>
                <td><?= e($j['nama_mapel']) ?></td>
                <td><?= e($j['nama_guru'] ?: '-') ?></td>
                <td class="text-right">
                    <div class="btn-row" style="justify-content:flex-end;">
                        <?php if ($canEdit): ?>
                        <a href="edit.php?id=<?= (int) $j['id'] ?>" class="icon-btn" title="Edit"><?= icon('edit', 16) ?></a>
                        <?php endif; ?>
                        <?php if ($canHapus): ?>
                        <form method="post" action="delete.php" style="display:inline;"
                              data-confirm="Yakin ingin menghapus jadwal <?= e($j['nama_mapel']) ?> kelas <?= e($j['nama_kelas']) ?> pada hari <?= e($j['hari']) ?>? Tindakan ini permanen.">
                            <input type="hidden" name="csrf_token" value="<?= e(csrfToken()) ?>">
                            <input type="hidden" name="id" value="<?= (int) $j['id'] ?>">
                            <button type="submit" class="icon-btn danger" title="Hapus"><?= icon('trash', 16) ?></button>
                        </form>
                        <?php endif; ?>
                    </div>
                </td>
            </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?php endif; ?>
</div>

<?php require __DIR__ . '/../includes/footer.php'; ?>
