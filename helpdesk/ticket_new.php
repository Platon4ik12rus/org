<?php
require_once __DIR__ . '/../inc/bootstrap.php';
$user = auth_require_login();

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title = trim($_POST['title'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $priority = $_POST['priority'] ?? 'normal';

    if ($title === '' || $description === '') {
        $error = 'Укажите тему и описание заявки';
    } else {
        if (!in_array($priority, ['low', 'normal', 'high'], true)) {
            $priority = 'normal';
        }

        $st = db()->prepare('INSERT INTO tickets (user_id, title, description, priority) VALUES (?, ?, ?, ?)');
        $st->execute([$user['id'], $title, $description, $priority]);
        $id = (int) db()->lastInsertId();

        notify_managers('Новая заявка №' . $id . ': ' . $title, $id);
        notify_user($user['id'], 'Ваша заявка №' . $id . ' зарегистрирована', $id);

        flash_set('ok', 'Заявка №' . $id . ' создана');
        header('Location: ' . url('helpdesk/ticket_view.php?id=' . $id));
        exit;
    }
}

$nav = 'new';
$pageTitle = 'Новая заявка';
require __DIR__ . '/../inc/header_helpdesk.php';
$p = $_POST['priority'] ?? 'normal';
?>

  <section class="card card-narrow">
    <h2>Новая заявка</h2>
    <p>Опишите задачу — менеджер получит уведомление и возьмёт заявку в работу.</p>

    <?php if ($error): ?>
    <p class="msg msg-error"><?php echo h($error); ?></p>
    <?php endif; ?>

    <form method="post" class="form">
      <label>
        <span>Тема</span>
        <input type="text" name="title" maxlength="200" required value="<?php echo h($_POST['title'] ?? ''); ?>">
      </label>
      <label>
        <span>Описание</span>
        <textarea name="description" rows="6" required><?php echo h($_POST['description'] ?? ''); ?></textarea>
      </label>
      <label>
        <span>Приоритет</span>
        <select name="priority">
          <option value="low" <?php echo $p === 'low' ? 'selected' : ''; ?>>Низкий</option>
          <option value="normal" <?php echo $p === 'normal' ? 'selected' : ''; ?>>Обычный</option>
          <option value="high" <?php echo $p === 'high' ? 'selected' : ''; ?>>Высокий</option>
        </select>
      </label>
      <p class="form-actions">
        <button type="submit" class="btn btn-primary">Отправить</button>
        <a href="<?php echo h(url('helpdesk/tickets.php')); ?>" class="btn btn-ghost">Отмена</a>
      </p>
    </form>
  </section>

<?php require __DIR__ . '/../inc/footer.php'; ?>
