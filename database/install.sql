-- Учебный проект: система заявок ООО ТО «РАКУРС»
-- Beget: создайте БД в панели (efimdark_org), выберите её в phpMyAdmin и выполните этот скрипт.
-- Локально (OSPanel): можно выполнить через database/install.php

DROP TABLE IF EXISTS notifications;
DROP TABLE IF EXISTS comments;
DROP TABLE IF EXISTS tickets;
DROP TABLE IF EXISTS users;

CREATE TABLE users (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  email VARCHAR(120) NOT NULL UNIQUE,
  password_hash VARCHAR(255) NOT NULL,
  full_name VARCHAR(150) NOT NULL,
  role ENUM('client', 'manager', 'admin') NOT NULL DEFAULT 'client',
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE tickets (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id INT UNSIGNED NOT NULL,
  title VARCHAR(200) NOT NULL,
  description TEXT NOT NULL,
  status ENUM('new', 'in_progress', 'done', 'rejected') NOT NULL DEFAULT 'new',
  priority ENUM('low', 'normal', 'high') NOT NULL DEFAULT 'normal',
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE comments (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  ticket_id INT UNSIGNED NOT NULL,
  user_id INT UNSIGNED NOT NULL,
  body TEXT NOT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (ticket_id) REFERENCES tickets(id) ON DELETE CASCADE,
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE notifications (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id INT UNSIGNED NOT NULL,
  ticket_id INT UNSIGNED NULL,
  message VARCHAR(500) NOT NULL,
  is_read TINYINT(1) NOT NULL DEFAULT 0,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
  FOREIGN KEY (ticket_id) REFERENCES tickets(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Пароли: admin123, manager123, client123
INSERT INTO users (email, password_hash, full_name, role) VALUES
('admin@rakurs.local', '$2y$10$4HZvcFGxoCN/PKUuUFbmB.AX.1QSJ8/Ofcofalk5ORAvHdEUoTRUi', 'Администратор Системы', 'admin'),
('manager@rakurs.local', '$2y$10$LObBGW0jgCY2f.YsxRysAec7XoMeRiTojSJXYtx1TZJ6npwmk60Bi', 'Каратаев Алексей', 'manager'),
('client@rakurs.local', '$2y$10$s2208BHdy3zYeKm2aLzcuO5Diy1pgil6lS67fNpRyNgBFuDX2IzDC', 'Иванов Петр Сергеевич', 'client');

INSERT INTO tickets (user_id, title, description, status, priority) VALUES
(3, 'Разработка логотипа для выставки', 'Нужен вариант логотипа в векторе до конца месяца. Цвета — фирменные.', 'new', 'high'),
(3, 'Печать визиток', 'Тираж 500 шт., макет приложу отдельно.', 'in_progress', 'normal');

INSERT INTO comments (ticket_id, user_id, body) VALUES
(1, 2, 'Приняли в работу, уточните формат файла на выходе.'),
(2, 3, 'Макет отправил на почту менеджеру.');
