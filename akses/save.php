<?php
require_once __DIR__ . '/../includes/auth.php';

requireLogin('../index.php');
requireAdmin('../dashboard.php');
requirePost();

$pdo = getDbConnection();
$menus = getManageableMenus();
$actions = getMenuActions();
$validRoles = ['guru', 'siswa'];

$role = $_POST['role'] ?? '';
if (!in_array($role, $validRoles, true)) {
    setFlash('danger', 'Role tidak valid.');
    redirectTo('index.php');
}

$submitted = $_POST['access'] ?? [];

$update = $pdo->prepare('INSERT INTO role_menu_access (role, menu_key, action, is_allowed) VALUES (?, ?, ?, ?)
    ON DUPLICATE KEY UPDATE is_allowed = VALUES(is_allowed)');

$pdo->beginTransaction();
foreach (array_keys($menus) as $menuKey) {
    $allowedActions = array_intersect((array) ($submitted[$menuKey] ?? []), array_keys($actions));
    foreach (array_keys($actions) as $actionKey) {
        $update->execute([$role, $menuKey, $actionKey, in_array($actionKey, $allowedActions, true) ? 1 : 0]);
    }
}
$pdo->commit();

setFlash('success', 'Hak akses role ' . $role . ' berhasil disimpan.');
redirectTo('index.php');
