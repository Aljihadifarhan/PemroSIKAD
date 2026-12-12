<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

requireLogin('../index.php');
requireMenuAccess('nilai', 'view');
$canTambah = canAccessMenu('nilai', 'tambah');
$canEdit = canAccessMenu('nilai', 'edit');
$canHapus = canAccessMenu('nilai', 'hapus');

$pdo = getDbConnection();

$kelasFilter = isSiswaRole() ? 0 : (int) ($_GET['kelas_id'] ?? 0);
$mapelFilter = (int) ($_GET['mapel_id'] ?? 0);
$semesterFilter = $_GET['semester'] ?? '';
$isGuru = ($_SESSION['role'] ?? '') === 'guru';

$sql = 'SELECT n.*, s.nama AS nama_siswa, s.nis, m.nama_mapel, m.kkm, k.nama_kelas
        FROM nilai n
        JOIN siswa s ON s.id = n.siswa_id
        JOIN mapel m ON m.id = n.mapel_id
        LEFT JOIN kelas k ON k.id = s.kelas_id
        WHERE 1=1';
$params = [];

if (isSiswaRole()) {
    $sql .= ' AND n.siswa_id = ?';
    $params[] = currentSiswaId();
} elseif ($kelasFilter > 0) {
    $sql .= ' AND s.kelas_id = ?';
    $params[] = $kelasFilter;
}
// Guru hanya melihat nilai mapel yang diampunya.
if ($isGuru) {
    $sql .= ' AND m.guru_id = ?';
    $params[] = currentGuruId();
}
if ($mapelFilter > 0) {
    $sql .= ' AND n.mapel_id = ?';
    $params[] = $mapelFilter;
}
if ($semesterFilter !== '') {
    $sql .= ' AND n.semester = ?';
    $params[] = $semesterFilter;
}
$sql .= ' ORDER BY n.created_at DESC';

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$nilaiList = $stmt->fetchAll();

$kelasOptions = $pdo->query('SELECT id, nama_kelas FROM kelas ORDER BY nama_kelas')->fetchAll();
if (isSiswaRole()) {
    $stmt = $pdo->prepare('SELECT id, nama_mapel FROM mapel WHERE id IN (SELECT mapel_id FROM jadwal WHERE kelas_id = ?) ORDER BY nama_mapel');
    $stmt->execute([currentSiswaKelasId()]);
    $mapelOptions = $stmt->fetchAll();
} elseif ($isGuru) {
    $stmt = $pdo->prepare('SELECT id, nama_mapel FROM mapel WHERE guru_id = ? ORDER BY nama_mapel');
    $stmt->execute([currentGuruId()]);
    $mapelOptions = $stmt->fetchAll();
} else {
    $mapelOptions = $pdo->query('SELECT id, nama_mapel FROM mapel ORDER BY nama_mapel')->fetchAll();
}

$pageTitle = 'Nilai';
$pageSub = 'Kelola nilai akademik siswa';
$activePage = 'nilai';
$base = '../';
require __DIR__ . '/../includes/header.php';
?>

<div class="card neu">
    <div class="card-header">
        <h2>Daftar Nilai</h2>
        <div class="btn-row">
            <a href="laporan.php" class="btn"><?= icon('print', 16) ?> Laporan Nilai</a>
            <?php if ($canTambah): ?><a href="create.php" class="btn btn-primary">+ Input Nilai</a><?php endif; ?>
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
        <select name="mapel_id" class="form-control">
            <option value="0"><?= $isGuru ? 'Semua Mapel Saya' : 'Semua Mapel' ?></option>
            <?php foreach ($mapelOptions as $m): ?>
                <option value="<?= (int) $m['id'] ?>" <?= $mapelFilter === (int) $m['id'] ? 'selected' : '' ?>><?= e($m['nama_mapel']) ?></option>
            <?php endforeach; ?>
        </select>
        <select name="semester" class="form-control">
            <option value="">Semua Semester</option>
            <option value="Ganjil" <?= $semesterFilter === 'Ganjil' ? 'selected' : '' ?>>Ganjil</option>
            <option value="Genap" <?= $semesterFilter === 'Genap' ? 'selected' : '' ?>>Genap</option>
        </select>
        <button type="submit" class="btn">Filter</button>
        <?php if ($kelasFilter || $mapelFilter || $semesterFilter): ?><a href="index.php" class="btn">Reset</a><?php endif; ?>
    </form>

    <?php if (empty($nilaiList)): ?>
        <div class="empty-state"><div class="icon"><?= icon('nilai', 24) ?></div>Belum ada data nilai.</div>
    <?php else: ?>
    <div class="table-wrap">
        <table class="neu-table">
            <thead>
            <tr>
                <th>Siswa</th>
                <th>Kelas</th>
                <th>Mapel</th>
                <th>Jenis</th>
                <th>Nilai</th>
                <th>KKM</th>
                <th>Semester</th>
                <th>T.A.</th>
                <th class="text-right">Aksi</th>
            </tr>
            </thead>
            <tbody>
            <?php foreach ($nilaiList as $n): ?>
            <tr>
                <td>
                    <div class="table-avatar">
                        <div class="avatar-sm"><?= e(inisialNama($n['nama_siswa'])) ?></div>
                        <div>
                            <div class="name"><?= e($n['nama_siswa']) ?></div>
                            <div class="text-muted" style="font-size:11.5px;"><?= e($n['nis']) ?></div>
                        </div>
                    </div>
                </td>
                <td><?= $n['nama_kelas'] ? '<span class="badge badge-info">' . e($n['nama_kelas']) . '</span>' : '-' ?></td>
                <td><?= e($n['nama_mapel']) ?></td>
                <td><span class="badge badge-info"><?= e($n['jenis_nilai']) ?></span></td>
                <td>
                    <?php
                        $nilaiVal = (float) $n['nilai'];
                        $kkmVal = (int) $n['kkm'];
                        $badgeClass = $nilaiVal >= $kkmVal ? 'badge-success' : 'badge-danger';
                    ?>
                    <span class="badge <?= $badgeClass ?>"><?= e(formatNilai($n['nilai'])) ?></span>
                </td>
                <td class="text-muted"><?= $kkmVal ?></td>
                <td><?= e($n['semester']) ?></td>
                <td><?= e($n['tahun_ajaran']) ?></td>
                <td class="text-right">
                    <div class="btn-row" style="justify-content:flex-end;">
                        <?php if ($canEdit): ?>
                        <a href="edit.php?id=<?= (int) $n['id'] ?>" class="icon-btn" title="Edit"><?= icon('edit', 16) ?></a>
                        <?php endif; ?>
                        <?php if ($canHapus): ?>
                        <form method="post" action="delete.php" style="display:inline;"
                              data-confirm="Yakin ingin menghapus nilai <?= e($n['jenis_nilai']) ?> <?= e($n['nama_mapel']) ?> milik &quot;<?= e($n['nama_siswa']) ?>&quot;? Tindakan ini permanen.">
                            <input type="hidden" name="csrf_token" value="<?= e(csrfToken()) ?>">
                            <input type="hidden" name="id" value="<?= (int) $n['id'] ?>">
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
