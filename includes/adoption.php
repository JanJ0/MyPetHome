<?php
declare(strict_types=1);

require_once __DIR__ . '/fase2.php';

const ADOPTION_HOUSING = ['casa' => 'Casa', 'piso' => 'Piso o apartamento', 'otro' => 'Otro tipo de vivienda'];
const ADOPTION_FIELDS = [
    'nombre' => ['Nombre', 120, true],
    'email' => ['Correo electrónico', 190, true],
    'telefono' => ['Teléfono', 32, false],
    'mensaje' => ['Mensaje', 1000, false],
];

function adoptionFields(array $post, array &$errors): array
{
    $values = [];
    foreach (ADOPTION_FIELDS as $key => [$label, $limit, $required]) {
        $values[$key] = formText($post, $key, $label, $limit, $errors, $required);
    }
    if ($values['email'] !== '' && !filter_var($values['email'], FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Introduce un correo electrónico válido.';
    }
    if ($values['telefono'] !== '' && publicPhoneNumber($values['telefono']) === null) {
        $errors[] = 'Introduce un teléfono válido, con prefijo si corresponde.';
    }
    $housing = $post['vivienda'] ?? '';
    if (!is_string($housing) || !isset(ADOPTION_HOUSING[$housing])) {
        $errors[] = 'Elige un tipo de vivienda.';
        $housing = '';
    }
    $values['vivienda'] = $housing;
    return $values;
}

function adoptionRetryAfter(): int
{
    $now = time();
    $recent = array_values(array_filter($_SESSION['adoption_attempts'] ?? [], static fn(int $time): bool => $time > $now - 600));
    if (count($recent) >= 5) {
        return max(1, $recent[0] + 600 - $now);
    }
    $recent[] = $now;
    $_SESSION['adoption_attempts'] = $recent;
    return 0;
}

function adoptionSave(PDO $pdo, string $id, array $values): bool
{
    $pdo->beginTransaction();
    try {
        // Serializa las solicitudes y los cambios de estado de la misma mascota.
        $pet = $pdo->prepare('SELECT estado FROM mascotas WHERE id = :id FOR UPDATE');
        $pet->execute(['id' => $id]);
        if ($pet->fetchColumn() !== 'Disponible') {
            $pdo->rollBack();
            return false;
        }
        $email = strtolower($values['email']);
        $recent = $pdo->prepare('SELECT 1 FROM solicitudes_adopcion WHERE mascota_id = :id AND email = :email
            AND fecha_solicitud >= CURRENT_TIMESTAMP - INTERVAL 24 HOUR LIMIT 1');
        $recent->execute(['id' => $id, 'email' => $email]);
        if ($recent->fetchColumn()) {
            $pdo->commit();
            return true;
        }

        $query = $pdo->prepare("INSERT INTO solicitudes_adopcion
            (mascota_id, mascota_id_original, mascota_nombre, nombre, email, telefono, vivienda, mensaje)
            SELECT id, id, nombre, :nombre, :email, :telefono, :vivienda, :mensaje
            FROM mascotas WHERE id = :id AND estado = 'Disponible'");
        $query->execute([
            'id' => $id,
            'nombre' => $values['nombre'],
            'email' => $email,
            'telefono' => $values['telefono'] === '' ? null : $values['telefono'],
            'vivienda' => $values['vivienda'],
            'mensaje' => $values['mensaje'] === '' ? null : $values['mensaje'],
        ]);
        $saved = $query->rowCount() === 1;
        $pdo->commit();
        return $saved;
    } catch (PDOException $exception) {
        if ($pdo->inTransaction()) {
            try {
                $pdo->rollBack();
            } catch (PDOException $rollbackException) {
                error_log('MyPetHome: no se pudo revertir una solicitud (' . $rollbackException->getCode() . ').');
            }
        }
        throw $exception;
    }
}
