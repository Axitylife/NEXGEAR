<?php
declare(strict_types=1);
require_once __DIR__.'/../includes/bootstrap.php';
$orderId=filter_input(INPUT_GET,'id',FILTER_VALIDATE_INT) ?: 0;
if(($_SESSION['role']??'')!=='admin'){
 header('Location: /NEXGEAR/admin/login.php?report=order&id='.$orderId);
 exit;
}
require_once __DIR__.'/common.php';
$pdo=db();
$error='';
$reasons=['defect'=>'Брак или неисправность','not_suitable'=>'Не подошёл','other'=>'Другая причина'];

function orderLines(int $id):array{
 return rows('SELECT i.id,p.sku,p.name,i.quantity,i.base_unit_price,i.discount_percent,i.unit_price,
 COALESCE((SELECT SUM(r.quantity) FROM returns r WHERE r.order_item_id=i.id),0) returned_quantity,
 COALESCE((SELECT SUM(r.refund_amount) FROM returns r WHERE r.order_item_id=i.id),0) refunded_amount
 FROM order_items i JOIN products p ON p.id=i.product_id WHERE i.order_id=? ORDER BY i.id',[$id]);
}
function versionOf(array $items):string{
 return hash('sha256',json_encode(array_map(fn($i)=>[$i['id'],$i['quantity'],$i['unit_price'],$i['returned_quantity']],$items)));
}
function cents($value):int{
 return (int)str_replace('.','',(string)$value);
}
if($_SERVER['REQUEST_METHOD']==='POST'){
 verifyCsrf();
 try{
  $mode=$_POST['mode']??'';
  $itemId=filter_input(INPUT_POST,'order_item_id',FILTER_VALIDATE_INT)?:0;
  $qty=filter_input(INPUT_POST,'quantity',FILTER_VALIDATE_INT)?:0;
  $reason=$_POST['reason']??'';
  if(!isset($reasons[$reason])||!in_array($mode,['item','all'],true)||($mode==='item'&&($itemId<1||$qty<1))){
   throw new DomainException('Проверьте товар, количество и причину возврата.');
  }
  $pdo->beginTransaction();
  // Serialize all returns for this order, including requests from other admins.
  $locked=rows('SELECT status FROM orders WHERE id=? FOR UPDATE',[$orderId]);
  if(($locked[0]['status']??'')!=='paid')throw new DomainException('Возврат возможен только для оплаченного заказа.');
  rows('SELECT id FROM order_items WHERE order_id=? ORDER BY id FOR UPDATE',[$orderId]);
  $items=orderLines($orderId);
  if(versionOf($items)!==($_POST['version']??''))throw new DomainException('Заказ изменился. Проверьте обновлённые остатки перед возвратом.');
  $insert=$pdo->prepare('INSERT INTO returns(order_item_id,quantity,refund_amount,reason,created_by) VALUES(?,?,?,?,?)');
  $total=0;$units=0;
  foreach($items as $i){
   if($mode==='item' && (int)$i['id']!==$itemId)continue;
   $available=(int)$i['quantity']-(int)$i['returned_quantity'];
   $n=$mode==='all'?$available:$qty;
   if($n>$available)throw new DomainException('Можно вернуть не более '.max(0,$available).' шт.');
   if($n<=0)continue;
   $price=cents($i['unit_price']);
   if($price>intdiv(999999999999,$n))throw new DomainException('Сумма превышает лимит одной операции. Оформите возврат частями.');
   $amount=$price*$n;
   $insert->execute([$i['id'],$n,sprintf('%d.%02d',intdiv($amount,100),$amount%100),$reason,$_SESSION['user_id']]);
   $total+=$amount;$units+=$n;
  }
  if(!$units)throw new DomainException('Нет доступных позиций для возврата.');
  $pdo->commit();
  $_SESSION['refund_notice'][$orderId]="Возврат оформлен. Количество — $units шт., сумма — ".money($total/100).'.';
  header('Location: /NEXGEAR/admin/order.php?id='.$orderId, true,303);exit;
 }catch(Throwable $ex){
  if($pdo->inTransaction())$pdo->rollBack();
  if(!($ex instanceof DomainException))error_log($ex->getMessage());
  $error=$ex instanceof DomainException?$ex->getMessage():'Не удалось провести возврат. Изменения не сохранены.';
 }
}
$order=rows('SELECT o.id,o.order_number,o.status,o.paid_at,c.display_name FROM orders o LEFT JOIN customers c ON c.id=o.customer_id WHERE o.id=?',[$orderId])[0]??null;
if(!$order){
 http_response_code(404);pageHead('Заказ не найден');echo '<p>Заказ не найден. <a href="sales.php">Все продажи</a></p>';pageFoot();exit;
}
$items=orderLines($orderId);
$returnHistory=rows('SELECT r.returned_at,r.quantity,r.refund_amount,r.reason,p.name,p.sku FROM returns r JOIN order_items i ON i.id=r.order_item_id JOIN products p ON p.id=i.product_id WHERE i.order_id=? ORDER BY r.returned_at DESC,r.id DESC',[$orderId]);
$gross=$refunded=$remaining=$balance=0;
foreach($items as $i){
 $gross+=cents($i['unit_price'])*(int)$i['quantity'];
 $refunded+=cents($i['refunded_amount']);
 $left=max(0,$i['quantity']-$i['returned_quantity']);
 $remaining+=$left;$balance+=$left*cents($i['unit_price']);
}
$notice=$_SESSION['refund_notice'][$orderId]??'';
unset($_SESSION['refund_notice'][$orderId]);
$status=['paid'=>'Оплачен','new'=>'Новый','cancelled'=>'Отменён'][$order['status']];
if($order['status']==='paid' && $returnHistory)$status=$remaining?'Частичный возврат':'Полный возврат';
$back=$_SESSION['sales_filters']??[];
pageHead('Заказ '.$order['order_number']);
?>
<link rel="stylesheet" href="/NEXGEAR/assets/css/order-details.css?v=3">
<p><a href="sales.php?<?=e(http_build_query($back))?>">← Все продажи</a></p>
<section class="panel order-details">
<span class="eyebrow">УПРАВЛЕНИЕ ПРОДАЖАМИ</span>
<h1>Заказ <?=e($order['order_number'])?></h1>
<p class="muted">Покупатель: <?=e($order['display_name']??'—')?> · Оплачен: <?=e($order['paid_at']??'—')?> · Статус: <?=e($status)?></p>
<?php if($notice){?><p class="notice" role="status"><?=e($notice)?></p><?php }?>
<?php if($error){?><p class="alert" role="alert"><?=e($error)?></p><?php }?>
    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>Артикул</th>
                    <th>Товар</th>
                    <th>Куплено</th>
                    <th>Возвращено</th>
                    <th>Цена без скидки</th>
                    <th>Скидка</th>
                    <th>Цена покупки</th>
                    <th>Итого</th>
                    <th>Действие</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($items as $item): ?>
                    <?php $available = (int) $item['quantity'] - (int) $item['returned_quantity']; ?>
                    <tr>
                        <td><?= e($item['sku']) ?></td>
                        <td><?= e($item['name']) ?></td>
                        <td><?= (int) $item['quantity'] ?></td>
                        <td><?= (int) $item['returned_quantity'] ?></td>
                        <td><?= money($item['base_unit_price']) ?></td>
                        <td><?= e((string) $item['discount_percent']) ?>%</td>
                        <td><?= money($item['unit_price']) ?></td>
                        <td><?= money((float) $item['unit_price'] * (int) $item['quantity']) ?></td>
                        <td>
                            <?php if ($order['status'] === 'paid' && $available > 0): ?>
                                <button
                                    class="btn btn-light return-open"
                                    type="button"
                                    data-item-id="<?= (int) $item['id'] ?>"
                                    data-name="<?= e($item['name']) ?>"
                                    data-available="<?= $available ?>"
                                    data-price="<?= e((string) $item['unit_price']) ?>"
                                >Оформить возврат</button>
                            <?php else: ?>
                                <span class="muted"><?=$available<=0?'Возвращено':'Недоступно'?></span>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>

    <div class="order-summary">
        <p>Стоимость заказа: <strong><?= money($gross/100) ?></strong></p>
        <p>Оформленные возвраты: <strong><?= money($refunded/100) ?></strong></p>
        <p>Итого после возвратов: <strong><?= money(($gross-$refunded)/100) ?></strong></p>
    </div>
<?php if($order['status']==='paid' && $remaining){?>
    <div class="order-actions"><button class="btn btn-light" type="button" id="return-all" data-total="<?=$balance?>" data-count="<?=$remaining?>"><?=$returnHistory?'Вернуть весь остаток':'Вернуть весь заказ'?></button></div>
    <?php }?>
</section>

<section class="panel order-details">
    <h2>История возвратов</h2>
    <?php if (!$returnHistory): ?>
        <p class="muted">Возвратов по этому заказу ещё нет.</p>
    <?php else: ?>
        <div class="table-wrap">
            <table>
                <thead>
                    <tr><th>Дата</th><th>Товар</th><th>Количество</th><th>Причина</th><th>Сумма</th></tr>
                </thead>
                <tbody>
                    <?php foreach ($returnHistory as $entry): ?>
                        <tr>
                            <td><?= e($entry['returned_at']) ?></td>
                            <td><?= e($entry['name']) ?> (<?= e($entry['sku']) ?>)</td>
                            <td><?= (int) $entry['quantity'] ?></td>
                            <td><?= e($reasons[$entry['reason']] ?? 'Другая причина') ?></td>
                            <td><?= money($entry['refund_amount']) ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</section>

<dialog aria-labelledby="return-title" id="return-dialog" class="return-dialog">
    <form method="post" action="/NEXGEAR/admin/order.php?id=<?= (int) $orderId ?>" id="return-form">
        <input type="hidden" name="csrf" value="<?= e(csrfToken()) ?>">
        <input type="hidden" name="order_item_id" id="return-item-id">

        <input type="hidden" name="version" value="<?=versionOf($items)?>">
        <input type="hidden" name="mode" id="return-mode" value="item">
        <h2 id="return-title">Оформить возврат</h2>
        <p class="muted" id="return-item-name"></p>

        <div id="return-single"><label>
            Количество
            <input id="return-quantity" name="quantity" type="number" min="1" step="1" value="1" required>
        </label>
        <p class="muted" id="return-max"></p></div>
        <ul id="return-lines" hidden></ul>

        <label>
            Причина
            <select name="reason" required>
                <option value="defect">Брак или неисправность</option>
                <option value="not_suitable">Не подошёл</option>
                <option value="other">Другая причина</option>
            </select>
        </label>

        <p>Сумма возврата: <strong id="return-preview">0,00 ₽</strong></p>
        <div class="dialog-actions">
            <button type="button" class="btn btn-light" id="return-cancel">Отмена</button>
            <button type="submit" class="btn">Подтвердить возврат</button>
        </div>
    </form>
</dialog>

<script src="/NEXGEAR/assets/js/admin-returns.js?v=3" defer></script>
<?php pageFoot(); ?>

