<?php
require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/layout.php';
require_login();
render_maintenance();
$u    = current_user();
$rate = nx_rate();
$dir  = $_GET['dir'] ?? 'idr_to_nx'; // idr_to_nx | nx_to_idr
$err = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $dir    = $_POST['dir'] ?? 'idr_to_nx';
    $amount = (float)str_replace(['.','Rp',' '],'',$_POST['amount'] ?? 0);

    if ($amount <= 0) { $err = 'Nominal tidak valid.'; }
    else {
        $pdo = db(); $pdo->beginTransaction();
        try {
            if ($dir === 'idr_to_nx') {
                $nx_out = round($amount / $rate, 4);
                wallet_apply($pdo, $u['id'], 'IDR', -$amount, 'convert', "Convert IDR→NX $amount");
                wallet_apply($pdo, $u['id'], 'NX',  $nx_out,  'convert', "Convert IDR→NX diterima $nx_out NX");
                $pdo->commit();
                flash_set('success', "Berhasil convert " . rupiah($amount) . " → " . nx_fmt($nx_out));
            } else {
                $nx_in  = (float)$amount;
                $idr_out = round($nx_in * $rate, 2);
                // cek saldo NX (tidak boleh pakai gratis untuk convert ke IDR)
                $nx_real = (float)$u['saldo_nx'];
                if ($nx_real < $nx_in) { throw new Exception('Saldo NX tidak cukup. Saldo gratis tidak bisa dikonversi ke Rupiah.'); }
                wallet_apply($pdo, $u['id'], 'NX',  -$nx_in,  'convert', "Convert NX→IDR $nx_in NX");
                wallet_apply($pdo, $u['id'], 'IDR',  $idr_out, 'convert', "Convert NX→IDR diterima " . rupiah($idr_out));
                $pdo->commit();
                flash_set('success', "Berhasil convert " . nx_fmt($nx_in) . " → " . rupiah($idr_out));
            }
            redirect('/convert.php');
        } catch(Throwable $e) {
            $pdo->rollBack(); $err = $e->getMessage();
        }
    }
    $u = current_user();
}

render_head('Convert');
?>
<div class="app">
  <?php render_topbar('/dashboard.php','Convert Saldo'); ?>
  <?= flash_render() ?>
  <?php if($err): ?><div class="flash flash-err"><?= e($err) ?></div><?php endif; ?>

  <!-- Tabs -->
  <div class="tabs">
    <a href="?dir=idr_to_nx" class="<?= $dir==='idr_to_nx'?'active':'' ?>"><i class="fa-solid fa-arrow-right"></i> IDR → NX</a>
    <a href="?dir=nx_to_idr" class="<?= $dir==='nx_to_idr'?'active':'' ?>"><i class="fa-solid fa-arrow-left"></i> NX → IDR</a>
  </div>

  <!-- Saldo -->
  <div style="display:grid;grid-template-columns:1fr 1fr;gap:10px;margin-bottom:14px">
    <div class="card" style="text-align:center;padding:14px">
      <div class="muted" style="font-size:12px">Saldo Rupiah</div>
      <div style="font-weight:800;font-size:16px;color:var(--navy)"><?= rupiah($u['saldo_rupiah']) ?></div>
    </div>
    <div class="card" style="text-align:center;padding:14px">
      <div class="muted" style="font-size:12px">Saldo NX</div>
      <div style="font-weight:800;font-size:16px;color:var(--primary)"><?= nx_fmt($u['saldo_nx']) ?></div>
    </div>
  </div>

  <div class="card card-strong">
    <div style="background:var(--bg-1);border-radius:14px;padding:12px;margin-bottom:14px;display:flex;align-items:center;gap:8px">
      <i class="fa-solid fa-circle-info" style="color:var(--cyan)"></i>
      <span style="font-size:13px">Kurs hari ini: <b>1 NX = <?= rupiah($rate) ?></b></span>
    </div>

    <form method="POST" data-once id="convertForm">
      <?= csrf_field() ?>
      <input type="hidden" name="dir" value="<?= e($dir) ?>">

      <?php if($dir === 'idr_to_nx'): ?>
      <div class="field">
        <label><i class="fa-solid fa-money-bill-wave"></i> Nominal Rupiah</label>
        <input type="text" name="amount" id="cvAmt" placeholder="Contoh: 60000" required data-rupiah oninput="calcConvert()">
      </div>
      <div class="card" style="background:#eef6fd;border-radius:14px;padding:12px;margin-bottom:14px">
        <div class="muted" style="font-size:12px;margin-bottom:4px">Estimasi diterima:</div>
        <div style="font-weight:800;font-size:20px;color:var(--primary)" id="cvResult">0 NX</div>
      </div>
      <?php else: ?>
      <div class="field">
        <label><i class="fa-solid fa-coins"></i> Jumlah NX</label>
        <input type="text" name="amount" id="cvAmt" placeholder="Contoh: 1.5" required oninput="calcConvert()">
        <div class="hint">Maks: <?= nx_fmt($u['saldo_nx']) ?> (saldo gratis tidak bisa dikonversi)</div>
      </div>
      <div class="card" style="background:#eef6fd;border-radius:14px;padding:12px;margin-bottom:14px">
        <div class="muted" style="font-size:12px;margin-bottom:4px">Estimasi diterima:</div>
        <div style="font-weight:800;font-size:20px;color:var(--ok)" id="cvResult">Rp 0</div>
      </div>
      <?php endif; ?>

      <button class="btn" type="submit"><i class="fa-solid fa-arrows-rotate"></i> Convert Sekarang</button>
    </form>
  </div>
</div>

<script>
var RATE = <?= $rate ?>;
var DIR  = '<?= $dir ?>';
function calcConvert(){
  var v = parseFloat(document.getElementById('cvAmt').value.replace(/\./g,'').replace(',','.')) || 0;
  var r = document.getElementById('cvResult');
  if(!r) return;
  if(DIR === 'idr_to_nx'){
    r.textContent = (v / RATE).toFixed(4) + ' NX';
  } else {
    r.textContent = 'Rp ' + (v * RATE).toLocaleString('id-ID');
  }
}
</script>
<?php render_bottom_nav(); render_fab(); render_scripts(); ?>
