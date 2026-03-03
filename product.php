<?php
require_once 'config.php';
require_once 'functions.php';

if (!isset($_GET['id'])) {
    header('Location: /');
    exit;
}

$product_id = (int)$_GET['id'];
$product = getProduct($db, $product_id);

if (!$product) {
    header('Location: /');
    exit;
}

$related_products = getRelatedProducts($db, $product_id, $product['category_id']);

$sizes_result = getAvailableProductSizes($db, $product_id);
$available_sizes = [];
$default_size = null;

while ($size = $sizes_result->fetch_assoc()) {
    $available_sizes[] = $size;
    if (!$default_size) {
        $default_size = $size;
    }
}
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($product['name']); ?> | MONOCHROME</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="/assets/css/product.css">
</head>
<body>
    <?php include 'includes/header.php'; ?>

    <?php echo displayMessage(); ?>

    <main class="container product-detail">
        <div class="breadcrumbs">
            <a href="/">Главная</a>
            <span>/</span>
            <a href="/catalog.php?category=<?php echo $product['category_slug']; ?>"><?php echo htmlspecialchars($product['category_name']); ?></a>
            <span>/</span>
            <span><?php echo htmlspecialchars($product['name']); ?></span>
        </div>

        <div class="product-grid">
            <div class="product-gallery">
                <img src="<?php echo getImageUrl($product['image']); ?>" 
                     alt="<?php echo htmlspecialchars($product['name']); ?>"
                     class="product-main-image">
            </div>
            
            <div class="product-info">
                <div class="product-category"><?php echo htmlspecialchars($product['category_name']); ?></div>
                <h1 class="product-title"><?php echo htmlspecialchars($product['name']); ?></h1>
                <div class="product-price"><?php echo formatPrice($product['price']); ?> ₽</div>
                
                <div class="product-description">
                    <?php echo nl2br(htmlspecialchars($product['description'])); ?>
                </div>
                
                <div class="product-meta">
                    <div class="meta-item">
                        <span class="meta-label">Сезон:</span>
                        <span class="meta-value">
                            <?php 
                            $seasons = getSeasons();
                            echo $seasons[$product['season']] ?? 'Все сезоны';
                            ?>
                        </span>
                    </div>
                </div>

                <!-- Блок выбора размера -->
                <?php if (!empty($available_sizes)): ?>
                <div class="size-selector">
                    <div class="size-label">
                        <span class="size-title">Выберите размер:</span>
                        <a href="/size-guide.php" class="size-guide-link" target="_blank">Таблица размеров</a>
                    </div>
                    <div class="size-buttons">
                        <?php foreach ($available_sizes as $size): ?>
                            <button type="button" 
                                    class="size-btn <?php echo ($default_size && $size['id'] == $default_size['id']) ? 'active' : ''; ?>" 
                                    data-size-id="<?php echo $size['id']; ?>"
                                    data-size-name="<?php echo $size['name']; ?>">
                                <?php echo $size['name']; ?>
                                <?php if ($size['quantity'] < 3): ?>
                                    <span class="size-stock-low">(<?php echo $size['quantity']; ?>)</span>
                                <?php endif; ?>
                            </button>
                        <?php endforeach; ?>
                    </div>
                </div>
                <?php else: ?>
                <div class="size-selector out-of-stock">
                    <p class="out-of-stock-message">Нет доступных размеров</p>
                </div>
                <?php endif; ?>
                
                <?php if (isAuthenticated()): ?>
                    <?php if (!empty($available_sizes)): ?>
                        <form method="POST" action="/cart-add.php" class="add-to-cart-form" id="addToCartForm">
                            <input type="hidden" name="product_id" value="<?php echo $product['id']; ?>">
                            <input type="hidden" name="size_id" id="selected-size-id" value="<?php echo $default_size ? $default_size['id'] : ''; ?>">
                            <button type="submit" class="btn btn-large" id="addToCartBtn">
                                Добавить в корзину
                            </button>
                        </form>
                    <?php else: ?>
                        <button class="btn btn-large btn-disabled" disabled>Нет в наличии</button>
                    <?php endif; ?>
                <?php else: ?>
                    <a href="/login.php" class="btn btn-large">Войдите, чтобы купить</a>
                <?php endif; ?>
            </div>
        </div>

        <?php if ($related_products && $related_products->num_rows > 0): ?>
            <div class="related-products">
                <h2>Вам также может понравиться</h2>
                <div class="related-grid">
                    <?php while ($related = $related_products->fetch_assoc()): ?>
                        <a href="/product.php?id=<?php echo $related['id']; ?>" class="related-card">
                            <div class="related-image">
                                <img src="<?php echo getImageUrl($related['image']); ?>" 
                                     alt="<?php echo htmlspecialchars($related['name']); ?>"
                                     loading="lazy">
                            </div>
                            <div class="related-name"><?php echo htmlspecialchars($related['name']); ?></div>
                            <div class="related-price"><?php echo formatPrice($related['price']); ?> ₽</div>
                        </a>
                    <?php endwhile; ?>
                </div>
            </div>
        <?php endif; ?>
    </main>

    <?php include 'includes/footer.php'; ?>

    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const sizeButtons = document.querySelectorAll('.size-btn');
            const selectedSizeId = document.getElementById('selected-size-id');
            
            if (sizeButtons.length > 0 && selectedSizeId) {
                // Обработчик выбора размера
                sizeButtons.forEach(btn => {
                    btn.addEventListener('click', function() {
                        // Убираем активный класс у всех кнопок
                        sizeButtons.forEach(b => b.classList.remove('active'));
                        // Добавляем активный класс текущей кнопке
                        this.classList.add('active');
                        // Обновляем скрытое поле с выбранным размером
                        selectedSizeId.value = this.dataset.sizeId;
                    });
                });
            }
        });
    </script>
</body>
</html>