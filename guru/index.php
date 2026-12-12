<?php
// Modul ini (guru/) adalah pola rujukan CRUD yang dipakai ulang persis sama
// di siswa/, kelas/, mapel/, jadwal/, nilai/, dan absensi/:
//   index.php  - list + search/filter via $_GET, tombol ke create/edit/delete
//   create.php - validasi input lalu INSERT, redirect + setFlash saat sukses
//   edit.php   - load row by id, validasi, UPDATE, redirect + setFlash
//   delete.php - requirePost() lalu DELETE, redirect + setFlash (dipanggil
//                dari <form method="post"> di index.php, bukan link GET)
// Untuk menambah modul baru, salin satu set 4 file ini dan sesuaikan nama
// tabel/kolom — jangan menulis ulang dari nol.
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

requireLogin('../index.php');
requireMenuAccess('guru', 'view');
$canTambah = canAccessMenu('guru', 'tambah');
$canEdit = canAccessMenu('guru', 'edit');
$canHapus = canAccessMenu('guru', 'hapus');

$pdo = getDbConnection();

$search = trim($_GET['q'] ?? '');
if ($search !== '') {
    $stmt = $pdo->prepare('SELECT * FROM guru WHERE nama LIKE ? OR nip LIKE ? ORDER BY nama');
    $like = '%' . $search . '%';
    $stmt->execute([$like, $like]);
} else {
    $stmt = $pdo->query('SELECT * FROM guru ORDER BY nama');
}
$guruList = $stmt->fetchAll();

$pageTitle = 'Data Guru';
$pageSub = 'Kelola data guru dan pengajar';
$activePage = 'guru';
$base = '../';
require __DIR__ . '/../includes/header.php';
?>

<div class="card neu">
    <div class="card-header">
        <h2>Daftar Guru</h2>
        <?php if ($canTambah): ?><a href="create.php" class="btn btn-primary">+ Tambah Guru</a><?php endif; ?>
    </div>

    <form method="get" class="filter-bar">
        <input type="text" name="q" class="form-control" placeholder="Cari nama / NIP..." value="<?= e($search) ?>">
        <button type="submit" class="btn">Cari</button>
        <?php if ($search !== ''): ?><a href="index.php" class="btn">Reset</a><?php endif; ?>
    </form>

    <?php if (empty($guruList)): ?>
        <div class="empty-state"><div class="icon"><?= icon('guru', 24) ?></div>Belum ada data guru.</div>
    <?php else: ?>
    <div class="table-wrap">
        <table class="neu-table">
            <thead>
            <tr>
                <th>NIP</th>
                <th>Nama</th>
                <th>Jenis Kelamin</th>
                <th>Telepon</th>
                <th>Email</th>
                <th class="text-right">Aksi</th>
            </tr>
            </thead>
            <tbody>
            <?php foreach ($guruList as $g): ?>
            <tr>
                <td><?= e($g['nip']) ?></td>
                <td>
                    <div class="table-avatar">
                        <div class="avatar-sm"><?= e(inisialNama($g['nama'])) ?></div>
                        <span class="name"><?= e($g['nama']) ?></span>
                    </div>
                </td>
                <td><?= $g['jenis_kelamin'] === 'L' ? 'Laki-laki' : 'Perempuan' ?></td>
                <td><?= e($g['telepon'] ?: '-') ?></td>
                <td><?= e($g['email'] ?: '-') ?></td>
                <td class="text-right">
                    <div class="btn-row" style="justify-content:flex-end;">
                        <?php if ($canEdit): ?>
                        <a href="edit.php?id=<?= (int) $g['id'] ?>" class="icon-btn" title="Edit"><?= icon('edit', 16) ?></a>
                        <?php endif; ?>
                        <?php if ($canHapus): ?>
                        <form method="post" action="delete.php" style="display:inline;"
                              data-confirm="Yakin ingin menghapus data guru &quot;<?= e($g['nama']) ?>&quot; (NIP <?= e($g['nip']) ?>)? Tindakan ini permanen.">
                            <input type="hidden" name="csrf_token" value="<?= e(csrfToken()) ?>">
                            <input type="hidden" name="id" value="<?= (int) $g['id'] ?>">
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
