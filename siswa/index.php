<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

requireLogin('../index.php');
requireMenuAccess('siswa', 'view');
$canTambah = canAccessMenu('siswa', 'tambah');
$canEdit = canAccessMenu('siswa', 'edit');
$canHapus = canAccessMenu('siswa', 'hapus');

$pdo = getDbConnection();

$search = trim($_GET['q'] ?? '');
$kelasFilter = (int) ($_GET['kelas_id'] ?? 0);
$statusFilter = in_array($_GET['status'] ?? '', ['Aktif', 'Nonaktif'], true) ? $_GET['status'] : '';

$sql = 'SELECT s.*, k.nama_kelas FROM siswa s LEFT JOIN kelas k ON k.id = s.kelas_id WHERE 1=1';
$params = [];

if ($search !== '') {
    $sql .= ' AND (s.nama LIKE ? OR s.nis LIKE ?)';
    $like = '%' . $search . '%';
    $params[] = $like;
    $params[] = $like;
}
if (isSiswaRole()) {
    $sql .= ' AND s.id = ?';
    $params[] = currentSiswaId();
} elseif ($kelasFilter > 0) {
    $sql .= ' AND s.kelas_id = ?';
    $params[] = $kelasFilter;
}
if ($statusFilter !== '') {
    $sql .= ' AND s.status = ?';
    $params[] = $statusFilter;
}
$sql .= ' ORDER BY s.nama';

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$siswaList = $stmt->fetchAll();

$kelasOptions = $pdo->query('SELECT id, nama_kelas FROM kelas ORDER BY nama_kelas')->fetchAll();

$pageTitle = 'Data Siswa';
$pageSub = 'Kelola data siswa';
$activePage = 'siswa';
$base = '../';
require __DIR__ . '/../includes/header.php';
?>

<div class="card neu">
    <div class="card-header">
        <h2>Daftar Siswa</h2>
        <?php if ($canTambah): ?><a href="create.php" class="btn btn-primary">+ Tambah Siswa</a><?php endif; ?>
    </div>

    <form method="get" class="filter-bar">
        <input type="text" name="q" class="form-control" placeholder="Cari nama / NIS..." value="<?= e($search) ?>">
        <select name="kelas_id" class="form-control">
            <option value="0">Semua Kelas</option>
            <?php foreach ($kelasOptions as $k): ?>
                <option value="<?= (int) $k['id'] ?>" <?= $kelasFilter === (int) $k['id'] ? 'selected' : '' ?>><?= e($k['nama_kelas']) ?></option>
            <?php endforeach; ?>
        </select>
        <select name="status" class="form-control">
            <option value="">Semua Status</option>
            <option value="Aktif" <?= $statusFilter === 'Aktif' ? 'selected' : '' ?>>Aktif</option>
            <option value="Nonaktif" <?= $statusFilter === 'Nonaktif' ? 'selected' : '' ?>>Nonaktif</option>
        </select>
        <button type="submit" class="btn">Filter</button>
        <?php if ($search !== '' || $kelasFilter > 0 || $statusFilter !== ''): ?><a href="index.php" class="btn">Reset</a><?php endif; ?>
    </form>

    <?php if (empty($siswaList)): ?>
        <div class="empty-state"><div class="icon"><?= icon('siswa', 24) ?></div>Belum ada data siswa.</div>
    <?php else: ?>
    <div class="table-wrap">
        <table class="neu-table">
            <thead>
            <tr>
                <th>NIS</th>
                <th>Nama</th>
                <th>Kelas</th>
                <th>Jenis Kelamin</th>
                <th>Status</th>
                <th>Telepon</th>
                <th class="text-right">Aksi</th>
            </tr>
            </thead>
            <tbody>
            <?php foreach ($siswaList as $s): ?>
            <tr>
                <td><?= e($s['nis']) ?></td>
                <td>
                    <div class="table-avatar">
                        <div class="avatar-sm"><?= e(inisialNama($s['nama'])) ?></div>
                        <span class="name"><?= e($s['nama']) ?></span>
                    </div>
                </td>
                <td><?= $s['nama_kelas'] ? '<span class="badge badge-info">' . e($s['nama_kelas']) . '</span>' : '-' ?></td>
                <td><?= $s['jenis_kelamin'] === 'L' ? 'Laki-laki' : 'Perempuan' ?></td>
                <td>
                    <?php if (($s['status'] ?? 'Aktif') === 'Aktif'): ?>
                        <span class="badge badge-success">Aktif</span>
                    <?php else: ?>
                        <span class="badge badge-danger">Nonaktif</span>
                    <?php endif; ?>
                </td>
                <td><?= e($s['telepon'] ?: '-') ?></td>
                <td class="text-right">
                    <div class="btn-row" style="justify-content:flex-end;">
                        <?php if ($canEdit): ?>
                        <a href="edit.php?id=<?= (int) $s['id'] ?>" class="icon-btn" title="Edit"><?= icon('edit', 16) ?></a>
                        <?php endif; ?>
                        <?php if ($canHapus): ?>
                        <form method="post" action="delete.php" style="display:inline;"
                              data-confirm="Yakin ingin menghapus data siswa &quot;<?= e($s['nama']) ?>&quot; (NIS <?= e($s['nis']) ?>)? Tindakan ini akan menghapus data biodata siswa secara permanen.">
                            <input type="hidden" name="csrf_token" value="<?= e(csrfToken()) ?>">
                            <input type="hidden" name="id" value="<?= (int) $s['id'] ?>">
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
