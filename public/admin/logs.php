<?php
declare(strict_types=1);

$ROOT = '../';
require __DIR__ . '/../../app/bootstrap.php';

$action = array_key_exists($_GET['action'] ?? '', $ACTION_LABELS) ? $_GET['action'] : '';
$logs = array_filter($ADMIN_LOGS, fn($l) => $action === '' || $l['action'] === $action);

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
        <th scope="col">IP</th>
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
