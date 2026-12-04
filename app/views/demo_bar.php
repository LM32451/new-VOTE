<?php
/** 示範模式切換列：串接後端後移除 */
$roles = ['guest' => '訪客', 'member' => '會員', 'admin' => '管理員'];
?>
<div class="demo-bar" role="complementary" aria-label="示範模式">
  <span>示範模式 · 目前身分：</span>
  <?php foreach ($roles as $key => $label): ?>
    <a href="<?= e(query_with(['as' => $key])) ?>" <?= $DEMO_AS === $key ? 'aria-current="true"' : '' ?>><?= $label ?></a>
  <?php endforeach; ?>
</div>
