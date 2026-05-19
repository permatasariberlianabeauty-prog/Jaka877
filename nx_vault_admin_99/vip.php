<?php
require_once dirname(__DIR__) . '/config/config.php';
require_once dirname(__DIR__) . '/includes/functions.php';
require_once __DIR__ . '/includes/admin_layout.php';
require_admin();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $level = (int)$_POST['level'];
    $name  = trim($_POST['name'] ?? '');
    $min_dep = (float)$_POST['min_total_deposit'];
    $min_wd  = (float)$_POST['min_withdraw'];
    $fee     = (float)$_POST['fee_pct'];
    $bonus   = (float)$_POST['bonus_nx'];
    $status  = (int)$_POST['status'];

    $st = db()->prepare("INSERT INTO vip_levels(level,name,min_total_deposit,min_withdraw,fee_pct,bonus_nx,status) VALUES(?,?,?,?,?,?,?)
        ON DUPLICATE KEY UPDATE name=VALUES(name),min_total_deposit=VALUES(min_total_deposit),min_withdraw=VALUES(min_withdraw),fee_pct=VALUES(fee_pct),bonus_nx=VALUES(bonus_nx),status=VALUES(status)");
    $st->execute([$level,$name,$min_dep,$min_wd,$fee,$bonus,$status]);
    admin_log('edit_vip','VIP '.$level.' diupdate');
    flash_set('success','VIP '.$level.' berhasil disimpan.');
    header('Location: vip.php'); exit;
}

$vips = db()->query('SELECT * FROM vip_levels ORDER BY level ASC')->fetchAll();
admin_render_head('Setting VIP');
admin_render_sidebar('vip');
admin_wrap_start();
admin_render_topbar('Setting VIP','Kelola level VIP dan syarat');
echo flash_render();
?>
<div style="display:grid;grid-template-columns:repeat(auto-fill,minmax(280px,1fr));gap:16px">
  <?php foreach($vips as $v): ?>
  <div class="admin-card">
    <div style="display:flex;align-items:center;gap:10px;margin-bottom:14px">
      <div style="width:42px;height:42px;border-radius:12px;background:var(--grad-btn);display:grid;place-items:center;color:#fff;font-weight:900">
        <?= $v['level'] ?>
      </div>
      <b style="font-size:16px"><?= e($v['name']) ?></b>
      <span class="badge <?= $v['status']?'b-ok':'b-err' ?>" style="margin-left:auto"><?= $v['status']?'Aktif':'Nonaktif' ?></span>
    </div>
    <form method="POST">
      <?= csrf_field() ?>
      <input type="hidden" name="level" value="<?= $v['level'] ?>">
      <div class="field"><label>Nama VIP</label><input type="text" name="name" value="<?= e($v['name']) ?>" required></div>
      <div class="field"><label>Min. Total Deposit (Rp)</label><input type="number" name="min_total_deposit" value="<?= $v['min_total_deposit'] ?>" min="0"></div>
      <div class="field"><label>Min. Withdraw (Rp, 0=tidak ada)</label><input type="number" name="min_withdraw" value="<?= $v['min_withdraw'] ?>" min="0"></div>
      <div class="field"><label>Biaya Admin Withdraw (%)</label><input type="number" step="0.01" name="fee_pct" value="<?= $v['fee_pct'] ?>" min="0" max="100"></div>
      <div class="field"><label>Bonus NX saat naik VIP</label><input type="number" step="0.0001" name="bonus_nx" value="<?= $v['bonus_nx'] ?>" min="0"></div>
      <div class="field">
        <label>Status</label>
        <select name="status"><option value="1" <?= $v['status']?'selected':'' ?>>Aktif</option><option value="0" <?= !$v['status']?'selected':'' ?>>Nonaktif</option></select>
      </div>
      <button class="btn small" type="submit"><i class="fa-solid fa-floppy-disk"></i> Simpan VIP <?= $v['level'] ?></button>
    </form>
  </div>
  <?php endforeach; ?>
</div>
<?php admin_wrap_end(); admin_render_scripts(); ?>
