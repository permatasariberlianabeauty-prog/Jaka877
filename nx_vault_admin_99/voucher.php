<?php
require_once dirname(__DIR__) . '/config/config.php';
require_once dirname(__DIR__) . '/includes/functions.php';
require_once __DIR__ . '/includes/admin_layout.php';
require_admin();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $action = $_POST['action'] ?? '';
    if ($action === 'save') {
        $id          = (int)($_POST['id'] ?? 0);
        $code        = strtoupper(trim($_POST['code']));
        $type        = $_POST['type'];
        $value       = (float)$_POST['value'];
        $min_vip     = (int)$_POST['min_vip'];
        $max_claims  = (int)$_POST['max_claims'];
        $max_per_user= (int)$_POST['max_per_user'];
        $expires     = $_POST['expires_at'] ?: null;
        $status      = (int)$_POST['status'];

        if ($id) {
            db()->prepare('UPDATE vouchers SET code=?,type=?,value=?,min_vip=?,max_claims=?,max_per_user=?,expires_at=?,status=? WHERE id=?')
               ->execute([$code,$type,$value,$min_vip,$max_claims,$max_per_user,$expires,$status,$id]);
        } else {
            db()->prepare('INSERT INTO vouchers(code,type,value,min_vip,max_claims,max_per_user,expires_at,status) VALUES(?,?,?,?,?,?,?,?)')
               ->execute([$code,$type,$value,$min_vip,$max_claims,$max_per_user,$expires,$status]);
        }
        admin_log('edit_voucher','Voucher '.$code);
        flash_set('success','Voucher berhasil disimpan.');
    } elseif ($action === 'toggle') {
        $id = (int)$_POST['id'];
        db()->prepare('UPDATE vouchers SET status=1-status WHERE id=?')->execute([$id]);
    }
    header('Location: voucher.php'); exit;
}

$edit = null;
if (isset($_GET['edit'])) {
    $edit = db()->prepare('SELECT * FROM vouchers WHERE id=?');
    $edit->execute([(int)$_GET['edit']]); $edit = $edit->fetch();
}

$vouchers = db()->query("SELECT v.*, (SELECT COUNT(*) FROM voucher_claims vc WHERE vc.voucher_id=v.id) as used_count FROM vouchers v ORDER BY v.id DESC")->fetchAll();
$type_label = ['bonus_nx'=>'Bonus NX','disc_deposit'=>'Diskon Deposit','disc_product'=>'Diskon Produk','disc_trans'=>'Diskon Transaksi'];

admin_render_head('Kelola Voucher');
admin_render_sidebar('voucher');
admin_wrap_start();
admin_render_topbar('Kelola Voucher','Buat dan kelola kode voucher');
echo flash_render();
?>
<div style="display:grid;grid-template-columns:360px 1fr;gap:16px">
  <!-- Form -->
  <div class="admin-card">
    <b style="display:block;margin-bottom:12px"><i class="fa-solid fa-ticket" style="color:var(--cyan)"></i> <?= $edit?'Edit':'Tambah' ?> Voucher</b>
    <form method="POST" data-once>
      <?= csrf_field() ?>
      <input type="hidden" name="action" value="save">
      <input type="hidden" name="id" value="<?= $edit?$edit['id']:0 ?>">
      <div class="field"><label>Kode Voucher</label><input type="text" name="code" value="<?= e($edit['code']??'') ?>" placeholder="Contoh: DISC20" required style="text-transform:uppercase"></div>
      <div class="field">
        <label>Jenis</label>
        <select name="type">
          <?php foreach($type_label as $k=>$v): ?>
          <option value="<?= $k ?>" <?= ($edit['type']??'')===$k?'selected':'' ?>><?= $v ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="field"><label>Nilai (NX atau %)</label><input type="number" step="0.0001" name="value" value="<?= $edit['value']??'' ?>" required></div>
      <div class="field"><label>Min. VIP (0=semua)</label><input type="number" name="min_vip" value="<?= $edit['min_vip']??0 ?>" min="0"></div>
      <div class="field"><label>Maks Klaim Total</label><input type="number" name="max_claims" value="<?= $edit['max_claims']??100 ?>" min="1"></div>
      <div class="field"><label>Maks per User</label><input type="number" name="max_per_user" value="<?= $edit['max_per_user']??1 ?>" min="1"></div>
      <div class="field"><label>Kadaluarsa (kosong=tidak ada)</label><input type="datetime-local" name="expires_at" value="<?= $edit&&$edit['expires_at']?date('Y-m-d\TH:i',strtotime($edit['expires_at'])):'' ?>"></div>
      <div class="field">
        <label>Status</label>
        <select name="status">
          <option value="1" <?= !isset($edit)||$edit['status']?'selected':'' ?>>Aktif</option>
          <option value="0" <?= isset($edit)&&!$edit['status']?'selected':'' ?>>Nonaktif</option>
        </select>
      </div>
      <div style="display:flex;gap:8px">
        <button class="btn" type="submit" style="flex:1"><i class="fa-solid fa-floppy-disk"></i> Simpan</button>
        <?php if($edit): ?><a href="voucher.php" class="btn secondary" style="flex:1;text-align:center">Batal</a><?php endif; ?>
      </div>
    </form>
  </div>

  <!-- List -->
  <div class="admin-card">
    <b style="display:block;margin-bottom:10px"><i class="fa-solid fa-list" style="color:var(--primary)"></i> Daftar Voucher</b>
    <div class="scroll-x">
      <table>
        <tr><th>Kode</th><th>Jenis</th><th>Nilai</th><th>Terpakai</th><th>Maks</th><th>VIP</th><th>Status</th><th>Aksi</th></tr>
        <?php foreach($vouchers as $v): ?>
        <tr>
          <td><b style="font-family:monospace"><?= e($v['code']) ?></b></td>
          <td><?= $type_label[$v['type']]??$v['type'] ?></td>
          <td><?= $v['value'] ?><?= $v['type']==='bonus_nx'?' NX':'%' ?></td>
          <td><?= $v['used_count'] ?></td>
          <td><?= $v['max_claims'] ?></td>
          <td>VIP <?= $v['min_vip'] ?>+</td>
          <td><span class="badge <?= $v['status']?'b-ok':'b-err' ?>"><?= $v['status']?'Aktif':'Off' ?></span></td>
          <td style="white-space:nowrap">
            <a href="?edit=<?= $v['id'] ?>" class="btn secondary small"><i class="fa-solid fa-pen"></i></a>
            <form method="POST" style="display:inline">
              <?= csrf_field() ?>
              <input type="hidden" name="action" value="toggle">
              <input type="hidden" name="id" value="<?= $v['id'] ?>">
              <button class="btn small <?= $v['status']?'warn':'' ?>" type="submit"><?= $v['status']?'Off':'On' ?></button>
            </form>
          </td>
        </tr>
        <?php endforeach; ?>
      </table>
    </div>
  </div>
</div>
<?php admin_wrap_end(); admin_render_scripts(); ?>
