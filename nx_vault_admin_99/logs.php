<?php
require_once dirname(__DIR__) . '/config/config.php';
require_once dirname(__DIR__) . '/includes/functions.php';
require_once __DIR__ . '/includes/admin_layout.php';
require_admin();

$page  = max(1, (int)($_GET['page'] ?? 1));
$limit = 50;
$offset= ($page-1)*$limit;
$total = (int)db()->query("SELECT COUNT(*) FROM admin_logs")->fetchColumn();
$pages = ceil($total / $limit);

$logs = db()->prepare("SELECT l.*,a.username FROM admin_logs l LEFT JOIN admins a ON a.id=l.admin_id ORDER BY l.created_at DESC LIMIT $limit OFFSET $offset");
$logs->execute(); $logs = $logs->fetchAll();

$action_badge = [
    'login'=>'b-ok','logout'=>'b-info','edit_setting'=>'b-info',
    'acc_deposit'=>'b-ok','tolak_deposit'=>'b-err',
    'acc_withdraw'=>'b-ok','tolak_withdraw'=>'b-err',
    'tambah_saldo'=>'b-warn','edit_produk'=>'b-info',
    'edit_voucher'=>'b-info','reset_pin'=>'b-warn',
    'blokir_user'=>'b-err','aktifkan_user'=>'b-ok',
];

admin_render_head('Log Aktivitas');
admin_render_sidebar('logs');
admin_wrap_start();
admin_render_topbar('Log Aktivitas','Rekam jejak semua aksi admin');
?>
<div class="admin-card">
  <div class="scroll-x">
    <table>
      <tr><th>#</th><th>Admin</th><th>Aksi</th><th>Detail</th><th>IP</th><th>Waktu</th></tr>
      <?php foreach($logs as $l): $badge=$action_badge[$l['action']]??'b-info'; ?>
      <tr>
        <td><?= $l['id'] ?></td>
        <td><b><?= e($l['username']??'System') ?></b></td>
        <td><span class="badge <?= $badge ?>"><?= e($l['action']) ?></span></td>
        <td style="max-width:250px;font-size:12px"><?= e($l['details']) ?></td>
        <td style="font-size:12px"><?= e($l['ip']) ?></td>
        <td style="font-size:12px;white-space:nowrap"><?= date('d/m/Y H:i',strtotime($l['created_at'])) ?></td>
      </tr>
      <?php endforeach; if(!$logs) echo '<tr><td colspan="6" style="text-align:center;color:var(--muted)">Belum ada log</td></tr>'; ?>
    </table>
  </div>
  <!-- Pagination -->
  <?php if($pages > 1): ?>
  <div style="display:flex;gap:6px;justify-content:center;margin-top:14px;flex-wrap:wrap">
    <?php for($p=1;$p<=$pages;$p++): ?>
    <a href="?page=<?= $p ?>" class="btn <?= $p==$page?'':'secondary' ?> small"><?= $p ?></a>
    <?php endfor; ?>
  </div>
  <?php endif; ?>
</div>
<?php admin_wrap_end(); admin_render_scripts(); ?>
