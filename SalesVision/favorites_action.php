<?php

declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';

$user = requireCustomer();
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit;
}

verifyCsrf();
$productId = filter_var($_POST['product_id'] ?? null, FILTER_VALIDATE_INT);
if (!$productId || $productId < 1) {
    http_response_code(422);
    exit('Неизвестный товар.');
}

$intent=$_POST['intent']??'toggle';
if(!in_array($intent,['add','remove','toggle'],true)){http_response_code(422);exit;}
$args=[$user['id'],$productId];
if($intent==='toggle'){
 $check=db()->prepare('SELECT 1 FROM favorites WHERE user_id=? AND product_id=?');
 $check->execute($args);
 $intent=$check->fetchColumn()?'remove':'add';
}
if($intent==='remove'){
 db()->prepare('DELETE FROM favorites WHERE user_id=? AND product_id=?')->execute($args);
}else{
 $exists=db()->prepare('SELECT id FROM products WHERE id=? AND is_active=1');
 $exists->execute([$productId]);
 if(!$exists->fetchColumn()){http_response_code(404);exit('Товар недоступен.');}
 db()->prepare('INSERT INTO favorites(user_id,product_id) VALUES(?,?) ON DUPLICATE KEY UPDATE product_id=VALUES(product_id)')->execute($args);
}
if(str_contains($_SERVER['HTTP_ACCEPT']??'','application/json')){
 header('Content-Type: application/json; charset=utf-8');
 echo json_encode(['ok'=>true,'favorite'=>$intent==='add']);exit;
}
$back=parse_url($_SERVER['HTTP_REFERER']??'');
$path=$back['path']??'';
if(!in_array($path,['/NEXGEAR/','/NEXGEAR/index.php','/NEXGEAR/product.php','/NEXGEAR/account.php'],true))$path='/NEXGEAR/account.php';
else if(isset($back['query']))$path.='?'.$back['query'];
header('Location: '.$path,true,303);
