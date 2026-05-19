<?php
require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/layout.php';
require_login();
$u = current_user();
$err = '';

$banks_list = ['BCA','BRI','BNI','Mandiri','DANA','OVO','GoPay','ShopeePay','SeaBank','LinkAja'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    if (isset($_POST['delete'])) {
        $bid = (int)$_POST['delete'];
        db()->prepare('DELETE FROM user_banks WHERE id=? AND user_id=?')->execute([$bid, $u['id']]);
        flash_set('success','Rekening dihapus.'); redirect('/bank.php');
    } else {
        $bank_name  = $_POST['bank_name'] ?? '';
        $acc_name   = trim($_POST['account_name'] ?? '');
        $acc_number = trim($_POST['account_number'] ?? '');
        if (!in_array($bank_name,$banks_list)) $err='Pilih bank/e-wallet yang valid.';
        elseif (strlen($acc_name)<3)  $err='Nama pemilik tidak valid.';
        elseif (strlen($acc_number)<6) $err='Nomor rekening tidak valid.';
        else {
            $ins = db()->prepare('INSERT INTO user_banks(user_id,bank_name,account_name,account_number) VALUES(?,?,?,?)');
            $ins->execute([$u['id'],$bank_name,$acc_name,$acc_number]);
            flash_set('success','Rekening berhasil disimpan.'); redirect('/bank.php');
        }
    }
}

$my_banks = db()->prepare('SELECT * FROM user_banks WHERE user_id=? ORDER BY id DESC');
$my_banks->execute([$u['id']]); $my_banks = $my_banks->fetchAll();
render_head('Rekening Bank');
?>
<div class="app">
  <?php render_topbar('/profil.php','Rekening Bank/E-Wallet'); ?>
  <?= flash_render() ?>
  <?php if($err): ?><div class="flash flash-err"><?= e($err) ?></div><?php endif; ?>

  <?php if($my_banks): ?>
  <div class="card" style="margin-bottom:14px">
    <b style="display:block;margin-bottom:10px"><i class="fa-solid fa-list" style="color:var(--cyan)"></i> Rekening Tersimpan</b>
    <?php foreach($my_banks as $b): ?>
    <div class="list-item">
      <div class="ico" style="background:var(--grad-btn)"><i class="fa-solid fa-building-columns"></i></div>
      <div class="meta"><b><?= e($b['bank_name']) ?> — <?= e($b['account_number']) ?></b><small><?= e($b['account_name']) ?></small></div>
      <form method="POST" style="margin:0">
        <?= csrf_field() ?>
        <button name="delete" value="<?= $b['id'] ?>" class="btn danger small" onclick="return confirm('Hapus rekening ini?')"><i class="fa-solid fa-trash"></i></button>
      </form>
    </div>
    <?php endforeach; ?>
  </div>
  <?php endif; ?>

  <div class="card card-strong">
    <b style="display:block;margin-bottom:12px"><i class="fa-solid fa-plus" style="color:var(--cyan)"></i> Tambah Rekening</b>
    <form method="POST" data-once>
      <?= csrf_field() ?>
      <div class="field">
        <label>Bank / E-Wallet</label>
        <select name="bank_name" required>
          <option value="">-- Pilih --</option>
          <?php foreach($banks_list as $b): ?>
          <option value="<?= $b ?>"><?= $b ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="field">
        <label>Nama Pemilik Rekening</label>
        <input type="text" name="account_name" placeholder="Sesuai nama di rekening" required>
      </div>
      <div class="field">
        <label>Nomor Rekening / E-Wallet</label>
        <input type="text" name="account_number" placeholder="Nomor rekening" required>
      </div>
      <button class="btn" type="submit"><i class="fa-solid fa-floppy-disk"></i> Simpan Rekening</button>
    </form>
  </div>
</div>
<?php render_scripts(); ?>
