<?php
require_once __DIR__ . '/../inc/bootstrap.php';

if (auth_user()) {
    header('Location: ' . url('helpdesk/tickets.php'));
    exit;
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');
    $pass = $_POST['password'] ?? '';

    $st = db()->prepare('SELECT * FROM users WHERE email = ? LIMIT 1');
    $st->execute([$email]);
    $user = $st->fetch();

    if ($user && password_verify($pass, $user['password_hash'])) {
        auth_login($user);
        header('Location: ' . url('helpdesk/tickets.php'));
        exit;
    }
    $error = 'Неверный email или пароль';
}

$nav = 'login';
$pageTitle = 'Вход — сервис заявок';
$authTab = 'login';
$authHeading = 'Вход в аккаунт';
$authLead = 'Введите email и пароль, указанные при регистрации.';

require __DIR__ . '/../inc/header_helpdesk.php';
require __DIR__ . '/../inc/auth_layout.php';
?>

    <?php if ($error !== ''): ?>
    <p class="msg msg-error" role="alert"><?php echo h($error); ?></p>
    <?php endif; ?>

    <form method="post" class="form auth-form" autocomplete="on">
      <label class="form-field">
        <span>Email</span>
        <input type="email" name="email" required maxlength="120" autocomplete="username"
          placeholder="you@example.com"
          value="<?php echo h($_POST['email'] ?? ''); ?>">
      </label>
      <label class="form-field">
        <span>Пароль</span>
        <input type="password" name="password" required autocomplete="current-password"
          placeholder="Ваш пароль">
      </label>
      <div class="auth-form__actions">
        <button type="submit" class="btn btn-primary btn-block">Войти</button>
      </div>
      <p class="auth-switch">Нет аккаунта? <a href="<?php echo h(url('helpdesk/register.php')); ?>">Зарегистрироваться</a></p>
    </form>

    <details class="auth-hint">
      <summary>Демо-доступ для проверки</summary>
      <ul>
        <li><strong>Клиент:</strong> client@rakurs.local / client123</li>
        <li><strong>Менеджер:</strong> manager@rakurs.local / manager123</li>
        <li><strong>Админ:</strong> admin@rakurs.local / admin123</li>
      </ul>
    </details>

<?php
require __DIR__ . '/../inc/auth_layout_end.php';
require __DIR__ . '/../inc/footer.php';
