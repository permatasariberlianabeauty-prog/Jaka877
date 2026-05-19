<?php
require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/layout.php';
require_login();
$u   = current_user();
$vip = vip_get($u['vip_level']);
render_head('Profil');
?>
<div class="app">
  <?php render_topbar('/dashboard.php','Profil'); ?>
  <?= flash_render() ?>

  <!-- Avatar + info -->
  <div class="card" style="text-align:center;padding:24px">
    <div style="width:72px;height:72px;border-radius:50%;background:var(--grad-btn);display:flex;align-items:center;justify-content:center;font-size:28px;font-weight:900;color:#fff;margin:0 auto 12px;box-shadow:0 12px 24px rgba(33,150,243,.35)">
      <?= strtoupper(substr($u['username'],0,1)) ?>
    </div>
    <h3 style="margin:0 0 2px"><?= e($u['username']) ?></h3>
    <p class="muted" style="margin:0 0 8px"><?= e($u['email']) ?></p>
    <span class="badge b-info"><?= e($vip['name'] ?? 'VIP '.$u['vip_level']) ?></span>
    <span class="badge <?= $u['status']==='aktif'?'b-ok':'b-err' ?>" style="margin-left:6px"><?= e($u['status']) ?></span>
  </div>

  <!-- Saldo -->
  <div style="display:grid;grid-template-columns:1fr 1fr;gap:10px;margin-bottom:14px">
    <div class="card" style="text-align:center;padding:14px">
      <div class="muted" style="font-size:12px">Saldo Rupiah</div>
      <div style="font-weight:800;color:var(--navy)"><?= rupiah($u['saldo_rupiah']) ?></div>
    </div>
    <div class="card" style="text-align:center;padding:14px">
      <div class="muted" style="font-size:12px">Saldo NX</div>
      <div style="font-weight:800;color:var(--primary)"><?= nx_fmt($u['saldo_nx']) ?></div>
    </div>
  </div>

  <!-- Info akun -->
  <div class="card card-strong" style="margin-bottom:14px">
    <div style="display:flex;flex-direction:column;gap:2px">
      <div class="list-item" style="padding:12px 8px;background:transparent;border:none;border-bottom:1px solid #eef3f8">
        <i class="fa-solid fa-phone" style="color:var(--muted);width:20px"></i>
        <div class="meta"><small class="muted">WhatsApp</small><b><?= e($u['wa']) ?></b></div>
      </div>
      <div class="list-item" style="padding:12px 8px;background:transparent;border:none">
        <i class="fa-solid fa-calendar" style="color:var(--muted);width:20px"></i>
        <div class="meta"><small class="muted">Bergabung</small><b><?= date('d M Y', strtotime($u['created_at'])) ?></b></div>
      </div>
    </div>
  </div>

  <!-- Menu Profil -->
  <?php
  $menus = [
    ['href'=>'/bank.php','icon'=>'fa-building-columns','label'=>'Rekening Bank / E-Wallet','color'=>'var(--primary)'],
    ['href'=>'/ubah_password.php','icon'=>'fa-lock','label'=>'Ubah Password','color'=>'#8b5cf6'],
    ['href'=>'/ubah_pin.php','icon'=>'fa-key','label'=>'Ubah / Buat PIN','color'=>'#f59e0b'],
    ['href'=>'/riwayat.php','icon'=>'fa-clock-rotate-left','label'=>'Riwayat Transaksi','color'=>'#06b6d4'],
    ['href'=>'/kontak_admin.php','icon'=>'fa-headset','label'=>'Kontak Admin','color'=>'#22c55e'],
    ['href'=>'/download.php','icon'=>'fa-download','label'=>'Download Aplikasi','color'=>'#ef4444'],
    ['href'=>'/kebijakan.php','icon'=>'fa-shield-halved','label'=>'Kebijakan & Privasi','color'=>'#6366f1'],
    ['href'=>'/faq.php','icon'=>'fa-circle-question','label'=>'FAQ','color'=>'#f97316'],
    ['href'=>'/logout.php','icon'=>'fa-right-from-bracket','label'=>'Keluar','color'=>'var(--danger)','confirm'=>'Yakin ingin keluar?'],
  ];
  ?>
  <div class="card card-strong">
    <?php foreach($menus as $i=>$m): ?>
    <a href="<?= e($m['href']) ?>" style="display:flex;align-items:center;gap:12px;padding:14px;text-decoration:none;color:var(--navy);<?= $i>0?'border-top:1px solid #eef3f8':'' ?>"
       <?= isset($m['confirm'])?"onclick=\"return confirm('{$m['confirm']}')\"":'' ?>>
      <div style="width:38px;height:38px;border-radius:12px;background:<?= $m['color'] ?>;display:grid;place-items:center;color:#fff;font-size:16px;flex-shrink:0">
        <i class="fa-solid <?= $m['icon'] ?>"></i>
      </div>
      <span style="font-weight:600"><?= $m['label'] ?></span>
      <i class="fa-solid fa-chevron-right" style="margin-left:auto;color:var(--muted);font-size:12px"></i>
    </a>
    <?php endforeach; ?>
  </div>
</div>
<?php render_bottom_nav('profil'); render_fab(); render_scripts(); ?>
