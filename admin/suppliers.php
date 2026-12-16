<?php
require_once __DIR__.'/../includes/db.php';require_staff();
$action=$_GET['action'] ?? ''; $id=(int)($_GET['id'] ?? 0);$errors=[];$data=['name'=>'','contact_person'=>'','phone'=>'','email'=>''];
if($action==='edit'&&$id){$q=$pdo->prepare('SELECT * FROM cps_suppliers WHERE id=?');$q->execute([$id]);$data=$q->fetch() ?: $data;}
if($_SERVER['REQUEST_METHOD']==='POST'){
 verify_csrf();$do=$_POST['form_action'] ?? 'save';$id=(int)($_POST['id'] ?? 0);
 if($do==='delete'){$q=$pdo->prepare('SELECT COUNT(*) FROM cps_products WHERE supplier_id=?');$q->execute([$id]);if($q->fetchColumn()>0)set_message('Нельзя удалить поставщика, пока у него есть товары.','error');else{$pdo->prepare('DELETE FROM cps_suppliers WHERE id=?')->execute([$id]);set_message('Поставщик удалён.');}redirect('suppliers.php');}
 $data=['name'=>trim($_POST['name'] ?? ''),'contact_person'=>trim($_POST['contact_person'] ?? ''),'phone'=>trim($_POST['phone'] ?? ''),'email'=>trim($_POST['email'] ?? '')];
 if($data['name']==='')$errors[]='Введите название поставщика.';
 if($data['email']!==''&&!filter_var($data['email'],FILTER_VALIDATE_EMAIL))$errors[]='Email имеет неверный формат.';
 if(!$errors){if($id){$q=$pdo->prepare('UPDATE cps_suppliers SET name=?,contact_person=?,phone=?,email=? WHERE id=?');$q->execute(array_merge(array_values($data),[$id]));}else{$q=$pdo->prepare('INSERT INTO cps_suppliers (name,contact_person,phone,email) VALUES (?,?,?,?)');$q->execute(array_values($data));}set_message('Данные поставщика сохранены.');redirect('suppliers.php');}
}
$pageTitle='Поставщики — CPS';require __DIR__.'/../includes/admin_header.php';
?>
<?php if($action==='add'||$action==='edit'): ?>
<div class="page-heading"><h1><?= $id?'Редактировать поставщика':'Новый поставщик' ?></h1><a href="suppliers.php">← К списку</a></div>
<form class="panel" method="post"><?php if($errors): ?><div class="message error"><ul><?php foreach($errors as $err): ?><li><?= e($err) ?></li><?php endforeach; ?></ul></div><?php endif; ?><?php csrf_field(); ?><input type="hidden" name="id" value="<?= $id ?>">
<?php foreach(['name'=>'Название','contact_person'=>'Контактное лицо','phone'=>'Телефон','email'=>'Email'] as $key=>$label): ?><div class="form-field"><label><?= e($label) ?></label><input name="<?= e($key) ?>" value="<?= e($data[$key] ?? '') ?>" <?= $key==='name'?'required':'' ?>></div><?php endforeach; ?>
<button class="button">Сохранить</button></form>
<?php else: ?>
<div class="page-heading"><h1>Поставщики</h1><a class="button" href="suppliers.php?action=add">Добавить поставщика</a></div>
<div class="table-wrap"><table class="data-table"><thead><tr><th>ID</th><th>Название</th><th>Контактное лицо</th><th>Телефон</th><th>Email</th><th>Действия</th></tr></thead><tbody>
<?php foreach($pdo->query('SELECT * FROM cps_suppliers ORDER BY name')->fetchAll() as $supplier): ?><tr><td><?= (int)$supplier['id'] ?></td><td><?= e($supplier['name']) ?></td><td><?= e($supplier['contact_person']) ?></td><td><?= e($supplier['phone']) ?></td><td><?= e($supplier['email']) ?></td><td><div class="table-actions"><a href="suppliers.php?action=edit&id=<?= (int)$supplier['id'] ?>">Изменить</a><form method="post" data-confirm="Удалить поставщика?"><?php csrf_field(); ?><input type="hidden" name="form_action" value="delete"><input type="hidden" name="id" value="<?= (int)$supplier['id'] ?>"><button class="button button-small">Удалить</button></form></div></td></tr><?php endforeach; ?>
</tbody></table></div>
<?php endif; ?>
<?php require __DIR__.'/../includes/admin_footer.php'; ?>
