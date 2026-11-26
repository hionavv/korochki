DROP DATABASE IF EXISTS korochki_db;
CREATE DATABASE korochki_db
    CHARACTER SET utf8mb4
    COLLATE utf8mb4_unicode_ci;

USE korochki_db;

CREATE TABLE users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    login VARCHAR(50) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    fio VARCHAR(150) NOT NULL,
    phone VARCHAR(20) NOT NULL,
    email VARCHAR(100) NOT NULL,
    role ENUM('user', 'admin') NOT NULL DEFAULT 'user'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE courses (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(150) NOT NULL,
    description VARCHAR(255) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE requests (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    course_id INT NOT NULL,
    start_date DATE NOT NULL,
    payment_method ENUM('Наличными', 'Переводом по номеру телефона') NOT NULL,
    status ENUM('Новая', 'Идет обучение', 'Обучение завершено') NOT NULL DEFAULT 'Новая',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_requests_user (user_id),
    INDEX idx_requests_course (course_id),
    CONSTRAINT fk_requests_user FOREIGN KEY (user_id) REFERENCES users(id)
        ON UPDATE CASCADE ON DELETE CASCADE,
    CONSTRAINT fk_requests_course FOREIGN KEY (course_id) REFERENCES courses(id)
        ON UPDATE CASCADE ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE reviews (
    id INT AUTO_INCREMENT PRIMARY KEY,
    request_id INT NOT NULL UNIQUE,
    user_id INT NOT NULL,
    comment TEXT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_reviews_user (user_id),
    CONSTRAINT fk_reviews_request FOREIGN KEY (request_id) REFERENCES requests(id)
        ON UPDATE CASCADE ON DELETE CASCADE,
    CONSTRAINT fk_reviews_user FOREIGN KEY (user_id) REFERENCES users(id)
        ON UPDATE CASCADE ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Справочник курсов (строго по заданию)
INSERT INTO courses (name, description) VALUES
('Основы алгоритмизации и программирования', 'Изучение базовых алгоритмов, структур данных и принципов написания чистого кода.'),
('Основы веб-дизайна', 'Проектирование удобных интерфейсов, композиция, типографика и адаптивная вёрстка.'),
('Основы проектирования баз данных', 'Моделирование предметной области, нормализация таблиц и написание SQL-запросов.');

-- Тестовые учётные записи:
-- Администратор: admin / KorokNET
-- Пользователи:  petrov2026 / Password123, ivanova2026 / Password123, orlov2026 / Password123
INSERT INTO users (login, password, fio, phone, email, role) VALUES
('admin', '$2y$10$xZKMrczgauGnax60rNIF4./NnppthhI1qmMX9VtQNEdbYT4295dSC', 'Администратор Системы', '8(800)100-00-01', 'admin@korochki.ru', 'admin'),
('petrov2026', '$2y$10$sutNI0taVcfEOnSD9xBJquzIJzdP90W3NBRLcvS91qofgFKLD44Rm', 'Петров Сергей Николаевич', '8(921)555-33-22', 'petrov@mail.ru', 'user'),
('ivanova2026', '$2y$10$sutNI0taVcfEOnSD9xBJquzIJzdP90W3NBRLcvS91qofgFKLD44Rm', 'Иванова Марина Олеговна', '8(911)432-18-90', 'ivanova.m@bk.ru', 'user'),
('orlov2026', '$2y$10$sutNI0taVcfEOnSD9xBJquzIJzdP90W3NBRLcvS91qofgFKLD44Rm', 'Орлов Кирилл Андреевич', '8(952)614-77-05', 'orlov.k@yandex.ru', 'user');

-- Начальные заявки (6 записей для демонстрации фильтрации, переключения страниц и отзывов)
INSERT INTO requests (user_id, course_id, start_date, payment_method, status) VALUES
(2, 1, '2026-09-01', 'Переводом по номеру телефона', 'Обучение завершено'),
(2, 3, '2026-10-12', 'Наличными', 'Идет обучение'),
(3, 2, '2026-09-15', 'Переводом по номеру телефона', 'Обучение завершено'),
(3, 1, '2026-11-05', 'Наличными', 'Новая'),
(4, 3, '2026-10-20', 'Переводом по номеру телефона', 'Идет обучение'),
(4, 2, '2026-11-18', 'Наличными', 'Новая');

INSERT INTO reviews (request_id, user_id, comment) VALUES
(3, 3, 'Очень понятная подача материала по макетам и адаптивной вёрстке.');
