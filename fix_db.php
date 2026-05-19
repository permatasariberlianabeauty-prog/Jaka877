<?php
/**
 * NOXARA fix_db.php
 * Jalankan sekali untuk setup database.
 * HAPUS file ini setelah selesai!
 */
require_once __DIR__ . '/config/config.php';
$pdo = db();
$log = [];
function run($sql) {
    global $pdo, $log;
    try { $pdo->exec($sql); $log[] = '<span style="color:green">OK</span> ' . substr($sql,0,80); }
    catch(Throwable $e) { $log[] = '<span style="color:red">ERR</span> ' . $e->getMessage(); }
}
function col_exists($table,$col){
    global $pdo;
    $st=$pdo->prepare("SELECT COUNT(*) FROM information_schema.columns WHERE table_schema=DATABASE() AND table_name=? AND column_name=?");
    $st->execute([$table,$col]); return (bool)$st->fetchColumn();
}
function add_col($table,$col,$def){
    if(!col_exists($table,$col)) run("ALTER TABLE `$table` ADD COLUMN `$col` $def");
}

// ===== TABLES =====
run("CREATE TABLE IF NOT EXISTS `settings` (
  `setting_key` varchar(100) PRIMARY KEY,
  `setting_value` text,
  `updated_at` timestamp DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

run("CREATE TABLE IF NOT EXISTS `vip_levels` (
  `level` tinyint(1) PRIMARY KEY,
  `name` varchar(50),
  `min_total_deposit` decimal(15,2) DEFAULT 0,
  `min_withdraw` decimal(15,2) DEFAULT 100000,
  `fee_pct` decimal(5,2) DEFAULT 10,
  `bonus_nx` decimal(10,4) DEFAULT 0,
  `status` tinyint(1) DEFAULT 1,
  `created_at` timestamp DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

run("CREATE TABLE IF NOT EXISTS `users` (
  `id` int AUTO_INCREMENT PRIMARY KEY,
  `username` varchar(50) UNIQUE,
  `email` varchar(120) UNIQUE,
  `wa` varchar(20),
  `password` varchar(255),
  `pin` varchar(255),
  `vip_level` tinyint(1) DEFAULT 0,
  `status` enum('aktif','blokir') DEFAULT 'aktif',
  `saldo_rupiah` decimal(15,2) DEFAULT 0,
  `saldo_nx` decimal(15,4) DEFAULT 0,
  `saldo_gratis` decimal(15,4) DEFAULT 2,
  `saldo_gratis_exp` datetime DEFAULT NULL,
  `total_deposit` decimal(15,2) DEFAULT 0,
  `referral_code` varchar(20) UNIQUE,
  `upline_id` int DEFAULT NULL,
  `upline_l2_id` int DEFAULT NULL,
  `upline_l3_id` int DEFAULT NULL,
  `welcome_shown` tinyint(1) DEFAULT 0,
  `last_daily_bonus` date DEFAULT NULL,
  `created_at` timestamp DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

run("CREATE TABLE IF NOT EXISTS `user_banks` (
  `id` int AUTO_INCREMENT PRIMARY KEY,
  `user_id` int NOT NULL,
  `bank_name` varchar(50),
  `account_name` varchar(100),
  `account_number` varchar(30),
  `created_at` timestamp DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY(user_id) REFERENCES users(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

run("CREATE TABLE IF NOT EXISTS `deposits` (
  `id` int AUTO_INCREMENT PRIMARY KEY,
  `user_id` int NOT NULL,
  `amount` decimal(15,2),
  `fee` decimal(15,2) DEFAULT 0,
  `total` decimal(15,2),
  `method` varchar(30) DEFAULT 'QRIS',
  `cashify_txid` varchar(100),
  `voucher_code` varchar(50),
  `voucher_disc` decimal(15,2) DEFAULT 0,
  `status` enum('pending','sukses','batal') DEFAULT 'pending',
  `admin_note` text,
  `credited` tinyint(1) DEFAULT 0,
  `created_at` timestamp DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  FOREIGN KEY(user_id) REFERENCES users(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

run("CREATE TABLE IF NOT EXISTS `withdrawals` (
  `id` int AUTO_INCREMENT PRIMARY KEY,
  `user_id` int NOT NULL,
  `amount` decimal(15,2),
  `fee_pct` decimal(5,2),
  `fee_amount` decimal(15,2),
  `received` decimal(15,2),
  `bank_id` int,
  `pin_ok` tinyint(1) DEFAULT 0,
  `status` enum('pending','sukses','ditolak') DEFAULT 'pending',
  `admin_note` text,
  `proof` varchar(255),
  `created_at` timestamp DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  FOREIGN KEY(user_id) REFERENCES users(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

run("CREATE TABLE IF NOT EXISTS `wallet_ledger` (
  `id` bigint AUTO_INCREMENT PRIMARY KEY,
  `user_id` int NOT NULL,
  `type` varchar(50),
  `currency` varchar(15),
  `amount` decimal(15,4),
  `balance_before` decimal(15,4),
  `balance_after` decimal(15,4),
  `ref_id` int DEFAULT NULL,
  `description` varchar(255),
  `created_at` timestamp DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY(user_id) REFERENCES users(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

run("CREATE TABLE IF NOT EXISTS `machines` (
  `id` int AUTO_INCREMENT PRIMARY KEY,
  `name` varchar(100),
  `category` enum('Basic','Pro','Hard') DEFAULT 'Basic',
  `price_nx` decimal(10,4),
  `profit_per_day` decimal(10,4),
  `duration_days` int,
  `status` tinyint(1) DEFAULT 1,
  `created_at` timestamp DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

run("CREATE TABLE IF NOT EXISTS `user_machines` (
  `id` int AUTO_INCREMENT PRIMARY KEY,
  `user_id` int NOT NULL,
  `machine_id` int NOT NULL,
  `price_paid` decimal(10,4),
  `start_date` date,
  `end_date` date,
  `status` enum('aktif','selesai','dibeli') DEFAULT 'aktif',
  `sessions_today` tinyint DEFAULT 0,
  `last_session_date` date,
  `last_session_start` datetime DEFAULT NULL,
  `session_step` tinyint DEFAULT 0,
  `created_at` timestamp DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY(user_id) REFERENCES users(id),
  FOREIGN KEY(machine_id) REFERENCES machines(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

run("CREATE TABLE IF NOT EXISTS `mining_claims` (
  `id` bigint AUTO_INCREMENT PRIMARY KEY,
  `user_id` int,
  `user_machine_id` int,
  `session_no` tinyint,
  `profit` decimal(10,4),
  `claimed_at` timestamp DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uniq_session(user_machine_id, session_no, claimed_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

run("CREATE TABLE IF NOT EXISTS `vouchers` (
  `id` int AUTO_INCREMENT PRIMARY KEY,
  `code` varchar(30) UNIQUE,
  `type` enum('bonus_nx','disc_deposit','disc_product','disc_trans') DEFAULT 'bonus_nx',
  `value` decimal(10,4),
  `min_vip` tinyint DEFAULT 0,
  `max_claims` int DEFAULT 1,
  `max_per_user` int DEFAULT 1,
  `expires_at` datetime DEFAULT NULL,
  `status` tinyint DEFAULT 1,
  `created_at` timestamp DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

run("CREATE TABLE IF NOT EXISTS `voucher_claims` (
  `id` int AUTO_INCREMENT PRIMARY KEY,
  `voucher_id` int,
  `user_id` int,
  `deposit_id` int DEFAULT NULL,
  `claimed_at` timestamp DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY(voucher_id) REFERENCES vouchers(id),
  FOREIGN KEY(user_id) REFERENCES users(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

run("CREATE TABLE IF NOT EXISTS `chat_messages` (
  `id` bigint AUTO_INCREMENT PRIMARY KEY,
  `user_id` int NOT NULL,
  `sender` enum('user','admin') DEFAULT 'user',
  `message` text,
  `file_path` varchar(255),
  `is_read` tinyint DEFAULT 0,
  `created_at` timestamp DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY(user_id) REFERENCES users(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

run("CREATE TABLE IF NOT EXISTS `notifications` (
  `id` int AUTO_INCREMENT PRIMARY KEY,
  `user_id` int DEFAULT NULL,
  `title` varchar(100),
  `body` text,
  `is_read` tinyint DEFAULT 0,
  `created_at` timestamp DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

run("CREATE TABLE IF NOT EXISTS `admin_logs` (
  `id` bigint AUTO_INCREMENT PRIMARY KEY,
  `admin_id` int DEFAULT NULL,
  `action` varchar(100),
  `details` text,
  `ip` varchar(45),
  `created_at` timestamp DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

run("CREATE TABLE IF NOT EXISTS `login_attempts` (
  `id` bigint AUTO_INCREMENT PRIMARY KEY,
  `ip` varchar(45),
  `username` varchar(100),
  `success` tinyint DEFAULT 0,
  `attempted_at` timestamp DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

run("CREATE TABLE IF NOT EXISTS `referral_rebates` (
  `id` bigint AUTO_INCREMENT PRIMARY KEY,
  `user_id` int,
  `from_user_id` int,
  `level` tinyint,
  `type` varchar(20),
  `amount` decimal(15,2),
  `ref_id` int,
  `created_at` timestamp DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

run("CREATE TABLE IF NOT EXISTS `admins` (
  `id` int AUTO_INCREMENT PRIMARY KEY,
  `username` varchar(50) UNIQUE,
  `password` varchar(255),
  `created_at` timestamp DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

// ===== ALTER add missing cols =====
add_col('mining_claims','date_claim','date DEFAULT NULL');
add_col('user_machines','total_profit_earned','decimal(10,4) DEFAULT 0');

// ===== DEFAULT SETTINGS =====
$defaults = [
  'site_name'      => 'NOXARA',
  'nx_rate'        => '6000',
  'min_deposit'    => '10000',
  'apk_link'       => '/uploads/apk/Noxara.apk',
  'wa_admin'       => '628123456789',
  'wa_group'       => 'https://chat.whatsapp.com/XXXXX',
  'maintenance'    => '0',
  'announcement'   => 'Selamat datang di NOXARA! Platform terpercaya untuk investasi digital Anda.',
  'popup_on'       => '1',
  'popup_title'    => 'Selamat Datang di NOXARA! 🎉',
  'popup_body'     => 'Platform investasi digital terpercaya. Penarikan cepat & aman. Bergabunglah dengan komunitas kami!',
  'popup_freq'     => 'once_login',
  'popup_img'      => '',
  'cashify_license'=> '',
  'cashify_qris_id'=> '',
  'info_content'   => '<h3>Informasi NOXARA</h3><p>Selamat datang. Ikuti panduan dan ketentuan platform.</p>',
  'daily_bonus_on' => '1',
  'daily_bonus_nx' => '0.05',
];
$ins = $pdo->prepare('INSERT IGNORE INTO settings(setting_key,setting_value) VALUES(?,?)');
foreach ($defaults as $k=>$v) { $ins->execute([$k,$v]); $log[] = "Setting default: $k"; }

// ===== DEFAULT VIP =====
$pdo->exec("INSERT IGNORE INTO vip_levels(level,name,min_total_deposit,min_withdraw,fee_pct,bonus_nx) VALUES
  (0,'VIP 0',0,100000,10,0),
  (1,'VIP 1',30000,30000,5,0),
  (2,'VIP 2',1000000,0,0,0)");
$log[] = 'VIP defaults inserted';

// ===== DEFAULT ADMIN =====
$st = $pdo->query("SELECT COUNT(*) c FROM admins"); $n = $st->fetch()['c'];
if ($n == 0) {
    $hash = password_hash('Admin@123', PASSWORD_DEFAULT);
    $pdo->prepare("INSERT INTO admins(username,password) VALUES('admin',?)")->execute([$hash]);
    $log[] = '<b>Admin default: username=admin password=Admin@123 — SEGERA GANTI!</b>';
}

// ===== DEFAULT PRODUCTS =====
$st = $pdo->query("SELECT COUNT(*) c FROM machines"); $n = $st->fetch()['c'];
if ($n == 0) {
    $pdo->exec("INSERT INTO machines(name,category,price_nx,profit_per_day,duration_days) VALUES
      ('Starter Pack','Basic',5,0.15,30),
      ('Silver Pack','Basic',10,0.35,30),
      ('Gold Pack','Pro',25,1.0,30),
      ('Diamond Pack','Pro',50,2.2,30),
      ('Platinum Pack','Hard',100,5.0,30),
      ('Elite Pack','Hard',200,11.0,30)");
    $log[] = 'Default products inserted';
}

// ===== SAMPLE VOUCHER =====
$pdo->exec("INSERT IGNORE INTO vouchers(code,type,value,min_vip,max_claims,max_per_user,status) VALUES
  ('WELCOME2NX','bonus_nx',2,0,100,1,1),
  ('DEPOSIT10','disc_deposit',10,0,50,1,1)");
$log[] = 'Sample vouchers inserted';

?><!DOCTYPE html>
<html lang="id">
<head><meta charset="UTF-8"><title>fix_db NOXARA</title>
<style>body{font-family:monospace;padding:20px;background:#f0f8ff}
.ok{color:green}.err{color:red}pre{background:#fff;padding:16px;border-radius:8px;line-height:1.6}
.done{background:#22c55e;color:#fff;padding:16px 24px;border-radius:12px;font-size:20px;font-weight:800;margin-top:20px}
</style></head><body>
<h2>NOXARA — fix_db.php</h2>
<pre><?php foreach($log as $l) echo $l . "\n"; ?></pre>
<div class="done">✅ SELESAI — Hapus file fix_db.php sekarang!</div>
<p style="color:red;font-weight:bold">⚠️ PENTING: Hapus file ini segera setelah setup selesai!</p>
</body></html>
