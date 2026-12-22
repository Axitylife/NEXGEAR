<?php
require __DIR__.'/includes/store.php';require __DIR__.'/includes/layout.php';
$cart=cartDetailed();pageHead('Корзина');
?>
<link rel="stylesheet" href="/NEXGEAR/assets/css/store.css">
<div class="section-heading">
    <div><span class="eyebrow">ПОКУПКИ</span>
        <h1>Корзина</h1>
    </div><a class="btn btn-light" href="/NEXGEAR/index.php">Вернуться в каталог</a>
</div>
<?php if (!$cart['items']): ?><div class="panel empty">Корзина пуста. Выберите товары в каталоге.</div><?php else: ?>
<div class="cart-layout">
    <section class="panel">
        <h2>Товары в корзине</h2>
        <?php foreach ($cart['items'] as $p): ?><div class="cart-line">
            <div class="cart-thumb"><?php if($p["image_path"]=cover($p["id"],$p["image_path"])): ?><img src="/NEXGEAR/<?= e($p['image_path']) ?>"
                    alt=""><?php else: ?>⌨<?php endif; ?></div>
            <div class="cart-description"><a
                    href="/NEXGEAR/product.php?id=<?= (int)$p['id'] ?>"><strong><?= e($p['name']) ?></strong></a>
                <p class="muted">Артикул: <?= e($p['sku']) ?></p>
                <div class="price-row">
                    <strong><?= money($p['selling_price']) ?></strong><?php if ((float)$p['selling_price'] < (float)$p['current_price']): ?><del><?= money($p['current_price']) ?></del><?php endif; ?>
                </div>
            </div>
            <div class="cart-controls">
                <form action="/NEXGEAR/cart_action.php" method="post"><input type="hidden" name="csrf"
                        value="<?= e(csrfToken()) ?>"><input type="hidden" name="action" value="update"><input
                        type="hidden" name="product_id" value="<?= (int)$p['id'] ?>"><label>Количество<input
                            type="number" min="0" max="99" name="quantity" value="<?= (int)$p['quantity'] ?>"
                            required></label><button class="btn btn-light" type="submit">Обновить</button></form>
                <form action="/NEXGEAR/cart_action.php" method="post"><input type="hidden" name="csrf"
                        value="<?= e(csrfToken()) ?>"><input type="hidden" name="action" value="remove"><input
                        type="hidden" name="product_id" value="<?= (int)$p['id'] ?>"><button type="submit"
                        class="text-danger">Удалить</button></form>
            </div>
            <strong class="line-total"><?= money($p['line_total']) ?></strong>
        </div><?php endforeach; ?>
    </section>
    <aside class="panel summary-panel">
        <h2>Итого</h2>
        <p class="summary-line"><span>Без скидок</span><strong><?= money($cart['base_total']) ?></strong></p>
        <p class="summary-line"><span>Скидка</span><strong
                class="discount-text">−<?= money($cart['discount']) ?></strong></p>
        <hr>
        <p class="summary-line summary-total"><span>К оплате</span><strong><?= money($cart['total']) ?></strong></p>
        <p class="muted">Перед оформлением цены повторно проверяются на сервере.</p><a class="btn full-width"
            href="/NEXGEAR/checkout.php">Оформить заказ</a>
    </aside>
</div>
<?php endif; ?>
<?php pageFoot(); ?>
