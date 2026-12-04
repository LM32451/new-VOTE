<?php
declare(strict_types=1);

$ROOT = '../';
require __DIR__ . '/../../app/bootstrap.php';

if (!$CURRENT_USER) {
    header('Location: ../login.php?redirect=' . urlencode('member/history.php'));
    exit;
}

/* 整理成：投票、我的選擇、投票時間（依投票時間新到舊） */
$records = [];
foreach ($MY_VOTES as $pollId => $optionIds) {
    $poll = find_poll($pollId);
    if (!$poll) {
        continue;
    }
    $labels = [];
    foreach ($poll['options'] as $opt) {
        if (in_array($opt['id'], $optionIds, true)) {
            $labels[] = $opt['label'];
        }
    }
    $records[] = ['poll' => $poll, 'labels' => $labels, 'voted_at' => $MY_VOTE_TIMES[$pollId] ?? null];
}
usort($records, fn($a, $b) => strcmp((string) $b['voted_at'], (string) $a['voted_at']));

$pageTitle = '我的投票紀錄';
require __DIR__ . '/../../app/views/header.php';
?>
<div class="container narrow page">
  <div class="page-head">
    <h1>會員中心</h1>
  </div>

  <nav class="tabs" aria-label="會員中心">
    <a class="tabs__item" href="profile.php">會員資料</a>
    <a class="tabs__item" href="history.php" aria-current="page">我的投票紀錄</a>
  </nav>

  <?php if (!$records): ?>
    <div class="card empty-state">
      <p>你還沒有參加過任何投票。</p>
      <a class="btn btn--primary" href="../index.php">去看看有哪些投票</a>
    </div>
  <?php else: ?>
    <ul class="history">
      <?php foreach ($records as $r):
          $p = $r['poll'];
          $canView = can_view_result($p, $CURRENT_USER, true); ?>
        <li class="card history__item">
          <div class="badges">
            <?= phase_badge(poll_phase($p)) ?>
            <?= type_badge($p['vote_type']) ?>
          </div>
          <h3><a href="../poll.php?id=<?= $p['id'] ?>"><?= e($p['title']) ?></a></h3>
          <p>我的選擇：<strong><?= e(implode('、', $r['labels'])) ?></strong></p>
          <div class="history__foot">
            <span class="text-small text-secondary">投票時間：<?= fmt_dt($r['voted_at']) ?></span>
            <?php if ($canView): ?>
              <a class="btn btn--secondary btn--sm" href="../result.php?id=<?= $p['id'] ?>">查看結果</a>
            <?php else: ?>
              <span class="text-small text-secondary"><?= e(result_hidden_reason($p)) ?></span>
            <?php endif; ?>
          </div>
        </li>
      <?php endforeach; ?>
    </ul>
  <?php endif; ?>
</div>
<?php require __DIR__ . '/../../app/views/footer.php'; ?>
