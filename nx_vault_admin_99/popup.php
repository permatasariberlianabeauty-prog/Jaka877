<?php
require_once dirname(__DIR__) . '/config/config.php';
require_once dirname(__DIR__) . '/includes/functions.php';
require_once __DIR__ . '/includes/admin_layout.php';
require_admin();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    foreach (['popup_on','popup_title','popup_body','popup_freq','wa_group'] as $k) {
        if (isset($_POST[$k])) set_setting($k, trim($_POST[$k]));
    }
    if (!empty($_FILES['popup_img']['name'])) {
        $ext = strtolower(pathinfo($_FILES['popup_img']['name'], PATHINFO_EXTENSION));
        if (in_array($ext,['jpg','jpeg','png','gif','webp'])) {
            $dir = dirname(__DIR__) . '/uploads/popup/';
            if (!is_dir($dir)) mkdir($dir, 0755, true);
            $fn = 'popup_'.time().'.'.$ext;
            if (move_uploaded_file($_FILES['popup_img']['tmp_name'], $dir.$fn)) {
                set_setting('popup_img', '/uploads/popup/'.$fn);
            }
        }
    }
    admin_log('edit_popup','Update popup welcome');
    flash_set('success','Popup berhasil disimpan.');
    header('Location: popup.php'); exit;
}

$s = [];
foreach(['popup_on','popup_title','popup_body','popup_freq','popup_img','wa_group'] as $k) $s[$k] = setting($k,'');

admin_render_head('Popup Welcome');
admin_render_sidebar('popup');
admin_wrap_start();
admin_render_topbar('Popup Welcome','Konfigurasi popup selamat datang');
echo flash_render();
?>
<div class="admin-card">
  <form method="POST" enctype="multipart/form-data">
    <?= csrf_field() ?>
    <div style="display:grid;grid-template-columns:1fr 1fr;gap:16px">
      <div>
        <div class="field">
          <label>Status Popup</label>
          <select name="popup_on">
            <option value="1" <?= $s['popup_on']?'selected':'' ?>>Aktif</option>
            <option value="0" <?= !$s['popup_on']?'selected':'' ?>>Nonaktif</option>
          </select>
        </div>
        <div class="field">
          <label>Frekuensi Tampil</label>
          <select name="popup_freq">
            <option value="once_login" <?= $s['popup_freq']==='once_login'?'selected':'' ?>>1x per login</option>
            <option value="once_day" <?= $s['popup_freq']==='once_day'?'selected':'' ?>>1x per hari</option>
            <option value="always" <?= $s['popup_freq']==='always'?'selected':'' ?>>Selalu tampil</option>
          </select>
        </div>
        <div class="field"><label>Judul Popup</label><input type="text" name="popup_title" value="<?= e($s['popup_title']) ?>"></div>
        <div class="field"><label>Isi Popup</label><textarea name="popup_body" rows="4"><?= e($s['popup_body']) ?></textarea></div>
        <div class="field"><label>Link Grup WhatsApp</label><input type="text" name="wa_group" value="<?= e($s['wa_group']) ?>"></div>
        <div class="field">
          <label>Gambar Popup (opsional)</label>
          <?php if($s['popup_img']): ?><img src="<?= e($s['popup_img']) ?>" style="max-height:80px;border-radius:10px;display:block;margin-bottom:8px"><?php endif; ?>
          <input type="file" name="popup_img" accept="image/*">
        </div>
      </div>

      <!-- Preview -->
      <div>
        <label style="display:block;margin-bottom:8px;font-weight:600">Preview Popup</label>
        <div style="background:#fff;border-radius:24px;padding:18px;box-shadow:var(--shadow-lg);max-width:300px">
          <?php if($s['popup_img']): ?>
          <img src="<?= e($s['popup_img']) ?>" style="width:100%;border-radius:14px;margin-bottom:10px">
          <?php else: ?>
          <div style="text-align:center;font-size:36px;margin-bottom:10px">🎉</div>
          <?php endif; ?>
          <h3 style="text-align:center;color:var(--navy);margin:0 0 8px;font-size:15px"><?= e($s['popup_title']) ?></h3>
          <p style="color:var(--muted);font-size:12px;text-align:center"><?= e($s['popup_body']) ?></p>
          <?php if($s['wa_group']): ?>
          <div style="background:#22c55e;color:#fff;border-radius:12px;padding:8px;text-align:center;font-size:12px;margin-top:8px"><i class="fa-brands fa-whatsapp"></i> Grup WhatsApp</div>
          <?php endif; ?>
          <div style="background:#eef6fd;color:var(--navy);border-radius:12px;padding:8px;text-align:center;font-size:12px;margin-top:6px"><i class="fa-solid fa-check"></i> Saya Mengerti</div>
        </div>
      </div>
    </div>
    <button class="btn" type="submit" style="width:auto;margin-top:14px"><i class="fa-solid fa-floppy-disk"></i> Simpan Popup</button>
  </form>
</div>
<?php admin_wrap_end(); admin_render_scripts(); ?>
