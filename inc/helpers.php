<?php

require_once __DIR__ . '/db.php';

function h(?string $s): string
{
    return htmlspecialchars((string) $s, ENT_QUOTES, 'UTF-8');
}

function json_out($data, int $code = 200): void
{
    http_response_code($code);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    exit;
}

function status_label(string $status): string
{
    $map = [
        'new' => 'Новая',
        'in_progress' => 'В работе',
        'done' => 'Выполнена',
        'rejected' => 'Отклонена',
    ];
    return $map[$status] ?? $status;
}

function priority_label(string $p): string
{
    $map = ['low' => 'Низкий', 'normal' => 'Обычный', 'high' => 'Высокий'];
    return $map[$p] ?? $p;
}

function role_label(string $role): string
{
    $map = ['client' => 'Клиент', 'manager' => 'Менеджер', 'admin' => 'Администратор'];
    return $map[$role] ?? $role;
}

function notify_user(int $userId, string $message, ?int $ticketId = null): void
{
    $st = db()->prepare('INSERT INTO notifications (user_id, ticket_id, message) VALUES (?, ?, ?)');
    $st->execute([$userId, $ticketId, $message]);
}

function notify_managers(string $message, ?int $ticketId = null): void
{
    $rows = db()->query("SELECT id FROM users WHERE role IN ('manager', 'admin')")->fetchAll();
    foreach ($rows as $row) {
        notify_user((int) $row['id'], $message, $ticketId);
    }
}

function ticket_by_id(int $id): ?array
{
    $st = db()->prepare('SELECT t.*, u.full_name AS author_name, u.email AS author_email
        FROM tickets t
        JOIN users u ON u.id = t.user_id
        WHERE t.id = ?');
    $st->execute([$id]);
    $row = $st->fetch();
    return $row ?: null;
}

function unread_notifications_count(int $userId): int
{
    $st = db()->prepare('SELECT COUNT(*) FROM notifications WHERE user_id = ? AND is_read = 0');
    $st->execute([$userId]);
    return (int) $st->fetchColumn();
}

function flash_set(string $key, string $msg): void
{
    auth_start();
    $_SESSION['flash'][$key] = $msg;
}

function flash_get(string $key): ?string
{
    auth_start();
    if (empty($_SESSION['flash'][$key])) {
        return null;
    }
    $msg = $_SESSION['flash'][$key];
    unset($_SESSION['flash'][$key]);
    return $msg;
}
