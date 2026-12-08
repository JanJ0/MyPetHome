<?php
declare(strict_types=1);

function petProfileId($value): ?string
{
    if (!is_string($value) || !preg_match('/\A[1-9][0-9]{0,9}\z/', $value)) {
        return null;
    }
    return strlen($value) === 10 && strcmp($value, '4294967295') > 0 ? null : $value;
}

function petProfilePhotoUrl(?string $image): ?string
{
    return imageUrl($image);
}

function petProfilePhotos(PDO $pdo, array $pet, array $columns): array
{
    $rows = [['imagen' => $pet['imagen']]];
    if (isset($columns['id'], $columns['mascota_id'], $columns['imagen'], $columns['orden'])) {
        $query = $pdo->prepare('SELECT * FROM mascota_fotos WHERE mascota_id = :id ORDER BY orden, id');
        $query->execute(['id' => $pet['id']]);
        foreach ($query->fetchAll() as $row) {
            $rows[] = $row;
        }
    }

    $photos = [];
    foreach ($rows as $row) {
        $src = petProfilePhotoUrl($row['imagen']);
        if ($src !== null && !isset($photos[$src])) {
            $alt = trim($row['texto_alternativo'] ?? '');
            $photos[$src] = ['src' => $src, 'alt' => $alt !== '' ? $alt : 'Foto de ' . $pet['nombre']];
        }
    }
    return array_values($photos);
}

function petProfileShelter(PDO $pdo, array $pet, array $columns): ?array
{
    $id = petProfileId((string)($pet['refugio_id'] ?? ''));
    if ($id === null || !isset($columns['id'], $columns['nombre'])) {
        return null;
    }

    $query = $pdo->prepare('SELECT * FROM refugios WHERE id = :id');
    $query->execute(['id' => $id]);
    $shelter = $query->fetch();
    return $shelter && trim($shelter['nombre']) !== '' ? $shelter : null;
}

function petProfileFlag($value): array
{
    return match ($value) {
        1, '1' => ['Sí', 'ph-fill ph-check-circle', 'yes'],
        0, '0' => ['No', 'ph-fill ph-x-circle', 'no'],
        default => ['Desconocido', 'ph-fill ph-question', 'unknown'],
    };
}

function petProfileAge(int $age): string
{
    return $age > 0 ? $age . ($age === 1 ? ' año' : ' años') : '';
}

function petProfileParagraphs(array $pet): array
{
    $texts = array_unique([
        trim(str_replace(["\r\n", "\r"], "\n", $pet['historia'] ?? '')),
        trim(str_replace(["\r\n", "\r"], "\n", $pet['descripcion'])),
    ]);
    $paragraphs = [];
    foreach ($texts as $text) {
        if ($text !== '') {
            array_push($paragraphs, ...preg_split('/\n(?:[ \t]*\n)+/', $text));
        }
    }
    return $paragraphs;
}
