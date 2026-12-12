<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

requireLogin('../index.php');
requireMenuAccess('nilai', 'hapus');
requirePost();

$pdo = getDbConnection();
$id = (int) ($_POST['id'] ?? 0);

// Guru hanya boleh menghapus nilai mapel yang diampunya.
if (($_SESSION['role'] ?? '') === 'guru') {
    $stmt = $pdo->prepare('DELETE FROM nilai WHERE id = ? AND mapel_id IN (SELECT id FROM mapel WHERE guru_id = ?)');
    $stmt->execute([$id, currentGuruId()]);
} else {
    $stmt = $pdo->prepare('DELETE FROM nilai WHERE id = ?');
    $stmt->execute([$id]);
}

if ($stmt->rowCount() === 0) {
    setFlash('danger', 'Data nilai tidak ditemukan atau Anda tidak berhak menghapusnya.');
    redirectTo('index.php');
}

setFlash('success', 'Data nilai berhasil dihapus.');
redirectTo('index.php');
