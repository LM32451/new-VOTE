<?php
declare(strict_types=1);

$ROOT = '../';
require __DIR__ . '/../../app/bootstrap.php';

$id   = (int) ($_GET['id'] ?? 0);
$poll = $id ? find_poll($id) : null;
$isEdit = (bool) $poll;

/* 新增時的預設值 */
$poll ??= [
    'id' => 0, 'title' => '', 'description' => '',
    'vote_type' => 'guest', 'is_multiple' => false, 'max_choices' => 2,
    'result_visibility' => 'always', 'status' => 'draft',
    'start_at' => date('Y-m-d H:00:00', strtotime('+1 hour')),
    'end_at' => date('Y-m-d H:00:00', strtotime('+7 days 1 hour')),
    'voters' => 0,
    'options' => [['id' => 0, 'label' => ''], ['id' => 0, 'label' => '']],
];

/* 已有人投票：鎖定會影響結果的設定 */
$locked = $poll['voters'] > 0;
$lockAttr = $locked ? 'disabled' : '';

/* 示範：送出時檢查選項數量與時間，不寫入 */
$errors = [];
if ($IS_POST) {
    $poll['title']       = trim((string) ($_POST['title'] ?? ''));
    $poll['description'] = trim((string) ($_POST['description'] ?? ''));
    $labels = array_values(array_filter(array_map('trim', (array) ($_POST['options'] ?? [])), 'strlen'));
    $start  = $locked ? strtotime($poll['start_at']) : strtotime((string) ($_POST['start_at'] ?? ''));
    $end    = strtotime((string) ($_POST['end_at'] ?? ''));

    if ($poll['title'] === '') {
        $errors['title'] = '請輸入投票標題。';
    }
    if (!$locked && (count($labels) < 2 || count($labels) > 20)) {
        $errors['options'] = '選項需介於 2 到 20 個。';
    }
    if (!$start || !$end || $end <= $start) {
        $errors['end_at'] = '結束時間必須晚於開始時間。';
    }

    $FLASH = $errors
        ? ['type' => 'error', 'msg' => '儲存失敗，請檢查標示紅色的欄位。']
        : ['type' => 'success', 'msg' => (($_POST['save'] ?? '') === 'publish' ? '已儲存並上架。' : '已儲存。') . '（示範模式，未實際寫入）'];
}

function dt_local(string $dt): string
{
    return date('Y-m-d\TH:i', strtotime($dt));
}

$pageTitle = $isEdit ? '編輯投票' : '新增投票';
$adminNav  = 'polls';
require __DIR__ . '/../../app/views/admin_header.php';
?>
<a class="back-link" href="polls.php">← 回投票管理</a>
<div class="admin-head">
  <h1><?= $pageTitle ?></h1>
  <?php if ($isEdit): ?><?= status_badge($poll['status']) ?><?php endif; ?>
</div>

<?php if ($locked): ?>
  <div class="notice notice--warning">
    <strong>此投票已有 <?= number_format($poll['voters']) ?> 人參與。</strong>
    為維持結果公正，投票類型、單選 / 多選、最多可選數已鎖定，既有選項也不能刪除；
    仍可修改標題、說明、選項文字、結束時間、結果公開方式，以及新增選項。
  </div>
<?php endif; ?>

<form method="post" class="form card section poll-form" novalidate data-poll-form>
  <input type="hidden" name="csrf_token" value="">

  <fieldset class="form-section">
    <legend>基本資料</legend>

    <div class="field">
      <label for="title">標題 <span class="req">*</span></label>
      <input class="input" type="text" id="title" name="title" value="<?= e($poll['title']) ?>" required maxlength="150"
             <?= isset($errors['title']) ? 'aria-invalid="true" aria-describedby="title-error"' : '' ?>>
      <?php if (isset($errors['title'])): ?><p class="field__error" id="title-error"><?= e($errors['title']) ?></p><?php endif; ?>
    </div>

    <div class="field">
      <label for="description">說明</label>
      <textarea class="input" id="description" name="description" rows="4"><?= e($poll['description']) ?></textarea>
    </div>
  </fieldset>

  <fieldset class="form-section">
    <legend>投票規則 <?= $locked ? '<span class="lock">🔒 已鎖定</span>' : '' ?></legend>

    <div class="field">
      <span class="field__label">投票類型 <span class="req">*</span></span>
      <div class="choice-row">
        <label class="choice"><input type="radio" name="vote_type" value="guest" <?= $poll['vote_type'] === 'guest' ? 'checked' : '' ?> <?= $lockAttr ?>> 免登入（任何人可投）</label>
        <label class="choice"><input type="radio" name="vote_type" value="member" <?= $poll['vote_type'] === 'member' ? 'checked' : '' ?> <?= $lockAttr ?>> 會員限定（每位會員一票）</label>
      </div>
    </div>

    <div class="field">
      <span class="field__label">選擇方式 <span class="req">*</span></span>
      <div class="choice-row">
        <label class="choice"><input type="radio" name="is_multiple" value="0" <?= !$poll['is_multiple'] ? 'checked' : '' ?> <?= $lockAttr ?> data-multiple-toggle> 單選</label>
        <label class="choice"><input type="radio" name="is_multiple" value="1" <?= $poll['is_multiple'] ? 'checked' : '' ?> <?= $lockAttr ?> data-multiple-toggle> 多選</label>
      </div>
    </div>

    <div class="field field--narrow" data-max-field <?= $poll['is_multiple'] ? '' : 'hidden' ?>>
      <label for="max_choices">最多可選幾項</label>
      <input class="input" type="number" id="max_choices" name="max_choices" min="2" max="20" value="<?= (int) max(2, $poll['max_choices']) ?>" <?= $lockAttr ?>>
    </div>

    <div class="field field--narrow">
      <label for="result_visibility">結果公開方式</label>
      <select class="input" id="result_visibility" name="result_visibility">
        <?php foreach (['always', 'after_vote', 'after_end', 'admin_only'] as $v): ?>
          <option value="<?= $v ?>" <?= $poll['result_visibility'] === $v ? 'selected' : '' ?>><?= visibility_label($v) ?></option>
        <?php endforeach; ?>
      </select>
    </div>

    <div class="field-row">
      <div class="field">
        <label for="start_at">開始時間 <span class="req">*</span></label>
        <input class="input" type="datetime-local" id="start_at" name="start_at" value="<?= dt_local($poll['start_at']) ?>" required <?= $lockAttr ?>>
      </div>
      <div class="field">
        <label for="end_at">結束時間 <span class="req">*</span></label>
        <input class="input" type="datetime-local" id="end_at" name="end_at" value="<?= dt_local($poll['end_at']) ?>" required
               <?= isset($errors['end_at']) ? 'aria-invalid="true" aria-describedby="end-error"' : '' ?>>
        <?php if (isset($errors['end_at'])): ?><p class="field__error" id="end-error"><?= e($errors['end_at']) ?></p><?php endif; ?>
      </div>
    </div>
  </fieldset>

  <fieldset class="form-section">
    <legend>選項 <span class="text-small text-secondary">（2–20 個）</span></legend>

    <ol class="option-editor" data-option-list>
      <?php foreach ($poll['options'] as $i => $opt):
          $isExisting = $opt['id'] > 0; ?>
        <li class="option-editor__row" data-option-row>
          <input type="hidden" name="option_ids[]" value="<?= (int) $opt['id'] ?>">
          <label class="visually-hidden" for="opt-<?= $i ?>">選項 <?= $i + 1 ?></label>
          <input class="input" type="text" id="opt-<?= $i ?>" name="options[]" value="<?= e($opt['label']) ?>" maxlength="200" placeholder="輸入選項文字">
          <div class="option-editor__tools">
            <button type="button" class="icon-btn" data-move="up" aria-label="上移">↑</button>
            <button type="button" class="icon-btn" data-move="down" aria-label="下移">↓</button>
            <?php if ($locked && $isExisting): ?>
              <button type="button" class="icon-btn" disabled aria-label="已有投票，無法刪除">✕</button>
            <?php else: ?>
              <button type="button" class="icon-btn icon-btn--danger" data-remove aria-label="刪除選項">✕</button>
            <?php endif; ?>
          </div>
        </li>
      <?php endforeach; ?>
    </ol>
    <?php if (isset($errors['options'])): ?><p class="field__error"><?= e($errors['options']) ?></p><?php endif; ?>

    <button type="button" class="btn btn--secondary btn--sm" data-add-option>＋ 新增選項</button>

    <template data-option-template>
      <li class="option-editor__row" data-option-row>
        <input type="hidden" name="option_ids[]" value="0">
        <input class="input" type="text" name="options[]" maxlength="200" placeholder="輸入選項文字" aria-label="新選項">
        <div class="option-editor__tools">
          <button type="button" class="icon-btn" data-move="up" aria-label="上移">↑</button>
          <button type="button" class="icon-btn" data-move="down" aria-label="下移">↓</button>
          <button type="button" class="icon-btn icon-btn--danger" data-remove aria-label="刪除選項">✕</button>
        </div>
      </li>
    </template>
  </fieldset>

  <div class="form-actions">
    <a class="btn btn--secondary" href="polls.php">取消</a>
    <?php if ($poll['status'] === 'published'): ?>
      <button class="btn btn--primary" type="submit" name="save" value="save">儲存</button>
    <?php else: ?>
      <button class="btn btn--secondary" type="submit" name="save" value="draft">儲存<?= $poll['status'] === 'draft' ? '草稿' : '' ?></button>
      <button class="btn btn--primary" type="submit" name="save" value="publish">儲存並上架</button>
    <?php endif; ?>
  </div>
</form>
<?php require __DIR__ . '/../../app/views/admin_footer.php'; ?>
