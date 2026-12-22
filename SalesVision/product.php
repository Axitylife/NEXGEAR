<?php
require __DIR__.'/includes/store.php';require __DIR__.'/includes/layout.php';
$id=filter_var($_GET['id']??null,FILTER_VALIDATE_INT);$p=$id?storeProduct((int)$id):null;
if (!$p || !(int)$p['is_active']) {http_response_code(404);require_once __DIR__.'/includes/favorites.php';pageHead('Товар не найден');echo '<div class="panel"><h1>Товар не найден</h1><a href="/NEXGEAR/index.php">Каталог</a></div>';pageFoot();exit;}
$images=productMedia((int)$p['id'],$p['image_path']);
$st=db()->prepare('SELECT spec_name,spec_value FROM product_specs WHERE product_id=? ORDER BY sort_order,id');$st->execute([$p['id']]);$specs=$st->fetchAll();
$images=array_values(array_filter($images,fn($src)=>is_file(__DIR__."/".$src)))?:[cover($id,null)];require_once __DIR__.'/includes/favorites.php';pageHead($p["name"]);
?>
<link rel="stylesheet" href="/NEXGEAR/assets/css/store.css?v=4">
<p class="muted"><a href="/NEXGEAR/index.php">Каталог</a> / <?= e($p['category']) ?> / <?= e($p['name']) ?></p>
<div class="detail-layout">
    <section class="panel gallery">
        <div class="gallery-main" id="gallery-main"><?php if($images): ?><img src="/NEXGEAR/<?= e($images[0]) ?>"
                alt="<?= e($p['name']) ?>" id="main-product-image"><?php else: ?><span
                class="picture-placeholder">⌨</span><?php endif; ?></div>
        <?php if(count($images)>1): ?><div class="gallery-thumbs"><?php foreach ($images as $i=>$src): ?><button
                type="button" class="gallery-thumb <?= $i===0?'selected':'' ?>" data-src="/NEXGEAR/<?= e($src) ?>"
                aria-label="Фото товара <?= $i+1 ?>"><img src="/NEXGEAR/<?= e($src) ?>"
                    alt=""></button><?php endforeach; ?></div><?php endif; ?>
    </section>
    <section class="panel product-info"><span class="eyebrow"><?= e($p['category']) ?></span>
        <h1><?= e($p['name']) ?></h1>
        <p class="muted">Артикул: <?= e($p['sku']) ?></p>
        <div class="price-row product-detail-price">
            <strong><?= money($p['selling_price']) ?></strong><?php if($p['discount_percent']!==null): ?><del><?= money($p['current_price']) ?></del><span
                class="badge badge-sale">SALE −<?= e((string)$p['discount_percent']) ?>%</span><?php endif; ?></div>
        <form method="post" action="/NEXGEAR/cart_action.php" class="buy-form" data-cart-add><input type="hidden"
                name="csrf" value="<?= e(csrfToken()) ?>"><input type="hidden" name="action" value="add"><input
                type="hidden" name="product_id" value="<?= (int)$p['id'] ?>"><label>Количество<input type="number"
                    name="quantity" value="1" min="1" max="99" required></label><button class="btn"
                type="submit">Добавить в корзину</button></form>
        <?php if (($_SESSION['role'] ?? '') === 'customer'): ?>
        <?php favoriteButton((int)$p['id']); ?>
        <?php else: ?>
        <p class="muted"><a href="/NEXGEAR/login.php">Войдите</a>, чтобы добавить товар в избранное.</p>
        <?php endif; ?>
        <h2>Описание</h2>
        <p class="description-text"><?= nl2br(e($p['description'] ?: 'Описание пока не добавлено.')) ?></p>
    </section>
</div>
<section class="panel specs-panel">
    <h2>Характеристики</h2><?php if(!$specs): ?><p class="muted">Характеристики ещё не заполнены.</p><?php else: ?>
    <table>
        <tbody><?php foreach($specs as $s): ?><tr>
                <th><?= e($s['spec_name']) ?></th>
                <td><?= e($s['spec_value']) ?></td>
            </tr><?php endforeach; ?></tbody>
    </table><?php endif; ?>
</section>
<script src="/NEXGEAR/assets/js/product-gallery.js" defer></script>
<?php pageFoot(); ?>
