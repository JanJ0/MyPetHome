<?php
declare(strict_types=1);
require_once __DIR__ . '/_bootstrap.php';
try {
    $method=apiRequireMethod(['GET','POST']);
    if(!apiTableExists($pdo,'solicitudes_adopcion'))apiResponse(['ok'=>false,'error'=>'La tabla solicitudes_adopcion no existe. Ejecuta migrations/002_fase2.sql.'],503);
    if($method==='GET'){apiJwtUser();$page=max(1,(int)($_GET['page']??1));$limit=max(1,min(100,(int)($_GET['limit']??20)));$total=(int)$pdo->query('SELECT COUNT(*) FROM solicitudes_adopcion')->fetchColumn();$q=$pdo->prepare('SELECT * FROM solicitudes_adopcion ORDER BY fecha_solicitud DESC,id DESC LIMIT :n OFFSET :o');$q->bindValue(':n',$limit,PDO::PARAM_INT);$q->bindValue(':o',($page-1)*$limit,PDO::PARAM_INT);$q->execute();apiOk($q->fetchAll(),['page'=>$page,'limit'=>$limit,'total'=>$total,'pages'=>(int)ceil($total/$limit)]);}
    $input=apiInput();$id=apiId($input['mascota_id']??null);$values=[];foreach(['nombre'=>120,'email'=>190,'telefono'=>32,'vivienda'=>20,'mensaje'=>1000] as $k=>$max)$values[$k]=apiText($input,$k,$max,in_array($k,['nombre','email','vivienda'],true))??'';
    if(!filter_var($values['email'],FILTER_VALIDATE_EMAIL))apiResponse(['ok'=>false,'error'=>'Email no válido.'],400);
    if($values['telefono']!==''&&!preg_match('/\A\+?[0-9\s().-]{5,24}\z/',$values['telefono']))apiResponse(['ok'=>false,'error'=>'Teléfono no válido.'],400);
    if(!in_array($values['vivienda'],['casa','piso','otro'],true))apiResponse(['ok'=>false,'error'=>'Tipo de vivienda no válido.'],400);
    $pdo->beginTransaction();$pet=$pdo->prepare("SELECT id,nombre FROM mascotas WHERE id=? AND estado='Disponible' FOR UPDATE");$pet->execute([$id]);$animal=$pet->fetch();if(!$animal){$pdo->rollBack();apiResponse(['ok'=>false,'error'=>'Mascota no disponible.'],409);}
    $q=$pdo->prepare('SELECT 1 FROM solicitudes_adopcion WHERE mascota_id=? AND email=? AND fecha_solicitud>=CURRENT_TIMESTAMP-INTERVAL 24 HOUR LIMIT 1');$q->execute([$id,strtolower($values['email'])]);if($q->fetchColumn()){$pdo->commit();apiOk(['mensaje'=>'Ya recibimos una solicitud reciente para esta mascota.']);}
    $q=$pdo->prepare('INSERT INTO solicitudes_adopcion (mascota_id,mascota_id_original,mascota_nombre,nombre,email,telefono,vivienda,mensaje) VALUES (?,?,?,?,?,?,?,?)');$q->execute([$id,$id,$animal['nombre'],$values['nombre'],strtolower($values['email']),$values['telefono']?:null,$values['vivienda'],$values['mensaje']?:null]);$new=(int)$pdo->lastInsertId();$pdo->commit();apiOk(['id'=>$new,'mensaje'=>'Solicitud recibida.'],[],201);
}catch(Throwable $e){if(isset($pdo)&&$pdo->inTransaction())$pdo->rollBack();apiError($e);}
