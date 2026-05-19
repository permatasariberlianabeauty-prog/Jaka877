<?php
/**
 * NOXARA - Konfigurasi inti aplikasi
 * --------------------------------------------------------
 * Edit nilai DB di bawah ini sesuai server kamu.
 * JANGAN commit kredensial DB asli ke repo public.
 */

// ====== ENV / DB ======
define('DB_HOST', getenv('NOXARA_DB_HOST') ?: 'localhost');
define('DB_NAME', getenv('NOXARA_DB_NAME') ?: 'noxara');
define('DB_USER', getenv('NOXARA_DB_USER') ?: 'root');
define('DB_PASS', getenv('NOXARA_DB_PASS') ?: '');

// ====== App ======
define('APP_NAME', 'NOXARA');
define('APP_TZ', 'Asia/Jakarta');
date_default_timezone_set(APP_TZ);

// ====== Session ======
if (session_status() === PHP_SESSION_NONE) {
    ini_set('session.cookie_httponly', '1');
    ini_set('session.use_strict_mode', '1');
    ini_set('session.cookie_samesite', 'Lax');
    if (!empty($_SERVER['HTTPS'])) {
        ini_set('session.cookie_secure', '1');
    }
    session_name('NOXARA_SID');
    session_start();
}

// Idle timeout (30 menit)
$idle = 1800;
if (!empty($_SESSION['LAST_ACT']) && (time() - $_SESSION['LAST_ACT']) > $idle) {
    $_SESSION = [];
    session_destroy();
    session_start();
}
$_SESSION['LAST_ACT'] = time();

// ====== DB Connection (PDO) ======
function db() {
    static $pdo = null;
    if ($pdo === null) {
        try {
            $dsn = 'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=utf8mb4';
            $pdo = new PDO($dsn, DB_USER, DB_PASS, [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES   => false,
            ]);
        } catch (PDOException $e) {
            // Jangan tampilkan detail DB ke user
            error_log('DB Error: ' . $e->getMessage());
            http_response_code(500);
            die('<div style="font-family:sans-serif;padding:24px">Layanan sedang tidak tersedia. Silakan coba lagi nanti.</div>');
        }
    }
    return $pdo;
}
