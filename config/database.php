<?php
/**
 * Database Configuration — Auto-Setup via XAMPP
 * Connects to MySQL, creates the DB & tables automatically on first run.
 */

/* ── XAMPP MySQL credentials (change only if you customised XAMPP) ── */
define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');          // XAMPP default: no password
define('DB_NAME', 'food_ordering');
define('DB_PORT', 3306);        // XAMPP default MySQL port

define('SITE_NAME', 'Crazy Bite');
define('SITE_URL',  'http://localhost/pro');
define('CURRENCY',  'Rs.');
define('TAX_RATE',  0.0);
define('FREE_DELIVERY_ABOVE', 700.00);
define('DELIVERY_FEE', 100.00);

/* ══════════════════════════════════════════════════════════
   STEP 1 — Connect to MySQL server WITHOUT selecting a DB
   (so we can create the DB if it doesn't exist yet)
   ══════════════════════════════════════════════════════════ */
$conn = new mysqli(DB_HOST, DB_USER, DB_PASS, '', DB_PORT);

if ($conn->connect_error) {
    $errMsg  = "Cannot connect to XAMPP MySQL (localhost:".DB_PORT.").<br>";
    $errMsg .= "Please make sure:<br>";
    $errMsg .= "1. XAMPP Control Panel → MySQL is <strong>Started</strong><br>";
    $errMsg .= "2. Username/password in config/database.php are correct<br>";
    $errMsg .= "<small>Error: " . htmlspecialchars($conn->connect_error) . "</small>";
    die('<!DOCTYPE html><html><body style="font-family:sans-serif;padding:40px;color:#c00">'
        . '<h2>⚠ Database Connection Failed</h2>' . $errMsg . '</body></html>');
}

$conn->set_charset('utf8mb4');

/* ══════════════════════════════════════════════════════════
   STEP 2 — Create database if it doesn't exist
   ══════════════════════════════════════════════════════════ */
$conn->query("CREATE DATABASE IF NOT EXISTS `" . DB_NAME . "`
              CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");

if ($conn->error) {
    die('<b>Could not create database:</b> ' . htmlspecialchars($conn->error));
}

$conn->select_db(DB_NAME);

/* ══════════════════════════════════════════════════════════
   STEP 3 — Create tables (safe: IF NOT EXISTS)
   ══════════════════════════════════════════════════════════ */
$tables = [

"CREATE TABLE IF NOT EXISTS users (
    id         INT AUTO_INCREMENT PRIMARY KEY,
    name       VARCHAR(100) NOT NULL,
    email      VARCHAR(150) NOT NULL UNIQUE,
    password   VARCHAR(255) NOT NULL,
    phone      VARCHAR(20),
    address    TEXT,
    role       ENUM('customer','admin') NOT NULL DEFAULT 'customer',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB",

"CREATE TABLE IF NOT EXISTS categories (
    id          INT AUTO_INCREMENT PRIMARY KEY,
    name        VARCHAR(100) NOT NULL,
    description VARCHAR(255),
    icon        VARCHAR(50) DEFAULT 'fa-utensils',
    created_at  TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB",

"CREATE TABLE IF NOT EXISTS food_items (
    id           INT AUTO_INCREMENT PRIMARY KEY,
    category_id  INT NOT NULL,
    name         VARCHAR(150) NOT NULL,
    description  TEXT,
    price        DECIMAL(10,2) NOT NULL,
    image        VARCHAR(255) DEFAULT 'default.jpg',
    is_available TINYINT(1) NOT NULL DEFAULT 1,
    created_at   TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (category_id) REFERENCES categories(id) ON DELETE CASCADE
) ENGINE=InnoDB",

"CREATE TABLE IF NOT EXISTS cart (
    id           INT AUTO_INCREMENT PRIMARY KEY,
    user_id      INT NOT NULL,
    food_item_id INT NOT NULL,
    quantity     INT NOT NULL DEFAULT 1,
    added_at     TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id)      REFERENCES users(id)      ON DELETE CASCADE,
    FOREIGN KEY (food_item_id) REFERENCES food_items(id) ON DELETE CASCADE,
    UNIQUE KEY unique_cart_item (user_id, food_item_id)
) ENGINE=InnoDB",

"CREATE TABLE IF NOT EXISTS orders (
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
) ENGINE=InnoDB",

"CREATE TABLE IF NOT EXISTS order_items (
    id           INT AUTO_INCREMENT PRIMARY KEY,
    order_id     INT NOT NULL,
    food_item_id INT NOT NULL,
    quantity     INT NOT NULL,
    price        DECIMAL(10,2) NOT NULL,
    FOREIGN KEY (order_id)     REFERENCES orders(id)     ON DELETE CASCADE,
    FOREIGN KEY (food_item_id) REFERENCES food_items(id) ON DELETE CASCADE
) ENGINE=InnoDB",

];

foreach ($tables as $sql) {
    if (!$conn->query($sql)) {
        die('<b>Table creation failed:</b> ' . htmlspecialchars($conn->error)
            . '<pre>' . htmlspecialchars($sql) . '</pre>');
    }
}

/* ══════════════════════════════════════════════════════════
   STEP 4 — Seed default data
   ══════════════════════════════════════════════════════════ */

// Admin user  (password: Admin@123)
if ((int)$conn->query("SELECT COUNT(*) FROM users")->fetch_row()[0] === 0) {
    $hash = password_hash('Admin@123', PASSWORD_BCRYPT);
    $conn->query("INSERT INTO users (name, email, password, role)
                  VALUES ('Administrator', 'admin@foodorder.com', '$hash', 'admin')");
}

// ── Full menu re-seed: runs once when Crazy Bite categories are not yet present ──
if ((int)$conn->query("SELECT COUNT(*) FROM categories WHERE name='Pizza'")->fetch_row()[0] === 0
    || (int)$conn->query("SELECT COUNT(*) FROM food_items WHERE name='Zinger Burger'")->fetch_row()[0] === 0) {

    // Wipe old data (disable FK checks so dependent tables don't block us)
    $conn->query('SET FOREIGN_KEY_CHECKS=0');
    $conn->query('TRUNCATE TABLE food_items');
    $conn->query('TRUNCATE TABLE categories');
    $conn->query('TRUNCATE TABLE cart');
    $conn->query('SET FOREIGN_KEY_CHECKS=1');

    // ────────────────── CATEGORIES ──────────────────
    $conn->query("INSERT INTO categories (name, description, icon) VALUES
        ('Pizza',          'Stone-baked pizzas — 4 sizes available',   'fa-pizza-slice'),
        ('Special Pizza',  'Crazy Bite signature loaded pizzas',        'fa-crown'),
        ('Burgers',        'Juicy handcrafted burgers',                 'fa-burger'),
        ('Shawarma',       'Freshly rolled shawarmas & platters',       'fa-wheat-awn'),
        ('Paratha Roll',   'Hot paratha rolls & wraps',                 'fa-bread-slice'),
        ('Fries',          'Crispy loaded fries — Medium & Large',      'fa-pepper-hot'),
        ('Chicken Wings',  'Wings & nuggets (5 pc / 10 pc)',            'fa-drumstick-bite'),
        ('Pasta',          'Chef special pasta dishes',                 'fa-plate-wheat'),
        ('Ice Cream',      'Premium scoops — 6 flavours',              'fa-ice-cream'),
        ('Deals',          'Value combos & family deals',               'fa-tags')");
}

// Live-update icons if already seeded with old values
$conn->query("UPDATE categories SET icon='fa-crown'       WHERE name='Special Pizza' AND icon='fa-star'");
$conn->query("UPDATE categories SET icon='fa-wheat-awn'   WHERE name='Shawarma'     AND icon='fa-drumstick-bite'");
$conn->query("UPDATE categories SET icon='fa-pepper-hot'  WHERE name='Fries'        AND icon='fa-bowl-food'");

// ────────────────── FOOD ITEMS ──────────────────
// (category_id references the 10 categories inserted above)
if ((int)$conn->query("SELECT COUNT(*) FROM food_items")->fetch_row()[0] === 0) {
    $conn->query("INSERT INTO food_items (category_id, name, description, price) VALUES
        (1,'Chicken Tikka Pizza','Chicken Tikka, Cheese, Tomato. Available S/M/L/F.',1200),
        (1,'Chicken Fajita Pizza','Fajita Chicken, Capsicum, Cheese. Available S/M/L/F.',1200),
        (1,'Tandori Chicken Pizza','Tandori Chicken, Black Olive, Capsicum, Tomato, Cheese.',1200),
        (1,'Super Supreme Pizza','Chicken Tikka, Capsicum, Tomato, Cheese.',1200),
        (1,'Hot & Spicy Pizza','Fajita Chicken, Capsicum, Jalapino, Cheese.',1200),
        (1,'Bar B.Q Pizza','Tomato, Jalapino, Capsicum, Chicken, B.B.Q Sauce, Cheese.',1200),
        (1,'Cheese Lover Pizza','Fully Loaded Cheese, Sweet Corn, Tomato.',1000),
        (1,'Vegi Lover Pizza','Capsicum, Fully Loaded Cheese, Sweet Corn, Tomato.',1000),
        (2,'Kabab Stuff Pizza','Chicken Kabab, Capsicum, Olive, Jalapino, Tomato, Cheese.',1400),
        (2,'Behari Kabab Pizza','Chicken, Kabab, Black Olive, Sweet Corn, Tomato, Cheese.',1400),
        (2,'Lazania Pizza','Chicken, Black Olive, Tomato, Cheese.',1400),
        (2,'Royal Crush Pizza','Chicken, Capsicum, Olive, Sweet Corn, Tomato, Cheese.',1400),
        (2,'Cheese Stuff Pizza','Chicken, Black Olive, Tomato, Cheese, Sweet Corn.',1500),
        (2,'Malai Botti Pizza','Chicken, Sweet Corn, Black Olive, Tomato, Cheese.',1350),
        (2,'Crazy Bite Special Pizza','Loaded Chicken, Sweet Corn, Capsicum, Black Olive, Tomato, Loaded Cheese.',1350),
        (2,'Double Layer Pizza','Double-layered loaded chicken pizza with veggies.',1600),
        (2,'Cheese Stick Pizza','Stuff Chicken, Black Olive, Tomato, Stuff Cheese.',900),
        (2,'Stacker Pizza','Thick stacked pizza loaded with chicken and veggies.',1500),
        (2,'Beef Pizza','Beef, Capsicum, Black Olive, Tomato, Sweet Corn. [New Arrival]',1750),
        (3,'Zinger Burger','Crispy fried chicken, lettuce, signature mayo sauce.',380),
        (3,'Zinger Cheese Burger','Crispy zinger patty with extra melted cheese.',430),
        (3,'Grill Burger','Grilled chicken breast with fresh veggies.',400),
        (3,'Chapli Burger','Spiced minced beef patty, tomato, onion rings.',300),
        (3,'Regi Burger','Classic regular burger with chicken and sauce.',300),
        (3,'Pizza Burger','Burger topped with pizza sauce and mozzarella.',450),
        (3,'Tower Burger','Stacked tall tower burger with double fillings.',650),
        (3,'Double Dacker','Double-decker burger with two chicken patties.',600),
        (3,'Beef Burger','Juicy beef patty, lettuce, tomato, special sauce.',750),
        (3,'Crazy Special Burger','Our signature loaded burger with chef special sauce.',650),
        (3,'Chief Special Burger','Chef premium burger loaded with all the goods.',800),
        (4,'Regular Shawarma','Classic chicken shawarma with garlic sauce.',200),
        (4,'Arabic Shawarma','Marinated chicken, Arabic spices, garlic sauce.',270),
        (4,'Malai Botti Shawarma','Creamy malai botti chicken wrapped in bread.',270),
        (4,'Chicken Kabab Shawarma','Chicken kabab pieces wrapped with fresh veggies.',270),
        (4,'Chicken Cheese Shawarma','Chicken shawarma with extra melted cheese.',250),
        (4,'Zinger Shawarma','Crispy zinger chicken in a shawarma wrap.',280),
        (4,'Zinger Cheese Shawarma','Zinger shawarma with extra cheese.',300),
        (4,'B.B.Q Shawarma','BBQ-glazed chicken shawarma.',220),
        (4,'Crazy Bite Shawarma Platter','Shawarma platter with sides, sauces and salad.',450),
        (5,'Chicken Paratha','Spiced chicken wrapped in a hot paratha.',300),
        (5,'Chicken Cheese Paratha','Chicken paratha with melted cheese.',320),
        (5,'Zinger Paratha','Crispy zinger chicken in a paratha roll.',350),
        (5,'Zinger Cheese Paratha','Zinger paratha with extra cheese.',370),
        (5,'Chicken Malai Boti Paratha','Malai boti chicken in a soft paratha.',320),
        (5,'Chicken Kabab Paratha','Kabab-stuffed paratha roll.',350),
        (5,'Arabic Paratha','Arabia-spiced chicken in paratha bread.',320),
        (5,'Special Behari Roll','Slow-cooked behari chicken in a flaky paratha.',420),
        (5,'B.B.Q Roll','BBQ chicken wrapped in a crispy paratha roll.',350),
        (6,'Plain Fries','Golden crispy fries, lightly salted. M/L available.',400),
        (6,'Masala Fries','Fries tossed in our special masala blend.',400),
        (6,'Mayo Garlic Fries','Crispy fries drizzled with mayo garlic sauce.',420),
        (6,'Chicken Porteen Fries','Loaded fries topped with chicken and gravy.',500),
        (6,'Cheese Fries','Crispy fries smothered in melted cheese sauce.',400),
        (7,'Hot Wings','Spicy hot-sauce-glazed chicken wings. 5 or 10 pcs.',350),
        (7,'B.B.Q Wings','Smoky BBQ-glazed crispy chicken wings.',370),
        (7,'Nuggets','Crispy bite-sized chicken nuggets.',350),
        (8,'Crazy Bite Special Pasta','Chicken, Capsicum, Chef Special Sauce, Tomato, Olive, Cheese.',500),
        (8,'Spicy Pasta','Chicken, Special Sauce, Black Olive, Tomato, Cheese.',400),
        (8,'Creamy Pasta','Chicken, Cream, Sauce, Black Olive, Cheese.',420),
        (8,'Crunchy Pasta','Crumbs Chicken, Sauce, Black Olive, Cheese.',450),
        (8,'B.B.Q Pasta','B.B.Q Pasta, Mionese, Capsicum, B.B.Q Sauce, Cheese.',400),
        (9,'Single Scoop Ice Cream','Choose from: Praline, Kulfa, Tutti Frutti, Pista, Coconut, Vanilla.',230),
        (9,'Double Scoop Ice Cream','Two scoops of your favourite flavours.',300),
        (10,'Deal 1 - Zinger Meal','1 Zinger Burger + Half L. Coke + Regular Fries.',630),
        (10,'Deal 2 - Family Combo','2 Zinger Burgers + 1 Regular Shawarma + Fries + 1 L. Coke.',1400),
        (10,'Deal 3 - Burger & Pizza','2 Zinger Burgers + 1 Small Pizza + 1.5 L. Coke.',1450),
        (10,'Deal 4 - Double Pizza Meal','2 Small Pizzas + 1 L. Coke.',1300),
        (10,'Deal 5 - Medium Pizza Meal','1 Medium Pizza + 1 L. Coke.',2450)");
}
/* ── Auto-setup complete ────────────────────────────── */

/**
 * Helper – sanitise user input
 */
function sanitize(string $data): string {
    global $conn;
    return htmlspecialchars(strip_tags(trim($conn->real_escape_string($data))));
}

/**
 * Helper – redirect
 */
function redirect(string $url): void {
    header("Location: $url");
    exit;
}

/**
 * Helper – JSON response (for AJAX endpoints)
 */
function jsonResponse(bool $success, string $message, array $data = []): void {
    header('Content-Type: application/json');
    echo json_encode(array_merge(['success' => $success, 'message' => $message], $data));
    exit;
}

/**
 * Helper – format price
 */
function formatPrice(float $amount): string {
    // Show whole number for PKR; strip trailing zeros
    $fmt = ($amount == floor($amount)) ? number_format((int)$amount) : number_format($amount, 2);
    return CURRENCY . $fmt;
}

/**
 * Returns a real food photo <img> tag from Unsplash, mapped by item name then category.
 */
function getFoodPlaceholder(string $name, string $catName = '', int $w = 400, int $h = 200, bool $small = false): string {
    $n = strtolower($name);

    // Per-item keyword → Unsplash photo ID (Crazy Bite menu)
    $itemMap = [
        /* ── Pizza ── */
        'chicken tikka pizza'    => 'photo-1565299624946-b28f40a0ae38',
        'chicken fajita pizza'   => 'photo-1628840042765-356cda07504e',
        'tandori chicken pizza'  => 'photo-1534308983496-4fabb1a015ee',
        'super supreme pizza'    => 'photo-1565299507177-b0ac66763828',
        'hot & spicy pizza'      => 'photo-1628840042765-356cda07504e',
        'bar b.q pizza'          => 'photo-1534308983496-4fabb1a015ee',
        'cheese lover pizza'     => 'photo-1565299507177-b0ac66763828',
        'vegi lover pizza'       => 'photo-1565299507177-b0ac66763828',
        /* ── Special Pizza ── */
        'kabab stuff pizza'      => 'photo-1565299624946-b28f40a0ae38',
        'behari kabab pizza'     => 'photo-1628840042765-356cda07504e',
        'lazania pizza'          => 'photo-1565299624946-b28f40a0ae38',
        'royal crush pizza'      => 'photo-1534308983496-4fabb1a015ee',
        'cheese stuff pizza'     => 'photo-1565299507177-b0ac66763828',
        'malai botti pizza'      => 'photo-1565299624946-b28f40a0ae38',
        'crazy bite special pizza' => 'photo-1628840042765-356cda07504e',
        'double layer pizza'     => 'photo-1565299624946-b28f40a0ae38',
        'cheese stick pizza'     => 'photo-1565299507177-b0ac66763828',
        'stacker pizza'          => 'photo-1534308983496-4fabb1a015ee',
        'beef pizza'             => 'photo-1628840042765-356cda07504e',
        /* ── Burgers ── */
        'zinger cheese burger'   => 'photo-1553979459-d2229ba7433b',
        'zinger burger'          => 'photo-1568901346375-23c9450c58cd',
        'grill burger'           => 'photo-1550547660-d9450f859349',
        'chapli burger'          => 'photo-1565299585323-38d6b0865b47',
        'regi burger'            => 'photo-1568901346375-23c9450c58cd',
        'pizza burger'           => 'photo-1568901346375-23c9450c58cd',
        'tower burger'           => 'photo-1553979459-d2229ba7433b',
        'double dacker'          => 'photo-1553979459-d2229ba7433b',
        'beef burger'            => 'photo-1550547660-d9450f859349',
        'crazy special burger'   => 'photo-1568901346375-23c9450c58cd',
        'chief special burger'   => 'photo-1553979459-d2229ba7433b',
        /* ── Shawarma ── */
        'crazy bite shawarma platter' => 'photo-1599487488170-d11ec9c172f0',
        'arabic shawarma'        => 'photo-1567620905732-2d1ec7ab7445',
        'malai botti shawarma'   => 'photo-1599487488170-d11ec9c172f0',
        'chicken kabab shawarma' => 'photo-1567620905732-2d1ec7ab7445',
        'chicken cheese shawarma'=> 'photo-1599487488170-d11ec9c172f0',
        'zinger cheese shawarma' => 'photo-1567620905732-2d1ec7ab7445',
        'zinger shawarma'        => 'photo-1599487488170-d11ec9c172f0',
        'b.b.q shawarma'         => 'photo-1567620905732-2d1ec7ab7445',
        'regular shawarma'       => 'photo-1599487488170-d11ec9c172f0',
        /* ── Paratha Roll ── */
        'special behari roll'    => 'photo-1567620905732-2d1ec7ab7445',
        'b.b.q roll'             => 'photo-1567620905732-2d1ec7ab7445',
        'zinger cheese paratha'  => 'photo-1567620905732-2d1ec7ab7445',
        'zinger paratha'         => 'photo-1599487488170-d11ec9c172f0',
        'chicken cheese paratha' => 'photo-1567620905732-2d1ec7ab7445',
        'chicken malai boti paratha' => 'photo-1599487488170-d11ec9c172f0',
        'chicken kabab paratha'  => 'photo-1567620905732-2d1ec7ab7445',
        'arabic paratha'         => 'photo-1599487488170-d11ec9c172f0',
        'chicken paratha'        => 'photo-1567620905732-2d1ec7ab7445',
        /* ── Fries ── */
        'chicken porteen fries'  => 'photo-1630384060421-cb20aad18b76',
        'cheese fries'           => 'photo-1630384060421-cb20aad18b76',
        'mayo garlic fries'      => 'photo-1573080496219-bb080dd4f877',
        'masala fries'           => 'photo-1573080496219-bb080dd4f877',
        'plain fries'            => 'photo-1573080496219-bb080dd4f877',
        /* ── Wings ── */
        'b.b.q wings'            => 'photo-1527477396000-e27163b481c2',
        'hot wings'              => 'photo-1608039829572-78524f79c4c7',
        'nuggets'                => 'photo-1562802378-063ec186a863',
        /* ── Pasta ── */
        'crazy bite special pasta' => 'photo-1555949258-eb67b1ef0ceb',
        'spicy pasta'            => 'photo-1555949258-eb67b1ef0ceb',
        'creamy pasta'           => 'photo-1612929633738-8fe44f7ec841',
        'crunchy pasta'          => 'photo-1555949258-eb67b1ef0ceb',
        'b.b.q pasta'            => 'photo-1612929633738-8fe44f7ec841',
        /* ── Ice Cream ── */
        'double scoop ice cream' => 'photo-1497034825429-c343d7c6a68f',
        'single scoop ice cream' => 'photo-1563805042-7684c019e1cb',
        /* ── Deals ── */
        'deal 5'                 => 'photo-1565299624946-b28f40a0ae38',
        'deal 4'                 => 'photo-1565299507177-b0ac66763828',
        'deal 3'                 => 'photo-1553979459-d2229ba7433b',
        'deal 2'                 => 'photo-1568901346375-23c9450c58cd',
        'deal 1'                 => 'photo-1568901346375-23c9450c58cd',
        /* ── Generic fallbacks ── */
        'pizza'                  => 'photo-1565299624946-b28f40a0ae38',
        'burger'                 => 'photo-1568901346375-23c9450c58cd',
        'shawarma'               => 'photo-1599487488170-d11ec9c172f0',
        'paratha'                => 'photo-1567620905732-2d1ec7ab7445',
        'roll'                   => 'photo-1567620905732-2d1ec7ab7445',
        'fries'                  => 'photo-1573080496219-bb080dd4f877',
        'wing'                   => 'photo-1608039829572-78524f79c4c7',
        'pasta'                  => 'photo-1555949258-eb67b1ef0ceb',
        'ice cream'              => 'photo-1563805042-7684c019e1cb',
        'deal'                   => 'photo-1504674900247-0877df9cc836',
    ];

    // Category fallback
    $catMap = [
        'Pizza'          => 'photo-1565299624946-b28f40a0ae38',
        'Special Pizza'  => 'photo-1628840042765-356cda07504e',
        'Burgers'        => 'photo-1568901346375-23c9450c58cd',
        'Shawarma'       => 'photo-1599487488170-d11ec9c172f0',
        'Paratha Roll'   => 'photo-1567620905732-2d1ec7ab7445',
        'Fries'          => 'photo-1573080496219-bb080dd4f877',
        'Chicken Wings'  => 'photo-1608039829572-78524f79c4c7',
        'Pasta'          => 'photo-1555949258-eb67b1ef0ceb',
        'Ice Cream'      => 'photo-1563805042-7684c019e1cb',
        'Deals'          => 'photo-1504674900247-0877df9cc836',
    ];

    $photoId = $catMap[$catName] ?? 'photo-1504674900247-0877df9cc836';
    // Match longest keyword first (avoid partial matches overriding specific ones)
    foreach ($itemMap as $keyword => $id) {
        if (str_contains($n, $keyword)) { $photoId = $id; break; }
    }

    $url     = "https://images.unsplash.com/{$photoId}?w={$w}&h={$h}&fit=crop&auto=format&q=80";
    $height  = $small ? ($h . 'px') : '200px';
    $radius  = $small ? '8px' : '0';
    $cls     = $small ? 'food-img-thumb' : 'food-img-card';
    return '<img src="' . $url . '" alt="' . htmlspecialchars($name) . '" class="' . $cls . '" '
         . 'style="width:100%;height:' . $height . ';object-fit:cover;border-radius:' . $radius . ';display:block;" loading="lazy">';
}
