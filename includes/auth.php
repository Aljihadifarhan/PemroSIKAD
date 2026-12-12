<?php
// Auth berbasis PHP session biasa (bukan JWT/SSO) — cocok untuk aplikasi
// mandiri single-server seperti ini. Setiap halaman yang butuh login WAJIB
// require_once file ini lalu panggil requireLogin() di baris paling atas,
// SEBELUM query/output apa pun (lihat pola di modul guru/siswa/kelas/dst).

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/functions.php';
require_once __DIR__ . '/access.php';

function isLoggedIn(): bool
{
    return isset($_SESSION['user_id']);
}

// $loginUrl relatif terhadap pemanggil: root pages pakai 'index.php',
// modul satu level (siswa/, guru/, dst.) pakai '../index.php'.
function requireLogin(string $loginUrl = 'index.php'): void
{
    if (!isLoggedIn()) {
        header('Location: ' . $loginUrl);
        exit;
    }
}

function isAdmin(): bool
{
    return isLoggedIn() && ($_SESSION['role'] ?? '') === 'admin';
}

// Panggil setelah requireLogin() di halaman yang khusus admin (mis. manajemen
// user). Non-admin yang sudah login diarahkan ke dashboard, bukan ke login.
function requireAdmin(string $redirectUrl = 'dashboard.php'): void
{
    if (!isAdmin()) {
        header('Location: ' . $redirectUrl);
        exit;
    }
}

function currentUser(): ?array
{
    if (!isLoggedIn()) {
        return null;
    }

    return [
        'id' => $_SESSION['user_id'],
        'username' => $_SESSION['username'],
        'nama_lengkap' => $_SESSION['nama_lengkap'],
        'role' => $_SESSION['role'],
    ];
}

function attemptLogin(string $username, string $password): bool
{
    $pdo = getDbConnection();
    $stmt = $pdo->prepare('SELECT * FROM users WHERE username = ? LIMIT 1');
    $stmt->execute([$username]);
    $user = $stmt->fetch();

    if (!$user || !password_verify($password, $user['password'])) {
        return false;
    }

    session_regenerate_id(true);
    $_SESSION['user_id'] = $user['id'];
    $_SESSION['username'] = $user['username'];
    $_SESSION['nama_lengkap'] = $user['nama_lengkap'];
    $_SESSION['role'] = $user['role'];

    return true;
}

function doLogout(): void
{
    $_SESSION = [];
    session_destroy();
}
