<?php
require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/layout.php';
require_login();
render_maintenance();
$u      = current_user();
$min_dep= (float)setting('min_deposit', 10000);
$err = ''; $ok = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $amount  = (float)str_replace(['.','Rp',' '], '', $_POST['amount'] ?? 0);
    $voucher = strtoupper(trim($_POST['voucher'] ?? ''));

    if ($amount < $min_dep) { $err = "Minimal deposit " . rupiah($min_dep); }
    else {
        $disc = 0; $vdata = null;
        if ($voucher) {
            $vq = db()->prepare("SELECT * FROM vouchers WHERE code=? AND type='disc_deposit' AND status=1 AND (expires_at IS NULL OR expires_at>NOW())");
            $vq->execute([$voucher]); $vdata = $vq->fetch();
            if (!$vdata) { $err = 'Kode voucher tidak valid atau sudah tidak aktif.'; }
            elseif ($vdata['min_vip'] > $u['vip_level']) { $err = 'VIP kamu belum cukup untuk voucher ini.'; }
            else {
                $vc = db()->prepare('SELECT COUNT(*) FROM voucher_claims WHERE voucher_id=? AND user_id=?');
                $vc->execute([$vdata['id'], $u['id']]);
                if ($vc->fetchColumn() >= $vdata['max_per_user']) { $err = 'Kamu sudah memakai voucher ini.'; }
                else {
                    $total_claims = db()->prepare('SELECT COUNT(*) FROM voucher_claims WHERE voucher_id=?');
                    $total_claims->execute([$vdata['id']]);
                    if ($total_claims->fetchColumn() >= $vdata['max_claims']) { $err = 'Voucher sudah habis.'; }
                    else { $disc = round($amount * ($vdata['value'] / 100)); }
                }
            }
        }

        if (!$err) {
            $total = $amount - $disc;
            $license = setting('cashify_license','');
            $qris_id  = setting('cashify_qris_id','');
            $txid = null;

            if ($license && $qris_id) {
                // Generate QRIS Cashify
                $payload = json_encode(['qris_id'=>$qris_id,'amount'=>(int)$total,'note'=>'Deposit NOXARA #'.$u['id']]);
                $ctx = stream_context_create(['http'=>[
                    'method'=>'POST','header'=>"Content-Type: application/json\r\nAuthorization: Bearer $license\r\n",
                    'content'=>$payload,'timeout'=>15
                ]]);
                $res = @file_get_contents('https://api.cashify.id/v1/payment/create', false, $ctx);
                $rdata = $res ? json_decode($res, true) : null;
                $txid = $rdata['transaction_id'] ?? null;
            }

            // Insert deposit
            $ins = db()->prepare('INSERT INTO deposits(user_id,amount,total,voucher_code,voucher_disc,cashify_txid,status) VALUES(?,?,?,?,?,?,?)');
            $ins->execute([$u['id'], $amount, $total, $voucher?:null, $disc, $txid, 'pending']);
            $dep_id = (int)db()->lastInsertId();

            if ($vdata) {
                db()->prepare('INSERT INTO voucher_claims(voucher_id,user_id,deposit_id) VALUES(?,?,?)')->execute([$vdata['id'],$u['id'],$dep_id]);
            }

            redirect('/deposit_pay.php?id=' . $dep_id);
        }
    }
}

render_head('Deposit');
?>
<div class="app">
  <?php render_topbar('/dashboard.php','Deposit'); ?>
  <?= flash_render() ?>

  <!-- Saldo -->
  <div class="balance" style="padding:16px">
    <div class="label">Saldo Rupiah</div>
    <div class="value"><?= rupiah($u['saldo_rupiah']) ?></div>
  </div>

  <?php if($err): ?><div class="flash flash-err"><?= e($err) ?></div><?php endif; ?>

  <div class="card">
    <form method="POST" data-once>
      <?= csrf_field() ?>
      <div class="field">
        <label><i class="fa-solid fa-money-bill"></i> Nominal Deposit</label>
        <input type="text" name="amount" id="amountInput" placeholder="Contoh: 50000" required data-rupiah>
        <div class="hint">Minimal <?= rupiah($min_dep) ?></div>
      </div>

      <label style="font-size:13px;font-weight:600;color:var(--navy-2);display:block;margin-bottom:8px">Nominal Cepat</label>
      <div class="chips" style="margin-bottom:14px">
        <?php foreach([10000,30000,50000,100000,500000,1000000] as $n): ?>
        <button type="button" class="chip" data-fill="<?= number_format($n,0,'.','.') ?>" data-target="#amountInput"><?= rupiah($n) ?></button>
        <?php endforeach; ?>
      </div>

      <div class="field">
        <label><i class="fa-solid fa-ticket"></i> Kode Voucher (opsional)</label>
        <input type="text" name="voucher" placeholder="Masukkan kode voucher" value="<?= e($_POST['voucher']??'') ?>">
      </div>

      <div class="card" style="background:#eef6fd;border-radius:14px;padding:12px;margin-bottom:14px">
        <div style="display:flex;gap:6px;align-items:center"><i class="fa-solid fa-qrcode" style="color:var(--cyan)"></i>
          <b>Pembayaran via QRIS</b></div>
        <small class="muted">Scan QRIS di halaman berikutnya. Saldo masuk otomatis setelah pembayaran dikonfirmasi.</small>
      </div>

      <button class="btn" type="submit"><i class="fa-solid fa-arrow-right"></i> Lanjut Bayar</button>
    </form>
  </div>
</div>
<?php render_bottom_nav(); render_fab(); render_scripts(); ?>
