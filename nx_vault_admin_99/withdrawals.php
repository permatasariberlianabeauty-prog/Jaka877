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

    $wd = db()->prepare('SELECT * FROM withdrawals WHERE id=?');
    $wd->execute([$id]); $wd = $wd->fetch();
    if (!$wd) { flash_set('error','Withdraw tidak ditemukan.'); header('Location: withdrawals.php'); exit; }

    if ($action === 'acc') {
        $proof = null;
        if (!empty($_FILES['proof']['name'])) {
            $ext = strtolower(pathinfo($_FILES['proof']['name'], PATHINFO_EXTENSION));
            if (in_array($ext,['jpg','jpeg','png','pdf'])) {
                $dir = dirname(__DIR__) . '/uploads/proofs/';
                if (!is_dir($dir)) mkdir($dir, 0755, true);
                $fn = 'wd_'.$id.'_'.time().'.'.$ext;
                if (move_uploaded_file($_FILES['proof']['tmp_name'], $dir.$fn)) $proof = '/uploads/proofs/'.$fn;
            }
        }
        db()->prepare("UPDATE withdrawals SET status='sukses',admin_note=?,proof=?,updated_at=NOW() WHERE id=?")->execute([$note,$proof,$id]);
        admin_log('acc_withdraw','ACC withdraw #'.$id.' user #'.$wd['user_id'].' Rp'.$wd['amount']);
        flash_set('success','Withdraw #'.$id.' berhasil di-ACC.');
    } elseif ($action === 'tolak') {
        // Kembalikan saldo
        $pdo = db(); $pdo->beginTransaction();
        try {
            wallet_apply($pdo, $wd['user_id'], 'IDR', $wd['amount'], 'refund_withdraw', 'Refund withdraw ditolak #'.$id, $id);
            $pdo->prepare("UPDATE withdrawals SET status='ditolak',admin_note=?,updated_at=NOW() WHERE id=?")->execute([$note,$id]);
            $pdo->commit();
            admin_log('tolak_withdraw','Tolak withdraw #'.$id.' user #'.$wd['user_id']);
            flash_set('info','Withdraw #'.$id.' ditolak. Saldo dikembalikan.');
        } catch(Throwable $e){ $pdo->rollBack(); flash_set('error',$e->getMessage()); }
    }
    header('Location: withdrawals.php'); exit;
}

$status_filter = in_array($_GET['status']??'',['pending','sukses','ditolak']) ? $_GET['status'] : '';
$sql = "SELECT w.*,u.username,u.email,u.wa,v.level as vip_level,b.bank_name,b.account_number,b.account_name
        FROM withdrawals w JOIN users u ON u.id=w.user_id
        JOIN vip_levels v ON v.level=u.vip_level
        LEFT JOIN user_banks b ON b.id=w.bank_id";
if ($status_filter) $sql .= " WHERE w.status='".$status_filter."'";
$sql .= " ORDER BY w.created_at DESC LIMIT 100";
$wds = db()->query($sql)->fetchAll();

admin_render_head('Kelola Withdraw');
admin_render_sidebar('withdrawals');
admin_wrap_start();
admin_render_topbar('Kelola Withdraw','Proses penarikan member');
echo flash_render();
?>
<div class="tabs" style="margin-bottom:16px;width:fit-content">
  <a href="withdrawals.php" class="<?= !$status_filter?'active':'' ?>">Semua</a>
  <a href="?status=pending" class="<?= $status_filter==='pending'?'active':'' ?>">Pending</a>
  <a href="?status=sukses" class="<?= $status_filter==='sukses'?'active':'' ?>">Sukses</a>
  <a href="?status=ditolak" class="<?= $status_filter==='ditolak'?'active':'' ?>">Ditolak</a>
</div>

<div class="admin-card">
  <div class="scroll-x">
    <table>
      <tr><th>#</th><th>User</th><th>WA</th><th>VIP</th><th>Bank</th><th>Rek</th><th>Nama Rek</th><th>Nominal</th><th>Biaya</th><th>Diterima</th><th>Waktu</th><th>Status</th><th>Aksi</th></tr>
      <?php if(!$wds): ?>
      <tr><td colspan="13" style="text-align:center;color:var(--muted)">Tidak ada data</td></tr>
      <?php else: foreach($wds as $w): ?>
      <tr>
        <td><?= $w['id'] ?></td>
        <td><b><?= e($w['username']) ?></b><br><small><?= e($w['email']) ?></small></td>
        <td><a href="https://wa.me/<?= preg_replace('/\D/','',$w['wa']) ?>" target="_blank"><?= e($w['wa']) ?></a></td>
        <td>VIP <?= $w['vip_level'] ?></td>
        <td><?= e($w['bank_name']??'—') ?></td>
        <td><?= e($w['account_number']??'—') ?></td>
        <td><?= e($w['account_name']??'—') ?></td>
        <td><?= rupiah($w['amount']) ?></td>
        <td style="color:var(--danger)"><?= rupiah($w['fee_amount']) ?></td>
        <td style="color:var(--ok);font-weight:700"><?= rupiah($w['received']) ?></td>
        <td style="font-size:12px"><?= date('d/m H:i',strtotime($w['created_at'])) ?></td>
        <td>
          <span class="badge <?= $w['status']==='sukses'?'b-ok':($w['status']==='ditolak'?'b-err':'b-warn') ?>"><?= $w['status'] ?></span>
          <?php if($w['proof']): ?><br><a href="<?= e($w['proof']) ?>" target="_blank" style="font-size:11px"><i class="fa-solid fa-file"></i> Bukti</a><?php endif; ?>
          <?php if($w['admin_note']): ?><br><small style="color:var(--muted)"><?= e(substr($w['admin_note'],0,30)) ?></small><?php endif; ?>
        </td>
        <td style="white-space:nowrap">
          <?php if($w['status']==='pending'): ?>
          <button class="btn small" onclick="openAccModal(<?= $w['id'] ?>)"><i class="fa-solid fa-check"></i> ACC</button>
          <button class="btn danger small" onclick="openTolakWdModal(<?= $w['id'] ?>)"><i class="fa-solid fa-xmark"></i> Tolak</button>
          <?php endif; ?>
        </td>
      </tr>
      <?php endforeach; endif; ?>
    </table>
  </div>
</div>

<!-- Modal ACC -->
<div class="modal-bg" id="accModal">
  <div class="modal">
    <h3><i class="fa-solid fa-check" style="color:var(--ok)"></i> ACC Withdraw</h3>
    <form method="POST" enctype="multipart/form-data" data-once>
      <?= csrf_field() ?>
      <input type="hidden" name="action" value="acc">
      <input type="hidden" name="id" id="accId">
      <div class="field"><label>Upload Bukti Transfer</label><input type="file" name="proof" accept="image/*,.pdf"></div>
      <div class="field"><label>Catatan (opsional)</label><input type="text" name="note" placeholder="Catatan"></div>
      <div style="display:grid;gap:8px">
        <button class="btn" type="submit"><i class="fa-solid fa-check"></i> Konfirmasi ACC</button>
        <button type="button" class="btn secondary" onclick="closeModal('accModal')">Batal</button>
      </div>
    </form>
  </div>
</div>

<!-- Modal Tolak -->
<div class="modal-bg" id="tolakWdModal">
  <div class="modal">
    <h3><i class="fa-solid fa-xmark" style="color:var(--danger)"></i> Tolak Withdraw</h3>
    <form method="POST" data-once>
      <?= csrf_field() ?>
      <input type="hidden" name="action" value="tolak">
      <input type="hidden" name="id" id="tolakWdId">
      <div class="field"><label>Alasan Penolakan</label><input type="text" name="note" placeholder="Alasan" required></div>
      <div style="display:grid;gap:8px">
        <button class="btn danger" type="submit"><i class="fa-solid fa-xmark"></i> Konfirmasi Tolak & Kembalikan Saldo</button>
        <button type="button" class="btn secondary" onclick="closeModal('tolakWdModal')">Batal</button>
      </div>
    </form>
  </div>
</div>
<script>
function openAccModal(id){ document.getElementById('accId').value=id; openModal('accModal'); }
function openTolakWdModal(id){ document.getElementById('tolakWdId').value=id; openModal('tolakWdModal'); }
</script>
<?php admin_wrap_end(); admin_render_scripts(); ?>
