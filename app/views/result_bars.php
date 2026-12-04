<?php
/**
 * 結果長條圖（前台結果頁與後台結果頁共用）
 * 需要變數：$poll；可選：$myChoice（目前使用者投的選項 id 陣列）
 * 百分比以「總票數」為分母；多選投票的總票數會大於參與人數。
 */
$totalVotes = poll_total_votes($poll);
$maxVotes   = $totalVotes ? max(array_column($poll['options'], 'votes')) : 0;
$myChoice   = $myChoice ?? [];
?>
<ul class="results">
  <?php foreach ($poll['options'] as $opt):
      $pct   = $totalVotes ? round($opt['votes'] / $totalVotes * 100, 1) : 0;
      $isTop = $maxVotes > 0 && $opt['votes'] === $maxVotes; ?>
    <li class="result<?= $isTop ? ' result--top' : '' ?>">
      <div class="result__head">
        <span class="result__label">
          <?= e($opt['label']) ?>
          <?php if (in_array($opt['id'], $myChoice, true)): ?><span class="option__mine">✓ 你的選擇</span><?php endif; ?>
        </span>
        <span class="result__num"><?= $pct ?>%（<?= number_format($opt['votes']) ?> 票）</span>
      </div>
      <div class="result__bar" role="img" aria-label="<?= e($opt['label']) ?> <?= $pct ?>%">
        <span class="result__fill" style="width: <?= $pct ?>%"></span>
      </div>
    </li>
  <?php endforeach; ?>
</ul>
<p class="results__summary text-secondary">
  共 <strong><?= number_format($poll['voters']) ?></strong> 人參與<?php if ($poll['is_multiple']): ?>，合計 <?= number_format($totalVotes) ?> 票（多選）<?php endif; ?>
</p>
