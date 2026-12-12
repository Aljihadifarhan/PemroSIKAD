<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

// Halaman personal: setiap user yang login (admin/guru/siswa) boleh buka,
// tidak lewat requireMenuAccess() karena ini bukan menu MANAGEABLE_MENUS —
// hanya mengubah akun & data diri milik sendiri, bukan data master.
requireLogin('../index.php');

$pdo = getDbConnection();
$userId = (int) ($_SESSION['user_id'] ?? 0);

$stmt = $pdo->prepare('SELECT * FROM users WHERE id = ?');
$stmt->execute([$userId]);
$userRow = $stmt->fetch();

if (!$userRow) {
    redirectTo('../logout.php');
}

// Guru/siswa punya baris data diri terpisah (lihat guru/siswa.user_id) yang
// dibuat otomatis saat akun didaftarkan — admin tidak, jadi $linked null.
$linkedTable = null;
$linked = null;
if ($userRow['role'] === 'guru') {
    $linkedTable = 'guru';
    $stmt = $pdo->prepare('SELECT * FROM guru WHERE user_id = ?');
    $stmt->execute([$userId]);
    $linked = $stmt->fetch() ?: null;
} elseif ($userRow['role'] === 'siswa') {
    $linkedTable = 'siswa';
    $stmt = $pdo->prepare('SELECT * FROM siswa WHERE user_id = ?');
    $stmt->execute([$userId]);
    $linked = $stmt->fetch() ?: null;
}

$dataErrors = [];
$passwordErrors = [];

$profileForm = [
    'nama_lengkap' => $userRow['nama_lengkap'],
    'telepon' => $linked['telepon'] ?? '',
    'alamat' => $linked['alamat'] ?? '',
    'email' => $linked['email'] ?? '',
    'nama_wali' => $linked['nama_wali'] ?? '',
];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['form_action'] ?? '') === 'data') {
    requirePost();

    $profileForm['nama_lengkap'] = trim($_POST['nama_lengkap'] ?? '');
    $profileForm['telepon'] = trim($_POST['telepon'] ?? '');
    $profileForm['alamat'] = trim($_POST['alamat'] ?? '');
    $profileForm['email'] = trim($_POST['email'] ?? '');
    $profileForm['nama_wali'] = trim($_POST['nama_wali'] ?? '');

    if ($profileForm['nama_lengkap'] === '') {
        $dataErrors[] = 'Nama lengkap wajib diisi.';
    }
    if ($linkedTable === 'guru' && $profileForm['email'] !== '' && !filter_var($profileForm['email'], FILTER_VALIDATE_EMAIL)) {
        $dataErrors[] = 'Format email tidak valid.';
    }

    if (empty($dataErrors)) {
        $pdo->beginTransaction();

        $pdo->prepare('UPDATE users SET nama_lengkap = ? WHERE id = ?')
            ->execute([$profileForm['nama_lengkap'], $userId]);

        if ($linkedTable === 'guru' && $linked) {
            $pdo->prepare('UPDATE guru SET nama = ?, telepon = ?, alamat = ?, email = ? WHERE id = ?')
                ->execute([$profileForm['nama_lengkap'], $profileForm['telepon'], $profileForm['alamat'], $profileForm['email'], $linked['id']]);
        } elseif ($linkedTable === 'siswa' && $linked) {
            $pdo->prepare('UPDATE siswa SET nama = ?, telepon = ?, alamat = ?, nama_wali = ? WHERE id = ?')
                ->execute([$profileForm['nama_lengkap'], $profileForm['telepon'], $profileForm['alamat'], $profileForm['nama_wali'], $linked['id']]);
        }

        $pdo->commit();
        $_SESSION['nama_lengkap'] = $profileForm['nama_lengkap'];
        setFlash('success', 'Data diri berhasil diperbarui.');
        redirectTo('index.php');
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['form_action'] ?? '') === 'password') {
    requirePost();

    $currentPassword = (string) ($_POST['current_password'] ?? '');
    $newPassword = (string) ($_POST['new_password'] ?? '');
    $confirmPassword = (string) ($_POST['confirm_password'] ?? '');

    if (!password_verify($currentPassword, $userRow['password'])) {
        $passwordErrors[] = 'Password saat ini salah.';
    }
    if (strlen($newPassword) < 6) {
        $passwordErrors[] = 'Password baru minimal 6 karakter.';
    }
    if ($newPassword !== $confirmPassword) {
        $passwordErrors[] = 'Konfirmasi password baru tidak cocok.';
    }

    if (empty($passwordErrors)) {
        $hash = password_hash($newPassword, PASSWORD_BCRYPT, ['cost' => 12]);
        $pdo->prepare('UPDATE users SET password = ? WHERE id = ?')->execute([$hash, $userId]);
        setFlash('success', 'Password berhasil diganti.');
        redirectTo('index.php');
    }
}

$pageTitle = 'Profil Saya';
$pageSub = 'Ubah data diri dan password akun Anda';
$activePage = 'profile';
$base = '../';
require __DIR__ . '/../includes/header.php';
?>

<div class="card neu" style="max-width:720px;">
    <div class="card-header"><h2>Data Diri</h2></div>

    <?php foreach ($dataErrors as $err): ?>
        <div class="alert alert-danger"><?= icon('warning', 18) ?><span><?= e($err) ?></span></div>
    <?php endforeach; ?>

    <form method="post" action="index.php">
        <input type="hidden" name="csrf_token" value="<?= e(csrfToken()) ?>">
        <input type="hidden" name="form_action" value="data">
        <div class="form-row">
            <div class="form-group">
                <label for="username">Username</label>
                <input type="text" id="username" class="form-control" value="<?= e($userRow['username']) ?>" disabled>
            </div>
            <div class="form-group">
                <label for="nama_lengkap">Nama Lengkap</label>
                <input type="text" id="nama_lengkap" name="nama_lengkap" class="form-control" required value="<?= e($profileForm['nama_lengkap']) ?>">
            </div>
        </div>
        <?php if ($linkedTable): ?>
        <div class="form-row">
            <div class="form-group">
                <label for="telepon">Telepon</label>
                <input type="text" id="telepon" name="telepon" class="form-control" value="<?= e($profileForm['telepon']) ?>">
            </div>
            <?php if ($linkedTable === 'guru'): ?>
            <div class="form-group">
                <label for="email">Email</label>
                <input type="email" id="email" name="email" class="form-control" value="<?= e($profileForm['email']) ?>">
            </div>
            <?php else: ?>
            <div class="form-group">
                <label for="nama_wali">Nama Wali/Orang Tua</label>
                <input type="text" id="nama_wali" name="nama_wali" class="form-control" value="<?= e($profileForm['nama_wali']) ?>">
            </div>
            <?php endif; ?>
        </div>
        <div class="form-group">
            <label for="alamat">Alamat</label>
            <textarea id="alamat" name="alamat" class="form-control"><?= e($profileForm['alamat']) ?></textarea>
        </div>
        <?php endif; ?>
        <div class="btn-row">
            <button type="submit" class="btn btn-primary">Simpan Data Diri</button>
        </div>
    </form>
</div>

<div class="card neu" style="max-width:720px;">
    <div class="card-header"><h2>Ganti Password</h2></div>

    <?php foreach ($passwordErrors as $err): ?>
        <div class="alert alert-danger"><?= icon('warning', 18) ?><span><?= e($err) ?></span></div>
    <?php endforeach; ?>

    <form method="post" action="index.php">
        <input type="hidden" name="csrf_token" value="<?= e(csrfToken()) ?>">
        <input type="hidden" name="form_action" value="password">
        <div class="form-group">
            <label for="current_password">Password Saat Ini</label>
            <input type="password" id="current_password" name="current_password" class="form-control" required autocomplete="current-password">
        </div>
        <div class="form-row">
            <div class="form-group">
                <label for="new_password">Password Baru</label>
                <input type="password" id="new_password" name="new_password" class="form-control" required minlength="6" autocomplete="new-password">
            </div>
            <div class="form-group">
                <label for="confirm_password">Konfirmasi Password Baru</label>
                <input type="password" id="confirm_password" name="confirm_password" class="form-control" required minlength="6" autocomplete="new-password">
            </div>
        </div>
        <div class="btn-row">
            <button type="submit" class="btn btn-primary">Ganti Password</button>
        </div>
    </form>
</div>

<?php require __DIR__ . '/../includes/footer.php'; ?>
