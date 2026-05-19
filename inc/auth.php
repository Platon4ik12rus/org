<?php

function auth_start(): void
{
    if (session_status() === PHP_SESSION_NONE) {
        $cookiePath = base_path();
        if ($cookiePath === '') {
            $cookiePath = '/';
        }
        session_set_cookie_params([
            'lifetime' => 0,
            'path' => $cookiePath,
            'httponly' => true,
            'samesite' => 'Lax',
        ]);
        session_start();
    }
}

function auth_user(): ?array
{
    auth_start();
    if (empty($_SESSION['user_id'])) {
        return null;
    }
    return $_SESSION['user'] ?? null;
}

function auth_login(array $user): void
{
    auth_start();
    $_SESSION['user_id'] = (int) $user['id'];
    $_SESSION['user'] = [
        'id' => (int) $user['id'],
        'email' => $user['email'],
        'full_name' => $user['full_name'],
        'role' => $user['role'],
    ];
}

function auth_logout(): void
{
    auth_start();
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $p = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000, $p['path'], $p['domain'], $p['secure'], $p['httponly']);
    }
    session_destroy();
}

function auth_require_login(): array
{
    $user = auth_user();
    if (!$user) {
        header('Location: ' . url('helpdesk/login.php'));
        exit;
    }
    return $user;
}

function auth_require_role(array $roles): array
{
    $user = auth_require_login();
    if (!in_array($user['role'], $roles, true)) {
        http_response_code(403);
        echo 'Доступ запрещён';
        exit;
    }
    return $user;
}

function auth_is_staff(array $user): bool
{
    return in_array($user['role'], ['manager', 'admin'], true);
}

function auth_can_view_ticket(array $user, array $ticket): bool
{
    if (auth_is_staff($user) || $user['role'] === 'admin') {
        return true;
    }
    return (int) $ticket['user_id'] === (int) $user['id'];
}

function auth_can_edit_ticket(array $user, array $ticket): bool
{
    if ($user['role'] === 'admin' || $user['role'] === 'manager') {
        return true;
    }
    return (int) $ticket['user_id'] === (int) $user['id'] && $ticket['status'] === 'new';
}

/** @return string|null Текст ошибки или null, если данные корректны */
function auth_validate_registration(string $email, string $password, string $passwordConfirm, string $fullName): ?string
{
    $fullName = trim($fullName);
    $email = trim($email);

    if ($fullName === '' || mb_strlen($fullName) < 2) {
        return 'Укажите ФИО (не менее 2 символов).';
    }
    if (mb_strlen($fullName) > 150) {
        return 'ФИО слишком длинное.';
    }
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        return 'Укажите корректный email.';
    }
    if (strlen($password) < 6) {
        return 'Пароль должен быть не короче 6 символов.';
    }
    if ($password !== $passwordConfirm) {
        return 'Пароли не совпадают.';
    }

    $st = db()->prepare('SELECT id FROM users WHERE email = ? LIMIT 1');
    $st->execute([$email]);
    if ($st->fetch()) {
        return 'Пользователь с таким email уже зарегистрирован.';
    }

    return null;
}

function auth_create_user(string $email, string $password, string $fullName, string $role = 'client'): array
{
    $email = trim($email);
    $fullName = trim($fullName);
    $hash = password_hash($password, PASSWORD_DEFAULT);

    $st = db()->prepare('INSERT INTO users (email, password_hash, full_name, role) VALUES (?, ?, ?, ?)');
    $st->execute([$email, $hash, $fullName, $role]);

    return [
        'id' => (int) db()->lastInsertId(),
        'email' => $email,
        'full_name' => $fullName,
        'role' => $role,
        'password_hash' => $hash,
    ];
}
