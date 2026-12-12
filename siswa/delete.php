<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

requireLogin('../index.php');
requireMenuAccess('siswa', 'hapus');
requirePost();

$pdo = getDbConnection();
$id = (int) ($_POST['id'] ?? 0);

$stmt = $pdo->prepare('SELECT user_id FROM siswa WHERE id = ?');
$stmt->execute([$id]);
$userId = $stmt->fetchColumn();
$userId = $userId !== false && $userId !== null ? (int) $userId : null;

$pdo->beginTransaction();
$pdo->prepare('DELETE FROM siswa WHERE id = ?')->execute([$id]);
hapusAkunLogin($pdo, $userId);
$pdo->commit();

setFlash('success', 'Data siswa berhasil dihapus.');
redirectTo('index.php');
