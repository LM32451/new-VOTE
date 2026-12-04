<?php
declare(strict_types=1);

/*
 * ─────────────────────────────────────────────────────────────
 *  示範用假資料（前端頁面階段使用）
 *  串接資料庫後，請以 app/db.php 的查詢取代本檔，並移除頁尾的示範列。
 * ─────────────────────────────────────────────────────────────
 */

/* ---------- 示範身分切換：?as=guest|member|admin ---------- */
$demoRoles = ['guest', 'member', 'admin'];
if (isset($_GET['as']) && in_array($_GET['as'], $demoRoles, true)) {
    setcookie('demo_as', $_GET['as'], 0, '/');
    $DEMO_AS = $_GET['as'];
} else {
    $DEMO_AS = in_array($_COOKIE['demo_as'] ?? '', $demoRoles, true) ? $_COOKIE['demo_as'] : 'guest';
}

$CURRENT_USER = match ($DEMO_AS) {
    'member' => ['id' => 2, 'username' => 'amy_chen', 'email' => 'amy@example.com', 'nickname' => '小美', 'role' => 'member'],
    'admin'  => ['id' => 1, 'username' => 'admin', 'email' => 'admin@example.com', 'nickname' => '管理員', 'role' => 'admin'],
    default  => null,
};

/* ---------- 時間工具：讓示範資料永遠呈現各種狀態 ---------- */
function rel_time(string $modify): string
{
    return date('Y-m-d H:i:s', strtotime($modify));
}

/* ---------- 投票 ---------- */
$POLLS = [
    1 => [
        'id' => 1, 'title' => '午餐要吃什麼？',
        'description' => "本週五部門聚餐，請大家選擇想吃的餐點，票數最高的就決定是它了！\n訂餐時間為週四下午 3 點前，請盡早投票。",
        'vote_type' => 'guest', 'is_multiple' => false, 'max_choices' => 1,
        'result_visibility' => 'always', 'status' => 'published',
        'start_at' => rel_time('-2 days'), 'end_at' => rel_time('+6 days'), 'voters' => 128,
        'options' => [
            ['id' => 11, 'label' => '牛肉麵', 'votes' => 80],
            ['id' => 12, 'label' => '便當', 'votes' => 36],
            ['id' => 13, 'label' => '沙拉', 'votes' => 12],
        ],
    ],
    2 => [
        'id' => 2, 'title' => '年終尾牙活動票選',
        'description' => '今年尾牙想安排哪些活動？可複選，最多選 3 項。',
        'vote_type' => 'member', 'is_multiple' => true, 'max_choices' => 3,
        'result_visibility' => 'after_vote', 'status' => 'published',
        'start_at' => rel_time('-1 day'), 'end_at' => rel_time('+10 days'), 'voters' => 54,
        'options' => [
            ['id' => 21, 'label' => '抽獎', 'votes' => 50],
            ['id' => 22, 'label' => '才藝表演', 'votes' => 21],
            ['id' => 23, 'label' => '主管表演', 'votes' => 38],
            ['id' => 24, 'label' => '團體遊戲', 'votes' => 27],
            ['id' => 25, 'label' => '樂團演出', 'votes' => 15],
        ],
    ],
    3 => [
        'id' => 3, 'title' => '公司 Logo 新設計',
        'description' => '設計部提出三款新 Logo，請選出你最喜歡的一款。',
        'vote_type' => 'member', 'is_multiple' => false, 'max_choices' => 1,
        'result_visibility' => 'after_end', 'status' => 'published',
        'start_at' => rel_time('-20 days'), 'end_at' => rel_time('-3 days'), 'voters' => 96,
        'options' => [
            ['id' => 31, 'label' => 'A 款：藍色圓形', 'votes' => 45],
            ['id' => 32, 'label' => 'B 款：幾何方塊', 'votes' => 33],
            ['id' => 33, 'label' => 'C 款：手寫字體', 'votes' => 18],
        ],
    ],
    4 => [
        'id' => 4, 'title' => '下個月讀書會主題',
        'description' => '讀書會即將開始，請選出最想讀的主題（最多 2 項）。',
        'vote_type' => 'guest', 'is_multiple' => true, 'max_choices' => 2,
        'result_visibility' => 'after_end', 'status' => 'published',
        'start_at' => rel_time('+2 days'), 'end_at' => rel_time('+16 days'), 'voters' => 0,
        'options' => [
            ['id' => 41, 'label' => '時間管理', 'votes' => 0],
            ['id' => 42, 'label' => '設計思考', 'votes' => 0],
            ['id' => 43, 'label' => '理財入門', 'votes' => 0],
            ['id' => 44, 'label' => '溝通技巧', 'votes' => 0],
        ],
    ],
    5 => [
        'id' => 5, 'title' => '辦公室飲料機要放什麼？',
        'description' => '新飲料機即將進駐，選出你最常喝的飲品類型。',
        'vote_type' => 'guest', 'is_multiple' => false, 'max_choices' => 1,
        'result_visibility' => 'always', 'status' => 'published',
        'start_at' => rel_time('-30 days'), 'end_at' => rel_time('-15 days'), 'voters' => 210,
        'options' => [
            ['id' => 51, 'label' => '咖啡', 'votes' => 98],
            ['id' => 52, 'label' => '茶類', 'votes' => 64],
            ['id' => 53, 'label' => '果汁', 'votes' => 30],
            ['id' => 54, 'label' => '氣泡水', 'votes' => 18],
        ],
    ],
    6 => [
        'id' => 6, 'title' => '員工旅遊地點',
        'description' => '明年春季員工旅遊，請選出最想去的地點。結果由福委會統計後公布。',
        'vote_type' => 'member', 'is_multiple' => false, 'max_choices' => 1,
        'result_visibility' => 'admin_only', 'status' => 'published',
        'start_at' => rel_time('-5 days'), 'end_at' => rel_time('+2 days'), 'voters' => 73,
        'options' => [
            ['id' => 61, 'label' => '花蓮', 'votes' => 29],
            ['id' => 62, 'label' => '墾丁', 'votes' => 25],
            ['id' => 63, 'label' => '日月潭', 'votes' => 19],
        ],
    ],
    7 => [
        'id' => 7, 'title' => '新年活動點子募集',
        'description' => '還在整理選項中。',
        'vote_type' => 'guest', 'is_multiple' => false, 'max_choices' => 1,
        'result_visibility' => 'always', 'status' => 'draft',
        'start_at' => rel_time('+7 days'), 'end_at' => rel_time('+21 days'), 'voters' => 0,
        'options' => [
            ['id' => 71, 'label' => '春聯書寫', 'votes' => 0],
            ['id' => 72, 'label' => '團拜', 'votes' => 0],
        ],
    ],
    8 => [
        'id' => 8, 'title' => '舊版會議室命名（已停用）',
        'description' => '因規劃變更，此投票已下架。',
        'vote_type' => 'member', 'is_multiple' => false, 'max_choices' => 1,
        'result_visibility' => 'after_end', 'status' => 'unpublished',
        'start_at' => rel_time('-40 days'), 'end_at' => rel_time('-25 days'), 'voters' => 12,
        'options' => [
            ['id' => 81, 'label' => '山', 'votes' => 7],
            ['id' => 82, 'label' => '海', 'votes' => 5],
        ],
    ],
];

/* ---------- 目前使用者已投的票：poll_id => [option_id, ...] ---------- */
$MY_VOTES = match ($DEMO_AS) {
    'member' => [3 => [31], 5 => [51], 6 => [61]],
    'admin'  => [5 => [52]],
    default  => [1 => [11]],   // 訪客以 Cookie 判斷已投過「午餐」
};
$MY_VOTE_TIMES = [1 => rel_time('-1 day'), 3 => rel_time('-10 days'), 5 => rel_time('-20 days'), 6 => rel_time('-4 days')];

/* ---------- 會員 ---------- */
$USERS = [
    ['id' => 1, 'username' => 'admin', 'email' => 'admin@example.com', 'nickname' => '管理員', 'role' => 'admin', 'status' => 'active', 'created_at' => rel_time('-200 days'), 'last_login_at' => rel_time('-1 hour')],
    ['id' => 2, 'username' => 'amy_chen', 'email' => 'amy@example.com', 'nickname' => '小美', 'role' => 'member', 'status' => 'active', 'created_at' => rel_time('-90 days'), 'last_login_at' => rel_time('-3 hours')],
    ['id' => 3, 'username' => 'bob_lin', 'email' => 'bob@example.com', 'nickname' => '阿伯', 'role' => 'member', 'status' => 'active', 'created_at' => rel_time('-60 days'), 'last_login_at' => rel_time('-2 days')],
    ['id' => 4, 'username' => 'cathy', 'email' => 'cathy@example.com', 'nickname' => 'Cathy', 'role' => 'member', 'status' => 'disabled', 'created_at' => rel_time('-45 days'), 'last_login_at' => rel_time('-30 days')],
    ['id' => 5, 'username' => 'david_wu', 'email' => 'david@example.com', 'nickname' => '大衛', 'role' => 'member', 'status' => 'active', 'created_at' => rel_time('-10 days'), 'last_login_at' => null],
];

/* ---------- 操作紀錄 ---------- */
$ADMIN_LOGS = [
    ['created_at' => rel_time('-1 hour'), 'admin' => 'admin', 'action' => 'poll.publish', 'target' => '員工旅遊地點', 'ip' => '192.168.1.10'],
    ['created_at' => rel_time('-5 hours'), 'admin' => 'admin', 'action' => 'poll.update', 'target' => '年終尾牙活動票選', 'ip' => '192.168.1.10'],
    ['created_at' => rel_time('-1 day'), 'admin' => 'admin', 'action' => 'user.disable', 'target' => 'cathy', 'ip' => '192.168.1.10'],
    ['created_at' => rel_time('-2 days'), 'admin' => 'admin', 'action' => 'poll.create', 'target' => '新年活動點子募集', 'ip' => '192.168.1.22'],
    ['created_at' => rel_time('-3 days'), 'admin' => 'admin', 'action' => 'poll.unpublish', 'target' => '舊版會議室命名（已停用）', 'ip' => '192.168.1.22'],
    ['created_at' => rel_time('-6 days'), 'admin' => 'admin', 'action' => 'poll.delete', 'target' => '測試投票', 'ip' => '192.168.1.22'],
];

$ACTION_LABELS = [
    'poll.create'    => '建立投票',
    'poll.update'    => '修改投票',
    'poll.publish'   => '上架投票',
    'poll.unpublish' => '下架投票',
    'poll.delete'    => '刪除投票',
    'user.disable'   => '停用會員',
    'user.enable'    => '啟用會員',
];

function find_poll(int $id): ?array
{
    return $GLOBALS['POLLS'][$id] ?? null;
}
