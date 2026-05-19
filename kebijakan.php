<?php
require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/layout.php';
$site = setting('site_name','NOXARA');
render_head('Kebijakan & Privasi');
?>
<div class="app">
  <?php if(user_id()) render_topbar('/profil.php','Kebijakan & Privasi'); ?>
  <div class="card" style="line-height:1.7">
    <h2 style="color:var(--navy)">Kebijakan Privasi & Syarat Ketentuan</h2>
    <h3>1. Pengumpulan Data</h3>
    <p>Kami mengumpulkan data registrasi (username, email, WhatsApp) untuk keperluan operasional platform. Data tidak dibagikan kepada pihak ketiga.</p>
    <h3>2. Keamanan</h3>
    <p>Kata sandi dan PIN disimpan terenkripsi. Gunakan kata sandi yang kuat dan jangan bagikan kepada siapapun.</p>
    <h3>3. Transaksi</h3>
    <p>Semua transaksi dicatat dan bersifat final. Kesalahan transfer yang disebabkan user tidak dapat dikembalikan.</p>
    <h3>4. Penangguhan Akun</h3>
    <p>Akun dapat ditangguhkan jika terbukti melakukan kecurangan, manipulasi, atau pelanggaran ketentuan.</p>
    <h3>5. Perubahan Ketentuan</h3>
    <p>Platform berhak mengubah ketentuan sewaktu-waktu. Pengguna akan diberitahu melalui pengumuman.</p>
    <p style="color:var(--muted);font-size:12px;margin-top:16px">Terakhir diperbarui: <?= date('d M Y') ?></p>
  </div>
</div>
<?php if(user_id()) { render_bottom_nav(); render_fab(); } render_scripts(); ?>
