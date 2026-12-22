<?php
require __DIR__.'/common.php';
function ensure($ok,$msg){if(!$ok)throw new DomainException($msg);}
function uploadPicture($file,&$saved){
 if(!$file||$file['error']===UPLOAD_ERR_NO_FILE)return null;
 ensure($file['error']===UPLOAD_ERR_OK && $file['size']<=4194304,'Каждое фото должно быть не больше 4 МБ.');
 $info=@getimagesize($file['tmp_name']);
 $type=(new finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']);
 $ext=['image/jpeg'=>'jpg','image/png'=>'png','image/webp'=>'webp'][$type]??null;
 ensure($ext && $info && $type===$info['mime'] && $info[0]*$info[1]<=40000000,'Выберите JPG, PNG или WebP до 40 мегапикселей.');
 $path='assets/images/products/'.bin2hex(random_bytes(16)).'.'.$ext;
 $target=dirname(__DIR__).'/'.$path;
 ensure(move_uploaded_file($file['tmp_name'],$target),'Не удалось сохранить фото. Проверьте права на папку изображений.');
 $saved[]=$target;return $path;
}
$error='';$post=$_SERVER['REQUEST_METHOD']==='POST';
$id=max(0,(int)($post?($_POST['id']??0):($_GET['id']??0)));
$open=$post||isset($_GET['new'])||$id;
if($post){
 verifyCsrf();$saved=[];$uid=$_SESSION['user_id'];$original=$id;
 try{
 db()->beginTransaction();
 $old=$id?(rows('SELECT * FROM products WHERE id=? FOR UPDATE',[$id])[0]??null):null;
 ensure(!$id||$old,'Товар не найден.');
 if(isset($_POST['discount'])){
 $d=(float)$_POST['discount'];$start=$_POST['start'];$end=$_POST['end'];
 ensure($id && $d>0 && $d<100 && strtotime($start) && strtotime($end)>strtotime($start),'Проверьте процент и срок скидки.');
 ensure(!rows('SELECT id FROM product_discounts WHERE product_id=? AND starts_at<? AND ends_at>?',[$id,$end,$start]),'На этот период уже назначена скидка.');
 rows('INSERT INTO product_discounts(product_id,discount_percent,starts_at,ends_at,created_by) VALUES(?,?,?,?,?)',[$id,$d,$start,$end,$uid]);
 }else{
 foreach(['price','cost'] as $field)ensure(preg_match('/^\d{1,10}([.]\d{1,2})?$/D',$_POST[$field]??''),'Введите цену и себестоимость с точностью до копеек.');
 $name=trim($_POST['name']??'');$sku=$old['sku']??trim($_POST['sku']??'');
 ensure($name!=='' && mb_strlen($name)<=200 && $sku!=='' && mb_strlen($sku)<=64,'Проверьте название и артикул.');
 ensure($id||!rows('SELECT id FROM products WHERE sku=?',[$sku]),'Артикул уже занят. Выберите другой.');
 $cat=(int)($_POST['category']??0);$new=trim($_POST['new_category']??'');
 if($new!==''){
 ensure(mb_strlen($new)<=120,'Название категории слишком длинное.');
 $cat=rows('SELECT id FROM categories WHERE name=?',[$new])[0]['id']??0;
 if(!$cat){rows('INSERT INTO categories(name,slug) VALUES(?,?)',[$new,'ng-'.bin2hex(random_bytes(8))]);$cat=db()->lastInsertId();}
 }
 ensure(rows('SELECT id FROM categories WHERE id=?',[$cat]),'Выберите категорию или создайте новую.');
 $photo=uploadPicture($_FILES['photo']??null,$saved);
 $values=[$name,trim($_POST['description']??''),$cat,$_POST['price'],$_POST['cost'],(int)isset($_POST['active']),$photo??$old['image_path']??null];
 if($id){
 rows('UPDATE products SET name=?,description=?,category_id=?,current_price=?,current_cost=?,is_active=?,image_path=? WHERE id=?',[...$values,$id]);
 if($photo && $old['image_path'])rows('DELETE FROM product_images WHERE product_id=? AND image_path=?',[$id,$old['image_path']]);
 }else{
 rows('INSERT INTO products(name,description,category_id,current_price,current_cost,is_active,image_path,sku) VALUES(?,?,?,?,?,?,?,?)',[...$values,$sku]);
 $id=(int)db()->lastInsertId();
 }
 if(!$old||$old['current_price']!=$_POST['price']){
 rows('INSERT INTO product_price_history(product_id,base_price,valid_from,changed_by) VALUES(?,?,NOW(),?) ON DUPLICATE KEY UPDATE base_price=VALUES(base_price),changed_by=VALUES(changed_by)',[$id,$_POST['price'],$uid]);
 }
 foreach($_POST['remove']??[] as $img)rows('DELETE FROM product_images WHERE product_id=? AND id=?',[$id,(int)$img]);
 $g=$_FILES['gallery']??[];ensure(count($g['error']??[])<=6,'Выберите до шести дополнительных фото за раз.');
 $sort=rows('SELECT COALESCE(MAX(sort_order),0) n FROM product_images WHERE product_id=?',[$id])[0]['n'];
 foreach($g['error']??[] as $i=>$code){
 $path=uploadPicture(['error'=>$code,'tmp_name'=>$g['tmp_name'][$i],'size'=>$g['size'][$i]],$saved);
 if($path)rows('INSERT INTO product_images(product_id,image_path,sort_order) VALUES(?,?,?)',[$id,$path,++$sort]);
 }
 if(isset($_POST['spec_name'])){
 $specs=[];
 foreach($_POST['spec_name'] as $i=>$k){
 $k=trim($k);$v=trim($_POST['spec_value'][$i]??'');
 if($k===''&&$v==='')continue;
 ensure($k!==''&&$v!==''&&mb_strlen($k)<=100&&mb_strlen($v)<=255,'Заполните обе колонки характеристики.');
 $specs[]=[$k,$v];
 }
 $prior=rows('SELECT spec_name,spec_value FROM product_specs WHERE product_id=? ORDER BY sort_order,id',[$id]);
 if(array_map('array_values',$prior)!==$specs){
 rows('DELETE FROM product_specs WHERE product_id=?',[$id]);
 foreach($specs as $i=>[$k,$v])rows('INSERT INTO product_specs(product_id,spec_name,spec_value,sort_order) VALUES(?,?,?,?)',[$id,$k,$v,$i]);
 }
 }
 }
 db()->commit();header('Location: products.php?ok='.$id, true,303);exit;
 }catch(Throwable $ex){
 if(db()->inTransaction())db()->rollBack();
 foreach($saved as $file)if(is_file($file))unlink($file);
 $id=$original;$error=$ex instanceof DomainException?$ex->getMessage():'Ошибка сохранения. Проверьте поля и выберите файлы заново.';
 if(!($ex instanceof DomainException))error_log($ex->getMessage());
 }
}
pageHead('Управление товарами');
?>
<link rel="stylesheet" href="/NEXGEAR/assets/css/editor.css">
<div class="section-heading"><div><span class="eyebrow">ПАНЕЛЬ АДМИНИСТРАТОРА / КАТАЛОГ</span><h1>Управление товарами</h1>
<p class="muted">Создание товаров и управление их ценами, скидками и изображениями.</p></div><a class="btn" href="?new=1">+ Добавить товар</a></div>
<?php if(isset($_GET['ok']))echo '<p class="notice">Изменения сохранены. <a href="?id='.(int)$_GET['ok'].'">Открыть товар</a></p>';?>
<div class="panel"><div class="section-heading"><h2>Все товары</h2><input placeholder="Название или артикул" type="search" oninput="for(const row of document.querySelectorAll('tbody tr'))row.hidden=!row.textContent.toLowerCase().includes(this.value.toLowerCase())"></div>
<p class="muted">Нажмите на название товара, чтобы изменить его данные.</p><div class="scroll-table"><table><thead><tr><th>Артикул</th><th>Название</th><th>Категория</th><th>Базовая цена</th><th>Себестоимость</th><th></th></tr></thead><tbody>
<?php foreach(rows('SELECT p.*,c.name category FROM products p JOIN categories c ON c.id=p.category_id ORDER BY p.id DESC') as $item){?><tr><td><?=e($item['sku'])?></td><td><a href="?id=<?=$item['id']?>"><?=e($item['name'])?></a><?=$item['is_active']?'':' (скрыт)'?></td><td><?=e($item['category'])?></td><td><?=money($item['current_price'])?></td><td><?=money($item['current_cost'])?></td><td><a class="btn btn-light" href="?id=<?=$item['id']?>">Изменить</a></td></tr><?php } ?></tbody></table></div></div>
<?php if($open){
$p=$id?(rows('SELECT * FROM products WHERE id=?',[$id])[0]??null):[];
if($p===null){echo '<p class="alert">Товар не найден</p>';pageFoot();exit;}
$input=isset($_POST['name'])?$_POST:[];
$hidden='<input type="hidden" name="csrf" value="'.csrfToken().'"><input type="hidden" name="id" value="'.$id.'">';
?>
<dialog id="editor" aria-labelledby="editor-title">
<header><h2 id="editor-title"><?=$id?'Изменение товара':'Новый товар'?></h2><a href="products.php" aria-label="Закрыть">×</a></header>
<?php if($error)echo '<p class="alert" role="alert">'.e($error).'</p>';?>
<form class="form" method="post" enctype="multipart/form-data"><?=$hidden?>
<label>Название<input name="name" required maxlength="200" placeholder="Logitech G102" value="<?=e($input['name']??$p['name']??'')?>"></label>
<label>Артикул<?=$id?' (нельзя изменить)':''?><input name="sku" required maxlength="64" placeholder="MOUSE-001" <?=$id?'readonly':''?> value="<?=e($p['sku']??$input['sku']??'')?>"></label>
<small><?=$id?'Для новой версии создайте отдельный товар с другим артикулом.':'После создания изменить артикул нельзя.'?></small>
<label for="category">Категория</label><div class="category-choice"><select id="category" name="category"><option value="">Выберите категорию</option>
<?php foreach(rows('SELECT * FROM categories ORDER BY name') as $c){?><option value="<?=$c['id']?>" <?=($input['category']??$p['category_id']??0)==$c['id']?'selected':''?>><?=e($c['name'])?></option><?php } ?></select><button type="button" aria-label="Новая категория" id="add-category">+</button></div>
<input id="new-category" name="new_category" value="<?=e($input['new_category']??'')?>" maxlength="120" placeholder="Название новой категории" <?=empty($input['new_category'])?'hidden':''?>>
<div class="pair"><label>Базовая цена, ₽<input type="number" step=".01" min="0" name="price" required value="<?=e($input['price']??$p['current_price']??'')?>"></label>
<label>Себестоимость, ₽<input type="number" step=".01" min="0" name="cost" required value="<?=e($input['cost']??$p['current_cost']??'')?>"></label></div>
<label>Описание<textarea rows="4" name="description" placeholder="Описание аксессуара"><?=e($input['description']??$p['description']??'')?></textarea></label>
<img id="preview" alt="Основное фото" <?=empty($p['image_path'])?'hidden':'src="/NEXGEAR/'.e($p['image_path']).'"'?>>
<label><?=$id?'Заменить фотографию':'Фото товара'?><input id="photo" type="file" name="photo" accept="image/png,image/jpeg,image/webp"></label>
<small>JPG, PNG или WebP до 4 МБ. <?=$id?'Оставьте поле пустым, чтобы сохранить текущее фото.':''?></small>
<div class="thumbs"><?php foreach(rows('SELECT * FROM product_images WHERE product_id=? ORDER BY sort_order,id',[$id]) as $img){if($img['image_path']===($p['image_path']??null))continue;?>
<label><img src="/NEXGEAR/<?=e($img['image_path'])?>" alt="Фото галереи"><span><input type="checkbox" name="remove[]" value="<?=$img['id']?>"> Убрать</span></label><?php }?></div>
<label>Галерея товара<input type="file" name="gallery[]" multiple accept="image/png,image/jpeg,image/webp"></label><small>До 6 дополнительных фотографий за раз, каждая до 4 МБ.</small>
<div id="extra" class="thumbs"></div>
<strong>Характеристики</strong>
<div id="specs"><?php
$spec=rows('SELECT spec_name,spec_value FROM product_specs WHERE product_id=? ORDER BY sort_order,id',[$id]);
if(isset($input['spec_name'])){$spec=[];foreach($input['spec_name'] as $i=>$k)$spec[]=['spec_name'=>$k,'spec_value'=>$input['spec_value'][$i]??''];}
$spec[]=['spec_name'=>'','spec_value'=>''];
foreach($spec as $s){?><div class="pair"><input name="spec_name[]" maxlength="100" placeholder="Параметр" value="<?=e($s['spec_name'])?>"><input name="spec_value[]" maxlength="255" placeholder="Значение" value="<?=e($s['spec_value'])?>"></div><?php }?></div>
<button type="button" id="add-spec" class="btn btn-light">+ Характеристика</button>
<small>Очистите оба поля характеристики, чтобы убрать её.</small>
<span><input type="checkbox" name="active" id="active" <?=($input?isset($input['active']):($p['is_active']??true))?'checked':''?>> <label for="active" style="display:inline">Показывать в каталоге</label></span>
<div class="actions"><a href="products.php">Отмена</a><button class="btn"><?=$id?'Сохранить изменения':'Создать товар'?></button></div>
</form>
<?php if($id){?>
<details><summary>Скидки и история цен</summary><form method="post" class="form"><?=$hidden?>
<label>Скидка, %<input type="number" name="discount" min=".01" max="99.99" step=".01" required></label><label>Начало<input type="datetime-local" name="start" required></label><label>Окончание<input type="datetime-local" name="end" required></label><button class="btn">Назначить скидку</button></form>
<?php foreach(rows('SELECT * FROM product_discounts WHERE product_id=? ORDER BY starts_at DESC',[$id]) as $d)echo '<p>'.$d['discount_percent'].'% · '.$d['starts_at'].' — '.$d['ends_at'].'</p>';?>
<h2>История цен</h2><?php foreach(rows('SELECT * FROM product_price_history WHERE product_id=? ORDER BY valid_from DESC',[$id]) as $h)echo '<p>'.$h['valid_from'].' · '.money($h['base_price']).'</p>';?></details><?php }?>
</dialog><script src="/NEXGEAR/assets/js/editor.js"></script>
<?php } pageFoot();?>
