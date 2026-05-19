<?php
require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/layout.php';
require_login();
$u   = current_user();
$tab = $_GET['tab'] ?? 'semua';
$tabs = ['semua'=>'Semua','deposit'=>'Deposit','withdraw'=>'Withdraw','convert'=>'Convert','mining'=>'Mining'];

$where = 'WHERE wl.user_id=?';
$params = [$u['id']];
if ($tab !== 'semua' && isset($tabs[$tab])) {
    $where .= ' AND wl.type LIKE ?';
    $params[] = $tab.'%';
}
if (!empty($_GET['status'])) {
    // for deposit/withdraw filter
}
$date_filter = '';
if (!empty($_GET['date'])) {
    $where .= ' AND DATE(wl.created_at)=?';
    $params[] = $_GET['date'];
}

$rows = db()->prepare("SELECT wl.* FROM wallet_ledger wl $where ORDER BY wl.created_at DESC LIMIT 100");
$rows->execute($params); $rows = $rows->fetchAll();

$icon_map = [
    'deposit'    => ['icon'=>'fa-arrow-down','color'=>'var(--ok)'],
    'withdraw'   => ['icon'=>'fa-arrow-up','color'=>'var(--danger)'],
    'convert'    => ['icon'=>'fa-arrows-rotate','color'=>'var(--cyan)'],
    'mining'     => ['icon'=>'fa-hammer','color'=>'var(--warn)'],
    'beli_produk'=> ['icon'=>'fa-cart-shopping','color'=>'var(--primary)'],
    'voucher'    => ['icon'=>'fa-ticket','color'=>'#8b5cf6'],
    'referral'   => ['icon'=>'fa-users','color'=>'#f97316'],
    'saldo_gratis'=>['icon'=>'fa-gift','color'=>'#22c55e'],
];

render_head('Riwayat');
?>
<div class="app">
  <?php render_topbar('/profil.php','Riwayat Transaksi'); ?>
  <?= flash_render() ?>

  <!-- Tabs -->
  <div style="overflow-x:auto;margin-bottom:12px">
    <div class="tabs" style="width:max-content;min-width:100%">
      <?php foreach($tabs as $k=>$label): ?>
      <a href="?tab=<?= $k ?>" class="<?= $tab===$k?'active':'' ?>"><?= $label ?></a>
      <?php endforeach; ?>
    </div>
  </div>

  <!-- Filter tanggal -->
  <div class="card" style="padding:10px;margin-bottom:12px">
    <form method="GET" style="display:flex;gap:8px;align-items:center">
      <input type="hidden" name="tab" value="<?= e($tab) ?>">
      <input type="date" name="date" value="<?= e($_GET['date']??'') ?>" style="flex:1;padding:10px;border-radius:12px;border:1px solid #cfe2f3;font-size:14px">
      <button class="btn small" type="submit"><i class="fa-solid fa-filter"></i> Filter</button>
      <a href="?tab=<?= $tab ?>" class="btn secondary small"><i class="fa-solid fa-xmark"></i></a>
    </form>
  </div>

  <!-- List -->
  <?php if(!$rows): ?>
  <div class="empty"><i class="fa-solid fa-receipt"></i><p>Belum ada riwayat</p></div>
  <?php else: foreach($rows as $r):
    $type = $r['type'];
    $ico  = $icon_map[$type] ?? ['icon'=>'fa-circle-dot','color'=>'var(--muted)'];
    $plus = $r['amount'] > 0;
  ?>
  <div class="list-item">
    <div class="ico" style="background:<?= $ico['color'] ?>;width:40px;height:40px;border-radius:12px">
      <i class="fa-solid <?= $ico['icon'] ?>"></i>
    </div>
    <div class="meta">
      <b><?= e($r['description'] ?: $r['type']) ?></b>
      <small><?= $r['currency'] ?> · <?= date('d M Y H:i',strtotime($r['created_at'])) ?></small>
    </div>
    <div style="text-align:right;font-weight:800;color:<?= $plus?'var(--ok)':'var(--danger)' ?>">
      <?= $plus?'+':'' ?><?= $r['currency']==='IDR'?rupiah(abs($r['amount'])):nx_fmt(abs($r['amount'])) ?>
    </div>
  </div>
  <?php endforeach; endif; ?>
</div>
<?php render_bottom_nav(); render_fab(); render_scripts(); ?>
