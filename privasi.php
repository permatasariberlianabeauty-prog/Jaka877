<?php
require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/layout.php';
$site = setting('site_name','NOXARA');
render_head('Kebijakan Privasi');
?>
<div class="app">
  <div class="card" style="line-height:1.7">
    <h2 style="color:var(--navy)">Kebijakan Privasi <?= e($site) ?></h2>
    <p>Dengan menggunakan platform ini, kamu menyetujui kebijakan privasi berikut:</p>
    <h3>Data yang Dikumpulkan</h3>
    <ul><li>Username, email, nomor WhatsApp</li><li>Riwayat transaksi</li><li>IP address untuk keamanan</li></ul>
    <h3>Penggunaan Data</h3>
    <ul><li>Operasional platform</li><li>Komunikasi terkait transaksi</li><li>Keamanan dan pencegahan penipuan</li></ul>
    <h3>Hak Pengguna</h3>
    <p>Kamu berhak meminta penghapusan akun dengan menghubungi admin.</p>
    <p style="color:var(--muted);font-size:12px;margin-top:16px">© <?= date('Y') ?> <?= e($site) ?></p>
  </div>
</div>
<?php render_scripts(); ?>
