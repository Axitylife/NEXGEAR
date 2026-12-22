<?php
require __DIR__.'/analytics.php';
$w=reportWindow();
[[$now,$old],$points]=timeline($w);
if(isset($_GET['format'])){
 $data=[];
 foreach($points as $p){
  $row=[];
  foreach($p['values'] as $i=>$v){
   [$first,$last]=$p['bounds'][$i];
   array_push($row,$first=== $last?$first:$first.' — '.$last,$v['orders'],$v['gross'],$v['refunds'],round($v['gross']-$v['refunds'],2),round($v['gross']/max(1,$v['orders']),2),$v['cost'],round($v['gross']-$v['cost'],2));
  }
  $data[]=$row;
 }
 $head=['Период','Заказы','Продажи, ₽','Возвраты, ₽','Чистая выручка, ₽','Средний чек, ₽','Себестоимость, ₽','Валовая прибыль, ₽'];
 downloadReport('report_'.$w['from'].'_'.$w['to'],'Продажи',[...$head,...array_map(fn($h)=>'Ранее · '.$h,$head)],$data,[1,2,3,4,5,6,7,9,10,11,12,13,14,15],[2,3,4,5,6,7,10,11,12,13,14,15]);
}
reportHeader($w,false);
echo '<div class="kpis stats">';
card('Продажи до возвратов',$now['gross'],$old['gross']);
card('Возвраты за период',$now['refunds'],$old['refunds']);
card('Чистая выручка',$now['gross']-$now['refunds'],$old['gross']-$old['refunds']);
card('Оплачено заказов',$now['orders'],$old['orders'],false);
card('Средний чек до возвратов',$now['gross']/max(1,$now['orders']),$old['gross']/max(1,$old['orders']));
card('Валовая прибыль до возвратов',$now['gross']-$now['cost'],$old['gross']-$old['cost']);
echo '</div>';
plot($points);
?>
<section class="panel"><h2>Лидеры продаж по выручке</h2><p class="muted">По дате оплаты, до вычета возвратов.</p>
<table><tr><th>Товар</th><th>Заказы</th><th>Выручка</th><th>Валовая прибыль</th></tr>
<?php $leaders=rows("SELECT p.name,COUNT(DISTINCT o.id) n,SUM(i.quantity*i.unit_price) gross,SUM(i.quantity*(i.unit_price-i.unit_cost)) profit FROM orders o JOIN order_items i ON i.order_id=o.id JOIN products p ON p.id=i.product_id WHERE o.status='paid' AND o.paid_at>=? AND o.paid_at<? GROUP BY p.id,p.name ORDER BY gross DESC LIMIT 10",[$w['start'],$w['end']]);
foreach($leaders as $r){?><tr><td><?=e($r['name'])?></td><td><?=$r['n']?></td><td><?=money($r['gross'])?></td><td><?=money($r['profit'])?></td></tr><?php }?></table><?php if(!$leaders)echo '<p class="muted">За этот период продаж нет.</p>';?></section>
<?php pageFoot();?>
