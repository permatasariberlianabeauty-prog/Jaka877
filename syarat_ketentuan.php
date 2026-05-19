<?php
require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/layout.php';
$site = setting('site_name','NOXARA');
render_head('Syarat & Ketentuan');
?>
<div class="app">
  <div class="card" style="line-height:1.7">
    <h2 style="color:var(--navy)">Syarat & Ketentuan <?= e($site) ?></h2>
    <p>Dengan mendaftar dan menggunakan platform ini, kamu menyetujui syarat dan ketentuan berikut:</p>
    <h3>1. Pendaftaran</h3>
    <p>Pengguna wajib memberikan data yang benar dan valid. Satu orang hanya boleh memiliki satu akun.</p>
    <h3>2. Transaksi</h3>
    <p>Semua transaksi bersifat final. Pengguna bertanggung jawab atas transaksi yang dilakukan.</p>
    <h3>3. Larangan</h3>
    <ul><li>Manipulasi sistem atau kecurangan</li><li>Penggunaan akun orang lain</li><li>Aktivitas ilegal</li></ul>
    <h3>4. Penangguhan</h3>
    <p>Platform berhak menangguhkan akun yang melanggar ketentuan tanpa pemberitahuan sebelumnya.</p>
    <p style="color:var(--muted);font-size:12px;margin-top:16px">© <?= date('Y') ?> <?= e($site) ?></p>
  </div>
</div>
<?php render_scripts(); ?>
