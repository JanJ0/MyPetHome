<?php
require_once __DIR__ . '/includes/auth.php';

$pageTitle = 'MyPetHome';

$availablePetsQuery = $pdo->prepare(
    "SELECT id, nombre, especie, edad, sexo, imagen
     FROM mascotas
     WHERE estado = 'Disponible'
     ORDER BY fecha_registro DESC
     LIMIT 3"
);
$availablePetsQuery->execute();
$availablePets = $availablePetsQuery->fetchAll();
$availablePetsCountQuery = $pdo->query("SELECT COUNT(*) FROM mascotas WHERE estado = 'Disponible'");
$availablePetsCount = (int) $availablePetsCountQuery->fetchColumn();

include __DIR__ . '/includes/header.php';
?>

<section class="home-hero" aria-labelledby="home-title">
    <img class="home-edge-art" src="assets/images/home/botanical-edge.png" width="103" height="294" alt="" aria-hidden="true">
    <div class="home-shell home-hero-inner">
        <div class="home-copy">
            <div class="home-eyebrow">
                <span>ADOPTA CON RESPONSABILIDAD</span>
                <img src="assets/images/home/eyebrow-sparkle.png" width="20" height="24" alt="" aria-hidden="true">
            </div>
            <h1 id="home-title">Un hogar cambia<br>dos vidas.</h1>
            <p class="home-intro">Encuentra a tu compañero ideal entre cientos de animales que esperan una segunda oportunidad. Un proceso de adopción transparente, guiado y lleno de amor.</p>

            <form class="home-search" action="mascotas.php" method="get" role="search" aria-label="Buscar mascotas en adopción">
                <label class="home-search-type">
                    <span>¿Qué buscas?</span>
                    <select name="tipo">
                        <option value="Perro">Perros</option>
                        <option value="Gato">Gatos</option>
                        <option value="Otro">Otro</option>
                        <option value="">Todos</option>
                    </select>
                </label>
                <label class="home-search-location">
                    <span>Ubicación</span>
                    <input name="ubicacion" type="text" placeholder="San Juan, PR" autocomplete="address-level2">
                </label>
                <button class="home-button home-button-solid" type="submit">Buscar</button>
            </form>

            <div class="home-actions">
                <a class="home-button home-button-solid" href="mascotas.php">Explorar mascotas <span class="home-arrow" aria-hidden="true"></span></a>
                <a class="home-button home-button-outline" href="#como-funciona">Saber más</a>
            </div>
        </div>

        <div class="home-art">
            <img class="home-dog" src="assets/images/hero/golden-retriever-portrait.jpg" width="500" height="647" alt="Golden retriever" fetchpriority="high">
            <img class="home-artwork" src="assets/images/home/hero-artwork.png" width="466" height="417" alt="Marco de adopción">
        </div>
    </div>
</section>

<section class="home-steps" id="como-funciona" aria-labelledby="steps-title">
    <div class="home-shell">
        <div class="home-steps-heading">
            <h2 id="steps-title">Cómo funciona</h2>
            <p>Adopta en cuatro sencillos pasos.</p>
        </div>
        <ol class="home-steps-list">
            <li class="home-step">
                <div class="home-step-heading">
                    <img src="assets/images/home/step-explore.png" width="51" height="52" alt="" aria-hidden="true">
                    <h3>01 / Explora</h3>
                </div>
                <p>Busca entre los perfiles de<br class="home-desktop-break"> animales que esperan un hogar.</p>
            </li>
            <li class="home-step">
                <div class="home-step-heading">
                    <img src="assets/images/home/step-meet.png" width="52" height="52" alt="" aria-hidden="true">
                    <h3>02 / Conoce</h3>
                </div>
                <p>Visítale y descubre si hay<br class="home-desktop-break"> esa conexión especial.</p>
            </li>
            <li class="home-step">
                <div class="home-step-heading">
                    <img src="assets/images/home/step-contact.png" width="52" height="52" alt="" aria-hidden="true">
                    <h3>03 / Contacta</h3>
                </div>
                <p>Inicia el proceso y resuelve<br class="home-desktop-break"> todas tus dudas.</p>
            </li>
            <li class="home-step">
                <div class="home-step-heading">
                    <img src="assets/images/home/step-adopt.png" width="51" height="52" alt="" aria-hidden="true">
                    <h3>04 / Adopta</h3>
                </div>
                <p>¡Dale la bienvenida a tu<br class="home-desktop-break"> nuevo mejor amigo!</p>
            </li>
        </ol>
    </div>
</section>

<section class="home-available" aria-labelledby="available-title">
    <div class="home-shell">
        <div class="home-available-heading">
            <h2 id="available-title">Mascotas disponibles</h2>
            <a class="home-available-heading-link" href="mascotas.php" aria-label="Ver todas las mascotas">Ver todas <span aria-hidden="true">›</span></a>
        </div>

        <?php if ($availablePets): ?>
            <div class="home-available-grid">
                <?php foreach ($availablePets as $availablePet): ?>
                    <?php
                    $availableAge = (int) $availablePet['edad'];
                    $seniorAge = match ($availablePet['especie']) {
                        'Gato' => 11,
                        'Perro' => 8,
                        default => null,
                    };
                    $availableAgeLabel = match (true) {
                        $seniorAge === null => $availableAge > 0 ? $availableAge . ($availableAge === 1 ? ' año' : ' años') : 'Menos de 1 año',
                        $availableAge < 1 => 'Cachorro',
                        $availableAge < 3 => 'Joven',
                        $seniorAge !== null && $availableAge < $seniorAge => 'Adulto',
                        default => 'Sénior',
                    };
                    $availableSex = $availablePet['sexo'] ?: 'No indicado';
                    $availableImage = imageUrl($availablePet['imagen']);
                    ?>
                    <a class="home-available-card" href="mascota.php?id=<?= e((string) $availablePet['id']) ?>">
                        <div class="home-available-image">
                            <?php if ($availableImage !== null): ?>
                                <img src="<?= e($availableImage) ?>" alt="<?= e($availablePet['nombre']) ?>" loading="lazy" decoding="async" referrerpolicy="no-referrer" data-pet-photo>
                            <?php endif; ?>
                            <span class="pet-card-photo-empty" data-photo-empty<?= $availableImage !== null ? ' hidden' : '' ?>>No hay fotos disponibles</span>
                        </div>
                        <div class="home-available-meta">
                            <h3><?= e($availablePet['nombre']) ?></h3>
                            <p><?= e($availableSex) ?> · <?= e($availableAgeLabel) ?></p>
                        </div>
                    </a>
                <?php endforeach; ?>

                <a class="home-available-more" href="mascotas.php">
                    <span class="home-available-more-pictures" aria-hidden="true">
                        <?php foreach (array_slice($availablePets, 0, 3) as $morePet): ?>
                            <?php $moreImage = imageUrl($morePet['imagen']); ?>
                            <span class="home-pet-avatar">
                                <?php if ($moreImage !== null): ?>
                                    <img src="<?= e($moreImage) ?>" alt="" loading="lazy" data-pet-photo>
                                <?php endif; ?>
                                <span class="pet-card-photo-empty" data-photo-empty<?= $moreImage !== null ? ' hidden' : '' ?>>—</span>
                            </span>
                        <?php endforeach; ?>
                    </span>
                    <?php $availableRemaining = max(0, $availablePetsCount - count($availablePets)); ?>
                    <strong><?= $availableRemaining > 0 ? e((string) $availableRemaining) . ' mascotas más<br>en MyPetHome' : 'Descubre todas<br>en MyPetHome' ?></strong>
                    <span class="home-available-more-button">Ver todas <span aria-hidden="true">→</span></span>
                </a>
            </div>
        <?php else: ?>
            <div class="home-available-empty">
                <p>Ahora mismo no hay mascotas disponibles.</p>
                <a class="home-button home-button-outline" href="mascotas.php">Ver mascotas</a>
            </div>
        <?php endif; ?>
    </div>
</section>

<section class="home-about" id="sobre-nosotros" aria-labelledby="about-title">
    <div class="home-shell home-about-inner">
        <div>
            <p class="home-section-label">SOBRE NOSOTROS</p>
            <h2 id="about-title">Cada adopción es un nuevo comienzo.</h2>
        </div>
        <div>
            <p>En MyPetHome acercamos a los animales que buscan una segunda oportunidad a personas dispuestas a darles un hogar. Te acompañamos en una adopción responsable, transparente y llena de cariño.</p>
            <div class="home-about-actions">
                <a class="home-button home-button-outline" href="mascotas.php">Conoce a las mascotas</a>
                <a class="home-button home-button-outline" href="sobre-nosotros.php">Más sobre nosotros <span class="home-arrow" aria-hidden="true"></span></a>
            </div>
        </div>
    </div>
</section>

<?php include __DIR__ . '/includes/footer.php'; ?>
