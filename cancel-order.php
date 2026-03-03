<?php
require_once 'config.php';
require_once 'functions.php';

if (!isAuthenticated()) {
    $_SESSION['error'] = 'Пожалуйста, войдите в аккаунт';
    header('Location: /login.php');
    exit;
}

if (!isset($_GET['id'])) {
    header('Location: /profile.php');
    exit;
}

$order_id = (int)$_GET['id'];
$user_id = $_SESSION['user_id'];

// Проверяем, что заказ принадлежит пользователю и имеет статус pending 
$check_order = $db->prepare("
    SELECT id FROM orders 
    WHERE id = ? AND user_id = ? AND status = 'pending'
");
$check_order->bind_param("ii", $order_id, $user_id);
$check_order->execute();
$order = $check_order->get_result()->fetch_assoc();

if (!$order) {
    $_SESSION['error'] = 'Заказ не найден или не может быть отменен';
    header('Location: /profile.php');
    exit;
}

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
    
} catch (Exception $e) {
    $db->rollback();
    $_SESSION['error'] = "Ошибка при отмене заказа: " . $e->getMessage();
}

header('Location: /profile.php');
exit;
?>