<?php
declare(strict_types=1);

function fase2Schema(PDO $pdo, ?array &$columns = null): string
{
    $required = [
        'mascotas' => ['historia', 'color', 'tipo_pelo', 'personalidad', 'educado_en_casa', 'esterilizado', 'vacunado', 'microchip', 'compatible_ninos', 'compatible_perros', 'compatible_gatos', 'compatible_otros_animales', 'refugio_id'],
        'refugios' => ['id', 'nombre', 'ubicacion', 'email_publico', 'telefono_publico', 'nota_visitas'],
        'mascota_fotos' => ['id', 'mascota_id', 'imagen', 'texto_alternativo', 'orden'],
        'solicitudes_adopcion' => ['id', 'mascota_id', 'mascota_id_original', 'mascota_nombre', 'nombre', 'email', 'telefono', 'vivienda', 'mensaje', 'fecha_solicitud'],
    ];
    $query = $pdo->query("SELECT TABLE_NAME, COLUMN_NAME FROM information_schema.COLUMNS
        WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME IN ('mascotas', 'refugios', 'mascota_fotos', 'solicitudes_adopcion')");
    $columns = [];
    foreach ($query->fetchAll(PDO::FETCH_NUM) as [$table, $column]) {
        $columns[$table][$column] = true;
    }
    if (count($columns) === 1 && isset($columns['mascotas'])
        && !array_intersect($required['mascotas'], array_keys($columns['mascotas']))) {
        return 'base';
    }
    foreach ($required as $table => $names) {
        if (array_diff($names, array_keys($columns[$table] ?? []))) {
            return 'partial';
        }
    }

    $query = $pdo->query("SELECT k.TABLE_NAME, k.COLUMN_NAME, k.REFERENCED_TABLE_NAME, k.REFERENCED_COLUMN_NAME, r.DELETE_RULE
        FROM information_schema.KEY_COLUMN_USAGE k
        JOIN information_schema.REFERENTIAL_CONSTRAINTS r
            ON r.CONSTRAINT_SCHEMA = k.CONSTRAINT_SCHEMA AND r.TABLE_NAME = k.TABLE_NAME AND r.CONSTRAINT_NAME = k.CONSTRAINT_NAME
        WHERE k.TABLE_SCHEMA = DATABASE() AND k.REFERENCED_TABLE_SCHEMA = DATABASE()
        AND k.TABLE_NAME IN ('mascotas', 'mascota_fotos', 'solicitudes_adopcion')");
    $references = [];
    foreach ($query->fetchAll(PDO::FETCH_NUM) as $row) {
        $references[] = implode(':', $row);
    }
    return array_diff([
        'mascotas:refugio_id:refugios:id:SET NULL',
        'mascota_fotos:mascota_id:mascotas:id:CASCADE',
        'solicitudes_adopcion:mascota_id:mascotas:id:SET NULL',
    ], $references) ? 'partial' : 'ready';
}

function fase2Notice(string $schema): string
{
    return $schema === 'partial'
        ? 'El esquema de la base de datos está incompleto. No se pueden guardar cambios hasta completar la migración.'
        : 'Para habilitar refugios, galerías y solicitudes, sigue las instrucciones del README para preparar el esquema de la base de datos.';
}

function validTextLength(string $value, int $max): bool
{
    if (strlen($value) > 4 * $max) {
        return false;
    }
    $length = preg_match_all('/./us', $value);
    return $length !== false && $length <= $max;
}

function formText(array $post, string $key, string $label, int $max, array &$errors, bool $required = false): string
{
    $input = $post[$key] ?? '';
    if (!is_string($input)) {
        $errors[] = 'El campo «' . $label . '» no es válido.';
        return '';
    }
    $value = trim($input);
    if ($required && $value === '') {
        $errors[] = 'Completa el campo «' . $label . '».';
    } elseif (!validTextLength($value, $max) || str_contains($value, "\0")) {
        $errors[] = 'Revisa el campo «' . $label . '»: admite hasta ' . $max . ' caracteres de texto.';
    }
    return $value;
}

function publicPhoneNumber(string $value): ?string
{
    $number = preg_replace('/[\s().-]+/', '', $value);
    return preg_match('/\A\+?[0-9]{5,15}\z/', $number) ? $number : null;
}
