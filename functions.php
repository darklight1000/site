<?php
require_once 'config.php';

function isAuthenticated() {
    return isset($_SESSION['user_id']);
}

function isAdmin() {
    return (isset($_SESSION['user_id']) && isset($_SESSION['role']) && $_SESSION['role'] == 'admin');
}

function getUser($db, $user_id) {
    $stmt = $db->prepare("SELECT * FROM users WHERE id = ?");
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $result = $stmt->get_result();
    return $result->fetch_assoc();
}

function getCartCount($db, $user_id) {
    $stmt = $db->prepare("SELECT COALESCE(SUM(quantity), 0) as total FROM cart WHERE user_id = ?");
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $result = $stmt->get_result()->fetch_assoc();
    return $result['total'] ?? 0;
}

function getCartTotal($db, $user_id) {
    $stmt = $db->prepare("
        SELECT COALESCE(SUM(c.quantity * p.price), 0) as total 
        FROM cart c 
        JOIN products p ON c.product_id = p.id 
        WHERE c.user_id = ?
    ");
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $result = $stmt->get_result()->fetch_assoc();
    return $result['total'] ?? 0;
}

// Функция для получения общего количества товара (сумма по всем размерам)
function getProductTotalStock($db, $product_id) {
    $stmt = $db->prepare("
        SELECT COALESCE(SUM(quantity), 0) as total 
        FROM product_sizes 
        WHERE product_id = ?
    ");
    $stmt->bind_param("i", $product_id);
    $stmt->execute();
    $result = $stmt->get_result()->fetch_assoc();
    return $result['total'] ?? 0;
}

// Получение товаров с учетом наличия
function getProducts($db, $category = null, $season = null, $search = null, $limit = 20, $sort = 'popular') {
    $sql = "SELECT p.*, c.name as category_name, c.slug as category_slug,
            (SELECT COALESCE(SUM(quantity), 0) FROM product_sizes WHERE product_id = p.id) as total_stock
            FROM products p 
            JOIN categories c ON p.category_id = c.id 
            WHERE (SELECT COALESCE(SUM(quantity), 0) FROM product_sizes WHERE product_id = p.id) > 0";
    $params = [];
    $types = "";
    
    if ($category && $category != 'all') {
        $sql .= " AND (c.slug = ? OR c.parent_id = (SELECT id FROM categories WHERE slug = ?))";
        $params[] = $category;
        $params[] = $category;
        $types .= "ss";
    }
    
    if ($season && $season != 'all' && $season != 'new' && $season != 'sale') {
        $sql .= " AND (p.season = ? OR p.season = 'all')";
        $params[] = $season;
        $types .= "s";
    }
    
    if ($search) {
        $sql .= " AND (p.name LIKE ? OR p.description LIKE ?)";
        $search_param = "%{$search}%";
        $params[] = $search_param;
        $params[] = $search_param;
        $types .= "ss";
    }
    
    // Сортировка
    switch ($sort) {
        case 'price_asc':
            $sql .= " ORDER BY p.price ASC";
            break;
        case 'price_desc':
            $sql .= " ORDER BY p.price DESC";
            break;
        case 'name_asc':
            $sql .= " ORDER BY p.name ASC";
            break;
        case 'name_desc':
            $sql .= " ORDER BY p.name DESC";
            break;
        case 'new':
            $sql .= " ORDER BY p.created_at DESC";
            break;
        case 'popular':
        default:
            $sql .= " ORDER BY p.created_at DESC";
            break;
    }
    
    $sql .= " LIMIT ?";
    $params[] = $limit;
    $types .= "i";
    
    $stmt = $db->prepare($sql);
    if (!empty($params)) {
        $stmt->bind_param($types, ...$params);
    }
    $stmt->execute();
    return $stmt->get_result();
}

function getProduct($db, $id) {
    $stmt = $db->prepare("
        SELECT p.*, c.name as category_name, c.slug as category_slug
        FROM products p 
        JOIN categories c ON p.category_id = c.id 
        WHERE p.id = ?
    ");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $result = $stmt->get_result();
    return $result->fetch_assoc();
}

// Получение доступных размеров товара только те, у которых количество больше 0
function getAvailableProductSizes($db, $product_id) {
    $stmt = $db->prepare("
        SELECT s.id, s.name, ps.quantity 
        FROM sizes s
        JOIN product_sizes ps ON s.id = ps.size_id
        WHERE ps.product_id = ? AND ps.quantity > 0
        ORDER BY s.sort_order
    ");
    $stmt->bind_param("i", $product_id);
    $stmt->execute();
    return $stmt->get_result();
}

// Получение всех размеров товара включая те, которых нет в наличии
function getAllProductSizes($db, $product_id) {
    $stmt = $db->prepare("
        SELECT s.id, s.name, COALESCE(ps.quantity, 0) as quantity 
        FROM sizes s
        LEFT JOIN product_sizes ps ON s.id = ps.size_id AND ps.product_id = ?
        ORDER BY s.sort_order
    ");
    $stmt->bind_param("i", $product_id);
    $stmt->execute();
    return $stmt->get_result();
}

// Проверка наличия конкретного размера
function checkSizeAvailability($db, $product_id, $size_id) {
    $stmt = $db->prepare("
        SELECT quantity FROM product_sizes 
        WHERE product_id = ? AND size_id = ?
    ");
    $stmt->bind_param("ii", $product_id, $size_id);
    $stmt->execute();
    $result = $stmt->get_result()->fetch_assoc();
    return $result ? $result['quantity'] : 0;
}

// Уменьшение количества при продаже
function decreaseSizeQuantity($db, $product_id, $size_id, $quantity) {
    $stmt = $db->prepare("
        UPDATE product_sizes 
        SET quantity = quantity - ? 
        WHERE product_id = ? AND size_id = ? AND quantity >= ?
    ");
    $stmt->bind_param("iiii", $quantity, $product_id, $size_id, $quantity);
    return $stmt->execute();
}

// Получение названия размера по ID
function getSizeName($db, $size_id) {
    if (!$size_id) return '-';
    $stmt = $db->prepare("SELECT name FROM sizes WHERE id = ?");
    $stmt->bind_param("i", $size_id);
    $stmt->execute();
    $result = $stmt->get_result()->fetch_assoc();
    return $result ? $result['name'] : '-';
}

function getRelatedProducts($db, $product_id, $category_id, $limit = 4) {
    $stmt = $db->prepare("
        SELECT p.* 
        FROM products p 
        WHERE p.category_id = ? AND p.id != ? 
        AND (SELECT COALESCE(SUM(quantity), 0) FROM product_sizes WHERE product_id = p.id) > 0
        ORDER BY RAND()
        LIMIT ?
    ");
    $stmt->bind_param("iii", $category_id, $product_id, $limit);
    $stmt->execute();
    return $stmt->get_result();
}

function getCategories($db) {
    $result = $db->query("SELECT * FROM categories WHERE parent_id IS NULL ORDER BY name");
    return $result;
}

function getSeasons() {
    return [
        'spring' => 'Весна',
        'summer' => 'Лето',
        'autumn' => 'Осень',
        'winter' => 'Зима',
        'all' => 'Все сезоны'
    ];
}

function getBanners($db) {
    $stmt = $db->prepare("
        SELECT * FROM banners 
        WHERE active = 1 
        ORDER BY sort_order ASC 
        LIMIT 5
    ");
    $stmt->execute();
    return $stmt->get_result();
}

function formatPrice($price) {
    return number_format($price, 0, ',', ' ');
}

function generateSlug($string) {
    $slug = preg_replace('/[^a-z0-9]+/i', '-', strtolower($string));
    return trim($slug, '-');
}

function getUserOrders($db, $user_id, $limit = 10) {
    $stmt = $db->prepare("
        SELECT * FROM orders 
        WHERE user_id = ? 
        ORDER BY created_at DESC 
        LIMIT ?
    ");
    $stmt->bind_param("ii", $user_id, $limit);
    $stmt->execute();
    return $stmt->get_result();
}

function getOrderItems($db, $order_id) {
    $stmt = $db->prepare("
        SELECT oi.*, p.name, p.image, s.name as size_name
        FROM order_items oi
        JOIN products p ON oi.product_id = p.id
        LEFT JOIN sizes s ON oi.size_id = s.id
        WHERE oi.order_id = ?
    ");
    $stmt->bind_param("i", $order_id);
    $stmt->execute();
    return $stmt->get_result();
}

function displayMessage() {
    if (isset($_SESSION['message'])) {
        $message = $_SESSION['message'];
        unset($_SESSION['message']);
        return "<div class='message'>{$message}</div>";
    }
    return '';
}

function displayError() {
    if (isset($_SESSION['error'])) {
        $error = $_SESSION['error'];
        unset($_SESSION['error']);
        return "<div class='error-message'>{$error}</div>";
    }
    return '';
}

function getImageUrl($path) {
    // заглушка
    if (empty($path)) {
        return '/assets/images/default/no-image.jpg';
    }
    
    if (strpos($path, 'http') === 0 || strpos($path, 'https') === 0) {
        return $path;
    }
    
    // Добавляем слеш в начале, если его нет
    if (strpos($path, '/') !== 0) {
        $path = '/' . $path;
    }
    
    return $path;
}

// алиас для обратной совместимости
function getImageUrlFromField($image_field) {
    return getImageUrl($image_field);
}
?>