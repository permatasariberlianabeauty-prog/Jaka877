<?php
require_once dirname(__DIR__) . '/config/config.php';
require_once dirname(__DIR__) . '/includes/functions.php';
if (admin_id()) admin_log('logout','Admin logout');
unset($_SESSION['aid']);
header('Location: index.php'); exit;
