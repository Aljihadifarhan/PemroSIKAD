<?php
// Modul "Hak Akses": matrix centang menu+aksi (Lihat/Tambah/Edit/Hapus)
// mana yang boleh dipakai role guru dan siswa (tabel role_menu_access).
// Khusus admin — lihat komentar di includes/access.php untuk kenapa admin
// sendiri tidak lewat tabel ini.
require_once __DIR__ . '/../includes/auth.php';

requireLogin('../index.php');
requireAdmin('../dashboard.php');

$pdo = getDbConnection();
$menus = getManageableMenus();
$actions = getMenuActions();
$roles = ['guru' => 'Guru', 'siswa' => 'Siswa'];

$rows = $pdo->query('SELECT role, menu_key, action, is_allowed FROM role_menu_access')->fetchAll();
$access = [];
foreach ($rows as $row) {
    $access[$row['role']][$row['menu_key']][$row['action']] = (bool) $row['is_allowed'];
}
?>
<?php
$pageTitle = 'Hak Akses Menu';
$pageSub = 'Atur menu & aksi (lihat/tambah/edit/hapus) yang boleh dipakai role guru dan siswa';
$activePage = 'akses';
$base = '../';
require __DIR__ . '/../includes/header.php';
?>

<?php $roleIcon = ['guru' => 'guru', 'siswa' => 'siswa']; ?>
<?php foreach ($roles as $roleKey => $roleLabel): ?>
<div class="card neu" style="margin-bottom:20px;">
    <div class="card-header">
        <h2><span class="role-icon"><?= icon($roleIcon[$roleKey] ?? 'user', 18) ?></span>Hak Akses Role: <?= e($roleLabel) ?></h2>
    </div>

    <form method="post" action="save.php">
        <input type="hidden" name="csrf_token" value="<?= e(csrfToken()) ?>">
        <input type="hidden" name="role" value="<?= e($roleKey) ?>">
        <div class="table-wrap">
            <table class="neu-table">
                <thead>
                <tr>
                    <th>Menu</th>
                    <?php foreach ($actions as $actionLabel): ?>
                        <th class="text-center"><?= e($actionLabel) ?></th>
                    <?php endforeach; ?>
                </tr>
                </thead>
                <tbody>
                <?php foreach ($menus as $menuKey => $menuLabel): ?>
                <tr>
                    <td><span class="menu-label"><span class="icon"><?= icon($menuKey, 16) ?></span><?= e($menuLabel) ?></span></td>
                    <?php foreach (array_keys($actions) as $actionKey): ?>
                    <td class="text-center">
                        <label class="neu-checkbox">
                            <input type="checkbox" name="access[<?= e($menuKey) ?>][]" value="<?= e($actionKey) ?>"
                                <?= !empty($access[$roleKey][$menuKey][$actionKey]) ? 'checked' : '' ?>>
                            <span class="box"></span>
                        </label>
                    </td>
                    <?php endforeach; ?>
                </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <div class="btn-row">
            <button type="submit" class="btn btn-primary">Simpan Hak Akses <?= e($roleLabel) ?></button>
        </div>
    </form>
</div>
<?php endforeach; ?>

<div class="card neu" style="display:flex; align-items:center; gap:10px; color:var(--text-muted); font-size:13.5px;">
    <span style="color:var(--primary); display:flex;"><?= icon('check', 18) ?></span>
    <span>Admin selalu akses penuh ke semua menu dan semua aksi — tidak diatur lewat halaman ini.</span>
</div>

<?php require __DIR__ . '/../includes/footer.php'; ?>
