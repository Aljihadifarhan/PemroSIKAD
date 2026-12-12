<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

requireLogin('../index.php');
requireMenuAccess('jadwal', 'hapus');
requirePost();

$pdo = getDbConnection();
$id = (int) ($_POST['id'] ?? 0);

$stmt = $pdo->prepare('DELETE FROM jadwal WHERE id = ?');
$stmt->execute([$id]);

setFlash('success', 'Data jadwal berhasil dihapus.');
redirectTo('index.php');
