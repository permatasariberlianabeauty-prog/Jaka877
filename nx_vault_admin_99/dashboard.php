<?php
require_once dirname(__DIR__) . '/config/config.php';
require_once dirname(__DIR__) . '/includes/functions.php';
require_once __DIR__ . '/includes/admin_layout.php';
require_admin();

$pdo = db();
$stats = [
    'total_user'    => $pdo->query("SELECT COUNT(*) FROM users")->fetchColumn(),
    'user_aktif'    => $pdo->query("SELECT COUNT(*) FROM users WHERE status='aktif'")->fetchColumn(),
    'dep_pending'   => $pdo->query("SELECT COUNT(*) FROM deposits WHERE status='pending'")->fetchColumn(),
    'wd_pending'    => $pdo->query("SELECT COUNT(*) FROM withdrawals WHERE status='pending'")->fetchColumn(),
    'dep_today'     => $pdo->query("SELECT COALESCE(SUM(amount),0) FROM deposits WHERE status='sukses' AND DATE(updated_at)=CURDATE()")->fetchColumn(),
    'wd_today'      => $pdo->query("SELECT COALESCE(SUM(amount),0) FROM withdrawals WHERE status='sukses' AND DATE(updated_at)=CURDATE()")->fetchColumn(),
    'total_saldo_idr'=> $pdo->query("SELECT COALESCE(SUM(saldo_rupiah),0) FROM users")->fetchColumn(),
    'total_saldo_nx' => $pdo->query("SELECT COALESCE(SUM(saldo_nx),0) FROM users")->fetchColumn(),
];

$recent_dep = $pdo->query("SELECT d.*,u.username FROM deposits d JOIN users u ON u.id=d.user_id ORDER BY d.created_at DESC LIMIT 5")->fetchAll();
$recent_wd  = $pdo->query("SELECT w.*,u.username,b.bank_name,b.account_number FROM withdrawals w JOIN users u ON u.id=w.user_id LEFT JOIN user_banks b ON b.id=w.bank_id ORDER BY w.created_at DESC LIMIT 5")->fetchAll();

admin_render_head('Dashboard');
admin_render_sidebar('dashboard');
admin_wrap_start();
admin_render_topbar('Dashboard', 'Selamat datang, ' . admin_current()['username']);
?>

<!-- Stat Cards -->
<div style="display:grid;grid-template-columns:repeat(auto-fill,minmax(150px,1fr));gap:12px;margin-bottom:20px">
  <?php
  $cards = [
    ['Total User',     $stats['total_user'],     'fa-users',     'var(--primary)'],
    ['User Aktif',     $stats['user_aktif'],      'fa-user-check','var(--ok)'],
    ['Deposit Pending',$stats['dep_pending'],     'fa-clock',     'var(--warn)'],
    ['Withdraw Pending',$stats['wd_pending'],     'fa-clock',     'var(--danger)'],
    ['Deposit Hari Ini',rupiah($stats['dep_today']),'fa-arrow-down','#06b6d4'],
    ['Withdraw Hari Ini',rupiah($stats['wd_today']),'fa-arrow-up', '#8b5cf6'],
    ['Total Saldo IDR', rupiah($stats['total_saldo_idr']),'fa-wallet','#f59e0b'],
    ['Total Saldo NX',  nx_fmt($stats['total_saldo_nx']),'fa-coins','#22c55e'],
  ];
  foreach($cards as $c):
  ?>
  <div class="stat-card">
    <div class="ico" style="background:<?= $c[3] ?>"><i class="fa-solid <?= $c[2] ?>"></i></div>
    <div class="val"><?= $c[1] ?></div>
    <div class="lbl"><?= $c[0] ?></div>
  </div>
  <?php endforeach; ?>
</div>

<!-- Quick Actions -->
<div class="admin-card">
  <b style="display:block;margin-bottom:12px"><i class="fa-solid fa-bolt" style="color:var(--cyan)"></i> Quick Action</b>
  <div style="display:flex;flex-wrap:wrap;gap:8px">
    <a href="deposits.php" class="btn small <?= $stats['dep_pending']>0?'warn':'' ?>"><i class="fa-solid fa-arrow-down-to-line"></i> Deposit Pending (<?= $stats['dep_pending'] ?>)</a>
    <a href="withdrawals.php" class="btn small <?= $stats['wd_pending']>0?'danger':'' ?>"><i class="fa-solid fa-arrow-up-from-line"></i> Withdraw Pending (<?= $stats['wd_pending'] ?>)</a>
    <a href="members.php" class="btn secondary small"><i class="fa-solid fa-users"></i> Member</a>
    <a href="settings.php" class="btn secondary small"><i class="fa-solid fa-gear"></i> Settings</a>
  </div>
</div>

<div style="display:grid;grid-template-columns:1fr 1fr;gap:16px">
  <!-- Recent Deposits -->
  <div class="admin-card">
    <b style="display:block;margin-bottom:10px"><i class="fa-solid fa-arrow-down-to-line" style="color:var(--ok)"></i> Deposit Terbaru</b>
    <div class="scroll-x">
      <table><tr><th>User</th><th>Nominal</th><th>Status</th></tr>
      <?php foreach($recent_dep as $d): ?>
      <tr>
        <td><?= e($d['username']) ?></td>
        <td><?= rupiah($d['amount']) ?></td>
        <td><span class="badge <?= $d['status']==='sukses'?'b-ok':($d['status']==='batal'?'b-err':'b-warn') ?>"><?= $d['status'] ?></span></td>
      </tr>
      <?php endforeach; if(!$recent_dep) echo '<tr><td colspan=3 style="color:var(--muted)">Tidak ada data</td></tr>'; ?>
      </table>
    </div>
    <a href="deposits.php" style="font-size:13px;display:block;margin-top:8px">Lihat semua →</a>
  </div>

  <!-- Recent Withdrawals -->
  <div class="admin-card">
    <b style="display:block;margin-bottom:10px"><i class="fa-solid fa-arrow-up-from-line" style="color:var(--danger)"></i> Withdraw Terbaru</b>
    <div class="scroll-x">
      <table><tr><th>User</th><th>Nominal</th><th>Status</th></tr>
      <?php foreach($recent_wd as $w): ?>
      <tr>
        <td><?= e($w['username']) ?></td>
        <td><?= rupiah($w['amount']) ?></td>
        <td><span class="badge <?= $w['status']==='sukses'?'b-ok':($w['status']==='ditolak'?'b-err':'b-warn') ?>"><?= $w['status'] ?></span></td>
      </tr>
      <?php endforeach; if(!$recent_wd) echo '<tr><td colspan=3 style="color:var(--muted)">Tidak ada data</td></tr>'; ?>
      </table>
    </div>
    <a href="withdrawals.php" style="font-size:13px;display:block;margin-top:8px">Lihat semua →</a>
  </div>
</div>

<?php admin_wrap_end(); admin_render_scripts(); ?>
