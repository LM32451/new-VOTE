<?php
declare(strict_types=1);

$ROOT = '../';
require __DIR__ . '/../../app/bootstrap.php';

require_admin('admin/poll_result.php?id=' . (int) ($_GET['id'] ?? 0));

$poll = find_poll((int) ($_GET['id'] ?? 0));
if (!$poll) {
    flash('error', '找不到這個投票。');
    redirect('polls.php');
}

/* 匯出 CSV：選項、票數、百分比（加 BOM 讓 Excel 正確顯示中文） */
if (($_GET['export'] ?? '') === 'csv') {
    $total = poll_total_votes($poll);
    header('Content-Type: text/csv; charset=UTF-8');
    header('Content-Disposition: attachment; filename="poll-' . $poll['id'] . '-result.csv"');
    $out = fopen('php://output', 'w');
    fwrite($out, "\xEF\xBB\xBF");
    fputcsv($out, ['選項', '票數', '百分比']);
    foreach ($poll['options'] as $opt) {
        fputcsv($out, [$opt['label'], $opt['votes'], ($total ? round($opt['votes'] / $total * 100, 1) : 0) . '%']);
    }
    fputcsv($out, ['參與人數', $poll['voters'], '']);
    fclose($out);
    exit;
}

$pageTitle = '投票結果';
$adminNav  = 'polls';
require __DIR__ . '/../../app/views/admin_header.php';
?>
<a class="back-link" href="polls.php">← 回投票管理</a>
<div class="admin-head">
  <h1><?= e($poll['title']) ?></h1>
  <div class="admin-head__actions">
    <a class="btn btn--secondary" href="poll_edit.php?id=<?= $poll['id'] ?>">編輯</a>
    <a class="btn btn--primary" href="?id=<?= $poll['id'] ?>&amp;export=csv">⬇ 匯出 CSV</a>
  </div>
</div>

<div class="badges">
  <?= status_badge($poll['status']) ?>
  <?= phase_badge(poll_phase($poll)) ?>
  <?= type_badge($poll['vote_type']) ?>
</div>

<dl class="meta-list meta-list--inline">
  <div><dt>投票期間</dt><dd><?= fmt_dt($poll['start_at']) ?> ～ <?= fmt_dt($poll['end_at']) ?></dd></div>
  <div><dt>選擇方式</dt><dd><?= $poll['is_multiple'] ? '多選（最多 ' . $poll['max_choices'] . ' 項）' : '單選' ?></dd></div>
  <div><dt>前台結果公開</dt><dd><?= visibility_label($poll['result_visibility']) ?></dd></div>
</dl>

<section class="card section">
  <h2>結果</h2>
  <p class="text-small text-secondary">管理員可隨時查看，不受結果公開設定限制。</p>
  <?php require __DIR__ . '/../../app/views/result_bars.php'; ?>
</section>
<?php require __DIR__ . '/../../app/views/admin_footer.php'; ?>
