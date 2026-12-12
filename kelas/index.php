<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

requireLogin('../index.php');
requireMenuAccess('kelas', 'view');
$canTambah = canAccessMenu('kelas', 'tambah');
$canEdit = canAccessMenu('kelas', 'edit');
$canHapus = canAccessMenu('kelas', 'hapus');

$pdo = getDbConnection();

$kelasList = $pdo->query(
    'SELECT k.*, g.nama AS nama_wali,
        (SELECT COUNT(*) FROM siswa s WHERE s.kelas_id = k.id) AS jumlah_siswa
     FROM kelas k
     LEFT JOIN guru g ON g.id = k.wali_kelas_id
     ORDER BY k.nama_kelas'
)->fetchAll();

$pageTitle = 'Data Kelas';
$pageSub = 'Kelola data kelas dan wali kelas';
$activePage = 'kelas';
$base = '../';
require __DIR__ . '/../includes/header.php';
?>

<div class="card neu">
    <div class="card-header">
        <h2>Daftar Kelas</h2>
        <?php if ($canTambah): ?><a href="create.php" class="btn btn-primary">+ Tambah Kelas</a><?php endif; ?>
    </div>

    <?php if (empty($kelasList)): ?>
        <div class="empty-state"><div class="icon"><?= icon('kelas', 24) ?></div>Belum ada data kelas.</div>
    <?php else: ?>
    <div class="table-wrap">
        <table class="neu-table">
            <thead>
            <tr>
                <th>Nama Kelas</th>
                <th>Tingkat</th>
                <th>Wali Kelas</th>
                <th>Jumlah Siswa</th>
                <th class="text-right">Aksi</th>
            </tr>
            </thead>
            <tbody>
            <?php foreach ($kelasList as $k): ?>
            <tr>
                <td>
                    <div class="table-avatar">
                        <div class="avatar-sm icon-square"><?= icon('kelas', 16) ?></div>
                        <span class="name"><?= e($k['nama_kelas']) ?></span>
                    </div>
                </td>
                <td><?= e($k['tingkat'] ?: '-') ?></td>
                <td><?= e($k['nama_wali'] ?: '-') ?></td>
                <td><span class="badge badge-info"><?= (int) $k['jumlah_siswa'] ?> siswa</span></td>
                <td class="text-right">
                    <div class="btn-row" style="justify-content:flex-end;">
                        <?php if ($canEdit): ?>
                        <a href="edit.php?id=<?= (int) $k['id'] ?>" class="icon-btn" title="Edit"><?= icon('edit', 16) ?></a>
                        <?php endif; ?>
                        <?php if ($canHapus): ?>
                        <form method="post" action="delete.php" style="display:inline;"
                              data-confirm="Yakin ingin menghapus kelas &quot;<?= e($k['nama_kelas']) ?>&quot;? Tindakan ini permanen.">
                            <input type="hidden" name="csrf_token" value="<?= e(csrfToken()) ?>">
                            <input type="hidden" name="id" value="<?= (int) $k['id'] ?>">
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
