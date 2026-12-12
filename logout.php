<?php
require_once __DIR__ . '/includes/auth.php';

doLogout();
header('Location: index.php');
exit;
