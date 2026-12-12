<?php
/**
 * Expects before include:
 *   $base       - '' for root pages, '../' for module pages
 *   $activePage - key matching nav item (dashboard, siswa, guru, kelas, mapel, nilai, absensi, user, akses)
 *   $pageTitle  - heading shown in topbar
 *   $pageSub    - optional subheading
 *
 * Tambah menu baru: tambahkan satu entri ke $allNavItems dan $navCategory di
 * bawah (key harus sama dengan $activePage yang dipakai modul tersebut), lalu
 * set $activePage di tiap file PHP modul itu. Kalau menu itu perlu diatur
 * per-role (bukan admin-only hardcoded), daftarkan juga key-nya di
 * MANAGEABLE_MENUS (includes/access.php) supaya nav ini otomatis
 * menyaringnya lewat canAccessMenu().
 */
$base = $base ?? '';
$activePage = $activePage ?? '';
$pageTitle = $pageTitle ?? 'Dashboard';
$pageSub = $pageSub ?? '';
$user = currentUser();

$allNavItems = [
    'dashboard' => ['label' => 'Dashboard', 'icon' => 'dashboard', 'url' => $base . 'dashboard.php'],
    'siswa'     => ['label' => 'Data Siswa', 'icon' => 'siswa', 'url' => $base . 'siswa/index.php'],
    'guru'      => ['label' => 'Data Guru', 'icon' => 'guru', 'url' => $base . 'guru/index.php'],
    'kelas'     => ['label' => 'Data Kelas', 'icon' => 'kelas', 'url' => $base . 'kelas/index.php'],
    'mapel'     => ['label' => 'Mata Pelajaran', 'icon' => 'mapel', 'url' => $base . 'mapel/index.php'],
    'jadwal'    => ['label' => 'Jadwal Pelajaran', 'icon' => 'jadwal', 'url' => $base . 'jadwal/index.php'],
    'nilai'     => ['label' => 'Nilai', 'icon' => 'nilai', 'url' => $base . 'nilai/index.php'],
    'absensi'   => ['label' => 'Absensi', 'icon' => 'absensi', 'url' => $base . 'absensi/index.php'],
];

// Dipakai untuk mengelompokkan sidebar jadi beberapa section (lihat Stitch
// mockup: Utama / Data Master / Akademik) dan untuk breadcrumb di topbar.
$navCategory = [
    'dashboard' => 'Utama',
    'siswa'     => 'Data Master',
    'guru'      => 'Data Master',
    'kelas'     => 'Data Master',
    'mapel'     => 'Data Master',
    'jadwal'    => 'Akademik',
    'nilai'     => 'Akademik',
    'absensi'   => 'Akademik',
];

// Dashboard selalu tampil; menu lain di MANAGEABLE_MENUS disaring lewat
// canAccessMenu() (role guru/siswa diatur admin via akses/, admin selalu
// penuh) supaya sidebar konsisten dengan requireMenuAccess() di tiap modul.
$navItems = ['dashboard' => $allNavItems['dashboard']];
foreach (getManageableMenus() as $key => $label) {
    if (canAccessMenu($key)) {
        $navItems[$key] = $allNavItems[$key];
    }
}

$navGroups = [];
foreach ($navItems as $key => $item) {
    $cat = $navCategory[$key] ?? 'Utama';
    $navGroups[$cat][$key] = $item;
}

// Nilai sudah di-manage lewat menu 'nilai' (Akademik); Laporan Nilai cuma
// tampilan rekap dari data yang sama, jadi dipagari permission 'nilai' yang
// sama juga, bukan menu terpisah di tabel akses.
if (canAccessMenu('nilai')) {
    $navGroups['Laporan']['laporan-nilai'] = ['label' => 'Laporan Nilai', 'icon' => 'print', 'url' => $base . 'nilai/laporan.php'];
}
$navCategory['laporan-nilai'] = 'Laporan';

$adminNavItems = [];
if (isAdmin()) {
    $adminNavItems['user'] = ['label' => 'Manajemen User', 'icon' => 'user', 'url' => $base . 'user/index.php'];
    $adminNavItems['akses'] = ['label' => 'Hak Akses', 'icon' => 'akses', 'url' => $base . 'akses/index.php'];
}
if ($adminNavItems) {
    $navGroups['Administrasi'] = $adminNavItems;
}

$breadcrumbCategory = $navCategory[$activePage] ?? $adminNavItems[$activePage] ?? null;
if ($activePage === 'user' || $activePage === 'akses') {
    $breadcrumbCategory = 'Administrasi';
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<meta name="robots" content="noindex, nofollow">
<title><?= e($pageTitle) ?> &middot; SIKAD</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="<?= e($base) ?>assets/css/style.css">
</head>
<body>
<div class="app-shell">
    <aside class="sidebar">
        <div class="brand">
            <div class="logo">S</div>
            <div>
                <div class="title">SIKAD</div>
                <div class="subtitle">Sistem Informasi Akademik</div>
            </div>
        </div>
        <?php foreach ($navGroups as $groupLabel => $items): ?>
        <div class="nav-section" data-group="<?= e($groupLabel) ?>">
            <button type="button" class="nav-label" aria-expanded="true">
                <span><?= e($groupLabel) ?></span>
                <span class="chevron"><?= icon('chevron-right', 12) ?></span>
            </button>
            <nav>
                <?php foreach ($items as $key => $item): ?>
                <a href="<?= e($item['url']) ?>" class="<?= $activePage === $key ? 'active' : '' ?>">
                    <span class="icon"><?= icon($item['icon']) ?></span>
                    <span class="label"><?= e($item['label']) ?></span>
                </a>
                <?php endforeach; ?>
            </nav>
        </div>
        <?php endforeach; ?>
    </aside>
    <main class="main">
        <div class="topbar-row">
            <button type="button" id="sidebarToggle" class="icon-btn" title="Tampilkan/sembunyikan menu" aria-label="Tampilkan/sembunyikan menu"><?= icon('menu', 18) ?></button>
            <form class="topbar-search" method="get" action="<?= e($base) ?>siswa/index.php">
                <span class="icon"><?= icon('search', 18) ?></span>
                <input type="text" name="q" placeholder="Cari nama atau NIS siswa...">
            </form>
            <div class="user-chip">
                <a href="<?= e($base) ?>profile/index.php" class="user-chip-link" title="Profil Saya">
                    <div class="avatar"><?= e(strtoupper(substr($user['nama_lengkap'] ?? '?', 0, 1))) ?></div>
                    <div>
                        <div class="name"><?= e($user['nama_lengkap'] ?? '') ?></div>
                        <div class="role"><?= e($user['role'] ?? '') ?></div>
                    </div>
                </a>
                <a href="<?= e($base) ?>logout.php" class="icon-btn" title="Keluar"><?= icon('logout', 16) ?></a>
            </div>
        </div>
        <div class="topbar">
            <div>
                <?php if ($breadcrumbCategory): ?>
                <div class="breadcrumb">
                    <span><?= e($breadcrumbCategory) ?></span>
                    <span class="sep"><?= icon('chevron-right', 13) ?></span>
                    <span class="current"><?= e($pageTitle) ?></span>
                </div>
                <?php endif; ?>
                <h1><?= e($pageTitle) ?></h1>
                <?php if ($pageSub): ?><div class="page-sub"><?= e($pageSub) ?></div><?php endif; ?>
            </div>
        </div>
        <?php $flash = getFlash(); ?>
        <?php if ($flash): ?>
            <div class="alert alert-<?= e($flash['type']) ?>">
                <?= icon($flash['type'] === 'success' ? 'check' : 'warning', 18) ?>
                <span><?= e($flash['message']) ?></span>
            </div>
        <?php endif; ?>
