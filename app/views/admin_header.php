<?php
/**
 * 後台共用頁首（含側邊欄與權限檢查）
 * 需要變數：$pageTitle、$adminNav（目前所在選單：dashboard|polls|poll_new|users|logs）
 */
$isAdmin = $CURRENT_USER && $CURRENT_USER['role'] === 'admin';
$navItems = [
    'dashboard' => ['index.php', '儀表板'],
    'polls'     => ['polls.php', '投票管理'],
    'poll_new'  => ['poll_edit.php', '＋ 新增投票'],
    'users'     => ['users.php', '會員管理'],
    'logs'      => ['logs.php', '操作紀錄'],
];
?>
<!DOCTYPE html>
<html lang="zh-Hant">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= e($pageTitle ?? '') ?> | new-VOTE 管理後台</title>
  <link rel="stylesheet" href="<?= url('assets/css/style.css') ?>">
</head>
<body class="admin no-js">
<?php if (!$isAdmin): ?>
  <main class="container narrow page">
    <div class="card empty-state">
      <h1>權限不足</h1>
      <p>此頁面僅限管理員使用，請以管理員帳號登入。</p>
      <p><a class="btn btn--primary" href="<?= url('login.php') ?>">前往登入</a></p>
    </div>
  </main>
</body>
</html>
<?php exit; endif; ?>

<a class="skip-link" href="#main">跳到主要內容</a>
<div class="admin-layout">
  <aside class="admin-sidebar" data-sidebar>
    <div class="admin-sidebar__head">
      <a class="logo logo--light" href="<?= url('admin/index.php') ?>"><span class="logo__mark" aria-hidden="true">✓</span>new-VOTE</a>
      <span class="admin-sidebar__sub">管理後台</span>
      <button type="button" class="admin-sidebar__toggle" aria-expanded="false" aria-controls="admin-nav" data-sidebar-toggle>
        <span aria-hidden="true">☰</span><span class="visually-hidden">選單</span>
      </button>
    </div>
    <nav id="admin-nav" class="admin-nav" aria-label="後台選單">
      <?php foreach ($navItems as $key => [$href, $label]): ?>
        <a href="<?= url('admin/' . $href) ?>" <?= ($adminNav ?? '') === $key ? 'aria-current="page"' : '' ?>><?= $label ?></a>
      <?php endforeach; ?>
      <hr>
      <a href="<?= url('index.php') ?>">回到前台</a>
      <a href="<?= url('logout.php') ?>">登出</a>
    </nav>
  </aside>

  <div class="admin-content">
    <?php require __DIR__ . '/flash.php'; ?>
    <main id="main" class="admin-main">
