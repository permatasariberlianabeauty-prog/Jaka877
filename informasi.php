<?php
require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/layout.php';
require_login();
render_head('Informasi');
$content = setting('info_content','<p>Informasi akan segera hadir.</p>');
?>
<div class="app">
  <?php render_topbar('/dashboard.php','Informasi'); ?>
  <div class="card" style="min-height:300px">
    <div style="line-height:1.7;color:var(--text)"><?= $content ?></div>
  </div>
</div>
<?php render_bottom_nav(); render_fab(); render_scripts(); ?>
