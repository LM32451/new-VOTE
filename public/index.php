<?php
declare(strict_types=1);

$ROOT = '';
require __DIR__ . '/../app/bootstrap.php';

/* 篩選、搜尋、分頁 */
$filter  = in_array($_GET['filter'] ?? '', ['active', 'ended'], true) ? $_GET['filter'] : 'all';
$keyword = trim((string) ($_GET['q'] ?? ''));
$perPage = 10;

$where  = ["p.status = 'published'"];
$params = [];
if ($filter === 'active') {
    $where[] = 'p.start_at <= NOW() AND p.end_at >= NOW()';
} elseif ($filter === 'ended') {
    $where[] = 'p.end_at < NOW()';
}
if ($keyword !== '') {
    $where[]  = 'p.title LIKE ?';
    $params[] = like_escape($keyword);
}
$where = implode(' AND ', $where);

$total      = count_polls($where, $params);
$totalPages = max(1, (int) ceil($total / $perPage));
$page       = min($totalPages, max(1, (int) ($_GET['page'] ?? 1)));
// 進行中與尚未開始的排前面，已結束的排後面；同組內新開始的在前
$polls      = list_polls($where, $params, 'p.end_at < NOW(), p.start_at DESC, p.id DESC', $perPage, ($page - 1) * $perPage);
$MY_VOTES   = my_votes($CURRENT_USER, array_column($polls, 'id'));

$filters   = ['all' => '全部', 'active' => '進行中', 'ended' => '已結束'];
$pageTitle = '投票列表';
require __DIR__ . '/../app/views/header.php';
?>
<div class="container page">
  <div class="page-head">
    <h1>投票列表</h1>
    <p class="text-secondary">選一個投票，說出你的想法。</p>
  </div>

  <div class="toolbar">
    <nav class="tabs" aria-label="篩選投票">
      <?php foreach ($filters as $key => $label): ?>
        <a class="tabs__item" href="<?= e(query_with(['filter' => $key === 'all' ? null : $key, 'page' => null])) ?>"
           <?= $filter === $key ? 'aria-current="page"' : '' ?>><?= $label ?></a>
      <?php endforeach; ?>
    </nav>

    <form class="search" method="get" role="search">
      <?php if ($filter !== 'all'): ?><input type="hidden" name="filter" value="<?= e($filter) ?>"><?php endif; ?>
      <label class="visually-hidden" for="q">搜尋投票標題</label>
      <input class="input" type="search" id="q" name="q" value="<?= e($keyword) ?>" placeholder="搜尋投票標題">
      <button class="btn btn--secondary" type="submit">🔍 搜尋</button>
    </form>
  </div>

  <?php if (!$polls): ?>
    <div class="card empty-state">
      <p>目前沒有符合條件的投票。</p>
      <?php if ($keyword !== '' || $filter !== 'all'): ?>
        <a class="btn btn--secondary" href="index.php">清除篩選</a>
      <?php endif; ?>
    </div>
  <?php else: ?>
    <div class="poll-grid">
      <?php foreach ($polls as $p):
          $showCount = can_view_result($p, $CURRENT_USER, isset($MY_VOTES[$p['id']])); ?>
        <a class="card poll-card" href="poll.php?id=<?= $p['id'] ?>">
          <div class="badges">
            <?= phase_badge(poll_phase($p)) ?>
            <?= type_badge($p['vote_type']) ?>
            <?php if (isset($MY_VOTES[$p['id']])): ?><span class="badge badge--voted">✓ 已投票</span><?php endif; ?>
          </div>
          <h3 class="poll-card__title"><?= e($p['title']) ?></h3>
          <p class="poll-card__desc"><?= e($p['description']) ?></p>
          <div class="poll-card__meta">
            <?php if (poll_phase($p) === 'upcoming'): ?>
              <span>🕒 開始：<?= fmt_dt($p['start_at']) ?></span>
            <?php else: ?>
              <span>🕒 截止：<?= fmt_dt($p['end_at']) ?></span>
            <?php endif; ?>
            <span><?= $showCount ? '👥 ' . number_format($p['voters']) . ' 人參與' : '👥 結果未公開' ?></span>
          </div>
        </a>
      <?php endforeach; ?>
    </div>

    <?php if ($totalPages > 1): ?>
      <nav class="pagination" aria-label="分頁">
        <?php if ($page > 1): ?><a href="<?= e(query_with(['page' => $page - 1])) ?>" aria-label="上一頁">«</a><?php endif; ?>
        <?php for ($i = 1; $i <= $totalPages; $i++): ?>
          <a href="<?= e(query_with(['page' => $i])) ?>" <?= $i === $page ? 'aria-current="page"' : '' ?>><?= $i ?></a>
        <?php endfor; ?>
        <?php if ($page < $totalPages): ?><a href="<?= e(query_with(['page' => $page + 1])) ?>" aria-label="下一頁">»</a><?php endif; ?>
      </nav>
    <?php endif; ?>
  <?php endif; ?>
</div>
<?php require __DIR__ . '/../app/views/footer.php'; ?>
