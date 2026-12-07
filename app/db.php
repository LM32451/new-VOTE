<?php
declare(strict_types=1);

/** 取得共用的 PDO 連線（第一次呼叫時建立） */
function db(): PDO
{
    static $pdo = null;
    if ($pdo === null) {
        $dsn = 'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=utf8mb4';
        $pdo = new PDO($dsn, DB_USER, DB_PASS, [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ]);
        // 讓資料庫的 NOW()、CURRENT_TIMESTAMP 與 PHP 使用同一時區
        $pdo->exec("SET time_zone = '" . (new DateTime())->format('P') . "'");
    }
    return $pdo;
}

/** 執行參數化查詢並回傳 PDOStatement */
function db_query(string $sql, array $params = []): PDOStatement
{
    $stmt = db()->prepare($sql);
    $stmt->execute($params);
    return $stmt;
}

/** 取單一筆資料，查無資料回傳 null */
function db_row(string $sql, array $params = []): ?array
{
    $row = db_query($sql, $params)->fetch();
    return $row === false ? null : $row;
}

/** 取第一欄的值 */
function db_value(string $sql, array $params = []): mixed
{
    return db_query($sql, $params)->fetchColumn();
}

/** 以交易執行，發生例外時自動 ROLLBACK 並往外拋 */
function db_transaction(callable $fn): mixed
{
    $pdo = db();
    $pdo->beginTransaction();
    try {
        $result = $fn($pdo);
        $pdo->commit();
        return $result;
    } catch (Throwable $e) {
        $pdo->rollBack();
        throw $e;
    }
}

/** 是否為唯一鍵重複錯誤 */
function is_duplicate_error(PDOException $e): bool
{
    return ($e->errorInfo[1] ?? null) === 1062;
}

/** LIKE 查詢用：跳脫 % _ \ */
function like_escape(string $s): string
{
    return '%' . addcslashes($s, '%_\\') . '%';
}
