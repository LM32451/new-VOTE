<?php
declare(strict_types=1);

$ROOT = '../';
require __DIR__ . '/../../app/bootstrap.php';

require_admin('admin/logs.php');

$action = array_key_exists($_GET['action'] ?? '', $ACTION_LABELS) ? $_GET['action'] : '';

/* 對象名稱：投票標題 / 會員帳號；已刪除的投票改用紀錄當時存下的標題 */
$logs = db_query(
    "SELECT l.created_at, l.action, l.ip_hash, a.username AS admin,
            COALESCE(p.title, u.username,
                     JSON_VALUE(l.detail, '$.title'), JSON_VALUE(l.detail, '$.username'),
                     CONCAT(l.target_type, ' #', l.target_id)) AS target
     FROM admin_logs l
     JOIN users a ON a.id = l.admin_id
     LEFT JOIN polls p ON l.target_type = 'poll' AND p.id = l.target_id
     LEFT JOIN users u ON l.target_type = 'user' AND u.id = l.target_id
     " . ($action !== '' ? 'WHERE l.action = ?' : '') . "
     ORDER BY l.created_at DESC, l.id DESC
     LIMIT 200",
    $action !== '' ? [$action] : []
)->fetchAll();
foreach ($logs as &$l) {
    $l['ip'] = substr((string) $l['ip_hash'], 0, 12);   // 只存雜湊，顯示前 12 碼供比對
}
unset($l);

$pageTitle = '操作紀錄';
$adminNav  = 'logs';
require __DIR__ . '/../../app/views/admin_header.php';
?>
<div class="admin-head">
  <h1>操作紀錄</h1>
</div>

<form class="toolbar" method="get">
  <div class="field field--inline">
    <label for="action">動作</label>
    <select class="input" id="action" name="action" data-autosubmit>
      <option value="">全部</option>
      <?php foreach ($ACTION_LABELS as $k => $v): ?>
        <option value="<?= $k ?>" <?= $action === $k ? 'selected' : '' ?>><?= $v ?></option>
      <?php endforeach; ?>
    </select>
  </div>
  <noscript><button class="btn btn--secondary" type="submit">篩選</button></noscript>
</form>

<div class="card table-wrap">
  <table class="table">
    <thead>
      <tr>
        <th scope="col">時間</th>
        <th scope="col">管理員</th>
        <th scope="col">動作</th>
        <th scope="col">對象</th>
        <th scope="col">IP（雜湊）</th>
      </tr>
    </thead>
    <tbody>
      <?php foreach ($logs as $l): ?>
        <tr>
          <td class="text-small nowrap"><?= fmt_dt($l['created_at']) ?></td>
          <td><?= e($l['admin']) ?></td>
          <td><?= e($ACTION_LABELS[$l['action']] ?? $l['action']) ?></td>
          <td><?= e($l['target']) ?></td>
          <td class="text-small text-secondary"><?= e($l['ip']) ?></td>
        </tr>
      <?php endforeach; ?>
      <?php if (!$logs): ?>
        <tr><td colspan="5" class="empty">沒有紀錄。</td></tr>
      <?php endif; ?>
    </tbody>
  </table>
</div>
<?php require __DIR__ . '/../../app/views/admin_footer.php'; ?>
