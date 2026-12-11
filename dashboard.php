<?php
require_once __DIR__ . '/includes/auth.php';

$user = require_login();
header('Location: ' . role_workspace_url($user['role']));
exit;
