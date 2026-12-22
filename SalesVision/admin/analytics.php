<?php
require_once __DIR__.'/../includes/bootstrap.php';
if(($_SESSION['role']??'')!=='admin' && in_array($_GET['period']??'', ['demo','demo5'],true)){
 $page=basename($_SERVER['SCRIPT_NAME'])==='returns.php'?'returns':'index';
 header('Location: /NEXGEAR/admin/login.php?report='.$page.'&period='.$_GET['period']);
 exit;
}
require_once __DIR__.'/common.php';
require_once __DIR__.'/report.php';
date_default_timezone_set('Europe/Moscow');
function reportWindow():array{
 $today=date('Y-m-d');
 $first=substr(db()->query("SELECT MIN(d) FROM (SELECT MIN(paid_at) d FROM orders WHERE status='paid' UNION ALL SELECT MIN(returned_at) FROM returns) t")->fetchColumn()?:$today,0,10);
 $options=['1d'=>'Сегодня','7d'=>'7 дней','30d'=>'30 дней','1y'=>'1 год','5y'=>'5 лет','all'=>'Всё время','demo'=>'Диплом · 30 дней','demo5'=>'Диплом · 5 лет','custom'=>'Свои даты'];
 $period=$_GET['period']??(isset($_GET['from'])?'custom':'all');
 try{
  if(!is_string($period)||!isset($options[$period]))throw new InvalidArgumentException();
  [$from,$to]=match($period){
   'all'=>[$first,$today],
   'demo'=>['2026-10-11','2026-11-09'],
   'demo5'=>['2021-11-10','2026-11-09'],
   'custom'=>[$_GET['from']??'',$_GET['to']??''],
   default=>[substr(dateBounds($period)[0],0,10),$today]
  };
  [$start,$end]=dateBounds('custom',$from,$to);
  $a=new DateTimeImmutable($start);$b=new DateTimeImmutable($end);
  $days=$a->diff($b)->days;
  if($days>36600||$days<1||$from<'1900-01-01'||$to>'9999-12-30')throw new InvalidArgumentException();
 }catch(Throwable $e){
  http_response_code(400);pageHead('Период');echo '<p>Проверьте даты начала и окончания периода. <a href="?period=all">Сбросить</a></p>';pageFoot();exit;
 }
 $prev=$a->modify("-$days days")->format('Y-m-d');
 return compact('period','options','from','to','days','start','end','prev');
}
function reportHeader($w,$returns){
 extract($w);
 $title=$returns?'Аналитика возвратов':'Обзор продаж';
 pageHead($title);
 $other=($returns?'index':'returns').'.php?'.http_build_query(compact('period','from','to'));
 ?>
 <link rel="stylesheet" href="/NEXGEAR/assets/css/analytics.css?v=1">
 <script src="/NEXGEAR/assets/js/analytics.js?v=1" defer></script>
 <div class="section-heading"><div><span class="eyebrow">АНАЛИТИКА</span><h1><?=$title?></h1>
 <p class="muted"><?=$returns?'Возвраты по дате оформления, независимо от даты покупки.':'Статистика оплаченных заказов и возвратов'?></p></div>
 <div class="report-links"><a class="btn btn-light" href="<?=e($other)?>"><?=$returns?'Обзор продаж':'Возвраты'?></a>
 <?php if(!$returns){?><a class="btn btn-light" href="products.php">Управление товарами</a><?php }?></div></div>
 <form class="toolbar report-controls">
 <label>Период<select id="period" name="period"><?php foreach($options as $key=>$name){?><option value="<?=$key?>" <?=$period===$key?'selected':''?>><?=$name?></option><?php }?></select></label>
 <div id="custom-dates" <?=$period==='custom'?'':'hidden'?>>
 <label>С<input type="date" name="from" value="<?=$from?>" required></label>
 <label>По<input type="date" name="to" value="<?=$to?>" required></label></div>
 <button class="btn">Показать</button><?php buttons()?></form>
 <p class="muted dates">Период <b><?=shortDate($from)?> — <?=shortDate($to)?></b> <span>·</span> Сравнение с предыдущим периодом <b><?=shortDate($prev)?> — <?=shortDate($from.' -1 day')?></b></p>
 <?php
}
function shortDate($s){return date('d.m.Y',strtotime($s));}
function card($label,$now,$old,$cash=true){
 $fmt=fn($v)=>$cash?money($v):number_format($v,0,',',' ');
 $diff=round($now-$old,2);$class=$diff>0?'up':($diff<0?'down':'same');
 $delta=$old!=0?($diff>0?'+':'').number_format(100*$diff/abs($old),1,',',' ').'%':($now==0?'Без изменений':'Нет базы сравнения');
 echo '<section class="panel"><div>'.$label.'</div><h2>'.$fmt($now).'</h2><div class="'.$class.'">'.$delta.'</div><small>Ранее '. $fmt($old).'</small></section>';
}
// Sales and refunds are aggregated independently, so multiple returns never multiply sales.
function timeline($w){
 extract($w);
 $hour=$days===1;
 $fmt=$hour?'%Y-%m-%d %H:00':'%Y-%m-%d';
 $sales=rows("SELECT DATE_FORMAT(o.paid_at,'$fmt') stamp,COUNT(DISTINCT o.id) orders,SUM(i.quantity*i.unit_price) gross,SUM(i.quantity*i.unit_cost) cost FROM orders o JOIN order_items i ON i.order_id=o.id WHERE o.status='paid' AND o.paid_at>=? AND o.paid_at<? GROUP BY stamp",[$prev,$end]);
 $returns=rows("SELECT DATE_FORMAT(returned_at,'$fmt') stamp,SUM(quantity) units,SUM(refund_amount) refunds FROM returns WHERE returned_at>=? AND returned_at<? GROUP BY stamp",[$prev,$end]);
 $sales=array_column($sales,null,'stamp');$returns=array_column($returns,null,'stamp');
 $blank=['gross'=>0,'orders'=>0,'cost'=>0,'refunds'=>0,'units'=>0];
 $totals=[$blank,$blank];$points=[];
 $origin=new DateTimeImmutable($start);$old=new DateTimeImmutable($prev);
 $step=$hour?'hour':'day';
 for($i=0;$i<($hour?24:$days);$i++){
  $date=$origin->modify("+$i $step");$prior=$old->modify("+$i $step");
  $key=$date->format($hour?'H:00':($days<=62?'Y-m-d':($days<=2200?'Y-m':'Y')));
  if(!isset($points[$key]))$points[$key]=['label'=>(string)$key,'values'=>[$blank,$blank]];
  foreach([$date,$prior] as $idx=>$d){
   $stamp=$d->format($hour?'Y-m-d H:00':'Y-m-d');
   $points[$key]['bounds'][$idx][0]??=$stamp;
   $points[$key]['bounds'][$idx][1]=$stamp;
   foreach($blank as $field=>$zero){
    $v=$sales[$stamp][$field]??$returns[$stamp][$field]??0;
    $points[$key]['values'][$idx][$field]+=$v;$totals[$idx][$field]+=$v;
   }
  }
 }
 return [$totals,array_values($points)];
}
function plot($points,$returns=false){
 $choices=$returns?['refunds'=>'Сумма возвратов','units'=>'Единицы']:['gross'=>'Продажи','net'=>'Чистая выручка','orders'=>'Заказы','profit'=>'Валовая прибыль'];
 ?>
 <section class="panel trend">
 <div class="section-heading"><h2><?=$returns?'Динамика возвратов':'Динамика продаж'?></h2>
 <div class="plot-options"><select id="measure" aria-label="Показатель"><?php foreach($choices as $k=>$label)echo "<option value='$k'>$label</option>";?></select>
 <label><input id="compare" type="checkbox" checked> Предыдущий период</label></div></div>
 <p class="muted">Синяя линия показывает выбранный период. <span id="previous-note">Пунктир показывает те же дни от начала предыдущего периода.</span></p>
 <div class="plot-box"><svg id="trend" role="img" aria-label="Сравнение динамики по периодам"></svg><output id="hint" hidden></output></div>
 <script type="application/json" id="series"><?=json_encode($points,JSON_HEX_TAG)?></script>
 <details><summary>Показать значения по периодам</summary><div class="scroll-table"><table><thead><tr><th>Период</th><th>Значение</th><th>Ранее</th><th>Значение</th><th>Изменение</th></tr></thead><tbody id="point-rows"></tbody></table></div></details>
 </section><?php
}
