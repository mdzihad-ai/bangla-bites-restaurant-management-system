
-- =========================================================
-- BANGLA BITES
-- Complete Database Setup
-- Database: bangla_bites_db
-- =========================================================

CREATE DATABASE IF NOT EXISTS bangla_bites_db
CHARACTER SET utf8mb4
COLLATE utf8mb4_unicode_ci;

USE bangla_bites_db;

-- =========================================================
-- 1. RESET DATABASE TABLES
-- WARNING: THIS DELETES EXISTING DATA
-- =========================================================

SET FOREIGN_KEY_CHECKS = 0;

DROP TABLE IF EXISTS order_items;
DROP TABLE IF EXISTS reviews;
DROP TABLE IF EXISTS orders;
DROP TABLE IF EXISTS contact_messages;
DROP TABLE IF EXISTS foods;
DROP TABLE IF EXISTS categories;
DROP TABLE IF EXISTS operating_hours;
DROP TABLE IF EXISTS restaurant_settings;
DROP TABLE IF EXISTS customers;
DROP TABLE IF EXISTS admins;

SET FOREIGN_KEY_CHECKS = 1;


-- =========================================================
-- 2. ADMINS TABLE
-- =========================================================

CREATE TABLE admins (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(120) NOT NULL,
    email VARCHAR(190) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    is_active TINYINT(1) NOT NULL DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;


-- =========================================================
-- 3. CUSTOMERS TABLE
-- Added: address for automatic checkout information
-- =========================================================

CREATE TABLE customers (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(120) NOT NULL,
    email VARCHAR(190) NOT NULL UNIQUE,
    phone VARCHAR(30) NULL,
    address TEXT NULL,
    password_hash VARCHAR(255) NOT NULL,
    is_active TINYINT(1) NOT NULL DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;


-- =========================================================
-- 4. CATEGORIES TABLE
-- =========================================================

CREATE TABLE categories (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL UNIQUE,
    description TEXT NULL,
    sort_order INT NOT NULL DEFAULT 0,
    is_active TINYINT(1) NOT NULL DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;


-- =========================================================
-- 5. FOODS TABLE
-- =========================================================

CREATE TABLE foods (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    category_id INT UNSIGNED NOT NULL,
    name VARCHAR(150) NOT NULL,
    description TEXT NULL,
    price DECIMAL(12,2) NOT NULL DEFAULT 0,
    image VARCHAR(255) NULL,
    is_popular TINYINT(1) NOT NULL DEFAULT 0,
    is_available TINYINT(1) NOT NULL DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        ON UPDATE CURRENT_TIMESTAMP,

    INDEX idx_food_category(category_id),
    INDEX idx_food_available(is_available),

    CONSTRAINT fk_food_category
        FOREIGN KEY(category_id)
        REFERENCES categories(id)
        ON UPDATE CASCADE
        ON DELETE RESTRICT
) ENGINE=InnoDB;


-- =========================================================
-- 6. ORDERS TABLE
-- Added:
-- subtotal_amount
-- order_type
-- service_charge
-- discount_amount
-- =========================================================

CREATE TABLE orders (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,

    order_number VARCHAR(40) NOT NULL UNIQUE,

    customer_id INT UNSIGNED NULL,

    customer_name VARCHAR(120) NOT NULL,

    phone VARCHAR(30) NOT NULL,

    address TEXT NOT NULL,

    subtotal_amount DECIMAL(12,2) NOT NULL DEFAULT 0,

    total_amount DECIMAL(12,2) NOT NULL,

    order_type ENUM('Dine-in','Takeaway')
        NOT NULL DEFAULT 'Takeaway',

    service_charge DECIMAL(12,2) NOT NULL DEFAULT 0,

    discount_amount DECIMAL(12,2) NOT NULL DEFAULT 0,

    payment_method VARCHAR(40) NOT NULL
        DEFAULT 'Cash on Delivery',

    order_status ENUM(
        'Pending',
        'Confirmed',
        'Preparing',
        'Completed',
        'Cancelled'
    ) NOT NULL DEFAULT 'Pending',

    notes TEXT NULL,

    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,

    INDEX idx_order_customer(customer_id),
    INDEX idx_order_status(order_status),
    INDEX idx_order_type(order_type),

    CONSTRAINT fk_order_customer
        FOREIGN KEY(customer_id)
        REFERENCES customers(id)
        ON UPDATE CASCADE
        ON DELETE SET NULL
) ENGINE=InnoDB;


-- =========================================================
-- 7. ORDER ITEMS TABLE
-- =========================================================

CREATE TABLE order_items (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,

    order_id BIGINT UNSIGNED NOT NULL,

    food_id INT UNSIGNED NULL,

    food_name VARCHAR(150) NOT NULL,

    quantity INT UNSIGNED NOT NULL,

    unit_price DECIMAL(12,2) NOT NULL,

    line_total DECIMAL(12,2) NOT NULL,

    CONSTRAINT fk_item_order
        FOREIGN KEY(order_id)
        REFERENCES orders(id)
        ON UPDATE CASCADE
        ON DELETE CASCADE,

    CONSTRAINT fk_item_food
        FOREIGN KEY(food_id)
        REFERENCES foods(id)
        ON UPDATE CASCADE
        ON DELETE SET NULL
) ENGINE=InnoDB;


-- =========================================================
-- 8. REVIEWS TABLE
-- =========================================================

CREATE TABLE reviews (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,

    customer_id INT UNSIGNED NOT NULL,

    rating TINYINT UNSIGNED NOT NULL,

    comment TEXT NOT NULL,

    status ENUM('pending','approved','rejected')
        NOT NULL DEFAULT 'pending',

    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,

    INDEX idx_review_status(status),

    CONSTRAINT chk_review_rating
        CHECK(rating BETWEEN 1 AND 5),

    CONSTRAINT fk_review_customer
        FOREIGN KEY(customer_id)
        REFERENCES customers(id)
        ON UPDATE CASCADE
        ON DELETE CASCADE
) ENGINE=InnoDB;


-- =========================================================
-- 9. CONTACT MESSAGES TABLE
-- =========================================================

CREATE TABLE contact_messages (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,

    name VARCHAR(120) NOT NULL,

    email VARCHAR(190) NOT NULL,

    phone VARCHAR(30) NULL,

    subject VARCHAR(180) NULL,

    message TEXT NOT NULL,

    is_read TINYINT(1) NOT NULL DEFAULT 0,

    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;


-- =========================================================
-- 10. RESTAURANT SETTINGS TABLE
-- =========================================================

CREATE TABLE restaurant_settings (
    setting_key VARCHAR(80) PRIMARY KEY,
    setting_value TEXT NULL
) ENGINE=InnoDB;


-- =========================================================
-- 11. OPERATING HOURS TABLE
-- =========================================================

CREATE TABLE operating_hours (
    id TINYINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,

    day_name VARCHAR(12) NOT NULL UNIQUE,

    open_time TIME NOT NULL DEFAULT '10:00:00',

    close_time TIME NOT NULL DEFAULT '22:00:00',

    is_closed TINYINT(1) NOT NULL DEFAULT 0
) ENGINE=InnoDB;


-- =========================================================
-- 12. INSERT FOOD CATEGORIES
-- =========================================================

INSERT INTO categories
(name, description, sort_order)
VALUES
(
    'Biriyani & Polao',
    'Fragrant rice dishes and traditional Bangladeshi biriyani and polao.',
    1
),
(
    'Main Dishes',
    'Traditional Bangladeshi meat and fish dishes.',
    2
),
(
    'Snacks & Street Food',
    'Popular Bangladeshi street-food favorites and snacks.',
    3
),
(
    'Desserts',
    'Traditional Bangladeshi sweets and delicious desserts.',
    4
),
(
    'Drinks',
    'Refreshing traditional Bangladeshi drinks.',
    5
);


-- =========================================================
-- 13. INSERT FOOD ITEMS
-- =========================================================

INSERT INTO foods
(category_id, name, description, price, is_popular, is_available)
VALUES

-- BIRIYANI & POLAO

(1, 'Kacchi Biryani',
'Aromatic basmati rice layered with tender mutton, potatoes and traditional spices.',
85000, 1, 1),

(1, 'Chicken Biryani',
'Flavorful basmati rice cooked with juicy chicken and authentic biryani spices.',
55000, 1, 1),

(1, 'Beef Tehari',
'Traditional Bangladeshi rice dish cooked with tender beef and fragrant spices.',
65000, 0, 1),

(1, 'Morog Polao',
'Delicious fragrant polao served with tender chicken and rich traditional flavor.',
60000, 0, 1),

(1, 'Beef Biryani',
'Aromatic basmati rice served with perfectly seasoned and tender beef.',
75000, 0, 1),

(1, 'Chicken Polao',
'Traditional Bangladeshi polao prepared with fragrant rice and flavorful chicken.',
55000, 0, 1),


-- MAIN DISHES

(2, 'Beef Kala Bhuna',
'Slow-cooked beef prepared with roasted spices for a rich and authentic flavor.',
85000, 1, 1),

(2, 'Chicken Roast',
'Juicy chicken roasted in a rich, creamy and aromatic traditional sauce.',
65000, 1, 1),

(2, 'Chicken Curry',
'Tender chicken simmered in a delicious homemade Bangladeshi curry.',
50000, 0, 1),

(2, 'Shorshe Ilish',
'Traditional hilsa fish cooked in a rich and flavorful mustard sauce.',
95000, 0, 1),

(2, 'Rui Fish Curry',
'Fresh rui fish cooked in a traditional Bengali spiced gravy.',
60000, 0, 1),


-- SNACKS & STREET FOOD

(3, 'Chicken Samosa',
'Crispy golden pastry filled with deliciously seasoned chicken.',
15000, 0, 1),

(3, 'Vegetable Singara',
'Crunchy triangular pastry stuffed with spiced vegetables and potatoes.',
10000, 0, 1),

(3, 'Fuchka',
'Crispy shells filled with spicy mashed potatoes, chickpeas and tangy tamarind water.',
25000, 1, 1),

(3, 'Chicken Shami Kebab',
'Soft and flavorful chicken kebabs blended with aromatic spices.',
30000, 0, 1),

(3, 'Vegetable Chop',
'Crispy fried vegetable patties with a delicious spiced filling.',
12000, 0, 1),

(3, 'Chicken Roll',
'Soft paratha wrapped around spicy chicken filling and fresh vegetables.',
30000, 0, 1),


-- DESSERTS

(4, 'Mishti Doi',
'Traditional Bengali sweet yogurt with a creamy texture and caramelized sweetness.',
20000, 0, 1),

(4, 'Rasmalai',
'Soft cottage cheese dumplings soaked in rich, creamy and sweetened milk.',
25000, 0, 1),

(4, 'Jorda',
'Traditional sweet rice dessert prepared with aromatic spices and dried fruits.',
20000, 0, 1),

(4, 'Gulab Jamun',
'Soft golden milk dumplings soaked in delicious fragrant sugar syrup.',
20000, 0, 1),


-- DRINKS

(5, 'Borhani',
'Refreshing traditional Bangladeshi yogurt drink with mint and aromatic spices.',
18000, 1, 1),

(5, 'Mango Lassi',
'Creamy yogurt blended with sweet mango for a refreshing tropical drink.',
25000, 0, 1),

(5, 'Lemon Mint Sharbat',
'Refreshing lemon drink blended with fresh mint for a cooling taste.',
15000, 0, 1),

(5, 'Milk Tea (Dudh Cha)',
'Traditional Bangladeshi milk tea brewed with rich tea leaves and milk.',
12000, 0, 1);


-- =========================================================
-- 14. INSERT RESTAURANT SETTINGS
-- Includes loyalty offers and takeaway charges
-- =========================================================

INSERT INTO restaurant_settings
(setting_key, setting_value)
VALUES

('restaurant_name', 'BANGLA BITES'),

('tagline', 'Authentic Bangladeshi Restaurant in Indonesia'),

('address', 'J86W+Q34, Desa_karangsentul, Karangsentul, Kec. Padamara, Kabupaten Purbalingga, Jawa Tengah 53372'),

('phone', '+62 123 456 7890'),

('email', 'banglabites@gmail.com'),

('instagram', '@banglabite_bd'),

('facebook', '@banglabite_bd'),

('map_embed_url', '<iframe src="https://www.google.com/maps/embed?pb=!1m18!1m12!1m3!1d3956.694400033855!2d109.34262937626572!3d-7.388101572733292!2m3!1f0!2f0!3f0!3m2!1i1024!2i768!4f13.1!3m3!1m2!1s0x2e6559007853d0f1%3A0x94f4a4bdfbfa7ec!2sBangla%20Bites%20%E2%80%94%20Authentic%20Bangladeshi%20Restaurant%20in%20Indonesia!5e0!3m2!1sen!2sid!4v1797088132786!5m2!1sen!2sid" width="400" height="450" style="border:0;" allowfullscreen="" loading="lazy" referrerpolicy="strict-origin-when-cross-origin"></iframe>'),

-- TAKEAWAY SERVICE CHARGE
('takeaway_service_charge', '5000'),

-- CUSTOMER LOYALTY DISCOUNT
('loyalty_discount_enabled', '1'),

('loyalty_discount_percent', '10'),

('loyalty_min_completed_orders', '1');


-- =========================================================
-- 15. INSERT RESTAURANT OPERATING HOURS
-- =========================================================

INSERT INTO operating_hours
(day_name, open_time, close_time, is_closed)
VALUES

('Monday', '10:00:00', '22:00:00', 0),

('Tuesday', '10:00:00', '22:00:00', 0),

('Wednesday', '10:00:00', '22:00:00', 0),

('Thursday', '10:00:00', '22:00:00', 0),

('Friday', '13:00:00', '22:00:00', 0),

('Saturday', '10:00:00', '22:00:00', 0),

('Sunday', '10:00:00', '22:00:00', 0);
