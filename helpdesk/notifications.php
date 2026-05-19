<?php
require_once __DIR__ . '/../inc/bootstrap.php';
$user = auth_require_login();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['read_all'])) {
    $st = db()->prepare('UPDATE notifications SET is_read = 1 WHERE user_id = ?');
    $st->execute([$user['id']]);
    flash_set('ok', 'Все уведомления отмечены прочитанными');
    header('Location: ' . url('helpdesk/notifications.php'));
    exit;
}

if (isset($_GET['read'])) {
    $nid = (int) $_GET['read'];
    $st = db()->prepare('UPDATE notifications SET is_read = 1 WHERE id = ? AND user_id = ?');
    $st->execute([$nid, $user['id']]);
}

$st = db()->prepare('SELECT n.*, t.title AS ticket_title FROM notifications n
    LEFT JOIN tickets t ON t.id = n.ticket_id
    WHERE n.user_id = ? ORDER BY n.id DESC LIMIT 100');
$st->execute([$user['id']]);
$items = $st->fetchAll();

$nav = 'notify';
$pageTitle = 'Уведомления';
$ok = flash_get('ok');
require __DIR__ . '/../inc/header_helpdesk.php';
?>

  <section class="card">
    <div class="card-head-row">
      <h2>Уведомления</h2>
      <?php if (count($items) > 0): ?>
      <form method="post" class="inline-form">
        <button type="submit" name="read_all" value="1" class="btn btn-ghost btn-sm">Прочитать все</button>
      </form>
      <?php endif; ?>
    </div>

    <?php if ($ok): ?>
    <p class="msg msg-ok"><?php echo h($ok); ?></p>
    <?php endif; ?>

    <?php if (count($items) === 0): ?>
    <p class="empty">Новых уведомлений нет.</p>
    <?php else: ?>
    <ul class="notify-list">
      <?php foreach ($items as $n): ?>
      <li class="<?php echo $n['is_read'] ? 'read' : 'unread'; ?>">
        <p><?php echo h($n['message']); ?></p>
        <p class="notify-meta">
          <time><?php echo h(date('d.m.Y H:i', strtotime($n['created_at']))); ?></time>
          <?php if ($n['ticket_id']): ?>
          — <a href="<?php echo h(url('helpdesk/ticket_view.php?id=' . (int) $n['ticket_id'])); ?>">Заявка №<?php echo (int) $n['ticket_id']; ?></a>
          <?php endif; ?>
          <?php if (!$n['is_read']): ?>
          — <a href="?read=<?php echo (int) $n['id']; ?>">Отметить прочитанным</a>
          <?php endif; ?>
        </p>
      </li>
      <?php endforeach; ?>
    </ul>
    <?php endif; ?>
  </section>

<?php require __DIR__ . '/../inc/footer.php'; ?>
