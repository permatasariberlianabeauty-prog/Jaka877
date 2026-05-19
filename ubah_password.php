<?php
require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/layout.php';
require_login();
$u = current_user(); $err = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $old  = $_POST['old_password'] ?? '';
    $new  = $_POST['new_password'] ?? '';
    $new2 = $_POST['new_password2'] ?? '';
    if (!password_verify($old, $u['password'])) $err = 'Password lama salah.';
    elseif (strlen($new) < 6) $err = 'Password baru minimal 6 karakter.';
    elseif ($new !== $new2)   $err = 'Konfirmasi password tidak cocok.';
    else {
        db()->prepare('UPDATE users SET password=? WHERE id=?')->execute([password_hash($new,PASSWORD_DEFAULT),$u['id']]);
        flash_set('success','Password berhasil diubah.'); redirect('/profil.php');
    }
}
render_head('Ubah Password');
?>
<div class="app">
  <?php render_topbar('/profil.php','Ubah Password'); ?>
  <?= flash_render() ?>
  <?php if($err): ?><div class="flash flash-err"><?= e($err) ?></div><?php endif; ?>
  <div class="card card-strong">
    <form method="POST" data-once>
      <?= csrf_field() ?>
      <div class="field"><label>Password Lama</label><input type="password" name="old_password" required></div>
      <div class="field"><label>Password Baru</label><input type="password" name="new_password" placeholder="Min 6 karakter" required></div>
      <div class="field"><label>Ulangi Password Baru</label><input type="password" name="new_password2" required></div>
      <button class="btn" type="submit"><i class="fa-solid fa-floppy-disk"></i> Simpan Password</button>
    </form>
  </div>
</div>
<?php render_scripts(); ?>
