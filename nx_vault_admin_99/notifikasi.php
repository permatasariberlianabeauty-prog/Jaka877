<?php
require_once dirname(__DIR__) . '/config/config.php';
require_once dirname(__DIR__) . '/includes/functions.php';
require_once __DIR__ . '/includes/admin_layout.php';
require_admin();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $target = $_POST['target'] ?? 'all';
    $uid    = $target === 'user' ? (int)$_POST['uid'] : null;
    $title  = trim($_POST['title']);
    $body   = trim($_POST['body']);

    if (!$title || !$body) { flash_set('error','Judul dan isi wajib diisi.'); }
    else {
        if ($target === 'all') {
            db()->prepare('INSERT INTO notifications(user_id,title,body) VALUES(NULL,?,?)')->execute([$title,$body]);
        } else {
            db()->prepare('INSERT INTO notifications(user_id,title,body) VALUES(?,?,?)')->execute([$uid,$title,$body]);
        }
        admin_log('kirim_notif','Notif "'.$title.'" ke '.($target==='all'?'semua user':'user #'.$uid));
        flash_set('success','Notifikasi berhasil dikirim.');
    }
    header('Location: notifikasi.php'); exit;
}

$notifs = db()->query("SELECT n.*,u.username FROM notifications n LEFT JOIN users u ON u.id=n.user_id ORDER BY n.created_at DESC LIMIT 50")->fetchAll();
$users_select = db()->query("SELECT id,username FROM users ORDER BY username ASC")->fetchAll();

admin_render_head('Notifikasi');
admin_render_sidebar('notifikasi');
admin_wrap_start();
admin_render_topbar('Kirim Notifikasi','Kirim pengumuman ke member');
echo flash_render();
?>
<div style="display:grid;grid-template-columns:360px 1fr;gap:16px">
  <div class="admin-card">
    <b style="display:block;margin-bottom:12px"><i class="fa-solid fa-bell" style="color:var(--cyan)"></i> Kirim Notifikasi</b>
    <form method="POST" data-once>
      <?= csrf_field() ?>
      <div class="field">
        <label>Target</label>
        <select name="target" id="notifTarget" onchange="toggleUserSelect()">
          <option value="all">Semua User</option>
          <option value="user">User Tertentu</option>
        </select>
      </div>
      <div class="field" id="uidField" style="display:none">
        <label>Pilih User</label>
        <select name="uid">
          <?php foreach($users_select as $u): ?>
          <option value="<?= $u['id'] ?>"><?= e($u['username']) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="field"><label>Judul</label><input type="text" name="title" placeholder="Judul notifikasi" required></div>
      <div class="field"><label>Isi Pesan</label><textarea name="body" rows="4" placeholder="Isi pesan..." required></textarea></div>
      <button class="btn" type="submit"><i class="fa-solid fa-paper-plane"></i> Kirim Notifikasi</button>
    </form>
  </div>

  <div class="admin-card">
    <b style="display:block;margin-bottom:10px"><i class="fa-solid fa-list" style="color:var(--primary)"></i> Riwayat Notifikasi</b>
    <div class="scroll-x">
      <table>
        <tr><th>Judul</th><th>Isi</th><th>Target</th><th>Waktu</th></tr>
        <?php foreach($notifs as $n): ?>
        <tr>
          <td><b><?= e($n['title']) ?></b></td>
          <td style="max-width:200px;font-size:12px"><?= e(substr($n['body'],0,60)) ?></td>
          <td><?= $n['username'] ? e($n['username']) : '<span class="badge b-info">Semua</span>' ?></td>
          <td style="font-size:12px"><?= date('d/m H:i',strtotime($n['created_at'])) ?></td>
        </tr>
        <?php endforeach; if(!$notifs) echo '<tr><td colspan="4" style="text-align:center;color:var(--muted)">Belum ada</td></tr>'; ?>
      </table>
    </div>
  </div>
</div>
<script>
function toggleUserSelect(){
  var v = document.getElementById('notifTarget').value;
  document.getElementById('uidField').style.display = v==='user' ? 'block' : 'none';
}
</script>
<?php admin_wrap_end(); admin_render_scripts(); ?>
