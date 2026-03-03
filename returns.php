<?php
require_once 'config.php';
require_once 'functions.php';
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Возврат и обмен | MONOCHROME</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="/assets/css/page.css">
</head>
<body>
    <?php include 'includes/header.php'; ?>

    <main class="container page-content">
        <h1>Возврат и обмен</h1>
        
        <div class="page-section">
            <h2>Условия возврата</h2>
            <p>Вы можете вернуть товар в течение 14 дней с момента получения, если:</p>
            <ul>
                <li>Товар не был в употреблении</li>
                <li>Сохранены все бирки и заводская упаковка</li>
                <li>Товар имеет товарный вид</li>
            </ul>
        </div>
        
        <div class="page-section">
            <h2>Как оформить возврат</h2>
            <ol>
                <li>Свяжитесь с нами по email: returns@monochrome.ru</li>
                <li>Укажите номер заказа и причину возврата</li>
                <li>Мы пришлем вам адрес для отправки</li>
                <li>Отправьте товар любой транспортной компанией</li>
                <li>После получения и проверки мы вернем деньги</li>
            </ol>
        </div>
        
        <div class="page-section">
            <h2>Обмен</h2>
            <p>Если вам не подошел размер, вы можете обменять товар на другой. Для этого:</p>
            <ol>
                <li>Оформите возврат</li>
                <li>Сделайте новый заказ на нужный размер</li>
                <li>Мы компенсируем стоимость доставки при возврате</li>
            </ol>
        </div>
    </main>

    <?php include 'includes/footer.php'; ?>
</body>
</html>