<?php
/** 頁面頂部訊息列（成功 / 錯誤 / 提示），由 app.js 處理關閉與自動淡出 */
if (!empty($FLASH)): ?>
<div class="flash flash--<?= e($FLASH['type']) ?>" role="<?= $FLASH['type'] === 'error' ? 'alert' : 'status' ?>" data-flash>
  <div class="flash__inner">
    <span><?= e($FLASH['msg']) ?></span>
    <button type="button" class="flash__close" aria-label="關閉訊息" data-flash-close>×</button>
  </div>
</div>
<?php endif; ?>
