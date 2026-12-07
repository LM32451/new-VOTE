<?php
declare(strict_types=1);

/*
 * 資料存取：投票、選項、選票、操作紀錄
 * 頁面使用的投票陣列格式（沿用前端階段的欄位名稱）：
 *   id, title, description, vote_type(guest|member), is_multiple(bool), max_choices,
 *   result_visibility, status, start_at, end_at, published_at, voters, options[id, label, votes]
 */

/** 後台操作紀錄的動作名稱 */
$ACTION_LABELS = [
    'poll.create'    => '建立投票',
    'poll.update'    => '修改投票',
    'poll.publish'   => '上架投票',
    'poll.unpublish' => '下架投票',
    'poll.delete'    => '刪除投票',
    'user.disable'   => '停用會員',
    'user.enable'    => '啟用會員',
];

/** 查詢投票時共用的欄位（含參與人數） */
const POLL_SELECT = 'SELECT p.*, (SELECT COUNT(*) FROM ballots b WHERE b.poll_id = p.id) AS voters FROM polls p';

/** 資料表欄位 → 頁面使用的格式 */
function poll_from_row(array $r): array
{
    return [
        'id'                => (int) $r['id'],
        'title'             => $r['title'],
        'description'       => (string) ($r['description'] ?? ''),
        'vote_type'         => $r['vote_mode'],
        'is_multiple'       => $r['choice_type'] === 'multiple',
        'max_choices'       => (int) $r['max_choices'],
        'result_visibility' => $r['result_visibility'],
        'status'            => $r['status'],
        'start_at'          => $r['start_at'],
        'end_at'            => $r['end_at'],
        'published_at'      => $r['published_at'],
        'created_by'        => (int) $r['created_by'],
        'voters'            => (int) ($r['voters'] ?? 0),
        'options'           => [],
    ];
}

/** 取得單一投票（含選項與票數） */
function find_poll(int $id): ?array
{
    if ($id <= 0) {
        return null;
    }
    $row = db_row(POLL_SELECT . ' WHERE p.id = ?', [$id]);
    if (!$row) {
        return null;
    }
    $poll = poll_from_row($row);
    $poll['options'] = poll_options($id);
    return $poll;
}

/** 投票的選項與各選項票數（依排序） */
function poll_options(int $pollId): array
{
    $rows = db_query(
        'SELECT o.id, o.label, COUNT(bi.ballot_id) AS votes
         FROM poll_options o
         LEFT JOIN ballot_items bi ON bi.option_id = o.id
         WHERE o.poll_id = ?
         GROUP BY o.id, o.label, o.sort_order
         ORDER BY o.sort_order, o.id',
        [$pollId]
    )->fetchAll();
    return array_map(fn($o) => ['id' => (int) $o['id'], 'label' => $o['label'], 'votes' => (int) $o['votes']], $rows);
}

/** 投票列表（不含選項）；$where 為已組好的條件與參數 */
function list_polls(string $where, array $params, string $order, ?int $limit = null, int $offset = 0): array
{
    $sql = POLL_SELECT . ($where !== '' ? " WHERE $where" : '') . " ORDER BY $order";
    if ($limit !== null) {
        $sql .= ' LIMIT ' . (int) $limit . ' OFFSET ' . (int) $offset;
    }
    return array_map('poll_from_row', db_query($sql, $params)->fetchAll());
}

function count_polls(string $where, array $params): int
{
    return (int) db_value('SELECT COUNT(*) FROM polls p' . ($where !== '' ? " WHERE $where" : ''), $params);
}

/* ---------- 目前投票者的選票 ---------- */

/**
 * 組出「目前投票者」的辨識條件：
 *   已登入 → user_id 相同，或同一瀏覽器（voter_token）投的免登入票
 *   未登入 → voter_token
 */
function voter_condition(?array $user, string $alias = 'b'): array
{
    if ($user) {
        return ["($alias.user_id = ? OR $alias.voter_token = ?)", [$user['id'], voter_token()]];
    }
    return ["$alias.voter_token = ?", [voter_token()]];
}

/** 目前投票者在指定投票中選了哪些選項：poll_id => [option_id, ...] */
function my_votes(?array $user, array $pollIds): array
{
    $pollIds = array_values(array_unique(array_map('intval', $pollIds)));
    if (!$pollIds) {
        return [];
    }
    [$cond, $params] = voter_condition($user);
    $in = implode(',', array_fill(0, count($pollIds), '?'));
    $rows = db_query(
        "SELECT b.poll_id, bi.option_id
         FROM ballots b JOIN ballot_items bi ON bi.ballot_id = b.id
         WHERE b.poll_id IN ($in) AND $cond",
        array_merge($pollIds, $params)
    )->fetchAll();

    $map = [];
    foreach ($rows as $r) {
        $map[(int) $r['poll_id']][] = (int) $r['option_id'];
    }
    return $map;
}

/** 會員的投票紀錄（依投票時間新到舊） */
function member_history(int $userId): array
{
    $rows = db_query(
        "SELECT p.*, b.created_at AS voted_at,
                (SELECT COUNT(*) FROM ballots x WHERE x.poll_id = p.id) AS voters,
                (SELECT GROUP_CONCAT(o.label ORDER BY o.sort_order, o.id SEPARATOR '\n')
                 FROM ballot_items bi JOIN poll_options o ON o.id = bi.option_id
                 WHERE bi.ballot_id = b.id) AS labels
         FROM ballots b
         JOIN polls p ON p.id = b.poll_id
         WHERE b.user_id = ? AND p.status = 'published'
         ORDER BY b.created_at DESC, b.id DESC",
        [$userId]
    )->fetchAll();

    return array_map(fn($r) => [
        'poll'     => poll_from_row($r),
        'labels'   => explode("\n", (string) $r['labels']),
        'voted_at' => $r['voted_at'],
    ], $rows);
}

/**
 * 寫入一張選票。成功回傳 null，失敗回傳錯誤訊息。
 * 呼叫前頁面應已檢查：投票上架中、在投票期間、會員限定需登入、選項合法。
 */
function cast_vote(array $poll, array $optionIds, ?array $user): ?string
{
    $isMemberPoll = $poll['vote_type'] === 'member';
    $userId = $user['id'] ?? null;
    $token  = $isMemberPoll ? null : voter_token();
    $ipHash = ip_hash();

    if ($isMemberPoll && !$userId) {
        return '這是會員限定投票，請先登入。';
    }

    // 免登入投票：同一 IP 在時間內的投票數上限
    if (!$isMemberPoll) {
        $recent = (int) db_value(
            'SELECT COUNT(*) FROM ballots
             WHERE poll_id = ? AND ip_hash = ? AND created_at >= NOW() - INTERVAL ? HOUR',
            [$poll['id'], $ipHash, IP_VOTE_LIMIT_HOURS]
        );
        if ($recent >= IP_VOTE_LIMIT) {
            return '此網路位置的投票次數已達上限，請稍後再試。';
        }
    }

    // 已登入會員投免登入投票時，也以會員身分判斷是否已投過
    if ($userId && my_votes($user, [$poll['id']])) {
        return '您已經投過這個投票了。';
    }

    try {
        db_transaction(function (PDO $pdo) use ($poll, $optionIds, $userId, $token, $ipHash) {
            $pdo->prepare(
                'INSERT INTO ballots (poll_id, user_id, voter_token, ip_hash, user_agent) VALUES (?, ?, ?, ?, ?)'
            )->execute([
                $poll['id'], $userId, $token, $ipHash,
                mb_substr((string) ($_SERVER['HTTP_USER_AGENT'] ?? ''), 0, 255) ?: null,
            ]);
            $ballotId = (int) $pdo->lastInsertId();

            $item = $pdo->prepare('INSERT INTO ballot_items (ballot_id, option_id) VALUES (?, ?)');
            foreach ($optionIds as $optionId) {
                $item->execute([$ballotId, $optionId]);
            }
        });
    } catch (PDOException $e) {
        if (is_duplicate_error($e)) {
            return '您已經投過這個投票了。';
        }
        throw $e;
    }
    return null;
}

/* ---------- 後台 ---------- */

/** 寫入管理員操作紀錄 */
function admin_log(string $action, string $targetType, int $targetId, array $detail = []): void
{
    db_query(
        'INSERT INTO admin_logs (admin_id, action, target_type, target_id, detail, ip_hash) VALUES (?, ?, ?, ?, ?, ?)',
        [
            $GLOBALS['CURRENT_USER']['id'], $action, $targetType, $targetId,
            $detail ? json_encode($detail, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE) : null,
            ip_hash(),
        ]
    );
}

/** 投票是否已有人投票 */
function poll_has_votes(int $pollId): bool
{
    return (bool) db_value('SELECT EXISTS(SELECT 1 FROM ballots WHERE poll_id = ?)', [$pollId]);
}
