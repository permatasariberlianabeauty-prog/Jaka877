<?php
require_once dirname(__DIR__) . '/config/config.php';
require_once dirname(__DIR__) . '/includes/functions.php';
require_once __DIR__ . '/includes/admin_layout.php';
require_admin();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $fields = ['site_name','nx_rate','min_deposit','apk_link','wa_admin','wa_group','announcement','maintenance','daily_bonus_on','daily_bonus_nx'];
    foreach ($fields as $f) {
        if (isset($_POST[$f])) {
            set_setting($f, trim($_POST[$f]));
        }
    }
    // Logo upload
    if (!empty($_FILES['logo']['name'])) {
        $ext = strtolower(pathinfo($_FILES['logo']['name'], PATHINFO_EXTENSION));
        if (in_array($ext,['jpg','jpeg','png','gif','webp','svg'])) {
            $dir = dirname(__DIR__) . '/uploads/';
            if (!is_dir($dir)) mkdir($dir, 0755, true);
            $fn = 'logo.'.$ext;
            if (move_uploaded_file($_FILES['logo']['tmp_name'], $dir.$fn)) {
                set_setting('logo', '/uploads/'.$fn);
            }
        }
    }
    admin_log('edit_setting', 'Update settings');
    flash_set('success','Setting berhasil disimpan.');
    header('Location: settings.php'); exit;
}

$keys = ['site_name','nx_rate','min_deposit','apk_link','wa_admin','wa_group','announcement','maintenance','daily_bonus_on','daily_bonus_nx','logo'];
$s = [];
foreach($keys as $k) $s[$k] = setting($k,'');

admin_render_head('Setting Website');
admin_render_sidebar('settings');
admin_wrap_start();
admin_render_topbar('Setting Website', 'Konfigurasi umum platform');
echo flash_render();
?>
<form method="POST" enctype="multipart/form-data">
  <?= csrf_field() ?>
  <div style="display:grid;grid-template-columns:1fr 1fr;gap:16px">
    <div class="admin-card">
      <b style="display:block;margin-bottom:12px"><i class="fa-solid fa-globe" style="color:var(--cyan)"></i> Informasi Website</b>
      <div class="field"><label>Nama Website</label><input type="text" name="site_name" value="<?= e($s['site_name']) ?>" required></div>
      <div class="field"><label>Logo (upload gambar)</label>
        <?php if($s['logo']): ?><img src="<?= e($s['logo']) ?>" style="height:40px;margin-bottom:8px;display:block"><?php endif; ?>
        <input type="file" name="logo" accept="image/*">
      </div>
      <div class="field"><label>Teks Pengumuman</label><textarea name="announcement" rows="3"><?= e($s['announcement']) ?></textarea></div>
      <div class="field">
        <label>Mode Maintenance</label>
        <select name="maintenance"><option value="0" <?= !$s['maintenance']?'selected':'' ?>>Aktif Normal</option><option value="1" <?= $s['maintenance']?'selected':'' ?>>Maintenance</option></select>
      </div>
    </div>

    <div class="admin-card">
      <b style="display:block;margin-bottom:12px"><i class="fa-solid fa-coins" style="color:var(--warn)"></i> Kurs & Transaksi</b>
      <div class="field"><label>Kurs NX (1 NX = Rp)</label><input type="number" name="nx_rate" value="<?= e($s['nx_rate']) ?>" min="1" required></div>
      <div class="field"><label>Minimal Deposit (Rp)</label><input type="number" name="min_deposit" value="<?= e($s['min_deposit']) ?>" min="1000" required></div>
      <b style="display:block;margin:14px 0 8px"><i class="fa-solid fa-gift" style="color:var(--ok)"></i> Daily Bonus</b>
      <div class="field">
        <label>Daily Bonus</label>
        <select name="daily_bonus_on"><option value="1" <?= $s['daily_bonus_on']?'selected':'' ?>>Aktif</option><option value="0" <?= !$s['daily_bonus_on']?'selected':'' ?>>Nonaktif</option></select>
      </div>
      <div class="field"><label>Nilai Bonus NX</label><input type="number" step="0.0001" name="daily_bonus_nx" value="<?= e($s['daily_bonus_nx']) ?>"></div>
    </div>

    <div class="admin-card">
      <b style="display:block;margin-bottom:12px"><i class="fa-brands fa-whatsapp" style="color:#22c55e"></i> WhatsApp & Link</b>
      <div class="field"><label>No. WA Admin (format: 628xxx)</label><input type="text" name="wa_admin" value="<?= e($s['wa_admin']) ?>"></div>
      <div class="field"><label>Link Grup WhatsApp</label><input type="text" name="wa_group" value="<?= e($s['wa_group']) ?>"></div>
      <div class="field"><label>Link Download APK</label><input type="text" name="apk_link" value="<?= e($s['apk_link']) ?>"></div>
    </div>
  </div>

  <button class="btn" type="submit" style="width:auto"><i class="fa-solid fa-floppy-disk"></i> Simpan Semua Setting</button>
</form>

<?php admin_wrap_end(); admin_render_scripts(); ?>
