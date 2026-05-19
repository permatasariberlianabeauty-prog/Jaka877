<?php
require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/layout.php';
require_login();
$u = current_user();
// mark all read
db()->prepare('UPDATE notifications SET is_read=1 WHERE user_id=? OR user_id IS NULL')->execute([$u['id']]);
$list = db()->prepare('SELECT * FROM notifications WHERE (user_id=? OR user_id IS NULL) ORDER BY created_at DESC LIMIT 50');
$list->execute([$u['id']]); $list = $list->fetchAll();
render_head('Notifikasi');
?>
<div class="app">
  <?php render_topbar('/dashboard.php','Notifikasi'); ?>
  <?php if(!$list): ?>
  <div class="empty"><i class="fa-solid fa-bell-slash"></i><p>Belum ada notifikasi</p></div>
  <?php else: ?>
  <?php foreach($list as $n): ?>
  <div class="list-item card" style="margin-bottom:8px">
    <div class="ico" style="background:linear-gradient(135deg,#3b82f6,#8b5cf6)"><i class="fa-solid fa-bell"></i></div>
    <div class="meta"><b><?= e($n['title']) ?></b><small><?= e($n['body']) ?></small><small class="muted"><?= e($n['created_at']) ?></small></div>
  </div>
  <?php endforeach; ?>
  <?php endif; ?>
</div>
<?php render_bottom_nav(); render_scripts(); ?>
