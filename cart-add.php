<?php
require_once 'config.php';
require_once 'functions.php';

// Включаем вывод ошибок для отладки
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Проверка соединения с БД
if (!$db) {
    die("Ошибка соединения с БД");
}

if (!isAuthenticated()) {
    $_SESSION['error'] = 'Пожалуйста, войдите в аккаунт';
    header('Location: /login.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: /');
    exit;
}

$user_id = $_SESSION['user_id'];
$product_id = isset($_POST['product_id']) ? (int)$_POST['product_id'] : 0;
$size_id = isset($_POST['size_id']) ? (int)$_POST['size_id'] : null;

// Проверка полученных данных
if (!$product_id) {
    $_SESSION['error'] = 'Не указан товар';
    header('Location: ' . $_SERVER['HTTP_REFERER']);
    exit;
}

if (!$size_id) {
    $_SESSION['error'] = 'Пожалуйста, выберите размер';
    header('Location: ' . $_SERVER['HTTP_REFERER']);
    exit;
}

// Проверяем существование товара
$product = getProduct($db, $product_id);
if (!$product) {
    $_SESSION['error'] = 'Товар не найден';
    header('Location: ' . $_SERVER['HTTP_REFERER']);
    exit;
}

// Проверяем наличие конкретного размера
$available_quantity = checkSizeAvailability($db, $product_id, $size_id);
if ($available_quantity <= 0) {
    $_SESSION['error'] = 'Выбранный размер отсутствует в наличии';
    header('Location: ' . $_SERVER['HTTP_REFERER']);
    exit;
}

// Проверяем, есть ли уже такой товар с таким размером в корзине
$check_stmt = $db->prepare("
    SELECT quantity FROM cart 
    WHERE user_id = ? AND product_id = ? AND size_id = ?
");
if (!$check_stmt) {
    $_SESSION['error'] = 'Ошибка подготовки запроса: ' . $db->error;
    header('Location: ' . $_SERVER['HTTP_REFERER']);
    exit;
}

$check_stmt->bind_param("iii", $user_id, $product_id, $size_id);
$check_stmt->execute();
$existing = $check_stmt->get_result()->fetch_assoc();

// Максимальное количество товара одного размера, которое можно добавить
$max_quantity = min($available_quantity, 10);

if ($existing) {
    // Если товар уже есть в корзине
    $new_quantity = $existing['quantity'] + 1;
    
    // Проверяем, не превышает ли новое количество лимит
    if ($new_quantity > $max_quantity) {
        $_SESSION['error'] = "Нельзя добавить больше. Доступно только {$available_quantity} шт. этого размера";
        header('Location: ' . $_SERVER['HTTP_REFERER']);
        exit;
    }
    
    // Обновляем количество
    $stmt = $db->prepare("
        UPDATE cart 
        SET quantity = ? 
        WHERE user_id = ? AND product_id = ? AND size_id = ?
    ");
    if (!$stmt) {
        $_SESSION['error'] = 'Ошибка подготовки запроса UPDATE: ' . $db->error;
        header('Location: ' . $_SERVER['HTTP_REFERER']);
        exit;
    }
    $stmt->bind_param("iiii", $new_quantity, $user_id, $product_id, $size_id);
    
} else {
    // Добавляем новый товар в корзину
    $stmt = $db->prepare("
        INSERT INTO cart (user_id, product_id, size_id, quantity) 
        VALUES (?, ?, ?, 1)
    ");
    if (!$stmt) {
        $_SESSION['error'] = 'Ошибка подготовки запроса INSERT: ' . $db->error;
        header('Location: ' . $_SERVER['HTTP_REFERER']);
        exit;
    }
    $stmt->bind_param("iii", $user_id, $product_id, $size_id);
}

// Выполняем запрос
if ($stmt->execute()) {
    // Получаем название размера для уведомления
    $size_name = getSizeName($db, $size_id);
    $_SESSION['message'] = "Товар добавлен в корзину. Размер: {$size_name}";
} else {
    $_SESSION['error'] = 'Не удалось добавить товар в корзину: ' . $stmt->error;
}

header('Location: ' . $_SERVER['HTTP_REFERER']);
exit;
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Корзина | MONOCHROME</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="/assets/css/cart.css">
</head>
<body>
    <?php include 'includes/header.php'; ?>

    <?php echo displayMessage(); ?>
    <?php echo displayError(); ?>

    <main class="container cart-page">
        <div class="cart-header">
            <h1>Корзина</h1>
            <a href="/" class="continue-shopping">← Продолжить покупки</a>
        </div>

        <?php if (isset($cart_items) && $cart_items && $cart_items->num_rows > 0): ?>
            <table class="cart-table">
                <thead>
                    <tr>
                        <th>Товар</th>
                        <th>Размер</th>
                        <th>Цена</th>
                        <th>Количество</th>
                        <th>Сумма</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    <?php while ($item = $cart_items->fetch_assoc()): 
                        $subtotal = $item['price'] * $item['quantity'];
                        $total += $subtotal;
                    ?>
                    <tr>
                        <td>
                            <div class="cart-product">
                                <div class="cart-product-image">
                                    <img src="<?php echo getImageUrl($item['image']); ?>" alt="<?php echo htmlspecialchars($item['name']); ?>">
                                </div>
                                <div class="cart-product-info">
                                    <div class="cart-product-name"><?php echo htmlspecialchars($item['name']); ?></div>
                                </div>
                            </div>
                        </td>
                        <td>
                            <div class="cart-size">
                                <span class="size-badge"><?php echo isset($item['size_name']) ? $item['size_name'] : '-'; ?></span>
                            </div>
                        </td>
                        <td><?php echo formatPrice($item['price']); ?> ₽</td>
                        <td>
                            <div class="quantity-display"><?php echo $item['quantity']; ?></div>
                        </td>
                        <td><?php echo formatPrice($subtotal); ?> ₽</td>
                        <td>
                            <a href="/cart-remove.php?id=<?php echo $item['id']; ?>" class="cart-remove" onclick="return confirm('Удалить товар из корзины?')">
                                <span style="font-size: 18px;">×</span> Удалить
                            </a>
                        </td>
                    </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>

            <div class="cart-total">
                <p>Итого: <?php echo formatPrice($total); ?> ₽</p>
                <form method="POST" action="/checkout.php">
                    <button type="submit" class="btn-checkout">Оформить заказ</button>
                </form>
            </div>
        <?php else: ?>
            <div class="cart-empty">
                <p>Ваша корзина пуста</p>
                <a href="/" class="btn">Перейти в магазин</a>
            </div>
        <?php endif; ?>
    </main>

    <?php include 'includes/footer.php'; ?>
</body>