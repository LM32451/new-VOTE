<?php
declare(strict_types=1);

$ROOT = '';
require __DIR__ . '/../app/bootstrap.php';

$redirect = safe_redirect_path((string) ($_POST['redirect'] ?? $_GET['redirect'] ?? ''));
$old = ['username' => '', 'email' => '', 'nickname' => ''];
$errors = [];

if ($CURRENT_USER && !$IS_POST) {
    redirect($redirect ?: 'index.php');
}

/* 欄位驗證 → 檢查帳號 / Email 是否重複 → 建立會員並自動登入 */
if ($IS_POST) {
    $old = [
        'username' => trim((string) ($_POST['username'] ?? '')),
        'email'    => trim((string) ($_POST['email'] ?? '')),
        'nickname' => trim((string) ($_POST['nickname'] ?? '')),
    ];
    $password = (string) ($_POST['password'] ?? '');
    $confirm  = (string) ($_POST['password_confirm'] ?? '');

    if (!preg_match('/^\w{4,20}$/', $old['username'])) {
        $errors['username'] = '帳號需為 4–20 個字元，只能使用英文、數字與底線。';
    }
    if (!filter_var($old['email'], FILTER_VALIDATE_EMAIL)) {
        $errors['email'] = '請輸入正確的 Email 格式。';
    }
    if ($old['nickname'] === '' || mb_strlen($old['nickname']) > 30) {
        $errors['nickname'] = '請輸入暱稱（最多 30 字）。';
    }
    if (!password_ok($password)) {
        $errors['password'] = '密碼至少 8 碼，且需同時包含英文與數字。';
    }
    if ($password !== $confirm) {
        $errors['password_confirm'] = '兩次輸入的密碼不一致。';
    }

    if (!isset($errors['username']) && db_value('SELECT 1 FROM users WHERE username = ?', [$old['username']])) {
        $errors['username'] = '此帳號已被使用，請換一個。';
    }
    if (!isset($errors['email']) && db_value('SELECT 1 FROM users WHERE email = ?', [$old['email']])) {
        $errors['email'] = '此 Email 已註冊過，請直接登入。';
    }

    if (!$errors) {
        try {
            db_query(
                'INSERT INTO users (username, email, password_hash, nickname) VALUES (?, ?, ?, ?)',
                [$old['username'], $old['email'], password_hash($password, PASSWORD_DEFAULT), $old['nickname']]
            );
            login_user((int) db()->lastInsertId());
            flash('success', '註冊成功！歡迎加入，' . $old['nickname'] . '。');
            redirect($redirect ?: 'index.php');
        } catch (PDOException $e) {
            if (!is_duplicate_error($e)) {
                throw $e;
            }
            // 同時有人用了相同帳號或 Email
            $errors['username'] = '帳號或 Email 已被使用，請重新確認。';
        }
    }

    $FLASH = ['type' => 'error', 'msg' => '註冊資料有誤，請檢查標示紅色的欄位。'];
}

/** 欄位錯誤樣式與訊息 */
function field_error(array $errors, string $name): string
{
    return isset($errors[$name]) ? '<p class="field__error" id="' . $name . '-error">' . e($errors[$name]) . '</p>' : '';
}
function invalid_attrs(array $errors, string $name): string
{
    return isset($errors[$name]) ? 'aria-invalid="true" aria-describedby="' . $name . '-error"' : '';
}

$pageTitle = '註冊會員';
require __DIR__ . '/../app/views/header.php';
?>
<div class="container auth page">
  <div class="card auth__card">
    <h1>註冊會員</h1>
    <p class="text-secondary">註冊後即可參加會員限定投票，並查看自己的投票紀錄。</p>

    <form method="post" class="form" novalidate data-validate>
      <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
      <input type="hidden" name="redirect" value="<?= e($redirect) ?>">

      <div class="field">
        <label for="username">帳號 <span class="req">*</span></label>
        <input class="input" type="text" id="username" name="username" value="<?= e($old['username']) ?>"
               required pattern="\w{4,20}" autocomplete="username" <?= invalid_attrs($errors, 'username') ?>>
        <p class="field__hint">4–20 個字元，英文、數字或底線</p>
        <?= field_error($errors, 'username') ?>
      </div>

      <div class="field">
        <label for="email">Email <span class="req">*</span></label>
        <input class="input" type="email" id="email" name="email" value="<?= e($old['email']) ?>"
               required autocomplete="email" <?= invalid_attrs($errors, 'email') ?>>
        <?= field_error($errors, 'email') ?>
      </div>

      <div class="field">
        <label for="nickname">暱稱 <span class="req">*</span></label>
        <input class="input" type="text" id="nickname" name="nickname" value="<?= e($old['nickname']) ?>"
               required maxlength="30" autocomplete="nickname" <?= invalid_attrs($errors, 'nickname') ?>>
        <?= field_error($errors, 'nickname') ?>
      </div>

      <div class="field">
        <label for="password">密碼 <span class="req">*</span></label>
        <input class="input" type="password" id="password" name="password"
               required minlength="8" autocomplete="new-password" <?= invalid_attrs($errors, 'password') ?>>
        <p class="field__hint">至少 8 碼，需同時包含英文與數字</p>
        <?= field_error($errors, 'password') ?>
      </div>

      <div class="field">
        <label for="password_confirm">確認密碼 <span class="req">*</span></label>
        <input class="input" type="password" id="password_confirm" name="password_confirm"
               required autocomplete="new-password" data-match="password" <?= invalid_attrs($errors, 'password_confirm') ?>>
        <?= field_error($errors, 'password_confirm') ?>
      </div>

      <button class="btn btn--primary btn--block" type="submit">註冊</button>
    </form>

    <p class="auth__switch">已經有帳號了？<a href="login.php<?= $redirect ? '?redirect=' . urlencode($redirect) : '' ?>">登入</a></p>
  </div>
</div>
<?php require __DIR__ . '/../app/views/footer.php'; ?>
