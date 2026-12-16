-- База данных CPS. Сначала выберите созданную базу в phpMyAdmin, затем импортируйте этот файл.
-- Перед повторным импортом сохраните нужные данные: ниже таблицы пересоздаются.

SET FOREIGN_KEY_CHECKS = 0;
DROP TABLE IF EXISTS cps_order_items, cps_orders, cps_promotion_products, cps_favorites, cps_views, cps_product_images,
    cps_characteristics, cps_products, cps_promotions, cps_clients, cps_users,
    cps_suppliers, cps_categories, cps_reports;
SET FOREIGN_KEY_CHECKS = 1;

CREATE TABLE cps_categories (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(150) NOT NULL,
    description TEXT,
    parent_id INT UNSIGNED NULL,
    image VARCHAR(255) NULL,
    CONSTRAINT fk_categories_parent FOREIGN KEY (parent_id) REFERENCES cps_categories(id)
        ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE cps_suppliers (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(150) NOT NULL,
    contact_person VARCHAR(150) NULL,
    phone VARCHAR(40) NULL,
    email VARCHAR(190) NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE cps_products (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(200) NOT NULL,
    description TEXT,
    price DECIMAL(10,2) NOT NULL DEFAULT 0,
    quantity INT NOT NULL DEFAULT 0,
    category_id INT UNSIGNED NOT NULL,
    supplier_id INT UNSIGNED NOT NULL,
    image VARCHAR(255) NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_products_category (category_id),
    INDEX idx_products_price (price),
    CONSTRAINT fk_products_category FOREIGN KEY (category_id) REFERENCES cps_categories(id)
        ON DELETE RESTRICT ON UPDATE CASCADE,
    CONSTRAINT fk_products_supplier FOREIGN KEY (supplier_id) REFERENCES cps_suppliers(id)
        ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE cps_product_images (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    product_id INT UNSIGNED NOT NULL,
    filename VARCHAR(255) NOT NULL,
    CONSTRAINT fk_product_images_product FOREIGN KEY (product_id) REFERENCES cps_products(id)
        ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE cps_characteristics (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    product_id INT UNSIGNED NOT NULL,
    name VARCHAR(100) NOT NULL,
    value VARCHAR(255) NOT NULL,
    INDEX idx_characteristics_product (product_id),
    CONSTRAINT fk_characteristics_product FOREIGN KEY (product_id) REFERENCES cps_products(id)
        ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE cps_users (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    full_name VARCHAR(180) NOT NULL,
    login VARCHAR(80) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    role ENUM('admin','content_manager') NOT NULL DEFAULT 'content_manager'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE cps_clients (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    full_name VARCHAR(180) NOT NULL,
    phone VARCHAR(40) NOT NULL,
    email VARCHAR(190) NOT NULL UNIQUE,
    address VARCHAR(255) NOT NULL,
    password_hash VARCHAR(255) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE cps_orders (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    client_id INT UNSIGNED NULL,
    customer_name VARCHAR(180) NOT NULL,
    phone VARCHAR(40) NOT NULL,
    email VARCHAR(190) NOT NULL,
    fulfillment_method ENUM('pickup','delivery') NOT NULL,
    delivery_address VARCHAR(500) NULL,
    status ENUM('new','confirmed','cancelled','completed') NOT NULL DEFAULT 'new',
    total DECIMAL(12,2) NOT NULL DEFAULT 0,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_orders_created (created_at),
    INDEX idx_orders_status (status),
    CONSTRAINT fk_orders_client FOREIGN KEY (client_id) REFERENCES cps_clients(id)
        ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE cps_order_items (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    order_id BIGINT UNSIGNED NOT NULL,
    product_id INT UNSIGNED NULL,
    product_name VARCHAR(200) NOT NULL,
    unit_price DECIMAL(10,2) NOT NULL,
    quantity INT UNSIGNED NOT NULL,
    line_total DECIMAL(12,2) NOT NULL,
    CONSTRAINT fk_order_items_order FOREIGN KEY (order_id) REFERENCES cps_orders(id)
        ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT fk_order_items_product FOREIGN KEY (product_id) REFERENCES cps_products(id)
        ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE cps_favorites (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    client_id INT UNSIGNED NOT NULL,
    product_id INT UNSIGNED NOT NULL,
    UNIQUE KEY uq_favorite_client_product (client_id, product_id),
    CONSTRAINT fk_favorites_client FOREIGN KEY (client_id) REFERENCES cps_clients(id)
        ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT fk_favorites_product FOREIGN KEY (product_id) REFERENCES cps_products(id)
        ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE cps_promotions (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(180) NOT NULL,
    description TEXT,
    discount DECIMAL(5,2) NOT NULL,
    date_start DATE NOT NULL,
    date_end DATE NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE cps_promotion_products (
    promotion_id INT UNSIGNED NOT NULL,
    product_id INT UNSIGNED NOT NULL,
    PRIMARY KEY (promotion_id, product_id),
    CONSTRAINT fk_promotion_products_promotion FOREIGN KEY (promotion_id) REFERENCES cps_promotions(id)
        ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT fk_promotion_products_product FOREIGN KEY (product_id) REFERENCES cps_products(id)
        ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE cps_views (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    product_id INT UNSIGNED NOT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_views_product (product_id),
    INDEX idx_views_created (created_at),
    CONSTRAINT fk_views_product FOREIGN KEY (product_id) REFERENCES cps_products(id)
        ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE cps_reports (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(180) NOT NULL,
    type VARCHAR(40) NOT NULL,
    date_from DATE NOT NULL,
    date_to DATE NOT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Корневые категории.
INSERT INTO cps_categories (id, name, description, parent_id, image) VALUES
(1, 'Смартфоны и гаджеты', 'Мобильные устройства и полезные гаджеты.', NULL, NULL),
(2, 'Ноутбуки и компьютеры', 'Компьютеры для работы, учёбы и развлечений.', NULL, NULL),
(3, 'Телевизоры и видео', 'Телевизоры и оборудование для просмотра видео.', NULL, NULL),
(4, 'Аксессуары', 'Аксессуары для повседневной техники.', NULL, NULL);

-- Подкатегории привязаны к корневым разделам через parent_id.
INSERT INTO cps_categories (id, name, description, parent_id) VALUES
(5, 'Смартфоны', 'Современные мобильные телефоны.', 1),
(6, 'Планшеты', 'Планшетные компьютеры.', 1),
(7, 'Ноутбуки', 'Портативные компьютеры.', 2),
(8, 'Телевизоры', 'Телевизоры для дома.', 3),
(9, 'Наушники', 'Проводные и беспроводные наушники.', 4),
(10, 'Зарядные устройства', 'Сетевые адаптеры и кабели.', 4);

INSERT INTO cps_suppliers (id, name, contact_person, phone, email) VALUES
(1, 'ТехноОпт', 'Иван Петров', '+7 900 111-22-33', 'opt@example.test'),
(2, 'ГаджетСнаб', 'Анна Смирнова', '+7 900 222-33-44', 'supply@example.test'),
(3, 'ЭлектроПоставка', 'Сергей Волков', '+7 900 333-44-55', 'sales@example.test');

INSERT INTO cps_products (id, name, description, price, quantity, category_id, supplier_id, image) VALUES
(1, 'Смартфон Nova X', 'Сбалансированный смартфон с ярким экраном и хорошей камерой.', 28990, 12, 5, 1, 'https://images.unsplash.com/photo-1511707171634-5f897ff02aa9?auto=format&fit=crop&w=900&q=85'),
(2, 'Смартфон Galaxy A55', 'Универсальный смартфон для повседневных задач.', 34990, 7, 5, 2, 'https://images.unsplash.com/photo-1512499617640-c74ae3a79d37?auto=format&fit=crop&w=900&q=85'),
(3, 'Смартфон Pixel 8a', 'Смартфон с чистой операционной системой и качественной камерой.', 42990, 0, 5, 2, 'https://images.unsplash.com/photo-1512941932546-aa9528e1f7c1?auto=format&fit=crop&w=900&q=85'),
(4, 'Планшет Tab Air 11', 'Планшет с экраном 11 дюймов для учёбы и просмотра видео.', 25990, 5, 6, 1, 'https://images.unsplash.com/photo-1544244015-0df4b3ffc6b0?auto=format&fit=crop&w=900&q=85'),
(5, 'Планшет Pad Pro', 'Производительный планшет с поддержкой стилуса.', 48990, 3, 6, 3, 'https://images.unsplash.com/photo-1587829741301-dc798b83add3?auto=format&fit=crop&w=900&q=85'),
(6, 'Ноутбук WorkBook 15', 'Ноутбук для офисных задач, обучения и интернета.', 57990, 8, 7, 1, 'https://images.unsplash.com/photo-1496181133206-80ce9b88a853?auto=format&fit=crop&w=900&q=85'),
(7, 'Ноутбук GameBook 16', 'Мощный ноутбук для игр и работы с графикой.', 119990, 2, 7, 2, 'https://images.unsplash.com/photo-1517336714731-489689fd1ca8?auto=format&fit=crop&w=900&q=85'),
(8, 'Ноутбук Light 14', 'Лёгкий ноутбук с длительным временем автономной работы.', 69990, 0, 7, 3, 'https://images.unsplash.com/photo-1611186871348-b1ce696e52c9?auto=format&fit=crop&w=900&q=85'),
(9, 'Телевизор Vision 43', 'Телевизор с диагональю 43 дюйма и разрешением 4K.', 32990, 4, 8, 1, 'https://images.unsplash.com/photo-1593359677879-a4bb92f829d1?auto=format&fit=crop&w=900&q=85'),
(10, 'Телевизор Vision 55', 'Большой экран для фильмов и спортивных трансляций.', 54990, 2, 8, 2, 'https://images.unsplash.com/photo-1527443224154-c4a3942d3acf?auto=format&fit=crop&w=900&q=85'),
(11, 'Наушники SoundBuds', 'Беспроводные наушники с компактным зарядным футляром.', 5990, 18, 9, 2, 'https://images.unsplash.com/photo-1505740420928-5e560c06d30e?auto=format&fit=crop&w=900&q=85'),
(12, 'Наушники Studio Pro', 'Полноразмерные наушники для музыки и звонков.', 12990, 0, 9, 3, 'https://images.unsplash.com/photo-1546435770-a3e426bf472b?auto=format&fit=crop&w=900&q=85'),
(13, 'Зарядное устройство Fast 30W', 'Компактный адаптер быстрой зарядки мощностью 30 Вт.', 1490, 25, 10, 1, 'https://images.unsplash.com/photo-1484704849700-f032a568e944?auto=format&fit=crop&w=900&q=85'),
(14, 'Зарядное устройство Dual 65W', 'Адаптер с двумя портами для зарядки нескольких устройств.', 3490, 9, 10, 3, 'https://images.unsplash.com/photo-1583863788434-e58a36330cf0?auto=format&fit=crop&w=900&q=85'),
(15, 'Кабель USB-C 2 м', 'Прочный кабель USB-C для зарядки и передачи данных.', 790, 0, 10, 2, 'https://images.unsplash.com/photo-1558618666-fcd25c85cd64?auto=format&fit=crop&w=900&q=85'),
(16, 'Наушники Bass Lite', 'Лёгкая гарнитура с микрофоном для ежедневного использования.', 2490, 14, 9, 1, 'https://images.unsplash.com/photo-1518770660439-4636190af475?auto=format&fit=crop&w=900&q=85');

-- Для каждой позиции указаны бренд, модель и ещё две понятные характеристики.
INSERT INTO cps_characteristics (product_id, name, value) VALUES
(1, 'Бренд', 'Nova'), (1, 'Модель', 'Nova X'), (1, 'Память', '128 ГБ'), (1, 'Экран', '6.5 дюйма'),
(2, 'Бренд', 'Samsung'), (2, 'Модель', 'Galaxy A55'), (2, 'Память', '256 ГБ'), (2, 'Экран', '6.6 дюйма'),
(3, 'Бренд', 'Google'), (3, 'Модель', 'Pixel 8a'), (3, 'Память', '128 ГБ'), (3, 'Экран', '6.1 дюйма'),
(4, 'Бренд', 'Tab'), (4, 'Модель', 'Air 11'), (4, 'Память', '128 ГБ'), (4, 'Экран', '11 дюймов'),
(5, 'Бренд', 'Pad'), (5, 'Модель', 'Pro'), (5, 'Память', '256 ГБ'), (5, 'Экран', '11 дюймов'),
(6, 'Бренд', 'WorkBook'), (6, 'Модель', '15'), (6, 'Память', '512 ГБ SSD'), (6, 'ОЗУ', '16 ГБ'),
(7, 'Бренд', 'GameBook'), (7, 'Модель', '16'), (7, 'Память', '1 ТБ SSD'), (7, 'ОЗУ', '32 ГБ'),
(8, 'Бренд', 'Light'), (8, 'Модель', '14'), (8, 'Память', '512 ГБ SSD'), (8, 'ОЗУ', '16 ГБ'),
(9, 'Бренд', 'Vision'), (9, 'Модель', '43'), (9, 'Диагональ', '43 дюйма'), (9, 'Разрешение', '4K'),
(10, 'Бренд', 'Vision'), (10, 'Модель', '55'), (10, 'Диагональ', '55 дюймов'), (10, 'Разрешение', '4K'),
(11, 'Бренд', 'SoundBuds'), (11, 'Модель', 'SB-1'), (11, 'Тип', 'TWS'), (11, 'Связь', 'Bluetooth'),
(12, 'Бренд', 'Studio'), (12, 'Модель', 'Studio Pro'), (12, 'Тип', 'Полноразмерные'), (12, 'Связь', 'Bluetooth'),
(13, 'Бренд', 'CPS Power'), (13, 'Модель', 'Fast 30W'), (13, 'Мощность', '30 Вт'), (13, 'Порт', 'USB-C'),
(14, 'Бренд', 'CPS Power'), (14, 'Модель', 'Dual 65W'), (14, 'Мощность', '65 Вт'), (14, 'Порт', 'USB-C + USB-A'),
(15, 'Бренд', 'CPS Cable'), (15, 'Модель', 'USB-C 2m'), (15, 'Длина', '2 м'), (15, 'Тип', 'USB-C'),
(16, 'Бренд', 'Bass'), (16, 'Модель', 'Lite'), (16, 'Тип', 'Накладные'), (16, 'Подключение', 'Проводное');

INSERT INTO cps_promotions (id, name, description, discount, date_start, date_end) VALUES
(1, 'Неделя гаджетов', 'Скидки на выбранные смартфоны и аксессуары.', 10.00, DATE_SUB(CURDATE(), INTERVAL 7 DAY), DATE_ADD(CURDATE(), INTERVAL 30 DAY)),
(2, 'Зимняя распродажа', 'Специальное предложение на отдельные модели.', 15.00, DATE_SUB(CURDATE(), INTERVAL 2 DAY), DATE_ADD(CURDATE(), INTERVAL 14 DAY));

INSERT INTO cps_promotion_products (promotion_id, product_id) VALUES
(1, 1), (1, 4), (1, 11), (1, 13), (2, 6), (2, 9);
