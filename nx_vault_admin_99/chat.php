<?php
require_once dirname(__DIR__) . '/config/config.php';
require_once dirname(__DIR__) . '/includes/functions.php';
require_once __DIR__ . '/includes/admin_layout.php';
require_admin();

$uid = (int)($_GET['uid'] ?? 0);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $to_uid = (int)$_POST['to_uid'];
    $msg    = trim($_POST['message'] ?? '');
    $file   = null;
    if (!empty($_FILES['file']['name'])) {
        $ext = strtolower(pathinfo($_FILES['file']['name'], PATHINFO_EXTENSION));
        if (in_array($ext,['jpg','jpeg','png','gif','pdf']) && $_FILES['file']['size'] < 5*1024*1024) {
            $dir = dirname(__DIR__) . '/uploads/chat/';
            if (!is_dir($dir)) mkdir($dir, 0755, true);
            $fn = 'admin_'.uniqid().'.'.$ext;
            if (move_uploaded_file($_FILES['file']['tmp_name'], $dir.$fn)) $file = '/uploads/chat/'.$fn;
        }
    }
    if ($msg || $file) {
        db()->prepare('INSERT INTO chat_messages(user_id,sender,message,file_path) VALUES(?,?,?,?)')->execute([$to_uid,'admin',$msg,$file]);
    }
    redirect('chat.php?uid='.$to_uid);
}

// Get users with chats
$chat_users = db()->query("SELECT u.id,u.username,u.wa,
    (SELECT COUNT(*) FROM chat_messages cm WHERE cm.user_id=u.id AND cm.sender='user' AND cm.is_read=0) as unread,
    (SELECT MAX(created_at) FROM chat_messages cm WHERE cm.user_id=u.id) as last_msg
    FROM users u WHERE EXISTS(SELECT 1 FROM chat_messages cm WHERE cm.user_id=u.id)
    ORDER BY last_msg DESC LIMIT 50")->fetchAll();

$msgs = [];
$chat_user = null;
if ($uid) {
    $msgs = db()->prepare('SELECT * FROM chat_messages WHERE user_id=? ORDER BY created_at ASC LIMIT 100');
    $msgs->execute([$uid]); $msgs = $msgs->fetchAll();
    db()->prepare("UPDATE chat_messages SET is_read=1 WHERE user_id=? AND sender='user'")->execute([$uid]);
    $chat_user = db()->prepare('SELECT * FROM users WHERE id=?'); $chat_user->execute([$uid]); $chat_user = $chat_user->fetch();
}

admin_render_head('Chat Admin');
admin_render_sidebar('chat');
?>
<style>
.chat-admin-wrap{display:flex;height:calc(100vh - 100px);gap:16px}
.chat-user-list{width:240px;background:var(--card-strong);border-radius:var(--radius);border:1px solid var(--border);overflow-y:auto;flex-shrink:0}
.chat-user-item{padding:12px;border-bottom:1px solid var(--border);cursor:pointer;display:flex;align-items:center;gap:10px}
.chat-user-item:hover,.chat-user-item.active{background:rgba(33,150,243,.1)}
.chat-user-item .ava{width:36px;height:36px;border-radius:50%;background:var(--grad-btn);display:grid;place-items:center;color:#fff;font-weight:800;flex-shrink:0}
.chat-box{flex:1;display:flex;flex-direction:column;background:var(--card-strong);border-radius:var(--radius);border:1px solid var(--border);overflow:hidden}
.chat-box-head{padding:12px 16px;border-bottom:1px solid var(--border);display:flex;align-items:center;gap:10px}
.chat-box-msgs{flex:1;overflow-y:auto;padding:14px;display:flex;flex-direction:column;gap:8px}
.chat-box-input{border-top:1px solid var(--border);padding:10px;display:flex;gap:8px;align-items:center}
.chat-box-input input{flex:1;padding:10px 14px;border-radius:14px;border:1px solid #cfe2f3;outline:none}
.chat-box-input button{background:var(--grad-btn);border:none;color:#fff;padding:10px 16px;border-radius:14px;cursor:pointer}
</style>
<?php admin_wrap_start(); admin_render_topbar('Chat Admin','Balas pesan member'); ?>

<div class="chat-admin-wrap">
  <!-- User List -->
  <div class="chat-user-list">
    <div style="padding:12px;font-weight:700;border-bottom:1px solid var(--border);font-size:13px"><i class="fa-solid fa-comments" style="color:var(--cyan)"></i> Percakapan</div>
    <?php if(!$chat_users): ?>
    <div style="padding:16px;text-align:center;color:var(--muted);font-size:13px">Belum ada chat</div>
    <?php else: foreach($chat_users as $cu): ?>
    <a href="chat.php?uid=<?= $cu['id'] ?>" style="text-decoration:none">
      <div class="chat-user-item <?= $cu['id']==$uid?'active':'' ?>">
        <div class="ava"><?= strtoupper(substr($cu['username'],0,1)) ?></div>
        <div style="flex:1;min-width:0">
          <div style="font-weight:700;font-size:13px;color:var(--navy)"><?= e($cu['username']) ?></div>
          <div style="font-size:11px;color:var(--muted)"><?= $cu['last_msg']?date('d/m H:i',strtotime($cu['last_msg'])):'' ?></div>
        </div>
        <?php if($cu['unread']): ?>
        <span style="background:var(--danger);color:#fff;border-radius:999px;width:20px;height:20px;display:grid;place-items:center;font-size:11px;font-weight:800"><?= $cu['unread'] ?></span>
        <?php endif; ?>
      </div>
    </a>
    <?php endforeach; endif; ?>
  </div>

  <!-- Chat Box -->
  <?php if($uid && $chat_user): ?>
  <div class="chat-box">
    <div class="chat-box-head">
      <div style="width:36px;height:36px;border-radius:50%;background:var(--grad-btn);display:grid;place-items:center;color:#fff;font-weight:800"><?= strtoupper(substr($chat_user['username'],0,1)) ?></div>
      <div><b><?= e($chat_user['username']) ?></b><br><a href="https://wa.me/<?= preg_replace('/\D/','',$chat_user['wa']) ?>" target="_blank" style="font-size:12px"><i class="fa-brands fa-whatsapp" style="color:#22c55e"></i> <?= e($chat_user['wa']) ?></a></div>
      <a href="members.php?id=<?= $uid ?>" class="btn secondary small" style="margin-left:auto"><i class="fa-solid fa-user"></i> Profil</a>
    </div>
    <div class="chat-box-msgs" id="chatMsgs">
      <?php foreach($msgs as $m): $is_admin=$m['sender']==='admin'; ?>
      <div class="bubble <?= $is_admin?'me':'them' ?>">
        <?php if($m['message']): ?><?= nl2br(e($m['message'])) ?><?php endif; ?>
        <?php if($m['file_path']): ?>
          <?php $ext=strtolower(pathinfo($m['file_path'],PATHINFO_EXTENSION)); ?>
          <?php if(in_array($ext,['jpg','jpeg','png','gif'])): ?>
          <img src="<?= e($m['file_path']) ?>" style="max-width:200px;border-radius:8px;display:block;margin-top:4px">
          <?php else: ?>
          <a href="<?= e($m['file_path']) ?>" target="_blank"><i class="fa-solid fa-file"></i> File</a>
          <?php endif; ?>
        <?php endif; ?>
        <small><?= ($is_admin?'Admin':'User').' · '.date('H:i',strtotime($m['created_at'])) ?></small>
      </div>
      <?php endforeach; ?>
      <div id="chatBottom"></div>
    </div>
    <div class="chat-box-input">
      <form method="POST" enctype="multipart/form-data" style="display:flex;gap:8px;flex:1;align-items:center">
        <?= csrf_field() ?>
        <input type="hidden" name="to_uid" value="<?= $uid ?>">
        <label style="cursor:pointer;width:34px;height:34px;border-radius:50%;background:var(--bg-1);display:grid;place-items:center;color:var(--muted)">
          <i class="fa-solid fa-paperclip"></i>
          <input type="file" name="file" accept="image/*,.pdf" style="display:none" onchange="this.form.submit()">
        </label>
        <input type="text" name="message" placeholder="Ketik balasan..." autocomplete="off">
        <button type="submit"><i class="fa-solid fa-paper-plane"></i></button>
      </form>
    </div>
  </div>
  <?php else: ?>
  <div style="flex:1;display:flex;align-items:center;justify-content:center;background:var(--card-strong);border-radius:var(--radius);border:1px solid var(--border)">
    <div style="text-align:center;color:var(--muted)">
      <i class="fa-solid fa-comments" style="font-size:48px;color:var(--cyan)"></i>
      <p>Pilih percakapan untuk mulai membalas</p>
    </div>
  </div>
  <?php endif; ?>
</div>
<script>
var cb = document.getElementById('chatBottom');
if(cb) cb.scrollIntoView();
// Auto refresh chat
<?php if($uid): ?>
setInterval(function(){ location.reload(); }, 8000);
<?php endif; ?>
</script>
<?php admin_wrap_end(); admin_render_scripts(); ?>
