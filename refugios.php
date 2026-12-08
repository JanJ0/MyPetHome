<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';
requireAdmin();
require_once __DIR__ . '/includes/fase2.php';
require_once __DIR__ . '/includes/pet-profile.php';

$pageTitle = 'Refugios | MyPetHome';
$schema = fase2Schema($pdo);
$fields = [
    'nombre' => ['Nombre del refugio', 120, 'text'],
    'ubicacion' => ['Ubicación', 120, 'text'],
    'email_publico' => ['Correo electrónico público', 190, 'email'],
    'telefono_publico' => ['Teléfono público', 32, 'tel'],
    'nota_visitas' => ['Nota de visitas', 255, 'text'],
];
$data = array_fill_keys(array_keys($fields), '');
$id = null;
$errors = [];
$success = null;
$refugios = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrf();
    if ($schema !== 'ready') {
        http_response_code(503);
    }
}
if ($schema === 'ready') {
    if (isset($_GET['id'])) {
        $id = petProfileId($_GET['id']);
        $refugio = false;
        if ($id !== null) {
            $query = $pdo->prepare('SELECT * FROM refugios WHERE id = :id');
            $query->execute(['id' => $id]);
            $refugio = $query->fetch();
        }
        if (!$refugio) {
            http_response_code(404);
            exit('El refugio solicitado no existe.');
        }
        foreach ($fields as $key => $_) {
            $data[$key] = (string)$refugio[$key];
        }
    }

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        foreach ($fields as $key => [$label, $limit]) {
            $data[$key] = formText($_POST, $key, $label, $limit, $errors, $key === 'nombre');
        }
        if ($data['email_publico'] !== '' && !filter_var($data['email_publico'], FILTER_VALIDATE_EMAIL)) {
            $errors[] = 'Indica un correo electrónico público válido.';
        }
        if ($data['telefono_publico'] !== '' && publicPhoneNumber($data['telefono_publico']) === null) {
            $errors[] = 'Indica un teléfono público válido, con prefijo si corresponde.';
        }
        if (!$errors) {
            $values = array_map(static fn(string $value): ?string => $value === '' ? null : $value, $data);
            try {
                if ($id === null) {
                    $query = $pdo->prepare('INSERT INTO refugios (nombre, ubicacion, email_publico, telefono_publico, nota_visitas)
                        VALUES (:nombre, :ubicacion, :email_publico, :telefono_publico, :nota_visitas)');
                } else {
                    $query = $pdo->prepare('UPDATE refugios SET nombre = :nombre, ubicacion = :ubicacion,
                        email_publico = :email_publico, telefono_publico = :telefono_publico, nota_visitas = :nota_visitas WHERE id = :id');
                    $values['id'] = $id;
                }
                $query->execute($values);
                $_SESSION['refugio_saved'] = $id === null ? 'El refugio se creó correctamente.' : 'Los cambios del refugio se guardaron.';
                header('Location: refugios.php', true, 303);
                exit;
            } catch (PDOException $exception) {
                error_log('MyPetHome: no se pudo guardar un refugio (' . $exception->getCode() . ').');
                http_response_code(500);
                $errors[] = 'No se pudo guardar el refugio. Vuelve a intentarlo en unos minutos.';
            }
        } else {
            http_response_code(422);
        }
    } else {
        $success = $_SESSION['refugio_saved'] ?? null;
        unset($_SESSION['refugio_saved']);
    }
    $refugios = $pdo->query('SELECT id, nombre, ubicacion, email_publico, telefono_publico FROM refugios ORDER BY nombre, id')->fetchAll();
}

include __DIR__ . '/includes/header.php';
?>
<section class="form-page section-shell">
    <div class="form-heading">
        <p class="eyebrow">Panel de administración</p>
        <h1>Refugios</h1>
        <p>Registra sus datos públicos una sola vez y asigna el refugio a las mascotas correspondientes.</p>
        <div class="form-actions"><a class="button button-outline" href="admin.php">Volver al panel</a></div>
    </div>
    <?php if ($schema !== 'ready'): ?>
        <p class="notice phase-notice"><?= e(fase2Notice($schema)) ?></p>
    <?php else: ?>
        <?php if ($success): ?><p class="notice success" role="status"><?= e($success) ?></p><?php endif; ?>
        <?php if ($errors): ?>
            <div class="notice error" role="alert"><ul><?php foreach ($errors as $error): ?><li><?= e($error) ?></li><?php endforeach; ?></ul></div>
        <?php endif; ?>
        <form class="editor-form" method="post" action="<?= e($id === null ? 'refugios.php' : 'refugios.php?id=' . $id) ?>" id="editor-refugio">
            <?= csrfField() ?>
            <fieldset class="editor-section">
                <legend><?= $id === null ? 'Nuevo refugio' : 'Editar refugio' ?></legend>
                <div class="form-grid">
                    <?php foreach ($fields as $key => [$label, $limit, $type]): ?>
                        <label<?= $key === 'nota_visitas' ? ' class="field-wide"' : '' ?>><?= e($label) ?>
                            <input name="<?= e($key) ?>" type="<?= e($type) ?>" maxlength="<?= $limit ?>" value="<?= e($data[$key]) ?>"<?= $key === 'nombre' ? ' required' : '' ?>>
                        </label>
                    <?php endforeach; ?>
                </div>
            </fieldset>
            <div class="form-actions">
                <button class="button button-primary" type="submit">Guardar refugio</button>
                <?php if ($id !== null): ?><a class="button button-outline" href="refugios.php">Cancelar</a><?php endif; ?>
            </div>
        </form>
        <div class="table-heading editor-list-heading"><h2>Refugios registrados</h2></div>
        <div class="table-scroll">
            <table>
                <thead><tr><th scope="col">Nombre</th><th scope="col">Ubicación</th><th scope="col">Contacto público</th><th scope="col">Acciones</th></tr></thead>
                <tbody>
                    <?php foreach ($refugios as $refugio): ?>
                        <tr>
                            <td><?= e($refugio['nombre']) ?></td>
                            <td><?= e($refugio['ubicacion'] ?: '—') ?></td>
                            <td><?= e(implode(' · ', array_filter([$refugio['email_publico'], $refugio['telefono_publico']])) ?: '—') ?></td>
                            <td class="row-actions"><a href="refugios.php?id=<?= e((string)$refugio['id']) ?>#editor-refugio">Editar</a></td>
                        </tr>
                    <?php endforeach; ?>
                    <?php if (!$refugios): ?><tr><td colspan="4">No hay refugios registrados.</td></tr><?php endif; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</section>
<?php include __DIR__ . '/includes/footer.php'; ?>
