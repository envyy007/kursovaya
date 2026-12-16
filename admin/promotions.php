<?php
require_once __DIR__.'/../includes/db.php';require_staff();
$action=$_GET['action'] ?? ''; $id=(int)($_GET['id'] ?? 0);$errors=[];
$data=['name'=>'','description'=>'','discount'=>'10','date_start'=>date('Y-m-d'),'date_end'=>date('Y-m-d',strtotime('+7 days'))];
$selected=[];
if($action==='edit'&&$id){$q=$pdo->prepare('SELECT * FROM cps_promotions WHERE id=?');$q->execute([$id]);$data=$q->fetch() ?: $data;$q=$pdo->prepare('SELECT product_id FROM cps_promotion_products WHERE promotion_id=?');$q->execute([$id]);$selected=array_map('intval',$q->fetchAll(PDO::FETCH_COLUMN));}
if($_SERVER['REQUEST_METHOD']==='POST'){
 verify_csrf();$do=$_POST['form_action'] ?? 'save';$id=(int)($_POST['id'] ?? 0);
 if($do==='delete'){$pdo->prepare('DELETE FROM cps_promotions WHERE id=?')->execute([$id]);set_message('Акция удалена.');redirect('promotions.php');}
 $data=['name'=>trim($_POST['name'] ?? ''),'description'=>trim($_POST['description'] ?? ''),'discount'=>trim($_POST['discount'] ?? ''),'date_start'=>$_POST['date_start'] ?? '','date_end'=>$_POST['date_end'] ?? ''];$selected=array_map('intval',$_POST['products'] ?? []);
 if($data['name']==='')$errors[]='Введите название акции.';
 if(!is_numeric($data['discount'])||(float)$data['discount']<0||(float)$data['discount']>100)$errors[]='Скидка должна быть от 0 до 100.';
 if(!valid_date($data['date_start'])||!valid_date($data['date_end']))$errors[]='Укажите корректные даты.';
 elseif($data['date_end']<$data['date_start'])$errors[]='Дата окончания не может быть раньше даты начала.';
 if(!$errors){$pdo->beginTransaction();if($id){$q=$pdo->prepare('UPDATE cps_promotions SET name=?,description=?,discount=?,date_start=?,date_end=? WHERE id=?');$q->execute([$data['name'],$data['description'],$data['discount'],$data['date_start'],$data['date_end'],$id]);}else{$q=$pdo->prepare('INSERT INTO cps_promotions (name,description,discount,date_start,date_end) VALUES (?,?,?,?,?)');$q->execute([$data['name'],$data['description'],$data['discount'],$data['date_start'],$data['date_end']]);$id=(int)$pdo->lastInsertId();}
 $pdo->prepare('DELETE FROM cps_promotion_products WHERE promotion_id=?')->execute([$id]);$link=$pdo->prepare('INSERT IGNORE INTO cps_promotion_products (promotion_id,product_id) VALUES (?,?)');foreach($selected as $productId)$link->execute([$id,$productId]);$pdo->commit();set_message('Акция сохранена.');redirect('promotions.php');}
}
$pageTitle='Акции — CPS';$allProducts=$pdo->query('SELECT id,name FROM cps_products ORDER BY name')->fetchAll();require __DIR__.'/../includes/admin_header.php';
?>
<?php if($action==='add'||$action==='edit'): ?>
<div class="page-heading"><h1><?= $id?'Редактировать акцию':'Новая акция' ?></h1><a href="promotions.php">← К списку</a></div>
<form class="panel" method="post"><?php if($errors): ?><div class="message error"><ul><?php foreach($errors as $err): ?><li><?= e($err) ?></li><?php endforeach; ?></ul></div><?php endif; ?><?php csrf_field(); ?><input type="hidden" name="id" value="<?= $id ?>">
<div class="form-grid"><div class="form-field"><label>Название *</label><input name="name" value="<?= e($data['name']) ?>" required></div><div class="form-field"><label>Скидка, % *</label><input type="number" min="0" max="100" step="0.01" name="discount" value="<?= e($data['discount']) ?>" required></div><div class="form-field"><label>Начало</label><input type="date" name="date_start" value="<?= e($data['date_start']) ?>" required></div><div class="form-field"><label>Окончание</label><input type="date" name="date_end" value="<?= e($data['date_end']) ?>" required></div></div>
<div class="form-field"><label>Описание</label><textarea name="description"><?= e($data['description']) ?></textarea></div>
<label>Товары акции</label><div class="checkbox-list"><?php foreach($allProducts as $product): ?><label><input type="checkbox" name="products[]" value="<?= (int)$product['id'] ?>" <?= in_array((int)$product['id'],$selected,true)?'checked':'' ?>><?= e($product['name']) ?></label><?php endforeach; ?></div>
<div class="form-actions"><button class="button">Сохранить акцию</button><a class="button button-light" href="promotions.php">Отмена</a></div></form>
<?php else: ?>
<div class="page-heading"><h1>Акции</h1><a class="button" href="promotions.php?action=add">Создать акцию</a></div>
<div class="table-wrap"><table class="data-table"><thead><tr><th>ID</th><th>Название</th><th>Скидка</th><th>Период</th><th>Статус</th><th>Действия</th></tr></thead><tbody>
<?php foreach($pdo->query('SELECT * FROM cps_promotions ORDER BY date_start DESC')->fetchAll() as $promo): $today=date('Y-m-d');$status=$today<$promo['date_start']?'Ещё не началась':($today>$promo['date_end']?'Завершена':'Активна');$class=$status==='Активна'?'active':($status==='Завершена'?'ended':''); ?>
<tr><td><?= (int)$promo['id'] ?></td><td><?= e($promo['name']) ?></td><td><?= e($promo['discount']) ?>%</td><td><?= e($promo['date_start']) ?> — <?= e($promo['date_end']) ?></td><td><span class="status <?= $class ?>"><?= $status ?></span></td><td><div class="table-actions"><a href="promotions.php?action=edit&id=<?= (int)$promo['id'] ?>">Изменить</a><form method="post" data-confirm="Удалить акцию?"><?php csrf_field(); ?><input type="hidden" name="form_action" value="delete"><input type="hidden" name="id" value="<?= (int)$promo['id'] ?>"><button class="button button-small">Удалить</button></form></div></td></tr><?php endforeach; ?>
</tbody></table></div>
<?php endif; ?>
<?php require __DIR__.'/../includes/admin_footer.php'; ?>
