<?php
require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/layout.php';
if (user_id()) { redirect('/dashboard.php'); }

$err = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $login    = trim($_POST['login'] ?? '');
    $password = $_POST['password'] ?? '';
    $cap      = $_POST['captcha'] ?? '';
    $ip       = $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';

    if (!captcha_check($cap)) {
        $err = 'Jawaban captcha salah.';
    } elseif (login_attempts_count($ip) >= 5) {
        $err = 'Terlalu banyak percobaan login. Coba lagi 15 menit.';
    } else {
        $st = db()->prepare('SELECT * FROM users WHERE (username=? OR email=?) AND status="aktif" LIMIT 1');
        $st->execute([$login, $login]);
        $user = $st->fetch();
        if ($user && password_verify($password, $user['password'])) {
            login_attempts_log($ip, $login, true);
            session_regenerate_id(true);
            $_SESSION['uid'] = $user['id'];
            redirect('/dashboard.php');
        } else {
            login_attempts_log($ip, $login, false);
            $err = 'Username/email atau password salah.';
        }
    }
}
$cap = captcha_new();
render_head('Login');
?>
<div class="auth">
  <div class="box">
    <div class="hero-logo">N</div>
    <h2 style="text-align:center;margin:0 0 4px;color:var(--navy)"><?= e(setting('site_name','NOXARA')) ?></h2>
    <p style="text-align:center;color:var(--muted);margin:0 0 20px">Masuk ke akun kamu</p>
    <?php if ($err): ?><div class="flash flash-err"><?= e($err) ?></div><?php endif; ?>
    <div class="card card-strong">
      <form method="POST" data-once>
        <?= csrf_field() ?>
        <div class="field">
          <label><i class="fa-solid fa-user"></i> Username / Email</label>
          <input type="text" name="login" placeholder="Username atau email" required autocomplete="username">
        </div>
        <div class="field">
          <label><i class="fa-solid fa-lock"></i> Password</label>
          <input type="password" name="password" placeholder="Password kamu" required autocomplete="current-password">
        </div>
        <div class="field">
          <label><i class="fa-solid fa-shield-halved"></i> Captcha: Berapa <?= $cap['a'] ?> + <?= $cap['b'] ?> ?</label>
          <input type="number" name="captcha" placeholder="Jawaban" required>
        </div>
        <button class="btn" type="submit"><i class="fa-solid fa-right-to-bracket"></i> Masuk</button>
      </form>
    </div>
    <p style="text-align:center;margin-top:14px">Belum punya akun? <a href="/register.php"><b>Daftar Sekarang</b></a></p>
  </div>
</div>
<?php render_scripts(); ?>
