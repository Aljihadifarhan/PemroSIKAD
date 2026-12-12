<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

requireLogin('../index.php');
requireMenuAccess('absensi', 'view');
$canTambah = canAccessMenu('absensi', 'tambah');
$canHapus = canAccessMenu('absensi', 'hapus');

$pdo = getDbConnection();

$kelasFilter = isSiswaRole() ? 0 : (int) ($_GET['kelas_id'] ?? 0);
$tanggalFilter = $_GET['tanggal'] ?? date('Y-m-d');
if (!strtotime($tanggalFilter)) {
    $tanggalFilter = date('Y-m-d');
}

$sql = "SELECT a.*, s.nama AS nama_siswa, s.nis, k.nama_kelas, m.nama_mapel, g.nama AS nama_guru,
               (SELECT MIN(j.jam_mulai) FROM jadwal j
                 WHERE j.kelas_id = s.kelas_id AND j.mapel_id = a.mapel_id
                   AND j.hari = ELT(WEEKDAY(a.tanggal) + 1, 'Senin','Selasa','Rabu','Kamis','Jumat','Sabtu','Minggu')) AS jam_mulai
        FROM absensi a
        JOIN siswa s ON s.id = a.siswa_id
        LEFT JOIN kelas k ON k.id = s.kelas_id
        LEFT JOIN mapel m ON m.id = a.mapel_id
        LEFT JOIN guru g ON g.id = m.guru_id
        WHERE a.tanggal = ?";
$params = [$tanggalFilter];

if (isSiswaRole()) {
    $sql .= ' AND a.siswa_id = ?';
    $params[] = currentSiswaId();
} elseif ($kelasFilter > 0) {
    $sql .= ' AND s.kelas_id = ?';
    $params[] = $kelasFilter;
}
$sql .= ' ORDER BY s.nama, jam_mulai';

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$absensiList = $stmt->fetchAll();

$kelasOptions = $pdo->query('SELECT id, nama_kelas FROM kelas ORDER BY nama_kelas')->fetchAll();

$pageTitle = 'Absensi';
$pageSub = 'Kelola absensi harian siswa';
$activePage = 'absensi';
$base = '../';
require __DIR__ . '/../includes/header.php';

$statusBadge = [
    'Hadir' => 'badge-success',
    'Izin' => 'badge-info',
    'Sakit' => 'badge-warning',
    'Alpa' => 'badge-danger',
];
?>

<div class="card neu">
    <div class="card-header">
        <h2>Rekap Absensi</h2>
        <?php if ($canTambah): ?><a href="form.php?kelas_id=<?= $kelasFilter ?: ($kelasOptions[0]['id'] ?? 0) ?>&tanggal=<?= e($tanggalFilter) ?>" class="btn btn-primary">+ Input Absensi</a><?php endif; ?>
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
        <input type="date" name="tanggal" class="form-control" value="<?= e($tanggalFilter) ?>">
        <button type="submit" class="btn">Filter</button>
    </form>

    <?php if (empty($absensiList)): ?>
        <div class="empty-state"><div class="icon"><?= icon('absensi', 24) ?></div>Belum ada data absensi untuk tanggal ini.</div>
    <?php else: ?>
    <div class="table-wrap">
        <table class="neu-table">
            <thead>
            <tr>
                <th>Siswa</th>
                <th>Kelas</th>
                <th>Mata Pelajaran</th>
                <th>Guru</th>
                <th>Tanggal</th>
                <th>Status</th>
                <th>Keterangan</th>
                <th class="text-right">Aksi</th>
            </tr>
            </thead>
            <tbody>
            <?php foreach ($absensiList as $a): ?>
            <tr>
                <td>
                    <div class="table-avatar">
                        <div class="avatar-sm"><?= e(inisialNama($a['nama_siswa'])) ?></div>
                        <div>
                            <div class="name"><?= e($a['nama_siswa']) ?></div>
                            <div class="text-muted" style="font-size:11.5px;"><?= e($a['nis']) ?></div>
                        </div>
                    </div>
                </td>
                <td><?= $a['nama_kelas'] ? '<span class="badge badge-info">' . e($a['nama_kelas']) . '</span>' : '-' ?></td>
                <td>
                    <?php if ($a['nama_mapel']): ?>
                        <?= e($a['nama_mapel']) ?>
                        <?php if ($a['jam_mulai']): ?><div class="text-muted" style="font-size:11.5px;"><?= e(substr($a['jam_mulai'], 0, 5)) ?></div><?php endif; ?>
                    <?php else: ?>-<?php endif; ?>
                </td>
                <td><?= e($a['nama_guru'] ?: '-') ?></td>
                <td><?= e(formatTanggal($a['tanggal'])) ?></td>
                <td><span class="badge <?= $statusBadge[$a['status']] ?? 'badge-info' ?>"><?= e($a['status']) ?></span></td>
                <td><?= e($a['keterangan'] ?: '-') ?></td>
                <td class="text-right">
                    <?php if ($canHapus): ?>
                    <form method="post" action="delete.php" style="display:inline;"
                          data-confirm="Yakin ingin menghapus data absensi &quot;<?= e($a['nama_siswa']) ?>&quot; tanggal <?= e(formatTanggal($a['tanggal'])) ?>? Tindakan ini permanen.">
                        <input type="hidden" name="csrf_token" value="<?= e(csrfToken()) ?>">
                        <input type="hidden" name="id" value="<?= (int) $a['id'] ?>">
                        <button type="submit" class="icon-btn danger" title="Hapus"><?= icon('trash', 16) ?></button>
                    </form>
                    <?php endif; ?>
                </td>
            </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?php endif; ?>
</div>

<?php require __DIR__ . '/../includes/footer.php'; ?>
