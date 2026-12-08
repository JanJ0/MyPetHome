<?php
declare(strict_types=1);
require_once __DIR__ . '/_bootstrap.php';
try {
    $method = apiRequireMethod(['GET','POST','PUT','PATCH','DELETE']);
    $id = isset($_GET['id']) ? apiId($_GET['id']) : null;
    if ($method !== 'GET') apiJwtUser();
    if ($method === 'GET') {
        $where=[]; $params=[];
        foreach (['especie','estado','sexo','tamano'] as $field) {
            if (isset($_GET[$field]) && $_GET[$field] !== '') { $where[]="`$field` = :$field"; $params[$field]=(string)$_GET[$field]; }
        }
        if (isset($_GET['ubicacion']) && $_GET['ubicacion'] !== '') { $where[]='ubicacion LIKE :ubicacion'; $params['ubicacion']='%'.(string)$_GET['ubicacion'].'%'; }
        $limit=max(1,min(100,(int)($_GET['limit'] ?? 20))); $page=max(1,(int)($_GET['page'] ?? 1));
        if ($id !== null) {
            $q=$pdo->prepare('SELECT * FROM mascotas WHERE id=:id'); $q->execute(['id'=>$id]); $row=$q->fetch();
            if (!$row) apiResponse(['ok'=>false,'error'=>'Mascota no encontrada.'],404);
            apiOk($row);
        }
        $clause=$where ? ' WHERE '.implode(' AND ',$where) : '';
        $count=$pdo->prepare('SELECT COUNT(*) FROM mascotas'.$clause); $count->execute($params); $total=(int)$count->fetchColumn();
        $q=$pdo->prepare('SELECT * FROM mascotas'.$clause.' ORDER BY fecha_registro DESC, id DESC LIMIT :lim OFFSET :off');
        foreach($params as $k=>$v) $q->bindValue(':'.$k,$v); $q->bindValue(':lim',$limit,PDO::PARAM_INT); $q->bindValue(':off',($page-1)*$limit,PDO::PARAM_INT); $q->execute();
        apiOk($q->fetchAll(),['page'=>$page,'limit'=>$limit,'total'=>$total,'pages'=>(int)ceil($total/$limit)]);
    }
    if ($method === 'DELETE') {
        if ($id === null) apiResponse(['ok'=>false,'error'=>'Indica id.'],400);
        $q=$pdo->prepare('DELETE FROM mascotas WHERE id=?'); $q->execute([$id]);
        if (!$q->rowCount()) apiResponse(['ok'=>false,'error'=>'Mascota no encontrada.'],404);
        apiOk(['id'=>$id]);
    }
    $input=apiInput();
    $required=$method==='POST';
    $fields=['nombre'=>[100,true],'especie'=>[20,true],'raza'=>[100,false],'edad'=>[null,true],'ubicacion'=>[120,true],'sexo'=>[20,false],'tamano'=>[20,true],'descripcion'=>[2000,false],'estado'=>[20,true],'imagen'=>[255,false]];
    $values=[];
    foreach($fields as $key=>[$max,$req]) {
        if (!$required && !array_key_exists($key,$input)) continue;
        if ($key==='edad') { $v=$input[$key]??0; $v=filter_var($v,FILTER_VALIDATE_INT,['options'=>['min_range'=>0,'max_range'=>255]]); if($v===false) apiResponse(['ok'=>false,'error'=>'Edad no válida.'],400); $values[$key]=$v; }
        else $values[$key]=apiText($input,$key,$max,$req) ?? '';
    }
    $allowed=['especie'=>['Perro','Gato','Otro'],'sexo'=>['','Hembra','Macho'],'tamano'=>['Pequeño','Mediano','Grande'],'estado'=>['Disponible','En proceso','Adoptada']];
    foreach($allowed as $key=>$options) if(isset($values[$key])&&!in_array($values[$key],$options,true)) apiResponse(['ok'=>false,'error'=>"Valor no permitido para {$key}."],400);
    if ($method==='POST') {
        $values += ['raza'=>'','edad'=>0,'sexo'=>'','tamano'=>'Mediano','descripcion'=>'','estado'=>'Disponible','imagen'=>''];
        $cols=array_keys($values); $q=$pdo->prepare('INSERT INTO mascotas ('.implode(',',$cols).') VALUES (:'.implode(',:',$cols).')'); $q->execute($values);
        $new=(int)$pdo->lastInsertId(); $q=$pdo->prepare('SELECT * FROM mascotas WHERE id=?'); $q->execute([$new]); apiOk($q->fetch(),[],201);
    }
    if ($id===null) apiResponse(['ok'=>false,'error'=>'Indica id.'],400);
    if (!$values) apiResponse(['ok'=>false,'error'=>'No hay campos para actualizar.'],400);
    $sets=[]; foreach($values as $key=>$value) $sets[]="`$key` = :$key"; $values['id']=$id;
    $q=$pdo->prepare('UPDATE mascotas SET '.implode(',',$sets).' WHERE id=:id'); $q->execute($values);
    $q=$pdo->prepare('SELECT * FROM mascotas WHERE id=?'); $q->execute([$id]); $row=$q->fetch(); if(!$row) apiResponse(['ok'=>false,'error'=>'Mascota no encontrada.'],404); apiOk($row);
} catch (Throwable $e) { apiError($e); }
