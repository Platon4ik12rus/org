<?php
require_once __DIR__ . '/../inc/bootstrap.php';

if (auth_user()) {
    header('Location: ' . url('helpdesk/tickets.php'));
    exit;
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $fullName = trim($_POST['full_name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $pass = $_POST['password'] ?? '';
    $pass2 = $_POST['password_confirm'] ?? '';

    $error = auth_validate_registration($email, $pass, $pass2, $fullName) ?? '';

    if ($error === '') {
        $user = auth_create_user($email, $pass, $fullName, 'client');
        auth_login($user);
        flash_set('ok', 'Регистрация прошла успешно. Добро пожаловать!');
        header('Location: ' . url('helpdesk/tickets.php'));
        exit;
    }
}

$nav = 'register';
$pageTitle = 'Регистрация — сервис заявок';
$authTab = 'register';
$authHeading = 'Создать аккаунт';
$authLead = 'Регистрация доступна для клиентов. После входа вы сможете отправлять заявки.';

require __DIR__ . '/../inc/header_helpdesk.php';
require __DIR__ . '/../inc/auth_layout.php';
?>

    <?php if ($error !== ''): ?>
    <p class="msg msg-error" role="alert"><?php echo h($error); ?></p>
    <?php endif; ?>

    <form method="post" class="form auth-form" autocomplete="on">
      <label class="form-field">
        <span>ФИО</span>
        <input type="text" name="full_name" required maxlength="150" autocomplete="name"
          placeholder="Иванов Иван Иванович"
          value="<?php echo h($_POST['full_name'] ?? ''); ?>">
      </label>
      <label class="form-field">
        <span>Email</span>
        <input type="email" name="email" required maxlength="120" autocomplete="email"
          placeholder="you@example.com"
          value="<?php echo h($_POST['email'] ?? ''); ?>">
      </label>
      <label class="form-field">
        <span>Пароль</span>
        <input type="password" name="password" required minlength="6" autocomplete="new-password"
          placeholder="Не менее 6 символов">
      </label>
      <label class="form-field">
        <span>Повторите пароль</span>
        <input type="password" name="password_confirm" required minlength="6" autocomplete="new-password"
          placeholder="Ещё раз">
      </label>
      <div class="auth-form__actions">
        <button type="submit" class="btn btn-primary btn-block">Зарегистрироваться</button>
      </div>
      <p class="auth-switch">Уже есть аккаунт? <a href="<?php echo h(url('helpdesk/login.php')); ?>">Войти</a></p>
    </form>

<?php
require __DIR__ . '/../inc/auth_layout_end.php';
require __DIR__ . '/../inc/footer.php';
