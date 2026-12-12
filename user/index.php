<?php
// Modul manajemen akun login (tabel users: admin/guru/siswa). Mengikuti pola
// CRUD yang sama dengan guru/siswa/dst (lihat komentar di guru/index.php),
// ditambah satu hal khusus: khusus admin (requireAdmin()), karena modul ini
// bisa membuat/menghapus akun login siapa pun.
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

requireLogin('../index.php');
requireAdmin('../dashboard.php');

$pdo = getDbConnection();

$search = trim($_GET['q'] ?? '');
$roleFilter = $_GET['role'] ?? '';
$roleFilter = in_array($roleFilter, ['admin', 'guru', 'siswa'], true) ? $roleFilter : '';

$where = [];
$params = [];
if ($search !== '') {
    $where[] = '(username LIKE ? OR nama_lengkap LIKE ?)';
    $like = '%' . $search . '%';
    $params[] = $like;
    $params[] = $like;
}
if ($roleFilter !== '') {
    $where[] = 'role = ?';
    $params[] = $roleFilter;
}
$sql = 'SELECT * FROM users';
if ($where) {
    $sql .= ' WHERE ' . implode(' AND ', $where);
}
$sql .= ' ORDER BY nama_lengkap';
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$userList = $stmt->fetchAll();

$roleLabel = ['admin' => 'Admin', 'guru' => 'Guru', 'siswa' => 'Siswa'];
$roleBadge = ['admin' => 'badge-info', 'guru' => 'badge-warning', 'siswa' => 'badge-success'];

$pageTitle = 'Manajemen User';
$pageSub = 'Kelola akun login untuk admin, guru, dan siswa';
$activePage = 'user';
$base = '../';
require __DIR__ . '/../includes/header.php';
?>

<div class="card neu">
    <div class="card-header">
        <h2>Daftar User</h2>
        <a href="create.php" class="btn btn-primary">+ Tambah User</a>
    </div>

    <form method="get" class="filter-bar">
        <input type="text" name="q" class="form-control" placeholder="Cari username / nama..." value="<?= e($search) ?>">
        <select name="role" class="form-control">
            <option value="">Semua Role</option>
            <option value="admin" <?= $roleFilter === 'admin' ? 'selected' : '' ?>>Admin</option>
            <option value="guru" <?= $roleFilter === 'guru' ? 'selected' : '' ?>>Guru</option>
            <option value="siswa" <?= $roleFilter === 'siswa' ? 'selected' : '' ?>>Siswa</option>
        </select>
        <button type="submit" class="btn">Cari</button>
        <?php if ($search !== '' || $roleFilter !== ''): ?><a href="index.php" class="btn">Reset</a><?php endif; ?>
    </form>

    <?php if (empty($userList)): ?>
        <div class="empty-state"><div class="icon"><?= icon('user', 24) ?></div>Belum ada data user.</div>
    <?php else: ?>
    <div class="table-wrap">
        <table class="neu-table">
            <thead>
            <tr>
                <th>Username</th>
                <th>Nama Lengkap</th>
                <th>Role</th>
                <th>Dibuat</th>
                <th class="text-right">Aksi</th>
            </tr>
            </thead>
            <tbody>
            <?php foreach ($userList as $u): ?>
            <tr>
                <td><?= e($u['username']) ?></td>
                <td>
                    <div class="table-avatar">
                        <div class="avatar-sm"><?= e(inisialNama($u['nama_lengkap'])) ?></div>
                        <span class="name"><?= e($u['nama_lengkap']) ?></span>
                    </div>
                </td>
                <td><span class="badge <?= $roleBadge[$u['role']] ?? 'badge-info' ?>"><?= e($roleLabel[$u['role']] ?? $u['role']) ?></span></td>
                <td><?= formatTanggal($u['created_at']) ?></td>
                <td class="text-right">
                    <div class="btn-row" style="justify-content:flex-end;">
                        <a href="edit.php?id=<?= (int) $u['id'] ?>" class="icon-btn" title="Edit"><?= icon('edit', 16) ?></a>
                        <?php if ((int) $u['id'] !== (int) ($_SESSION['user_id'] ?? 0)): ?>
                        <form method="post" action="delete.php" style="display:inline;"
                              data-confirm="Yakin ingin menghapus user &quot;<?= e($u['username']) ?>&quot;? Tindakan ini permanen.">
                            <input type="hidden" name="csrf_token" value="<?= e(csrfToken()) ?>">
                            <input type="hidden" name="id" value="<?= (int) $u['id'] ?>">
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
