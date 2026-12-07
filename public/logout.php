<?php
declare(strict_types=1);

/*
 * 登出：清除登入狀態後回到首頁。
 */
$ROOT = '';
require __DIR__ . '/../app/bootstrap.php';

logout_user();
session_start();
flash('info', '您已登出。');
redirect('index.php');
