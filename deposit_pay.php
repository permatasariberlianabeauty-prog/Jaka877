<?php
require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/layout.php';
require_login();
$u   = current_user();
$id  = (int)($_GET['id'] ?? 0);
$dep = db()->prepare('SELECT * FROM deposits WHERE id=? AND user_id=?');
$dep->execute([$id, $u['id']]); $dep = $dep->fetch();
if (!$dep) { redirect('/deposit.php'); }

// Check status via Cashify
$status_msg = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['check'])) {
    csrf_check();
    if ($dep['status'] === 'sukses') {
        flash_set('success', 'Pembayaran sudah dikonfirmasi! Saldo kamu sudah bertambah.');
    } elseif ($dep['cashify_txid']) {
        $license = setting('cashify_license','');
        if ($license) {
            $url = "https://api.cashify.id/v1/payment/check?transaction_id=" . urlencode($dep['cashify_txid']);
            $ctx = stream_context_create(['http'=>['header'=>"Authorization: Bearer $license\r\n",'timeout'=>10]]);
            $res = @file_get_contents($url, false, $ctx);
            $data = $res ? json_decode($res, true) : null;
            if ($data && strtolower($data['status'] ?? '') === 'paid' && !$dep['credited']) {
                $pdo = db(); $pdo->beginTransaction();
                try {
                    $chk = $pdo->prepare('SELECT credited FROM deposits WHERE id=? FOR UPDATE');
                    $chk->execute([$id]); $row = $chk->fetch();
                    if ($row && !$row['credited']) {
                        $pdo->prepare('UPDATE deposits SET status="sukses",credited=1,updated_at=NOW() WHERE id=?')->execute([$id]);
                        wallet_apply($pdo, $u['id'], 'IDR', $dep['amount'], 'deposit', 'Deposit sukses #'.$id, $id);
                        $pdo->prepare('UPDATE users SET total_deposit=total_deposit+? WHERE id=?')->execute([$dep['amount'], $u['id']]);
                        $pdo->commit();
                        vip_recompute($u['id']);
                        referral_pay_rebate($u['id'], 'deposit', $dep['amount']);
                        flash_set('success', 'Pembayaran sukses! Saldo ' . rupiah($dep['amount']) . ' sudah masuk.');
                    } else { $pdo->rollBack(); flash_set('info','Pembayaran sudah diproses sebelumnya.'); }
                } catch(Throwable $e){ $pdo->rollBack(); flash_set('error','Gagal memproses.'); }
            } else {
                flash_set('info', 'Pembayaran belum diterima. Pastikan sudah scan dan bayar QRIS.');
            }
        }
    } else {
        flash_set('info', 'Menunggu konfirmasi admin.');
    }
    redirect('/deposit_pay.php?id=' . $id);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['cancel'])) {
    csrf_check();
    if ($dep['status'] === 'pending') {
        db()->prepare('UPDATE deposits SET status="batal" WHERE id=? AND status="pending"')->execute([$id]);
        flash_set('info','Deposit dibatalkan.');
        redirect('/deposit.php');
    }
}

// Refresh dep
$dep = db()->prepare('SELECT * FROM deposits WHERE id=?'); $dep->execute([$id]); $dep = $dep->fetch();
render_head('Pembayaran Deposit');
?>
<div class="app">
  <?php render_topbar('/deposit.php','Pembayaran'); ?>
  <?= flash_render() ?>

  <div class="card" style="text-align:center;padding:24px">
    <?php
    $st = $dep['status'];
    $icon = $st==='sukses' ? '<i class="fa-solid fa-circle-check" style="font-size:56px;color:var(--ok)"></i>'
           :($st==='batal' ? '<i class="fa-solid fa-circle-xmark" style="font-size:56px;color:var(--danger)"></i>'
           :'<i class="fa-solid fa-clock" style="font-size:56px;color:var(--warn)"></i>');
    echo $icon;
    ?>
    <h3 style="margin:10px 0 4px">
      <?= $st==='sukses'?'Pembayaran Berhasil!':($st==='batal'?'Deposit Dibatalkan':'Menunggu Pembayaran') ?>
    </h3>
    <p class="muted">ID Deposit: #<?= $dep['id'] ?></p>

    <div style="background:var(--bg-1);border-radius:16px;padding:14px;margin:14px 0;text-align:left">
      <div style="display:flex;justify-content:space-between;margin-bottom:6px">
        <span class="muted">Nominal</span><b><?= rupiah($dep['amount']) ?></b>
      </div>
      <?php if($dep['voucher_disc']>0): ?>
      <div style="display:flex;justify-content:space-between;margin-bottom:6px">
        <span class="muted">Diskon Voucher</span><b style="color:var(--ok)">-<?= rupiah($dep['voucher_disc']) ?></b>
      </div>
      <?php endif; ?>
      <div style="display:flex;justify-content:space-between;padding-top:8px;border-top:1px solid #dce9f5">
        <span><b>Total Bayar</b></span><b style="font-size:18px;color:var(--primary)"><?= rupiah($dep['total']) ?></b>
      </div>
    </div>

    <?php if($dep['cashify_txid'] && $st==='pending'): ?>
    <div style="background:#fff;border:2px dashed var(--cyan);border-radius:16px;padding:16px;margin-bottom:14px">
      <p style="font-size:13px;color:var(--muted);margin:0 0 8px">Scan QRIS di bawah untuk membayar</p>
      <div style="font-size:12px;color:var(--muted);word-break:break-all">TX: <?= e($dep['cashify_txid']) ?></div>
      <p style="font-size:12px;color:var(--warn);margin:8px 0 0"><i class="fa-solid fa-clock"></i> Berlaku 2 jam sejak pembuatan</p>
    </div>
    <?php endif; ?>

    <?php if($st==='pending'): ?>
    <form method="POST" style="display:grid;gap:8px">
      <?= csrf_field() ?>
      <button name="check" class="btn"><i class="fa-solid fa-rotate"></i> Cek Status Pembayaran</button>
      <button name="cancel" class="btn secondary" type="submit" onclick="return confirm('Batalkan deposit ini?')"><i class="fa-solid fa-xmark"></i> Batalkan</button>
    </form>
    <?php elseif($st==='sukses'): ?>
    <a href="/dashboard.php" class="btn"><i class="fa-solid fa-house"></i> Kembali ke Dashboard</a>
    <?php else: ?>
    <a href="/deposit.php" class="btn"><i class="fa-solid fa-repeat"></i> Deposit Lagi</a>
    <?php endif; ?>
  </div>
</div>
<?php render_bottom_nav(); render_scripts(); ?>
