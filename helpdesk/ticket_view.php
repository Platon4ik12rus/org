<?php
require_once __DIR__ . '/../inc/bootstrap.php';
$user = auth_require_login();

$id = (int) ($_GET['id'] ?? 0);
$ticket = ticket_by_id($id);

if (!$ticket || !auth_can_view_ticket($user, $ticket)) {
    http_response_code(404);
    echo 'Заявка не найдена';
    exit;
}

$error = '';
$ok = flash_get('ok');

// смена статуса (менеджер / админ)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'status') {
    if (!auth_is_staff($user)) {
        $error = 'Недостаточно прав';
    } else {
        $newStatus = $_POST['status'] ?? '';
        if (in_array($newStatus, ['new', 'in_progress', 'done', 'rejected'], true)) {
            $st = db()->prepare('UPDATE tickets SET status = ? WHERE id = ?');
            $st->execute([$newStatus, $id]);
            notify_user((int) $ticket['user_id'], 'Статус заявки №' . $id . ': «' . status_label($newStatus) . '»', $id);
            flash_set('ok', 'Статус обновлён');
            header('Location: ' . url('helpdesk/ticket_view.php?id=' . $id));
            exit;
        }
    }
}

// комментарий
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'comment') {
    $body = trim($_POST['body'] ?? '');
    if ($body === '') {
        $error = 'Введите текст комментария';
    } else {
        $st = db()->prepare('INSERT INTO comments (ticket_id, user_id, body) VALUES (?, ?, ?)');
        $st->execute([$id, $user['id'], $body]);

        $msg = $user['full_name'] . ' прокомментировал заявку №' . $id;
        if ((int) $ticket['user_id'] === (int) $user['id']) {
            notify_managers($msg, $id);
        } else {
            notify_user((int) $ticket['user_id'], $msg, $id);
        }

        flash_set('ok', 'Комментарий добавлен');
        header('Location: ' . url('helpdesk/ticket_view.php?id=' . $id) . '#comments');
        exit;
    }
}

$ticket = ticket_by_id($id);
$st = db()->prepare('SELECT c.*, u.full_name FROM comments c JOIN users u ON u.id = c.user_id WHERE c.ticket_id = ? ORDER BY c.id');
$st->execute([$id]);
$comments = $st->fetchAll();

$nav = 'tickets';
$pageTitle = 'Заявка №' . $id;
require __DIR__ . '/../inc/header_helpdesk.php';
?>

  <section class="card">
    <p class="back-link"><a href="<?php echo h(url('helpdesk/tickets.php')); ?>">← К списку</a></p>
    <h2>Заявка №<?php echo (int) $ticket['id']; ?></h2>

    <?php if ($ok): ?>
    <p class="msg msg-ok"><?php echo h($ok); ?></p>
    <?php endif; ?>
    <?php if ($error): ?>
    <p class="msg msg-error"><?php echo h($error); ?></p>
    <?php endif; ?>

    <dl class="ticket-meta">
      <dt>Тема</dt>
      <dd><?php echo h($ticket['title']); ?></dd>
      <dt>Автор</dt>
      <dd><?php echo h($ticket['author_name']); ?> (<?php echo h($ticket['author_email']); ?>)</dd>
      <dt>Статус</dt>
      <dd><span class="status-pill status-<?php echo h($ticket['status']); ?>"><?php echo h(status_label($ticket['status'])); ?></span></dd>
      <dt>Приоритет</dt>
      <dd><span class="prio prio-<?php echo h($ticket['priority']); ?>"><?php echo h(priority_label($ticket['priority'])); ?></span></dd>
      <dt>Создана</dt>
      <dd><?php echo h(date('d.m.Y H:i', strtotime($ticket['created_at']))); ?></dd>
    </dl>

    <div class="ticket-body">
      <h3>Описание</h3>
      <p><?php echo nl2br(h($ticket['description'])); ?></p>
    </div>

    <?php if (auth_is_staff($user)): ?>
    <form method="post" class="status-form">
      <input type="hidden" name="action" value="status">
      <label>
        Изменить статус:
        <select name="status">
          <?php foreach (['new', 'in_progress', 'done', 'rejected'] as $s): ?>
          <option value="<?php echo h($s); ?>" <?php echo $ticket['status'] === $s ? 'selected' : ''; ?>><?php echo h(status_label($s)); ?></option>
          <?php endforeach; ?>
        </select>
      </label>
      <button type="submit" class="btn btn-sm btn-primary">Сохранить</button>
    </form>
    <?php endif; ?>
  </section>

  <section class="card" id="comments">
    <h2>Комментарии (<?php echo count($comments); ?>)</h2>

    <?php if (count($comments) === 0): ?>
    <p class="empty">Комментариев пока нет.</p>
    <?php else: ?>
    <ul class="comment-list">
      <?php foreach ($comments as $c): ?>
      <li>
        <p class="comment-head"><strong><?php echo h($c['full_name']); ?></strong>
          <time><?php echo h(date('d.m.Y H:i', strtotime($c['created_at']))); ?></time></p>
        <p><?php echo nl2br(h($c['body'])); ?></p>
      </li>
      <?php endforeach; ?>
    </ul>
    <?php endif; ?>

    <form method="post" class="form comment-form">
      <input type="hidden" name="action" value="comment">
      <label>
        <span>Ваш комментарий</span>
        <textarea name="body" rows="4" required></textarea>
      </label>
      <button type="submit" class="btn btn-primary">Отправить</button>
    </form>
  </section>

<?php require __DIR__ . '/../inc/footer.php'; ?>
