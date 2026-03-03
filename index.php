<?php
require_once 'config.php';
require_once 'functions.php';

// Получаем баннеры для слайдера
$banners = getBanners($db);

// Получаем новинки (последние 8 товаров)
$new_products = getProducts($db, null, null, null, 8);
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>MONOCHROME | Брендовая одежда</title>
    
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    
    <link rel="stylesheet" href="/assets/css/index.css">
</head>
<body>
    <?php include 'includes/header.php'; ?>

    <?php echo displayMessage(); ?>
    <?php echo displayError(); ?>

    <!-- Bootstrap Carousel с фоновыми изображениями -->
    <?php if ($banners && $banners->num_rows > 0): ?>
<?php 
// Сохраняем все баннеры в массив, чтобы не зависеть от указателя
$all_banners = [];
while ($b = $banners->fetch_assoc()) {
    $all_banners[] = $b;
}
?>
<div id="heroCarousel" class="carousel slide hero-carousel" data-bs-ride="carousel">
    <!-- Индикаторы -->
    <div class="carousel-indicators">
        <?php foreach ($all_banners as $index => $banner): ?>
            <button type="button" data-bs-target="#heroCarousel" data-bs-slide-to="<?php echo $index; ?>" 
                    class="<?php echo $index === 0 ? 'active' : ''; ?>" 
                    aria-current="<?php echo $index === 0 ? 'true' : 'false'; ?>" 
                    aria-label="Slide <?php echo $index + 1; ?>"></button>
        <?php endforeach; ?>
    </div>
    
    <!-- Слайды с фоновыми изображениями -->
    <div class="carousel-inner">
        <?php foreach ($all_banners as $index => $banner): ?>
            <div class="carousel-item <?php echo $index === 0 ? 'active' : ''; ?>" style="background-image: url('<?php echo getImageUrl($banner['image'] ?? ''); ?>');">
                <div class="carousel-caption">
                    <h1><?php echo htmlspecialchars($banner['title'] ?? 'Новая коллекция'); ?></h1>
                    <p><?php echo htmlspecialchars($banner['subtitle'] ?? 'Осень-Зима 2026'); ?></p>
                    <a href="<?php echo htmlspecialchars($banner['link'] ?? '/catalog.php'); ?>" class="btn btn-light btn-lg"><?php echo htmlspecialchars($banner['button_text'] ?? 'Изучить'); ?></a>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
    
    <!-- Кнопки управления -->
    <button class="carousel-control-prev" type="button" data-bs-target="#heroCarousel" data-bs-slide="prev">
        <span class="carousel-control-prev-icon" aria-hidden="true"></span>
        <span class="visually-hidden">Предыдущий</span>
    </button>
    <button class="carousel-control-next" type="button" data-bs-target="#heroCarousel" data-bs-slide="next">
        <span class="carousel-control-next-icon" aria-hidden="true"></span>
        <span class="visually-hidden">Следующий</span>
    </button>
</div>
<?php endif; ?>

    <main class="container">
        <!-- Новинки -->
        <section class="featured-section">
            <h2 class="section-title">Новинки</h2>
            
            <div class="products-grid">
                <?php if ($new_products && $new_products->num_rows > 0): ?>
                    <?php while ($product = $new_products->fetch_assoc()): ?>
                        <div class="product-card">
                            <div class="product-image">
                                <img src="<?php echo getImageUrl($product['image']); ?>" 
                                     alt="<?php echo htmlspecialchars($product['name']); ?>"
                                     loading="lazy">
                            </div>
                            <div class="product-info">
                                <div class="product-category"><?php echo htmlspecialchars($product['category_name']); ?></div>
                                <h3 class="product-name"><?php echo htmlspecialchars($product['name']); ?></h3>
                                <div class="product-price"><?php echo formatPrice($product['price']); ?> ₽</div>
                                <div class="product-actions">
                                    <a href="/product.php?id=<?php echo $product['id']; ?>" class="btn-view">Детали</a>
                                </div>
                            </div>
                        </div>
                    <?php endwhile; ?>
                <?php else: ?>
                    <div class="empty-state" style="grid-column: 1/-1;">
                        <p>Новинки скоро появятся</p>
                    </div>
                <?php endif; ?>
            </div>
            
            <div class="section-footer">
                <a href="/catalog.php" class="btn btn-outline">Смотреть все товары</a>
            </div>
        </section>  
    </main>

    <?php include 'includes/footer.php'; ?>
</body>
</html>