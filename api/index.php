<?php
/**
 * REST API для системы заявок.
 * Примеры: GET /api/tickets, POST /api/auth/login
 */
require_once __DIR__ . '/../inc/bootstrap.php';

$method = $_SERVER['REQUEST_METHOD'];
$route = $_GET['route'] ?? '';

if ($route === '' && !empty($_SERVER['PATH_INFO'])) {
    $route = trim($_SERVER['PATH_INFO'], '/');
}

$parts = $route === '' ? [] : explode('/', $route);

// --- авторизация ---
if (($parts[0] ?? '') === 'auth' && ($parts[1] ?? '') === 'login' && $method === 'POST') {
    $in = json_decode(file_get_contents('php://input'), true) ?: $_POST;
    $email = trim($in['email'] ?? '');
    $pass = $in['password'] ?? '';

    $st = db()->prepare('SELECT * FROM users WHERE email = ? LIMIT 1');
    $st->execute([$email]);
    $user = $st->fetch();

    if (!$user || !password_verify($pass, $user['password_hash'])) {
        json_out(['ok' => false, 'error' => 'Неверный email или пароль'], 401);
    }

    auth_login($user);
    json_out([
        'ok' => true,
        'user' => [
            'id' => (int) $user['id'],
            'email' => $user['email'],
            'full_name' => $user['full_name'],
            'role' => $user['role'],
        ],
    ]);
}

if (($parts[0] ?? '') === 'auth' && ($parts[1] ?? '') === 'register' && $method === 'POST') {
    $in = json_decode(file_get_contents('php://input'), true) ?: $_POST;
    $email = trim($in['email'] ?? '');
    $pass = $in['password'] ?? '';
    $pass2 = $in['password_confirm'] ?? $pass;
    $fullName = trim($in['full_name'] ?? '');

    $err = auth_validate_registration($email, $pass, $pass2, $fullName);
    if ($err !== null) {
        json_out(['ok' => false, 'error' => $err], 400);
    }

    $user = auth_create_user($email, $pass, $fullName, 'client');
    auth_login($user);
    json_out([
        'ok' => true,
        'user' => [
            'id' => (int) $user['id'],
            'email' => $user['email'],
            'full_name' => $user['full_name'],
            'role' => $user['role'],
        ],
    ], 201);
}

if (($parts[0] ?? '') === 'auth' && ($parts[1] ?? '') === 'logout' && $method === 'POST') {
    auth_logout();
    json_out(['ok' => true]);
}

if (($parts[0] ?? '') === 'auth' && ($parts[1] ?? '') === 'me' && $method === 'GET') {
    $user = auth_user();
    if (!$user) {
        json_out(['ok' => false, 'error' => 'Не авторизован'], 401);
    }
    json_out(['ok' => true, 'user' => $user]);
}

$user = auth_user();
if (!$user) {
    json_out(['ok' => false, 'error' => 'Требуется авторизация'], 401);
}

// --- заявки ---
if (($parts[0] ?? '') === 'tickets' && count($parts) === 1 && $method === 'GET') {
    if (auth_is_staff($user)) {
        $rows = db()->query('SELECT t.*, u.full_name AS author_name FROM tickets t JOIN users u ON u.id = t.user_id ORDER BY t.id DESC')->fetchAll();
    } else {
        $st = db()->prepare('SELECT t.*, u.full_name AS author_name FROM tickets t JOIN users u ON u.id = t.user_id WHERE t.user_id = ? ORDER BY t.id DESC');
        $st->execute([$user['id']]);
        $rows = $st->fetchAll();
    }
    json_out(['ok' => true, 'tickets' => $rows]);
}

if (($parts[0] ?? '') === 'tickets' && count($parts) === 1 && $method === 'POST') {
    $in = json_decode(file_get_contents('php://input'), true) ?: $_POST;
    $title = trim($in['title'] ?? '');
    $description = trim($in['description'] ?? '');
    $priority = $in['priority'] ?? 'normal';

    if ($title === '' || $description === '') {
        json_out(['ok' => false, 'error' => 'Заполните тему и описание'], 400);
    }
    if (!in_array($priority, ['low', 'normal', 'high'], true)) {
        $priority = 'normal';
    }

    $st = db()->prepare('INSERT INTO tickets (user_id, title, description, priority) VALUES (?, ?, ?, ?)');
    $st->execute([$user['id'], $title, $description, $priority]);
    $id = (int) db()->lastInsertId();

    notify_managers('Новая заявка №' . $id . ': ' . $title, $id);
    notify_user($user['id'], 'Ваша заявка №' . $id . ' принята', $id);

    json_out(['ok' => true, 'id' => $id], 201);
}

if (($parts[0] ?? '') === 'tickets' && isset($parts[1]) && is_numeric($parts[1])) {
    $ticketId = (int) $parts[1];
    $ticket = ticket_by_id($ticketId);

    if (!$ticket || !auth_can_view_ticket($user, $ticket)) {
        json_out(['ok' => false, 'error' => 'Заявка не найдена'], 404);
    }

    // GET /tickets/5
    if (count($parts) === 2 && $method === 'GET') {
        $st = db()->prepare('SELECT c.*, u.full_name FROM comments c JOIN users u ON u.id = c.user_id WHERE c.ticket_id = ? ORDER BY c.id');
        $st->execute([$ticketId]);
        json_out(['ok' => true, 'ticket' => $ticket, 'comments' => $st->fetchAll()]);
    }

    // PUT /tickets/5
    if (count($parts) === 2 && ($method === 'PUT' || $method === 'PATCH')) {
        $raw = file_get_contents('php://input');
        $in = json_decode($raw, true);
        if (!is_array($in)) {
            parse_str($raw, $putData);
            $in = $putData ?: $_POST;
        }

        $fields = [];
        $params = [];

        if (auth_is_staff($user) && isset($in['status'])) {
            $status = $in['status'];
            if (in_array($status, ['new', 'in_progress', 'done', 'rejected'], true)) {
                $fields[] = 'status = ?';
                $params[] = $status;
            }
        }

        if (isset($in['priority']) && in_array($in['priority'], ['low', 'normal', 'high'], true)) {
            if (auth_is_staff($user) || (int) $ticket['user_id'] === (int) $user['id']) {
                $fields[] = 'priority = ?';
                $params[] = $in['priority'];
            }
        }

        if (isset($in['title'], $in['description']) && auth_can_edit_ticket($user, $ticket)) {
            $fields[] = 'title = ?';
            $params[] = trim($in['title']);
            $fields[] = 'description = ?';
            $params[] = trim($in['description']);
        }

        if ($fields === []) {
            json_out(['ok' => false, 'error' => 'Нечего обновлять'], 400);
        }

        $params[] = $ticketId;
        db()->prepare('UPDATE tickets SET ' . implode(', ', $fields) . ' WHERE id = ?')->execute($params);

        if (isset($in['status'])) {
            notify_user((int) $ticket['user_id'], 'Статус заявки №' . $ticketId . ' изменён на «' . status_label($in['status']) . '»', $ticketId);
        }

        json_out(['ok' => true, 'ticket' => ticket_by_id($ticketId)]);
    }

    // POST /tickets/5/comments
    if (($parts[2] ?? '') === 'comments' && $method === 'POST') {
        $in = json_decode(file_get_contents('php://input'), true) ?: $_POST;
        $body = trim($in['body'] ?? '');
        if ($body === '') {
            json_out(['ok' => false, 'error' => 'Пустой комментарий'], 400);
        }

        $st = db()->prepare('INSERT INTO comments (ticket_id, user_id, body) VALUES (?, ?, ?)');
        $st->execute([$ticketId, $user['id'], $body]);

        $msg = $user['full_name'] . ' оставил комментарий к заявке №' . $ticketId;
        if ((int) $ticket['user_id'] === (int) $user['id']) {
            notify_managers($msg, $ticketId);
        } else {
            notify_user((int) $ticket['user_id'], $msg, $ticketId);
        }

        json_out(['ok' => true], 201);
    }
}

// --- уведомления ---
if (($parts[0] ?? '') === 'notifications' && count($parts) === 1 && $method === 'GET') {
    $st = db()->prepare('SELECT * FROM notifications WHERE user_id = ? ORDER BY id DESC LIMIT 50');
    $st->execute([$user['id']]);
    json_out(['ok' => true, 'notifications' => $st->fetchAll()]);
}

if (($parts[0] ?? '') === 'notifications' && isset($parts[1]) && is_numeric($parts[1]) && ($parts[2] ?? '') === 'read' && $method === 'POST') {
    $nid = (int) $parts[1];
    $st = db()->prepare('UPDATE notifications SET is_read = 1 WHERE id = ? AND user_id = ?');
    $st->execute([$nid, $user['id']]);
    json_out(['ok' => true]);
}

json_out(['ok' => false, 'error' => 'Маршрут не найден'], 404);
