<?php
/**
 * Настройки MySQL и сайта.
 * Beget: БД создаётся в панели, таблицы — install.sql в phpMyAdmin или database/install.php.
 */
return [
    'db_host' => 'localhost',
    'db_name' => 'efimdark_org',
    'db_user' => 'efimdark_org',
    'db_pass' => 'Danilov228',
    'db_charset' => 'utf8mb4',
    'site_name' => 'ООО ТО «РАКУРС» — заявки',
    // '' = авто (/org на Beget, пусто в корне OSPanel). Принудительно: '/org'
    'base_path' => '',
];
