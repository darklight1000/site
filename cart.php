<?php
require_once 'config.php';
require_once 'functions.php';

if (!isAuthenticated()) {
    $_SESSION['error'] = 'Пожалуйста, войдите в аккаунт';
    header('Location: /login.php');
    exit;
}

$user_id = $_SESSION['user_id'];

try {
    // Получаем корзину с размерами
    $stmt = $db->prepare("
        SELECT c.*, p.name, p.price, p.image, s.name as size_name
        FROM cart c
        JOIN products p ON c.product_id = p.id
        LEFT JOIN sizes s ON c.size_id = s.id
        WHERE c.user_id = ?
        ORDER BY c.created_at DESC
    ");
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $cart_items = $stmt->get_result();
    
    $total = 0;
} catch (mysqli_sql_exception $e) {
    if (strpos($e->getMessage(), 'Unknown column') !== false) {
        $_SESSION['error'] = 'Ошибка структуры базы данных. Пожалуйста, выполните SQL запрос для обновления таблицы cart.';
        $cart_items = null;
    } else {
        $_SESSION['error'] = 'Ошибка базы данных: ' . $e->getMessage();
        $cart_items = null;
    }
}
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

    <main class="cart-container">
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
                            <div class="quantity-control">
                                <button type="button" class="quantity-btn quantity-minus" data-cart-id="<?php echo $item['id']; ?>" data-current="<?php echo $item['quantity']; ?>" data-min="1">−</button>
                                <span class="quantity-display"><?php echo $item['quantity']; ?></span>
                                <button type="button" class="quantity-btn quantity-plus" data-cart-id="<?php echo $item['id']; ?>" data-current="<?php echo $item['quantity']; ?>" data-max="10">+</button>
                                <form method="POST" action="/cart-update.php" class="quantity-form" id="form-<?php echo $item['id']; ?>">
                                    <input type="hidden" name="cart_id" value="<?php echo $item['id']; ?>">
                                    <input type="hidden" name="quantity" class="quantity-input" value="<?php echo $item['quantity']; ?>">
                                </form>
                            </div>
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

    <script>
        document.addEventListener('DOMContentLoaded', function() {
            // Кнопки минус
            document.querySelectorAll('.quantity-minus').forEach(btn => {
                btn.addEventListener('click', function() {
                    const cartId = this.dataset.cartId;
                    const current = parseInt(this.dataset.current);
                    const min = parseInt(this.dataset.min);
                    
                    if (current > min) {
                        const newValue = current - 1;
                        updateQuantity(cartId, newValue);
                    }
                });
            });
            
            // Кнопки плюс
            document.querySelectorAll('.quantity-plus').forEach(btn => {
                btn.addEventListener('click', function() {
                    const cartId = this.dataset.cartId;
                    const current = parseInt(this.dataset.current);
                    const max = parseInt(this.dataset.max);
                    
                    if (current < max) {
                        const newValue = current + 1;
                        updateQuantity(cartId, newValue);
                    }
                });
            });
            
            function updateQuantity(cartId, newValue) {
                const form = document.getElementById('form-' + cartId);
                const input = form.querySelector('.quantity-input');
                input.value = newValue;
                form.submit();
            }
        });
    </script>
</body>
</html>