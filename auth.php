<?php
require_once __DIR__ . '/config.php';

const SESSION_DAYS = 30; // tetap login di HP selama 30 hari

function is_https(): bool {
    return (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');
}

function start_session(): void {
    if (session_status() === PHP_SESSION_ACTIVE) return;
    $life = SESSION_DAYS * 86400;
    ini_set('session.gc_maxlifetime', (string)$life);
    ini_set('session.use_strict_mode', '1');
    ini_set('session.use_only_cookies', '1');
    session_set_cookie_params([
        'lifetime' => $life,
        'path'     => '/',
        'secure'   => is_https(),
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_name('bosledger');
    session_start();
}

function is_logged_in(): bool {
    start_session();
    return !empty($_SESSION['auth']) && $_SESSION['auth'] === true;
}

/** Untuk halaman: belum login -> arahkan ke login.php */
function require_login_page(): void {
    if (!is_logged_in()) { header('Location: login.php'); exit; }
}

/** Untuk API: belum login -> 401 JSON */
function require_login_api(): void {
    if (!is_logged_in()) {
        http_response_code(401);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(['error' => 'Sesi habis, silakan login lagi', 'login' => true]);
        exit;
    }
}

/** Password aktif: hash dari database (jika pernah diganti di aplikasi), kalau tidak pakai config.php */
function stored_password(): string {
    try {
        $st = db()->prepare('SELECT v FROM settings WHERE k = ?');
        $st->execute(['admin_pass_hash']);
        $v = $st->fetchColumn();
        if (is_string($v) && $v !== '') return $v;
    } catch (Throwable $e) { /* tabel belum ada / DB bermasalah -> pakai config.php */ }
    return ADMIN_PASS;
}

function check_password(string $input): bool {
    $stored = stored_password();
    if (strncmp($stored, '$2y$', 4) === 0 || strncmp($stored, '$argon', 6) === 0) {
        return password_verify($input, $stored);
    }
    return hash_equals($stored, $input);
}

/* ---- pembatasan percobaan login (anti tebak password) ---- */
const MAX_FAIL = 5;       // gagal berturut-turut
const LOCK_SECONDS = 300; // dikunci 5 menit

function attempt_file(): string {
    $ip = $_SERVER['REMOTE_ADDR'] ?? 'x';
    return sys_get_temp_dir() . '/bos_login_' . sha1($ip . __DIR__) . '.json';
}
function attempt_read(): array {
    $f = attempt_file();
    $d = is_file($f) ? json_decode((string)@file_get_contents($f), true) : null;
    return is_array($d) ? $d + ['n' => 0, 'until' => 0] : ['n' => 0, 'until' => 0];
}
function attempt_write(array $d): void { @file_put_contents(attempt_file(), json_encode($d), LOCK_EX); }
function lock_remaining(): int { $d = attempt_read(); return max(0, (int)$d['until'] - time()); }
function register_fail(): void {
    $d = attempt_read();
    $d['n']++;
    if ($d['n'] >= MAX_FAIL) { $d['until'] = time() + LOCK_SECONDS; $d['n'] = 0; }
    attempt_write($d);
}
function clear_fail(): void { @unlink(attempt_file()); }
