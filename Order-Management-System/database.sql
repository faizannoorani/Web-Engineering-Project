-- =========================================================
-- ShopEase - Order Management System : Database Setup
-- Run:   bash setup.sh      (or:  mysql -u root -p < database.sql)
--
-- WARNING: this rebuilds all tables, so existing test data
-- (users, orders, products) is reset to the starter data below.
-- =========================================================

CREATE DATABASE IF NOT EXISTS web_engineering CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE web_engineering;

SET FOREIGN_KEY_CHECKS = 0;
DROP TABLE IF EXISTS order_items;
DROP TABLE IF EXISTS orders;
DROP TABLE IF EXISTS products;
DROP TABLE IF EXISTS categories;
DROP TABLE IF EXISTS users;
SET FOREIGN_KEY_CHECKS = 1;

-- ---------------------------------------------------------
-- Users: admins, employees and customers
-- ---------------------------------------------------------
CREATE TABLE users (
    id            INT AUTO_INCREMENT PRIMARY KEY,
    full_name     VARCHAR(100) NOT NULL,
    username      VARCHAR(50)  NOT NULL UNIQUE,
    email         VARCHAR(120) UNIQUE,
    phone         VARCHAR(15),
    address       TEXT,
    password_hash VARCHAR(255) NOT NULL,
    role          ENUM('admin', 'employee', 'customer') NOT NULL DEFAULT 'customer',
    created_at    TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- ---------------------------------------------------------
-- Product categories
-- ---------------------------------------------------------
CREATE TABLE categories (
    id          INT AUTO_INCREMENT PRIMARY KEY,
    name        VARCHAR(60)  NOT NULL,
    slug        VARCHAR(60)  NOT NULL UNIQUE,
    description VARCHAR(255),
    image       VARCHAR(255),
    sort_order  INT NOT NULL DEFAULT 0
);

-- ---------------------------------------------------------
-- Products
-- ---------------------------------------------------------
CREATE TABLE products (
    id          INT AUTO_INCREMENT PRIMARY KEY,
    category_id INT NOT NULL,
    name        VARCHAR(150) NOT NULL,
    description TEXT,
    price       DECIMAL(10,2) NOT NULL,
    old_price   DECIMAL(10,2),
    image       VARCHAR(255),
    stock       INT NOT NULL DEFAULT 0,
    rating      DECIMAL(2,1) NOT NULL DEFAULT 4.5,
    is_featured TINYINT(1) NOT NULL DEFAULT 0,
    is_active   TINYINT(1) NOT NULL DEFAULT 1,
    created_at  TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (category_id) REFERENCES categories(id)
);

-- ---------------------------------------------------------
-- Orders: placed online by customers, or entered by employees
-- ---------------------------------------------------------
CREATE TABLE orders (
    id              INT AUTO_INCREMENT PRIMARY KEY,
    source          ENUM('online', 'employee') NOT NULL DEFAULT 'online',
    customer_id     INT NULL,
    employee_id     INT NULL,
    customer_name   VARCHAR(100) NOT NULL,
    contact         VARCHAR(15)  NOT NULL,
    whatsapp        VARCHAR(15),
    address         TEXT NOT NULL,
    amount          DECIMAL(10,2) NOT NULL,
    description     TEXT,
    payment_method  ENUM('cod', 'partial', 'full') NOT NULL,
    received        DECIMAL(10,2) NOT NULL DEFAULT 0,
    receipt_path    VARCHAR(255),
    status          ENUM('pending', 'approved', 'rejected') NOT NULL DEFAULT 'pending',
    dispatch_status ENUM('not_ready', 'ready', 'dispatched', 'returned') NOT NULL DEFAULT 'not_ready',
    tracking_number VARCHAR(50),
    created_at      TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    reviewed_at     TIMESTAMP NULL,
    FOREIGN KEY (customer_id) REFERENCES users(id),
    FOREIGN KEY (employee_id) REFERENCES users(id)
);

CREATE TABLE order_items (
    id           INT AUTO_INCREMENT PRIMARY KEY,
    order_id     INT NOT NULL,
    product_id   INT NULL,
    product_name VARCHAR(150) NOT NULL,
    price        DECIMAL(10,2) NOT NULL,
    quantity     INT NOT NULL,
    FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE CASCADE,
    FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE SET NULL
);

-- ---------------------------------------------------------
-- Starter accounts
--   Admins:    faizan, mateen, qasim, daniyal   (password 123456)
--   Employees: hamza / hamza123, fatima / fatima123
--   Customer:  ahmed / 123456
-- ---------------------------------------------------------
INSERT INTO users (full_name, username, email, phone, address, password_hash, role) VALUES
('Faizan Noorani', 'faizan',  'faizan@shopease.pk',  NULL, NULL, '$2y$10$lQWZqKy9orOxhCd07plsUO26PjHykywvMOBbE5vBxLXbIIGthG9PS', 'admin'),
('Mateen Arshad',  'mateen',  'mateen@shopease.pk',  NULL, NULL, '$2y$10$lQWZqKy9orOxhCd07plsUO26PjHykywvMOBbE5vBxLXbIIGthG9PS', 'admin'),
('Qasim',          'qasim',   'qasim@shopease.pk',   NULL, NULL, '$2y$10$lQWZqKy9orOxhCd07plsUO26PjHykywvMOBbE5vBxLXbIIGthG9PS', 'admin'),
('Daniyal',        'daniyal', 'daniyal@shopease.pk', NULL, NULL, '$2y$10$lQWZqKy9orOxhCd07plsUO26PjHykywvMOBbE5vBxLXbIIGthG9PS', 'admin'),
('Hamza Raza',     'hamza',   'hamza@shopease.pk',   NULL, NULL, '$2y$10$AoD1BvSiA34c/VAAA.u6ru4KFTAJJm5jSzeeYpFWFuOhd8VsYI6OO', 'employee'),
('Fatima Zahra',   'fatima',  'fatima@shopease.pk',  NULL, NULL, '$2y$10$HYs2YHcEJ0ve48H5VgDpx.TFsXPID3tvOY0wPBhGyFpDkx0zZkubu', 'employee'),
('Ahmed Khan',     'ahmed',   'ahmed@example.com', '03001234567', 'House 5, Street 3, G-10, Islamabad', '$2y$10$lQWZqKy9orOxhCd07plsUO26PjHykywvMOBbE5vBxLXbIIGthG9PS', 'customer');

-- ---------------------------------------------------------
-- Categories
-- ---------------------------------------------------------
INSERT INTO categories (id, name, slug, description, image, sort_order) VALUES
(1, 'Shoes',    'shoes',    'Sneakers, formal shoes, sandals and boots', 'images/categories/shoes.svg',    1),
(2, 'Shirts',   'shirts',   'T-shirts, polos, casual and formal shirts', 'images/categories/shirts.svg',   2),
(3, 'Clothing', 'clothing', 'Kurtas, jeans, jackets and hoodies',        'images/categories/clothing.svg', 3),
(4, 'Perfumes', 'perfumes', 'Fragrances for men and women',               'images/categories/perfumes.svg', 4),
(5, 'Watches',  'watches',  'Analog, sports and smart watches',          'images/categories/watches.svg',  5),
(6, 'Bags',     'bags',     'Backpacks, handbags and travel bags',       'images/categories/bags.svg',     6);

-- ---------------------------------------------------------
-- Products (images in images/products/)
-- ---------------------------------------------------------
INSERT INTO products (category_id, name, description, price, old_price, image, stock, rating, is_featured) VALUES
-- Shoes
(1, 'Urban Runner Sneakers',       'Lightweight mesh running sneakers with cushioned sole for all-day comfort.', 4499, 5999, 'images/products/shoe-sneaker-blue.svg',  40, 4.6, 1),
(1, 'Classic White Sneakers',      'Minimal everyday white sneakers that go with everything.',                  3799, 4500, 'images/products/shoe-sneaker-white.svg', 55, 4.4, 0),
(1, 'Oxford Leather Formal Shoes', 'Genuine leather oxford shoes for office and formal events.',               6999, 8499, 'images/products/shoe-formal-brown.svg',  25, 4.7, 1),
(1, 'Black Derby Formal Shoes',    'Polished black derby shoes with comfortable insole.',                       5999, NULL, 'images/products/shoe-formal-black.svg',  30, 4.3, 0),
(1, 'Summer Comfort Sandals',      'Soft strap sandals, perfect for summer and travel.',                        1899, 2499, 'images/products/shoe-sandal-tan.svg',    60, 4.2, 0),
(1, 'Trail Hiking Boots',          'Rugged water-resistant boots with strong grip.',                            8499, 9999, 'images/products/shoe-boot-olive.svg',    15, 4.8, 1),
-- Shirts
(2, 'Cotton Crew Neck T-Shirt',    '100% cotton breathable t-shirt, regular fit.',          999,  1499, 'images/products/shirt-tee-red.svg',      120, 4.4, 1),
(2, 'Graphic Print T-Shirt',       'Soft cotton tee with modern graphic print.',            1199, NULL, 'images/products/shirt-tee-black.svg',    90, 4.1, 0),
(2, 'Pique Polo Shirt',            'Classic polo shirt with ribbed collar and cuffs.',      1799, 2299, 'images/products/shirt-polo-navy.svg',    70, 4.5, 1),
(2, 'Slim Fit Formal Shirt',       'Wrinkle-free slim fit shirt for office wear.',          2499, 2999, 'images/products/shirt-formal-sky.svg',   65, 4.6, 0),
(2, 'Oxford Casual Shirt',         'Button-down oxford shirt for a smart casual look.',     2199, NULL, 'images/products/shirt-formal-white.svg', 50, 4.3, 0),
(2, 'Check Flannel Shirt',         'Warm brushed flannel shirt in classic checks.',         2699, 3299, 'images/products/shirt-check-green.svg',  35, 4.5, 0),
-- Clothing
(3, 'Embroidered Cotton Kurta',    'Lawn cotton kurta with neat embroidery on the neckline.', 3499, 4299, 'images/products/cloth-kurta-white.svg',    45, 4.7, 1),
(3, 'Slim Fit Denim Jeans',        'Stretchable slim fit jeans in classic blue wash.',         2999, 3799, 'images/products/cloth-jeans-blue.svg',     80, 4.4, 0),
(3, 'Winter Puffer Jacket',        'Insulated puffer jacket to keep you warm in winter.',      7499, 9499, 'images/products/cloth-jacket-black.svg',   20, 4.6, 1),
(3, 'Fleece Pullover Hoodie',      'Cozy fleece hoodie with front pocket.',                    2799, NULL, 'images/products/cloth-hoodie-grey.svg',    55, 4.5, 0),
(3, 'Printed Lawn Dress',          'Light printed lawn dress, ideal for summer.',              3999, 4999, 'images/products/cloth-dress-pink.svg',     30, 4.6, 0),
(3, 'Chino Trousers',              'Comfortable cotton chinos with a tapered fit.',            2499, 2999, 'images/products/cloth-trousers-beige.svg', 40, 4.2, 0),
-- Perfumes
(4, 'Oud Royale Eau de Parfum',    'Rich oud fragrance with warm amber notes. 100 ml.',        5499, 6999, 'images/products/perfume-oud-gold.svg',     35, 4.8, 1),
(4, 'Ocean Breeze Eau de Toilette','Fresh aquatic scent for everyday wear. 100 ml.',           3299, 3999, 'images/products/perfume-ocean-blue.svg',   50, 4.4, 0),
(4, 'Rose Bloom Eau de Parfum',    'Floral rose fragrance for women. 75 ml.',                  4299, NULL, 'images/products/perfume-rose-pink.svg',    40, 4.6, 1),
(4, 'Midnight Musk Perfume',       'Deep musk fragrance for evenings. 100 ml.',                3899, 4599, 'images/products/perfume-musk-black.svg',   45, 4.5, 0),
(4, 'Citrus Fresh Body Mist',      'Light citrus body mist. 150 ml.',                          1299, 1599, 'images/products/perfume-citrus-green.svg', 90, 4.1, 0),
-- Watches
(5, 'Classic Leather Strap Watch', 'Analog watch with genuine leather strap.',                 4999, 6499,  'images/products/watch-leather-brown.svg', 30, 4.5, 1),
(5, 'Steel Chronograph Watch',     'Stainless steel chronograph, water resistant.',            8999, 10999, 'images/products/watch-steel-silver.svg',  18, 4.7, 0),
(5, 'Sports Digital Watch',        'Shock-resistant digital watch with stopwatch.',            2499, 2999,  'images/products/watch-sport-black.svg',   60, 4.3, 0),
(5, 'Smart Fitness Watch',         'Heart rate, steps and notifications on your wrist.',       6499, 7999,  'images/products/watch-smart-blue.svg',    40, 4.4, 1),
-- Bags
(6, 'Laptop Backpack',             'Water-resistant backpack with padded 15.6" laptop sleeve.', 3499, 4499, 'images/products/bag-backpack-navy.svg',  50, 4.6, 1),
(6, 'Leather Handbag',             'Elegant handbag with spacious compartments.',               4999, 5999, 'images/products/bag-handbag-maroon.svg', 25, 4.5, 0),
(6, 'Travel Duffel Bag',           'Large duffel bag for weekend trips.',                        3999, NULL, 'images/products/bag-duffel-olive.svg',   30, 4.3, 0),
(6, 'Mini Sling Bag',              'Compact sling bag for daily essentials.',                    1799, 2299, 'images/products/bag-sling-tan.svg',      70, 4.2, 0);
