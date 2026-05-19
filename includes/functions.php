<?php
require_once __DIR__ . '/../config/config.php';

/* =========================================================
 *  HELPERS
 * ========================================================= */

function e($v) { return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8'); }

function rupiah($n) { return 'Rp' . number_format((float)$n, 0, ',', '.'); }

function nx_fmt($n) { return number_format((float)$n, 4, ',', '.') . ' NX'; }

function redirect($path) { header('Location: ' . $path); exit; }

function setting($key, $default = null) {
    static $cache = [];
    if (array_key_exists($key, $cache)) return $cache[$key];
    try {
        $st = db()->prepare('SELECT setting_value FROM settings WHERE setting_key=?');
        $st->execute([$key]);
        $row = $st->fetch();
        $cache[$key] = $row ? $row['setting_value'] : $default;
    } catch (Throwable $e) {
        $cache[$key] = $default;
    }
    return $cache[$key];
}

function set_setting($key, $val) {
    $st = db()->prepare('INSERT INTO settings(setting_key,setting_value) VALUES(?,?)
                         ON DUPLICATE KEY UPDATE setting_value=VALUES(setting_value)');
    $st->execute([$key, $val]);
}

/* =========================================================
 *  CSRF
 * ========================================================= */
function csrf_token() {
    if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(32));
    return $_SESSION['csrf'];
}
function csrf_field() {
    return '<input type="hidden" name="csrf" value="' . e(csrf_token()) . '">';
}
function csrf_check() {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') return true;
    $t = $_POST['csrf'] ?? '';
    if (!$t || !hash_equals($_SESSION['csrf'] ?? '', $t)) {
        http_response_code(400);
        die('CSRF token tidak valid.');
    }
    return true;
}

/* =========================================================
 *  CAPTCHA Sederhana (matematika)
 * ========================================================= */
function captcha_new() {
    $a = random_int(1, 9); $b = random_int(1, 9);
    $_SESSION['cap_a'] = $a; $_SESSION['cap_b'] = $b;
    return ['a' => $a, 'b' => $b];
}
function captcha_check($answer) {
    $ok = isset($_SESSION['cap_a'], $_SESSION['cap_b']) &&
          (int)$answer === ($_SESSION['cap_a'] + $_SESSION['cap_b']);
    unset($_SESSION['cap_a'], $_SESSION['cap_b']);
    return $ok;
}

/* =========================================================
 *  AUTH
 * ========================================================= */
function user_id() { return $_SESSION['uid'] ?? null; }
function admin_id() { return $_SESSION['aid'] ?? null; }

function require_login() {
    if (!user_id()) redirect('/login.php');
}
function require_admin() {
    if (!admin_id()) redirect('/nx_vault_admin_99/index.php');
}
function current_user() {
    static $u = null;
    if ($u !== null) return $u;
    if (!user_id()) return null;
    $st = db()->prepare('SELECT * FROM users WHERE id=?');
    $st->execute([user_id()]);
    $u = $st->fetch();
    return $u;
}

/* =========================================================
 *  RATE LIMIT (login attempts)
 * ========================================================= */
function login_attempts_count($ip, $minutes = 15) {
    $st = db()->prepare("SELECT COUNT(*) c FROM login_attempts WHERE ip=? AND success=0
                         AND attempted_at > DATE_SUB(NOW(), INTERVAL $minutes MINUTE)");
    $st->execute([$ip]);
    return (int)$st->fetch()['c'];
}
function login_attempts_log($ip, $username, $success) {
    $st = db()->prepare('INSERT INTO login_attempts(ip,username,success) VALUES(?,?,?)');
    $st->execute([$ip, $username, $success ? 1 : 0]);
}

/* =========================================================
 *  WALLET LEDGER (anti double + atomic)
 *  currency: IDR, NX, NX_GRATIS
 * ========================================================= */
function wallet_balance($user_id, $currency) {
    $col = $currency === 'IDR' ? 'saldo_rupiah' :
           ($currency === 'NX' ? 'saldo_nx' : 'saldo_gratis');
    $st = db()->prepare("SELECT $col FROM users WHERE id=?");
    $st->execute([$user_id]);
    return (float)$st->fetch()[$col];
}

/**
 * Update saldo dengan locking dan ledger. Return id ledger atau false.
 * $amount boleh negatif untuk pengurangan.
 */
function wallet_apply(PDO $pdo, $user_id, $currency, $amount, $type, $desc, $ref_id = null) {
    $col = $currency === 'IDR' ? 'saldo_rupiah' :
           ($currency === 'NX' ? 'saldo_nx' : 'saldo_gratis');

    $st = $pdo->prepare("SELECT id, $col AS bal FROM users WHERE id=? FOR UPDATE");
    $st->execute([$user_id]);
    $row = $st->fetch();
    if (!$row) throw new Exception('User tidak ditemukan');
    $before = (float)$row['bal'];
    $after  = $before + (float)$amount;
    if ($after < 0) throw new Exception('Saldo tidak cukup');

    $up = $pdo->prepare("UPDATE users SET $col=? WHERE id=?");
    $up->execute([$after, $user_id]);

    $ins = $pdo->prepare('INSERT INTO wallet_ledger(user_id,type,currency,amount,balance_before,balance_after,ref_id,description)
                          VALUES(?,?,?,?,?,?,?,?)');
    $ins->execute([$user_id, $type, $currency, $amount, $before, $after, $ref_id, $desc]);
    return (int)$pdo->lastInsertId();
}

/* =========================================================
 *  VIP
 * ========================================================= */
function vip_get($level) {
    $st = db()->prepare('SELECT * FROM vip_levels WHERE level=?');
    $st->execute([$level]);
    return $st->fetch();
}
function vip_recompute($user_id) {
    $st = db()->prepare('SELECT total_deposit FROM users WHERE id=?');
    $st->execute([$user_id]);
    $u = $st->fetch();
    if (!$u) return;
    $st = db()->prepare('SELECT * FROM vip_levels WHERE status=1 AND min_total_deposit<=? ORDER BY level DESC LIMIT 1');
    $st->execute([$u['total_deposit']]);
    $vip = $st->fetch();
    if ($vip) {
        $up = db()->prepare('UPDATE users SET vip_level=? WHERE id=?');
        $up->execute([$vip['level'], $user_id]);
    }
}

/* =========================================================
 *  REFERRAL
 * ========================================================= */
function referral_generate_code() {
    do {
        $code = 'NX' . strtoupper(bin2hex(random_bytes(3)));
        $st = db()->prepare('SELECT 1 FROM users WHERE referral_code=?');
        $st->execute([$code]);
    } while ($st->fetch());
    return $code;
}

function referral_pay_rebate($from_user_id, $type, $base_amount) {
    // type: 'deposit' or 'transaction'
    $rates = $type === 'deposit'
        ? [1 => 0.10, 2 => 0.05, 3 => 0.02]
        : [1 => 0.10, 2 => 0.04, 3 => 0.01];

    $st = db()->prepare('SELECT upline_id, upline_l2_id, upline_l3_id FROM users WHERE id=?');
    $st->execute([$from_user_id]);
    $u = $st->fetch();
    if (!$u) return;

    $uplines = [1 => $u['upline_id'], 2 => $u['upline_l2_id'], 3 => $u['upline_l3_id']];
    foreach ($uplines as $lvl => $uid) {
        if (!$uid) continue;
        $bonus = round($base_amount * $rates[$lvl], 2);
        if ($bonus <= 0) continue;
        $pdo = db();
        $pdo->beginTransaction();
        try {
            wallet_apply($pdo, $uid, 'IDR', $bonus, 'referral', "Rabat L$lvl dari user #$from_user_id ($type)", $from_user_id);
            $pdo->prepare('INSERT INTO referral_rebates(user_id,from_user_id,level,type,amount,ref_id) VALUES(?,?,?,?,?,?)')
                ->execute([$uid, $from_user_id, $lvl, $type, $bonus, $from_user_id]);
            $pdo->commit();
        } catch (Throwable $e) {
            $pdo->rollBack();
            error_log('rebate err: ' . $e->getMessage());
        }
    }
}

/* =========================================================
 *  ADMIN LOG
 * ========================================================= */
function admin_log($action, $details = '') {
    $st = db()->prepare('INSERT INTO admin_logs(admin_id,action,details,ip) VALUES(?,?,?,?)');
    $st->execute([admin_id(), $action, $details, $_SERVER['REMOTE_ADDR'] ?? '']);
}

/* =========================================================
 *  FLASH MESSAGES
 * ========================================================= */
function flash_set($type, $msg) { $_SESSION['flash'][] = ['type' => $type, 'msg' => $msg]; }
function flash_render() {
    if (empty($_SESSION['flash'])) return '';
    $h = '';
    foreach ($_SESSION['flash'] as $f) {
        $cls = $f['type'] === 'error' ? 'flash-err' : ($f['type'] === 'success' ? 'flash-ok' : 'flash-info');
        $h .= '<div class="flash ' . $cls . '">' . e($f['msg']) . '</div>';
    }
    $_SESSION['flash'] = [];
    return $h;
}

/* =========================================================
 *  UTIL
 * ========================================================= */
function nx_rate() { return (float)setting('nx_rate', 6000); }
function active_user_count_today() {
    $st = db()->query("SELECT COUNT(DISTINCT user_id) c FROM wallet_ledger WHERE DATE(created_at)=CURDATE()");
    return (int)$st->fetch()['c'];
}
