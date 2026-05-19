<?php
/**
 * NOXARA cron_system.php
 * Jalankan tiap 1 menit:
 * * * * * php /path/to/cron_system.php >> /tmp/noxara_cron.log 2>&1
 */
define('CRON_RUN', true);
require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/includes/functions.php';

$pdo = db();
echo date('Y-m-d H:i:s') . " CRON start\n";

// ===== 1. Cek deposit Cashify =====
$license = setting('cashify_license','');
$qris_id  = setting('cashify_qris_id','');
if ($license && $qris_id) {
    $pendings = $pdo->query("SELECT * FROM deposits WHERE status='pending' AND cashify_txid IS NOT NULL AND cashify_txid!='' AND credited=0 AND created_at > DATE_SUB(NOW(), INTERVAL 24 HOUR)")->fetchAll();
    foreach ($pendings as $dep) {
        try {
            $url = "https://api.cashify.id/v1/payment/check?transaction_id=" . urlencode($dep['cashify_txid']);
            $ctx = stream_context_create(['http'=>['header'=>"Authorization: Bearer $license\r\n",'timeout'=>10]]);
            $res = @file_get_contents($url, false, $ctx);
            if (!$res) continue;
            $data = json_decode($res, true);
            if (isset($data['status']) && strtolower($data['status']) === 'paid' && !$dep['credited']) {
                $pdo->beginTransaction();
                // Lock
                $chk = $pdo->prepare("SELECT credited FROM deposits WHERE id=? FOR UPDATE");
                $chk->execute([$dep['id']]);
                $row = $chk->fetch();
                if ($row && !$row['credited']) {
                    $pdo->prepare("UPDATE deposits SET status='sukses',credited=1,updated_at=NOW() WHERE id=?")->execute([$dep['id']]);
                    wallet_apply($pdo, $dep['user_id'], 'IDR', $dep['amount'], 'deposit', 'Deposit sukses #'.$dep['id'], $dep['id']);
                    // update total_deposit
                    $pdo->prepare("UPDATE users SET total_deposit=total_deposit+? WHERE id=?")->execute([$dep['amount'], $dep['user_id']]);
                    $pdo->commit();
                    vip_recompute($dep['user_id']);
                    referral_pay_rebate($dep['user_id'], 'deposit', $dep['amount']);
                    echo "Deposit #{$dep['id']} sukses\n";
                } else { $pdo->rollBack(); }
            }
        } catch (Throwable $e) { if ($pdo->inTransaction()) $pdo->rollBack(); error_log('cron deposit: '.$e->getMessage()); }
    }
}

// ===== 2. Auto update VIP =====
$users = $pdo->query("SELECT id FROM users")->fetchAll();
foreach ($users as $u) { vip_recompute($u['id']); }
echo "VIP recomputed\n";

// ===== 3. Expire saldo gratis =====
$pdo->exec("UPDATE users SET saldo_gratis=0 WHERE saldo_gratis>0 AND saldo_gratis_exp IS NOT NULL AND saldo_gratis_exp < NOW()");
echo "Saldo gratis expired\n";

// ===== 4. Reset mining harian jam 00:01 WIB =====
$now = new DateTime('now', new DateTimeZone('Asia/Jakarta'));
$hour = (int)$now->format('H'); $min = (int)$now->format('i');
if ($hour === 0 && $min <= 2) {
    $pdo->exec("UPDATE user_machines SET sessions_today=0, session_step=0, last_session_start=NULL WHERE last_session_date < CURDATE()");
    echo "Mining reset\n";
}

// ===== 5. Expire deposit pending >2 jam =====
$pdo->exec("UPDATE deposits SET status='batal' WHERE status='pending' AND created_at < DATE_SUB(NOW(), INTERVAL 2 HOUR)");
echo "Deposit expired\n";

// ===== 6. Bersihkan login attempts lama =====
$pdo->exec("DELETE FROM login_attempts WHERE attempted_at < DATE_SUB(NOW(), INTERVAL 1 DAY)");

echo date('Y-m-d H:i:s') . " CRON done\n";
