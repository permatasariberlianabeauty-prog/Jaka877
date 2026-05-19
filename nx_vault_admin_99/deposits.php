<?php
require_once dirname(__DIR__) . '/config/config.php';
require_once dirname(__DIR__) . '/includes/functions.php';
require_once __DIR__ . '/includes/admin_layout.php';
require_admin();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $id     = (int)$_POST['id'];
    $action = $_POST['action'] ?? '';
    $note   = trim($_POST['note'] ?? '');

    $dep = db()->prepare('SELECT * FROM deposits WHERE id=?');
    $dep->execute([$id]); $dep = $dep->fetch();
    if (!$dep) { flash_set('error','Deposit tidak ditemukan.'); header('Location: deposits.php'); exit; }

    if ($action === 'acc') {
        if ($dep['credited']) { flash_set('error','Deposit sudah di-ACC sebelumnya.'); header('Location: deposits.php'); exit; }
        $pdo = db(); $pdo->beginTransaction();
        try {
            $chk = $pdo->prepare('SELECT credited FROM deposits WHERE id=? FOR UPDATE');
            $chk->execute([$id]); $row = $chk->fetch();
            if ($row['credited']) throw new Exception('Sudah di-ACC.');
            $pdo->prepare("UPDATE deposits SET status='sukses',credited=1,admin_note=?,updated_at=NOW() WHERE id=?")->execute([$note,$id]);
            wallet_apply($pdo, $dep['user_id'], 'IDR', $dep['amount'], 'deposit', 'Deposit ACC manual #'.$id, $id);
            $pdo->prepare('UPDATE users SET total_deposit=total_deposit+? WHERE id=?')->execute([$dep['amount'],$dep['user_id']]);
            $pdo->commit();
            vip_recompute($dep['user_id']);
            referral_pay_rebate($dep['user_id'], 'deposit', $dep['amount']);
            admin_log('acc_deposit','ACC deposit #'.$id.' user #'.$dep['user_id'].' Rp'.$dep['amount']);
            flash_set('success','Deposit #'.$id.' berhasil di-ACC. Saldo sudah masuk.');
        } catch(Throwable $e){ $pdo->rollBack(); flash_set('error','Gagal: '.$e->getMessage()); }
    } elseif ($action === 'tolak') {
        db()->prepare("UPDATE deposits SET status='batal',admin_note=?,updated_at=NOW() WHERE id=?")->execute([$note,$id]);
        admin_log('tolak_deposit','Tolak deposit #'.$id);
        flash_set('info','Deposit #'.$id.' ditolak/dibatalkan.');
    }
    header('Location: deposits.php'); exit;
}

$filter = $_GET['status'] ?? '';
$where  = $filter ? "WHERE d.status='".db()->quote($filter)."'" : '';
// Safe filter
$status_filter = in_array($filter,['pending','sukses','batal']) ? $filter : '';
$sql = "SELECT d.*,u.username,u.email,u.wa FROM deposits d JOIN users u ON u.id=d.user_id";
if ($status_filter) $sql .= " WHERE d.status='".$status_filter."'";
$sql .= " ORDER BY d.created_at DESC LIMIT 100";
$deps = db()->query($sql)->fetchAll();

admin_render_head('Kelola Deposit');
admin_render_sidebar('deposits');
admin_wrap_start();
admin_render_topbar('Kelola Deposit','Verifikasi dan kelola deposit member');
echo flash_render();
?>
<!-- Filter -->
<div class="tabs" style="margin-bottom:16px;width:fit-content">
  <a href="deposits.php" class="<?= !$status_filter?'active':'' ?>">Semua</a>
  <a href="?status=pending" class="<?= $status_filter==='pending'?'active':'' ?>">Pending</a>
  <a href="?status=sukses" class="<?= $status_filter==='sukses'?'active':'' ?>">Sukses</a>
  <a href="?status=batal" class="<?= $status_filter==='batal'?'active':'' ?>">Batal</a>
</div>

<div class="admin-card">
  <div class="scroll-x">
    <table>
      <tr><th>#</th><th>User</th><th>WA</th><th>Nominal</th><th>Total Bayar</th><th>TX Cashify</th><th>Waktu</th><th>Status</th><th>Aksi</th></tr>
      <?php if(!$deps): ?>
      <tr><td colspan="9" style="text-align:center;color:var(--muted)">Tidak ada data</td></tr>
      <?php else: foreach($deps as $d): ?>
      <tr>
        <td><?= $d['id'] ?></td>
        <td><b><?= e($d['username']) ?></b><br><small><?= e($d['email']) ?></small></td>
        <td><a href="https://wa.me/<?= preg_replace('/\D/','',$d['wa']) ?>" target="_blank"><?= e($d['wa']) ?></a></td>
        <td><?= rupiah($d['amount']) ?></td>
        <td><?= rupiah($d['total']) ?></td>
        <td style="font-size:11px;max-width:120px;word-break:break-all"><?= e($d['cashify_txid'] ?: '—') ?></td>
        <td style="font-size:12px"><?= date('d/m H:i',strtotime($d['created_at'])) ?></td>
        <td><span class="badge <?= $d['status']==='sukses'?'b-ok':($d['status']==='batal'?'b-err':'b-warn') ?>"><?= $d['status'] ?></span>
          <?php if($d['admin_note']): ?><br><small style="color:var(--muted)"><?= e(substr($d['admin_note'],0,30)) ?></small><?php endif; ?>
        </td>
        <td style="white-space:nowrap">
          <?php if($d['status']==='pending' && !$d['credited']): ?>
          <form method="POST" style="display:inline" onsubmit="return confirm('ACC deposit ini?')">
            <?= csrf_field() ?>
            <input type="hidden" name="id" value="<?= $d['id'] ?>">
            <input type="hidden" name="action" value="acc">
            <input type="hidden" name="note" value="ACC manual admin">
            <button class="btn small"><i class="fa-solid fa-check"></i> ACC</button>
          </form>
          <button class="btn danger small" onclick="openTolakModal(<?= $d['id'] ?>)"><i class="fa-solid fa-xmark"></i> Tolak</button>
          <?php elseif($d['credited']): ?>
          <span class="badge b-ok">✓ Dikreditkan</span>
          <?php endif; ?>
        </td>
      </tr>
      <?php endforeach; endif; ?>
    </table>
  </div>
</div>

<!-- Modal Tolak -->
<div class="modal-bg" id="tolakModal">
  <div class="modal">
    <h3><i class="fa-solid fa-xmark" style="color:var(--danger)"></i> Tolak Deposit</h3>
    <form method="POST" data-once>
      <?= csrf_field() ?>
      <input type="hidden" name="action" value="tolak">
      <input type="hidden" name="id" id="tolakId">
      <div class="field"><label>Catatan (opsional)</label><input type="text" name="note" placeholder="Alasan penolakan"></div>
      <div style="display:grid;gap:8px">
        <button class="btn danger" type="submit"><i class="fa-solid fa-xmark"></i> Konfirmasi Tolak</button>
        <button type="button" class="btn secondary" onclick="closeModal('tolakModal')">Batal</button>
      </div>
    </form>
  </div>
</div>
<script>
function openTolakModal(id){ document.getElementById('tolakId').value=id; openModal('tolakModal'); }
</script>
<?php admin_wrap_end(); admin_render_scripts(); ?>
