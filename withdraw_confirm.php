<?php
require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/layout.php';
require_login();
render_maintenance();
$u = current_user();
$wd = $_SESSION['wd_confirm'] ?? null;
if (!$wd) { redirect('/withdraw.php'); }

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    if (isset($_POST['confirm'])) {
        $pdo = db(); $pdo->beginTransaction();
        try {
            // Re-validate
            if ((float)$u['saldo_rupiah'] < $wd['amount']) throw new Exception('Saldo tidak cukup.');
            wallet_apply($pdo, $u['id'], 'IDR', -(float)$wd['amount'], 'withdraw', 'Penarikan #'.$u['id'], null);
            $ins = $pdo->prepare('INSERT INTO withdrawals(user_id,amount,fee_pct,fee_amount,received,bank_id,pin_ok,status) VALUES(?,?,?,?,?,?,1,"pending")');
            $ins->execute([$u['id'],$wd['amount'],$wd['fee_pct'],$wd['fee_amt'],$wd['received'],$wd['bank_id']]);
            $pdo->commit();
            unset($_SESSION['wd_confirm']);
            flash_set('success','Penarikan berhasil diajukan! Admin akan memproses dalam 1x24 jam.');
            redirect('/riwayat.php?tab=withdraw');
        } catch(Throwable $e){ $pdo->rollBack(); flash_set('error',$e->getMessage()); redirect('/withdraw.php'); }
    } else {
        unset($_SESSION['wd_confirm']); redirect('/withdraw.php');
    }
}
render_head('Konfirmasi Penarikan');
?>
<div class="app">
  <?php render_topbar('/withdraw.php','Konfirmasi Penarikan'); ?>
  <?= flash_render() ?>

  <div class="card" style="text-align:center;padding:24px;margin-bottom:14px">
    <i class="fa-solid fa-money-bill-transfer" style="font-size:48px;color:var(--cyan)"></i>
    <h3 style="margin:10px 0 4px">Konfirmasi Penarikan</h3>
    <p class="muted">Periksa detail penarikan sebelum konfirmasi</p>
  </div>

  <div class="card card-strong">
    <div style="display:flex;flex-direction:column;gap:10px">
      <div style="display:flex;justify-content:space-between;padding:10px;background:var(--bg-1);border-radius:12px">
        <span class="muted">Rekening Tujuan</span>
        <div style="text-align:right">
          <b><?= e($wd['bank']['bank_name']) ?></b><br>
          <small><?= e($wd['bank']['account_number']) ?> — <?= e($wd['bank']['account_name']) ?></small>
        </div>
      </div>
      <div style="display:flex;justify-content:space-between;padding:10px;background:var(--bg-1);border-radius:12px">
        <span class="muted">Nominal Ditarik</span><b><?= rupiah($wd['amount']) ?></b>
      </div>
      <?php if($wd['fee_amt'] > 0): ?>
      <div style="display:flex;justify-content:space-between;padding:10px;background:var(--bg-1);border-radius:12px">
        <span class="muted">Biaya Admin (<?= $wd['fee_pct'] ?>%)</span>
        <b style="color:var(--danger)">-<?= rupiah($wd['fee_amt']) ?></b>
      </div>
      <?php endif; ?>
      <div style="display:flex;justify-content:space-between;padding:14px;background:linear-gradient(135deg,rgba(34,197,94,.1),rgba(6,182,212,.1));border-radius:12px;border:1px solid rgba(34,197,94,.3)">
        <b style="font-size:16px">Jumlah Diterima</b>
        <b style="font-size:20px;color:var(--ok)"><?= rupiah($wd['received']) ?></b>
      </div>
    </div>

    <form method="POST" data-once style="display:grid;gap:8px;margin-top:14px">
      <?= csrf_field() ?>
      <button name="confirm" class="btn"><i class="fa-solid fa-check"></i> Konfirmasi Penarikan</button>
      <button name="cancel" class="btn secondary"><i class="fa-solid fa-xmark"></i> Batalkan</button>
    </form>
  </div>
</div>
<?php render_scripts(); ?>
