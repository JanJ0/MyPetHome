<?php
$partnerLocation = trim((string)($pet['ubicacion'] ?? ''));
$partnerDisplayLocation = $partnerLocation !== '' ? $partnerLocation : 'tu zona';
$partnerBusinessByCity = [
    'san juan' => 'Patitas del Viejo San Juan',
    'bayamón' => 'Clínica Vet Isla Norte, Bayamón',
    'bayamon' => 'Clínica Vet Isla Norte, Bayamón',
    'ponce' => 'Huellitas del Sur, Ponce',
    'caguas' => 'Pet Bienestar Caguas',
];
$partnerBusiness = 'Clínica Veterinaria y Pet Shop ' . $partnerDisplayLocation;
foreach ($partnerBusinessByCity as $city => $business) {
    if (preg_match('/(?:^|[,\s])' . preg_quote($city, '/') . '(?:$|[,\s])/iu', $partnerLocation)) {
        $partnerBusiness = $business;
        break;
    }
}
?>
<section class="profile-partner" aria-labelledby="local-partner-title">
    <p class="profile-partner-badge"><i class="ph ph-sparkle" aria-hidden="true"></i> Aliado local</p>
    <i class="ph ph-gift profile-partner-icon" aria-hidden="true"></i>
    <h2 id="local-partner-title">¿Listo para recibir a <?= e($name) ?>?</h2>
    <p class="profile-partner-copy">Obtén un 15% de descuento en su primera evaluación veterinaria o kit de bienvenida con nuestro aliado en <?= e($partnerDisplayLocation) ?>.</p>
    <button class="button profile-partner-action" type="button" data-local-partner-open aria-haspopup="dialog" aria-controls="local-partner-dialog">Ver beneficio</button>
    <p class="profile-partner-note">Espacio patrocinado <span aria-hidden="true">•</span> Ayuda a mantener esta plataforma</p>
</section>

<dialog id="local-partner-dialog" class="profile-dialog profile-partner-dialog" data-local-partner-dialog aria-labelledby="local-partner-dialog-title" aria-describedby="local-partner-dialog-description">
    <div class="profile-dialog-heading">
        <div class="profile-partner-dialog-title-wrap">
            <p class="profile-partner-badge"><i class="ph ph-sparkle" aria-hidden="true"></i> Aliado local · <?= e($partnerDisplayLocation) ?></p>
            <h2 id="local-partner-dialog-title"><?= e($partnerBusiness) ?></h2>
        </div>
        <button class="profile-icon-button profile-dialog-close" type="button" data-dialog-close autofocus aria-label="Cerrar beneficio" title="Cerrar beneficio">
            <i class="ph ph-x" aria-hidden="true"></i>
        </button>
    </div>
    <p id="local-partner-dialog-description" class="profile-partner-dialog-copy">15% de descuento en primera consulta o accesorios esenciales al presentar tu solicitud de adopción.</p>
    <div class="profile-partner-code" aria-label="Código de descuento">
        <code>ADOPTA15</code>
        <button class="button button-outline" type="button" data-partner-copy aria-label="Copiar código ADOPTA15">
            <i class="ph ph-copy" aria-hidden="true"></i> Copiar código
        </button>
    </div>
    <p class="profile-partner-copy-feedback" role="status" aria-live="polite" data-partner-copy-feedback></p>
    <p class="profile-partner-contact">¿Tienes un negocio de mascotas y quieres apoyar la plataforma? <a href="mailto:hola@mypethome.es">Contáctanos</a>.</p>
</dialog>
