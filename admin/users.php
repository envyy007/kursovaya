<?php
require_once __DIR__.'/../includes/db.php';require_staff();
if(!is_admin()){http_response_code(403);exit('Доступ разрешён только администратору.');}
$action=$_GET['action'] ?? ''; $id=(int)($_GET['id'] ?? 0);$errors=[];$data=['full_name'=>'','login'=>'','role'=>'content_manager'];
if($action==='edit'&&$id){$q=$pdo->prepare('SELECT id,full_name,login,role FROM cps_users WHERE id=?');$q->execute([$id]);$data=$q->fetch() ?: $data;}
if($_SERVER['REQUEST_METHOD']==='POST'){
 verify_csrf();$do=$_POST['form_action'] ?? 'save';$id=(int)($_POST['id'] ?? 0);
 if($do==='delete'){
  if($id===(int)$_SESSION['staff_id']){set_message('Нельзя удалить собственную учётную запись.','error');redirect('users.php');}
  $q=$pdo->query("SELECT COUNT(*) FROM cps_users WHERE role='admin'");$admins=(int)$q->fetchColumn();
  $roleQ=$pdo->prepare('SELECT role FROM cps_users WHERE id=?');$roleQ->execute([$id]);$targetRole=$roleQ->fetchColumn();
  if($targetRole==='admin'&&$admins<=1){set_message('Нельзя удалить последнего администратора.','error');}
  else{$pdo->prepare('DELETE FROM cps_users WHERE id=?')->execute([$id]);set_message('Сотрудник удалён.');}
  redirect('users.php');
 }
 $data=['full_name'=>trim($_POST['full_name'] ?? ''),'login'=>trim($_POST['login'] ?? ''),'role'=>$_POST['role'] ?? 'content_manager'];$password=$_POST['password'] ?? '';
 if($data['full_name']==='')$errors[]='Введите ФИО сотрудника.';
 if($data['login']==='')$errors[]='Введите логин.';
 if(!in_array($data['role'],['admin','content_manager'],true))$errors[]='Выберите допустимую роль.';
 if(!$id&&strlen($password)<6)$errors[]='Пароль нового сотрудника должен быть не короче 6 символов.';
 if($password!==''&&strlen($password)<6)$errors[]='Пароль должен содержать минимум 6 символов.';
 $dup=$pdo->prepare('SELECT id FROM cps_users WHERE login=? AND id<>?');$dup->execute([$data['login'],$id]);if($dup->fetch())$errors[]='Такой логин уже занят.';
 if(!$errors){if($id){if($password!==''){$q=$pdo->prepare('UPDATE cps_users SET full_name=?,login=?,role=?,password_hash=? WHERE id=?');$q->execute([$data['full_name'],$data['login'],$data['role'],password_hash($password,PASSWORD_DEFAULT),$id]);}else{$q=$pdo->prepare('UPDATE cps_users SET full_name=?,login=?,role=? WHERE id=?');$q->execute([$data['full_name'],$data['login'],$data['role'],$id]);}}else{$q=$pdo->prepare('INSERT INTO cps_users (full_name,login,role,password_hash) VALUES (?,?,?,?)');$q->execute([$data['full_name'],$data['login'],$data['role'],password_hash($password,PASSWORD_DEFAULT)]);}set_message('Данные сотрудника сохранены.');redirect('users.php');}
}
$pageTitle='Сотрудники — CPS';require __DIR__.'/../includes/admin_header.php';
?>
<?php if($action==='add'||$action==='edit'): ?>
<div class="page-heading"><h1><?= $id?'Редактировать сотрудника':'Новый сотрудник' ?></h1><a href="users.php">← К списку</a></div>
<form class="panel" method="post"><?php if($errors): ?><div class="message error"><ul><?php foreach($errors as $err): ?><li><?= e($err) ?></li><?php endforeach; ?></ul></div><?php endif; ?><?php csrf_field(); ?><input type="hidden" name="id" value="<?= $id ?>">
<div class="form-field"><label>ФИО</label><input name="full_name" value="<?= e($data['full_name']) ?>" required></div><div class="form-field"><label>Логин</label><input name="login" value="<?= e($data['login']) ?>" required></div>
<div class="form-field"><label>Роль</label><select name="role"><option value="content_manager" <?= $data['role']==='content_manager'?'selected':'' ?>>Контент-менеджер</option><option value="admin" <?= $data['role']==='admin'?'selected':'' ?>>Администратор</option></select></div>
<div class="form-field"><label>Пароль <?= $id?'(оставьте пустым, чтобы не менять)':'' ?></label><input type="password" name="password" <?= $id?'':'required' ?> minlength="6"></div><button class="button">Сохранить</button></form>
<?php else: ?>
<div class="page-heading"><h1>Сотрудники</h1><a class="button" href="users.php?action=add">Добавить сотрудника</a></div>
<div class="table-wrap"><table class="data-table"><thead><tr><th>ID</th><th>ФИО</th><th>Логин</th><th>Роль</th><th>Действия</th></tr></thead><tbody>
<?php foreach($pdo->query('SELECT id,full_name,login,role FROM cps_users ORDER BY id')->fetchAll() as $user): ?><tr><td><?= (int)$user['id'] ?></td><td><?= e($user['full_name']) ?></td><td><?= e($user['login']) ?></td><td><?= $user['role']==='admin'?'Администратор':'Контент-менеджер' ?></td><td><div class="table-actions"><a href="users.php?action=edit&id=<?= (int)$user['id'] ?>">Изменить</a><form method="post" data-confirm="Удалить сотрудника?"><?php csrf_field(); ?><input type="hidden" name="form_action" value="delete"><input type="hidden" name="id" value="<?= (int)$user['id'] ?>"><button class="button button-small">Удалить</button></form></div></td></tr><?php endforeach; ?>
</tbody></table></div>
<?php endif; ?>
<?php require __DIR__.'/../includes/admin_footer.php'; ?>
