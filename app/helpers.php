<?php
declare(strict_types=1);

/** HTML 輸出跳脫（防 XSS） */
function e(?string $s): string
{
    return htmlspecialchars((string) $s, ENT_QUOTES, 'UTF-8');
}

/** 產生站內網址。各頁面以 $ROOT 指出自己相對於 public/ 的位置（'' 或 '../'） */
function url(string $path = ''): string
{
    return ($GLOBALS['ROOT'] ?? '') . ltrim($path, '/');
}

/** 日期時間顯示格式 */
function fmt_dt(?string $dt): string
{
    return $dt ? date('Y/m/d H:i', strtotime($dt)) : '—';
}

/** 依目前時間計算投票階段：upcoming / active / ended */
function poll_phase(array $poll): string
{
    $now = time();
    if ($now < strtotime($poll['start_at'])) {
        return 'upcoming';
    }
    if ($now > strtotime($poll['end_at'])) {
        return 'ended';
    }
    return 'active';
}

function phase_badge(string $phase): string
{
    $map = [
        'active'   => ['進行中', 'badge--active'],
        'upcoming' => ['尚未開始', 'badge--upcoming'],
        'ended'    => ['已結束', 'badge--ended'],
    ];
    [$text, $cls] = $map[$phase];
    return '<span class="badge ' . $cls . '">' . $text . '</span>';
}

function type_badge(string $type): string
{
    return $type === 'member'
        ? '<span class="badge badge--member">🔒 會員限定</span>'
        : '<span class="badge badge--guest">免登入</span>';
}

/** 後台：上下架狀態標籤 */
function status_badge(string $status): string
{
    $map = [
        'draft'       => ['草稿', 'badge--draft'],
        'published'   => ['已上架', 'badge--published'],
        'unpublished' => ['已下架', 'badge--unpublished'],
    ];
    [$text, $cls] = $map[$status];
    return '<span class="badge ' . $cls . '">' . $text . '</span>';
}

function visibility_label(string $v): string
{
    return [
        'always'     => '隨時公開',
        'after_vote' => '投票後可看',
        'after_end'  => '投票結束後公開',
        'admin_only' => '僅管理員可看',
    ][$v] ?? $v;
}

/** 選項總票數（多選時一人可投多票） */
function poll_total_votes(array $poll): int
{
    return array_sum(array_column($poll['options'], 'votes'));
}

/** 結果是否可對目前使用者公開 */
function can_view_result(array $poll, ?array $user, bool $hasVoted): bool
{
    if ($user && $user['role'] === 'admin') {
        return true;
    }
    return match ($poll['result_visibility']) {
        'always'     => true,
        'after_vote' => $hasVoted,
        'after_end'  => poll_phase($poll) === 'ended',
        default      => false,
    };
}

/** 無法查看結果時的說明文字 */
function result_hidden_reason(array $poll): string
{
    return match ($poll['result_visibility']) {
        'after_vote' => '投票後即可查看結果。',
        'after_end'  => '結果將於投票結束後（' . fmt_dt($poll['end_at']) . '）公開。',
        default      => '此投票的結果僅開放管理員查看。',
    };
}

/** 保留目前查詢參數並覆寫部分值，用於篩選、分頁連結 */
function query_with(array $override): string
{
    $q = array_merge($_GET, $override);
    $q = array_filter($q, fn($v) => $v !== null && $v !== '');
    return '?' . http_build_query($q);
}
