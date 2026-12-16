<?php
require_once __DIR__.'/../includes/db.php';require_staff();

function buildReportRows($pdo,$type,$from,$to)
{
    if($type==='popular'){
        $q=$pdo->prepare('SELECT p.id,p.name,COUNT(v.id) AS views FROM cps_products p
            LEFT JOIN cps_views v ON v.product_id=p.id AND DATE(v.created_at) BETWEEN ? AND ?
            GROUP BY p.id,p.name ORDER BY views DESC,p.name');
        $q->execute([$from,$to]);return ['headers'=>['ID','Товар','Просмотры'],'rows'=>$q->fetchAll()];
    }
    if($type==='categories'){
        $q=$pdo->query('SELECT c.id,c.name,COUNT(p.id) AS products,COALESCE(SUM(p.quantity),0) AS stock
            FROM cps_categories c LEFT JOIN cps_products p ON p.category_id=c.id
            GROUP BY c.id,c.name ORDER BY c.name');
        return ['headers'=>['ID','Категория','Товаров','Остаток'],'rows'=>$q->fetchAll()];
    }
    $q=$pdo->query('SELECT s.id,s.name,COUNT(p.id) AS products,ROUND(AVG(p.price),2) AS average_price
        FROM cps_suppliers s LEFT JOIN cps_products p ON p.supplier_id=s.id
        GROUP BY s.id,s.name ORDER BY s.name');
    return ['headers'=>['ID','Поставщик','Товаров','Средняя цена, ₽'],'rows'=>$q->fetchAll()];
}

$types=['popular'=>'Популярность товаров','categories'=>'Заполненность категорий','suppliers'=>'Поставщики'];
$report=null;$reportName='';$type='popular';$from=date('Y-m-01');$to=date('Y-m-d');$errors=[];
$reportId=(int)($_GET['report_id'] ?? 0);$download=!empty($_GET['download']);
if($reportId){
    $q=$pdo->prepare('SELECT * FROM cps_reports WHERE id=?');$q->execute([$reportId]);$saved=$q->fetch();
    if($saved){$type=$saved['type'];$from=$saved['date_from'];$to=$saved['date_to'];$reportName=$saved['name'];}
}
if($_SERVER['REQUEST_METHOD']==='POST'){
    verify_csrf();$type=$_POST['type'] ?? 'popular';$from=$_POST['date_from'] ?? '';$to=$_POST['date_to'] ?? '';
    if(!isset($types[$type]))$errors[]='Выберите тип отчёта.';
    if(!valid_date($from)||!valid_date($to))$errors[]='Укажите корректные даты.';
    elseif($to<$from)$errors[]='Дата окончания должна быть не раньше начала.';
    if(!$errors){
        $reportName=$types[$type].' за период '.$from.' — '.$to;
        $insert=$pdo->prepare('INSERT INTO cps_reports (name,type,date_from,date_to) VALUES (?,?,?,?)');
        $insert->execute([$reportName,$type,$from,$to]);$reportId=(int)$pdo->lastInsertId();
        // После сохранения используем GET-ссылку, чтобы обновление страницы не создавало второй отчёт.
        redirect('reports.php?report_id=' . $reportId);
    }
}
if($reportId && isset($types[$type])){
    $report=buildReportRows($pdo,$type,$from,$to);
    if($download){
        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="cps-report-'.$reportId.'.csv"');
        $output=fopen('php://output','w');fwrite($output,"\xEF\xBB\xBF");
        fputcsv($output,$report['headers'],';');
        foreach($report['rows'] as $row)fputcsv($output,array_values($row),';');
        fclose($output);exit;
    }
}
$pageTitle='Отчёты — CPS';$history=$pdo->query('SELECT * FROM cps_reports ORDER BY created_at DESC LIMIT 30')->fetchAll();
require __DIR__.'/../includes/admin_header.php';
?>
<div class="page-heading"><h1>Отчёты</h1></div>
<form class="panel" method="post"><?php if($errors): ?><div class="message error"><ul><?php foreach($errors as $err): ?><li><?= e($err) ?></li><?php endforeach; ?></ul></div><?php endif; ?><?php csrf_field(); ?>
<div class="form-grid"><div class="form-field"><label>Тип отчёта</label><select name="type"><?php foreach($types as $key=>$label): ?><option value="<?= e($key) ?>" <?= $type===$key?'selected':'' ?>><?= e($label) ?></option><?php endforeach; ?></select></div>
<div class="form-field"><label>Дата начала</label><input type="date" name="date_from" value="<?= e($from) ?>" required></div><div class="form-field"><label>Дата окончания</label><input type="date" name="date_to" value="<?= e($to) ?>" required></div></div>
<button class="button" type="submit">Сгенерировать отчёт</button></form>

<?php if($report): ?>
<section class="panel section"><div class="section-heading"><h2><?= e($reportName ?: $types[$type]) ?></h2><a class="button button-light" href="reports.php?report_id=<?= $reportId ?>&download=1">Скачать CSV</a></div>
<div class="table-wrap"><table class="data-table"><thead><tr><?php foreach($report['headers'] as $heading): ?><th><?= e($heading) ?></th><?php endforeach; ?></tr></thead><tbody>
<?php foreach($report['rows'] as $row): ?><tr><?php foreach(array_values($row) as $value): ?><td><?= e($value) ?></td><?php endforeach; ?></tr><?php endforeach; ?>
</tbody></table></div></section>
<?php endif; ?>

<section class="section"><h2>Ранее созданные отчёты</h2><div class="table-wrap"><table class="data-table"><thead><tr><th>Название</th><th>Создан</th><th>Действия</th></tr></thead><tbody>
<?php foreach($history as $item): ?><tr><td><?= e($item['name']) ?></td><td><?= e($item['created_at']) ?></td><td><div class="table-actions"><a href="reports.php?report_id=<?= (int)$item['id'] ?>">Просмотреть</a><a href="reports.php?report_id=<?= (int)$item['id'] ?>&download=1">Скачать</a></div></td></tr><?php endforeach; ?>
</tbody></table></div></section>
<?php require __DIR__.'/../includes/admin_footer.php'; ?>
