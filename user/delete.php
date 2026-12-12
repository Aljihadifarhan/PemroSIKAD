<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

requireLogin('../index.php');
requireAdmin('../dashboard.php');
requirePost();

$pdo = getDbConnection();
$id = (int) ($_POST['id'] ?? 0);

if ($id === (int) ($_SESSION['user_id'] ?? 0)) {
    setFlash('danger', 'Tidak bisa menghapus akun sendiri.');
    redirectTo('index.php');
}

$stmt = $pdo->prepare('SELECT role FROM users WHERE id = ?');
$stmt->execute([$id]);
$target = $stmt->fetch();

if ($target && $target['role'] === 'admin') {
    $count = (int) $pdo->query("SELECT COUNT(*) FROM users WHERE role = 'admin'")->fetchColumn();
    if ($count <= 1) {
        setFlash('danger', 'Tidak bisa menghapus admin terakhir.');
        redirectTo('index.php');
    }
}

$stmt = $pdo->prepare('DELETE FROM users WHERE id = ?');
$stmt->execute([$id]);

setFlash('success', 'User berhasil dihapus.');
redirectTo('index.php');
