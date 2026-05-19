<?php
require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/layout.php';
require_login();
render_maintenance();
$u   = current_user();
$vip = vip_get($u['vip_level']);
$err = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $amount = (float)str_replace(['.','Rp',' '],'', $_POST['amount'] ?? 0);
    $pin    = $_POST['pin'] ?? '';
    $bank_id= (int)($_POST['bank_id'] ?? 0);

    // Validasi PIN
    if (!$u['pin']) { $err = 'Buat PIN terlebih dahulu di menu Profil.'; }
    elseif (!password_verify($pin, $u['pin'])) { $err = 'PIN salah.'; }
    else {
        $bq = db()->prepare('SELECT * FROM user_banks WHERE id=? AND user_id=?');
        $bq->execute([$bank_id, $u['id']]); $bank = $bq->fetch();
        if (!$bank) { $err = 'Pilih rekening bank/e-wallet terlebih dahulu.'; }
        else {
            $min_wd = (float)$vip['min_withdraw'];
            $fee_pct= (float)$vip['fee_pct'];
            if ($min_wd > 0 && $amount < $min_wd) { $err = 'Minimal penarikan ' . rupiah($min_wd) . ' untuk VIP ' . $u['vip_level'] . '.'; }
            else {
                // Cek saldo gratis tidak bisa tarik
                $saldo_bisa_tarik = (float)$u['saldo_rupiah'];
                if ($amount > $saldo_bisa_tarik) { $err = 'Saldo tidak cukup.'; }
                else {
                    $fee_amt = round($amount * $fee_pct / 100, 2);
                    $received = $amount - $fee_amt;
                    // Simpan ke session untuk konfirmasi
                    $_SESSION['wd_confirm'] = [
                        'amount'   => $amount,
                        'fee_pct'  => $fee_pct,
                        'fee_amt'  => $fee_amt,
                        'received' => $received,
                        'bank_id'  => $bank_id,
                        'bank'     => $bank,
                    ];
                    redirect('/withdraw_confirm.php');
                }
            }
        }
    }
}

$banks = db()->prepare('SELECT * FROM user_banks WHERE user_id=?');
$banks->execute([$u['id']]); $banks = $banks->fetchAll();

render_head('Penarikan');
?>
<div class="app">
  <?php render_topbar('/dashboard.php','Penarikan'); ?>
  <?= flash_render() ?>
  <?php if($err): ?><div class="flash flash-err"><?= e($err) ?></div><?php endif; ?>

  <!-- Saldo & VIP -->
  <div class="balance" style="padding:16px">
    <div style="display:flex;justify-content:space-between;align-items:center">
      <div>
        <div class="label">Saldo Rupiah</div>
        <div class="value"><?= rupiah($u['saldo_rupiah']) ?></div>
      </div>
      <div class="vip"><?= e($vip['name'] ?? 'VIP '.$u['vip_level']) ?></div>
    </div>
  </div>

  <!-- Info VIP -->
  <div class="card" style="margin-bottom:14px">
    <div style="display:grid;grid-template-columns:1fr 1fr;gap:10px">
      <div style="background:var(--bg-1);border-radius:12px;padding:10px;text-align:center">
        <div style="font-size:12px" class="muted">Min. Withdraw</div>
        <b><?= $vip['min_withdraw'] > 0 ? rupiah($vip['min_withdraw']) : 'Tidak Ada' ?></b>
      </div>
      <div style="background:var(--bg-1);border-radius:12px;padding:10px;text-align:center">
        <div style="font-size:12px" class="muted">Biaya Admin</div>
        <b><?= $vip['fee_pct'] > 0 ? $vip['fee_pct'].'%' : 'Gratis' ?></b>
      </div>
    </div>
  </div>

  <?php if(!$u['pin']): ?>
  <div class="card" style="border-left:4px solid var(--warn);text-align:center">
    <i class="fa-solid fa-lock" style="font-size:28px;color:var(--warn)"></i>
    <p>Buat PIN terlebih dahulu untuk melakukan penarikan</p>
    <a href="/ubah_pin.php" class="btn"><i class="fa-solid fa-key"></i> Buat PIN Sekarang</a>
  </div>
  <?php elseif(!$banks): ?>
  <div class="card" style="border-left:4px solid var(--warn);text-align:center">
    <i class="fa-solid fa-building-columns" style="font-size:28px;color:var(--warn)"></i>
    <p>Tambahkan rekening bank/e-wallet terlebih dahulu</p>
    <a href="/bank.php" class="btn"><i class="fa-solid fa-plus"></i> Tambah Rekening</a>
  </div>
  <?php else: ?>
  <div class="card card-strong">
    <form method="POST" data-once>
      <?= csrf_field() ?>
      <div class="field">
        <label><i class="fa-solid fa-building-columns"></i> Rekening Tujuan</label>
        <select name="bank_id" required>
          <option value="">-- Pilih Rekening --</option>
          <?php foreach($banks as $b): ?>
          <option value="<?= $b['id'] ?>"><?= e($b['bank_name']) ?> — <?= e($b['account_number']) ?> (<?= e($b['account_name']) ?>)</option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="field">
        <label><i class="fa-solid fa-money-bill"></i> Nominal Penarikan</label>
        <input type="text" name="amount" id="wdAmount" placeholder="Contoh: 100000" required data-rupiah oninput="calcWd()">
        <?php if($vip['min_withdraw']>0): ?>
        <div class="hint">Minimal: <?= rupiah($vip['min_withdraw']) ?></div>
        <?php endif; ?>
      </div>

      <?php if($vip['fee_pct'] > 0): ?>
      <div id="wdCalc" style="background:var(--bg-1);border-radius:14px;padding:12px;margin-bottom:14px;display:none">
        <div style="display:flex;justify-content:space-between;margin-bottom:6px">
          <span class="muted">Nominal Ditarik</span><span id="wdAmt">-</span>
        </div>
        <div style="display:flex;justify-content:space-between;margin-bottom:6px">
          <span class="muted">Biaya Admin (<?= $vip['fee_pct'] ?>%)</span><span id="wdFee" style="color:var(--danger)">-</span>
        </div>
        <div style="display:flex;justify-content:space-between;border-top:1px solid #dce9f5;padding-top:8px">
          <b>Jumlah Diterima</b><b id="wdReceived" style="color:var(--ok)">-</b>
        </div>
      </div>
      <?php endif; ?>

      <div class="field">
        <label><i class="fa-solid fa-key"></i> PIN Keamanan</label>
        <input type="password" name="pin" placeholder="Masukkan PIN" maxlength="6" required>
      </div>
      <button class="btn" type="submit"><i class="fa-solid fa-paper-plane"></i> Ajukan Penarikan</button>
    </form>
  </div>
  <?php endif; ?>

  <div style="margin-top:10px">
    <a href="/bank.php" class="btn secondary small"><i class="fa-solid fa-plus"></i> Kelola Rekening</a>
    <a href="/convert.php?dir=nx_to_idr" class="btn secondary small" style="margin-left:8px"><i class="fa-solid fa-arrows-rotate"></i> Convert NX dulu</a>
  </div>
</div>

<script>
var FEE_PCT = <?= (float)($vip['fee_pct'] ?? 0) ?>;
function calcWd(){
  var v = parseFloat(document.getElementById('wdAmount').value.replace(/\./g,'')) || 0;
  var calc = document.getElementById('wdCalc');
  if(!calc) return;
  if(v > 0){ calc.style.display='block'; } else { calc.style.display='none'; return; }
  var fee = Math.round(v * FEE_PCT / 100);
  var rec = v - fee;
  document.getElementById('wdAmt').textContent = 'Rp '+v.toLocaleString('id-ID');
  document.getElementById('wdFee').textContent = '-Rp '+fee.toLocaleString('id-ID');
  document.getElementById('wdReceived').textContent = 'Rp '+rec.toLocaleString('id-ID');
}
</script>
<?php render_bottom_nav(); render_fab(); render_scripts(); ?>
