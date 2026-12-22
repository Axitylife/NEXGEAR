<?php
require __DIR__.'/analytics.php';
$w=reportWindow();
$args=[$w['start'],$w['end']];
$src=' FROM returns r JOIN order_items i ON i.id=r.order_item_id JOIN products p ON p.id=i.product_id JOIN orders o ON o.id=i.order_id WHERE r.returned_at>=? AND r.returned_at<? ';
if(isset($_GET['format'])){
 $data=rows("SELECT r.returned_at,o.order_number,p.sku,p.name,r.quantity,r.refund_amount,CASE r.reason WHEN 'defect' THEN 'Брак / неисправность' WHEN 'not_suitable' THEN 'Не подошёл' ELSE 'Другая причина' END ".$src.' ORDER BY r.returned_at DESC,r.id DESC',$args);
 downloadReport('returns_'.$w['from'].'_'.$w['to'],'Возвраты',['Дата возврата','Номер заказа','Артикул','Товар','Количество','Сумма возврата, ₽','Причина'],$data,[4,5],[5]);
}
[[$now,$old],$points]=timeline($w);
$models='SELECT COUNT(DISTINCT i.product_id) n'.$src;
$reasons=['defect'=>['Брак / неисправность','#60a5fa'],'not_suitable'=>['Не подошёл','#f59e0b'],'other'=>['Другая причина','#a78bfa']];
$counts=array_column(rows('SELECT r.reason,SUM(r.quantity) n'.$src.' GROUP BY r.reason',$args),'n','reason');
$parts=[];$pos=0;
foreach($reasons as $k=>[$label,$color]){
 $n=$counts[$k]??0;if(!$n)continue;
 $start=$pos;$pos+=100*$n/$now['units'];$parts[]="$color $start% $pos%";
}
$products=rows('SELECT p.name,p.sku,SUM(r.quantity) n,COUNT(*) ops,SUM(r.refund_amount) total'.$src.' GROUP BY p.id,p.name,p.sku ORDER BY n DESC,total DESC',$args);
$cohort=rows("SELECT p.name,p.sku,SUM(i.quantity) sold,SUM(COALESCE(r.n,0)) backqty,SUM(COALESCE(r.n,0))/SUM(i.quantity) rate FROM orders o JOIN order_items i ON i.order_id=o.id JOIN products p ON p.id=i.product_id LEFT JOIN (SELECT order_item_id,SUM(quantity) n FROM returns WHERE returned_at<=NOW() GROUP BY order_item_id) r ON r.order_item_id=i.id WHERE o.status='paid' AND o.paid_at>=? AND o.paid_at<? GROUP BY p.id,p.name,p.sku ORDER BY rate DESC,sold DESC",$args);
reportHeader($w,true);
echo '<div class="kpis stats">';
card('Возвращено единиц за период',$now['units'],$old['units'],false);
card('Сумма возвратов за период',$now['refunds'],$old['refunds']);
card('Моделей с возвратами',rows($models,$args)[0]['n'],rows($models,[$w['prev'],$w['start']])[0]['n'],false);
echo '</div>';
?>
<div class="return-panels">
<section class="panel"><h2>Причины возвратов</h2><p class="muted">По количеству возвращённых единиц за выбранный период</p>
<?php if($parts){?><div class="donut" style="background:conic-gradient(<?=implode(',',$parts)?>)"><strong><?=$now['units']?><small>единиц</small></strong></div>
<?php }else echo '<p>В этом периоде возвратов нет.</p>';?>
<table><thead><tr><th>Причина</th><th>Единиц</th><th>Доля</th></tr></thead><tbody>
<?php foreach($reasons as $k=>[$label,$color]){$n=(int)($counts[$k]??0);?>
<tr><td><i style="background:<?=$color?>"></i><?=$label?></td><td><?=$n?></td><td><?=number_format($n*100/max(1,$now['units']),1,',',' ')?>%</td></tr><?php }?></tbody></table>
</section>
<section class="panel"><h2>Возвраты по товарам</h2><p class="muted">По дате возврата, в том числе по более ранним покупкам.</p>
<div class="scroll-table"><table><thead><tr><th>Товар</th><th>Артикул</th><th>Единиц</th><th>Операций</th><th>Сумма</th></tr></thead><tbody>
<?php foreach($products as $r){?><tr><td><?=e($r['name'])?></td><td><?=e($r['sku'])?></td><td><?=$r['n']?></td><td><?=$r['ops']?></td><td><?=money($r['total'])?></td></tr><?php }?></tbody></table>
<?php if(!$products)echo '<p>Нет операций.</p>';?></div></section></div>
<section class="panel"><h2>Доля возвратов по продажам периода</h2>
<p class="muted">Из товаров, оплаченных в выбранные даты, сколько вернули к сегодняшнему дню. Здесь учтены и возвраты после окончания периода. Для недавних покупок доля ещё может вырасти.</p>
<div class="scroll-table"><table><thead><tr><th>Товар</th><th>Артикул</th><th>Продано</th><th>Вернули из этих продаж</th><th>Доля возвратов</th></tr></thead><tbody>
<?php foreach($cohort as $r){$rate=$r['backqty']*100/$r['sold'];?><tr><td><?=e($r['name'])?></td><td><?=e($r['sku'])?></td><td><?=$r['sold']?></td><td><?=$r['backqty']?></td><td><span class="rate" style="--pct:<?=$rate?>%"><?=number_format($rate,1,',',' ')?>%</span></td></tr><?php }?></tbody></table>
<?php if(!$cohort)echo '<p>За этот период продаж нет.</p>';?></div></section>
<?php plot($points,true);pageFoot();?>
