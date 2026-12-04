<?php
declare(strict_types=1);

$ROOT = '../';
require __DIR__ . '/../../app/bootstrap.php';

$stats = [
    ['投票總數', count($POLLS), '含草稿與已下架'],
    ['進行中', count(array_filter($POLLS, fn($p) => $p['status'] === 'published' && poll_phase($p) === 'active')), '已上架且在投票期間內'],
    ['會員數', count(array_filter($USERS, fn($u) => $u['role'] === 'member')), '不含管理員'],
    ['近 7 日投票數', 312, '所有投票合計'],   // TODO: 改為 ballots 統計
];

/* 即將截止的進行中投票 */
$closing = array_filter($POLLS, fn($p) => $p['status'] === 'published' && poll_phase($p) === 'active');
usort($closing, fn($a, $b) => strcmp($a['end_at'], $b['end_at']));

$pageTitle = '儀表板';
$adminNav  = 'dashboard';
require __DIR__ . '/../../app/views/admin_header.php';
?>
<div class="admin-head">
  <h1>儀表板</h1>
  <a class="btn btn--primary" href="poll_edit.php">＋ 新增投票</a>
</div>

<div class="stat-grid">
  <?php foreach ($stats as [$label, $value, $hint]): ?>
    <div class="card stat">
      <span class="stat__label"><?= $label ?></span>
      <strong class="stat__value"><?= number_format($value) ?></strong>
      <span class="stat__hint"><?= $hint ?></span>
    </div>
  <?php endforeach; ?>
</div>

<section class="card section">
  <div class="section__head">
    <h2>進行中的投票</h2>
    <a href="polls.php">查看全部 →</a>
  </div>
  <div class="table-wrap">
    <table class="table">
      <thead>
        <tr><th scope="col">標題</th><th scope="col">類型</th><th scope="col" class="num">參與人數</th><th scope="col">截止時間</th><th scope="col"><span class="visually-hidden">操作</span></th></tr>
      </thead>
      <tbody>
        <?php foreach ($closing as $p): ?>
          <tr>
            <td><?= e($p['title']) ?></td>
            <td><?= type_badge($p['vote_type']) ?></td>
            <td class="num"><?= number_format($p['voters']) ?></td>
            <td><?= fmt_dt($p['end_at']) ?></td>
            <td class="actions"><a href="poll_result.php?id=<?= $p['id'] ?>">結果</a></td>
          </tr>
        <?php endforeach; ?>
        <?php if (!$closing): ?>
          <tr><td colspan="5" class="empty">目前沒有進行中的投票。</td></tr>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</section>
<?php require __DIR__ . '/../../app/views/admin_footer.php'; ?>
