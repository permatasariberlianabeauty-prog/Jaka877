<?php
require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/layout.php';
require_login();
$site = setting('site_name','NOXARA');
render_head('FAQ');
$faqs = [
  ['q'=>'Bagaimana cara deposit?','a'=>'Klik tombol Deposit di dashboard, pilih nominal, dan bayar via QRIS. Saldo masuk otomatis setelah pembayaran terverifikasi.'],
  ['q'=>'Berapa minimal deposit?','a'=>'Minimal deposit sesuai setting admin. Default: Rp 10.000.'],
  ['q'=>'Apa itu NX Coin?','a'=>'NX adalah mata uang internal platform. Kamu bisa mendapatkan NX dengan mining produk atau convert dari Rupiah.'],
  ['q'=>'Bagaimana cara withdraw?','a'=>'Convert NX ke Rupiah dulu, lalu masuk ke menu Penarikan, isi nominal, masukkan PIN, dan konfirmasi.'],
  ['q'=>'Berapa lama proses penarikan?','a'=>'Admin memproses penarikan dalam 1x24 jam kerja.'],
  ['q'=>'Apa itu saldo gratis?','a'=>'Saldo 2 NX gratis diberikan saat daftar. Bisa dipakai beli produk, tidak bisa ditarik. Berlaku 3 hari.'],
  ['q'=>'Bagaimana sistem referral?','a'=>'Bagikan kode referralmu. Kamu mendapat rabat deposit dan transaksi dari 3 level bawahan.'],
  ['q'=>'Apa perbedaan VIP?','a'=>'VIP 0: min withdraw Rp 100rb, biaya 10%. VIP 1 (deposit Rp 30rb+): min Rp 30rb, biaya 5%. VIP 2 (deposit Rp 1jt+): tidak ada min & biaya.'],
];
?>
<div class="app">
  <?php render_topbar('/profil.php','FAQ'); ?>
  <?php foreach($faqs as $i=>$faq): ?>
  <div class="card" style="margin-bottom:8px;cursor:pointer" onclick="toggleFaq(<?= $i ?>)">
    <div style="display:flex;justify-content:space-between;align-items:center">
      <b style="font-size:14px"><?= e($faq['q']) ?></b>
      <i class="fa-solid fa-chevron-down" id="faqArrow<?= $i ?>" style="color:var(--muted);transition:.2s"></i>
    </div>
    <div id="faqAns<?= $i ?>" style="display:none;color:var(--muted);font-size:13px;margin-top:8px;line-height:1.6">
      <?= e($faq['a']) ?>
    </div>
  </div>
  <?php endforeach; ?>
</div>
<script>
function toggleFaq(i){
  var el = document.getElementById('faqAns'+i);
  var ar = document.getElementById('faqArrow'+i);
  var open = el.style.display === 'block';
  el.style.display = open ? 'none' : 'block';
  ar.style.transform = open ? '' : 'rotate(180deg)';
}
</script>
<?php render_bottom_nav(); render_scripts(); ?>
