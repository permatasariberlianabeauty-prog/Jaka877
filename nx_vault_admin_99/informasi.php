<?php
require_once dirname(__DIR__) . '/config/config.php';
require_once dirname(__DIR__) . '/includes/functions.php';
require_once __DIR__ . '/includes/admin_layout.php';
require_admin();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    set_setting('info_content', $_POST['content'] ?? '');
    admin_log('edit_informasi','Update halaman informasi');
    flash_set('success','Halaman informasi berhasil diupdate.');
    header('Location: informasi.php'); exit;
}

$content = setting('info_content','');
admin_render_head('Kelola Informasi');
admin_render_sidebar('informasi');
admin_wrap_start();
admin_render_topbar('Halaman Informasi','Edit konten halaman informasi user');
echo flash_render();
?>
<div class="admin-card">
  <form method="POST" data-once>
    <?= csrf_field() ?>
    <div class="field">
      <label>Konten Informasi (HTML diperbolehkan)</label>
      <textarea name="content" rows="14" style="font-family:monospace"><?= htmlspecialchars($content) ?></textarea>
      <div class="hint">Bisa menggunakan HTML dasar: &lt;h3&gt;, &lt;p&gt;, &lt;ul&gt;, &lt;li&gt;, &lt;b&gt;, &lt;a href="..."&gt;, dll.</div>
    </div>
    <button class="btn" type="submit" style="width:auto"><i class="fa-solid fa-floppy-disk"></i> Simpan Informasi</button>
  </form>
</div>

<div class="admin-card" style="margin-top:16px">
  <b style="display:block;margin-bottom:10px">Preview</b>
  <div style="background:var(--bg-1);border-radius:14px;padding:16px;line-height:1.7"><?= $content ?></div>
</div>
<?php admin_wrap_end(); admin_render_scripts(); ?>
