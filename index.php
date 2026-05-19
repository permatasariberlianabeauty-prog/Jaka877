<?php
require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/includes/functions.php';
if (user_id()) { header('Location: /dashboard.php'); exit; }
header('Location: /login.php'); exit;
