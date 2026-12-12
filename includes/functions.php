<?php
// Helper lintas-modul: escaping output, flash message satu-kali-tampil,
// format tampilan, dan proteksi CSRF. Semua form POST di app ini WAJIB
// pakai csrfToken() saat render + requirePost() saat terima submit
// (lihat contoh di guru/create.php atau modul CRUD lainnya).

// SELALU bungkus setiap output ke HTML dengan e() untuk mencegah XSS,
// termasuk data yang kelihatan "aman" seperti nama/alamat dari database.
function e(?string $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

function setFlash(string $type, string $message): void
{
    $_SESSION['flash'] = ['type' => $type, 'message' => $message];
}

function getFlash(): ?array
{
    if (empty($_SESSION['flash'])) {
        return null;
    }
    $flash = $_SESSION['flash'];
    unset($_SESSION['flash']);
    return $flash;
}

function redirectTo(string $url): void
{
    header('Location: ' . $url);
    exit;
}

function formatTanggal(?string $date): string
{
    if (!$date) {
        return '-';
    }
    $ts = strtotime($date);
    return $ts ? date('d M Y', $ts) : '-';
}

function formatNilai($nilai): string
{
    return number_format((float) $nilai, 2);
}

// Inisial 1-2 huruf dari nama (depan + akhir) untuk avatar bundar di tabel —
// satu sumber kebenaran dipakai di semua modul (siswa, nilai, dashboard)
// supaya tidak ada logika duplikat yang bisa berbeda-beda hasilnya.
function inisialNama(string $nama): string
{
    $nama = trim($nama);
    if ($nama === '') {
        return '?';
    }
    $depan = strtoupper(substr($nama, 0, 1));
    $akhir = strtoupper(substr(strrchr(' ' . $nama, ' '), 1, 1));
    return $depan . ($akhir !== $depan ? $akhir : '');
}

// Satu sumber kebenaran untuk semua ikon di aplikasi — SVG stroke outline
// inline (bukan emoji unicode) supaya tampilannya konsisten di semua
// OS/browser, bukan warna-warni berbeda-beda seperti emoji bawaan sistem.
// $name tidak pernah berasal dari input user, jadi aman dipakai tanpa e().
function icon(string $name, int $size = 20): string
{
    $paths = [
        'dashboard' => '<rect x="3" y="3" width="7" height="9" rx="1.5"/><rect x="14" y="3" width="7" height="5" rx="1.5"/><rect x="14" y="12" width="7" height="9" rx="1.5"/><rect x="3" y="16" width="7" height="5" rx="1.5"/>',
        'siswa'     => '<circle cx="12" cy="8" r="3.5"/><path d="M4.5 20c0-4 3.5-6.5 7.5-6.5s7.5 2.5 7.5 6.5"/>',
        'guru'      => '<path d="M12 4 2 8.5 12 13l10-4.5L12 4Z"/><path d="M6 10.8V16c0 1.8 2.7 3.2 6 3.2s6-1.4 6-3.2v-5.2"/><path d="M21 8.5v6"/>',
        'kelas'     => '<path d="M4 21V7l8-4 8 4v14"/><path d="M4 21h16"/><path d="M9 21v-6h6v6"/><path d="M9 10h.01M15 10h.01M12 10h.01"/>',
        'mapel'     => '<path d="M4 19.5A2.5 2.5 0 0 1 6.5 17H20"/><path d="M6.5 2H20v20H6.5A2.5 2.5 0 0 1 4 19.5v-15A2.5 2.5 0 0 1 6.5 2Z"/><path d="M9 7h7"/>',
        'jadwal'    => '<rect x="3" y="4.5" width="18" height="16" rx="2.5"/><path d="M3 9.5h18"/><path d="M8 2.5v4M16 2.5v4"/><path d="M8 14h2M8 17h2M14 14h2M14 17h2"/>',
        'nilai'     => '<path d="M4 20V10M11 20V4M18 20v-7"/><path d="M2 20h20"/>',
        'absensi'   => '<rect x="4" y="4" width="16" height="17" rx="2.5"/><path d="M9 2.5v3M15 2.5v3"/><path d="m8.5 13 2.3 2.3L15.5 11"/>',
        'user'      => '<circle cx="12" cy="8" r="3.5"/><path d="M4.5 20c0-4 3.5-6.5 7.5-6.5s7.5 2.5 7.5 6.5"/><path d="m16.5 14.5 1.4 1.4 2.6-2.6"/>',
        'akses'     => '<rect x="4.5" y="10.5" width="15" height="10" rx="2.5"/><path d="M8 10.5V7a4 4 0 0 1 8 0v3.5"/><circle cx="12" cy="15" r="1.6"/>',
        'logout'    => '<path d="M15 17v1.5A2.5 2.5 0 0 1 12.5 21h-6A2.5 2.5 0 0 1 4 18.5v-13A2.5 2.5 0 0 1 6.5 3h6A2.5 2.5 0 0 1 15 5.5V7"/><path d="M20 12H9"/><path d="m16 8 4 4-4 4"/>',
        'print'     => '<path d="M7 9V3h10v6"/><rect x="4" y="9" width="16" height="8" rx="1.5"/><path d="M7 14h10v7H7z"/>',
        'search'    => '<circle cx="10.5" cy="10.5" r="6.5"/><path d="m20 20-4.3-4.3"/>',
        'check'     => '<path d="m4 12.5 5 5L20 7"/>',
        'warning'   => '<path d="M12 3 2 20h20L12 3Z"/><path d="M12 9.5v4.5"/><path d="M12 17.2h.01"/>',
        'inbox'     => '<path d="M4 12h4.5l1.5 3h4l1.5-3H20"/><path d="M5.5 5h13l2 7v6a2 2 0 0 1-2 2h-13a2 2 0 0 1-2-2v-6l2-7Z"/>',
        'lock'      => '<rect x="4.5" y="10.5" width="15" height="10" rx="2.5"/><path d="M8 10.5V7a4 4 0 0 1 8 0v3.5"/>',
        'eye'       => '<path d="M2.5 12S6 5 12 5s9.5 7 9.5 7-3.5 7-9.5 7S2.5 12 2.5 12Z"/><circle cx="12" cy="12" r="3"/>',
        'eye-off'   => '<path d="M3 3l18 18"/><path d="M10.6 5.2A10.8 10.8 0 0 1 12 5c6 0 9.5 7 9.5 7a16.3 16.3 0 0 1-3.2 4.2M6.6 6.6C4 8.3 2.5 12 2.5 12s3.5 7 9.5 7a9.6 9.6 0 0 0 4.2-.9"/><path d="M9.9 9.9a3 3 0 0 0 4.2 4.2"/>',
        'chevron-right' => '<path d="m9 6 6 6-6 6"/>',
        'arrow-right'   => '<path d="M5 12h14"/><path d="m13 6 6 6-6 6"/>',
        'edit'      => '<path d="M12 20h9"/><path d="M16.5 3.5a2.1 2.1 0 1 1 3 3L7 19l-4 1 1-4Z"/>',
        'trash'     => '<path d="M4 7h16"/><path d="M10 11v6M14 11v6"/><path d="M6 7l1 13a2 2 0 0 0 2 2h6a2 2 0 0 0 2-2l1-13"/><path d="M9 7V4a1 1 0 0 1 1-1h4a1 1 0 0 1 1 1v3"/>',
        'menu'      => '<path d="M4 7h16"/><path d="M4 12h16"/><path d="M4 17h16"/>',
    ];

    $inner = $paths[$name] ?? $paths['inbox'];

    return '<svg width="' . $size . '" height="' . $size . '" viewBox="0 0 24 24" fill="none" stroke="currentColor" '
        . 'stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">'
        . $inner . '</svg>';
}

function csrfToken(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function verifyCsrf(): bool
{
    $token = $_POST['csrf_token'] ?? '';
    return !empty($token) && !empty($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], $token);
}

// Panggil di awal setiap endpoint yang mengubah data (create/edit/delete.php)
// SEBELUM memproses $_POST. Menolak request non-POST dan CSRF token yang
// tidak cocok/kosong sekaligus, jadi tidak perlu dicek manual di tiap file.
function requirePost(): void
{
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        http_response_code(405);
        exit('Method Not Allowed');
    }
    if (!verifyCsrf()) {
        http_response_code(403);
        exit('Invalid CSRF token');
    }
}

/**
 * Hitung Nilai Akhir dari rata-rata komponen Tugas/UTS/UAS yang tersedia.
 * Bobot: Tugas 30%, UTS 30%, UAS 40%. Kalau salah satu komponen belum
 * diinput, bobot sisanya dinormalisasi ulang supaya tetap total 100%.
 * Dipakai bersama oleh nilai/laporan.php dan dashboard.php supaya rumusnya
 * satu sumber kebenaran — bukan standar kurikulum resmi, murni aturan
 * default aplikasi ini.
 */
function hitungNilaiAkhir(array $komponen): ?float
{
    $bobot = ['Tugas' => 0.3, 'UTS' => 0.3, 'UAS' => 0.4];
    $totalBobot = 0.0;
    $totalNilai = 0.0;
    foreach ($bobot as $jenis => $w) {
        if (isset($komponen[$jenis])) {
            $totalNilai += $komponen[$jenis] * $w;
            $totalBobot += $w;
        }
    }
    if ($totalBobot <= 0) {
        return null;
    }
    return $totalNilai / $totalBobot;
}

function tentukanPredikat(float $nilaiAkhir, int $kkm): string
{
    if ($nilaiAkhir >= $kkm + 15) return 'A';
    if ($nilaiAkhir >= $kkm + 5) return 'B';
    if ($nilaiAkhir >= $kkm) return 'C';
    return 'D';
}

// Password login default untuk akun yang dibuat otomatis saat guru/siswa
// baru didaftarkan (lihat buatAkunLogin()). Sengaja sama untuk semua akun
// baru sesuai kebijakan aplikasi ini — pengguna diarahkan menggantinya
// sendiri setelah login pertama lewat menu ganti password.
const DEFAULT_LOGIN_PASSWORD = '123456';

/**
 * Buat akun login (tabel users) untuk guru/siswa yang baru didaftarkan.
 * Username dipakai dari NIP/NIS (sudah unik di tabel guru/siswa masing-
 * masing), password memakai DEFAULT_LOGIN_PASSWORD, role sesuai $role.
 * Mengembalikan id user baru, atau null kalau username (NIP/NIS) itu
 * sudah dipakai username lain di tabel users (mis. bentrok dengan admin).
 */
function buatAkunLogin(PDO $pdo, string $username, string $namaLengkap, string $role): ?int
{
    $check = $pdo->prepare('SELECT COUNT(*) FROM users WHERE username = ?');
    $check->execute([$username]);
    if ($check->fetchColumn() > 0) {
        return null;
    }

    $hash = password_hash(DEFAULT_LOGIN_PASSWORD, PASSWORD_BCRYPT, ['cost' => 12]);
    $stmt = $pdo->prepare('INSERT INTO users (username, password, nama_lengkap, role) VALUES (?, ?, ?, ?)');
    $stmt->execute([$username, $hash, $namaLengkap, $role]);

    return (int) $pdo->lastInsertId();
}

/** Sinkronkan username & nama_lengkap akun login saat NIP/NIS/nama guru/siswa diedit. */
function syncAkunLogin(PDO $pdo, ?int $userId, string $username, string $namaLengkap): void
{
    if ($userId === null) {
        return;
    }
    $stmt = $pdo->prepare('UPDATE users SET username = ?, nama_lengkap = ? WHERE id = ?');
    $stmt->execute([$username, $namaLengkap, $userId]);
}

/** Hapus akun login yang terhubung ke guru/siswa yang dihapus (kalau ada). */
function hapusAkunLogin(PDO $pdo, ?int $userId): void
{
    if ($userId === null) {
        return;
    }
    $stmt = $pdo->prepare('DELETE FROM users WHERE id = ?');
    $stmt->execute([$userId]);
}

/** Kelompokkan baris nilai per (siswa,mapel) -> ['Tugas'=>avg,'UTS'=>avg,'UAS'=>avg]. */
function kelompokkanNilaiPerEntitas(array $rows, string $groupKey): array
{
    $byEntity = [];
    foreach ($rows as $r) {
        $key = $r[$groupKey];
        $byEntity[$key]['info'] = $r;
        $byEntity[$key]['komponen'][$r['jenis_nilai']][] = (float) $r['nilai'];
    }
    foreach ($byEntity as &$m) {
        $avg = [];
        foreach ($m['komponen'] as $jenis => $vals) {
            $avg[$jenis] = array_sum($vals) / count($vals);
        }
        $m['komponen_avg'] = $avg;
    }
    unset($m);
    return $byEntity;
}
