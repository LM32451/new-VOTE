<?php
declare(strict_types=1);

$ROOT = '../';
require __DIR__ . '/../../app/bootstrap.php';

require_login('member/profile.php');

/* 兩個表單：修改暱稱、修改密碼 */
$form = $_POST['form'] ?? '';
$pwErrors = [];
if ($IS_POST && $form === 'profile') {
    $nickname = trim((string) ($_POST['nickname'] ?? ''));
    if ($nickname === '' || mb_strlen($nickname) > 30) {
        $FLASH = ['type' => 'error', 'msg' => '請輸入暱稱（最多 30 字）。'];
    } else {
        db_query('UPDATE users SET nickname = ? WHERE id = ?', [$nickname, $CURRENT_USER['id']]);
        flash('success', '暱稱已更新。');
        redirect('profile.php');
    }
}
if ($IS_POST && $form === 'password') {
    $oldPw = (string) ($_POST['old_password'] ?? '');
    $new   = (string) ($_POST['new_password'] ?? '');
    $hash  = (string) db_value('SELECT password_hash FROM users WHERE id = ?', [$CURRENT_USER['id']]);

    if ($oldPw === '') {
        $pwErrors['old_password'] = '請輸入目前的密碼。';
    } elseif (!password_verify($oldPw, $hash)) {
        $pwErrors['old_password'] = '目前的密碼不正確。';
    }
    if (!password_ok($new)) {
        $pwErrors['new_password'] = '新密碼至少 8 碼，且需同時包含英文與數字。';
    }
    if ($new !== ($_POST['new_password_confirm'] ?? '')) {
        $pwErrors['new_password_confirm'] = '兩次輸入的新密碼不一致。';
    }

    if (!$pwErrors) {
        db_query('UPDATE users SET password_hash = ? WHERE id = ?', [password_hash($new, PASSWORD_DEFAULT), $CURRENT_USER['id']]);
        session_regenerate_id(true);
        flash('success', '密碼已更新。');
        redirect('profile.php');
    }
    $FLASH = ['type' => 'error', 'msg' => '密碼修改失敗，請檢查欄位。'];
}

$pageTitle = '會員資料';
require __DIR__ . '/../../app/views/header.php';
?>
<div class="container narrow page">
  <div class="page-head">
    <h1>會員中心</h1>
  </div>

  <nav class="tabs" aria-label="會員中心">
    <a class="tabs__item" href="profile.php" aria-current="page">會員資料</a>
    <a class="tabs__item" href="history.php">我的投票紀錄</a>
  </nav>

  <section class="card section">
    <h2>基本資料</h2>
    <form method="post" class="form">
      <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
      <input type="hidden" name="form" value="profile">

      <div class="field">
        <label for="username">帳號</label>
        <input class="input" type="text" id="username" value="<?= e($CURRENT_USER['username']) ?>" readonly>
        <p class="field__hint">帳號註冊後無法修改</p>
      </div>
      <div class="field">
        <label for="email">Email</label>
        <input class="input" type="email" id="email" value="<?= e($CURRENT_USER['email']) ?>" readonly>
      </div>
      <div class="field">
        <label for="nickname">暱稱 <span class="req">*</span></label>
        <input class="input" type="text" id="nickname" name="nickname" value="<?= e($CURRENT_USER['nickname']) ?>" required maxlength="30">
      </div>
      <button class="btn btn--primary btn--block-mobile" type="submit">儲存暱稱</button>
    </form>
  </section>

  <section class="card section">
    <h2>修改密碼</h2>
    <form method="post" class="form" novalidate data-validate>
      <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
      <input type="hidden" name="form" value="password">

      <?php foreach ([
          'old_password'         => ['目前密碼', 'current-password', ''],
          'new_password'         => ['新密碼', 'new-password', '至少 8 碼，需同時包含英文與數字'],
          'new_password_confirm' => ['確認新密碼', 'new-password', ''],
      ] as $name => [$label, $ac, $hint]): ?>
        <div class="field">
          <label for="<?= $name ?>"><?= $label ?> <span class="req">*</span></label>
          <input class="input" type="password" id="<?= $name ?>" name="<?= $name ?>" required autocomplete="<?= $ac ?>"
                 <?= $name === 'new_password_confirm' ? 'data-match="new_password"' : '' ?>
                 <?= isset($pwErrors[$name]) ? 'aria-invalid="true" aria-describedby="' . $name . '-error"' : '' ?>>
          <?php if ($hint): ?><p class="field__hint"><?= $hint ?></p><?php endif; ?>
          <?php if (isset($pwErrors[$name])): ?><p class="field__error" id="<?= $name ?>-error"><?= e($pwErrors[$name]) ?></p><?php endif; ?>
        </div>
      <?php endforeach; ?>

      <button class="btn btn--primary btn--block-mobile" type="submit">更新密碼</button>
    </form>
  </section>
</div>
<?php require __DIR__ . '/../../app/views/footer.php'; ?>
