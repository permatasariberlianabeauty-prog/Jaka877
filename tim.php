<?php
require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/layout.php';
require_login();
$u = current_user();
$ref_link = (isset($_SERVER['HTTPS'])&&$_SERVER['HTTPS']?'https':'http') . '://' . ($_SERVER['HTTP_HOST']??'localhost') . '/register.php?ref=' . $u['referral_code'];

// Downlines
$dl1 = db()->prepare("SELECT u.username,u.vip_level,u.status,u.created_at,u.total_deposit FROM users u WHERE u.upline_id=? ORDER BY u.created_at DESC");
$dl1->execute([$u['id']]); $dl1 = $dl1->fetchAll();
$dl2 = db()->prepare("SELECT u.username,u.vip_level,u.status,u.created_at FROM users u WHERE u.upline_l2_id=? ORDER BY u.created_at DESC");
$dl2->execute([$u['id']]); $dl2 = $dl2->fetchAll();
$dl3 = db()->prepare("SELECT u.username,u.vip_level,u.status,u.created_at FROM users u WHERE u.upline_l3_id=? ORDER BY u.created_at DESC");
$dl3->execute([$u['id']]); $dl3 = $dl3->fetchAll();

// Rebate earned
$reb = db()->prepare('SELECT COALESCE(SUM(amount),0) total FROM referral_rebates WHERE user_id=?');
$reb->execute([$u['id']]); $total_reb = (float)$reb->fetchColumn();

$wa_msg = urlencode("Halo! Bergabung di ".setting('site_name','NOXARA')." pakai kode referralku: {$u['referral_code']} atau klik link ini: $ref_link");
$tg_msg = urlencode("Bergabung di ".setting('site_name','NOXARA')." — $ref_link");

render_head('Tim Referral');
?>
<div class="app">
  <?php render_topbar('/dashboard.php','Tim Referral'); ?>
  <?= flash_render() ?>

  <!-- Kode Referral -->
  <div class="balance">
    <div class="label">Kode Referral Kamu</div>
    <div style="font-size:28px;font-weight:900;letter-spacing:3px;margin:6px 0"><?= e($u['referral_code']) ?></div>
    <div style="font-size:12px;opacity:.85;word-break:break-all;margin-bottom:12px"><?= e($ref_link) ?></div>
    <div style="display:grid;grid-template-columns:1fr 1fr 1fr;gap:8px">
      <button class="btn-ghost" data-copy="<?= e($u['referral_code']) ?>"><i class="fa-solid fa-copy"></i> Salin Kode</button>
      <a href="https://wa.me/?text=<?= $wa_msg ?>" target="_blank" class="btn-ghost"><i class="fa-brands fa-whatsapp"></i> WA</a>
      <a href="https://t.me/share/url?url=<?= urlencode($ref_link) ?>&text=<?= $tg_msg ?>" target="_blank" class="btn-ghost"><i class="fa-brands fa-telegram"></i> TG</a>
    </div>
  </div>

  <!-- Stats -->
  <div style="display:grid;grid-template-columns:1fr 1fr 1fr;gap:10px;margin-bottom:14px">
    <div class="card" style="text-align:center;padding:14px">
      <div style="font-weight:800;font-size:22px;color:var(--primary)"><?= count($dl1) ?></div>
      <div class="muted" style="font-size:11px">Level 1</div>
    </div>
    <div class="card" style="text-align:center;padding:14px">
      <div style="font-weight:800;font-size:22px;color:var(--cyan)"><?= count($dl2) ?></div>
      <div class="muted" style="font-size:11px">Level 2</div>
    </div>
    <div class="card" style="text-align:center;padding:14px">
      <div style="font-weight:800;font-size:22px;color:var(--ok)"><?= count($dl3) ?></div>
      <div class="muted" style="font-size:11px">Level 3</div>
    </div>
  </div>

  <!-- Total Rabat -->
  <div class="card" style="display:flex;align-items:center;gap:12px;margin-bottom:14px">
    <div style="width:48px;height:48px;border-radius:14px;background:linear-gradient(135deg,#f59e0b,#f97316);display:grid;place-items:center;color:#fff;font-size:20px">
      <i class="fa-solid fa-coins"></i>
    </div>
    <div>
      <div class="muted" style="font-size:12px">Total Rabat Diterima</div>
      <div style="font-weight:800;font-size:18px;color:var(--ok)"><?= rupiah($total_reb) ?></div>
    </div>
  </div>

  <!-- Info Rabat -->
  <div class="card" style="margin-bottom:14px;background:#eef6fd">
    <b><i class="fa-solid fa-info-circle" style="color:var(--cyan)"></i> Sistem Rabat</b>
    <div style="display:grid;grid-template-columns:1fr 1fr;gap:6px;margin-top:8px;font-size:13px">
      <div style="background:#fff;border-radius:10px;padding:8px"><b>Deposit</b><br>L1: 10% · L2: 5% · L3: 2%</div>
      <div style="background:#fff;border-radius:10px;padding:8px"><b>Transaksi</b><br>L1: 10% · L2: 4% · L3: 1%</div>
    </div>
  </div>

  <!-- Tabs daftar bawahan -->
  <div class="tabs">
    <a href="#l1" class="active" onclick="showLevel(1,this)">Level 1 (<?= count($dl1) ?>)</a>
    <a href="#l2" onclick="showLevel(2,this)">Level 2 (<?= count($dl2) ?>)</a>
    <a href="#l3" onclick="showLevel(3,this)">Level 3 (<?= count($dl3) ?>)</a>
  </div>

  <?php foreach([[1,$dl1],[2,$dl2],[3,$dl3]] as [$lvl,$dl]): ?>
  <div id="level<?= $lvl ?>" style="<?= $lvl>1?'display:none':'' ?>">
    <?php if(!$dl): ?>
    <div class="empty"><i class="fa-solid fa-users-slash"></i><p>Belum ada bawahan Level <?= $lvl ?></p></div>
    <?php else: foreach($dl as $d): ?>
    <div class="list-item">
      <div class="ico" style="background:var(--grad-btn);font-weight:800">
        <?= strtoupper(substr($d['username'],0,1)) ?>
      </div>
      <div class="meta">
        <b><?= e($d['username']) ?></b>
        <small>VIP <?= $d['vip_level'] ?> · <?= date('d M Y',strtotime($d['created_at'])) ?></small>
      </div>
      <span class="badge <?= $d['status']==='aktif'&&(isset($d['total_deposit'])&&$d['total_deposit']>0)?'b-ok':'b-warn' ?>">
        <?= $d['status']==='aktif'&&(isset($d['total_deposit'])&&$d['total_deposit']>0)?'Aktif':'Nonaktif' ?>
      </span>
    </div>
    <?php endforeach; endif; ?>
  </div>
  <?php endforeach; ?>
</div>
<script>
function showLevel(n, el){
  [1,2,3].forEach(function(i){ var d=document.getElementById('level'+i); if(d) d.style.display=i===n?'':'none'; });
  document.querySelectorAll('.tabs a').forEach(function(a){ a.classList.remove('active'); });
  el.classList.add('active');
  return false;
}
</script>
<?php render_bottom_nav('tim'); render_fab(); render_scripts(); ?>
