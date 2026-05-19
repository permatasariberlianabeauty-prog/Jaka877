<?php
require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/layout.php';
require_login();
$u = current_user(); $err = ''; $ok = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $code = strtoupper(trim($_POST['code'] ?? ''));
    if (!$code) { $err = 'Masukkan kode voucher.'; }
    else {
        $vq = db()->prepare("SELECT * FROM vouchers WHERE code=? AND status=1 AND (expires_at IS NULL OR expires_at>NOW())");
        $vq->execute([$code]); $vdata = $vq->fetch();
        if (!$vdata) { $err = 'Kode voucher tidak tersedia atau sudah tidak aktif.'; }
        elseif ($vdata['min_vip'] > $u['vip_level']) { $err = 'VIP kamu belum cukup untuk voucher ini. Diperlukan VIP '.$vdata['min_vip'].'.'; }
        else {
            $vc = db()->prepare('SELECT COUNT(*) FROM voucher_claims WHERE voucher_id=? AND user_id=?');
            $vc->execute([$vdata['id'],$u['id']]);
            if ($vc->fetchColumn() >= $vdata['max_per_user']) { $err = 'Kamu sudah memakai voucher ini.'; }
            else {
                $tc = db()->prepare('SELECT COUNT(*) FROM voucher_claims WHERE voucher_id=?');
                $tc->execute([$vdata['id']]);
                if ($tc->fetchColumn() >= $vdata['max_claims']) { $err = 'Voucher sudah habis.'; }
                else {
                    if ($vdata['type'] === 'bonus_nx') {
                        $pdo = db(); $pdo->beginTransaction();
                        try {
                            wallet_apply($pdo, $u['id'], 'NX', (float)$vdata['value'], 'voucher', 'Bonus NX voucher '.$code, $vdata['id']);
                            $pdo->prepare('INSERT INTO voucher_claims(voucher_id,user_id) VALUES(?,?)')->execute([$vdata['id'],$u['id']]);
                            $pdo->commit();
                            $ok = 'Voucher berhasil! Kamu mendapat +'.$vdata['value'].' NX.';
                        } catch(Throwable $e){ $pdo->rollBack(); $err=$e->getMessage(); }
                    } else {
                        // disc_deposit / disc_product / disc_trans sudah dihandle saat dipakai
                        $ok = 'Voucher valid! Gunakan kode ini saat deposit atau beli produk untuk mendapat diskon '.$vdata['value'].'%.';
                    }
                }
            }
        }
    }
}

$vouchers = db()->prepare("SELECT v.*, (SELECT COUNT(*) FROM voucher_claims vc WHERE vc.voucher_id=v.id AND vc.user_id=?) as used
    FROM vouchers v WHERE v.status=1 AND v.min_vip<=? AND (v.expires_at IS NULL OR v.expires_at>NOW()) ORDER BY v.min_vip ASC");
$vouchers->execute([$u['id'],$u['vip_level']]); $vouchers = $vouchers->fetchAll();

$type_label = ['bonus_nx'=>'Bonus NX','disc_deposit'=>'Diskon Deposit','disc_product'=>'Diskon Produk','disc_trans'=>'Diskon Transaksi'];
render_head('Voucher');
?>
<div class="app">
  <?php render_topbar('/dashboard.php','Voucher'); ?>
  <?= flash_render() ?>

  <?php if($err): ?><div class="flash flash-err"><?= e($err) ?></div><?php endif; ?>
  <?php if($ok):  ?><div class="flash flash-ok"><?= e($ok) ?></div><?php endif; ?>

  <!-- Redeem -->
  <div class="card card-strong" style="margin-bottom:14px">
    <b style="display:block;margin-bottom:10px"><i class="fa-solid fa-ticket" style="color:var(--cyan)"></i> Redeem Voucher</b>
    <form method="POST" data-once>
      <?= csrf_field() ?>
      <div class="row">
        <div class="field" style="flex:1;margin-bottom:0">
          <input type="text" name="code" placeholder="Masukkan kode voucher" style="text-transform:uppercase" value="<?= e($_POST['code']??'') ?>">
        </div>
        <button class="btn" style="width:auto;padding:14px 18px;flex-shrink:0" type="submit"><i class="fa-solid fa-paper-plane"></i></button>
      </div>
    </form>
  </div>

  <!-- Daftar Voucher Tersedia -->
  <?php if($vouchers): ?>
  <div class="card">
    <b style="display:block;margin-bottom:10px"><i class="fa-solid fa-list" style="color:var(--primary)"></i> Voucher Tersedia</b>
    <?php foreach($vouchers as $v): ?>
    <div style="background:<?= $v['used']?'#f9f9f9':'#fff' ?>;border:1px solid <?= $v['used']?'#ddd':'var(--border)' ?>;border-radius:16px;padding:14px;margin-bottom:8px">
      <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:6px">
        <div style="font-family:monospace;font-weight:800;font-size:16px;color:var(--primary);letter-spacing:1px"><?= e($v['code']) ?></div>
        <?php if($v['used']): ?>
        <span class="badge b-ok">Sudah Dipakai</span>
        <?php else: ?>
        <button class="btn small" onclick="document.querySelector('[name=code]').value='<?= e($v['code']) ?>'; document.querySelector('[name=code]').closest('form').scrollIntoView()">
          <i class="fa-solid fa-copy"></i> Pakai
        </button>
        <?php endif; ?>
      </div>
      <div style="display:flex;gap:8px;flex-wrap:wrap">
        <span class="badge b-info"><?= $type_label[$v['type']]??$v['type'] ?></span>
        <span class="badge b-ok">+<?= $v['value'] ?> <?= $v['type']==='bonus_nx'?'NX':'%' ?></span>
        <?php if($v['min_vip']>0): ?>
        <span class="badge b-warn">Min VIP <?= $v['min_vip'] ?></span>
        <?php endif; ?>
      </div>
      <?php if($v['expires_at']): ?>
      <div class="muted" style="font-size:11px;margin-top:6px"><i class="fa-solid fa-clock"></i> Berakhir: <?= date('d M Y',strtotime($v['expires_at'])) ?></div>
      <?php endif; ?>
    </div>
    <?php endforeach; ?>
  </div>
  <?php else: ?>
  <div class="empty"><i class="fa-solid fa-ticket-slash"></i><p>Tidak ada voucher tersedia saat ini</p></div>
  <?php endif; ?>
</div>
<?php render_bottom_nav(); render_fab(); render_scripts(); ?>
