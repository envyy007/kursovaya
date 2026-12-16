<?php
require_once __DIR__ . '/../includes/db.php';
require_staff();
$action=$_GET['action'] ?? ''; $id=max(0,(int)($_GET['id'] ?? 0)); $errors=[];
$data=['name'=>'','description'=>'','parent_id'=>'','image'=>''];
if($action==='edit' && $id){$q=$pdo->prepare('SELECT * FROM cps_categories WHERE id=?');$q->execute([$id]);$row=$q->fetch();if(!$row){set_message('Категория не найдена.','error');redirect('categories.php');}$data=$row;}
if($_SERVER['REQUEST_METHOD']==='POST'){
 verify_csrf();$do=$_POST['form_action'] ?? 'save';
 if($do==='delete'){
  $deleteId=(int)($_POST['id'] ?? 0);
  $sub=$pdo->prepare('SELECT COUNT(*) FROM cps_categories WHERE parent_id=?');$sub->execute([$deleteId]);
  $prod=$pdo->prepare('SELECT COUNT(*) FROM cps_products WHERE category_id=?');$prod->execute([$deleteId]);
  if($sub->fetchColumn()>0 || $prod->fetchColumn()>0){set_message('Нельзя удалить категорию: сначала удалите её подкатегории или переместите товары.','error');}
  else{$img=$pdo->prepare('SELECT image FROM cps_categories WHERE id=?');$img->execute([$deleteId]);$filename=$img->fetchColumn();$pdo->prepare('DELETE FROM cps_categories WHERE id=?')->execute([$deleteId]);delete_uploaded_image($filename,$config);set_message('Категория удалена.');}
  redirect('categories.php');
 }
 $id=(int)($_POST['id'] ?? 0);$data=['name'=>trim($_POST['name'] ?? ''),'description'=>trim($_POST['description'] ?? ''),'parent_id'=>($_POST['parent_id'] ?? '')===''?null:(int)$_POST['parent_id'],'image'=>$_POST['old_image'] ?? null];
 if($data['name']==='')$errors[]='Введите название категории.';
 if($data['parent_id']!==null){
  if($data['parent_id']===$id)$errors[]='Категория не может быть родителем самой себя.';
  if($id){$desc=getSubcategoryIds($pdo,$id);if(in_array((int)$data['parent_id'],$desc,true))$errors[]='Нельзя перенести категорию внутрь собственного потомка.';}
  $parent=$pdo->prepare('SELECT id FROM cps_categories WHERE id=?');$parent->execute([$data['parent_id']]);if(!$parent->fetch())$errors[]='Выбранная родительская категория не существует.';
 }
 $newImage=null;
 if(!$errors && !empty($_FILES['image']['name'])){$up=upload_image($_FILES['image'],$config);if($up['error'])$errors[]=$up['error'];else$newImage=$up['filename'];}
 if(!$errors){
  if($id){$q=$pdo->prepare('UPDATE cps_categories SET name=?,description=?,parent_id=?,image=? WHERE id=?');$q->execute([$data['name'],$data['description'],$data['parent_id'],$newImage?:$data['image'],$id]);}
  else{$q=$pdo->prepare('INSERT INTO cps_categories (name,description,parent_id,image) VALUES (?,?,?,?)');$q->execute([$data['name'],$data['description'],$data['parent_id'],$newImage]);}
  if($newImage && $data['image'])delete_uploaded_image($data['image'],$config);
  set_message('Категория сохранена.');redirect('categories.php');
 }
}
$pageTitle='Категории — CPS';$categories=getFlatCategories($pdo);$counts=getCategoryCounts($pdo);
require __DIR__.'/../includes/admin_header.php';
?>
<?php if($action==='add'||$action==='edit'): ?>
<div class="page-heading"><h1><?= $id?'Редактировать категорию':'Новая категория' ?></h1><a href="categories.php">← К списку</a></div>
<form class="panel" method="post" enctype="multipart/form-data"><?php if($errors): ?><div class="message error"><ul><?php foreach($errors as $error): ?><li><?= e($error) ?></li><?php endforeach; ?></ul></div><?php endif; ?>
<?php csrf_field(); ?><input type="hidden" name="id" value="<?= $id ?>"><input type="hidden" name="old_image" value="<?= e($data['image']) ?>">
<div class="form-field"><label>Название *</label><input name="name" value="<?= e($data['name']) ?>" required></div>
<div class="form-field"><label>Описание</label><textarea name="description"><?= e($data['description']) ?></textarea></div>
<div class="form-field"><label>Родительская категория</label><select name="parent_id"><option value="">Корневая категория</option><?php foreach($categories as $cat): if((int)$cat['id']===$id)continue; ?><option value="<?= (int)$cat['id'] ?>" <?= (int)$data['parent_id']===(int)$cat['id']?'selected':'' ?>><?= str_repeat('— ',$cat['level']).e($cat['name']) ?></option><?php endforeach; ?></select></div>
<div class="form-field"><label>Изображение категории</label><input type="file" name="image" accept=".jpg,.jpeg,.png,.webp"></div>
<button class="button" type="submit">Сохранить</button></form>
<?php else: ?>
<div class="page-heading"><h1>Категории</h1><a class="button" href="categories.php?action=add">Добавить категорию</a></div>
<div class="table-wrap"><table class="data-table"><thead><tr><th>ID</th><th>Название</th><th>Родительская категория</th><th>Товаров</th><th>Действия</th></tr></thead><tbody>
<?php foreach($categories as $cat): ?><tr><td><?= (int)$cat['id'] ?></td><td><?= str_repeat('— ',$cat['level']).e($cat['name']) ?></td><td><?php
$parentName='—';if($cat['parent_id']){foreach($categories as $candidate){if((int)$candidate['id']===(int)$cat['parent_id'])$parentName=$candidate['name'];}}echo e($parentName);
?></td><td><?= (int)($counts[$cat['id']] ?? 0) ?></td><td><div class="table-actions"><a href="categories.php?action=edit&id=<?= (int)$cat['id'] ?>">Редактировать</a><form method="post" data-confirm="Удалить категорию?"><?php csrf_field(); ?><input type="hidden" name="form_action" value="delete"><input type="hidden" name="id" value="<?= (int)$cat['id'] ?>"><button class="button button-small">Удалить</button></form></div></td></tr><?php endforeach; ?>
</tbody></table></div>
<?php endif; ?>
<?php require __DIR__.'/../includes/admin_footer.php'; ?>
