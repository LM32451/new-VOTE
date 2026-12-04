<?php
declare(strict_types=1);

/*
 * 每個頁面最先載入的檔案。
 * 頁面需先設定 $ROOT（相對於 public/ 的路徑前綴，例如 '' 或 '../'）。
 */
require __DIR__ . '/helpers.php';
require __DIR__ . '/mock.php';   // TODO: 串接資料庫後改為 config.php / db.php / auth.php / csrf.php

/** 頁面頂部訊息：['type' => success|error|info, 'msg' => '...'] */
$FLASH = [];

/** 前端頁面階段：表單送出時一律提示尚未串接後端 */
$IS_POST = ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST';
