<?php
declare(strict_types=1);

if (!isset($editing)) {
    http_response_code(404);
    exit;
}
require_once __DIR__ . '/auth.php';
requireAdmin();
require_once __DIR__ . '/pet-editor.php';

$id = null;
$pet = null;
if ($editing) {
    $id = petProfileId($_GET['id'] ?? null);
    if ($id !== null) {
        $query = $pdo->prepare('SELECT * FROM mascotas WHERE id = :id');
        $query->execute(['id' => $id]);
        $pet = $query->fetch() ?: null;
    }
    if ($pet === null) {
        http_response_code(404);
        exit('La mascota solicitada no existe.');
    }
}

$schema = fase2Schema($pdo);
$advanced = $schema === 'ready';
$action = $editing ? 'editar.php?id=' . $id : 'nuevo.php';
$pageTitle = ($editing ? 'Editar ' . $pet['nombre'] : 'Nueva mascota') . ' | MyPetHome';
$data = petEditorValues($pet);
$errors = [];
$removeIds = [];
$success = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (petUploadBodyTooLarge()) {
        http_response_code(413);
        $errors[] = 'El envío supera el límite total de PHP. Selecciona menos imágenes o ajusta post_max_size según el README.';
    } else {
        verifyCsrf();
        if ($schema === 'partial') {
            http_response_code(503);
        } else {
            $values = petEditorValidate($_POST, $advanced, $data, $errors);
            if (($_POST['editor_completo'] ?? '') !== '1') {
                $errors[] = 'El formulario llegó incompleto. No se guardó ningún cambio. Vuelve a enviarlo.';
            }
            if (!$errors) {
                try {
                    [$cover, $uploads] = petEditorUploads($_FILES, $advanced);
                    $removeIds = $advanced ? petEditorRemovals($_POST['quitar_fotos'] ?? []) : [];
                    $savedId = petEditorSave($pdo, $id, $values, $advanced, $cover, $uploads, $removeIds);
                    $_SESSION['pet_editor_saved'] = ['id' => $savedId, 'created' => !$editing];
                    header('Location: editar.php?id=' . $savedId, true, 303);
                    exit;
                } catch (DomainException $exception) {
                    $errors[] = $exception->getMessage();
                } catch (RuntimeException $exception) {
                    error_log('MyPetHome: no se pudo guardar la mascota (' . $exception->getCode() . ').');
                    http_response_code(500);
                    $errors[] = 'No se pudo confirmar el guardado. Revisa los datos de la mascota antes de intentarlo de nuevo.';
                }
            }
            if ($errors && http_response_code() < 400) {
                http_response_code(422);
            }
        }
    }
} elseif ($editing && ($_SESSION['pet_editor_saved']['id'] ?? null) === $id) {
    $success = $_SESSION['pet_editor_saved']['created'] ? 'La mascota se añadió correctamente.' : 'Los cambios se guardaron correctamente.';
    unset($_SESSION['pet_editor_saved']);
}

$refugios = $advanced ? $pdo->query('SELECT id, nombre, ubicacion FROM refugios ORDER BY nombre, id')->fetchAll() : [];
$gallery = $advanced && $id !== null ? petEditorGallery($pdo, $id) : [];
$coverUrl = petProfilePhotoUrl($pet['imagen'] ?? null);
$uploadLimit = iniSizeBytes((string)ini_get('upload_max_filesize'));
$postLimit = iniSizeBytes((string)ini_get('post_max_size'));
$serverLimitsGallery = $advanced && ($uploadLimit < PET_IMAGE_MAX_BYTES
    || ($postLimit > 0 && $postLimit < (PET_GALLERY_LIMIT + 1) * PET_IMAGE_MAX_BYTES + 1024 * 1024)
    || (int)ini_get('max_file_uploads') < PET_GALLERY_LIMIT + 2);

include __DIR__ . '/header.php';
?>
<section class="form-page section-shell">
    <div class="form-heading">
        <p class="eyebrow">Panel de administración</p>
        <h1><?= $editing ? 'Editar ' . e($pet['nombre']) : 'Añadir compañero' ?></h1>
        <p><?= $editing ? 'Actualiza los datos de su perfil.' : 'Completa su perfil para que pueda encontrar un hogar.' ?></p>
    </div>
    <?php if (!$advanced): ?><p class="notice phase-notice"><?= e(fase2Notice($schema)) ?></p><?php endif; ?>
    <?php if ($success): ?><p class="notice success" role="status"><?= e($success) ?></p><?php endif; ?>
    <?php if ($errors): ?>
        <div class="notice error" role="alert"><ul><?php foreach ($errors as $error): ?><li><?= e($error) ?></li><?php endforeach; ?></ul></div>
    <?php endif; ?>
    <?php if ($schema !== 'partial'): ?>
        <form class="editor-form" method="post" action="<?= e($action) ?>" enctype="multipart/form-data" data-validate>
            <?= csrfField() ?>
            <?php include __DIR__ . '/pet-fields.php'; ?>
            <input type="hidden" name="editor_completo" value="1">
            <div class="form-actions">
                <button class="button button-primary" type="submit"><?= $editing ? 'Guardar cambios' : 'Guardar mascota' ?></button>
                <a class="button button-outline" href="admin.php">Cancelar</a>
                <?php if ($editing): ?><a class="text-link" href="mascota.php?id=<?= e($id) ?>">Ver ficha pública</a><?php endif; ?>
            </div>
        </form>
    <?php else: ?>
        <a class="button button-outline" href="admin.php">Volver al panel</a>
    <?php endif; ?>
</section>
<?php include __DIR__ . '/footer.php'; ?>
