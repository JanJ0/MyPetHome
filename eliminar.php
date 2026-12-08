<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';
requireAdmin();
require_once __DIR__ . '/includes/pet-editor.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: admin.php');
    exit;
}
verifyCsrf();
$id = petProfileId($_POST['id'] ?? null);
if ($id === null) {
    http_response_code(404);
    exit('La mascota solicitada no existe.');
}
$schema = fase2Schema($pdo);
if ($schema === 'partial') {
    http_response_code(503);
    exit(fase2Notice($schema));
}
$advanced = $schema === 'ready';
$images = [];
try {
    $pdo->beginTransaction();
    $query = $pdo->prepare('SELECT imagen FROM mascotas WHERE id = :id FOR UPDATE');
    $query->execute(['id' => $id]);
    $pet = $query->fetch();
    if ($pet) {
        $images = [$pet['imagen']];
        if ($advanced) {
            $images = array_merge($images, array_column(petEditorGallery($pdo, $id), 'imagen'));
        }
        $delete = $pdo->prepare('DELETE FROM mascotas WHERE id = :id');
        $delete->execute(['id' => $id]);
    }
    $pdo->commit();
} catch (PDOException $exception) {
    if ($pdo->inTransaction()) {
        try {
            $pdo->rollBack();
        } catch (PDOException $rollbackException) {
            error_log('MyPetHome: no se pudo confirmar la reversión del borrado (' . $rollbackException->getCode() . ').');
        }
    }
    error_log('MyPetHome: no se pudo eliminar una mascota (' . $exception->getCode() . ').');
    $_SESSION['pet_delete_error'] = 'No se pudo confirmar el borrado. Revisa el listado antes de volver a intentarlo.';
    header('Location: admin.php', true, 303);
    exit;
}
if ($images) {
    petRemoveUnusedImages($pdo, $images, $advanced);
}
header('Location: admin.php', true, 303);
exit;
