<?php
declare(strict_types=1);

/** 取得目前 Session 的 CSRF Token */
function csrf_token(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

/** 驗證表單送來的 CSRF Token */
function csrf_valid(): bool
{
    $sent = (string) ($_POST['csrf_token'] ?? '');
    return $sent !== '' && hash_equals(csrf_token(), $sent);
}

/** POST 請求一律檢查 Token，不符時中止 */
function csrf_check(): void
{
    if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST' && !csrf_valid()) {
        http_response_code(400);
        exit('表單已過期或來源不正確，請回上一頁重新整理後再試一次。');
    }
}
