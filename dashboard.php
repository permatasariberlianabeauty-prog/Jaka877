<?php
require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/layout.php';
require_login();
render_maintenance();

$u    = current_user();
$rate = nx_rate();
$nx_total = (float)$u['saldo_nx'] + (float)$u['saldo_gratis'];
$est  = $nx_total * $rate;
$vip  = vip_get($u['vip_level']);

// Popup welcome logic
$show_popup = false;
$popup_on   = setting('popup_on', 1);
$popup_freq = setting('popup_freq', 'once_login');
if ($popup_on) {
    if ($popup_freq === 'always') $show_popup = true;
    elseif ($popup_freq === 'once_login' && empty($_SESSION['popup_shown'])) { $show_popup = true; $_SESSION['popup_shown'] = true; }
    elseif ($popup_freq === 'once_day' && (empty($_SESSION['popup_date']) || $_SESSION['popup_date'] !== date('Y-m-d'))) {
        $show_popup = true; $_SESSION['popup_date'] = date('Y-m-d');
    }
    if (!$u['welcome_shown'] && $popup_freq !== 'always') {
        $show_popup = true;
        db()->prepare('UPDATE users SET welcome_shown=1 WHERE id=?')->execute([$u['id']]);
    }
}

// Pending deposit/withdraw count
$pend_dep = db()->prepare('SELECT COUNT(*) FROM deposits WHERE user_id=? AND status="pending"');
$pend_dep->execute([$u['id']]); $pend_dep = (int)$pend_dep->fetchColumn();

// Unread notifications
$notif = db()->prepare('SELECT COUNT(*) FROM notifications WHERE (user_id=? OR user_id IS NULL) AND is_read=0');
$notif->execute([$u['id']]); $notif_count = (int)$notif->fetchColumn();

render_head('Dashboard');
?>
<div class="app">
  <?php render_topbar(); ?>

  <?= flash_render() ?>

  <!-- Marquee -->
  <?php $ann = setting('announcement',''); if($ann): ?>
  <div class="marquee"><i class="fa-solid fa-bullhorn"></i><span class="track"><?= e($ann) ?></span></div>
  <?php endif; ?>

  <!-- Balance Card -->
  <div class="balance">
    <div class="row">
      <div>
        <div class="label">Halo, <?= e($u['username']) ?> 👋</div>
        <div class="value"><?= rupiah($u['saldo_rupiah']) ?></div>
        <div class="sub">Saldo Rupiah</div>
      </div>
      <div class="vip"><?= e($vip['name'] ?? 'VIP '.$u['vip_level']) ?></div>
    </div>
    <div style="margin-top:14px;display:grid;grid-template-columns:1fr 1fr;gap:10px">
      <div style="background:rgba(255,255,255,.15);border-radius:14px;padding:10px">
        <div style="font-size:11px;opacity:.8">Saldo NX</div>
        <div style="font-weight:800;font-size:16px"><?= nx_fmt($u['saldo_nx']) ?></div>
        <?php if($u['saldo_gratis'] > 0): ?>
        <div style="font-size:10px;opacity:.75">+<?= nx_fmt($u['saldo_gratis']) ?> gratis</div>
        <?php endif; ?>
      </div>
      <div style="background:rgba(255,255,255,.15);border-radius:14px;padding:10px">
        <div style="font-size:11px;opacity:.8">Estimasi Rupiah</div>
        <div style="font-weight:800;font-size:16px"><?= rupiah($est) ?></div>
        <div style="font-size:10px;opacity:.75">Kurs: <?= rupiah($rate) ?>/NX</div>
      </div>
    </div>
    <div class="actions">
      <a href="/deposit.php" class="btn-ghost"><i class="fa-solid fa-wallet"></i> Deposit</a>
      <a href="/withdraw.php" class="btn-ghost"><i class="fa-solid fa-money-bill-transfer"></i> Tarik</a>
    </div>
  </div>

  <!-- Menu Utama -->
  <div class="card">
    <div class="menu-grid">
      <a href="/kerja.php" class="menu-item">
        <div class="ico"><i class="fa-solid fa-briefcase"></i></div><span>Kerja</span>
      </a>
      <a href="/riwayat.php" class="menu-item">
        <div class="ico" style="background:linear-gradient(135deg,#8b5cf6,#ec4899)"><i class="fa-solid fa-clock-rotate-left"></i></div><span>Riwayat</span>
      </a>
      <a href="/investasi.php" class="menu-item">
        <div class="ico" style="background:linear-gradient(135deg,#f59e0b,#ef4444)"><i class="fa-solid fa-chart-line"></i></div><span>Investasi</span>
      </a>
      <a href="/chat.php" class="menu-item">
        <div class="ico" style="background:linear-gradient(135deg,#22c55e,#06b6d4)"><i class="fa-solid fa-comments"></i></div><span>Chat</span>
      </a>
      <a href="/informasi.php" class="menu-item">
        <div class="ico" style="background:linear-gradient(135deg,#3b82f6,#6366f1)"><i class="fa-solid fa-circle-info"></i></div><span>Info</span>
      </a>
      <a href="/convert.php" class="menu-item">
        <div class="ico" style="background:linear-gradient(135deg,#06b6d4,#3b82f6)"><i class="fa-solid fa-arrows-rotate"></i></div><span>Convert</span>
      </a>
      <a href="/daily_bonus.php" class="menu-item">
        <div class="ico" style="background:linear-gradient(135deg,#f97316,#fbbf24)"><i class="fa-solid fa-gift"></i></div><span>Bonus</span>
      </a>
      <a href="/tim.php" class="menu-item">
        <div class="ico" style="background:linear-gradient(135deg,#ec4899,#f97316)"><i class="fa-solid fa-people-group"></i></div><span>Tim</span>
      </a>
    </div>
  </div>

  <!-- Status Pending -->
  <?php if($pend_dep > 0): ?>
  <a href="/riwayat.php?tab=deposit" style="text-decoration:none">
    <div class="card" style="border-left:4px solid var(--warn);display:flex;align-items:center;gap:10px">
      <i class="fa-solid fa-clock" style="color:var(--warn);font-size:20px"></i>
      <div><b><?= $pend_dep ?> deposit menunggu</b><br><small class="muted">Klik untuk cek status pembayaran</small></div>
      <i class="fa-solid fa-chevron-right" style="margin-left:auto;color:var(--muted)"></i>
    </div>
  </a>
  <?php endif; ?>

  <!-- Quick Stats -->
  <div style="display:grid;grid-template-columns:1fr 1fr;gap:10px;margin-bottom:14px">
    <a href="/tim.php" style="text-decoration:none">
      <div class="card" style="text-align:center;padding:14px">
        <i class="fa-solid fa-users" style="font-size:24px;color:var(--cyan)"></i>
        <div style="font-weight:800;font-size:18px;margin-top:4px">
          <?php $tc=db()->prepare('SELECT COUNT(*) FROM users WHERE upline_id=?'); $tc->execute([$u['id']]); echo $tc->fetchColumn(); ?>
        </div>
        <div class="muted" style="font-size:12px">Referral Kamu</div>
      </div>
    </a>
    <a href="/kerja.php" style="text-decoration:none">
      <div class="card" style="text-align:center;padding:14px">
        <i class="fa-solid fa-hammer" style="font-size:24px;color:var(--primary)"></i>
        <div style="font-weight:800;font-size:18px;margin-top:4px">
          <?php $mc=db()->prepare("SELECT COUNT(*) FROM user_machines WHERE user_id=? AND status='aktif'"); $mc->execute([$u['id']]); echo $mc->fetchColumn(); ?>
        </div>
        <div class="muted" style="font-size:12px">Produk Aktif</div>
      </div>
    </a>
  </div>

  <!-- Notifikasi terbaru -->
  <?php
  $nqs = db()->prepare('SELECT * FROM notifications WHERE (user_id=? OR user_id IS NULL) ORDER BY created_at DESC LIMIT 3');
  $nqs->execute([$u['id']]); $notifslist = $nqs->fetchAll();
  if($notifslist):
  ?>
  <div class="card">
    <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:10px">
      <b><i class="fa-solid fa-bell" style="color:var(--cyan)"></i> Notifikasi</b>
      <a href="/notifikasi.php" style="font-size:13px">Lihat semua</a>
    </div>
    <?php foreach($notifslist as $n): ?>
    <div class="list-item">
      <div class="ico" style="background:linear-gradient(135deg,#3b82f6,#8b5cf6);width:36px;height:36px;border-radius:10px"><i class="fa-solid fa-bell"></i></div>
      <div class="meta"><b><?= e($n['title']) ?></b><small><?= e(substr($n['body'],0,60)) ?></small></div>
    </div>
    <?php endforeach; ?>
  </div>
  <?php endif; ?>

</div>

<?php render_bottom_nav('home'); render_fab(); ?>

<!-- Popup Welcome -->
<?php if($show_popup): ?>
<div class="modal-bg open" id="welcomeModal">
  <div class="modal" style="max-width:380px">
    <?php $pimg = setting('popup_img',''); if($pimg): ?>
    <img src="<?= e($pimg) ?>" style="width:100%;border-radius:14px;margin-bottom:10px">
    <?php else: ?>
    <div style="text-align:center;font-size:48px;margin-bottom:10px">🎉</div>
    <?php endif; ?>
    <h3 style="text-align:center;color:var(--navy)"><?= e(setting('popup_title','Selamat Datang!')) ?></h3>
    <p style="color:var(--muted);text-align:center;font-size:14px"><?= nl2br(e(setting('popup_body',''))) ?></p>
    <div style="display:grid;gap:8px;margin-top:14px">
      <?php $wag = setting('wa_group',''); if($wag): ?>
      <a href="<?= e($wag) ?>" target="_blank" class="btn" style="background:linear-gradient(135deg,#22c55e,#16a34a)">
        <i class="fa-brands fa-whatsapp"></i> Bergabung Grup WhatsApp
      </a>
      <?php endif; ?>
      <button class="btn secondary" onclick="closeModal('welcomeModal')"><i class="fa-solid fa-circle-check"></i> Saya Mengerti</button>
    </div>
  </div>
</div>
<?php endif; ?>

<?php render_scripts(); ?>
