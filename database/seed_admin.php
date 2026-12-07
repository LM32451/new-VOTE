<?php
declare(strict_types=1);

/*
 * 建立初始管理員帳號（只在命令列執行）
 *
 *   php database/seed_admin.php                     → 帳號 admin / 密碼 Admin1234
 *   php database/seed_admin.php 帳號 密碼 Email 暱稱  → 自訂
 *
 * 帳號已存在時不會覆寫。登入後請到「會員資料」修改密碼。
 */
if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit('請在命令列執行此腳本。');
}

require __DIR__ . '/../app/config.php';
require __DIR__ . '/../app/db.php';

$username = $argv[1] ?? 'admin';
$password = $argv[2] ?? 'Admin1234';
$email    = $argv[3] ?? 'admin@example.com';
$nickname = $argv[4] ?? '系統管理員';

if (db_value('SELECT 1 FROM users WHERE username = ? OR email = ?', [$username, $email])) {
    echo "帳號 {$username} 或 Email {$email} 已存在，未做任何變更。\n";
    exit(0);
}

db_query(
    "INSERT INTO users (username, email, password_hash, nickname, role) VALUES (?, ?, ?, ?, 'admin')",
    [$username, $email, password_hash($password, PASSWORD_DEFAULT), $nickname]
);
echo "已建立管理員：{$username}（id " . db()->lastInsertId() . "）\n";
