<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/environment.php';
ini_set('display_errors', '0');
set_exception_handler(function (Throwable $e): void { apiError($e); });
set_error_handler(function (int $severity, string $message, string $file, int $line): bool {
    if (!(error_reporting() & $severity)) return false;
    throw new ErrorException($message, 0, $severity, $file, $line);
});

$origin = appEnv('API_CORS_ORIGIN', '');
if ($origin !== null && $origin !== '') {
    header('Access-Control-Allow-Origin: ' . $origin);
    header('Vary: Origin');
}
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
header('X-Content-Type-Options: nosniff');
header('Access-Control-Allow-Methods: GET, POST, PUT, PATCH, DELETE, OPTIONS');
header('Access-Control-Allow-Headers: Authorization, Content-Type');
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'OPTIONS') {
    http_response_code(204);
    exit;
}
require_once __DIR__ . '/../config/database.php';

function apiResponse(array $body, int $status = 200): never
{
    http_response_code($status);
    echo json_encode($body, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}
function apiOk(mixed $data, array $meta = [], int $status = 200): never
{
    apiResponse(['ok' => true, 'data' => $data, 'meta' => (object)$meta], $status);
}
function apiValidTextLength(string $value, int $max): bool
{
    if (strlen($value) > 4 * $max) return false;
    $length = preg_match_all('/./us', $value);
    return $length !== false && $length <= $max;
}
function apiInput(): array
{
    $type = strtolower(trim(explode(';', $_SERVER['CONTENT_TYPE'] ?? '')[0]));
    if ($type === 'application/json') {
        $raw = file_get_contents('php://input');
        $data = json_decode($raw ?: '', true);
        if (!is_array($data)) apiResponse(['ok'=>false, 'error'=>'El cuerpo JSON no es válido.'], 400);
        return $data;
    }
    return $_POST;
}
function apiText(array $data, string $key, int $max, bool $required = false): ?string
{
    $value = $data[$key] ?? '';
    if (!is_string($value)) apiResponse(['ok'=>false,'error'=>"El campo {$key} no es válido."], 400);
    $value = trim($value);
    if (($required && $value === '') || !apiValidTextLength($value, $max) || str_contains($value, "\0")) {
        apiResponse(['ok'=>false,'error'=>"Revisa el campo {$key}."], 400);
    }
    return $value === '' ? null : $value;
}
function apiId(mixed $id): int
{
    $value = filter_var($id, FILTER_VALIDATE_INT, ['options'=>['min_range'=>1]]);
    if ($value === false) apiResponse(['ok'=>false,'error'=>'El identificador no es válido.'], 400);
    return (int)$value;
}
function apiB64urlEncode(string $value): string { return rtrim(strtr(base64_encode($value), '+/', '-_'), '='); }
function apiB64urlDecode(string $value): string|false
{
    if (!preg_match('/\A[A-Za-z0-9_-]*\z/', $value)) return false;
    return base64_decode(strtr($value, '-_', '+/') . str_repeat('=', (4 - strlen($value) % 4) % 4), true);
}
function apiJwtSecret(): string
{
    $secret = appEnv('JWT_SECRET');
    return $secret !== null && $secret !== '' ? $secret : 'TEMPORAL-LOCAL-ONLY-cambia-este-secreto';
}
function apiJwtCreate(array $claims): string
{
    $head = apiB64urlEncode(json_encode(['typ'=>'JWT','alg'=>'HS256']));
    $body = apiB64urlEncode(json_encode($claims, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
    $input = $head . '.' . $body;
    return $input . '.' . apiB64urlEncode(hash_hmac('sha256', $input, apiJwtSecret(), true));
}
function apiJwtUser(): array
{
    $auth = $_SERVER['HTTP_AUTHORIZATION'] ?? '';
    if (!preg_match('/\ABearer\s+([A-Za-z0-9_.-]+)\z/i', $auth, $match)) apiResponse(['ok'=>false,'error'=>'Se requiere un token Bearer.'], 401);
    $parts = explode('.', $match[1]);
    if (count($parts) !== 3) apiResponse(['ok'=>false,'error'=>'Token JWT no válido.'], 401);
    [$h,$p,$s] = $parts;
    $header = json_decode((string)apiB64urlDecode($h), true);
    $claims = json_decode((string)apiB64urlDecode($p), true);
    $signature = apiB64urlDecode($s);
    $expected = hash_hmac('sha256', $h.'.'.$p, apiJwtSecret(), true);
    if (!is_array($header) || ($header['alg'] ?? '') !== 'HS256' || !is_array($claims) || $signature === false || !hash_equals($expected, $signature) || (int)($claims['exp'] ?? 0) <= time()) {
        apiResponse(['ok'=>false,'error'=>'Token JWT no válido o caducado.'], 401);
    }
    return $claims;
}
function apiRequireMethod(array $allowed): string
{
    $method = strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET');
    if (!in_array($method, $allowed, true)) {
        header('Allow: '.implode(', ', $allowed));
        apiResponse(['ok'=>false,'error'=>'Método no permitido.'], 405);
    }
    return $method;
}
function apiTableExists(PDO $pdo, string $table): bool
{
    $q = $pdo->prepare('SELECT 1 FROM information_schema.TABLES WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME=?');
    $q->execute([$table]);
    return (bool)$q->fetchColumn();
}
function apiError(Throwable $e): never
{
    error_log('MyPetHome API: '.$e::class.' '.$e->getCode());
    apiResponse(['ok'=>false,'error'=>'Error interno del servidor.'], 500);
}
