<?php
/**
 * Database Configuration
 * SQLite backend for MCS E-commerce
 * 
 * @author SkelerSecurity
 */
define('DB_PATH', __DIR__ . '/../database/mcs.db');

// Get DB connection
function getDB() {
    static $pdo = null;
    
    if ($pdo === null) {
        try {
            $pdo = new PDO('sqlite:' . DB_PATH);
            $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
            $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            die('DB error: ' . $e->getMessage());
        }
    }
    
    return $pdo;
}

// Initialize DB with tables and sample data
function initializeDatabase() {
    $pdo = getDB();
    
    // Create tables
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS categories (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            name TEXT NOT NULL,
            slug TEXT UNIQUE NOT NULL,
            description TEXT,
            image TEXT,
            sort_order INTEGER DEFAULT 0,
            is_active INTEGER DEFAULT 1,
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            updated_at DATETIME DEFAULT CURRENT_TIMESTAMP
        );
        
        CREATE TABLE IF NOT EXISTS products (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            category_id INTEGER NOT NULL,
            name TEXT NOT NULL,
            slug TEXT UNIQUE NOT NULL,
            description TEXT,
            price REAL NOT NULL,
            original_price REAL,
            image TEXT,
            images TEXT,
            article_number TEXT UNIQUE,
            stock_quantity INTEGER DEFAULT 0,
            is_featured INTEGER DEFAULT 0,
            is_active INTEGER DEFAULT 1,
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            updated_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (category_id) REFERENCES categories(id)
        );
        
        CREATE TABLE IF NOT EXISTS product_variants (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            product_id INTEGER NOT NULL,
            size TEXT,
            color TEXT,
            color_hex TEXT,
            stock_quantity INTEGER DEFAULT 0,
            FOREIGN KEY (product_id) REFERENCES products(id)
        );
        
        CREATE TABLE IF NOT EXISTS users (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            email TEXT UNIQUE NOT NULL,
            password TEXT NOT NULL,
            first_name TEXT,
            last_name TEXT,
            phone TEXT,
            address TEXT,
            city TEXT,
            postal_code TEXT,
            role TEXT DEFAULT 'customer',
            is_active INTEGER DEFAULT 1,
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            updated_at DATETIME DEFAULT CURRENT_TIMESTAMP
        );
        
        CREATE TABLE IF NOT EXISTS sessions (
            id TEXT PRIMARY KEY,
            user_id INTEGER,
            ip_address TEXT,
            user_agent TEXT,
            payload TEXT,
            last_activity DATETIME DEFAULT CURRENT_TIMESTAMP,
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (user_id) REFERENCES users(id)
        );
        
        CREATE TABLE IF NOT EXISTS cart (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            session_id TEXT NOT NULL,
            product_id INTEGER NOT NULL,
            variant_id INTEGER,
            quantity INTEGER DEFAULT 1,
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            updated_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (session_id) REFERENCES sessions(id),
            FOREIGN KEY (product_id) REFERENCES products(id)
        );
        
        CREATE TABLE IF NOT EXISTS orders (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            order_number TEXT UNIQUE NOT NULL,
            session_id TEXT NOT NULL,
            user_id INTEGER,
            status TEXT DEFAULT 'pending',
            payment_method_type TEXT DEFAULT 'cod',
            payment_screenshot_path TEXT,
            payment_status TEXT DEFAULT 'paid_on_delivery',
            subtotal REAL NOT NULL,
            shipping_cost REAL DEFAULT 0,
            tax REAL DEFAULT 0,
            total REAL NOT NULL,
            customer_name TEXT,
            customer_email TEXT,
            customer_phone TEXT,
            shipping_address TEXT,
            shipping_city TEXT,
            shipping_postal_code TEXT,
            notes TEXT,
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            updated_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (session_id) REFERENCES sessions(id),
            FOREIGN KEY (user_id) REFERENCES users(id)
        );
        
        CREATE TABLE IF NOT EXISTS order_items (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            order_id INTEGER NOT NULL,
            product_id INTEGER NOT NULL,
            variant_id INTEGER,
            name TEXT NOT NULL,
            price REAL NOT NULL,
            quantity INTEGER NOT NULL,
            subtotal REAL NOT NULL,
            FOREIGN KEY (order_id) REFERENCES orders(id),
            FOREIGN KEY (product_id) REFERENCES products(id)
        );
        
        CREATE TABLE IF NOT EXISTS order_tracking (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            order_id INTEGER NOT NULL,
            status TEXT NOT NULL,
            message TEXT,
            tracking_number TEXT,
            courier_name TEXT,
            estimated_delivery DATE,
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (order_id) REFERENCES orders(id)
        );
        
        CREATE TABLE IF NOT EXISTS subscribers (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            email TEXT UNIQUE NOT NULL,
            is_active INTEGER DEFAULT 1,
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP
        );
        
        CREATE TABLE IF NOT EXISTS settings (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            key TEXT UNIQUE NOT NULL,
            value TEXT,
            type TEXT DEFAULT 'text',
            updated_at DATETIME DEFAULT CURRENT_TIMESTAMP
        );
        
        CREATE TABLE IF NOT EXISTS banners (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            title TEXT,
            subtitle TEXT,
            image TEXT,
            images TEXT,
            background_color TEXT DEFAULT '#F8F9FB',
            text_color TEXT DEFAULT '#111111',
            button_text TEXT,
            button_link TEXT,
            button_color TEXT DEFAULT '#C1121F',
            position TEXT DEFAULT 'home',
            sort_order INTEGER DEFAULT 0,
            is_active INTEGER DEFAULT 1,
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            updated_at DATETIME DEFAULT CURRENT_TIMESTAMP
        );
    ");

    // Upgrade banners table if images column is missing
    try {
        $pdo->exec("ALTER TABLE banners ADD COLUMN images TEXT");
    } catch (PDOException $e) {
        // Column probably already exists
    }
    
    // Add categories
    $pdo->exec("
        INSERT OR IGNORE INTO categories (name, slug, description, sort_order) VALUES
        ('Men', 'men', 'Premium footwear for men', 1),
        ('Women', 'women', 'Elegant footwear for women', 2),
        ('Kids', 'kids', 'Comfortable footwear for kids', 3),
        ('Accessories', 'accessories', 'Shoe care and accessories', 4)
    ");
    
    // Add products
    $pdo->exec("
        INSERT OR IGNORE INTO products (category_id, name, slug, description, price, original_price, image, article_number, stock_quantity, is_featured) VALUES
        (1, 'Air Max Ultra Comfort', 'air-max-ultra-comfort', 'Premium sneakers with ultra comfort technology', 8999, NULL, 'photo-1543652711-77eeb35ae548', 'MEN-SNK-001', 50, 1),
        (1, 'Elite Runner Pro', 'elite-runner-pro', 'Professional running shoes for athletes', 12999, NULL, 'photo-1637437411826-bab0dc76a310', 'MEN-SNK-002', 30, 1),
        (1, 'Performance Training', 'performance-training', 'Versatile training shoes for gym', 5999, 7999, 'photo-1760177379313-57405dcea0ed', 'MEN-ATH-001', 40, 0),
        (1, 'Adventure Boots', 'adventure-boots', 'Durable boots for outdoor adventures', 10999, NULL, 'photo-1759793501020-75fbf108d705', 'MEN-BOT-001', 25, 0),
        (1, 'Classic Oxford', 'classic-oxford', 'Elegant formal oxford shoes', 9499, NULL, 'photo-1612942910539-9ff28b2e00d3', 'MEN-FOR-001', 35, 1),
        (1, 'Urban Loafers', 'urban-loafers', 'Comfortable casual loafers', 7499, NULL, 'photo-1543652711-77eeb35ae548', 'MEN-CAS-001', 45, 0),
        (2, 'Elegance Heel', 'elegance-heel', 'Sophisticated heels for special occasions', 8499, NULL, 'photo-1553808373-b2c5b7ddb117', 'WOM-HEL-001', 30, 1),
        (2, 'Classic Pumps', 'classic-pumps', 'Timeless pumps for any occasion', 7999, NULL, 'photo-1543652711-77eeb35ae548', 'WOM-HEL-002', 40, 0),
        (2, 'Comfort Flats', 'comfort-flats', 'All-day comfort ballet flats', 4999, NULL, 'photo-1637437411826-bab0dc76a310', 'WOM-FLA-001', 50, 1),
        (2, 'Sport Sneakers', 'sport-sneakers', 'Lightweight sneakers for active lifestyle', 6999, 8999, 'photo-1760177379313-57405dcea0ed', 'WOM-SNK-001', 35, 0),
        (2, 'Summer Sandals', 'summer-sandals', 'Breathable sandals for summer', 3999, NULL, 'photo-1553808373-b2c5b7ddb117', 'WOM-SAN-001', 60, 0),
        (2, 'Ankle Boots', 'ankle-boots', 'Stylish ankle boots for fall', 9999, NULL, 'photo-1759793501020-75fbf108d705', 'WOM-BOT-001', 25, 1),
        (3, 'Kids Sport Active', 'kids-sport-active', 'Active sneakers for growing feet', 2999, 3999, 'photo-1669762162480-fb67378e307b', 'KID-SNK-001', 50, 1),
        (3, 'School Shoes', 'school-shoes', 'Durable shoes for daily school wear', 3499, NULL, 'photo-1612942910539-9ff28b2e00d3', 'KID-SCH-001', 40, 0),
        (3, 'Light-Up Sneakers', 'light-up-sneakers', 'Fun light-up sneakers kids love', 4499, NULL, 'photo-1543652711-77eeb35ae548', 'KID-SNK-002', 30, 1),
        (3, 'Velcro Straps', 'velcro-straps', 'Easy velcro shoes for little ones', 2499, NULL, 'photo-1637437411826-bab0dc76a310', 'KID-TOD-001', 45, 0),
        (4, 'Leather Care Kit', 'leather-care-kit', 'Complete kit for leather shoe care', 1999, NULL, 'photo-1612942910539-9ff28b2e00d3', 'ACC-CAR-001', 100, 0),
        (4, 'Shoe Trees', 'shoe-trees', 'Cedar shoe trees for shape maintenance', 1499, NULL, 'photo-1543652711-77eeb35ae548', 'ACC-TRE-001', 80, 0),
        (4, 'Insoles', 'insoles', 'Comfort insoles for extra support', 999, NULL, 'photo-1637437411826-bab0dc76a310', 'ACC-INS-001', 150, 0),
        (4, 'Shoe Bags', 'shoe-bags', 'Travel shoe bags for protection', 799, NULL, 'photo-1553808373-b2c5b7ddb117', 'ACC-BAG-001', 120, 0)
    ");
    
    // Add variants
    $pdo->exec("
        INSERT OR IGNORE INTO product_variants (product_id, size, color, color_hex, stock_quantity) VALUES
        (1, '8', 'Black', '#000000', 10),
        (1, '9', 'Black', '#000000', 15),
        (1, '10', 'Black', '#000000', 10),
        (1, '8', 'White', '#FFFFFF', 5),
        (1, '9', 'White', '#FFFFFF', 10),
        (2, '8', 'Navy', '#000080', 10),
        (2, '9', 'Navy', '#000080', 10),
        (2, '10', 'Navy', '#000080', 10),
        (3, '8', 'Grey', '#808080', 15),
        (3, '9', 'Grey', '#808080', 15),
        (3, '10', 'Grey', '#808080', 10),
        (4, '9', 'Brown', '#8B4513', 10),
        (4, '10', 'Brown', '#8B4513', 10),
        (4, '11', 'Brown', '#8B4513', 5),
        (5, '8', 'Black', '#000000', 15),
        (5, '9', 'Black', '#000000', 15),
        (5, '10', 'Black', '#000000', 5),
        (7, '6', 'Black', '#000000', 10),
        (7, '7', 'Black', '#000000', 10),
        (7, '8', 'Black', '#000000', 10),
        (9, '6', 'Beige', '#F5F5DC', 20),
        (9, '7', 'Beige', '#F5F5DC', 20),
        (9, '8', 'Beige', '#F5F5DC', 10),
        (13, '1', 'Blue', '#0000FF', 20),
        (13, '2', 'Blue', '#0000FF', 20),
        (13, '3', 'Blue', '#0000FF', 10)
    ");
    
    // Add admin user (pass: admin123)
    $pdo->exec("
        INSERT OR IGNORE INTO users (email, password, first_name, last_name, role) VALUES
        ('admin@mcs.com', '" . password_hash('admin123', PASSWORD_DEFAULT) . "', 'Admin', 'User', 'admin')
    ");
    
    // Settings
    $pdo->exec("
        INSERT OR IGNORE INTO settings (key, value, type) VALUES
        ('site_name', 'MCS – Premium Footwear', 'text'),
        ('site_tagline', 'Premium Footwear in Pakistan', 'text'),
        ('free_shipping_threshold', '3000', 'number'),
        ('currency', 'PKR', 'text'),
        ('contact_email', 'info@mcs.com', 'text'),
        ('contact_phone', '+92 300 1234567', 'text'),
        ('contact_address', 'Lahore, Pakistan', 'text'),
        ('jazzcash_account_number', '03001234567', 'text'),
        ('jazzcash_account_name', 'MCS Store', 'text'),
        ('easypaisa_account_number', '03451234567', 'text'),
        ('easypaisa_account_name', 'MCS Store', 'text')
    ");
    
    // Banners
    $pdo->exec("
        INSERT OR IGNORE INTO banners (title, subtitle, image, background_color, text_color, button_text, button_link, position, sort_order) VALUES
        ('Mid Season Sale', 'Up to 50% off on selected items', 'photo-1553808373-b2c5b7ddb117', '#F0FDF4', '#111111', 'Shop Sale', '/category.php?slug=women', 'home', 1),
        ('New Collection', 'Discover the latest trends in footwear', 'photo-1637437411826-bab0dc76a310', '#FEF3C7', '#111111', 'Explore Now', '/category.php?slug=men', 'home', 2),
        ('Kids Special', 'Comfort and style for active kids', 'photo-1669762162480-fb67378e307b', '#DBEAFE', '#111111', 'Shop Kids', '/category.php?slug=kids', 'category', 1)
    ");
    
    // Demo orders for testing
    $stmt = $pdo->query("SELECT COUNT(*) as count FROM orders");
    if ($stmt->fetch()['count'] == 0) {
        // Order 1
        $pdo->exec("
            INSERT INTO orders (order_number, session_id, status, subtotal, shipping_cost, tax, total,
                customer_name, customer_email, customer_phone, shipping_address, shipping_city, shipping_postal_code)
            VALUES ('MCS-20260401-DEMO1', 'demo-session-1', 'processing', 8999, 0, 0, 8999,
                'John Doe', 'john@example.com', '+92 300 1234567', '123 Main Street', 'Lahore', '54000')
        ");
        $pdo->exec("
            INSERT INTO order_items (order_id, product_id, name, price, quantity, subtotal)
            SELECT 1, 1, 'Air Max Ultra Comfort', 8999, 1, 8999
        ");
        $pdo->exec("
            INSERT INTO order_tracking (order_id, status, message, courier_name, tracking_number, estimated_delivery)
            VALUES (1, 'processing', 'Order is being processed', 'MCS Logistics', 'MCS1234567', date('now', '+5 days'))
        ");
        
        // Order 2
        $pdo->exec("
            INSERT INTO orders (order_number, session_id, status, subtotal, shipping_cost, tax, total,
                customer_name, customer_email, customer_phone, shipping_address, shipping_city, shipping_postal_code)
            VALUES ('MCS-20260401-DEMO2', 'demo-session-2', 'shipped', 12999, 0, 0, 12999,
                'Jane Smith', 'jane@example.com', '+92 301 7654321', '456 Park Avenue', 'Karachi', '75500')
        ");
        $pdo->exec("
            INSERT INTO order_items (order_id, product_id, name, price, quantity, subtotal)
            SELECT 2, 2, 'Elite Runner Pro', 12999, 1, 12999
        ");
        $pdo->exec("
            INSERT INTO order_tracking (order_id, status, message, courier_name, tracking_number, estimated_delivery)
            VALUES (2, 'shipped', 'Order has been shipped', 'TCS Courier', 'TCS9876543', date('now', '+3 days'))
        ");
        $pdo->exec("
            INSERT INTO order_tracking (order_id, status, message, created_at)
            VALUES (2, 'processing', 'Order is being processed', datetime('now', '-2 days'))
        ");
    }
}

// Auto-create DB if missing
if (!file_exists(DB_PATH)) {
    if (!is_dir(dirname(DB_PATH))) {
        mkdir(dirname(DB_PATH), 0755, true);
    }
    initializeDatabase();
} else {
    // Ensure the banners table has the images column if it already exists
    try {
        $pdo = getDB();
        $pdo->exec("ALTER TABLE banners ADD COLUMN images TEXT");
    } catch (PDOException $e) {
        // Column probably already exists, ignore
    }
    
    // Rename sku to article_number if needed
    try {
        $pdo = getDB();
        $pdo->exec("ALTER TABLE products RENAME COLUMN sku TO article_number");
    } catch (PDOException $e) {
        // Column probably already renamed
    }
}
