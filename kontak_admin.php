<?php
require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/layout.php';
require_login();
$wa = setting('wa_admin','');
$site = setting('site_name','NOXARA');
render_head('Kontak Admin');
?>
<div class="app">
  <?php render_topbar('/profil.php','Kontak Admin'); ?>
  <div class="card" style="text-align:center;padding:32px">
    <div style="font-size:56px;margin-bottom:10px">💬</div>
    <h2 style="color:var(--navy);margin:0 0 8px">Butuh Bantuan?</h2>
    <p class="muted">Tim support <?= e($site) ?> siap membantu kamu 24/7 via WhatsApp</p>
    <?php if($wa): ?>
    <a href="https://wa.me/<?= preg_replace('/\D/','',$wa) ?>?text=Halo+Admin+<?= urlencode($site) ?>%2C+saya+butuh+bantuan" target="_blank" class="btn" style="background:linear-gradient(135deg,#22c55e,#16a34a);margin-top:16px">
      <i class="fa-brands fa-whatsapp" style="font-size:20px"></i> Hubungi Admin WhatsApp
    </a>
    <p style="margin-top:10px;color:var(--muted);font-size:13px">+<?= e($wa) ?></p>
    <?php else: ?>
    <div class="flash flash-info" style="margin-top:16px">Nomor admin belum dikonfigurasi.</div>
    <?php endif; ?>
  </div>
  <div class="card" style="margin-top:14px">
    <b><i class="fa-solid fa-circle-question" style="color:var(--cyan)"></i> Pertanyaan Umum</b>
    <div style="margin-top:10px;display:grid;gap:8px">
      <a href="/faq.php" class="list-item" style="text-decoration:none">
        <div class="ico"><i class="fa-solid fa-book"></i></div>
        <div class="meta"><b>Lihat FAQ</b><small>Temukan jawaban pertanyaan umum</small></div>
        <i class="fa-solid fa-chevron-right" style="color:var(--muted)"></i>
      </a>
      <a href="/chat.php" class="list-item" style="text-decoration:none">
        <div class="ico" style="background:linear-gradient(135deg,#22c55e,#06b6d4)"><i class="fa-solid fa-comments"></i></div>
        <div class="meta"><b>Chat Live</b><small>Chat langsung dengan admin</small></div>
        <i class="fa-solid fa-chevron-right" style="color:var(--muted)"></i>
      </a>
    </div>
  </div>
</div>
<?php render_bottom_nav(); render_fab(); render_scripts(); ?>
