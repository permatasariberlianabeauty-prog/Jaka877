<?php
require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/layout.php';
require_login();
$u = current_user(); $err = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $pin    = $_POST['pin'] ?? '';
    $pin2   = $_POST['pin2'] ?? '';
    $pass   = $_POST['password'] ?? '';
    if (!preg_match('/^\d{4,6}$/', $pin))    $err = 'PIN harus 4-6 digit angka.';
    elseif ($pin !== $pin2)                   $err = 'PIN tidak cocok.';
    elseif (!password_verify($pass, $u['password'])) $err = 'Password akun salah.';
    else {
        db()->prepare('UPDATE users SET pin=? WHERE id=?')->execute([password_hash($pin,PASSWORD_DEFAULT),$u['id']]);
        flash_set('success','PIN berhasil ' . ($u['pin']?'diubah':'dibuat') . '.'); redirect('/profil.php');
    }
}
render_head('PIN Keamanan');
?>
<div class="app">
  <?php render_topbar('/profil.php', ($u['pin']?'Ubah PIN':'Buat PIN')); ?>
  <?= flash_render() ?>
  <?php if($err): ?><div class="flash flash-err"><?= e($err) ?></div><?php endif; ?>
  <div class="card card-strong">
    <form method="POST" data-once>
      <?= csrf_field() ?>
      <div class="field"><label><i class="fa-solid fa-key"></i> PIN Baru (4-6 digit)</label>
        <input type="password" name="pin" maxlength="6" pattern="\d{4,6}" placeholder="Contoh: 123456" required inputmode="numeric">
      </div>
      <div class="field"><label>Ulangi PIN</label>
        <input type="password" name="pin2" maxlength="6" placeholder="Ulangi PIN" required inputmode="numeric">
      </div>
      <div class="field"><label><i class="fa-solid fa-lock"></i> Password Akun</label>
        <input type="password" name="password" placeholder="Konfirmasi dengan password kamu" required>
      </div>
      <button class="btn" type="submit"><i class="fa-solid fa-floppy-disk"></i> <?= $u['pin']?'Ubah PIN':'Buat PIN' ?></button>
    </form>
  </div>
</div>
<?php render_scripts(); ?>
