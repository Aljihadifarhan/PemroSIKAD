<?php
// Hak akses menu+aksi per role (guru/siswa), diatur admin lewat modul akses/.
// Admin SELALU akses penuh ke semua menu+aksi (hardcoded, bukan lewat tabel
// role_menu_access) supaya tidak mungkin admin mengunci dirinya sendiri.
// 'dashboard', 'user', dan 'akses' sengaja TIDAK ada di MANAGEABLE_MENUS:
// dashboard selalu terbuka untuk siapa pun yang login, 'user' & 'akses'
// tetap admin-only hardcoded via requireAdmin().

const MANAGEABLE_MENUS = [
    'siswa'   => 'Data Siswa',
    'guru'    => 'Data Guru',
    'kelas'   => 'Data Kelas',
    'mapel'   => 'Mata Pelajaran',
    'jadwal'  => 'Jadwal Pelajaran',
    'nilai'   => 'Nilai',
    'absensi' => 'Absensi',
];

// 'view' menentukan apakah menu itu muncul di sidebar & bisa dibuka sama
// sekali. 'tambah'/'edit'/'hapus' masing-masing menentukan tombol/endpoint
// create.php, edit.php, delete.php (absensi/form.php+save.php dipetakan ke
// 'tambah' karena itu satu form input/upsert, tidak ada edit.php terpisah).
const MENU_ACTIONS = [
    'view'   => 'Lihat',
    'tambah' => 'Tambah',
    'edit'   => 'Edit',
    'hapus'  => 'Hapus',
];

function canAccessMenu(string $menuKey, string $action = 'view'): bool
{
    if (isAdmin()) {
        return true;
    }
    if (!isLoggedIn() || !array_key_exists($menuKey, MANAGEABLE_MENUS) || !array_key_exists($action, MENU_ACTIONS)) {
        return false;
    }

    // Siswa read-only, apa pun isi tabel role_menu_access: semua endpoint
    // tambah/edit/hapus lewat sini, jadi satu aturan menutup semuanya
    // (nilai, absensi, siswa, dst). Seed lama memberi siswa akses tulis penuh.
    if ($action !== 'view' && ($_SESSION['role'] ?? '') === 'siswa') {
        return false;
    }

    $pdo = getDbConnection();
    $stmt = $pdo->prepare('SELECT is_allowed FROM role_menu_access WHERE role = ? AND menu_key = ? AND action = ?');
    $stmt->execute([$_SESSION['role'], $menuKey, $action]);
    $row = $stmt->fetch();

    return $row ? (bool) $row['is_allowed'] : false;
}

// Panggil setelah requireLogin() di setiap file modul yang ada di
// MANAGEABLE_MENUS (lihat pola pemanggilan di guru/index.php dst) dengan
// $action yang sesuai file itu: index.php -> 'view', create.php -> 'tambah',
// edit.php -> 'edit', delete.php -> 'hapus'. Ditolak -> redirect ke
// dashboard + flash pesan, bukan 403 polos, supaya sidebar tetap konsisten
// dengan apa yang sedang dilihat user.
function requireMenuAccess(string $menuKey, string $action = 'view', string $redirectUrl = '../dashboard.php'): void
{
    if (!canAccessMenu($menuKey, $action)) {
        setFlash('danger', 'Anda tidak punya akses untuk aksi ini.');
        header('Location: ' . $redirectUrl);
        exit;
    }
}

// Dipakai di akses/index.php untuk render matrix & akses/save.php untuk
// validasi menu_key yang dikirim — satu sumber kebenaran daftar menu yang
// bisa diatur, supaya tidak ada menu_key liar yang tersimpan ke DB.
function getManageableMenus(): array
{
    return MANAGEABLE_MENUS;
}

// Dipakai di akses/index.php & akses/save.php — satu sumber kebenaran
// daftar aksi yang bisa diatur, supaya tidak ada action liar yang tersimpan.
function getMenuActions(): array
{
    return MENU_ACTIONS;
}

// Role siswa hanya boleh melihat datanya sendiri (kelas, nilai, absensi,
// laporan). Filter dari query string tidak boleh dipercaya untuk role ini:
// setiap halaman baca-data memakai helper di bawah ini, bukan $_GET.
function isSiswaRole(): bool
{
    return isLoggedIn() && ($_SESSION['role'] ?? '') === 'siswa';
}

// Baris siswa milik akun yang sedang login, atau null kalau bukan role siswa
// / akun belum ditautkan ke data siswa.
function currentSiswa(): ?array
{
    static $cache = [];
    if (!isSiswaRole()) {
        return null;
    }
    $userId = (int) $_SESSION['user_id'];
    if (!array_key_exists($userId, $cache)) {
        $stmt = getDbConnection()->prepare('SELECT id, nis, nama, kelas_id FROM siswa WHERE user_id = ? LIMIT 1');
        $stmt->execute([$userId]);
        $cache[$userId] = $stmt->fetch() ?: null;
    }
    return $cache[$userId];
}

// 0 untuk siswa yang belum tertaut: dipakai di WHERE sehingga hasilnya kosong
// (fail closed), bukan jatuh ke "semua data".
function currentSiswaId(): int
{
    return (int) (currentSiswa()['id'] ?? 0);
}

function currentSiswaKelasId(): int
{
    return (int) (currentSiswa()['kelas_id'] ?? 0);
}

// Id guru milik akun login (role guru), atau 0 kalau bukan guru / belum
// tertaut. Dipakai membatasi guru hanya pada mapel yang diampunya.
function currentGuruId(): int
{
    static $cache = [];
    if (($_SESSION['role'] ?? '') !== 'guru') {
        return 0;
    }
    $userId = (int) $_SESSION['user_id'];
    if (!array_key_exists($userId, $cache)) {
        $stmt = getDbConnection()->prepare('SELECT id FROM guru WHERE user_id = ? LIMIT 1');
        $stmt->execute([$userId]);
        $cache[$userId] = (int) $stmt->fetchColumn();
    }
    return $cache[$userId];
}

// Nama hari (sesuai ENUM jadwal.hari) untuk sebuah tanggal Y-m-d; Minggu
// tidak punya jadwal.
function namaHari(string $tanggal): string
{
    return ['', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu', 'Minggu'][(int) date('N', strtotime($tanggal))];
}

// Mapel yang dijadwalkan untuk $kelasId pada hari dari $tanggal, urut jam.
// Guru hanya mendapat mapel yang diampunya; admin mendapat semuanya.
function mapelAbsensiOptions(PDO $pdo, int $kelasId, string $tanggal): array
{
    $sql = 'SELECT m.id, m.nama_mapel, MIN(j.jam_mulai) AS jam_mulai, MAX(j.jam_selesai) AS jam_selesai
            FROM jadwal j JOIN mapel m ON m.id = j.mapel_id
            WHERE j.kelas_id = ? AND j.hari = ?';
    $params = [$kelasId, namaHari($tanggal)];
    if (($_SESSION['role'] ?? '') === 'guru') {
        $sql .= ' AND m.guru_id = ?';
        $params[] = currentGuruId();
    }
    $sql .= ' GROUP BY m.id, m.nama_mapel ORDER BY jam_mulai';
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    return $stmt->fetchAll();
}
