<?php
require_once __DIR__ . '/../inc/bootstrap.php';
$user = auth_require_login();

$filter = $_GET['status'] ?? '';
$allowedStatus = ['new', 'in_progress', 'done', 'rejected'];

$sql = 'SELECT t.*, u.full_name AS author_name FROM tickets t JOIN users u ON u.id = t.user_id';
$params = [];

if (!auth_is_staff($user)) {
    $sql .= ' WHERE t.user_id = ?';
    $params[] = $user['id'];
} else {
    $sql .= ' WHERE 1=1';
}

if ($filter !== '' && in_array($filter, $allowedStatus, true)) {
    $sql .= ' AND t.status = ?';
    $params[] = $filter;
}

$sql .= ' ORDER BY t.id DESC';

$st = db()->prepare($sql);
$st->execute($params);
$tickets = $st->fetchAll();

$nav = 'tickets';
$pageTitle = 'Список заявок';
$ok = flash_get('ok');
require __DIR__ . '/../inc/header_helpdesk.php';
?>

  <section class="card">
    <div class="card-head-row">
      <h2>Заявки</h2>
      <a href="<?php echo h(url('helpdesk/ticket_new.php')); ?>" class="btn btn-primary btn-sm">+ Создать</a>
    </div>

    <?php if ($ok): ?>
    <p class="msg msg-ok"><?php echo h($ok); ?></p>
    <?php endif; ?>

    <?php if (auth_is_staff($user)): ?>
    <form method="get" class="filter-bar">
      <label>
        Статус:
        <select name="status" onchange="this.form.submit()">
          <option value="">Все</option>
          <?php foreach ($allowedStatus as $s): ?>
          <option value="<?php echo h($s); ?>" <?php echo $filter === $s ? 'selected' : ''; ?>><?php echo h(status_label($s)); ?></option>
          <?php endforeach; ?>
        </select>
      </label>
    </form>
    <?php endif; ?>

    <?php if (count($tickets) === 0): ?>
    <p class="empty">Заявок пока нет. <a href="<?php echo h(url('helpdesk/ticket_new.php')); ?>">Создайте первую</a>.</p>
    <?php else: ?>
    <div class="table-wrap">
      <table class="data-table">
        <thead>
          <tr>
            <th>№</th>
            <th>Тема</th>
            <?php if (auth_is_staff($user)): ?><th>Автор</th><?php endif; ?>
            <th>Статус</th>
            <th>Приоритет</th>
            <th>Дата</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($tickets as $t): ?>
          <tr>
            <td><a href="<?php echo h(url('helpdesk/ticket_view.php?id=' . (int) $t['id'])); ?>">#<?php echo (int) $t['id']; ?></a></td>
            <td><a href="<?php echo h(url('helpdesk/ticket_view.php?id=' . (int) $t['id'])); ?>"><?php echo h($t['title']); ?></a></td>
            <?php if (auth_is_staff($user)): ?><td><?php echo h($t['author_name']); ?></td><?php endif; ?>
            <td><span class="status-pill status-<?php echo h($t['status']); ?>"><?php echo h(status_label($t['status'])); ?></span></td>
            <td><span class="prio prio-<?php echo h($t['priority']); ?>"><?php echo h(priority_label($t['priority'])); ?></span></td>
            <td><?php echo h(date('d.m.Y H:i', strtotime($t['created_at']))); ?></td>
          </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
    <?php endif; ?>
  </section>

<?php require __DIR__ . '/../inc/footer.php'; ?>
