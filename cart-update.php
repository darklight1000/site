<?php
require_once 'config.php';
require_once 'functions.php';

if (!isAuthenticated()) {
    header('Location: /login.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: /cart.php');
    exit;
}

$user_id = $_SESSION['user_id'];
$cart_id = (int)$_POST['cart_id'];
$quantity = (int)$_POST['quantity'];

//получение информации о товаре в корзине
$stmt = $db->prepare("
    SELECT c.*, p.id as product_id
    FROM cart c
    JOIN products p ON c.product_id = p.id
    WHERE c.id = ? AND c.user_id = ?
");
$stmt->bind_param("ii", $cart_id, $user_id);
$stmt->execute();
$cart_item = $stmt->get_result()->fetch_assoc();

if (!$cart_item) {
    $_SESSION['error'] = 'Товар не найден в корзине';
    header('Location: /cart.php');
    exit;
}

// проверка наличия размера
if ($cart_item['size_id']) {
    $available_quantity = checkSizeAvailability($db, $cart_item['product_id'], $cart_item['size_id']);
    $max_quantity = min($available_quantity, 10);
} else {
    $max_quantity = 10;
}

//валидация количества
$quantity = max(1, min($quantity, $max_quantity));

if ($quantity > 0) {
    $stmt = $db->prepare("UPDATE cart SET quantity = ? WHERE id = ? AND user_id = ?");
    $stmt->bind_param("iii", $quantity, $cart_id, $user_id);
    $stmt->execute();
    
    $_SESSION['message'] = 'Количество товара обновлено';
} else {
    // нсли количество 0 удаляем товар
    $stmt = $db->prepare("DELETE FROM cart WHERE id = ? AND user_id = ?");
    $stmt->bind_param("ii", $cart_id, $user_id);
    $stmt->execute();
    
    $_SESSION['message'] = 'Товар удален из корзины';
}

header('Location: /cart.php');
exit;
?>