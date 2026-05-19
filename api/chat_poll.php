<?php
require_once dirname(__DIR__) . '/config/config.php';
require_once dirname(__DIR__) . '/includes/functions.php';
header('Content-Type: application/json');
if (!user_id()) { echo json_encode(['messages'=>[]]); exit; }
$uid  = user_id();
$last = (int)($_GET['last'] ?? 0);
$st = db()->prepare("SELECT * FROM chat_messages WHERE user_id=? AND sender='admin' AND id>? ORDER BY created_at ASC LIMIT 20");
$st->execute([$uid, $last]);
echo json_encode(['messages' => $st->fetchAll()]);
