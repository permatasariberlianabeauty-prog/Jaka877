<?php
require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/layout.php';
if (user_id()) { redirect('/dashboard.php'); }

$err = ''; $ok = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $username = trim($_POST['username'] ?? '');
    $email    = strtolower(trim($_POST['email'] ?? ''));
    $wa       = trim($_POST['wa'] ?? '');
    $pass     = $_POST['password'] ?? '';
    $pass2    = $_POST['password2'] ?? '';
    $ref_code = strtoupper(trim($_POST['ref_code'] ?? ''));
    $cap      = $_POST['captcha'] ?? '';

    if (!captcha_check($cap))             $err = 'Jawaban captcha salah.';
    elseif (strlen($username) < 4)        $err = 'Username minimal 4 karakter.';
    elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) $err = 'Format email tidak valid.';
    elseif (strlen($pass) < 6)            $err = 'Password minimal 6 karakter.';
    elseif ($pass !== $pass2)             $err = 'Konfirmasi password tidak cocok.';
    else {
        // cek duplikat
        $chk = db()->prepare('SELECT id FROM users WHERE username=? OR email=?');
        $chk->execute([$username, $email]);
        if ($chk->fetch()) {
            $err = 'Username atau email sudah dipakai.';
        } else {
            $upline_id = null; $upline_l2 = null; $upline_l3 = null;
            if ($ref_code) {
                $rq = db()->prepare('SELECT id, upline_id, upline_l2_id FROM users WHERE referral_code=?');
                $rq->execute([$ref_code]);
                $ruser = $rq->fetch();
                if ($ruser) {
                    $upline_id = $ruser['id'];
                    $upline_l2 = $ruser['upline_id'];
                    $upline_l3 = $ruser['upline_l2_id'];
                }
            }
            $code  = referral_generate_code();
            $hash  = password_hash($pass, PASSWORD_DEFAULT);
            $exp   = date('Y-m-d H:i:s', strtotime('+3 days'));
            $ins   = db()->prepare('INSERT INTO users(username,email,wa,password,referral_code,upline_id,upline_l2_id,upline_l3_id,saldo_gratis,saldo_gratis_exp) VALUES(?,?,?,?,?,?,?,?,2,?)');
            $ins->execute([$username,$email,$wa,$hash,$code,$upline_id,$upline_l2,$upline_l3,$exp]);
            $uid = (int)db()->lastInsertId();
            // ledger gratis
            $pdo = db(); $pdo->beginTransaction();
            try {
                $ins2 = $pdo->prepare('INSERT INTO wallet_ledger(user_id,type,currency,amount,balance_before,balance_after,description) VALUES(?,?,?,?,?,?,?)');
                $ins2->execute([$uid,'saldo_gratis','NX_GRATIS',2,0,2,'Saldo gratis pendaftaran']);
                $pdo->commit();
            } catch(Throwable $e){ $pdo->rollBack(); }
            session_regenerate_id(true);
            $_SESSION['uid'] = $uid;
            redirect('/dashboard.php');
        }
    }
}
$cap = captcha_new();
render_head('Daftar');
?>
<div class="auth">
  <div class="box">
    <div class="hero-logo">N</div>
    <h2 style="text-align:center;margin:0 0 4px;color:var(--navy)">Buat Akun Baru</h2>
    <p style="text-align:center;color:var(--muted);margin:0 0 20px">Bergabung dengan <?= e(setting('site_name','NOXARA')) ?></p>
    <?php if ($err): ?><div class="flash flash-err"><?= e($err) ?></div><?php endif; ?>
    <div class="card card-strong">
      <form method="POST" data-once>
        <?= csrf_field() ?>
        <div class="field">
          <label><i class="fa-solid fa-user"></i> Username</label>
          <input type="text" name="username" placeholder="Minimal 4 karakter" required value="<?= e($_POST['username']??'') ?>">
        </div>
        <div class="field">
          <label><i class="fa-solid fa-envelope"></i> Email</label>
          <input type="email" name="email" placeholder="email@contoh.com" required value="<?= e($_POST['email']??'') ?>">
        </div>
        <div class="field">
          <label><i class="fa-brands fa-whatsapp"></i> Nomor WhatsApp</label>
          <input type="text" name="wa" placeholder="Contoh: 08123456789" required value="<?= e($_POST['wa']??'') ?>">
        </div>
        <div class="row">
          <div class="field">
            <label><i class="fa-solid fa-lock"></i> Password</label>
            <input type="password" name="password" placeholder="Min 6 karakter" required>
          </div>
          <div class="field">
            <label><i class="fa-solid fa-lock"></i> Ulangi</label>
            <input type="password" name="password2" placeholder="Ulangi" required>
          </div>
        </div>
        <div class="field">
          <label><i class="fa-solid fa-gift"></i> Kode Referral (opsional)</label>
          <input type="text" name="ref_code" placeholder="Kode referral" value="<?= e($_GET['ref']??$_POST['ref_code']??'') ?>">
        </div>
        <div class="field">
          <label><i class="fa-solid fa-shield-halved"></i> Captcha: Berapa <?= $cap['a'] ?> + <?= $cap['b'] ?> ?</label>
          <input type="number" name="captcha" placeholder="Jawaban" required>
        </div>
        <button class="btn" type="submit"><i class="fa-solid fa-user-plus"></i> Daftar Sekarang</button>
      </form>
    </div>
    <p style="text-align:center;margin-top:14px">Sudah punya akun? <a href="/login.php"><b>Masuk</b></a></p>
    <p style="text-align:center;font-size:11px;color:var(--muted)">Dengan mendaftar, kamu menyetujui <a href="/syarat_ketentuan.php">Syarat & Ketentuan</a> dan <a href="/privasi.php">Kebijakan Privasi</a> kami.</p>
  </div>
</div>
<?php render_scripts(); ?>
