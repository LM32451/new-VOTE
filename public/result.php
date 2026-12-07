<?php
declare(strict_types=1);

$ROOT = '';
require __DIR__ . '/../app/bootstrap.php';

$poll = find_poll((int) ($_GET['id'] ?? 0));
if (!$poll || $poll['status'] !== 'published') {
    header('Location: poll.php?id=' . (int) ($_GET['id'] ?? 0));
    exit;
}

$myChoice = my_votes($CURRENT_USER, [$poll['id']])[$poll['id']] ?? [];
$canView  = can_view_result($poll, $CURRENT_USER, (bool) $myChoice);
$phase    = poll_phase($poll);

$pageTitle = '投票結果：' . $poll['title'];
require __DIR__ . '/../app/views/header.php';
?>
<div class="container narrow page">
  <a class="back-link" href="poll.php?id=<?= $poll['id'] ?>">← 回投票頁</a>

  <article class="card poll-detail">
    <div class="badges">
      <?= phase_badge($phase) ?>
      <?= type_badge($poll['vote_type']) ?>
    </div>
    <h1 class="poll-detail__title"><?= e($poll['title']) ?></h1>
    <p class="text-small text-secondary">
      <?= $phase === 'ended' ? '最終結果' : '目前結果（即時更新至 ' . date('Y/m/d H:i') . '）' ?>
    </p>

    <?php if ($canView): ?>
      <?php require __DIR__ . '/../app/views/result_bars.php'; ?>
    <?php else: ?>
      <div class="notice">
        <p><strong>結果尚未公開</strong></p>
        <p><?= e(result_hidden_reason($poll)) ?></p>
        <?php if ($phase === 'active' && !$myChoice): ?>
          <a class="btn btn--primary" href="poll.php?id=<?= $poll['id'] ?>">前往投票</a>
        <?php endif; ?>
      </div>
    <?php endif; ?>
  </article>
</div>
<?php require __DIR__ . '/../app/views/footer.php'; ?>
