<?php
declare(strict_types=1);
require_once __DIR__ . '/_bootstrap.php';
try {
    apiRequireMethod(['POST']);
    $input = apiInput();
    $email = apiText($input, 'email', 190, true);
    $password = $input['password'] ?? null;
    if (!is_string($password) || $password === '' || strlen($password) > 4096) apiResponse(['ok'=>false,'error'=>'Email y contraseña son obligatorios.'], 400);
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) apiResponse(['ok'=>false,'error'=>'Email no válido.'], 400);
    $q = $pdo->prepare('SELECT id, nombre, email, password FROM administradores WHERE email = :email LIMIT 1');
    $q->execute(['email'=>strtolower($email)]);
    $admin = $q->fetch();
    if (!$admin || !password_verify($password, $admin['password'])) apiResponse(['ok'=>false,'error'=>'Credenciales incorrectas.'], 401);
    $now = time();
    $token = apiJwtCreate(['sub'=>(int)$admin['id'],'email'=>$admin['email'],'name'=>$admin['nombre'],'role'=>'admin','iat'=>$now,'exp'=>$now+3600]);
    apiOk(['token'=>$token,'token_type'=>'Bearer','expires_in'=>3600,'admin'=>['id'=>(int)$admin['id'],'email'=>$admin['email'],'name'=>$admin['nombre'],'role'=>'admin']]);
} catch (Throwable $e) { apiError($e); }
