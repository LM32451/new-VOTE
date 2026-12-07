<?php
declare(strict_types=1);

$ROOT = '';
require __DIR__ . '/../app/bootstrap.php';

$poll = find_poll((int) ($_GET['id'] ?? 0));
$isAdmin = $CURRENT_USER && $CURRENT_USER['role'] === 'admin';

if (!$poll || ($poll['status'] !== 'published' && !$isAdmin)) {
    http_response_code(404);
    $pageTitle = '找不到投票';
    require __DIR__ . '/../app/views/header.php'; ?>
    <div class="container narrow page">
      <div class="card empty-state">
        <h1>找不到這個投票</h1>
        <p>投票可能已下架或不存在。</p>
        <a class="btn btn--primary" href="index.php">回投票列表</a>
      </div>
    </div>
    <?php require __DIR__ . '/../app/views/footer.php';
    exit;
}

$phase    = poll_phase($poll);
$myChoice = my_votes($CURRENT_USER, [$poll['id']])[$poll['id']] ?? [];
$hasVoted = (bool) $myChoice;
$needLogin = $poll['vote_type'] === 'member' && !$CURRENT_USER;
$canVote  = $poll['status'] === 'published' && $phase === 'active' && !$hasVoted && !$needLogin;

/* 送出投票：檢查選項後以交易寫入選票，成功後導回本頁（PRG） */
if ($IS_POST) {
    if (!$canVote) {
        flash('error', match (true) {
            $hasVoted                        => '您已經投過這個投票了。',
            $needLogin                       => '這是會員限定投票，請先登入。',
            $poll['status'] !== 'published'  => '此投票目前未開放。',
            $phase === 'upcoming'            => '投票尚未開始。',
            default                          => '投票已結束。',
        });
        redirect('poll.php?id=' . $poll['id']);
    }

    $optionIds = array_column($poll['options'], 'id');
    $sent      = array_map('intval', (array) ($_POST['options'] ?? []));
    $picked    = array_values(array_unique(array_intersect($sent, $optionIds)));
    $max       = $poll['is_multiple'] ? $poll['max_choices'] : 1;

    $error = match (true) {
        !$picked                    => '請至少選擇一個選項。',
        count($picked) !== count(array_unique($sent)) => '選項不正確，請重新選擇。',
        count($picked) > $max       => '最多只能選擇 ' . $max . ' 項。',
        default                     => cast_vote($poll, $picked, $CURRENT_USER),
    };

    if ($error === null) {
        flash('success', '投票成功！感謝你的參與。');
        redirect('poll.php?id=' . $poll['id']);
    }
    $FLASH = ['type' => 'error', 'msg' => $error];
    $myChoice = $picked;   // 保留剛才的勾選
}

$showResultLink = can_view_result($poll, $CURRENT_USER, $hasVoted);
$inputType = $poll['is_multiple'] ? 'checkbox' : 'radio';
$returnUrl = 'poll.php?id=' . $poll['id'];

$pageTitle = $poll['title'];
require __DIR__ . '/../app/views/header.php';
?>
<div class="container narrow page">
  <a class="back-link" href="index.php">← 回投票列表</a>

  <article class="card poll-detail">
    <div class="badges">
      <?= phase_badge($phase) ?>
      <?= type_badge($poll['vote_type']) ?>
      <?php if ($poll['status'] !== 'published'): ?><?= status_badge($poll['status']) ?><?php endif; ?>
    </div>

    <h1 class="poll-detail__title"><?= e($poll['title']) ?></h1>
    <?php if ($poll['description']): ?>
      <p class="poll-detail__desc"><?= nl2br(e($poll['description'])) ?></p>
    <?php endif; ?>

    <dl class="meta-list">
      <div><dt>投票期間</dt><dd><?= fmt_dt($poll['start_at']) ?> ～ <?= fmt_dt($poll['end_at']) ?></dd></div>
      <div><dt>投票方式</dt><dd><?= $poll['is_multiple'] ? '多選（最多 ' . $poll['max_choices'] . ' 項）' : '單選' ?></dd></div>
      <div><dt>結果公開</dt><dd><?= visibility_label($poll['result_visibility']) ?></dd></div>
    </dl>

    <form method="post" action="<?= e($returnUrl) ?>" class="vote-form" data-vote-form data-max="<?= (int) $poll['max_choices'] ?>">
      <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
      <fieldset class="options" <?= $canVote ? '' : 'disabled' ?>>
        <legend class="options__legend">
          <?php if ($poll['is_multiple']): ?>
            最多可選 <?= (int) $poll['max_choices'] ?> 項<span data-count-text>（已選 <span data-count><?= count($myChoice) ?></span>）</span>
          <?php else: ?>
            請選擇一項
          <?php endif; ?>
        </legend>

        <?php foreach ($poll['options'] as $opt):
            $checked = in_array($opt['id'], $myChoice, true); ?>
          <label class="option">
            <input type="<?= $inputType ?>" name="options[]" value="<?= $opt['id'] ?>" <?= $checked ? 'checked' : '' ?>>
            <span class="option__label"><?= e($opt['label']) ?></span>
            <?php if ($checked && $hasVoted): ?><span class="option__mine">✓ 你的選擇</span><?php endif; ?>
          </label>
        <?php endforeach; ?>
      </fieldset>

      <div class="vote-actions">
        <?php if ($canVote): ?>
          <button class="btn btn--primary btn--block-mobile" type="submit">送出投票</button>
          <p class="text-small text-secondary">投票送出後無法修改或撤回。</p>
        <?php elseif ($hasVoted): ?>
          <button class="btn btn--block-mobile" type="button" disabled>✓ 您已投票</button>
        <?php elseif ($phase === 'upcoming'): ?>
          <button class="btn btn--block-mobile" type="button" disabled>尚未開始</button>
          <p class="text-small text-secondary">投票將於 <?= fmt_dt($poll['start_at']) ?> 開始。</p>
        <?php elseif ($phase === 'ended'): ?>
          <button class="btn btn--block-mobile" type="button" disabled>投票已結束</button>
        <?php elseif ($needLogin): ?>
          <a class="btn btn--primary btn--block-mobile" href="login.php?redirect=<?= urlencode($returnUrl) ?>">🔒 登入後投票</a>
          <p class="text-small text-secondary">這是會員限定投票，每位會員限投一次。還沒有帳號？<a href="register.php?redirect=<?= urlencode($returnUrl) ?>">立即註冊</a></p>
        <?php endif; ?>

        <?php if ($showResultLink): ?>
          <a class="btn btn--secondary btn--block-mobile" href="result.php?id=<?= $poll['id'] ?>">查看結果</a>
        <?php endif; ?>
      </div>
    </form>
  </article>
</div>
<?php require __DIR__ . '/../app/views/footer.php'; ?>
