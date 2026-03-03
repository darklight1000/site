<?php
require_once 'config.php';
require_once 'functions.php';

if (!isAuthenticated()) {
    header('Location: /login.php');
    exit;
}

if (!isset($_GET['id'])) {
    header('Location: /');
    exit;
}

$order_id = (int)$_GET['id'];
$user_id = $_SESSION['user_id'];

// Получаем информацию о заказе
$order_query = $db->prepare("
    SELECT * FROM orders 
    WHERE id = ? AND user_id = ?
");
$order_query->bind_param("ii", $order_id, $user_id);
$order_query->execute();
$order = $order_query->get_result()->fetch_assoc();

if (!$order) {
    header('Location: /');
    exit;
}

// Обработка отмены заказа
if (isset($_POST['cancel_order'])) {
    // Проверяем, что заказ можно отменить (только в статусе pending)
    if ($order['status'] == 'pending') {
        // Начинаем транзакцию
        $db->begin_transaction();
        
        try {
            // Получаем товары из заказа
            $items_query = $db->prepare("
                SELECT product_id, size_id, quantity 
                FROM order_items 
                WHERE order_id = ?
            ");
            $items_query->bind_param("i", $order_id);
            $items_query->execute();
            $items = $items_query->get_result();
            
            // Восстанавливаем количество каждого товара
            while ($item = $items->fetch_assoc()) {
                if ($item['size_id']) {
                    $update_stmt = $db->prepare("
                        UPDATE product_sizes 
                        SET quantity = quantity + ? 
                        WHERE product_id = ? AND size_id = ?
                    ");
                    $update_stmt->bind_param("iii", $item['quantity'], $item['product_id'], $item['size_id']);
                    $update_stmt->execute();
                }
            }
            
            // Обновляем статус заказа
            $update_order = $db->prepare("
                UPDATE orders 
                SET status = 'cancelled' 
                WHERE id = ?
            ");
            $update_order->bind_param("i", $order_id);
            $update_order->execute();
            
            $db->commit();
            
            $_SESSION['message'] = "Заказ #{$order_id} отменен. Товары возвращены в наличие.";
            
            // Перенаправляем на ту же страницу, чтобы обновить данные
            header('Location: /order-success.php?id=' . $order_id);
            exit;
            
        } catch (Exception $e) {
            $db->rollback();
            $error = "Ошибка при отмене заказа: " . $e->getMessage();
        }
    } else {
        $error = "Этот заказ нельзя отменить";
    }
}

// Получаем товары заказа (обновленные после возможной отмены)
$order_items = getOrderItems($db, $order_id);
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Заказ оформлен | MONOCHROME</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="/assets/css/order-success.css">
</head>
<body>
    <?php include 'includes/header.php'; ?>

    <?php echo displayMessage(); ?>
    <?php if (isset($error)): ?>
        <div class="error-message"><?php echo $error; ?></div>
    <?php endif; ?>

    <main class="success-page">
        <div class="success-content">  <!-- ← ИСПРАВЛЕНО: используем свой контейнер -->
            <div class="success-icon">✓</div>
            <h1>Спасибо за заказ!</h1>
            <div class="order-number">Номер заказа: #<?php echo str_pad($order_id, 6, '0', STR_PAD_LEFT); ?></div>
            
            <div class="order-details">
                <h2>Детали заказа</h2>
                
                <div class="order-info">
                    <p><strong>Дата:</strong> <?php echo date('d.m.Y H:i', strtotime($order['created_at'])); ?></p>
                    <p><strong>Статус:</strong> 
                        <?php 
                        $status_class = '';
                        $status_text = '';
                        
                        switch($order['status']) {
                            case 'pending':
                                $status_class = 'pending';
                                $status_text = 'В обработке';
                                break;
                            case 'completed':
                                $status_class = 'completed';
                                $status_text = 'Выполнен';
                                break;
                            case 'cancelled':
                                $status_class = 'cancelled';
                                $status_text = 'Отменен';
                                break;
                            default:
                                $status_class = 'pending';
                                $status_text = $order['status'];
                        }
                        ?>
                        <span class="order-status <?php echo $status_class; ?>">
                            <?php echo $status_text; ?>
                        </span>
                    </p>
                    <p><strong>Сумма:</strong> <?php echo formatPrice($order['total_amount']); ?> ₽</p>
                </div>
                
                <h2>Состав заказа</h2>
                <table class="order-items">
                    <thead>
                        <tr>
                            <th>Товар</th>
                            <th>Размер</th>
                            <th>Кол-во</th>
                            <th>Цена</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while ($item = $order_items->fetch_assoc()): ?>
                        <tr>
                            <td><?php echo htmlspecialchars($item['name']); ?></td>
                            <td><span class="size-badge"><?php echo $item['size_name'] ?: '-'; ?></span></td>
                            <td><?php echo $item['quantity']; ?> шт.</td>
                            <td><?php echo formatPrice($item['price'] * $item['quantity']); ?> ₽</td>
                        </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
                
                <?php if ($order['status'] == 'pending'): ?>
                <div class="order-actions">
                    <form method="POST" onsubmit="return confirm('Вы уверены, что хотите отменить заказ? Товары будут возвращены в наличие.');">
                        <input type="hidden" name="cancel_order" value="1">
                        <button type="submit" class="btn btn-outline cancel-btn">Отменить заказ</button>
                    </form>
                </div>
                <?php endif; ?>
            </div>
            
            <div class="success-actions">
                <a href="/" class="btn">Продолжить покупки</a>
                <a href="/profile.php#orders" class="btn btn-outline">История заказов</a>
            </div>
        </div>
    </main>

    <?php include 'includes/footer.php'; ?>
</body>
</html>