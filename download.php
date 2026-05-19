<?php
require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/layout.php';
require_login();
$apk = setting('apk_link', '/uploads/apk/Noxara.apk');
$site= setting('site_name','NOXARA');
render_head('Download Aplikasi');
?>
<div class="app">
  <?php render_topbar('/profil.php','Download Aplikasi'); ?>
  <div class="card" style="text-align:center;padding:32px">
    <div style="width:80px;height:80px;border-radius:22px;background:var(--grad-btn);display:grid;place-items:center;color:#fff;font-size:32px;margin:0 auto 16px;box-shadow:0 14px 28px rgba(33,150,243,.35)">
      <i class="fa-solid fa-mobile-screen-button"></i>
    </div>
    <h2 style="margin:0 0 8px;color:var(--navy)"><?= e($site) ?> App</h2>
    <p class="muted" style="margin-bottom:20px">Platform investasi digital <?= e($site) ?> kini hadir dalam bentuk aplikasi mobile. Nikmati kemudahan akses dari genggaman tangan kamu.</p>
    <div style="display:grid;gap:10px;margin-bottom:16px">
      <div class="list-item" style="text-align:left">
        <div class="ico"><i class="fa-solid fa-bolt"></i></div>
        <div class="meta"><b>Performa Cepat</b><small>Dioptimasi untuk kecepatan</small></div>
      </div>
      <div class="list-item" style="text-align:left">
        <div class="ico" style="background:linear-gradient(135deg,#22c55e,#06b6d4)"><i class="fa-solid fa-shield-halved"></i></div>
        <div class="meta"><b>Keamanan Tinggi</b><small>Data kamu aman terlindungi</small></div>
      </div>
      <div class="list-item" style="text-align:left">
        <div class="ico" style="background:linear-gradient(135deg,#f59e0b,#ef4444)"><i class="fa-solid fa-bell"></i></div>
        <div class="meta"><b>Notifikasi Real-time</b><small>Update deposit & mining langsung</small></div>
      </div>
    </div>
    <a href="<?= e($apk) ?>" class="btn" download>
      <i class="fa-solid fa-download"></i> Download Sekarang (.apk)
    </a>
    <p style="font-size:12px;color:var(--muted);margin-top:10px">
      <i class="fa-brands fa-android"></i> Untuk Android · Aktifkan "Unknown Sources" sebelum install
    </p>
  </div>
</div>
<?php render_bottom_nav(); render_fab(); render_scripts(); ?>
