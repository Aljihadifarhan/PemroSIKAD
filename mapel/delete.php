<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

requireLogin('../index.php');
requireMenuAccess('mapel', 'hapus');
requirePost();

$pdo = getDbConnection();
$id = (int) ($_POST['id'] ?? 0);

$stmt = $pdo->prepare('DELETE FROM mapel WHERE id = ?');
$stmt->execute([$id]);

setFlash('success', 'Mata pelajaran berhasil dihapus.');
redirectTo('index.php');
