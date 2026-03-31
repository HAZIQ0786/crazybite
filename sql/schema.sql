-- Food Ordering Application Database Schema
-- Run this script in phpMyAdmin or MySQL CLI

CREATE DATABASE IF NOT EXISTS food_ordering CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE food_ordering;

-- -------------------------------------------------------
-- Users Table
-- -------------------------------------------------------
CREATE TABLE IF NOT EXISTS users (
    id          INT AUTO_INCREMENT PRIMARY KEY,
    name        VARCHAR(100) NOT NULL,
    email       VARCHAR(150) NOT NULL UNIQUE,
    password    VARCHAR(255) NOT NULL,
    phone       VARCHAR(20),
    address     TEXT,
    role        ENUM('customer','admin') NOT NULL DEFAULT 'customer',
    created_at  TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- -------------------------------------------------------
-- Categories Table
-- -------------------------------------------------------
CREATE TABLE IF NOT EXISTS categories (
    id          INT AUTO_INCREMENT PRIMARY KEY,
    name        VARCHAR(100) NOT NULL,
    description VARCHAR(255),
    icon        VARCHAR(50) DEFAULT 'fa-utensils',
    created_at  TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- -------------------------------------------------------
-- Food Items Table
-- -------------------------------------------------------
CREATE TABLE IF NOT EXISTS food_items (
    id           INT AUTO_INCREMENT PRIMARY KEY,
    category_id  INT NOT NULL,
    name         VARCHAR(150) NOT NULL,
    description  TEXT,
    price        DECIMAL(10,2) NOT NULL,
    image        VARCHAR(255) DEFAULT 'default.jpg',
    is_available TINYINT(1) NOT NULL DEFAULT 1,
    created_at   TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (category_id) REFERENCES categories(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- -------------------------------------------------------
-- Cart Table
-- -------------------------------------------------------
CREATE TABLE IF NOT EXISTS cart (
    id           INT AUTO_INCREMENT PRIMARY KEY,
    user_id      INT NOT NULL,
    food_item_id INT NOT NULL,
    quantity     INT NOT NULL DEFAULT 1,
    added_at     TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id)      REFERENCES users(id)      ON DELETE CASCADE,
    FOREIGN KEY (food_item_id) REFERENCES food_items(id) ON DELETE CASCADE,
    UNIQUE KEY unique_cart_item (user_id, food_item_id)
) ENGINE=InnoDB;

-- -------------------------------------------------------
-- Orders Table
-- -------------------------------------------------------
CREATE TABLE IF NOT EXISTS orders (
    id               INT AUTO_INCREMENT PRIMARY KEY,
    user_id          INT NOT NULL,
    total_amount     DECIMAL(10,2) NOT NULL,
    status           ENUM('pending','confirmed','preparing','out_for_delivery','delivered','cancelled') NOT NULL DEFAULT 'pending',
    payment_method   ENUM('cash_on_delivery','credit_card','debit_card','upi') NOT NULL DEFAULT 'cash_on_delivery',
    payment_status   ENUM('pending','paid','failed') NOT NULL DEFAULT 'pending',
    delivery_address TEXT NOT NULL,
    notes            TEXT,
    created_at       TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at       TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- -------------------------------------------------------
-- Order Items Table
-- -------------------------------------------------------
CREATE TABLE IF NOT EXISTS order_items (
    id           INT AUTO_INCREMENT PRIMARY KEY,
    order_id     INT NOT NULL,
    food_item_id INT NOT NULL,
    quantity     INT NOT NULL,
    price        DECIMAL(10,2) NOT NULL,
    FOREIGN KEY (order_id)     REFERENCES orders(id)     ON DELETE CASCADE,
    FOREIGN KEY (food_item_id) REFERENCES food_items(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- -------------------------------------------------------
-- Seed: Default Admin User  (password: Admin@123)
-- -------------------------------------------------------
INSERT INTO users (name, email, password, role) VALUES
('Administrator', 'admin@foodorder.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'admin');

-- -------------------------------------------------------
-- Seed: Categories
-- -------------------------------------------------------
INSERT INTO categories (name, description, icon) VALUES
('Appetizers',   'Start your meal right',          'fa-pepper-hot'),
('Main Course',  'Hearty and satisfying mains',    'fa-bowl-food'),
('Burgers',      'Juicy handcrafted burgers',      'fa-burger'),
('Pizza',        'Wood-fired stone-baked pizzas',  'fa-pizza-slice'),
('Pasta',        'Classic Italian pasta dishes',   'fa-plate-wheat'),
('Salads',       'Fresh and healthy salads',       'fa-seedling'),
('Desserts',     'Sweet treats to finish',         'fa-ice-cream'),
('Beverages',    'Drinks & refreshments',          'fa-mug-hot');

-- -------------------------------------------------------
-- Seed: Food Items
-- -------------------------------------------------------
INSERT INTO food_items (category_id, name, description, price, image) VALUES
-- Appetizers
(1, 'Crispy Spring Rolls',    'Golden fried rolls stuffed with vegetables and glass noodles.',    4.99,  'spring_rolls.jpg'),
(1, 'Chicken Wings',          'Spicy buffalo-glazed wings served with ranch dip.',                6.99,  'chicken_wings.jpg'),
(1, 'Mozzarella Sticks',      'Deep-fried mozzarella with marinara dipping sauce.',               5.49,  'mozzarella_sticks.jpg'),
(1, 'Garlic Bread',           'Toasted baguette with herb garlic butter.',                        3.49,  'garlic_bread.jpg'),
-- Main Course
(2, 'Grilled Chicken Steak',  'Marinated chicken breast grilled to perfection.',                  12.99, 'grilled_chicken.jpg'),
(2, 'BBQ Ribs',               'Slow-cooked pork ribs with smoky BBQ sauce.',                      17.99, 'bbq_ribs.jpg'),
(2, 'Vegetable Stir-Fry',     'Fresh seasonal vegetables wok-tossed in savory sauce.',            9.99,  'veggie_stirfry.jpg'),
(2, 'Fish & Chips',           'Beer-battered cod fillet with crispy fries.',                      13.99, 'fish_chips.jpg'),
-- Burgers
(3, 'Classic Cheeseburger',   'Beef patty, cheddar, lettuce, tomato, pickles.',                   8.99,  'cheeseburger.jpg'),
(3, 'Bacon BBQ Burger',       'Double patty, crispy bacon, BBQ sauce, onion rings.',              11.49, 'bacon_bbq_burger.jpg'),
(3, 'Mushroom Swiss Burger',  'Beef patty, sautéed mushrooms, Swiss cheese.',                     9.99,  'mushroom_burger.jpg'),
(3, 'Veggie Burger',          'Chickpea patty with avocado, sprouts, tomato.',                    8.49,  'veggie_burger.jpg'),
-- Pizza
(4, 'Margherita Pizza',       'Classic tomato, fresh mozzarella, and basil.',                     10.99, 'margherita.jpg'),
(4, 'Pepperoni Pizza',        'Loaded with spicy pepperoni and mozzarella.',                      12.99, 'pepperoni.jpg'),
(4, 'BBQ Chicken Pizza',      'Grilled chicken, red onion, BBQ sauce, cilantro.',                 13.49, 'bbq_chicken_pizza.jpg'),
(4, 'Veggie Supreme Pizza',   'Bell peppers, olives, mushrooms, corn on tomato base.',            11.49, 'veggie_supreme.jpg'),
-- Pasta
(5, 'Spaghetti Bolognese',    'Slow-cooked beef ragu on al dente spaghetti.',                     11.99, 'spaghetti_bol.jpg'),
(5, 'Fettuccine Alfredo',     'Creamy parmesan Alfredo sauce with fettuccine.',                   10.99, 'fettuccine.jpg'),
(5, 'Penne Arrabbiata',       'Spicy tomato sauce with garlic and chilli flakes.',                9.49,  'penne_arrabiata.jpg'),
(5, 'Lasagna',                'Layers of pasta, beef ragu, and béchamel.',                        12.49, 'lasagna.jpg'),
-- Salads
(6, 'Caesar Salad',           'Romaine, croutons, parmesan, Caesar dressing.',                    7.99,  'caesar.jpg'),
(6, 'Greek Salad',            'Tomatoes, cucumber, olives, feta, oregano.',                       7.49,  'greek_salad.jpg'),
(6, 'Quinoa Power Bowl',      'Quinoa, avocado, chickpeas, mixed greens.',                        9.99,  'quinoa_bowl.jpg'),
-- Desserts
(7, 'Chocolate Lava Cake',    'Warm chocolate cake with gooey molten centre.',                    5.99,  'lava_cake.jpg'),
(7, 'New York Cheesecake',    'Classic creamy cheesecake on a graham cracker crust.',             5.49,  'cheesecake.jpg'),
(7, 'Tiramisu',               'Italian coffee mascarpone dessert.',                               5.99,  'tiramisu.jpg'),
(7, 'Ice Cream Sundae',       'Three scoops with caramel, chocolate and whipped cream.',          4.99,  'sundae.jpg'),
-- Beverages
(8, 'Fresh Lemonade',         'Freshly squeezed lemonade with mint.',                             2.99,  'lemonade.jpg'),
(8, 'Mango Smoothie',         'Thick mango puree blended with yoghurt.',                          3.99,  'mango_smoothie.jpg'),
(8, 'Iced Coffee',            'Cold brew coffee over ice with cream.',                            3.49,  'iced_coffee.jpg'),
(8, 'Sparkling Water',        '500 ml chilled sparkling mineral water.',                          1.99,  'sparkling.jpg');
