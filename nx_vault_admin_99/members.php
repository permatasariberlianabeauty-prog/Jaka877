<?php
require_once dirname(__DIR__) . '/config/config.php';
require_once dirname(__DIR__) . '/includes/functions.php';
require_once __DIR__ . '/includes/admin_layout.php';
require_admin();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $uid    = (int)$_POST['uid'];
    $action = $_POST['action'] ?? '';

    if ($action === 'toggle_status') {
        $u = db()->prepare('SELECT status FROM users WHERE id=?'); $u->execute([$uid]); $u = $u->fetch();
        $new = $u['status']==='aktif'?'blokir':'aktif';
        db()->prepare('UPDATE users SET status=? WHERE id=?')->execute([$new,$uid]);
        admin_log($new==='blokir'?'blokir_user':'aktifkan_user','User #'.$uid.' status='.$new);
        flash_set('success','Status user diupdate.');
    } elseif ($action === 'reset_pin') {
        db()->prepare('UPDATE users SET pin=NULL WHERE id=?')->execute([$uid]);
        admin_log('reset_pin','Reset PIN user #'.$uid);
        flash_set('info','PIN user direset.');
    } elseif ($action === 'add_balance') {
        $cur     = $_POST['currency'];
        $amount  = (float)$_POST['amount'];
        $note    = trim($_POST['note']??'Manual admin');
        if (!in_array($cur,['IDR','NX','NX_GRATIS'])) { flash_set('error','Mata uang tidak valid.'); header('Location: members.php?id='.$uid); exit; }
        $pdo = db(); $pdo->beginTransaction();
        try {
            wallet_apply($pdo, $uid, $cur, $amount, 'manual_admin', $note, null);
            $pdo->commit();
            admin_log('tambah_saldo','Manual '.$cur.' '.$amount.' user #'.$uid.': '.$note);
            flash_set('success','Saldo berhasil diubah.');
        } catch(Throwable $e){ $pdo->rollBack(); flash_set('error',$e->getMessage()); }
    }
    header('Location: members.php'.($uid?'?id='.$uid:'')); exit;
}

// Detail view
$view_id = (int)($_GET['id'] ?? 0);
if ($view_id) {
    $usr = db()->prepare('SELECT u.*,vl.name as vip_name FROM users u JOIN vip_levels vl ON vl.level=u.vip_level WHERE u.id=?');
    $usr->execute([$view_id]); $usr = $usr->fetch();
    if (!$usr) { flash_set('error','User tidak ditemukan.'); header('Location: members.php'); exit; }
    $user_banks  = db()->prepare('SELECT * FROM user_banks WHERE user_id=?'); $user_banks->execute([$view_id]); $user_banks = $user_banks->fetchAll();
    $user_ledger = db()->prepare('SELECT * FROM wallet_ledger WHERE user_id=? ORDER BY created_at DESC LIMIT 20'); $user_ledger->execute([$view_id]); $user_ledger = $user_ledger->fetchAll();
    $upline = null;
    if ($usr['upline_id']) { $uq = db()->prepare('SELECT username FROM users WHERE id=?'); $uq->execute([$usr['upline_id']]); $upline = $uq->fetchColumn(); }
}

$search = trim($_GET['q'] ?? '');
$sql = "SELECT u.*,vl.name as vip_name FROM users u JOIN vip_levels vl ON vl.level=u.vip_level";
if ($search) $sql .= " WHERE u.username LIKE '%".$pdo->quote($search)."%' OR u.email LIKE '%".$pdo->quote($search)."%'";
// Use prepared
$users_list = [];
if (!$view_id) {
    if ($search) {
        $st = db()->prepare("SELECT u.*,vl.name as vip_name FROM users u JOIN vip_levels vl ON vl.level=u.vip_level WHERE u.username LIKE ? OR u.email LIKE ? ORDER BY u.id DESC LIMIT 50");
        $st->execute(['%'.$search.'%','%'.$search.'%']);
    } else {
        $st = db()->query("SELECT u.*,vl.name as vip_name FROM users u JOIN vip_levels vl ON vl.level=u.vip_level ORDER BY u.id DESC LIMIT 50");
    }
    $users_list = $st->fetchAll();
}

admin_render_head('Kelola Member');
admin_render_sidebar('members');
admin_wrap_start();
admin_render_topbar('Kelola Member','Manajemen akun member');
echo flash_render();

if ($view_id && $usr):
?>
<!-- Detail User -->
<div style="margin-bottom:12px"><a href="members.php" class="btn secondary small"><i class="fa-solid fa-arrow-left"></i> Kembali</a></div>
<div style="display:grid;grid-template-columns:1fr 1fr;gap:16px">
  <div class="admin-card">
    <div style="display:flex;align-items:center;gap:12px;margin-bottom:14px">
      <div style="width:50px;height:50px;border-radius:50%;background:var(--grad-btn);display:grid;place-items:center;color:#fff;font-weight:900;font-size:18px"><?= strtoupper(substr($usr['username'],0,1)) ?></div>
      <div><b style="font-size:16px"><?= e($usr['username']) ?></b><br><small><?= e($usr['email']) ?></small></div>
      <span class="badge <?= $usr['status']==='aktif'?'b-ok':'b-err' ?>" style="margin-left:auto"><?= $usr['status'] ?></span>
    </div>
    <table style="font-size:13px">
      <tr><td class="muted" style="padding:4px 0;width:130px">VIP</td><td><b><?= e($usr['vip_name']) ?></b></td></tr>
      <tr><td class="muted">WhatsApp</td><td><?= e($usr['wa']) ?></td></tr>
      <tr><td class="muted">Saldo Rupiah</td><td><b style="color:var(--primary)"><?= rupiah($usr['saldo_rupiah']) ?></b></td></tr>
      <tr><td class="muted">Saldo NX</td><td><b style="color:var(--ok)"><?= nx_fmt($usr['saldo_nx']) ?></b></td></tr>
      <tr><td class="muted">NX Gratis</td><td><?= nx_fmt($usr['saldo_gratis']) ?></td></tr>
      <tr><td class="muted">Total Deposit</td><td><?= rupiah($usr['total_deposit']) ?></td></tr>
      <tr><td class="muted">Kode Referral</td><td><code><?= e($usr['referral_code']) ?></code></td></tr>
      <tr><td class="muted">Upline</td><td><?= $upline ? e($upline) : '—' ?></td></tr>
      <tr><td class="muted">Bergabung</td><td><?= date('d M Y',strtotime($usr['created_at'])) ?></td></tr>
    </table>

    <div style="display:grid;gap:8px;margin-top:14px">
      <form method="POST" style="display:flex;gap:8px" onsubmit="return confirm('Ubah status akun?')">
        <?= csrf_field() ?>
        <input type="hidden" name="uid" value="<?= $usr['id'] ?>">
        <input type="hidden" name="action" value="toggle_status">
        <button class="btn <?= $usr['status']==='aktif'?'danger':'' ?> small" type="submit">
          <i class="fa-solid fa-<?= $usr['status']==='aktif'?'ban':'unlock' ?>"></i>
          <?= $usr['status']==='aktif'?'Blokir':'Aktifkan' ?> User
        </button>
      </form>
      <form method="POST" onsubmit="return confirm('Reset PIN user ini?')">
        <?= csrf_field() ?>
        <input type="hidden" name="uid" value="<?= $usr['id'] ?>">
        <input type="hidden" name="action" value="reset_pin">
        <button class="btn warn small" type="submit"><i class="fa-solid fa-key"></i> Reset PIN</button>
      </form>
    </div>
  </div>

  <div>
    <!-- Kelola Saldo -->
    <div class="admin-card" style="margin-bottom:16px">
      <b style="display:block;margin-bottom:10px"><i class="fa-solid fa-wallet" style="color:var(--cyan)"></i> Kelola Saldo Manual</b>
      <form method="POST" data-once>
        <?= csrf_field() ?>
        <input type="hidden" name="uid" value="<?= $usr['id'] ?>">
        <input type="hidden" name="action" value="add_balance">
        <div class="field">
          <label>Mata Uang</label>
          <select name="currency">
            <option value="IDR">Rupiah (IDR)</option>
            <option value="NX">NX Coin</option>
            <option value="NX_GRATIS">NX Gratis</option>
          </select>
        </div>
        <div class="field"><label>Jumlah (negatif untuk kurangi)</label><input type="number" step="0.0001" name="amount" required placeholder="Contoh: 50000 atau -10000"></div>
        <div class="field"><label>Catatan</label><input type="text" name="note" placeholder="Alasan perubahan saldo" required></div>
        <button class="btn small" type="submit"><i class="fa-solid fa-plus-minus"></i> Terapkan Saldo</button>
      </form>
    </div>

    <!-- Riwayat Ledger -->
    <div class="admin-card">
      <b style="display:block;margin-bottom:10px"><i class="fa-solid fa-clock-rotate-left" style="color:var(--primary)"></i> Riwayat Terbaru</b>
      <div class="scroll-x">
        <table>
          <tr><th>Tipe</th><th>Mata Uang</th><th>Jumlah</th><th>Waktu</th></tr>
          <?php foreach($user_ledger as $l): ?>
          <tr>
            <td><?= e($l['type']) ?></td>
            <td><?= $l['currency'] ?></td>
            <td style="color:<?= $l['amount']>0?'var(--ok)':'var(--danger)' ?>;font-weight:700">
              <?= $l['amount']>0?'+':'' ?><?= $l['currency']==='IDR'?rupiah(abs($l['amount'])):abs($l['amount']).' NX' ?>
            </td>
            <td style="font-size:11px"><?= date('d/m H:i',strtotime($l['created_at'])) ?></td>
          </tr>
          <?php endforeach; ?>
        </table>
      </div>
    </div>
  </div>
</div>

<?php else: ?>
<!-- Daftar Member -->
<form method="GET" style="display:flex;gap:8px;margin-bottom:14px">
  <input type="text" name="q" value="<?= e($search) ?>" placeholder="Cari username atau email..." style="flex:1;padding:10px 14px;border-radius:14px;border:1px solid #cfe2f3;font-size:14px">
  <button class="btn small" type="submit"><i class="fa-solid fa-search"></i></button>
</form>
<div class="admin-card">
  <div class="scroll-x">
    <table>
      <tr><th>#</th><th>Username</th><th>Email</th><th>WA</th><th>VIP</th><th>Saldo IDR</th><th>Saldo NX</th><th>Status</th><th>Bergabung</th><th>Aksi</th></tr>
      <?php if(!$users_list): ?>
      <tr><td colspan="10" style="text-align:center;color:var(--muted)">Tidak ada data</td></tr>
      <?php else: foreach($users_list as $u): ?>
      <tr>
        <td><?= $u['id'] ?></td>
        <td><b><?= e($u['username']) ?></b></td>
        <td style="font-size:12px"><?= e($u['email']) ?></td>
        <td><?= e($u['wa']) ?></td>
        <td><span class="badge b-info"><?= e($u['vip_name']) ?></span></td>
        <td><?= rupiah($u['saldo_rupiah']) ?></td>
        <td><?= nx_fmt($u['saldo_nx']) ?></td>
        <td><span class="badge <?= $u['status']==='aktif'?'b-ok':'b-err' ?>"><?= $u['status'] ?></span></td>
        <td style="font-size:12px"><?= date('d/m/Y',strtotime($u['created_at'])) ?></td>
        <td><a href="?id=<?= $u['id'] ?>" class="btn secondary small"><i class="fa-solid fa-eye"></i> Detail</a></td>
      </tr>
      <?php endforeach; endif; ?>
    </table>
  </div>
</div>
<?php endif; ?>
<?php admin_wrap_end(); admin_render_scripts(); ?>
