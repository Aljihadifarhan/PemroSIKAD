<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

requireLogin('../index.php');
requireMenuAccess('mapel', 'view');
$canTambah = canAccessMenu('mapel', 'tambah');
$canEdit = canAccessMenu('mapel', 'edit');
$canHapus = canAccessMenu('mapel', 'hapus');

$pdo = getDbConnection();

// Siswa hanya melihat mapel yang dijadwalkan di kelasnya sendiri.
$sql = 'SELECT m.*, g.nama AS nama_guru
        FROM mapel m
        LEFT JOIN guru g ON g.id = m.guru_id';
$params = [];
if (isSiswaRole()) {
    $sql .= ' WHERE m.id IN (SELECT mapel_id FROM jadwal WHERE kelas_id = ?)';
    $params[] = currentSiswaKelasId();
}
$sql .= ' ORDER BY m.nama_mapel';
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$mapelList = $stmt->fetchAll();

$pageTitle = 'Mata Pelajaran';
$pageSub = 'Kelola data mata pelajaran';
$activePage = 'mapel';
$base = '../';
require __DIR__ . '/../includes/header.php';
?>

<div class="card neu">
    <div class="card-header">
        <h2>Daftar Mata Pelajaran</h2>
        <?php if ($canTambah): ?><a href="create.php" class="btn btn-primary">+ Tambah Mapel</a><?php endif; ?>
    </div>

    <?php if (empty($mapelList)): ?>
        <div class="empty-state"><div class="icon"><?= icon('mapel', 24) ?></div>Belum ada data mata pelajaran.</div>
    <?php else: ?>
    <div class="table-wrap">
        <table class="neu-table">
            <thead>
            <tr>
                <th>Kode</th>
                <th>Nama Mapel</th>
                <th>Guru Pengampu</th>
                <th>KKM</th>
                <th class="text-right">Aksi</th>
            </tr>
            </thead>
            <tbody>
            <?php foreach ($mapelList as $m): ?>
            <tr>
                <td><?= e($m['kode_mapel']) ?></td>
                <td>
                    <div class="table-avatar">
                        <div class="avatar-sm icon-square"><?= icon('mapel', 16) ?></div>
                        <span class="name"><?= e($m['nama_mapel']) ?></span>
                    </div>
                </td>
                <td><?= e($m['nama_guru'] ?: '-') ?></td>
                <td><span class="badge badge-warning"><?= (int) $m['kkm'] ?></span></td>
                <td class="text-right">
                    <div class="btn-row" style="justify-content:flex-end;">
                        <?php if ($canEdit): ?>
                        <a href="edit.php?id=<?= (int) $m['id'] ?>" class="icon-btn" title="Edit"><?= icon('edit', 16) ?></a>
                        <?php endif; ?>
                        <?php if ($canHapus): ?>
                        <form method="post" action="delete.php" style="display:inline;"
                              data-confirm="Yakin ingin menghapus mata pelajaran &quot;<?= e($m['nama_mapel']) ?>&quot;? Tindakan ini permanen.">
                            <input type="hidden" name="csrf_token" value="<?= e(csrfToken()) ?>">
                            <input type="hidden" name="id" value="<?= (int) $m['id'] ?>">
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
