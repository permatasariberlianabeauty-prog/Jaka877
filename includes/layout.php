<?php
require_once __DIR__ . '/../includes/functions.php';
function render_head($title = 'NOXARA') {
    $site = setting('site_name', 'NOXARA');
    echo '<!DOCTYPE html><html lang="id"><head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1,maximum-scale=1">
<title>' . e($title) . ' — ' . e($site) . '</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800;900&display=swap" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
<link rel="stylesheet" href="/assets/css/style.css">
</head><body>';
}
function render_topbar($back = null, $title = '') {
    $site = setting('site_name', 'NOXARA');
    echo '<div class="topbar">';
    if ($back) {
        echo '<a href="' . e($back) . '" class="icon-btn"><i class="fa-solid fa-arrow-left"></i></a>';
        echo '<span style="font-weight:800;font-size:16px;color:var(--navy)">' . e($title) . '</span>';
    } else {
        echo '<div class="logo">' . strtoupper(substr($site,0,1)) . '</div>';
        echo '<div class="brand">' . e($site) . '<small>Platform Member</small></div>';
    }
    echo '<div class="right">';
    if (user_id()) {
        echo '<a href="/profil.php" class="icon-btn"><i class="fa-solid fa-user"></i></a>';
        echo '<a href="/notifikasi.php" class="icon-btn"><i class="fa-solid fa-bell"></i></a>';
    }
    echo '</div></div>';
}
function render_bottom_nav($active = 'home') {
    $items = [
        'home'     => ['href'=>'/dashboard.php','icon'=>'fa-house','label'=>'Home'],
        'tim'      => ['href'=>'/tim.php','icon'=>'fa-users','label'=>'Tim'],
        'investasi'=> ['href'=>'/investasi.php','icon'=>'fa-store','label'=>'Toko'],
        'kerja'    => ['href'=>'/kerja.php','icon'=>'fa-briefcase','label'=>'Kerja'],
        'profil'   => ['href'=>'/profil.php','icon'=>'fa-circle-user','label'=>'Profil'],
    ];
    echo '<nav class="bottom-nav"><div class="inner">';
    foreach ($items as $k => $it) {
        $cls = $k === $active ? ' active' : '';
        echo '<a href="' . $it['href'] . '" class="' . trim($cls) . '"><i class="fa-solid ' . $it['icon'] . '"></i>' . $it['label'] . '</a>';
    }
    echo '</div></nav>';
}
function render_fab($hide = false) {
    if ($hide) return;
    $apk = setting('apk_link', '/uploads/apk/Noxara.apk');
    $wa  = setting('wa_admin', '#');
    echo '
<div class="fab-wrap">
  <div class="fab-menu" id="fabMenu">
    <a href="/voucher.php"><i class="fa-solid fa-ticket"></i> Voucher</a>
    <a href="/download.php"><i class="fa-solid fa-download"></i> Download App</a>
    <a href="/chat.php"><i class="fa-solid fa-comments"></i> Chat Live</a>
  </div>
  <button class="fab" id="fabBtn"><i class="fa-solid fa-plus"></i></button>
</div>';
}
function render_scripts() {
    echo '<script src="/assets/js/app.js"></script></body></html>';
}
function render_maintenance() {
    if (setting('maintenance',0) && !admin_id()) {
        render_head('Maintenance');
        echo '<div class="auth"><div class="box"><div class="card" style="text-align:center;padding:40px">
        <i class="fa-solid fa-screwdriver-wrench" style="font-size:48px;color:var(--cyan)"></i>
        <h2>Sedang Maintenance</h2><p>Sistem sedang dalam perbaikan. Silakan coba lagi nanti.</p>
        </div></div></div>';
        render_scripts();
        exit;
    }
}
