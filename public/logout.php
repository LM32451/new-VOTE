<?php
declare(strict_types=1);

/*
 * 登出：清除登入狀態後回到首頁。
 * 示範模式下改為清除示範身分 Cookie；串接後端後改為 session_destroy()。
 */
setcookie('demo_as', '', time() - 3600, '/');
header('Location: index.php');
exit;
