<?php
require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/layout.php';
require_login();
$u = current_user();

// Handle send
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $msg  = trim($_POST['message'] ?? '');
    $file = null;
    if (!empty($_FILES['file']['name'])) {
        $ext = strtolower(pathinfo($_FILES['file']['name'], PATHINFO_EXTENSION));
        $allowed = ['jpg','jpeg','png','gif','pdf'];
        if (in_array($ext,$allowed) && $_FILES['file']['size'] < 5*1024*1024) {
            $dir = __DIR__ . '/uploads/chat/';
            if (!is_dir($dir)) mkdir($dir, 0755, true);
            $fn = uniqid().'.'.$ext;
            if (move_uploaded_file($_FILES['file']['tmp_name'], $dir.$fn)) $file = '/uploads/chat/'.$fn;
        }
    }
    if ($msg || $file) {
        db()->prepare('INSERT INTO chat_messages(user_id,sender,message,file_path) VALUES(?,?,?,?)')->execute([$u['id'],'user',$msg,$file]);
        // Mark admin msgs as read
        db()->prepare("UPDATE chat_messages SET is_read=1 WHERE user_id=? AND sender='admin'")->execute([$u['id']]);
    }
    if (!empty($_SERVER['HTTP_X_REQUESTED_WITH'])) { echo json_encode(['ok'=>true]); exit; }
    redirect('/chat.php');
}

// Load messages
$msgs = db()->prepare('SELECT * FROM chat_messages WHERE user_id=? ORDER BY created_at ASC LIMIT 100');
$msgs->execute([$u['id']]); $msgs = $msgs->fetchAll();
// Mark user msgs read
db()->prepare("UPDATE chat_messages SET is_read=1 WHERE user_id=? AND sender='user'")->execute([$u['id']]);

render_head('Chat Live');
?>
<style>
body{ padding-bottom:0 }
.chat-wrap{ display:flex;flex-direction:column;height:100vh;max-width:<?= '480px' ?>;margin:0 auto }
.chat-head{ padding:14px 16px;background:var(--card-strong);backdrop-filter:blur(14px);border-bottom:1px solid var(--border);display:flex;align-items:center;gap:12px }
.chat-head .back{ width:36px;height:36px;border-radius:50%;display:grid;place-items:center;background:var(--bg-1);color:var(--navy) }
.online-dot{ width:10px;height:10px;border-radius:50%;background:#22c55e;display:inline-block }
</style>

<div class="chat-wrap">
  <!-- Header -->
  <div class="chat-head">
    <a href="/dashboard.php" class="back"><i class="fa-solid fa-arrow-left"></i></a>
    <div style="width:38px;height:38px;border-radius:50%;background:var(--grad-btn);display:grid;place-items:center;color:#fff;font-weight:800">A</div>
    <div>
      <b style="color:var(--navy)">Admin <?= e(setting('site_name','NOXARA')) ?></b>
      <div style="font-size:12px;color:var(--muted)"><span class="online-dot"></span> Online</div>
    </div>
  </div>

  <!-- Messages -->
  <div class="chat-list" id="chatList">
    <?php if(!$msgs): ?>
    <div style="text-align:center;color:var(--muted);padding:30px;font-size:13px">
      <i class="fa-solid fa-comments" style="font-size:32px;color:var(--cyan)"></i>
      <p>Mulai percakapan dengan Admin</p>
    </div>
    <?php else: foreach($msgs as $m): $is_me = $m['sender']==='user'; ?>
    <div class="bubble <?= $is_me?'me':'them' ?>">
      <?php if($m['message']): ?><?= nl2br(e($m['message'])) ?><?php endif; ?>
      <?php if($m['file_path']): ?>
        <?php $ext=strtolower(pathinfo($m['file_path'],PATHINFO_EXTENSION)); ?>
        <?php if(in_array($ext,['jpg','jpeg','png','gif'])): ?>
        <img src="<?= e($m['file_path']) ?>" style="max-width:200px;border-radius:10px;display:block;margin-top:4px">
        <?php else: ?>
        <a href="<?= e($m['file_path']) ?>" target="_blank" style="color:inherit"><i class="fa-solid fa-file"></i> Lihat File</a>
        <?php endif; ?>
      <?php endif; ?>
      <small><?= date('H:i', strtotime($m['created_at'])) ?></small>
    </div>
    <?php endforeach; endif; ?>
    <div id="chatBottom"></div>
  </div>

  <!-- Input -->
  <div class="chat-input">
    <form method="POST" enctype="multipart/form-data" id="chatForm" style="display:flex;gap:8px;flex:1;align-items:center">
      <?= csrf_field() ?>
      <label style="cursor:pointer;width:36px;height:36px;border-radius:50%;background:var(--bg-1);display:grid;place-items:center;color:var(--muted);flex-shrink:0">
        <i class="fa-solid fa-paperclip"></i>
        <input type="file" name="file" accept="image/*,.pdf" style="display:none" onchange="this.form.submit()">
      </label>
      <input type="text" name="message" id="chatMsg" placeholder="Ketik pesan..." autocomplete="off" style="flex:1;padding:12px 14px;border-radius:20px;border:1px solid #cfe2f3;outline:none">
      <button type="submit" style="border:none;background:var(--grad-btn);color:#fff;width:40px;height:40px;border-radius:50%;cursor:pointer;flex-shrink:0">
        <i class="fa-solid fa-paper-plane"></i>
      </button>
    </form>
  </div>
</div>

<script>
// Scroll to bottom
var cl = document.getElementById('chatBottom');
if(cl) cl.scrollIntoView();

// Auto-poll new messages every 5s
setInterval(function(){
  fetch('/api/chat_poll.php?uid=<?= $u['id'] ?>&last=<?= $msgs ? $msgs[count($msgs)-1]['id'] : 0 ?>')
    .then(function(r){ return r.json(); })
    .then(function(data){
      if(data && data.messages && data.messages.length){
        location.reload();
      }
    }).catch(function(){});
}, 5000);
</script>
<?php render_scripts(); ?>
