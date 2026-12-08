<?php
declare(strict_types=1);
require_once __DIR__ . '/_bootstrap.php';
try {
    $method=apiRequireMethod(['GET','POST','PUT','PATCH','DELETE']);
    $id=isset($_GET['id'])?apiId($_GET['id']):null;
    if ($method!=='GET') apiJwtUser();
    if (!apiTableExists($pdo,'refugios')) apiResponse(['ok'=>false,'error'=>'La tabla refugios no existe. Ejecuta migrations/002_fase2.sql.'],503);
    if ($method==='GET') {
        $petCols=[]; if(apiTableExists($pdo,'mascotas')) {$q=$pdo->query("SELECT COLUMN_NAME FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='mascotas'");$petCols=array_flip($q->fetchAll(PDO::FETCH_COLUMN));}
        $parts=['r.id','r.nombre',"COALESCE(r.ubicacion,'') AS ubicacion","COALESCE(r.email_publico,'') AS email_publico","COALESCE(r.telefono_publico,'') AS telefono_publico","COALESCE(r.nota_visitas,'') AS nota_visitas",isset($petCols['refugio_id'])?'(SELECT COUNT(*) FROM mascotas m WHERE m.refugio_id=r.id) AS mascotas_count':'NULL AS mascotas_count'];
        $sql='SELECT '.implode(',',$parts).' FROM refugios r'; $args=[]; if($id!==null){$sql.=' WHERE r.id=:id';$args['id']=$id;} $sql.=' ORDER BY r.nombre,r.id'; $q=$pdo->prepare($sql);$q->execute($args);$rows=$q->fetchAll(); if($id!==null&&!$rows)apiResponse(['ok'=>false,'error'=>'Refugio no encontrado.'],404); $result=$id!==null?$rows[0]:$rows;
        // Conserva la clave refugios que usa el frontend actual.
        apiResponse(['ok'=>true,'data'=>$result,'refugios'=>$id!==null?[$result]:$result,'meta'=>(object)[]]);
    }
    if ($method==='DELETE') {if($id===null)apiResponse(['ok'=>false,'error'=>'Indica id.'],400);$q=$pdo->prepare('DELETE FROM refugios WHERE id=?');$q->execute([$id]);if(!$q->rowCount())apiResponse(['ok'=>false,'error'=>'Refugio no encontrado.'],404);apiOk(['id'=>$id]);}
    $input=apiInput();$required=$method==='POST';$fields=['nombre'=>[120,true],'ubicacion'=>[160,false],'email_publico'=>[190,false],'telefono_publico'=>[32,false],'nota_visitas'=>[2000,false]];$v=[];
    foreach($fields as $k=>[$max,$req]){if(!$required&&!array_key_exists($k,$input))continue;$v[$k]=apiText($input,$k,$max,$req)??'';}
    if(isset($v['email_publico'])&&$v['email_publico']!==''&&!filter_var($v['email_publico'],FILTER_VALIDATE_EMAIL))apiResponse(['ok'=>false,'error'=>'Email público no válido.'],400);
    if(isset($v['telefono_publico'])&&$v['telefono_publico']!==''&&!preg_match('/\A\+?[0-9\s().-]{5,32}\z/',$v['telefono_publico']))apiResponse(['ok'=>false,'error'=>'Teléfono público no válido.'],400);
    if($method==='POST'){$v+=['ubicacion'=>'','email_publico'=>'','telefono_publico'=>'','nota_visitas'=>''];$cols=array_keys($v);$q=$pdo->prepare('INSERT INTO refugios ('.implode(',',$cols).') VALUES (:'.implode(',:',$cols).')');$q->execute($v);apiOk(['id'=>(int)$pdo->lastInsertId()]+$v,[],201);}
    if($id===null)apiResponse(['ok'=>false,'error'=>'Indica id.'],400);if(!$v)apiResponse(['ok'=>false,'error'=>'No hay campos para actualizar.'],400);$sets=[];foreach($v as $k=>$x)$sets[]="$k=:$k";$v['id']=$id;$q=$pdo->prepare('UPDATE refugios SET '.implode(',',$sets).' WHERE id=:id');$q->execute($v);$q=$pdo->prepare('SELECT id FROM refugios WHERE id=?');$q->execute([$id]);if(!$q->fetchColumn())apiResponse(['ok'=>false,'error'=>'Refugio no encontrado.'],404);apiOk(['id'=>$id]+$v);
} catch(Throwable $e){apiError($e);}
