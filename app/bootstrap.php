<?php
declare(strict_types=1);

/*
 * 每個頁面最先載入的檔案。
 * 頁面需先設定 $ROOT（相對於 public/ 的路徑前綴，例如 '' 或 '../'）。
 */
require __DIR__ . '/config.php';
require __DIR__ . '/helpers.php';
require __DIR__ . '/db.php';
require __DIR__ . '/auth.php';
require __DIR__ . '/csrf.php';
require __DIR__ . '/repo.php';

/** 是否為表單送出 */
$IS_POST = ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST';

/** 所有 POST 都必須通過 CSRF 檢查 */
csrf_check();

/** 先發放訪客識別碼（需在任何輸出之前設定 Cookie） */
voter_token();

/** 頁面頂部訊息：['type' => success|error|info, 'msg' => '...']，可由上一頁的 flash() 帶入 */
$FLASH = flash_pull();
