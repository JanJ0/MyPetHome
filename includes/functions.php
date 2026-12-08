<?php
declare(strict_types=1);

function e(?string $value): string
{
    return htmlspecialchars($value ?? '', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function csrfToken(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function csrfField(): string
{
    return '<input type="hidden" name="csrf_token" value="' . e(csrfToken()) . '">';
}

function verifyCsrf(): void
{
    $submitted = $_POST['csrf_token'] ?? '';
    if (!is_string($submitted) || !hash_equals(csrfToken(), $submitted)) {
        http_response_code(403);
        exit('La sesión del formulario expiró. Vuelve a intentarlo.');
    }
}

function requireAdmin(): void
{
    if (empty($_SESSION['admin_id'])) {
        header('Location: login.php');
        exit;
    }
}

function imageUrl(?string $filename): ?string
{
    $filename = trim($filename ?? '');
    if ($filename === '') {
        return null;
    }
    if (preg_match('/\A[a-f0-9]{32}\.(jpg|png|webp)\z/', $filename)) {
        $filename = 'assets/images/uploads/' . $filename;
    }
    if (preg_match('~\Aassets/images/(?:[a-z0-9_-]+/)*[a-z0-9_. -]+\.(?:jpe?g|png|webp|gif|avif)\z~i', $filename)) {
        return is_file(__DIR__ . '/../' . $filename)
            ? implode('/', array_map('rawurlencode', explode('/', $filename)))
            : null;
    }
    if (preg_match('~\Ahttps?://~i', $filename) && filter_var($filename, FILTER_VALIDATE_URL)) {
        $url = parse_url($filename);
        if (!empty($url['host']) && !isset($url['user']) && !isset($url['pass'])) {
            return $filename;
        }
    }
    return null;
}
