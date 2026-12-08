<?php
declare(strict_types=1);

require_once __DIR__ . '/fase2.php';
require_once __DIR__ . '/pet-profile.php';
require_once __DIR__ . '/pet-images.php';

const PET_EDITOR_OPTIONS = [
    'especie' => ['Perro', 'Gato', 'Otro'],
    'sexo' => ['', 'Hembra', 'Macho'],
    'tamano' => ['Pequeño', 'Mediano', 'Grande'],
    'estado' => ['Disponible', 'En proceso', 'Adoptada'],
];
const PET_EDITOR_EXTRA = [
    'color' => ['Color', 80],
    'tipo_pelo' => ['Tipo de pelo', 80],
    'personalidad' => ['Personalidad', 255],
    'historia' => ['Historia ampliada', 6000],
];
const PET_EDITOR_FLAGS = [
    'educado_en_casa' => 'Educado/a en casa',
    'vacunado' => 'Vacunado/a',
    'esterilizado' => 'Esterilizado/a',
    'microchip' => 'Con microchip',
    'compatible_ninos' => 'Niños',
    'compatible_perros' => 'Perros',
    'compatible_gatos' => 'Gatos',
    'compatible_otros_animales' => 'Otros animales',
];

function petEditorValues(?array $pet): array
{
    $defaults = [
        'nombre' => '', 'especie' => 'Perro', 'raza' => '', 'edad' => '',
        'ubicacion' => '', 'sexo' => '', 'tamano' => 'Mediano', 'estado' => 'Disponible',
        'descripcion' => '', 'refugio_id' => '',
    ] + array_fill_keys(array_keys(PET_EDITOR_EXTRA + PET_EDITOR_FLAGS), '');
    foreach ($defaults as $key => $value) {
        if ($pet !== null && array_key_exists($key, $pet)) {
            $defaults[$key] = (string)$pet[$key];
        }
    }
    return $defaults;
}

function petEditorValidate(array $post, bool $advanced, array &$data, array &$errors): array
{
    foreach ([
        'nombre' => ['Nombre', 100, true], 'raza' => ['Raza', 100, false],
        'ubicacion' => ['Ubicación', 120, true], 'descripcion' => ['Descripción breve', 2000, false],
    ] as $key => [$label, $limit, $required]) {
        $data[$key] = formText($post, $key, $label, $limit, $errors, $required);
    }
    $data['edad'] = is_string($post['edad'] ?? null) ? trim($post['edad']) : '';
    $age = filter_var($data['edad'], FILTER_VALIDATE_INT, ['options' => ['min_range' => 0, 'max_range' => 40]]);
    if ($age === false) {
        $errors[] = 'Indica una edad en años entre 0 y 40.';
    }
    foreach (PET_EDITOR_OPTIONS as $key => $options) {
        $value = $post[$key] ?? null;
        if (!in_array($value, $options, true)) {
            $errors[] = 'Selecciona una opción válida en ' . str_replace('tamano', 'tamaño', $key) . '.';
            $value = '';
        }
        $data[$key] = $value;
    }
    $values = array_intersect_key($data, array_flip(['nombre', 'especie', 'raza', 'edad', 'ubicacion', 'sexo', 'tamano', 'estado', 'descripcion']));
    $values['edad'] = $age;
    if (!$advanced) {
        return $values;
    }
    foreach (PET_EDITOR_EXTRA as $key => [$label, $limit]) {
        $data[$key] = formText($post, $key, $label, $limit, $errors);
        $values[$key] = $data[$key] === '' ? null : $data[$key];
    }
    foreach (PET_EDITOR_FLAGS as $key => $label) {
        $value = $post[$key] ?? '';
        if (!in_array($value, ['', '0', '1'], true)) {
            $errors[] = 'Selecciona un valor válido para «' . $label . '».';
            $value = '';
        }
        $data[$key] = $value;
        $values[$key] = $value === '' ? null : (int)$value;
    }
    $refuge = $post['refugio_id'] ?? '';
    $values['refugio_id'] = petProfileId($refuge);
    $data['refugio_id'] = $values['refugio_id'] ?? '';
    if ($refuge !== '' && $values['refugio_id'] === null) {
        $errors[] = 'Selecciona un refugio válido.';
    }
    return $values;
}

function petEditorUploads(array $files, bool $advanced): array
{
    if (array_diff(array_keys($files), $advanced ? ['imagen', 'galeria'] : ['imagen'])) {
        throw new DomainException('La selección contiene campos de imagen no reconocidos.');
    }
    $cover = petImageUpload($files['imagen'] ?? null);
    $gallery = $advanced ? petGalleryUploads($files['galeria'] ?? null) : [];
    if (count($gallery) > PET_GALLERY_LIMIT) {
        throw new DomainException('Selecciona como máximo ' . PET_GALLERY_LIMIT . ' fotos adicionales.');
    }
    $received = count($gallery) + (int)($cover !== null);
    if ($received > 0 && $received >= (int)ini_get('max_file_uploads')) {
        throw new DomainException('La selección alcanzó el límite de archivos de PHP y podría estar incompleta. Sube menos fotos a la vez.');
    }
    return [$cover, array_map('petImageUpload', $gallery)];
}

function petEditorGallery(PDO $pdo, string $id): array
{
    $query = $pdo->prepare('SELECT id, imagen, texto_alternativo, orden FROM mascota_fotos WHERE mascota_id = :id ORDER BY orden, id');
    $query->execute(['id' => $id]);
    return $query->fetchAll();
}

function petEditorRemovals($input): array
{
    if (!is_array($input)) {
        throw new DomainException('Revisa las fotos seleccionadas para quitar.');
    }
    $ids = [];
    foreach ($input as $value) {
        $id = petProfileId($value);
        if ($id === null) {
            throw new DomainException('Revisa las fotos seleccionadas para quitar.');
        }
        $ids[] = $id;
    }
    return array_values(array_unique($ids));
}

function petEditorSave(PDO $pdo, ?string $id, array $values, bool $advanced, ?array $cover, array $galleryUploads, array $removeIds): string
{
    $newFiles = [];
    $retiredFiles = [];
    $pdo->beginTransaction();
    try {
        $gallery = [];
        $oldCover = '';
        if ($id !== null) {
            $query = $pdo->prepare('SELECT imagen FROM mascotas WHERE id = :id FOR UPDATE');
            $query->execute(['id' => $id]);
            $pet = $query->fetch();
            if (!$pet) {
                throw new DomainException('Esta mascota ya no existe.');
            }
            $oldCover = $pet['imagen'];
            if ($advanced) {
                $gallery = petEditorGallery($pdo, $id);
            }
        }
        $galleryIds = array_map(static fn(array $photo): string => (string)$photo['id'], $gallery);
        if (array_diff($removeIds, $galleryIds)) {
            throw new DomainException('Alguna foto seleccionada ya no pertenece a esta mascota. Recarga la ficha y vuelve a intentarlo.');
        }
        if ($galleryUploads && count($gallery) - count($removeIds) + count($galleryUploads) > PET_GALLERY_LIMIT) {
            throw new DomainException('La galería admite hasta ' . PET_GALLERY_LIMIT . ' fotos adicionales. Quita alguna antes de añadir más.');
        }
        if ($advanced && $values['refugio_id'] !== null) {
            $query = $pdo->prepare('SELECT id FROM refugios WHERE id = :id LOCK IN SHARE MODE');
            $query->execute(['id' => $values['refugio_id']]);
            if (!$query->fetchColumn()) {
                throw new DomainException('El refugio seleccionado no está disponible.');
            }
        }

        $values['imagen'] = $oldCover;
        if ($cover !== null) {
            $values['imagen'] = $newFiles[] = petStoreImage($cover);
            $retiredFiles[] = $oldCover;
        }

        // Las claves provienen de la lista fija devuelta por petEditorValidate().
        $columns = array_keys($values);
        if ($id === null) {
            $query = $pdo->prepare('INSERT INTO mascotas (' . implode(', ', $columns) . ') VALUES (:' . implode(', :', $columns) . ')');
            $query->execute($values);
            $id = $pdo->lastInsertId();
        } else {
            $assignments = array_map(static fn(string $column): string => $column . ' = :' . $column, $columns);
            $query = $pdo->prepare('UPDATE mascotas SET ' . implode(', ', $assignments) . ' WHERE id = :id');
            $query->execute($values + ['id' => $id]);
        }

        if ($advanced && ($removeIds || $galleryUploads)) {
            $position = 0;
            $delete = $pdo->prepare('DELETE FROM mascota_fotos WHERE id = :foto AND mascota_id = :mascota');
            $update = $pdo->prepare('UPDATE mascota_fotos SET orden = :orden WHERE id = :foto AND mascota_id = :mascota');
            foreach ($gallery as $photo) {
                $keys = ['foto' => $photo['id'], 'mascota' => $id];
                if (in_array((string)$photo['id'], $removeIds, true)) {
                    $delete->execute($keys);
                    $retiredFiles[] = $photo['imagen'];
                } else {
                    $update->execute($keys + ['orden' => $position++]);
                }
            }
            $insert = $pdo->prepare('INSERT INTO mascota_fotos (mascota_id, imagen, orden) VALUES (:id, :imagen, :orden)');
            foreach ($galleryUploads as $upload) {
                $name = $newFiles[] = petStoreImage($upload);
                $insert->execute(['id' => $id, 'imagen' => $name, 'orden' => $position++]);
            }
        }
        $pdo->commit();
    } catch (Throwable $exception) {
        // Si la conexión se perdió durante el commit no se puede confirmar el rollback.
        try {
            if ($pdo->inTransaction() && $pdo->rollBack()) {
                petDiscardImages($newFiles);
            }
        } catch (PDOException $rollbackException) {
            error_log('MyPetHome: no se pudo confirmar la reversión de imágenes (' . $rollbackException->getCode() . ').');
        }
        throw $exception;
    }

    if ($retiredFiles) {
        petRemoveUnusedImages($pdo, $retiredFiles, $advanced);
    }
    return $id;
}
