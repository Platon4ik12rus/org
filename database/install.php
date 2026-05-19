<?php
/**
 * Однократная установка таблиц: https://efimdark.beget.tech/org/database/install.php
 * После успеха удалите этот файл с сервера.
 */
header('Content-Type: text/html; charset=utf-8');

require_once __DIR__ . '/../inc/paths.php';

$cfg = app_config();
$sqlFile = __DIR__ . '/install.sql';

if (!is_readable($sqlFile)) {
    die('Не найден install.sql');
}

try {
    $pdo = new PDO(
        'mysql:host=' . $cfg['db_host'] . ';dbname=' . $cfg['db_name'] . ';charset=' . $cfg['db_charset'],
        $cfg['db_user'],
        $cfg['db_pass'],
        [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
    );

    $sql = file_get_contents($sqlFile);
    $sql = preg_replace('/^\s*--.*$/m', '', $sql);
    $statements = preg_split('/;\s*[\r\n]+/', $sql);

    foreach ($statements as $statement) {
        $statement = trim($statement);
        if ($statement !== '') {
            $pdo->exec($statement);
        }
    }

    echo '<h1>База установлена</h1>';
    echo '<p>Таблицы и демо-пользователи созданы. Перейдите на <a href="' . htmlspecialchars(url('helpdesk/login.php'), ENT_QUOTES, 'UTF-8') . '">вход в сервис заявок</a>.</p>';
    echo '<p><strong>Удалите файл database/install.php</strong> с сервера.</p>';
} catch (Throwable $e) {
    echo '<h1>Ошибка установки</h1>';
    echo '<pre>' . htmlspecialchars($e->getMessage(), ENT_QUOTES, 'UTF-8') . '</pre>';
    echo '<p>Проверьте config/config.php и что база <code>' . htmlspecialchars($cfg['db_name'], ENT_QUOTES, 'UTF-8') . '</code> создана в панели Beget.</p>';
}
