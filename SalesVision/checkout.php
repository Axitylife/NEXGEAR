<?php
declare(strict_types=1);
require __DIR__.'/includes/store.php';require __DIR__.'/includes/layout.php';require_once __DIR__.'/includes/auth.php';
$error='';$success=null;
$checkoutUser = (($_SESSION['role'] ?? '') === 'customer') ? currentUser() : null;
$defaultName = $checkoutUser ? (string) ($checkoutUser['display_name'] ?: $checkoutUser['username']) : '';
$defaultEmail = $checkoutUser ? (string) ($checkoutUser['email'] ?? '') : '';
if ($_SERVER['REQUEST_METHOD']==='POST') {
 verifyCsrf();
 $name=trim((string)($_POST['customer_name']??$defaultName));
 $email=trim((string)($_POST['customer_email']??$defaultEmail));
 if ($name==='' || mb_strlen($name)>160 || ($email!=='' && (!filter_var($email,FILTER_VALIDATE_EMAIL) || strlen($email)>180))) $error='Проверьте имя и адрес электронной почты.';
 else {
  $pdo=db();
  try {
   $pdo->beginTransaction();
   $items=[];
   foreach(cartItems() as $id=>$qty) {
    $qty=(int)$qty;
    if ($qty<1 || $qty>99) throw new DomainException('Неверное количество товара.');
    // Lock the product while taking a final price snapshot. We do not track inventory.
    $lock=$pdo->prepare('SELECT id,is_active FROM products WHERE id=? FOR UPDATE');$lock->execute([(int)$id]);$record=$lock->fetch();
    if (!$record || !(int)$record['is_active']) throw new DomainException('Один из товаров больше недоступен.');
    $p=storeProduct((int)$id);
    if (!$p) throw new DomainException('Товар не найден.');
    $p['quantity']=$qty;$items[]=$p;
   }
   if (!$items) throw new DomainException('Корзина пуста.');
   $customerUserId = (($_SESSION['role'] ?? '') === 'customer') ? (int) $_SESSION['user_id'] : null;
   $stmt=$pdo->prepare('INSERT INTO customers(display_name,email,user_id) VALUES (?,?,?)');
   $stmt->execute([$name,$email?:null,$customerUserId]);$customerId=$pdo->lastInsertId();
   $number='SV-'.date('Ymd').'-'.strtoupper(bin2hex(random_bytes(4)));
   // Diploma demo: orders are marked as paid to generate analytics; no payment gateway exists.
   $stmt=$pdo->prepare("INSERT INTO orders(customer_id,order_number,status,paid_at) VALUES (?,?,'paid',NOW())");$stmt->execute([$customerId,$number]);$orderId=$pdo->lastInsertId();
   $stmt=$pdo->prepare('INSERT INTO order_items(order_id,product_id,quantity,base_unit_price,discount_percent,unit_price,unit_cost) VALUES (?,?,?,?,?,?,?)');
   foreach($items as $p) $stmt->execute([$orderId,$p['id'],$p['quantity'],$p['current_price'],$p['discount_percent']??0,$p['selling_price'],$p['current_cost']]);
   $pdo->commit();$_SESSION['cart']=[];$success=$number;
  } catch(Throwable $ex) {
   if ($pdo->inTransaction())$pdo->rollBack();
   $error=$ex instanceof DomainException?$ex->getMessage():'Ошибка оформления. Попробуйте снова.';
  }
 }
}
$cart=cartDetailed();pageHead('Оформление заказа');
?>
<link rel="stylesheet" href="/NEXGEAR/assets/css/store.css">
<section class="panel checkout-panel"><span class="eyebrow">ДЕМОНСТРАЦИОННЫЙ МАГАЗИН</span>
    <h1>Оформление заказа</h1>
    <?php if($success): ?><p class="notice">Заказ <?= e($success) ?> сохранён и отмечен оплаченным в учебном режиме.
        Реальных платежей сайт не принимает.</p><?php if($customerUserId){?><a class="btn" href="/NEXGEAR/account.php?order=<?=(int)$orderId?>">Открыть заказ</a> <?php }?><a class="btn" href="/NEXGEAR/index.php">Вернуться к товарам</a>
    <?php elseif(!$cart['items']): ?><p>Корзина пуста.</p><a href="/NEXGEAR/index.php">Каталог</a>
    <?php else: ?>
    <?php if($error): ?><p class="alert"><?= e($error) ?></p><?php endif; ?>
    <p class="notice">Учебный режим: нажатие «Подтвердить заказ» сразу создаёт оплаченную продажу для аналитики. Оплаты
        и доставки нет.</p>
    <form class="form" method="post"><input type="hidden" name="csrf" value="<?= e(csrfToken()) ?>"><label>Имя
            покупателя<input name="customer_name" maxlength="160" required
                value="<?= e((string)($_POST['customer_name']??$defaultName)) ?>"></label><label>E-mail
            (необязательно)<input type="email" name="customer_email" maxlength="180"
                value="<?= e((string)($_POST['customer_email']??$defaultEmail)) ?>"></label>
        <p class="summary-line"><span>Товары без скидок</span><strong><?= money($cart['base_total']) ?></strong></p>
        <p class="summary-line"><span>Скидка</span><strong>−<?= money($cart['discount']) ?></strong></p>
        <p class="summary-line summary-total"><span>Итого</span><strong><?= money($cart['total']) ?></strong></p><button
            class="btn" type="submit">Подтвердить заказ</button>
    </form><?php endif; ?>
</section>
<?php pageFoot(); ?>