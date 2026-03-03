<?php
require_once 'config.php';
require_once 'functions.php';
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Доставка и оплата | MONOCHROME</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="/assets/css/page.css">
</head>
<body>
    <?php include 'includes/header.php'; ?>

    <main class="container page-content">
        <h1>Доставка и оплата</h1>
        
        <div class="delivery-section">
            <h2>Способы доставки</h2>
            
            <div class="delivery-item">
                <h3>Курьерская доставка</h3>
                <div class="delivery-details">
                    <p><strong>По Ижевску:</strong> 300 ₽ (1-2 дня)</p>
                    <p><strong>По России:</strong> 500 ₽ (4-7 дней)</p>
                    <p><strong>Бесплатно</strong> при заказе от 15 000 ₽</p>
                    <p class="delivery-note">Курьер свяжется с вами за час до приезда</p>
                </div>
            </div>
            
            <div class="delivery-item">
                <h3>Почта России</h3>
                <div class="delivery-details">
                    <p><strong>Стоимость:</strong> от 350 ₽</p>
                    <p><strong>Сроки:</strong> 5-14 дней</p>
                    <p><strong>Отслеживание:</strong> трек-номер отправляется на email</p>
                    <p class="delivery-note">Бесплатно при заказе от 15 000 ₽</p>
                </div>
            </div>

            <div class="delivery-item">
                <h3>CDEK</h3>
                <div class="delivery-details">
                    <p><strong>Стоимость:</strong> от 300 ₽</p>
                    <p><strong>Сроки:</strong> 7-10 дней</p>
                    <p><strong>Отслеживание:</strong> трек-номер отправляется на email</p>
                    <p class="delivery-note">Бесплатно при заказе от 15 000 ₽</p>
                </div>
            </div>
            
            <div class="delivery-item">
                <h3>Самовывоз</h3>
                <div class="delivery-details">
                    <p><strong>Адрес:</strong> Ижевск, ул. Удмуртская, 254</p>
                    <p><strong>Время работы:</strong> Ежедневно 10:00 - 22:00</p>
                    <p class="delivery-note">Заказ можно забрать через час после оформления</p>
                </div>
            </div>
        </div>
    </main>

    <?php include 'includes/footer.php'; ?>
</body>
</html>