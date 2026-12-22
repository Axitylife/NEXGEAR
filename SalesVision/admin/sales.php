<?php
require_once __DIR__.'/../includes/bootstrap.php';
if(($_SESSION['role']??'')!=='admin'){header('Location: /NEXGEAR/admin/login.php?report=sales');exit;}
require __DIR__.'/common.php';
require_once __DIR__.'/report.php';
$page=max(1,min(1000000,(int)($_GET['page']??1)));
$q=trim((string)($_GET['q']??''));
$labels=['all'=>'Все заказы','paid'=>'Без возвратов','partial'=>'Частичный возврат','full'=>'Полный возврат','new'=>'Новый','cancelled'=>'Отменён'];
$state=$_GET['state']??'all';
if(!isset($labels[$state]))$state='all';
$from=$_GET['from']??'';$to=$_GET['to']??'';
try{[$a,$b]=dateBounds('custom',$from?:'1900-01-01',$to?:'9999-12-30');}
catch(Throwable $e){pageHead('Продажи');echo '<p>Проверьте даты. <a href="sales.php">Сбросить фильтры</a></p>';pageFoot();exit;}
$where=['1=1'];$args=[];
if($q!==''){
 $where[]='(o.order_number LIKE ? OR c.display_name LIKE ? OR EXISTS(SELECT 1 FROM order_items oi JOIN products p ON p.id=oi.product_id WHERE oi.order_id=o.id AND (p.name LIKE ? OR p.sku LIKE ?)))';
 $args=array_fill(0,4,"%$q%");
}
if($from){$where[]='o.paid_at>=?';$args[]=$a;}
if($to){$where[]='o.paid_at<?';$args[]=$b;}
$sql="SELECT o.id,o.order_number,o.paid_at,c.display_name,SUM(i.quantity*i.unit_price) total,SUM(COALESCE(r.refund,0)) refund,
 CASE WHEN o.status<>'paid' THEN o.status WHEN SUM(COALESCE(r.qty,0))=0 THEN 'paid'
 WHEN SUM(COALESCE(r.qty,0))>=SUM(i.quantity) THEN 'full' ELSE 'partial' END return_state
 FROM orders o LEFT JOIN customers c ON c.id=o.customer_id JOIN order_items i ON i.order_id=o.id
 LEFT JOIN (SELECT order_item_id,SUM(quantity) qty,SUM(refund_amount) refund FROM returns GROUP BY order_item_id) r ON r.order_item_id=i.id
 WHERE ".implode(' AND ',$where)." GROUP BY o.id,o.order_number,o.status,o.paid_at,c.display_name";
if($state!=='all'){$sql.=' HAVING return_state=?';$args[]=$state;}
$query=$sql.' ORDER BY o.paid_at DESC,o.id DESC';
$labels['paid']='Оплачен';
if(isset($_GET['format'])){
 $data=rows($query,$args);
 foreach($data as &$r){$r['return_state']=$labels[$r['return_state']];$r['balance']=round($r['total']-$r['refund'],2);}
 unset($r);
 downloadReport('orders_'.date('Y-m-d'),'Заказы',['ID','Номер заказа','Оплата','Покупатель','Сумма, ₽','Возвраты, ₽','Статус','После возвратов, ₽'],$data,[0,4,5,7],[4,5,7]);
}
$total=(int)rows("SELECT COUNT(*) n FROM ($sql) matched",$args)[0]['n'];
$pages=max(1,(int)ceil($total/50));$page=min($page,$pages);
$list=rows($query.' LIMIT 50 OFFSET '.(($page-1)*50),$args);
$_SESSION['sales_filters']=$filters=compact('q','from','to','state','page');
pageHead('Продажи');?>
<link rel="stylesheet" href="/NEXGEAR/assets/css/order-details.css?v=3">
<div class="section-heading"><div><span class="eyebrow">УПРАВЛЕНИЕ ПРОДАЖАМИ</span><h1>Продажи</h1></div><a class="btn btn-light" href="returns.php">Аналитика возвратов</a></div>
<form class="toolbar sales-search">
<label>Поиск<input type="search" name="q" value="<?=e($q)?>" placeholder="Заказ, покупатель, товар или артикул"></label>
<label>Статус<select name="state"><?php foreach($labels as $key=>$name){?><option value="<?=$key?>" <?=$key===$state?'selected':''?>><?=$key==='paid'?'Без возвратов':$name?></option><?php }?></select></label>
<label>Оплата с<input type="date" name="from" value="<?=e($from)?>"></label>
<label>По<input type="date" name="to" value="<?=e($to)?>"></label>
<button class="btn">Найти</button><a href="sales.php">Сбросить</a>
<div class="sales-export"><?php buttons();?></div></form>
<section class="panel order-details"><h2>Заказы · <?=number_format($total,0,',',' ')?></h2>
<p class="muted">Откройте заказ, чтобы проверить состав покупки и оформить возврат.</p>
<div class="table-wrap"><table><thead><tr><th>Номер заказа</th><th>Дата оплаты</th><th>Покупатель</th><th>Сумма</th><th>Возвраты</th><th>Итого</th><th>Статус</th><th></th></tr></thead><tbody>
<?php foreach($list as $r){$link='order.php?id='.(int)$r['id'];?>
<tr><td><a href="<?=$link?>"><?=e($r['order_number'])?></a></td><td><?=e($r['paid_at']??'—')?></td><td><?=e($r['display_name']??'—')?></td><td><?=money($r['total'])?></td><td><?=money($r['refund'])?></td><td><?=money($r['total']-$r['refund'])?></td><td><span class="order-state <?=e($r['return_state'])?>"><?=$labels[$r['return_state']]?></span></td><td><a class="btn btn-light" href="<?=$link?>">Открыть</a></td></tr>
<?php }?></tbody></table></div>
<?php if(!$list)echo '<p>Заказов по этим условиям нет.</p>';?>
<div class="pages"><?php foreach(array_unique([1,$page-1,$page,$page+1,$pages]) as $n){if($n<1||$n>$pages)continue;$filters['page']=$n;?><a class="btn <?=$n===$page?'':'btn-light'?>" href="?<?=e(http_build_query($filters))?>"><?=$n?></a><?php }?></div></section>
<?php pageFoot();?>
