<?php
$cardStatus = trim((string)($cardPet['estado'] ?? ''));
$normalizedCardStatus = function_exists('mb_strtolower')
    ? mb_strtolower($cardStatus, 'UTF-8')
    : strtolower($cardStatus);
$cardStatusClass = match ($normalizedCardStatus) {
    'disponible' => 'pet-status--available',
    'en proceso' => 'pet-status--pending',
    'adoptada' => 'pet-status--adopted',
    default => 'pet-status--other',
};

if ($cardForProfile) {
    $cardAge = petProfileAge((int)$cardPet['edad']);
    $cardImage = petProfilePhotoUrl($cardPet['imagen']);
} else {
    $age = (int)$cardPet['edad'];
    $seniorAge = match ($cardPet['especie']) {
        'Gato' => 11,
        'Perro' => 8,
        default => null,
    };
    $cardAge = match (true) {
        $seniorAge === null => $age > 0 ? $age . ($age === 1 ? ' año' : ' años') : 'Menos de 1 año',
        $age < 1 => 'Cachorro',
        $age < 3 => 'Joven',
        $seniorAge !== null && $age < $seniorAge => 'Adulto',
        default => 'Sénior',
    };
    $cardImage = imageUrl($cardPet['imagen']);
}
?>
<a class="pet-card" href="mascota.php?id=<?= e((string)$cardPet['id']) ?>">
    <div class="pet-image">
        <?php if ($cardImage !== null): ?>
            <img src="<?= e($cardImage) ?>" alt="<?= e($cardPet['nombre']) ?>" loading="lazy" decoding="async" referrerpolicy="no-referrer" data-pet-photo>
        <?php endif; ?>
        <span class="pet-card-photo-empty" data-photo-empty<?= $cardImage !== null ? ' hidden' : '' ?>>No hay fotos disponibles</span>
    </div>
    <div class="pet-meta">
        <div class="pet-card-heading">
            <div>
                <h3><?= e($cardPet['nombre']) ?></h3>
                <?php if ($cardAge !== ''): ?><p class="pet-age"><?= e($cardAge) ?></p><?php endif; ?>
            </div>
            <span class="pet-status <?= e($cardStatusClass) ?>"><?= e($cardStatus) ?></span>
        </div>
        <p class="pet-summary"><?= e($cardPet['especie']) ?><?= $cardPet['raza'] ? ' · ' . e($cardPet['raza']) : '' ?></p>
        <span class="pet-card-cta">Conocer más <span aria-hidden="true">→</span></span>
    </div>
</a>
