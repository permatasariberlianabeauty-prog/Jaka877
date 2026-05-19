<?php
require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/layout.php';
require_login();
render_maintenance();
$u      = current_user();
$on     = setting('daily_bonus_on', 1);
$bonus  = (float)setting('daily_bonus_nx', 0.05);
$today  = date('Y-m-d');
$claimed= $u['last_daily_bonus'] === $today;
$err='';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $on) {
    csrf_check();
    if ($claimed) { $err = 'Bonus harian sudah diklaim hari ini.'; }
    else {
        $pdo = db(); $pdo->beginTransaction();
        try {
            wallet_apply($pdo, $u['id'], 'NX', $bonus, 'daily_bonus', 'Daily Bonus');
            $pdo->prepare('UPDATE users SET last_daily_bonus=? WHERE id=?')->execute([$today,$u['id']]);
            $pdo->commit();
            flash_set('success','Bonus harian +'.$bonus.' NX berhasil diklaim!');
            redirect('/daily_bonus.php');
        } catch(Throwable $e){ $pdo->rollBack(); $err=$e->getMessage(); }
    }
    $u = current_user(); $claimed = $u['last_daily_bonus'] === $today;
}
render_head('Daily Bonus');
?>
<div class="app">
  <?php render_topbar('/dashboard.php','Daily Bonus'); ?>
  <?= flash_render() ?>
  <?php if($err): ?><div class="flash flash-err"><?= e($err) ?></div><?php endif; ?>

  <div class="card" style="text-align:center;padding:32px">
    <div style="font-size:56px;margin-bottom:10px"><?= $claimed?'✅':'🎁' ?></div>
    <h2 style="margin:0 0 8px;color:var(--navy)">Daily Bonus</h2>
    <p class="muted">Klaim bonus NX gratis setiap hari</p>

    <?php if(!$on): ?>
    <div class="flash flash-info">Fitur Daily Bonus sedang tidak aktif.</div>
    <?php elseif($claimed): ?>
    <div class="flash flash-ok">Sudah diklaim hari ini! Kembali besok untuk klaim lagi. 🎉</div>
    <div style="margin-top:14px;color:var(--muted);font-size:13px">Reset pukul 00:01 WIB</div>
    <?php else: ?>
    <div style="background:linear-gradient(135deg,rgba(6,182,212,.1),rgba(33,150,243,.1));border-radius:18px;padding:20px;margin:16px 0">
      <div style="font-size:14px;color:var(--muted);margin-bottom:4px">Bonus hari ini</div>
      <div style="font-size:36px;font-weight:900;color:var(--primary)">+<?= $bonus ?> NX</div>
    </div>
    <form method="POST" data-once>
      <?= csrf_field() ?>
      <button class="btn" type="submit" style="font-size:16px;padding:16px">
        <i class="fa-solid fa-gift"></i> Klaim Bonus Sekarang
      </button>
    </form>
    <?php endif; ?>
  </div>
</div>
<?php render_bottom_nav(); render_fab(); render_scripts(); ?>
