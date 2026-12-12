<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

requireLogin('../index.php');
requireMenuAccess('guru', 'hapus');
requirePost();

$pdo = getDbConnection();
$id = (int) ($_POST['id'] ?? 0);

$stmt = $pdo->prepare('SELECT user_id FROM guru WHERE id = ?');
$stmt->execute([$id]);
$userId = $stmt->fetchColumn();
$userId = $userId !== false && $userId !== null ? (int) $userId : null;

$pdo->beginTransaction();
$pdo->prepare('DELETE FROM guru WHERE id = ?')->execute([$id]);
hapusAkunLogin($pdo, $userId);
$pdo->commit();

setFlash('success', 'Data guru berhasil dihapus.');
redirectTo('index.php');
