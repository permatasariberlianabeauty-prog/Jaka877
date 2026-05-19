<?php
require_once dirname(__DIR__, 2) . '/config/config.php';
require_once dirname(__DIR__, 2) . '/includes/functions.php';

function admin_render_head($title = 'Admin') {
    $site = setting('site_name', 'NOXARA');
    echo '<!DOCTYPE html><html lang="id"><head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1,maximum-scale=1">
<title>' . e($title) . ' — Admin ' . e($site) . '</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800;900&display=swap" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
<link rel="stylesheet" href="/assets/css/style.css">
<style>
body{padding-bottom:0}
.admin-wrap{display:flex;min-height:100vh;max-width:100%;margin:0}
.admin-sidebar{
  width:240px;flex-shrink:0;background:var(--navy);color:#fff;
  display:flex;flex-direction:column;min-height:100vh;position:fixed;
  left:0;top:0;bottom:0;z-index:50;overflow-y:auto;
  transition:transform .25s ease;
}
.admin-sidebar .brand{padding:18px 16px;border-bottom:1px solid rgba(255,255,255,.12);display:flex;align-items:center;gap:10px}
.admin-sidebar .brand .logo{width:38px;height:38px;border-radius:12px;background:var(--grad-btn);display:grid;place-items:center;font-weight:900;font-size:16px;flex-shrink:0}
.admin-sidebar .brand span{font-weight:800;font-size:16px}
.admin-sidebar nav{padding:10px 8px;flex:1}
.admin-sidebar nav a{
  display:flex;align-items:center;gap:10px;padding:10px 12px;border-radius:12px;
  color:rgba(255,255,255,.75);font-weight:600;font-size:13px;text-decoration:none;margin-bottom:2px;
}
.admin-sidebar nav a:hover,.admin-sidebar nav a.active{background:rgba(255,255,255,.12);color:#fff}
.admin-sidebar nav a i{width:20px;text-align:center}
.admin-sidebar nav .section-label{font-size:10px;font-weight:700;color:rgba(255,255,255,.4);padding:10px 12px 4px;letter-spacing:.8px;text-transform:uppercase}
.admin-sidebar .logout{padding:12px 8px;border-top:1px solid rgba(255,255,255,.12)}
.admin-main{margin-left:240px;flex:1;padding:20px;min-height:100vh;background:var(--grad-bg)}
.admin-topbar{display:flex;align-items:center;gap:12px;margin-bottom:20px}
.admin-topbar h1{margin:0;font-size:20px;font-weight:800;color:var(--navy)}
.admin-topbar .ml{margin-left:auto;display:flex;gap:8px;align-items:center}
.stat-card{background:var(--card-strong);border-radius:var(--radius);padding:18px;border:1px solid var(--border);box-shadow:var(--shadow)}
.stat-card .ico{width:44px;height:44px;border-radius:14px;display:grid;place-items:center;color:#fff;font-size:18px;margin-bottom:10px}
.stat-card .val{font-size:24px;font-weight:900;color:var(--navy)}
.stat-card .lbl{font-size:12px;color:var(--muted);margin-top:2px}
.admin-card{background:var(--card-strong);border-radius:var(--radius);padding:18px;border:1px solid var(--border);box-shadow:var(--shadow);margin-bottom:16px}
.hamburger{display:none;background:none;border:none;font-size:22px;color:var(--navy);cursor:pointer}
@media(max-width:768px){
  .admin-sidebar{transform:translateX(-100%)}
  .admin-sidebar.open{transform:translateX(0)}
  .admin-main{margin-left:0;padding:12px}
  .hamburger{display:block}
  .overlay{position:fixed;inset:0;background:rgba(0,0,0,.4);z-index:49;display:none}
  .overlay.show{display:block}
}
</style>
</head><body class="admin">';
}

function admin_render_sidebar($active = '') {
    $site = setting('site_name', 'NOXARA');
    $menus = [
        'Utama' => [
            ['href'=>'dashboard.php','icon'=>'fa-gauge','label'=>'Dashboard','key'=>'dashboard'],
        ],
        'Manajemen' => [
            ['href'=>'deposits.php','icon'=>'fa-arrow-down-to-line','label'=>'Deposit','key'=>'deposits'],
            ['href'=>'withdrawals.php','icon'=>'fa-arrow-up-from-line','label'=>'Withdraw','key'=>'withdrawals'],
            ['href'=>'members.php','icon'=>'fa-users','label'=>'Member','key'=>'members'],
            ['href'=>'chat.php','icon'=>'fa-comments','label'=>'Chat Admin','key'=>'chat'],
        ],
        'Konten' => [
            ['href'=>'settings.php','icon'=>'fa-gear','label'=>'Setting Website','key'=>'settings'],
            ['href'=>'popup.php','icon'=>'fa-window-restore','label'=>'Popup Welcome','key'=>'popup'],
            ['href'=>'vip.php','icon'=>'fa-crown','label'=>'Setting VIP','key'=>'vip'],
            ['href'=>'produk.php','icon'=>'fa-box','label'=>'Kelola Produk','key'=>'produk'],
            ['href'=>'voucher.php','icon'=>'fa-ticket','label'=>'Kelola Voucher','key'=>'voucher'],
            ['href'=>'informasi.php','icon'=>'fa-circle-info','label'=>'Informasi','key'=>'informasi'],
            ['href'=>'notifikasi.php','icon'=>'fa-bell','label'=>'Notifikasi','key'=>'notifikasi'],
        ],
        'System' => [
            ['href'=>'logs.php','icon'=>'fa-list-check','label'=>'Log Aktivitas','key'=>'logs'],
        ],
    ];
    echo '<div class="overlay" id="overlay" onclick="closeSidebar()"></div>';
    echo '<aside class="admin-sidebar" id="adminSidebar">';
    echo '<div class="brand"><div class="logo">'.strtoupper(substr($site,0,1)).'</div><span>'.e($site).' Admin</span></div>';
    echo '<nav>';
    foreach ($menus as $section => $items) {
        echo '<div class="section-label">'.$section.'</div>';
        foreach ($items as $m) {
            $cls = ($m['key'] === $active) ? ' active' : '';
            echo '<a href="'.e($m['href']).'" class="'.trim($cls).'"><i class="fa-solid '.$m['icon'].'"></i> '.$m['label'].'</a>';
        }
    }
    echo '</nav>';
    // Pending badges
    try {
        $pd = db()->query("SELECT COUNT(*) FROM deposits WHERE status='pending'")->fetchColumn();
        $pw = db()->query("SELECT COUNT(*) FROM withdrawals WHERE status='pending'")->fetchColumn();
        if ($pd > 0 || $pw > 0) {
            echo '<div style="padding:0 8px 8px;font-size:12px;color:rgba(255,255,255,.6)">';
            if ($pd) echo '<span style="background:var(--warn);color:#fff;border-radius:6px;padding:2px 8px;margin-right:4px">'.$pd.' deposit</span>';
            if ($pw) echo '<span style="background:var(--danger);color:#fff;border-radius:6px;padding:2px 8px">'.$pw.' withdraw</span>';
            echo '</div>';
        }
    } catch(Throwable $e) {}
    echo '<div class="logout"><a href="logout.php" style="display:flex;align-items:center;gap:8px;color:rgba(255,255,255,.7);text-decoration:none;padding:10px 12px;border-radius:12px;font-size:13px;font-weight:600" onclick="return confirm(\'Keluar dari admin?\')"><i class="fa-solid fa-right-from-bracket"></i> Keluar</a></div>';
    echo '</aside>';
}

function admin_render_topbar($title, $subtitle = '') {
    echo '<div class="admin-topbar">';
    echo '<button class="hamburger" onclick="toggleSidebar()"><i class="fa-solid fa-bars"></i></button>';
    echo '<div><h1>'.e($title).'</h1>';
    if ($subtitle) echo '<div style="color:var(--muted);font-size:13px">'.e($subtitle).'</div>';
    echo '</div>';
    echo '<div class="ml">';
    $admin = admin_current();
    if ($admin) echo '<div style="font-size:13px;color:var(--muted)"><i class="fa-solid fa-user-shield"></i> '.e($admin['username']).'</div>';
    echo '</div></div>';
}

function admin_current() {
    static $a = null;
    if ($a !== null) return $a;
    if (!admin_id()) return null;
    $st = db()->prepare('SELECT * FROM admins WHERE id=?');
    $st->execute([admin_id()]);
    $a = $st->fetch();
    return $a;
}

function admin_render_scripts() {
    echo '<script src="/assets/js/app.js"></script>
<script>
function toggleSidebar(){ document.getElementById("adminSidebar").classList.toggle("open"); document.getElementById("overlay").classList.toggle("show"); }
function closeSidebar(){ document.getElementById("adminSidebar").classList.remove("open"); document.getElementById("overlay").classList.remove("show"); }
</script></body></html>';
}

function admin_wrap_start() {
    echo '<div class="admin-wrap"><div class="admin-main">';
}
function admin_wrap_end() {
    echo '</div></div>';
}
