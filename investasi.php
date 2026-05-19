<?php
require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/layout.php';
require_login();
render_maintenance();
$u    = current_user();
$err = ''; $ok = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $mid     = (int)($_POST['machine_id'] ?? 0);
    $voucher = strtoupper(trim($_POST['voucher'] ?? ''));

    $mq = db()->prepare('SELECT * FROM machines WHERE id=? AND status=1');
    $mq->execute([$mid]); $machine = $mq->fetch();
    if (!$machine) { $err = 'Produk tidak ditemukan.'; }
    else {
        $price = (float)$machine['price_nx'];
        $disc  = 0; $vdata = null;
        if ($voucher) {
            $vq = db()->prepare("SELECT * FROM vouchers WHERE code=? AND type='disc_product' AND status=1 AND (expires_at IS NULL OR expires_at>NOW())");
            $vq->execute([$voucher]); $vdata = $vq->fetch();
            if (!$vdata) { $err = 'Voucher tidak valid.'; }
            elseif ($vdata['min_vip'] > $u['vip_level']) { $err = 'VIP belum cukup.'; }
            else {
                $vc = db()->prepare('SELECT COUNT(*) FROM voucher_claims WHERE voucher_id=? AND user_id=?');
                $vc->execute([$vdata['id'],$u['id']]);
                if ($vc->fetchColumn() >= $vdata['max_per_user']) { $err='Voucher sudah dipakai.'; }
                else {
                    $tot_c = db()->prepare('SELECT COUNT(*) FROM voucher_claims WHERE voucher_id=?');
                    $tot_c->execute([$vdata['id']]);
                    if ($tot_c->fetchColumn() >= $vdata['max_claims']) { $err='Voucher habis.'; }
                    else { $disc = round($price * ($vdata['value']/100), 4); }
                }
            }
        }
        if (!$err) {
            $final_price = $price - $disc;
            $nx_total = (float)$u['saldo_nx'] + (float)$u['saldo_gratis'];
            if ($nx_total < $final_price) { $err = 'Saldo NX tidak cukup.'; }
            else {
                $pdo = db(); $pdo->beginTransaction();
                try {
                    // Kurangi saldo gratis dulu, sisanya dari NX
                    $gratis = (float)$u['saldo_gratis'];
                    $use_gratis = min($gratis, $final_price);
                    $use_nx     = $final_price - $use_gratis;
                    if ($use_gratis > 0) wallet_apply($pdo, $u['id'], 'NX_GRATIS', -$use_gratis, 'beli_produk', 'Beli '.$machine['name'].' (gratis)', $mid);
                    if ($use_nx > 0)     wallet_apply($pdo, $u['id'], 'NX',        -$use_nx,     'beli_produk', 'Beli '.$machine['name'], $mid);

                    $start = date('Y-m-d'); $end = date('Y-m-d', strtotime("+{$machine['duration_days']} days"));
                    $ins = $pdo->prepare('INSERT INTO user_machines(user_id,machine_id,price_paid,start_date,end_date,status) VALUES(?,?,?,?,?,?)');
                    $ins->execute([$u['id'],$mid,$final_price,$start,$end,'aktif']);
                    $um_id = $pdo->lastInsertId();
                    if ($vdata) $pdo->prepare('INSERT INTO voucher_claims(voucher_id,user_id) VALUES(?,?)')->execute([$vdata['id'],$u['id']]);
                    $pdo->commit();
                    flash_set('success','Produk '.$machine['name'].' berhasil diaktifkan! Mulai mining di menu Kerja.');
                    redirect('/kerja.php');
                } catch(Throwable $e){ $pdo->rollBack(); $err=$e->getMessage(); }
            }
        }
    }
    $u = current_user();
}

$active_tab = $_GET['cat'] ?? 'Basic';
$cats = ['Basic','Pro','Hard'];
render_head('Investasi');
?>
<div class="app">
  <?php render_topbar('/dashboard.php','Toko Produk'); ?>
  <?= flash_render() ?>
  <?php if($err): ?><div class="flash flash-err"><?= e($err) ?></div><?php endif; ?>

  <!-- NX Balance -->
  <div style="display:grid;grid-template-columns:1fr 1fr;gap:10px;margin-bottom:14px">
    <div class="card" style="text-align:center;padding:14px">
      <div class="muted" style="font-size:12px">Saldo NX</div>
      <div style="font-weight:800;font-size:16px;color:var(--primary)"><?= nx_fmt($u['saldo_nx']) ?></div>
    </div>
    <div class="card" style="text-align:center;padding:14px">
      <div class="muted" style="font-size:12px">NX Gratis</div>
      <div style="font-weight:800;font-size:16px;color:var(--ok)"><?= nx_fmt($u['saldo_gratis']) ?></div>
    </div>
  </div>

  <!-- Peringatan -->
  <div class="card" style="background:#fef9e7;border-left:4px solid var(--warn);border-radius:16px;padding:12px;margin-bottom:14px">
    <div style="display:flex;gap:8px"><i class="fa-solid fa-triangle-exclamation" style="color:var(--warn)"></i>
      <div><b>Peringatan Risiko</b><br><small>Investasi mengandung risiko. Baca <a href="/peringatan_risiko.php">Peringatan Risiko</a> sebelum berinvestasi.</small></div>
    </div>
  </div>

  <!-- Tabs kategori -->
  <div class="tabs">
    <?php foreach($cats as $c): ?>
    <a href="?cat=<?= $c ?>" class="<?= $c===$active_tab?'active':'' ?>"><?= $c ?></a>
    <?php endforeach; ?>
  </div>

  <!-- Produk -->
  <?php
  $pq = db()->prepare("SELECT * FROM machines WHERE category=? AND status=1 ORDER BY price_nx ASC");
  $pq->execute([$active_tab]); $products = $pq->fetchAll();
  if(!$products): ?>
  <div class="empty"><i class="fa-solid fa-box-open"></i><p>Belum ada produk tersedia</p></div>
  <?php else: foreach($products as $p):
    $roi = $p['duration_days'] > 0 ? round(($p['profit_per_day'] * $p['duration_days'] / $p['price_nx']) * 100, 1) : 0;
    $total_earn = $p['profit_per_day'] * $p['duration_days'];
  ?>
  <div class="card" style="margin-bottom:12px">
    <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:10px">
      <div>
        <div style="font-weight:800;font-size:16px;color:var(--navy)"><?= e($p['name']) ?></div>
        <span class="badge b-info"><?= e($p['category']) ?></span>
      </div>
      <div style="text-align:right">
        <div style="font-weight:800;font-size:18px;color:var(--primary)"><?= nx_fmt($p['price_nx']) ?></div>
        <div class="muted" style="font-size:11px">Harga</div>
      </div>
    </div>
    <div style="display:grid;grid-template-columns:1fr 1fr 1fr;gap:8px;margin-bottom:12px">
      <div style="background:var(--bg-1);border-radius:12px;padding:10px;text-align:center">
        <div style="font-weight:800;color:var(--ok)"><?= nx_fmt($p['profit_per_day']) ?></div>
        <div class="muted" style="font-size:11px">Profit/Hari</div>
      </div>
      <div style="background:var(--bg-1);border-radius:12px;padding:10px;text-align:center">
        <div style="font-weight:800;color:var(--primary)"><?= $p['duration_days'] ?> hari</div>
        <div class="muted" style="font-size:11px">Durasi</div>
      </div>
      <div style="background:var(--bg-1);border-radius:12px;padding:10px;text-align:center">
        <div style="font-weight:800;color:var(--warn)"><?= $roi ?>%</div>
        <div class="muted" style="font-size:11px">ROI</div>
      </div>
    </div>
    <div style="background:var(--bg-1);border-radius:12px;padding:10px;display:flex;justify-content:space-between;margin-bottom:12px">
      <span class="muted">Total Pendapatan</span>
      <b style="color:var(--ok)"><?= nx_fmt($total_earn) ?></b>
    </div>
    <button class="btn small" onclick="openBuyModal(<?= $p['id'] ?>, '<?= e(addslashes($p['name'])) ?>', '<?= nx_fmt($p['price_nx']) ?>')">
      <i class="fa-solid fa-bolt"></i> Aktifkan Produk
    </button>
  </div>
  <?php endforeach; endif; ?>
</div>

<!-- Modal Beli -->
<div class="modal-bg" id="buyModal">
  <div class="modal">
    <h3><i class="fa-solid fa-bolt" style="color:var(--cyan)"></i> Aktifkan Produk</h3>
    <p id="buyName" style="font-weight:700;font-size:16px;color:var(--navy)"></p>
    <p>Harga: <b id="buyPrice"></b></p>
    <form method="POST" data-once>
      <?= csrf_field() ?>
      <input type="hidden" name="machine_id" id="buyMachineId">
      <div class="field">
        <label>Kode Voucher (opsional)</label>
        <input type="text" name="voucher" placeholder="Kode voucher diskon">
      </div>
      <div style="display:grid;gap:8px">
        <button class="btn" type="submit"><i class="fa-solid fa-check"></i> Konfirmasi Aktifkan</button>
        <button type="button" class="btn secondary" onclick="closeModal('buyModal')">Batal</button>
      </div>
    </form>
  </div>
</div>
<script>
function openBuyModal(id, name, price){
  document.getElementById('buyMachineId').value = id;
  document.getElementById('buyName').textContent = name;
  document.getElementById('buyPrice').textContent = price;
  openModal('buyModal');
}
</script>
<?php render_bottom_nav('investasi'); render_fab(); render_scripts(); ?>
