<?php
declare(strict_types=1);

/* ---------- Session ---------- */
session_set_cookie_params([
    'lifetime' => 0,
    'path'     => '/',
    'httponly' => true,
    'samesite' => 'Lax',
    'secure'   => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
]);
session_start();

/* ---------- 目前登入的使用者（停用帳號會被登出） ---------- */
$CURRENT_USER = null;
if (!empty($_SESSION['user_id'])) {
    $CURRENT_USER = db_row(
        'SELECT id, username, email, nickname, role, status FROM users WHERE id = ?',
        [(int) $_SESSION['user_id']]
    );
    if (!$CURRENT_USER || $CURRENT_USER['status'] !== 'active') {
        $CURRENT_USER = null;
        unset($_SESSION['user_id']);
    } else {
        $CURRENT_USER['id'] = (int) $CURRENT_USER['id'];
    }
}

/* ---------- 訪客識別碼（HttpOnly Cookie，效期 1 年） ---------- */
function voter_token(): string
{
    static $token = null;
    if ($token !== null) {
        return $token;
    }
    $cookie = (string) ($_COOKIE[VOTER_COOKIE] ?? '');
    if (preg_match('/^[a-f0-9]{64}$/', $cookie)) {
        return $token = $cookie;
    }
    $token = bin2hex(random_bytes(32));
    setcookie(VOTER_COOKIE, $token, [
        'expires'  => time() + VOTER_COOKIE_DAYS * 86400,
        'path'     => '/',
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    $_COOKIE[VOTER_COOKIE] = $token;
    return $token;
}

/** IP 雜湊：sha256(IP + APP_SALT) */
function ip_hash(): string
{
    return hash('sha256', ($_SERVER['REMOTE_ADDR'] ?? '0.0.0.0') . APP_SALT);
}

/* ---------- 導向與訊息 ---------- */
function redirect(string $location): never
{
    header('Location: ' . $location);
    exit;
}

/** 設定下一頁要顯示的訊息（PRG 模式用） */
function flash(string $type, string $msg): void
{
    $_SESSION['flash'] = ['type' => $type, 'msg' => $msg];
}

function flash_pull(): array
{
    $f = $_SESSION['flash'] ?? [];
    unset($_SESSION['flash']);
    return $f;
}

/** 只允許站內相對路徑，避免 Open Redirect */
function safe_redirect_path(string $path): string
{
    $path = trim($path);
    if ($path === '' || !preg_match('#^[A-Za-z0-9_\-./]+\.php(\?[^\s]*)?$#', $path)
        || str_starts_with($path, '/') || str_contains($path, '..') || str_contains($path, '//')) {
        return '';
    }
    return $path;
}

/* ---------- 權限 ---------- */

/** 未登入時導向登入頁；$returnPath 為相對於 public/ 的路徑 */
function require_login(string $returnPath): void
{
    if (!$GLOBALS['CURRENT_USER']) {
        redirect(url('login.php?redirect=' . urlencode($returnPath)));
    }
}

/** 後台頁面：未登入導向登入；非管理員顯示權限不足 */
function require_admin(string $returnPath): void
{
    require_login($returnPath);
    if ($GLOBALS['CURRENT_USER']['role'] !== 'admin') {
        http_response_code(403);
        // admin_header.php 會顯示「權限不足」並結束
        $CURRENT_USER = $GLOBALS['CURRENT_USER'];
        $pageTitle = '權限不足';
        require __DIR__ . '/views/admin_header.php';
        exit;
    }
}

/* ---------- 登入 / 登出 ---------- */

/** 嘗試登入，成功回傳 null，失敗回傳錯誤訊息 */
function attempt_login(string $account, string $password): ?string
{
    $user = db_row(
        'SELECT id, password_hash, status, failed_login_count, locked_until,
                (locked_until IS NOT NULL AND locked_until > NOW()) AS is_locked
         FROM users WHERE username = ? OR email = ? LIMIT 1',
        [$account, $account]
    );
    if (!$user) {
        return '帳號或密碼錯誤。';
    }
    if ($user['is_locked']) {
        $mins = max(1, (int) ceil((strtotime($user['locked_until']) - time()) / 60));
        return "登入失敗次數過多，帳號暫時鎖定，請於 {$mins} 分鐘後再試。";
    }
    if (!password_verify($password, $user['password_hash'])) {
        $fails = (int) $user['failed_login_count'] + 1;
        if ($fails >= LOGIN_MAX_FAILS) {
            db_query(
                'UPDATE users SET failed_login_count = 0, locked_until = NOW() + INTERVAL ? MINUTE WHERE id = ?',
                [LOGIN_LOCK_MINUTES, $user['id']]
            );
            return '連續登入失敗 ' . LOGIN_MAX_FAILS . ' 次，帳號已鎖定 ' . LOGIN_LOCK_MINUTES . ' 分鐘。';
        }
        db_query('UPDATE users SET failed_login_count = ? WHERE id = ?', [$fails, $user['id']]);
        return '帳號或密碼錯誤。';
    }
    if ($user['status'] !== 'active') {
        return '此帳號已被停用，如有疑問請聯絡管理員。';
    }

    db_query(
        'UPDATE users SET failed_login_count = 0, locked_until = NULL, last_login_at = NOW() WHERE id = ?',
        [$user['id']]
    );
    login_user((int) $user['id']);
    return null;
}

function login_user(int $userId): void
{
    session_regenerate_id(true);
    $_SESSION['user_id'] = $userId;
}

function logout_user(): void
{
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $p = session_get_cookie_params();
        setcookie(session_name(), '', time() - 3600, $p['path'], $p['domain'], $p['secure'], $p['httponly']);
    }
    session_destroy();
}

/** 密碼規則：至少 8 碼，且同時包含英文與數字 */
function password_ok(string $password): bool
{
    return strlen($password) >= 8 && preg_match('/[A-Za-z]/', $password) && preg_match('/\d/', $password);
}
