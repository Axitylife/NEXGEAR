<?php

declare(strict_types=1);

require_once __DIR__ . '/includes/store.php';
require_once __DIR__ . '/includes/layout.php';

/**
 * Makes names searchable without requiring the optional mbstring extension.
 * JavaScript performs the same lowercasing when applying catalogue filters.
 */
function catalogueKey(string $value): string
{
    return function_exists('mb_strtolower')
        ? mb_strtolower($value, 'UTF-8')
        : strtolower($value);
}

$products = [];
$catalogueError = false;

try {
    $pdo = db();

    // Load the product catalogue independently of sales statistics.
    $productsQuery = $pdo->query(<<<SQL
        SELECT
            p.id,
            p.sku,
            p.name,
            p.description,
            p.current_price,
            p.image_path,
            c.name AS category
        FROM products AS p
        INNER JOIN categories AS c ON c.id = p.category_id
        WHERE p.is_active = 1
        ORDER BY p.id DESC
        SQL);

    $products = $productsQuery->fetchAll();

    // Load active discounts. Multiple discounts cannot overlap for one product.
    $discountsQuery = $pdo->query(<<<SQL
        SELECT product_id, discount_percent
        FROM product_discounts
        WHERE starts_at <= NOW() AND ends_at > NOW()
        ORDER BY starts_at DESC, id DESC
        SQL);

    $discountsByProduct = [];

    foreach ($discountsQuery->fetchAll() as $discount) {
        $productId = (int) $discount['product_id'];

        if (!isset($discountsByProduct[$productId])) {
            $discountsByProduct[$productId] = (float) $discount['discount_percent'];
        }
    }

    // Sales within the last 30 days are needed only for the HOT badge and sorting.
    $salesQuery = $pdo->query(<<<SQL
        SELECT oi.product_id, SUM(oi.quantity) AS units_sold
        FROM order_items AS oi
        INNER JOIN orders AS o ON o.id = oi.order_id
        WHERE o.status = 'paid'
          AND o.paid_at >= NOW() - INTERVAL 30 DAY
        GROUP BY oi.product_id
        SQL);

    $unitsSoldByProduct = [];

    foreach ($salesQuery->fetchAll() as $sale) {
        $unitsSoldByProduct[(int) $sale['product_id']] = (int) $sale['units_sold'];
    }

    // Subtract returned units without multiplying their count across order lines.
    $returnsQuery = $pdo->query(<<<SQL
        SELECT oi.product_id, SUM(r.quantity) AS units_returned
        FROM returns AS r
        INNER JOIN order_items AS oi ON oi.id = r.order_item_id
        INNER JOIN orders AS o ON o.id = oi.order_id
        WHERE o.status = 'paid'
          AND o.paid_at >= NOW() - INTERVAL 30 DAY
        GROUP BY oi.product_id
        SQL);

    foreach ($returnsQuery->fetchAll() as $returned) {
        $productId = (int) $returned['product_id'];
        $unitsSoldByProduct[$productId] = max(
            0,
            ($unitsSoldByProduct[$productId] ?? 0) - (int) $returned['units_returned']
        );
    }

    foreach ($products as &$product) {
        $productId = (int) $product['id'];
        $discount = $discountsByProduct[$productId] ?? null;
        $product['discount_percent'] = $discount;
        $product['selling_price'] = round(
            (float) $product['current_price'] * (1 - ($discount ?? 0) / 100),
            2
        );
        $product['units_sold'] = $unitsSoldByProduct[$productId] ?? 0;
    }
    unset($product);
} catch (PDOException $exception) {
    error_log('SalesVision catalogue error: ' . $exception->getMessage());
    $catalogueError = true;
}

$categoryCounts = [];

foreach ($products as $product) {
    $category = (string) $product['category'];
    $categoryCounts[$category] = ($categoryCounts[$category] ?? 0) + 1;
}

ksort($categoryCounts, SORT_NATURAL | SORT_FLAG_CASE);
require_once __DIR__.'/includes/favorites.php';pageHead('Каталог компьютерных аксессуаров');
?>

<div class="store-breadcrumb">
    Главная <span>/</span> Периферия и аксессуары
</div>

<section class="store-intro">
    <div>
        <span class="eyebrow">LEVEL UP YOUR SETUP</span>
        <h1>Игровая периферия</h1>
        <p>Мыши, механические клавиатуры, коврики и гарнитуры для киберспорта.</p>
    </div>
    <div class="store-intro-symbol" aria-hidden="true">⌨</div>
</section>

<?php if ($catalogueError): ?>
<p class="alert" role="alert">
    Не удалось загрузить каталог из базы данных.
    Проверь подключение MySQL и наличие таблиц после миграции.
    Подробности записаны в журнал ошибок PHP.
</p>
<?php endif; ?>

<div class="store-layout">
    <aside class="store-filters" aria-label="Фильтры каталога">
        <div class="store-filters-title">Категории</div>

        <div class="filter-categories" id="category-filters">
            <button type="button" class="filter-category is-selected" data-category="all">
                Все товары <span><?= count($products) ?></span>
            </button>

            <?php foreach ($categoryCounts as $category => $count): ?>
            <button type="button" class="filter-category" data-category="<?= e(catalogueKey($category)) ?>">
                <?= e($category) ?> <span><?= $count ?></span>
            </button>
            <?php endforeach; ?>
        </div>

        <p class="filter-note">Цена и скидки рассчитываются по текущим данным магазина.</p>
    </aside>

    <section class="store-results" aria-labelledby="catalog-title">
        <div class="catalog-toolbar">
            <div>
                <span class="eyebrow">КАТАЛОГ</span>
                <h2 id="catalog-title">
                    Все товары <small id="visible-count"><?= count($products) ?></small>
                </h2>
            </div>

            <label class="catalog-sort">
                Сортировка
                <select id="product-sort">
                    <option value="default">По умолчанию</option>
                    <option value="price-asc">Сначала дешевле</option>
                    <option value="price-desc">Сначала дороже</option>
                    <option value="popular">По популярности</option>
                    <option value="name">По названию</option>
                </select>
            </label>
        </div>

        <div class="product-grid" id="product-grid">
            <?php foreach ($products as $product): $product["image_path"]=cover($product["id"],$product["image_path"]); ?>
            <?php
                    $productId = (int) $product['id'];
                    $hasDiscount = $product['discount_percent'] !== null;
                    $searchText = $product['name'] . ' ' . $product['sku'] . ' ' . $product['category'];
                ?>

            <article class="product-card" data-product-name="<?= e(catalogueKey($searchText)) ?>"
                data-category="<?= e(catalogueKey($product['category'])) ?>"
                data-price="<?= (float) $product['selling_price'] ?>"
                data-popularity="<?= (int) $product['units_sold'] ?>"
                data-title="<?= e(catalogueKey($product['name'])) ?>">
                <a class="product-picture" href="/NEXGEAR/product.php?id=<?= $productId ?>"
                    aria-label="Подробнее: <?= e($product['name']) ?>">
                    <?php if (!empty($product['image_path'])): ?>
                    <img src="/NEXGEAR/<?= e($product['image_path']) ?>" alt="<?= e($product['name']) ?>"
                        loading="lazy">
                    <?php else: ?>
                    <span class="picture-placeholder" aria-hidden="true">⌨</span>
                    <?php endif; ?>

                    <div class="badges">
                        <?php if ($hasDiscount): ?>
                        <span class="badge badge-sale">
                            SALE −<?= (float) $product['discount_percent'] ?>%
                        </span>
                        <?php endif; ?>

                        <?php if ((int) $product['units_sold'] >= 20): ?>
                        <span class="badge badge-hot">HOT</span>
                        <?php endif; ?>
                    </div>
                </a>

                <div class="product-details">
                    <span class="product-category"><?= e($product['category']) ?></span>

                    <h3>
                        <a href="/NEXGEAR/product.php?id=<?= $productId ?>">
                            <?= e($product['name']) ?>
                        </a>
                    </h3>

                    <p class="product-sku">Артикул: <?= e($product['sku']) ?></p>

                    <div class="price-row">
                        <strong><?= money($product['selling_price']) ?></strong>

                        <?php if ($hasDiscount): ?>
                        <del><?= money($product['current_price']) ?></del>
                        <?php endif; ?>
                    </div>

                    <?php if (($_SESSION['role'] ?? '') === 'customer'): ?>
                    <?php favoriteButton((int)$productId); ?>
                    <?php endif; ?>

                    <form method="post" action="/NEXGEAR/cart_action.php" data-cart-add>
                        <input type="hidden" name="csrf" value="<?= e(csrfToken()) ?>">
                        <input type="hidden" name="action" value="add">
                        <input type="hidden" name="product_id" value="<?= $productId ?>">
                        <input type="hidden" name="quantity" value="1">
                        <button class="btn card-cart-button" type="submit">+ В корзину</button>
                    </form>
                </div>
            </article>
            <?php endforeach; ?>
        </div>

        <p class="catalog-empty" id="catalog-empty" hidden>
            По выбранным параметрам товары не найдены.
        </p>

        <?php if (!$products && !$catalogueError): ?>
        <div class="empty">Каталог пока пуст. Администратор может добавить первый товар.</div>
        <?php endif; ?>
    </section>
</div>

<?php pageFoot(); ?>
