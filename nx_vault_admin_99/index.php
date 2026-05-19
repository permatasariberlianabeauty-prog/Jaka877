<?php
require_once dirname(__DIR__) . '/config/config.php';
require_once dirname(__DIR__) . '/includes/functions.php';
if (admin_id()) { header('Location: dashboard.php'); exit; }

$err = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $user = trim($_POST['username'] ?? '');
    $pass = $_POST['password'] ?? '';
    $cap  = $_POST['captcha'] ?? '';
    $ip   = $_SERVER['REMOTE_ADDR'] ?? '';

    if (!captcha_check($cap)) { $err = 'Captcha salah.'; }
    elseif (login_attempts_count($ip) >= 5) { $err = 'Terlalu banyak percobaan.'; }
    else {
        $st = db()->prepare('SELECT * FROM admins WHERE username=?');
        $st->execute([$user]); $admin = $st->fetch();
        if ($admin && password_verify($pass, $admin['password'])) {
            login_attempts_log($ip, $user, true);
            session_regenerate_id(true);
            $_SESSION['aid'] = $admin['id'];
            admin_log('login', 'Admin login dari IP '.$ip);
            header('Location: dashboard.php'); exit;
        } else {
            login_attempts_log($ip, $user, false);
            $err = 'Username atau password salah.';
        }
    }
}
$cap = captcha_new();
?><!DOCTYPE html>
<html lang="id"><head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Admin Login — <?= e(setting('site_name','NOXARA')) ?></title>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600;700;800;900&display=swap" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
<link rel="stylesheet" href="/assets/css/style.css">
</head><body>
<div class="auth">
  <div class="box">
    <div class="hero-logo"><i class="fa-solid fa-user-shield"></i></div>
    <h2 style="text-align:center;color:var(--navy);margin:0 0 4px">Admin Panel</h2>
    <p style="text-align:center;color:var(--muted);margin:0 0 18px"><?= e(setting('site_name','NOXARA')) ?></p>
    <?php if($err): ?><div class="flash flash-err"><?= e($err) ?></div><?php endif; ?>
    <div class="card card-strong">
      <form method="POST" data-once>
        <?= csrf_field() ?>
        <div class="field"><label>Username Admin</label><input type="text" name="username" required autocomplete="username"></div>
        <div class="field"><label>Password</label><input type="password" name="password" required></div>
        <div class="field"><label>Captcha: <?= $cap['a'] ?> + <?= $cap['b'] ?> = ?</label><input type="number" name="captcha" required></div>
        <button class="btn" type="submit"><i class="fa-solid fa-right-to-bracket"></i> Login Admin</button>
      </form>
    </div>
  </div>
</div>
<script src="/assets/js/app.js"></script></body></html>
