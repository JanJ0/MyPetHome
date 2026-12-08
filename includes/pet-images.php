<?php
declare(strict_types=1);

const PET_IMAGE_MAX_BYTES = 5 * 1024 * 1024;
const PET_GALLERY_LIMIT = 8;

function iniSizeBytes(string $value): int
{
    $value = trim($value);
    return (int)$value * match (strtolower(substr($value, -1))) {
        'g' => 1024 ** 3,
        'm' => 1024 ** 2,
        'k' => 1024,
        default => 1,
    };
}

function petUploadBodyTooLarge(): bool
{
    $limit = iniSizeBytes((string)ini_get('post_max_size'));
    return $limit > 0 && (int)($_SERVER['CONTENT_LENGTH'] ?? 0) > $limit;
}

function petGalleryUploads(?array $group): array
{
    if ($group === null) {
        return [];
    }
    $keys = ['name', 'tmp_name', 'error'];
    $indices = array_keys((array)($group['error'] ?? []));
    foreach ($keys as $key) {
        if (!is_array($group[$key] ?? null) || array_keys($group[$key]) !== $indices) {
            throw new DomainException('No se recibió completa la selección de fotos. Vuelve a seleccionarlas.');
        }
    }
    $files = [];
    foreach ($indices as $index) {
        $file = ['name' => $group['name'][$index], 'tmp_name' => $group['tmp_name'][$index], 'error' => $group['error'][$index]];
        if ($file['error'] !== UPLOAD_ERR_NO_FILE) {
            $files[] = $file;
        }
    }
    return $files;
}

function petImageUpload(?array $file): ?array
{
    if ($file === null || ($file['error'] ?? null) === UPLOAD_ERR_NO_FILE) {
        return null;
    }
    $error = $file['error'] ?? null;
    if ($error === UPLOAD_ERR_INI_SIZE || $error === UPLOAD_ERR_FORM_SIZE) {
        throw new DomainException('Una imagen supera el límite permitido por el servidor o el máximo de 5 MB.');
    }
    $path = $file['tmp_name'] ?? null;
    $name = $file['name'] ?? null;
    if ($error !== UPLOAD_ERR_OK || !is_string($path) || !is_string($name) || !is_uploaded_file($path)) {
        throw new DomainException('No se recibió una imagen completa. Vuelve a seleccionar los archivos.');
    }
    $size = filesize($path);
    if ($size === false || $size === 0 || $size > PET_IMAGE_MAX_BYTES) {
        throw new DomainException('Cada imagen debe tener contenido y no superar los 5 MB.');
    }
    $mime = (new finfo(FILEINFO_MIME_TYPE))->file($path);
    $extensions = ['image/jpeg' => ['jpg', 'jpeg'], 'image/png' => ['png'], 'image/webp' => ['webp']];
    if (!isset($extensions[$mime]) || !in_array(strtolower(pathinfo($name, PATHINFO_EXTENSION)), $extensions[$mime], true)
        || (@getimagesize($path)['mime'] ?? null) !== $mime) {
        throw new DomainException('Usa imágenes JPG, PNG o WEBP cuya extensión coincida con el formato real.');
    }
    return ['path' => $path, 'extension' => $extensions[$mime][0]];
}

function petStoreImage(array $upload): string
{
    $directory = __DIR__ . '/../assets/images/uploads';
    if (!is_dir($directory) && !@mkdir($directory, 0755, true) && !is_dir($directory)) {
        throw new RuntimeException('No se pudo preparar la carpeta de imágenes.');
    }
    do {
        $name = bin2hex(random_bytes(16)) . '.' . $upload['extension'];
    } while (file_exists($directory . '/' . $name));
    if (!@move_uploaded_file($upload['path'], $directory . '/' . $name)) {
        throw new RuntimeException('No se pudo guardar una imagen.');
    }
    return $name;
}

function petDiscardImages(array $names): void
{
    foreach (array_unique($names) as $name) {
        if (!is_string($name) || !preg_match('/\A[a-f0-9]{32}\.(jpg|png|webp)\z/', $name)) {
            continue;
        }
        $path = __DIR__ . '/../assets/images/uploads/' . $name;
        if (is_file($path) && !@unlink($path)) {
            error_log('MyPetHome: no se pudo retirar el archivo de imagen ' . $name);
        }
    }
}

function petRemoveUnusedImages(PDO $pdo, array $names, bool $advanced): void
{
    try {
        $query = $pdo->prepare('SELECT 1 FROM mascotas WHERE imagen IN (?, ?)'
            . ($advanced ? ' UNION ALL SELECT 1 FROM mascota_fotos WHERE imagen IN (?, ?)' : '') . ' LIMIT 1');
        foreach (array_unique($names) as $name) {
            if (!is_string($name) || !preg_match('/\A[a-f0-9]{32}\.(jpg|png|webp)\z/', $name)) {
                continue;
            }
            $paths = [$name, 'assets/images/uploads/' . $name];
            $query->execute($advanced ? array_merge($paths, $paths) : $paths);
            $referenced = $query->fetchColumn();
            $query->closeCursor();
            if (!$referenced) {
                petDiscardImages([$name]);
            }
        }
    } catch (PDOException $exception) {
        // Si no se pueden verificar las referencias, se conservan los archivos.
        error_log('MyPetHome: no se pudieron verificar las imágenes retiradas (' . $exception->getCode() . ').');
    }
}
