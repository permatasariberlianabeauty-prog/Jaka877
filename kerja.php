<?php
require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/layout.php';
require_login();
render_maintenance();
$u = current_user();
$err = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $um_id  = (int)($_POST['um_id'] ?? 0);
    $action = $_POST['action'] ?? '';

    $umq = db()->prepare("SELECT um.*,m.name,m.profit_per_day,m.duration_days FROM user_machines um JOIN machines m ON m.id=um.machine_id WHERE um.id=? AND um.user_id=? AND um.status='aktif'");
    $umq->execute([$um_id, $u['id']]); $um = $umq->fetch();

    if (!$um) { $err = 'Produk tidak ditemukan.'; }
    else {
        $today = date('Y-m-d');
        $now   = new DateTime('now', new DateTimeZone('Asia/Jakarta'));
        $profit_per_session = round((float)$um['profit_per_day'] / 3, 4);

        if ($action === 'start') {
            // Start sesi baru
            if ($um['last_session_date'] === $today && $um['sessions_today'] >= 3) {
                $err = 'Batas 3 sesi hari ini sudah tercapai.';
            } elseif ($um['last_session_start'] !== null) {
                // Cek apakah ada sesi berjalan (belum 3 jam)
                $start = new DateTime($um['last_session_start']);
                $diff  = ($now->getTimestamp() - $start->getTimestamp());
                if ($diff < 10800 && $um['session_step'] > 0) { // 3 jam = 10800 detik
                    $err = 'Sesi mining sedang berjalan. Tunggu timer selesai.';
                } else {
                    goto do_start;
                }
            } else {
                do_start:
                $new_date = ($um['last_session_date'] !== $today) ? $today : $um['last_session_date'];
                $new_ses  = ($um['last_session_date'] !== $today) ? 0 : (int)$um['sessions_today'];
                $step     = $new_ses + 1;
                db()->prepare('UPDATE user_machines SET last_session_start=NOW(), last_session_date=?, sessions_today=?, session_step=? WHERE id=?')
                    ->execute([$today, $step, $step, $um_id]);
                flash_set('success', "Sesi $step dimulai! Klaim setelah 3 jam.");
            }
        } elseif ($action === 'claim') {
            if (!$um['last_session_start']) { $err = 'Belum ada sesi aktif.'; }
            else {
                $start = new DateTime($um['last_session_start']);
                $diff  = $now->getTimestamp() - $start->getTimestamp();
                if ($diff < 10800) {
                    $remaining = 10800 - $diff;
                    $err = 'Timer belum selesai. Sisa: ' . gmdate('H:i:s', $remaining);
                } else {
                    // Anti-double: cek mining_claims
                    $cdate = $today; $ses_no = (int)$um['session_step'];
                    $chk = db()->prepare('SELECT id FROM mining_claims WHERE user_machine_id=? AND session_no=? AND date_claim=?');
                    $chk->execute([$um_id, $ses_no, $cdate]);
                    if ($chk->fetch()) { $err = 'Sesi ini sudah diklaim.'; }
                    else {
                        $pdo = db(); $pdo->beginTransaction();
                        try {
                            $ins = $pdo->prepare('INSERT INTO mining_claims(user_id,user_machine_id,session_no,profit,date_claim) VALUES(?,?,?,?,?)');
                            $ins->execute([$u['id'],$um_id,$ses_no,$profit_per_session,$cdate]);
                            wallet_apply($pdo, $u['id'], 'NX', $profit_per_session, 'mining', 'Mining profit sesi '.$ses_no.' - '.$um['name'], $um_id);
                            $pdo->prepare('UPDATE user_machines SET last_session_start=NULL,total_profit_earned=total_profit_earned+? WHERE id=?')->execute([$profit_per_session,$um_id]);
                            // cek selesai
                            if (strtotime($um['end_date']) < strtotime($today)) {
                                $pdo->prepare("UPDATE user_machines SET status='selesai' WHERE id=?")->execute([$um_id]);
                            }
                            $pdo->commit();
                            flash_set('success', "Klaim berhasil! +" . nx_fmt($profit_per_session) . " NX");
                        } catch(Throwable $e){ $pdo->rollBack(); $err=$e->getMessage(); }
                    }
                }
            }
        }
    }
    redirect('/kerja.php');
}

// Load user machines
$ums = db()->prepare("SELECT um.*,m.name,m.profit_per_day,m.duration_days,m.price_nx,m.category
    FROM user_machines um JOIN machines m ON m.id=um.machine_id
    WHERE um.user_id=? AND um.status='aktif' ORDER BY um.created_at DESC");
$ums->execute([$u['id']]); $ums = $ums->fetchAll();

render_head('Kerja / Mining');
?>
<div class="app">
  <?php render_topbar('/dashboard.php','Kerja / Mining'); ?>
  <?= flash_render() ?>
  <?php if($err): ?><div class="flash flash-err"><?= e($err) ?></div><?php endif; ?>

  <?php if(!$ums): ?>
  <div class="empty" style="padding:40px">
    <i class="fa-solid fa-hammer"></i>
    <h3>Belum Ada Produk</h3>
    <p>Beli produk di Toko untuk mulai mining</p>
    <a href="/investasi.php" class="btn" style="width:auto;margin-top:10px"><i class="fa-solid fa-store"></i> Ke Toko</a>
  </div>
  <?php else:
    $today = date('Y-m-d');
    $now_ts = time();
    foreach($ums as $um):
      $profit_per_session = round((float)$um['profit_per_day'] / 3, 4);
      $sess_today = $um['last_session_date'] === $today ? (int)$um['sessions_today'] : 0;
      $remaining_secs = 0;
      $timer_active = false;
      if ($um['last_session_start']) {
          $started = strtotime($um['last_session_start']);
          $elapsed = $now_ts - $started;
          if ($elapsed < 10800) { $remaining_secs = 10800 - $elapsed; $timer_active = true; }
      }
      $can_start = !$timer_active && $sess_today < 3;
      $can_claim = $um['last_session_start'] && !$timer_active;
      $days_left = max(0, (strtotime($um['end_date']) - strtotime($today)) / 86400);
  ?>
  <div class="card" style="margin-bottom:14px">
    <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:10px">
      <div>
        <b style="font-size:16px"><?= e($um['name']) ?></b>
        <span class="badge b-ok" style="margin-left:6px">Aktif</span>
      </div>
      <span class="badge b-info"><?= e($um['category']) ?></span>
    </div>

    <div style="display:grid;grid-template-columns:1fr 1fr 1fr;gap:8px;margin-bottom:12px">
      <div style="background:var(--bg-1);border-radius:12px;padding:10px;text-align:center">
        <div style="font-weight:800;color:var(--ok);font-size:13px"><?= nx_fmt($profit_per_session) ?></div>
        <div class="muted" style="font-size:10px">Per Sesi</div>
      </div>
      <div style="background:var(--bg-1);border-radius:12px;padding:10px;text-align:center">
        <div style="font-weight:800;color:var(--primary)"><?= $sess_today ?>/3</div>
        <div class="muted" style="font-size:10px">Sesi Hari Ini</div>
      </div>
      <div style="background:var(--bg-1);border-radius:12px;padding:10px;text-align:center">
        <div style="font-weight:800;color:var(--warn)"><?= (int)$days_left ?></div>
        <div class="muted" style="font-size:10px">Hari Tersisa</div>
      </div>
    </div>

    <?php if($timer_active): ?>
    <div style="text-align:center;margin-bottom:12px">
      <div class="muted" style="font-size:12px;margin-bottom:4px">⛏️ Mining berjalan... Klaim setelah timer selesai</div>
      <div class="timer" id="timer_<?= $um['id'] ?>" data-secs="<?= $remaining_secs ?>">
        <?= gmdate('H:i:s', $remaining_secs) ?>
      </div>
    </div>
    <?php elseif($can_claim): ?>
    <div style="text-align:center;margin-bottom:12px">
      <div class="muted" style="font-size:12px;margin-bottom:4px">✅ Sesi selesai! Klaim reward kamu</div>
      <div style="font-size:20px;font-weight:800;color:var(--ok)">+<?= nx_fmt($profit_per_session) ?></div>
    </div>
    <?php elseif($sess_today >= 3): ?>
    <div class="flash flash-info" style="text-align:center;margin-bottom:10px">
      ✅ Semua sesi hari ini selesai! Reset jam 00:01 WIB
    </div>
    <?php endif; ?>

    <form method="POST" data-once>
      <?= csrf_field() ?>
      <input type="hidden" name="um_id" value="<?= $um['id'] ?>">
      <?php if($can_claim): ?>
      <button name="action" value="claim" class="btn"><i class="fa-solid fa-hand-sparkles"></i> Klaim Reward</button>
      <?php elseif($can_start): ?>
      <button name="action" value="start" class="btn" style="background:linear-gradient(135deg,#22c55e,#06b6d4)">
        <i class="fa-solid fa-play"></i> Mulai Mining Sesi <?= $sess_today+1 ?>
      </button>
      <?php elseif($timer_active): ?>
      <button class="btn" disabled><i class="fa-solid fa-spinner fa-spin"></i> Mining Berlangsung...</button>
      <?php else: ?>
      <button class="btn" disabled><i class="fa-solid fa-check-circle"></i> Selesai Hari Ini</button>
      <?php endif; ?>
    </form>

    <div style="margin-top:8px;display:flex;justify-content:space-between">
      <small class="muted">Total profit: <?= nx_fmt($um['total_profit_earned'] ?? 0) ?></small>
      <small class="muted">Berakhir: <?= $um['end_date'] ?></small>
    </div>
  </div>
  <?php endforeach; endif; ?>

  <a href="/investasi.php" class="btn secondary" style="margin-top:4px"><i class="fa-solid fa-plus"></i> Tambah Produk</a>
</div>

<script>
// Countdown timer
document.querySelectorAll('[id^="timer_"]').forEach(function(el){
  var secs = parseInt(el.getAttribute('data-secs'));
  var iv = setInterval(function(){
    secs--;
    if(secs <= 0){ clearInterval(iv); location.reload(); return; }
    var h=Math.floor(secs/3600), m=Math.floor((secs%3600)/60), s=secs%60;
    el.textContent = String(h).padStart(2,'0')+':'+String(m).padStart(2,'0')+':'+String(s).padStart(2,'0');
  },1000);
});
</script>
<?php render_bottom_nav('kerja'); render_fab(); render_scripts(); ?>
