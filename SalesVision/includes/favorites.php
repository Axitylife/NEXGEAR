<?php
declare(strict_types=1);
require_once __DIR__.'/bootstrap.php';
function favoriteButton(int $id,bool $removeOnly=false):void {
 static $saved=null;
 if(($_SESSION['role']??'')!=='customer')return;
 if($saved===null){
  $q=db()->prepare('SELECT product_id FROM favorites WHERE user_id=?');
  $q->execute([$_SESSION['user_id']]);
  $saved=array_fill_keys($q->fetchAll(PDO::FETCH_COLUMN),true);
 }
 $on=isset($saved[$id]);
 ?>
 <form action="/NEXGEAR/favorites_action.php" method="post" class="favorite-form" <?=$removeOnly?'data-remove-only':''?>>
 <input type="hidden" name="csrf" value="<?=csrfToken()?>">
 <input type="hidden" name="product_id" value="<?=$id?>">
 <input type="hidden" name="intent" value="<?=$on||$removeOnly?'remove':'add'?>">
 <button type="submit" class="favorite-button" aria-pressed="<?=$on?'true':'false'?>" aria-live="polite"><?=$removeOnly?'Убрать':($on?'♥ В избранном':'♡ В избранное')?></button>
 </form>
 <?php
}
function basketButton(int $id):void{?>
 <form action="/NEXGEAR/cart_action.php" method="post" data-cart-add>
 <input type="hidden" name="csrf" value="<?=csrfToken()?>">
 <input type="hidden" name="product_id" value="<?=$id?>">
 <input type="hidden" name="action" value="add">
 <button class="btn" type="submit">+ В корзину</button>
 </form>
<?php }
