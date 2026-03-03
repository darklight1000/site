<?php
require_once 'config.php';
require_once 'functions.php';

if (!isAuthenticated()) {
    header('Location: /login.php');
    exit;
}

if (!isset($_GET['id'])) {
    header('Location: /cart.php');
    exit;
}

$user_id = $_SESSION['user_id'];
$cart_id = (int)$_GET['id'];

$stmt = $db->prepare("DELETE FROM cart WHERE id = ? AND user_id = ?");
$stmt->bind_param("ii", $cart_id, $user_id);
$stmt->execute();

if ($stmt->affected_rows > 0) {
    $_SESSION['message'] = 'Товар удален из корзины';
} else {
    $_SESSION['error'] = 'Не удалось удалить товар';
}

header('Location: /cart.php');
exit;
?>