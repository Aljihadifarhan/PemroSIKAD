<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

requireLogin('../index.php');
requireMenuAccess('absensi', 'hapus');
requirePost();

$pdo = getDbConnection();
$id = (int) ($_POST['id'] ?? 0);

// Guru hanya boleh menghapus absensi mapel yang diampunya; admin bebas.
if (($_SESSION['role'] ?? '') === 'guru') {
    $stmt = $pdo->prepare('DELETE a FROM absensi a JOIN mapel m ON m.id = a.mapel_id WHERE a.id = ? AND m.guru_id = ?');
    $stmt->execute([$id, currentGuruId()]);
} else {
    $stmt = $pdo->prepare('DELETE FROM absensi WHERE id = ?');
    $stmt->execute([$id]);
}

setFlash('success', 'Data absensi berhasil dihapus.');
redirectTo('index.php');
