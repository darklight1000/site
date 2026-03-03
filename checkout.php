<?php
require_once 'config.php';
require_once 'functions.php';

if (!isAuthenticated()) {
    $_SESSION['error'] = 'Пожалуйста, войдите в аккаунт';
    header('Location: /login.php');
    exit;
}

$user_id = $_SESSION['user_id'];

// Получаем корзину с размерами
$cart_query = $db->prepare("
    SELECT c.*, p.name, p.price, p.image, s.name as size_name
    FROM cart c
    JOIN products p ON c.product_id = p.id
    LEFT JOIN sizes s ON c.size_id = s.id
    WHERE c.user_id = ?
    ORDER BY c.created_at DESC
");
$cart_query->bind_param("i", $user_id);
$cart_query->execute();
$cart_items = $cart_query->get_result();

if ($cart_items->num_rows == 0) {
    $_SESSION['error'] = 'Корзина пуста';
    header('Location: /cart.php');
    exit;
}

// Проверяем наличие всех товаров по размерам
$cart_items->data_seek(0);
while ($item = $cart_items->fetch_assoc()) {
    if ($item['size_id']) {
        $available_quantity = checkSizeAvailability($db, $item['product_id'], $item['size_id']);
        if ($item['quantity'] > $available_quantity) {
            $size_name = getSizeName($db, $item['size_id']);
            $_SESSION['error'] = "Товар '{$item['name']}' (размер {$size_name}) доступен в количестве {$available_quantity} шт.";
            header('Location: /cart.php');
            exit;
        }
    }
}

$user = getUser($db, $user_id);
$cart_items->data_seek(0);

$total = 0;
while ($item = $cart_items->fetch_assoc()) {
    $total += $item['price'] * $item['quantity'];
}

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    // Валидация обязательных полей
    if (empty($_POST['full_name']) || empty($_POST['phone']) || 
        empty($_POST['country']) || empty($_POST['city']) || 
        empty($_POST['street']) || empty($_POST['house'])) {
        $error = 'Пожалуйста, заполните все обязательные поля';
    } else {
        // Формируем полный адрес
        $address = $_POST['country'] . ', ' . $_POST['city'] . ', ' . $_POST['street'] . ', д. ' . $_POST['house'];
        if (!empty($_POST['apartment'])) {
            $address .= ', кв. ' . $_POST['apartment'];
        }
        
        $db->begin_transaction();
        
        try {
            // Создание заказа
            $order_stmt = $db->prepare("
                INSERT INTO orders (user_id, total_amount, status, created_at) 
                VALUES (?, ?, 'pending', NOW())
            ");
            $order_stmt->bind_param("id", $user_id, $total);
            $order_stmt->execute();
            $order_id = $db->insert_id;
            
            // добавление товаров в заказ
            $cart_items->data_seek(0);
            while ($item = $cart_items->fetch_assoc()) {
                $item_stmt = $db->prepare("
                    INSERT INTO order_items (order_id, product_id, size_id, quantity, price) 
                    VALUES (?, ?, ?, ?, ?)
                ");
                $item_stmt->bind_param("iiiid", $order_id, $item['product_id'], $item['size_id'], $item['quantity'], $item['price']);
                $item_stmt->execute();
                
                // обновление остатка товара в таблице с размерами product_sizes
                if ($item['size_id']) {
                    $update_size_stmt = $db->prepare("
                        UPDATE product_sizes 
                        SET quantity = quantity - ? 
                        WHERE product_id = ? AND size_id = ? AND quantity >= ?
                    ");
                    $update_size_stmt->bind_param("iiii", $item['quantity'], $item['product_id'], $item['size_id'], $item['quantity']);
                    $update_size_stmt->execute();
                }
            }
            
            // обновление профиля
            $update_user = $db->prepare("
                UPDATE users 
                SET full_name = ?, phone = ?, address = ? 
                WHERE id = ?
            ");
            $update_user->bind_param("sssi", $_POST['full_name'], $_POST['phone'], $address, $user_id);
            $update_user->execute();
            
            // очищение корзины
            $clear_stmt = $db->prepare("DELETE FROM cart WHERE user_id = ?");
            $clear_stmt->bind_param("i", $user_id);
            $clear_stmt->execute();
            
            $db->commit();
            
            $_SESSION['message'] = "Заказ успешно оформлен! Номер заказа: #{$order_id}";
            header('Location: /order-success.php?id=' . $order_id);
            exit;
            
        } catch (Exception $e) {
            $db->rollback();
            $error = "Произошла ошибка при оформлении заказа. Пожалуйста, попробуйте снова.";
            error_log("Order error: " . $e->getMessage());
        }
    }
}
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Оформление заказа | MONOCHROME</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="/assets/css/checkout.css">
</head>
<body>
    <?php include 'includes/header.php'; ?>

    <?php echo displayMessage(); ?>
    <?php echo displayError(); ?>

    <main class="container checkout-page">
        <div class="checkout-header">
            <h1>Оформление заказа</h1>
            <a href="/cart.php" class="back-link">← Вернуться в корзину</a>
        </div>

        <?php if (isset($error)): ?>
            <div class="error"><?php echo $error; ?></div>
        <?php endif; ?>

        <div class="checkout-grid">
            <div class="checkout-form">
                <form method="POST">
                    <div class="form-section">
                        <h2>Контактная информация</h2>
                        <div class="form-group">
                            <label class="form-label">Полное имя *</label>
                            <input type="text" name="full_name" class="form-input" 
                                   value="<?php echo htmlspecialchars($_POST['full_name'] ?? $user['full_name'] ?? ''); ?>" required>
                        </div>
                        <div class="form-group">
                            <label class="form-label">Email</label>
                            <input type="email" class="form-input" value="<?php echo htmlspecialchars($user['email'] ?? ''); ?>" readonly disabled>
                        </div>
                        <div class="form-group">
                            <label class="form-label">Телефон *</label>
                            <input type="tel" name="phone" class="form-input" 
                                   value="<?php echo htmlspecialchars($_POST['phone'] ?? $user['phone'] ?? ''); ?>" 
                                   placeholder="+7 (999) 123-45-67" required>
                        </div>
                    </div>

                    <div class="form-section">
                        <h2>Адрес доставки</h2>
                        <div class="address-grid">
                            <div class="form-group">
                                <label class="form-label">Страна *</label>
                                <input type="text" name="country" class="form-input" value="<?php echo htmlspecialchars($_POST['country'] ?? 'Россия'); ?>" required>
                            </div>
                            <div class="form-group">
                                <label class="form-label">Город *</label>
                                <input type="text" name="city" class="form-input" value="<?php echo htmlspecialchars($_POST['city'] ?? ''); ?>" required>
                            </div>
                            <div class="form-group">
                                <label class="form-label">Улица *</label>
                                <input type="text" name="street" class="form-input" value="<?php echo htmlspecialchars($_POST['street'] ?? ''); ?>" required>
                            </div>
                            <div class="form-group">
                                <label class="form-label">Дом *</label>
                                <input type="text" name="house" class="form-input" value="<?php echo htmlspecialchars($_POST['house'] ?? ''); ?>" required>
                            </div>
                            <div class="form-group">
                                <label class="form-label">Квартира</label>
                                <input type="text" name="apartment" class="form-input" value="<?php echo htmlspecialchars($_POST['apartment'] ?? ''); ?>">
                            </div>
                        </div>
                    </div>

                    <button type="submit" class="btn">Подтвердить заказ</button>
                </form>
            </div>

            <div class="checkout-sidebar">
                <div class="order-summary">
                    <h3>Ваш заказ</h3>
                    
                    <!-- Миниатюры товаров -->
                    <div class="order-items-thumbnails">
                        <?php 
                        $cart_items->data_seek(0);
                        while ($item = $cart_items->fetch_assoc()): 
                        ?>
                            <div class="order-item-thumbnail" title="<?php echo htmlspecialchars($item['name']); ?><?php echo $item['size_name'] ? ' (размер ' . $item['size_name'] . ')' : ''; ?> x<?php echo $item['quantity']; ?>">
                                <img src="<?php echo getImageUrl($item['image']); ?>" alt="<?php echo htmlspecialchars($item['name']); ?>">
                                <?php if ($item['quantity'] > 1): ?>
                                    <span class="item-quantity-badge"><?php echo $item['quantity']; ?></span>
                                <?php endif; ?>
                            </div>
                        <?php endwhile; ?>
                    </div>
                    
                    <div class="order-items">
                        <?php 
                        $cart_items->data_seek(0);
                        $total = 0;
                        while ($item = $cart_items->fetch_assoc()): 
                            $subtotal = $item['price'] * $item['quantity'];
                            $total += $subtotal;
                        ?>
                            <div class="order-item">
                                <span>
                                    <?php echo htmlspecialchars($item['name']); ?>
                                    <?php if ($item['size_name']): ?>
                                        <span class="item-size">(размер <?php echo $item['size_name']; ?>)</span>
                                    <?php endif; ?>
                                    × <?php echo $item['quantity']; ?>
                                </span>
                                <span><?php echo formatPrice($subtotal); ?> ₽</span>
                            </div>
                        <?php endwhile; ?>
                    </div>

                    <div class="order-total">
                        <span>Итого</span>
                        <span class="total-price"><?php echo formatPrice($total); ?> ₽</span>
                    </div>
                </div>
            </div>
        </div>
    </main>

    <?php include 'includes/footer.php'; ?>
</body>
</html>