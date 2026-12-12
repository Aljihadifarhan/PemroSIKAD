<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

requireLogin('../index.php');
requireMenuAccess('kelas', 'hapus');
requirePost();

$pdo = getDbConnection();
$id = (int) ($_POST['id'] ?? 0);

$stmt = $pdo->prepare('DELETE FROM kelas WHERE id = ?');
$stmt->execute([$id]);

setFlash('success', 'Data kelas berhasil dihapus.');
redirectTo('index.php');
