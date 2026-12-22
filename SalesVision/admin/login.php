<?php
require __DIR__.'/../includes/auth.php';
require __DIR__.'/../includes/layout.php';
$error='';
if($_SERVER['REQUEST_METHOD']==='POST'){
 verifyCsrf();
 $q=db()->prepare("SELECT * FROM users WHERE username=? AND role='admin'");
 $q->execute([trim($_POST['identity']??'')]);$u=$q->fetch();
 if($u && password_verify($_POST['password']??'',$u['password_hash'])){
 logUserIn($u);
 if(($_GET['report']??'')==='sales'){header('Location: /NEXGEAR/admin/sales.php');exit;}
 if(($_GET['report']??'')==='order'&&($oid=filter_input(INPUT_GET,'id',FILTER_VALIDATE_INT))>0){header('Location: /NEXGEAR/admin/order.php?id='.$oid);exit;}
 $page=($_GET['report']??'')==='returns'?'returns':'index';
 $period=in_array($_GET['period']??'', ['demo','demo5'],true)?'?period='.$_GET['period']:'';
 header('Location: /NEXGEAR/admin/'.$page.'.php'.$period);exit;}
 $error='Неверный логин или пароль';
}
pageHead('Администрирование');?>
<section class="form-shell"><span class="eyebrow">NEXGEAR</span><h1>Вход администратора</h1>
<p><?=e($error)?></p><form method="post" class="form"><input type="hidden" name="csrf" value="<?=csrfToken()?>">
<label>Логин<input name="identity" required></label><label>Пароль<input type="password" name="password" required></label><button class="btn">Войти</button></form></section>
<?php pageFoot(); ?>
