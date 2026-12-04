<?php
/**
 * 前台共用頁首
 * 需要變數：$pageTitle；可選：$bodyClass、$FLASH
 */
$current = basename($_SERVER['SCRIPT_NAME'] ?? '');
?>
<!DOCTYPE html>
<html lang="zh-Hant">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= e($pageTitle ?? '') ?> | new-VOTE</title>
  <link rel="stylesheet" href="<?= url('assets/css/style.css') ?>">
</head>
<body class="<?= e($bodyClass ?? '') ?>">
<a class="skip-link" href="#main">跳到主要內容</a>

<header class="site-header">
  <div class="container site-header__inner">
    <a class="logo" href="<?= url('index.php') ?>"><span class="logo__mark" aria-hidden="true">✓</span>new-VOTE</a>

    <nav class="site-nav" aria-label="主選單">
      <a href="<?= url('index.php') ?>" <?= $current === 'index.php' ? 'aria-current="page"' : '' ?>>投票列表</a>

      <?php if ($CURRENT_USER): ?>
        <details class="user-menu">
          <summary><?= e($CURRENT_USER['nickname']) ?></summary>
          <div class="user-menu__panel">
            <a href="<?= url('member/profile.php') ?>">會員資料</a>
            <a href="<?= url('member/history.php') ?>">我的投票紀錄</a>
            <?php if ($CURRENT_USER['role'] === 'admin'): ?>
              <a href="<?= url('admin/index.php') ?>">管理後台</a>
            <?php endif; ?>
            <a href="<?= url('logout.php') ?>">登出</a>
          </div>
        </details>
      <?php else: ?>
        <a href="<?= url('login.php') ?>" <?= $current === 'login.php' ? 'aria-current="page"' : '' ?>>登入</a>
        <a class="btn btn--primary btn--sm" href="<?= url('register.php') ?>">註冊</a>
      <?php endif; ?>
    </nav>
  </div>
</header>

<?php require __DIR__ . '/flash.php'; ?>

<main id="main" class="site-main">
