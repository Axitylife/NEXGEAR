<?php
declare(strict_types=1);
require __DIR__.'/includes/auth.php';
require __DIR__.'/includes/layout.php';
require __DIR__.'/includes/store.php';
require __DIR__.'/includes/favorites.php';
$u=requireCustomer();
header('Cache-Control: private, no-store');
function purchases(string $sql,array $args):array{
 $q=db()->prepare($sql);$q->execute($args);return $q->fetchAll();
}
function purchaseStatus(array $order):string{
 if($order['status']!=='paid')return $order['status']==='cancelled'?'Отменён':'Новый';
 if(!$order['returned'])return 'Оплачен';
 return $order['returned']==$order['units']?'Полный возврат':'Частичный возврат';
}
$uid=(int)$u['id'];
$page=max(1,(int)($_GET['page']??1));
$base="SELECT o.id,o.order_number,o.created_at,o.paid_at,o.status,COUNT(i.id) positions,
 SUM(i.quantity) units,SUM(i.quantity*i.unit_price) total,SUM(COALESCE(r.qty,0)) returned,
 SUM(COALESCE(r.amount,0)) refund FROM orders o JOIN customers c ON c.id=o.customer_id
 JOIN order_items i ON i.order_id=o.id
 LEFT JOIN (SELECT order_item_id,SUM(quantity) qty,SUM(refund_amount) amount FROM returns GROUP BY order_item_id) r ON r.order_item_id=i.id
 WHERE c.user_id=?";
$group=' GROUP BY o.id,o.order_number,o.created_at,o.paid_at,o.status';
if(isset($_GET['order'])){
 $id=filter_input(INPUT_GET,'order',FILTER_VALIDATE_INT)?:0;
 $order=purchases($base.' AND o.id=?'.$group,[$uid,$id])[0]??null;
 if(!$order){
  http_response_code(404);pageHead('Заказ не найден');
  echo '<h1>Заказ не найден</h1><a href="/NEXGEAR/account.php">← Мои заказы</a>';pageFoot();exit;
 }
 $lines=purchases('SELECT i.*,p.name,p.sku,p.image_path,p.is_active FROM order_items i
 JOIN orders o ON o.id=i.order_id JOIN customers c ON c.id=o.customer_id
 JOIN products p ON p.id=i.product_id WHERE o.id=? AND c.user_id=? ORDER BY i.id',[$id,$uid]);
 $history=purchases('SELECT r.returned_at,r.quantity,r.refund_amount,r.reason,p.name FROM returns r
 JOIN order_items i ON i.id=r.order_item_id JOIN orders o ON o.id=i.order_id JOIN customers c ON c.id=o.customer_id
 JOIN products p ON p.id=i.product_id WHERE o.id=? AND c.user_id=? ORDER BY r.returned_at DESC,r.id DESC',[$id,$uid]);
 pageHead('Заказ '.$order['order_number']);?>
 <div class="buyer">
 <a href="/NEXGEAR/account.php?page=<?=$page?>">← История заказов</a>
 <section class="panel"><span class="eyebrow">ЛИЧНЫЙ КАБИНЕТ</span>
 <h1>Заказ <?=e($order['order_number'])?></h1>
 <p class="muted"><?=e($order['created_at'])?> · <?=purchaseStatus($order)?> · Позиций: <?=$order['positions']?></p>
 <?php foreach($lines as $l){$pid=(int)$l['product_id'];?>
 <article class="purchase-line">
 <img src="/NEXGEAR/<?=e(cover($pid,$l['image_path']))?>" alt="">
 <div class="purchase-info">
 <?php if($l['is_active']){?><a href="/NEXGEAR/product.php?id=<?=$pid?>"><?=e($l['name'])?></a><?php }else echo e($l['name']);?>
 <small><?=e($l['sku'])?></small>
 <span><?=$l['quantity']?> × <?=money($l['unit_price'])?> <?php if($l['discount_percent']>0){?><del><?=money($l['base_unit_price'])?></del> −<?=(float)$l['discount_percent']?>%<?php }?></span></div>
 <strong><?=money($l['unit_price']*$l['quantity'])?></strong>
 <?php if($l['is_active'])favoriteButton($pid);else echo '<small>Снят с продажи</small>';?>
 </article><?php }?>
 <div class="purchase-totals"><span>Стоимость заказа <strong><?=money($order['total'])?></strong></span>
 <?php if($history){?><span>Возвращено <strong><?=money($order['refund'])?></strong></span><span>После возвратов <strong><?=money($order['total']-$order['refund'])?></strong></span><?php }?></div></section>
 <?php if($history){?><section class="panel"><h2>История возвратов</h2><table><thead><tr><th>Дата</th><th>Товар</th><th>Количество</th><th>Причина</th><th>Сумма</th></tr></thead><tbody>
 <?php foreach($history as $r){?><tr><td><?=e($r['returned_at'])?></td><td><?=e($r['name'])?></td><td><?=$r['quantity']?></td><td><?=e(['defect'=>'Брак или неисправность','not_suitable'=>'Не подошёл','other'=>'Другая причина'][$r['reason']]??'Другая причина')?></td><td><?=money($r['refund_amount'])?></td></tr><?php }?></tbody></table></section><?php }?>
 </div><?php pageFoot();exit;
}
$count=(int)purchases('SELECT COUNT(*) n FROM orders o JOIN customers c ON c.id=o.customer_id WHERE c.user_id=?',[$uid])[0]['n'];
$pages=max(1,(int)ceil($count/10));$page=min($page,$pages);
$orders=purchases($base.$group.' ORDER BY o.created_at DESC,o.id DESC LIMIT 10 OFFSET '.(($page-1)*10),[$uid]);
$favs=purchases('SELECT p.id,p.name,p.is_active,p.image_path,p.current_price,
 ROUND(p.current_price*(1-COALESCE((SELECT d.discount_percent FROM product_discounts d WHERE d.product_id=p.id AND d.starts_at<=NOW() AND d.ends_at>NOW() ORDER BY d.starts_at DESC,d.id DESC LIMIT 1),0)/100),2) selling_price
 FROM favorites f JOIN products p ON p.id=f.product_id WHERE f.user_id=? ORDER BY f.created_at DESC,p.id DESC',[$uid]);
pageHead('Личный кабинет');?>
<div class="buyer">
<span class="eyebrow">ЛИЧНЫЙ КАБИНЕТ</span><h1>Привет, <?=e(userDisplayName($u))?>!</h1>
<p class="muted">Здесь твои покупки и избранные игровые аксессуары.</p>
<div class="buyer-grid"><section class="panel"><h2>История заказов</h2>
<?php if(!$orders){?><p class="muted">Пока заказов нет. <a href="/NEXGEAR/">Перейти в каталог</a></p><?php }else{?>
<div class="purchase-table"><table><thead><tr><th>Номер</th><th>Дата</th><th>Статус</th><th>Позиций</th><th>Сумма</th></tr></thead><tbody>
<?php foreach($orders as $o){?><tr><td><a href="/NEXGEAR/account.php?order=<?=$o['id']?>&amp;page=<?=$page?>"><?=e($o['order_number'])?></a></td><td><?=e($o['created_at'])?></td><td><?=purchaseStatus($o)?></td><td><?=$o['positions']?></td><td><?=money($o['total'])?></td></tr><?php }?></tbody></table></div>
<?php if($pages>1){?><nav class="purchase-totals"><?php if($page>1){?><a href="?page=<?=$page-1?>">← Назад</a><?php }?><?=$page?> / <?=$pages?><?php if($page<$pages){?><a href="?page=<?=$page+1?>">Далее →</a><?php }?></nav><?php }}?>
</section><section class="panel" id="favorites"><h2>Избранное</h2>
<p class="muted" id="no-favorites" <?=$favs?'hidden':''?>>Добавь понравившийся товар в избранное через <a href="/NEXGEAR/">карточку товара</a>.</p>
<?php foreach($favs as $f){$pid=(int)$f['id'];?>
<article class="saved-item"><img src="/NEXGEAR/<?=e(cover($pid,$f['image_path']))?>" alt="">
<div class="purchase-info"><?php if($f['is_active']){?><a href="/NEXGEAR/product.php?id=<?=$pid?>"><?=e($f['name'])?></a><strong><?=money($f['selling_price'])?></strong><?php }else{echo e($f['name']).'<small>Снят с продажи</small>';}?></div>
<div class="saved-actions"><?php if($f['is_active'])basketButton($pid);favoriteButton($pid,true);?></div></article>
<?php }?></section></div></div>
<?php pageFoot();?>
