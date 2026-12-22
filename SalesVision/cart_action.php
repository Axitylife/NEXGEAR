<?php
declare(strict_types=1);
require __DIR__.'/includes/store.php';
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {http_response_code(405);exit('Метод не поддерживается');}
verifyCsrf();
$action=(string)($_POST['action']??'');
$id=filter_var($_POST['product_id']??null,FILTER_VALIDATE_INT);
$qty=filter_var($_POST['quantity']??1,FILTER_VALIDATE_INT);
if (!$id || $id<1 || !in_array($action,['add','update','remove'],true)) {http_response_code(422);exit('Неверный товар или действие');}
if ($action==='remove') unset($_SESSION['cart'][$id]);
else {
    $product=storeProduct((int)$id);
    if (!$product || !(int)$product['is_active']) {http_response_code(422);exit('Товар недоступен');}
    if ($qty===false || $qty<0 || $qty>99) {http_response_code(422);exit('Количество должно быть от 0 до 99');}
    if ($action==='add') $qty=min(99,(int)($_SESSION['cart'][$id]??0)+max(1,(int)$qty));
    if ($qty===0) unset($_SESSION['cart'][$id]);else $_SESSION['cart'][$id]=(int)$qty;
}
// AJAX addition returns JSON; ordinary forms keep their non-JavaScript fallback.
if ($action === 'add' && strpos((string)($_SERVER['HTTP_ACCEPT'] ?? ''), 'application/json') !== false) {
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store');
    echo json_encode([
        'ok' => true,
        'cart_count' => cartCount(),
        'quantity' => (int)($_SESSION['cart'][$id] ?? 0),
        'message' => 'Товар добавлен в корзину'
    ], JSON_UNESCAPED_UNICODE);
    exit;
}
// If JavaScript is disabled, return the visitor to the product or catalogue page.
if ($action === 'add') {
    $back = (string)($_SERVER['HTTP_REFERER'] ?? '');
    $path = parse_url($back, PHP_URL_PATH);
    $safe = in_array($path, ['/NEXGEAR/index.php','/NEXGEAR/product.php','/NEXGEAR/'], true);
    $url = $safe ? $back : '/NEXGEAR/index.php';
    header('Location: '.$url, true, 303);exit;
}
header('Location: /NEXGEAR/cart.php',true,303);exit;