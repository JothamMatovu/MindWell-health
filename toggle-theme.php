<?php
require_once __DIR__ . '/../includes/config.php';
header('Content-Type: application/json');
if (!isLoggedIn()) { echo json_encode(['ok'=>false]); exit; }
$data = json_decode(file_get_contents('php://input'), true);
$dark = ($data['theme'] ?? 'light') === 'dark' ? 1 : 0;
getDB()->prepare("UPDATE users SET dark_mode=? WHERE id=?")->execute([$dark, $_SESSION['user_id']]);
echo json_encode(['ok'=>true]);
