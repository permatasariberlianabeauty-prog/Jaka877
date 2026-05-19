<?php
require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/layout.php';
$site = setting('site_name','NOXARA');
render_head('Peringatan Risiko');
?>
<div class="app">
  <div class="card" style="border-left:5px solid var(--warn);line-height:1.7">
    <h2 style="color:var(--warn);display:flex;align-items:center;gap:8px">
      <i class="fa-solid fa-triangle-exclamation"></i> Peringatan Risiko
    </h2>
    <p><strong>BACA DENGAN SEKSAMA SEBELUM BERINVESTASI</strong></p>
    <p>Setiap bentuk investasi mengandung risiko kerugian, termasuk kemungkinan kehilangan seluruh modal yang diinvestasikan.</p>
    <h3>Risiko yang Perlu Diketahui:</h3>
    <ul>
      <li><b>Risiko Pasar:</b> Nilai investasi dapat turun maupun naik sewaktu-waktu.</li>
      <li><b>Risiko Likuiditas:</b> Tidak selalu tersedia dana untuk penarikan segera.</li>
      <li><b>Risiko Operasional:</b> Gangguan sistem dapat mempengaruhi transaksi.</li>
      <li><b>Tidak Ada Jaminan Profit:</b> Estimasi profit bersifat proyeksi, bukan kepastian.</li>
    </ul>
    <p style="background:#fef9e7;border-radius:10px;padding:12px;border-left:3px solid var(--warn)">
      <b>⚠️ Penting:</b> Jangan investasikan dana yang tidak mampu kamu tanggung kerugiannya.
      Investasi hanya dari dana lebih, bukan pinjaman.
    </p>
    <p>Platform ini bukan lembaga keuangan yang diatur oleh OJK. Penggunaan platform sepenuhnya atas risiko pengguna sendiri.</p>
    <p style="color:var(--muted);font-size:12px">© <?= date('Y') ?> <?= e($site) ?></p>
  </div>
  <?php if(user_id()): ?>
  <a href="/investasi.php" class="btn" style="margin-top:10px"><i class="fa-solid fa-arrow-left"></i> Kembali ke Toko</a>
  <?php endif; ?>
</div>
<?php render_scripts(); ?>
