<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/pet-profile.php';
require_once __DIR__ . '/includes/adoption.php';

$id = petProfileId($_GET['id'] ?? null);
$pet = false;
if ($id !== null) {
    $petQuery = $pdo->prepare('SELECT * FROM mascotas WHERE id = :id');
    $petQuery->execute(['id' => $id]);
    $pet = $petQuery->fetch();
}

if (!$pet) {
    http_response_code(404);
    $pageTitle = 'Mascota no encontrada | MyPetHome';
    include __DIR__ . '/includes/header.php';
    ?>
    <div class="pet-profile">
        <section class="profile-not-found profile-shell" aria-labelledby="missing-title">
            <i class="ph ph-paw-print" aria-hidden="true"></i>
            <h1 id="missing-title">No encontramos esta mascota</h1>
            <p>La ficha ya no está disponible o el enlace no es correcto.</p>
            <a class="button button-primary" href="mascotas.php">Volver a mascotas</a>
        </section>
    </div>
    <?php
    include __DIR__ . '/includes/footer.php';
    return;
}

$name = $pet['nombre'];
$pageTitle = $name . ' | MyPetHome';
$profileUrl = 'mascota.php?id=' . $id;
$isAvailable = $pet['estado'] === 'Disponible';
$schema = fase2Schema($pdo, $columns);
$adoptionEnabled = $schema === 'ready';
$adoptionOpen = $isAvailable && $adoptionEnabled;
$adoptionValues = array_fill_keys([...array_keys(ADOPTION_FIELDS), 'vivienda'], '');
$adoptionErrors = [];
$adoptionStatus = '';
header('Cache-Control: no-store, private');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrf();
    if (!$adoptionEnabled) {
        http_response_code(503);
        $adoptionStatus = 'No se pudo enviar la solicitud porque el formulario no está disponible.';
    } elseif (!$adoptionOpen) {
        http_response_code(409);
        $adoptionStatus = 'Esta mascota ya no está recibiendo solicitudes.';
    } else {
        $retryAfter = adoptionRetryAfter();
        $adoptionValues = adoptionFields($_POST, $adoptionErrors);
        if ($retryAfter > 0) {
            http_response_code(429);
            header('Retry-After: ' . $retryAfter);
            $adoptionErrors[] = 'Has alcanzado el límite de intentos. Espera unos minutos e inténtalo de nuevo.';
        } elseif ($adoptionErrors) {
            http_response_code(422);
        } else {
            try {
                if (adoptionSave($pdo, $id, $adoptionValues)) {
                    $_SESSION['adoption_received'] = $id;
                    header('Location: ' . $profileUrl . '#adoption-title', true, 303);
                    exit;
                }
                http_response_code(409);
                $adoptionOpen = $isAvailable = false;
                $adoptionStatus = 'Esta mascota ya no está recibiendo solicitudes.';
                $petQuery->execute(['id' => $id]);
                $pet['estado'] = ($petQuery->fetch()['estado'] ?? 'No disponible');
            } catch (PDOException $exception) {
                error_log('MyPetHome: no se pudo confirmar una solicitud (' . $exception->getCode() . ').');
                http_response_code(500);
                $adoptionErrors[] = 'No se pudo confirmar la solicitud. Espera unos minutos antes de volver a intentarlo.';
            }
        }
    }
} elseif (($_SESSION['adoption_received'] ?? null) === $id) {
    unset($_SESSION['adoption_received']);
    $adoptionStatus = 'Tu solicitud se ha recibido. El equipo de adopción podrá ponerse en contacto contigo.';
}

$photos = petProfilePhotos($pdo, $pet, $columns['mascota_fotos'] ?? []);
$shelter = petProfileShelter($pdo, $pet, $columns['refugios'] ?? []);
$paragraphs = petProfileParagraphs($pet);

$query = $pdo->prepare(
    "SELECT id, nombre, especie, raza, edad, estado, imagen FROM mascotas
     WHERE estado = 'Disponible' AND id <> :id ORDER BY RAND() LIMIT 4"
);
$query->execute(['id' => $id]);
$relatedPets = $query->fetchAll();

$sexIcon = match ($pet['sexo']) {
    'Hembra' => 'ph ph-gender-female',
    'Macho' => 'ph ph-gender-male',
    default => 'ph ph-question',
};
$appearance = implode(' · ', array_filter([
    trim($pet['color'] ?? ''),
    trim($pet['tipo_pelo'] ?? ''),
], static fn(string $value): bool => $value !== ''));
[$houseTrained, , $trainingState] = petProfileFlag($pet['educado_en_casa'] ?? null);
$health = [];
foreach (['esterilizado' => 'Esterilizado/a', 'vacunado' => 'Vacunado/a', 'microchip' => 'Con microchip'] as $field => $label) {
    [$value, $icon, $state] = petProfileFlag($pet[$field] ?? null);
    if ($state !== 'unknown') {
        $health[] = [$icon, $label, $value, $state];
    }
}
$factColumns = [
    [
        'Raza' => [['ph ph-paw-print', '', trim($pet['raza']) ?: 'No indicada']],
        'Sexo' => [[$sexIcon, '', $pet['sexo'] ?: 'No indicado']],
        'Comportamiento' => [
            ['ph ph-star', 'Personalidad', trim($pet['personalidad'] ?? '')],
            ['ph ph-house', 'Educado en casa', $trainingState !== 'unknown' ? $houseTrained : ''],
        ],
    ],
    [
        'Rasgos físicos' => [
            ['ph ph-calendar-blank', 'Edad', petProfileAge((int)$pet['edad'])],
            ['ph ph-ruler', 'Tamaño', $pet['tamano']],
            ['ph ph-palette', 'Color / Tipo de pelo', $appearance],
        ],
        'Salud' => $health,
    ],
];
$compatibility = [
    ['compatible_ninos', 'Niños', 'ph ph-baby'],
    ['compatible_perros', 'Perros', 'ph ph-dog'],
    ['compatible_gatos', 'Gatos', 'ph ph-cat'],
    ['compatible_otros_animales', 'Otros animales', 'ph ph-paw-print'],
];

$shelterLocation = trim($shelter['ubicacion'] ?? '');
$shelterEmail = trim($shelter['email_publico'] ?? '');
$shelterEmailUrl = filter_var($shelterEmail, FILTER_VALIDATE_EMAIL)
    ? 'mailto:' . str_replace('%40', '@', rawurlencode($shelterEmail)) : '';
$shelterPhone = trim($shelter['telefono_publico'] ?? '');
$shelterNumber = publicPhoneNumber($shelterPhone);
$shelterPhoneUrl = $shelterNumber !== null ? 'tel:' . $shelterNumber : '';
$shelterVisits = trim($shelter['nota_visitas'] ?? '');

include __DIR__ . '/includes/header.php';
?>
<div class="pet-profile" data-pet-profile data-pet-id="<?= e($id) ?>">
    <section class="profile-gallery" data-gallery aria-label="Fotos de <?= e($name) ?>">
        <div class="profile-gallery-stage">
            <div class="profile-gallery-track">
                <?php foreach ($photos as $index => $photo): ?>
                    <div class="profile-gallery-photo" data-gallery-photo<?= $index !== 0 ? ' hidden aria-hidden="true"' : '' ?>>
                        <img src="<?= e($photo['src']) ?>" alt="<?= e($photo['alt']) ?>" referrerpolicy="no-referrer" decoding="async"<?= $index === 0 ? ' fetchpriority="high"' : ' loading="lazy"' ?>>
                    </div>
                <?php endforeach; ?>
                <?php if (count($photos) > 1): ?>
                    <div class="profile-gallery-photo is-previous" data-gallery-repeat hidden aria-hidden="true">
                        <img alt="" loading="lazy" decoding="async" referrerpolicy="no-referrer">
                    </div>
                <?php endif; ?>
                <div class="profile-gallery-empty" data-gallery-empty<?= $photos ? ' hidden' : '' ?>>
                    <i class="ph ph-paw-print" aria-hidden="true"></i>
                    <p>No hay fotos disponibles</p>
                </div>
                <button class="profile-icon-button profile-gallery-expand" type="button" data-gallery-expand hidden aria-haspopup="dialog" aria-label="Ampliar foto" title="Ampliar foto">
                    <i class="ph ph-arrows-out-simple" aria-hidden="true"></i>
                </button>
            </div>
            <button class="profile-icon-button profile-gallery-previous" type="button" data-gallery-previous hidden aria-label="Foto anterior" title="Foto anterior">
                <i class="ph ph-caret-left" aria-hidden="true"></i>
            </button>
            <button class="profile-icon-button profile-gallery-next" type="button" data-gallery-next hidden aria-label="Foto siguiente" title="Foto siguiente">
                <i class="ph ph-caret-right" aria-hidden="true"></i>
            </button>
        </div>
        <div class="profile-gallery-dots" data-gallery-dots hidden role="group" aria-label="Elegir foto"></div>
        <p class="sr-only" role="status" data-gallery-status></p>
    </section>

    <div class="profile-shell profile-content">
        <a class="profile-back" href="mascotas.php"><span aria-hidden="true">←</span> Volver a mascotas</a>
        <div class="profile-layout">
            <article class="profile-information" aria-labelledby="pet-name">
                <div class="profile-heading">
                    <div class="profile-identity">
                        <h1 id="pet-name"><?= e($name) ?></h1>
                        <p class="profile-location">
                            <span class="profile-kicker">Ubicación actual</span>
                            <span><i class="ph ph-map-pin" aria-hidden="true"></i> <?= e(trim($pet['ubicacion']) ?: 'No indicada') ?></span>
                        </p>
                    </div>
                    <button class="button profile-share" type="button" data-profile-share hidden>
                        <i class="ph ph-export" aria-hidden="true"></i> Compartir
                    </button>
                </div>
                <div class="profile-share-fallback" data-profile-share-fallback hidden>
                    <label for="profile-link">Enlace de la ficha</label>
                    <input id="profile-link" type="url" readonly>
                </div>
                <p class="profile-feedback" role="status" data-profile-share-feedback></p>

                <div class="profile-facts">
                    <?php foreach ($factColumns as $groups): ?>
                        <div class="profile-fact-column">
                            <?php foreach ($groups as $heading => $rows): ?>
                                <?php $rows = array_filter($rows, static fn(array $row): bool => $row[2] !== ''); ?>
                                <section>
                                    <h2 class="profile-kicker"><?= e($heading) ?></h2>
                                    <?php if ($rows): ?>
                                        <ul class="profile-fact-list">
                                            <?php foreach ($rows as $row): ?>
                                                <?php [$icon, $label, $value] = $row; ?>
                                                <li>
                                                    <i class="<?= e($icon) ?>" data-state="<?= e($row[3] ?? '') ?>" aria-hidden="true"></i>
                                                    <span><?php if ($label !== ''): ?><strong><?= e($label) ?>:</strong> <?php endif; ?><?= e($value) ?></span>
                                                </li>
                                            <?php endforeach; ?>
                                        </ul>
                                    <?php else: ?>
                                        <p class="profile-empty-text">Sin datos registrados.</p>
                                    <?php endif; ?>
                                </section>
                            <?php endforeach; ?>
                        </div>
                    <?php endforeach; ?>
                </div>

                <section class="profile-compatibility" aria-labelledby="compatibility-title">
                    <h2 id="compatibility-title">Compatibilidad de <?= e($name) ?></h2>
                    <ul class="profile-compatibility-grid">
                        <?php foreach ($compatibility as [$field, $label, $icon]): ?>
                            <?php [$value, $badge, $state] = petProfileFlag($pet[$field] ?? null); ?>
                            <li class="profile-compatibility-card">
                                <i class="profile-compatibility-badge <?= e($badge) ?>" data-state="<?= e($state) ?>" aria-hidden="true"></i>
                                <i class="profile-compatibility-icon <?= e($icon) ?>" aria-hidden="true"></i>
                                <strong><?= e($label) ?></strong>
                                <span><?= e($value) ?></span>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                </section>

                <section class="profile-story" aria-labelledby="story-title">
                    <h2 id="story-title">Conoce a <?= e($name) ?></h2>
                    <?php if ($paragraphs): ?>
                        <?php foreach ($paragraphs as $paragraph): ?>
                            <p><?= e($paragraph) ?></p>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <p class="profile-empty-text">Aún no hay una historia publicada.</p>
                    <?php endif; ?>
                </section>
            </article>

            <aside class="profile-sidebar" aria-label="Adopción y refugio">
                <section class="profile-adoption" aria-labelledby="adoption-title">
                    <p class="profile-adoption-status"><?= e($pet['estado']) ?></p>
                    <?php if ($isAvailable): ?>
                        <h2 id="adoption-title">¿Pensando en adoptar a <?= e($name) ?>?</h2>
                        <?php if ($adoptionOpen): ?>
                            <a class="button profile-adoption-action" href="#solicitar-adopcion" data-adoption-open>Solicitar adopción</a>
                        <?php else: ?>
                            <p>Las solicitudes en línea no están disponibles en esta ficha.</p>
                        <?php endif; ?>
                    <?php else: ?>
                        <h2 id="adoption-title">Estado de la adopción</h2>
                        <p>Esta mascota no está recibiendo solicitudes.</p>
                    <?php endif; ?>
                    <a class="button profile-adoption-guide" href="index.php#como-funciona">Cómo funciona la adopción</a>
                    <p class="profile-feedback" role="status"><?= e($adoptionStatus) ?></p>
                    <?php if ($adoptionErrors): ?>
                        <p class="profile-feedback"><a class="profile-feedback-link" href="#solicitar-adopcion">Revisar el formulario</a></p>
                    <?php endif; ?>
                </section>

                <section class="profile-shelter" aria-labelledby="shelter-title">
                    <i class="ph ph-house-line profile-shelter-icon" aria-hidden="true"></i>
                    <h2 id="shelter-title"><?= e($shelter['nombre'] ?? 'Refugio') ?></h2>
                    <?php if (!$shelter): ?>
                        <p>Aún no se ha publicado el refugio de esta mascota.</p>
                    <?php else: ?>
                        <?php if ($shelterLocation || $shelterEmailUrl || $shelterPhoneUrl): ?>
                            <ul class="profile-shelter-contacts">
                                <?php if ($shelterLocation !== ''): ?>
                                    <li><i class="ph ph-map-pin" aria-hidden="true"></i> <span><?= e($shelterLocation) ?></span></li>
                                <?php endif; ?>
                                <?php if ($shelterEmailUrl !== ''): ?>
                                    <li><i class="ph ph-envelope-simple" aria-hidden="true"></i> <a href="<?= e($shelterEmailUrl) ?>"><?= e($shelterEmail) ?></a></li>
                                <?php endif; ?>
                                <?php if ($shelterPhoneUrl !== ''): ?>
                                    <li><i class="ph ph-phone" aria-hidden="true"></i> <a href="<?= e($shelterPhoneUrl) ?>"><?= e($shelterPhone) ?></a></li>
                                <?php endif; ?>
                            </ul>
                        <?php elseif ($shelterVisits === ''): ?>
                            <p>No hay datos de contacto publicados.</p>
                        <?php endif; ?>
                        <?php if ($shelterVisits !== ''): ?>
                            <p class="profile-shelter-note"><?= e($shelterVisits) ?></p>
                        <?php endif; ?>
                    <?php endif; ?>
                </section>

                <?php include __DIR__ . '/includes/local-partner-card.php'; ?>
            </aside>
        </div>

        <?php if ($adoptionOpen): ?>
            <section class="profile-adoption-panel" id="solicitar-adopcion" aria-labelledby="adoption-dialog-title"<?= $adoptionErrors ? ' data-adoption-reopen' : '' ?>>
                <div class="profile-dialog-heading">
                    <div>
                        <p class="profile-kicker">Adopción</p>
                        <h2 id="adoption-dialog-title">Solicitar adopción de <?= e($name) ?></h2>
                    </div>
                    <button class="profile-icon-button profile-dialog-close" type="button" data-dialog-close hidden aria-label="Cerrar formulario" title="Cerrar formulario">
                        <i class="ph ph-x" aria-hidden="true"></i>
                    </button>
                </div>
                <p class="profile-adoption-notice" id="adoption-privacy">El equipo de adopción de MyPetHome usará estos datos para revisar tu solicitud y contactarte. Tus datos de contacto no se publicarán.</p>
                <?php if ($adoptionErrors): ?>
                    <div class="profile-adoption-errors" role="alert" tabindex="-1" data-adoption-errors>
                        <ul><?php foreach ($adoptionErrors as $error): ?><li><?= e($error) ?></li><?php endforeach; ?></ul>
                    </div>
                <?php endif; ?>
                <form class="profile-adoption-form" method="post" action="<?= e($profileUrl) ?>#solicitar-adopcion" aria-describedby="adoption-privacy">
                    <?= csrfField() ?>
                    <label>Nombre
                        <input type="text" name="nombre" required maxlength="<?= ADOPTION_FIELDS['nombre'][1] ?>" autocomplete="name" value="<?= e($adoptionValues['nombre']) ?>">
                    </label>
                    <label>Correo electrónico
                        <input type="email" name="email" required maxlength="<?= ADOPTION_FIELDS['email'][1] ?>" autocomplete="email" value="<?= e($adoptionValues['email']) ?>">
                    </label>
                    <label><span>Teléfono <small>(opcional)</small></span>
                        <input type="tel" name="telefono" maxlength="<?= ADOPTION_FIELDS['telefono'][1] ?>" autocomplete="tel" value="<?= e($adoptionValues['telefono']) ?>">
                    </label>
                    <label>Vivienda
                        <select name="vivienda" required>
                            <option value="" disabled<?= $adoptionValues['vivienda'] === '' ? ' selected' : '' ?>>Elige una opción</option>
                            <?php foreach (ADOPTION_HOUSING as $value => $label): ?>
                                <option value="<?= e($value) ?>"<?= $adoptionValues['vivienda'] === $value ? ' selected' : '' ?>><?= e($label) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </label>
                    <label class="profile-wide-field"><span>Mensaje <small>(opcional)</small></span>
                        <textarea name="mensaje" rows="3" maxlength="<?= ADOPTION_FIELDS['mensaje'][1] ?>" placeholder="Cuéntanos un poco sobre ti"><?= e($adoptionValues['mensaje']) ?></textarea>
                    </label>
                    <div class="profile-wide-field profile-form-actions">
                        <a class="button button-outline" href="#adoption-title" data-dialog-close>Cancelar</a>
                        <button class="button button-primary" type="submit">Enviar solicitud</button>
                    </div>
                </form>
            </section>
        <?php endif; ?>

        <?php if ($relatedPets): ?>
            <section class="profile-related" aria-labelledby="related-title">
                <div class="profile-related-heading">
                    <h2 id="related-title">Más mascotas disponibles</h2>
                    <a class="text-link" href="mascotas.php" aria-label="Ver todas las mascotas">Ver todas <span aria-hidden="true">→</span></a>
                </div>
                <div class="pet-grid profile-related-grid">
                    <?php
                    $cardForProfile = true;
                    $cardArched = false;
                    foreach ($relatedPets as $cardPet) {
                        include __DIR__ . '/includes/pet-card.php';
                    }
                    ?>
                </div>
            </section>
        <?php endif; ?>
    </div>

    <?php if ($photos): ?>
        <dialog class="profile-dialog profile-lightbox" data-photo-dialog aria-labelledby="photo-dialog-title">
            <div class="profile-dialog-heading">
                <h2 id="photo-dialog-title">Fotos de <?= e($name) ?></h2>
                <button class="profile-icon-button profile-dialog-close" type="button" data-dialog-close autofocus aria-label="Cerrar visor" title="Cerrar visor">
                    <i class="ph ph-x" aria-hidden="true"></i>
                </button>
            </div>
            <img alt="" referrerpolicy="no-referrer" data-lightbox-photo>
            <div class="profile-lightbox-controls" data-lightbox-controls hidden>
                <button class="profile-icon-button profile-gallery-previous" type="button" data-lightbox-previous aria-label="Foto anterior" title="Foto anterior">
                    <i class="ph ph-caret-left" aria-hidden="true"></i>
                </button>
                <p role="status" data-lightbox-status></p>
                <button class="profile-icon-button profile-gallery-next" type="button" data-lightbox-next aria-label="Foto siguiente" title="Foto siguiente">
                    <i class="ph ph-caret-right" aria-hidden="true"></i>
                </button>
            </div>
        </dialog>
    <?php endif; ?>

</div>
<?php include __DIR__ . '/includes/footer.php'; ?>
