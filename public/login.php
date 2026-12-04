<?php
declare(strict_types=1);

$ROOT = '';
require __DIR__ . '/../app/bootstrap.php';

$redirect = (string) ($_GET['redirect'] ?? $_POST['redirect'] ?? '');
$account  = '';
$error    = '';

/* 示範：只檢查欄位是否填寫（帳密驗證、5 次失敗鎖定 15 分鐘待串接後端） */
if ($IS_POST) {
    $account  = trim((string) ($_POST['account'] ?? ''));
    $password = (string) ($_POST['password'] ?? '');

    if ($account === '' || $password === '') {
        $error = '請輸入帳號（或 Email）與密碼。';
        $FLASH = ['type' => 'error', 'msg' => $error];
    } else {
        $FLASH = ['type' => 'info', 'msg' => '示範模式尚未串接登入，請使用頁面下方的示範列切換為「會員」或「管理員」。'];
    }
} elseif ($redirect !== '') {
    $FLASH = ['type' => 'info', 'msg' => '請先登入會員，登入後會帶你回到原本的頁面。'];
}

$pageTitle = '登入';
require __DIR__ . '/../app/views/header.php';
?>
<div class="container auth page">
  <div class="card auth__card">
    <h1>登入</h1>

    <form method="post" class="form" novalidate data-validate>
      <input type="hidden" name="csrf_token" value="">
      <input type="hidden" name="redirect" value="<?= e($redirect) ?>">

      <div class="field">
        <label for="account">帳號或 Email <span class="req">*</span></label>
        <input class="input" type="text" id="account" name="account" value="<?= e($account) ?>"
               required autocomplete="username" <?= $error ? 'aria-invalid="true"' : '' ?>>
      </div>

      <div class="field">
        <label for="password">密碼 <span class="req">*</span></label>
        <input class="input" type="password" id="password" name="password"
               required autocomplete="current-password" <?= $error ? 'aria-invalid="true"' : '' ?>>
      </div>

      <?php if ($error): ?><p class="field__error"><?= e($error) ?></p><?php endif; ?>

      <button class="btn btn--primary btn--block" type="submit">登入</button>
    </form>

    <p class="auth__switch">還沒有帳號？<a href="register.php<?= $redirect ? '?redirect=' . urlencode($redirect) : '' ?>">立即註冊</a></p>
  </div>
</div>
<?php require __DIR__ . '/../app/views/footer.php'; ?>
