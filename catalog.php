<?php
require_once 'config.php';
require_once 'functions.php';

$category = $_GET['category'] ?? null;
$season = $_GET['season'] ?? null;
$search = $_GET['search'] ?? null;
$sort = $_GET['sort'] ?? 'popular';

$products = getProducts($db, $category, $season, $search, 20, $sort);
$categories = getCategories($db);
$seasons = getSeasons();
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Каталог | MONOCHROME</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="/assets/css/catalog.css">
</head>
<body>
    <?php include 'includes/header.php'; ?>

    <?php echo displayMessage(); ?>
    <?php echo displayError(); ?>

    <main class="container catalog-page">

        <div class="breadcrumbs">
            <a href="/">Главная</a>
            <span>/</span>
            <span>Каталог</span>
            <?php if ($category): ?>
                <span>/</span>
                <span><?php echo htmlspecialchars(ucfirst($category)); ?></span>
            <?php endif; ?>
            <?php if ($season && $season != 'new' && $season != 'sale'): ?>
                <span>/</span>
                <span><?php echo $seasons[$season] ?? ''; ?></span>
            <?php endif; ?>
        </div>

        <h1 class="catalog-title">Каталог товаров</h1>


        <section class="search-section">
            <form class="search-form" method="GET">
                <input type="text" name="search" class="search-input" placeholder="Поиск товаров..." value="<?php echo htmlspecialchars($search ?? ''); ?>">
                <button type="submit" class="search-btn">Найти</button>
            </form>
        </section>


        <section class="filters">
            <div class="filter-section">
                <h3 class="filter-title">Сезон</h3>
                <div class="filter-grid">
                    <a href="/catalog.php<?php echo $search ? "?search={$search}" : ''; ?>" class="filter-btn <?php echo !isset($_GET['season']) ? 'active' : ''; ?>">Все</a>
                    <?php foreach ($seasons as $key => $name): ?>
                        <?php if ($key != 'all'): ?>
                            <a href="/catalog.php?season=<?php echo $key; ?><?php echo $search ? "&search={$search}" : ''; ?><?php echo $sort ? "&sort={$sort}" : ''; ?>" 
                               class="filter-btn <?php echo ($_GET['season'] ?? '') == $key ? 'active' : ''; ?>">
                                <?php echo $name; ?>
                            </a>
                        <?php endif; ?>
                    <?php endforeach; ?>
                </div>
            </div>
            
            <div class="filter-section">
                <h3 class="filter-title">Категория</h3>
                <div class="filter-grid">
                    <a href="/catalog.php<?php echo $search ? "?search={$search}" : ''; ?>" class="filter-btn <?php echo !isset($_GET['category']) ? 'active' : ''; ?>">Все</a>
                    <?php while ($cat = $categories->fetch_assoc()): ?>
                        <a href="/catalog.php?category=<?php echo $cat['slug']; ?><?php echo $search ? "&search={$search}" : ''; ?><?php echo $sort ? "&sort={$sort}" : ''; ?>" 
                           class="filter-btn <?php echo ($_GET['category'] ?? '') == $cat['slug'] ? 'active' : ''; ?>">
                            <?php echo $cat['name']; ?>
                        </a>
                    <?php endwhile; ?>
                </div>
            </div>
        </section>


        <div class="catalog-toolbar">
            <div class="sort-section">
                <label for="sort">Сортировать:</label>
                <select id="sort" class="sort-select" onchange="window.location.href=this.value;">
                    <?php
                    $base_url = '/catalog.php?';
                    $params = [];
                    if ($category) $params[] = "category={$category}";
                    if ($season) $params[] = "season={$season}";
                    if ($search) $params[] = "search=" . urlencode($search);
                    $base_url .= implode('&', $params);
                    if (!empty($params)) $base_url .= '&';
                    ?>
                    <option value="<?php echo $base_url; ?>sort=popular" <?php echo $sort == 'popular' ? 'selected' : ''; ?>>По популярности</option>
                    <option value="<?php echo $base_url; ?>sort=new" <?php echo $sort == 'new' ? 'selected' : ''; ?>>Новинки</option>
                    <option value="<?php echo $base_url; ?>sort=price_asc" <?php echo $sort == 'price_asc' ? 'selected' : ''; ?>>По возрастанию цены</option>
                    <option value="<?php echo $base_url; ?>sort=price_desc" <?php echo $sort == 'price_desc' ? 'selected' : ''; ?>>По убыванию цены</option>
                    <option value="<?php echo $base_url; ?>sort=name_asc" <?php echo $sort == 'name_asc' ? 'selected' : ''; ?>>По названию (А-Я)</option>
                    <option value="<?php echo $base_url; ?>sort=name_desc" <?php echo $sort == 'name_desc' ? 'selected' : ''; ?>>По названию (Я-А)</option>
                </select>
            </div>
            
            <div class="view-section">
                <span class="products-count">Найдено: <?php echo $products->num_rows; ?> товаров</span>
            </div>
        </div>

        <section class="products-section">
            <?php if ($search): ?>
                <p class="search-results">Результаты поиска: "<?php echo htmlspecialchars($search); ?>"</p>
            <?php endif; ?>
            
            <div class="products-grid">
                <?php if ($products->num_rows > 0): ?>
                    <?php while ($product = $products->fetch_assoc()): ?>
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
                    <div class="empty-state">
                        <p>Товары не найдены</p>
                        <a href="/catalog.php" class="btn">Сбросить фильтры</a>
                    </div>
                <?php endif; ?>
            </div>
        </section>
    </main>

    <?php include 'includes/footer.php'; ?>
</body>
</html>