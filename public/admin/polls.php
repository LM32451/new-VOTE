<?php
declare(strict_types=1);

$ROOT = '../';
require __DIR__ . '/../../app/bootstrap.php';

require_admin('admin/polls.php');

/* 上架 / 下架 / 刪除，完成後導回列表（保留篩選條件） */
if ($IS_POST) {
    $target = find_poll((int) ($_POST['id'] ?? 0));
    $back   = 'polls.php' . (($_SERVER['QUERY_STRING'] ?? '') !== '' ? '?' . $_SERVER['QUERY_STRING'] : '');
    if (!$target) {
        flash('error', '找不到這個投票。');
        redirect($back);
    }
    $id    = $target['id'];
    $title = '「' . $target['title'] . '」';
    $log   = ['title' => $target['title']];

    switch ($_POST['action'] ?? '') {
        case 'publish':
            if ($target['status'] === 'published') {
                flash('info', "{$title}已經是上架狀態。");
            } elseif (count($target['options']) < 2) {
                flash('error', "{$title}至少需要 2 個選項才能上架。");
            } elseif (strtotime($target['end_at']) <= strtotime($target['start_at'])) {
                flash('error', "{$title}的結束時間必須晚於開始時間。");
            } else {
                db_query("UPDATE polls SET status = 'published', published_at = NOW() WHERE id = ?", [$id]);
                admin_log('poll.publish', 'poll', $id, $log);
                flash('success', "已上架{$title}。");
            }
            break;

        case 'unpublish':
            if ($target['status'] !== 'published') {
                flash('info', "{$title}目前不是上架狀態。");
            } else {
                db_query("UPDATE polls SET status = 'unpublished' WHERE id = ?", [$id]);
                admin_log('poll.unpublish', 'poll', $id, $log);
                flash('success', "已下架{$title}。");
            }
            break;

        case 'delete':
            try {
                $deleted = db_transaction(function (PDO $pdo) use ($id) {
                    // 鎖定該投票後再確認沒有選票，避免刪除途中有人投票
                    $pdo->prepare('SELECT id FROM polls WHERE id = ? FOR UPDATE')->execute([$id]);
                    if (poll_has_votes($id)) {
                        return false;
                    }
                    $pdo->prepare('DELETE FROM polls WHERE id = ?')->execute([$id]);   // 選項由外鍵 CASCADE 一併刪除
                    return true;
                });
            } catch (PDOException $e) {
                $deleted = false;   // 例如選項已被投票（外鍵 RESTRICT）
            }
            if ($deleted) {
                admin_log('poll.delete', 'poll', $id, $log);
                flash('success', "已刪除{$title}。");
            } else {
                flash('error', '已有投票紀錄的投票無法刪除，請改用下架。');
            }
            break;
    }
    redirect($back);
}

$status  = in_array($_GET['status'] ?? '', ['draft', 'published', 'unpublished'], true) ? $_GET['status'] : '';
$keyword = trim((string) ($_GET['q'] ?? ''));

$where  = [];
$params = [];
if ($status !== '') {
    $where[]  = 'p.status = ?';
    $params[] = $status;
}
if ($keyword !== '') {
    $where[]  = 'p.title LIKE ?';
    $params[] = like_escape($keyword);
}
$polls = list_polls(implode(' AND ', $where), $params, 'p.id DESC');

$pageTitle = '投票管理';
$adminNav  = 'polls';
require __DIR__ . '/../../app/views/admin_header.php';
?>
<div class="admin-head">
  <h1>投票管理</h1>
  <a class="btn btn--primary" href="poll_edit.php">＋ 新增投票</a>
</div>

<form class="toolbar" method="get" role="search">
  <div class="field field--inline">
    <label for="status">狀態</label>
    <select class="input" id="status" name="status" data-autosubmit>
      <option value="">全部</option>
      <?php foreach (['draft' => '草稿', 'published' => '已上架', 'unpublished' => '已下架'] as $k => $v): ?>
        <option value="<?= $k ?>" <?= $status === $k ? 'selected' : '' ?>><?= $v ?></option>
      <?php endforeach; ?>
    </select>
  </div>
  <div class="search">
    <label class="visually-hidden" for="q">搜尋標題</label>
    <input class="input" type="search" id="q" name="q" value="<?= e($keyword) ?>" placeholder="搜尋標題">
    <button class="btn btn--secondary" type="submit">🔍 搜尋</button>
  </div>
</form>

<div class="card table-wrap">
  <table class="table">
    <thead>
      <tr>
        <th scope="col">標題</th>
        <th scope="col">類型</th>
        <th scope="col">狀態</th>
        <th scope="col">期間</th>
        <th scope="col" class="num">參與人數</th>
        <th scope="col">操作</th>
      </tr>
    </thead>
    <tbody>
      <?php foreach ($polls as $p): ?>
        <tr>
          <td>
            <strong><?= e($p['title']) ?></strong>
            <?php if ($p['status'] === 'published'): ?><div><?= phase_badge(poll_phase($p)) ?></div><?php endif; ?>
          </td>
          <td><?= type_badge($p['vote_type']) ?><div class="text-small text-secondary"><?= $p['is_multiple'] ? '多選' : '單選' ?></div></td>
          <td><?= status_badge($p['status']) ?></td>
          <td class="text-small nowrap"><?= fmt_dt($p['start_at']) ?><br>～ <?= fmt_dt($p['end_at']) ?></td>
          <td class="num"><?= number_format($p['voters']) ?></td>
          <td class="actions">
            <a href="poll_edit.php?id=<?= $p['id'] ?>">編輯</a>
            <a href="poll_result.php?id=<?= $p['id'] ?>">結果</a>

            <form method="post" class="inline-form">
              <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
              <input type="hidden" name="id" value="<?= $p['id'] ?>">
              <?php if ($p['status'] === 'published'): ?>
                <button class="link-btn link-btn--danger" name="action" value="unpublish"
                        data-confirm="確定要下架「<?= e($p['title']) ?>」嗎？下架後前台將無法看到與投票。">下架</button>
              <?php else: ?>
                <button class="link-btn" name="action" value="publish">上架</button>
              <?php endif; ?>

              <?php if ($p['voters'] === 0): ?>
                <button class="link-btn link-btn--danger" name="action" value="delete"
                        data-confirm="確定要刪除「<?= e($p['title']) ?>」嗎？此動作無法復原。">刪除</button>
              <?php else: ?>
                <button class="link-btn" type="button" disabled title="已有投票紀錄，無法刪除">刪除</button>
              <?php endif; ?>
            </form>
          </td>
        </tr>
      <?php endforeach; ?>
      <?php if (!$polls): ?>
        <tr><td colspan="6" class="empty">沒有符合條件的投票。</td></tr>
      <?php endif; ?>
    </tbody>
  </table>
</div>
<?php require __DIR__ . '/../../app/views/admin_footer.php'; ?>
