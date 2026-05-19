<?php
require_once dirname(__DIR__) . '/config/config.php';
require_once dirname(__DIR__) . '/includes/functions.php';
require_once __DIR__ . '/includes/admin_layout.php';
require_admin();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $action = $_POST['action'] ?? '';

    if ($action === 'save') {
        $id       = (int)($_POST['id'] ?? 0);
        $name     = trim($_POST['name']);
        $category = $_POST['category'];
        $price    = (float)$_POST['price_nx'];
        $profit   = (float)$_POST['profit_per_day'];
        $duration = (int)$_POST['duration_days'];
        $status   = (int)$_POST['status'];

        if ($id) {
            db()->prepare('UPDATE machines SET name=?,category=?,price_nx=?,profit_per_day=?,duration_days=?,status=? WHERE id=?')
               ->execute([$name,$category,$price,$profit,$duration,$status,$id]);
            admin_log('edit_produk','Edit produk #'.$id.' '.$name);
        } else {
            db()->prepare('INSERT INTO machines(name,category,price_nx,profit_per_day,duration_days,status) VALUES(?,?,?,?,?,?)')
               ->execute([$name,$category,$price,$profit,$duration,$status]);
            admin_log('edit_produk','Tambah produk '.$name);
        }
        flash_set('success','Produk berhasil disimpan.');
    } elseif ($action === 'delete') {
        $id = (int)$_POST['id'];
        db()->prepare('UPDATE machines SET status=0 WHERE id=?')->execute([$id]);
        admin_log('edit_produk','Nonaktifkan produk #'.$id);
        flash_set('info','Produk dinonaktifkan.');
    }
    header('Location: produk.php'); exit;
}

$edit = null;
if (isset($_GET['edit'])) {
    $edit = db()->prepare('SELECT * FROM machines WHERE id=?');
    $edit->execute([(int)$_GET['edit']]); $edit = $edit->fetch();
}

$products = db()->query('SELECT * FROM machines ORDER BY category,price_nx')->fetchAll();
admin_render_head('Kelola Produk');
admin_render_sidebar('produk');
admin_wrap_start();
admin_render_topbar('Kelola Produk','Tambah/edit produk investasi');
echo flash_render();
?>
<div style="display:grid;grid-template-columns:1fr 1fr;gap:16px">
  <!-- Form -->
  <div class="admin-card">
    <b style="display:block;margin-bottom:12px"><i class="fa-solid fa-<?= $edit?'pen':'plus' ?>" style="color:var(--cyan)"></i> <?= $edit?'Edit Produk':'Tambah Produk' ?></b>
    <form method="POST" data-once>
      <?= csrf_field() ?>
      <input type="hidden" name="action" value="save">
      <input type="hidden" name="id" value="<?= $edit?$edit['id']:0 ?>">
      <div class="field"><label>Nama Produk</label><input type="text" name="name" value="<?= e($edit['name']??'') ?>" required></div>
      <div class="field">
        <label>Kategori</label>
        <select name="category">
          <?php foreach(['Basic','Pro','Hard'] as $c): ?>
          <option value="<?= $c ?>" <?= ($edit['category']??'')===$c?'selected':'' ?>><?= $c ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="field"><label>Harga (NX)</label><input type="number" step="0.0001" name="price_nx" value="<?= $edit['price_nx']??'' ?>" min="0.0001" required oninput="calcROI()"></div>
      <div class="field"><label>Profit per Hari (NX)</label><input type="number" step="0.0001" name="profit_per_day" value="<?= $edit['profit_per_day']??'' ?>" min="0" required oninput="calcROI()"></div>
      <div class="field"><label>Durasi (Hari)</label><input type="number" name="duration_days" value="<?= $edit['duration_days']??30 ?>" min="1" required oninput="calcROI()"></div>
      <div style="background:var(--bg-1);border-radius:12px;padding:10px;margin-bottom:12px;font-size:13px">
        ROI: <b id="roiVal">—</b> | Total Profit: <b id="totalProfit">—</b>
      </div>
      <div class="field">
        <label>Status</label>
        <select name="status">
          <option value="1" <?= !isset($edit)||$edit['status']?'selected':'' ?>>Aktif</option>
          <option value="0" <?= isset($edit)&&!$edit['status']?'selected':'' ?>>Nonaktif</option>
        </select>
      </div>
      <div style="display:flex;gap:8px">
        <button class="btn" type="submit" style="flex:1"><i class="fa-solid fa-floppy-disk"></i> Simpan</button>
        <?php if($edit): ?><a href="produk.php" class="btn secondary" style="flex:1"><i class="fa-solid fa-xmark"></i> Batal</a><?php endif; ?>
      </div>
    </form>
  </div>

  <!-- List -->
  <div class="admin-card">
    <b style="display:block;margin-bottom:10px"><i class="fa-solid fa-list" style="color:var(--primary)"></i> Daftar Produk</b>
    <div class="scroll-x">
      <table>
        <tr><th>Nama</th><th>Kat</th><th>Harga NX</th><th>Profit/Hr</th><th>Dur</th><th>Status</th><th>Aksi</th></tr>
        <?php foreach($products as $p):
          $roi = $p['duration_days']>0 ? round(($p['profit_per_day']*$p['duration_days']/$p['price_nx'])*100,1) : 0;
        ?>
        <tr>
          <td><?= e($p['name']) ?></td>
          <td><span class="badge b-info"><?= $p['category'] ?></span></td>
          <td><?= $p['price_nx'] ?></td>
          <td><?= $p['profit_per_day'] ?></td>
          <td><?= $p['duration_days'] ?>h</td>
          <td><span class="badge <?= $p['status']?'b-ok':'b-err' ?>"><?= $p['status']?'Aktif':'Off' ?></span></td>
          <td>
            <a href="?edit=<?= $p['id'] ?>" class="btn secondary small"><i class="fa-solid fa-pen"></i></a>
            <form method="POST" style="display:inline" onsubmit="return confirm('Nonaktifkan produk ini?')">
              <?= csrf_field() ?>
              <input type="hidden" name="action" value="delete">
              <input type="hidden" name="id" value="<?= $p['id'] ?>">
              <button class="btn danger small"><i class="fa-solid fa-ban"></i></button>
            </form>
          </td>
        </tr>
        <?php endforeach; ?>
      </table>
    </div>
  </div>
</div>

<script>
function calcROI(){
  var price=parseFloat(document.querySelector('[name=price_nx]').value)||0;
  var profit=parseFloat(document.querySelector('[name=profit_per_day]').value)||0;
  var dur=parseInt(document.querySelector('[name=duration_days]').value)||0;
  var roi = price>0 ? ((profit*dur/price)*100).toFixed(1)+'%' : '—';
  var tp = (profit*dur).toFixed(4)+' NX';
  document.getElementById('roiVal').textContent=roi;
  document.getElementById('totalProfit').textContent=tp;
}
calcROI();
</script>
<?php admin_wrap_end(); admin_render_scripts(); ?>
