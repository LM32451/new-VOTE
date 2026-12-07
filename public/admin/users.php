<?php
declare(strict_types=1);

$ROOT = '../';
require __DIR__ . '/../../app/bootstrap.php';

require_admin('admin/users.php');

/* 停用 / 啟用會員（管理員帳號不可在此停用） */
if ($IS_POST) {
    $action = $_POST['action'] ?? '';
    $target = db_row('SELECT id, username, role, status FROM users WHERE id = ?', [(int) ($_POST['id'] ?? 0)]);
    $back   = 'users.php' . (($_SERVER['QUERY_STRING'] ?? '') !== '' ? '?' . $_SERVER['QUERY_STRING'] : '');

    if (!$target || $target['role'] !== 'member' || !in_array($action, ['disable', 'enable'], true)) {
        flash('error', '無法執行此操作。');
    } else {
        $newStatus = $action === 'disable' ? 'disabled' : 'active';
        if ($target['status'] !== $newStatus) {
            db_query('UPDATE users SET status = ? WHERE id = ?', [$newStatus, $target['id']]);
            admin_log('user.' . $action, 'user', (int) $target['id'], ['username' => $target['username']]);
        }
        flash('success', ($action === 'disable' ? '已停用會員「' : '已啟用會員「') . $target['username'] . '」。');
    }
    redirect($back);
}

$keyword = trim((string) ($_GET['q'] ?? ''));
$sql = 'SELECT id, username, email, nickname, role, status, created_at, last_login_at FROM users';
$params = [];
if ($keyword !== '') {
    $sql .= ' WHERE username LIKE ? OR email LIKE ? OR nickname LIKE ?';
    $params = array_fill(0, 3, like_escape($keyword));
}
$users = db_query($sql . " ORDER BY role = 'admin' DESC, id DESC", $params)->fetchAll();

$pageTitle = '會員管理';
$adminNav  = 'users';
require __DIR__ . '/../../app/views/admin_header.php';
?>
<div class="admin-head">
  <h1>會員管理</h1>
</div>

<form class="toolbar" method="get" role="search">
  <div class="search">
    <label class="visually-hidden" for="q">搜尋會員</label>
    <input class="input" type="search" id="q" name="q" value="<?= e($keyword) ?>" placeholder="帳號、Email 或暱稱">
    <button class="btn btn--secondary" type="submit">🔍 搜尋</button>
  </div>
</form>

<div class="card table-wrap">
  <table class="table">
    <thead>
      <tr>
        <th scope="col">帳號</th>
        <th scope="col">暱稱</th>
        <th scope="col">Email</th>
        <th scope="col">身分</th>
        <th scope="col">狀態</th>
        <th scope="col">註冊時間</th>
        <th scope="col">最後登入</th>
        <th scope="col">操作</th>
      </tr>
    </thead>
    <tbody>
      <?php foreach ($users as $u): ?>
        <tr>
          <td><?= e($u['username']) ?></td>
          <td><?= e($u['nickname']) ?></td>
          <td><?= e($u['email']) ?></td>
          <td><?= $u['role'] === 'admin' ? '管理員' : '會員' ?></td>
          <td>
            <?= $u['status'] === 'active'
                ? '<span class="badge badge--published">正常</span>'
                : '<span class="badge badge--unpublished">已停用</span>' ?>
          </td>
          <td class="text-small nowrap"><?= fmt_dt($u['created_at']) ?></td>
          <td class="text-small nowrap"><?= fmt_dt($u['last_login_at']) ?></td>
          <td class="actions">
            <?php if ($u['role'] === 'admin'): ?>
              <span class="text-small text-secondary">—</span>
            <?php else: ?>
              <form method="post" class="inline-form">
                <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                <input type="hidden" name="id" value="<?= $u['id'] ?>">
                <?php if ($u['status'] === 'active'): ?>
                  <button class="link-btn link-btn--danger" name="action" value="disable"
                          data-confirm="確定要停用「<?= e($u['username']) ?>」嗎？停用後該會員將無法登入。">停用</button>
                <?php else: ?>
                  <button class="link-btn" name="action" value="enable">啟用</button>
                <?php endif; ?>
              </form>
            <?php endif; ?>
          </td>
        </tr>
      <?php endforeach; ?>
      <?php if (!$users): ?>
        <tr><td colspan="8" class="empty">找不到符合的會員。</td></tr>
      <?php endif; ?>
    </tbody>
  </table>
</div>
<?php require __DIR__ . '/../../app/views/admin_footer.php'; ?>
