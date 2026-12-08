<?php
$basics = ['nombre' => ['Nombre', 100, true], 'raza' => ['Raza', 100, false], 'ubicacion' => ['Ubicación', 120, true]];
$basicSelects = ['especie' => 'Especie', 'sexo' => 'Sexo', 'tamano' => 'Tamaño', 'estado' => 'Estado'];
$flagOptions = ['' => 'Desconocido', 1 => 'Sí', 0 => 'No'];
$flagGroups = [
    'Comportamiento' => ['educado_en_casa'],
    'Salud' => ['vacunado', 'esterilizado', 'microchip'],
    'Compatibilidad' => ['compatible_ninos', 'compatible_perros', 'compatible_gatos', 'compatible_otros_animales'],
];
?>
<fieldset class="editor-section">
    <legend>Datos básicos</legend>
    <div class="form-grid">
        <?php foreach ($basics as $key => [$label, $limit, $required]): ?>
            <label><?= e($label) ?><input name="<?= e($key) ?>" maxlength="<?= $limit ?>" value="<?= e($data[$key]) ?>"<?= $required ? ' required' : '' ?>></label>
        <?php endforeach; ?>
        <label>Edad (años)<input name="edad" type="number" min="0" max="40" required value="<?= e($data['edad']) ?>"></label>
        <?php foreach ($basicSelects as $key => $label): ?>
            <label><?= e($label) ?>
                <select name="<?= e($key) ?>">
                    <?php foreach (PET_EDITOR_OPTIONS[$key] as $option): ?>
                        <option value="<?= e($option) ?>"<?= $data[$key] === $option ? ' selected' : '' ?>><?= e($option === '' ? 'Sin especificar' : $option) ?></option>
                    <?php endforeach; ?>
                </select>
            </label>
        <?php endforeach; ?>
        <label class="field-wide">Descripción breve<textarea name="descripcion" rows="4" maxlength="2000"><?= e($data['descripcion']) ?></textarea></label>
        <?php if ($advanced): ?>
            <label class="field-wide">Historia ampliada («Conoce a…»)<textarea name="historia" rows="5" maxlength="<?= PET_EDITOR_EXTRA['historia'][1] ?>"><?= e($data['historia']) ?></textarea></label>
        <?php endif; ?>
    </div>
</fieldset>

<?php if ($advanced): ?>
    <fieldset class="editor-section">
        <legend>Rasgos físicos</legend>
        <div class="form-grid">
            <?php foreach (['color', 'tipo_pelo'] as $key): ?>
                <label><?= e(PET_EDITOR_EXTRA[$key][0]) ?><input name="<?= e($key) ?>" maxlength="<?= PET_EDITOR_EXTRA[$key][1] ?>" value="<?= e($data[$key]) ?>"></label>
            <?php endforeach; ?>
        </div>
    </fieldset>
    <?php foreach ($flagGroups as $title => $group): ?>
        <fieldset class="editor-section">
            <legend><?= e($title) ?></legend>
            <div class="form-grid">
                <?php if ($title === 'Comportamiento'): ?>
                    <label>Personalidad / carácter
                        <input name="personalidad" maxlength="<?= PET_EDITOR_EXTRA['personalidad'][1] ?>" value="<?= e($data['personalidad']) ?>" placeholder="Por ejemplo: cariñosa, juguetona">
                    </label>
                <?php endif; ?>
                <?php foreach ($group as $key): ?>
                    <label><?= e(PET_EDITOR_FLAGS[$key]) ?>
                        <select name="<?= e($key) ?>">
                            <?php foreach ($flagOptions as $value => $label): ?>
                                <option value="<?= e((string)$value) ?>"<?= $data[$key] === (string)$value ? ' selected' : '' ?>><?= e($label) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </label>
                <?php endforeach; ?>
            </div>
        </fieldset>
    <?php endforeach; ?>
    <fieldset class="editor-section">
        <legend>Refugio</legend>
        <div class="form-grid">
            <label>Refugio actual
                <select name="refugio_id">
                    <option value="">Sin refugio asignado</option>
                    <?php foreach ($refugios as $refugio): ?>
                        <option value="<?= e((string)$refugio['id']) ?>"<?= $data['refugio_id'] === (string)$refugio['id'] ? ' selected' : '' ?>><?= e($refugio['nombre'] . ($refugio['ubicacion'] ? ' · ' . $refugio['ubicacion'] : '')) ?></option>
                    <?php endforeach; ?>
                </select>
            </label>
            <p class="editor-hint editor-refuge-link"><a class="text-link" href="refugios.php">Gestionar refugios</a><br>Guarda la ficha antes de salir para no perder cambios.</p>
        </div>
    </fieldset>
<?php endif; ?>

<fieldset class="editor-section">
    <legend>Imágenes</legend>
    <?php if ($serverLimitsGallery): ?>
        <p class="notice phase-notice">Tu PHP tiene límites de subida inferiores a los de la galería. Consulta los ajustes en el README si un archivo o lote no cabe.</p>
    <?php endif; ?>
    <div class="form-grid">
        <?php if ($editing && $coverUrl !== null): ?>
            <figure class="editor-current-cover field-wide">
                <img src="<?= e($coverUrl) ?>" alt="Imagen principal actual" referrerpolicy="no-referrer">
                <figcaption>Imagen principal actual</figcaption>
            </figure>
        <?php endif; ?>
        <label class="field-wide">Imagen principal
            <input type="file" name="imagen" accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp" data-image-input aria-describedby="cover-hint">
            <span id="cover-hint" class="editor-hint">JPG, PNG o WEBP, hasta 5 MB.<?= $editing ? ' Si no eliges otra, se conserva la actual.' : '' ?></span>
            <img class="image-preview" data-image-preview alt="Vista previa de la nueva imagen">
        </label>
        <?php if ($advanced): ?>
            <label class="field-wide">Añadir fotos a la galería
                <input type="file" name="galeria[]" multiple accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp" aria-describedby="gallery-hint">
                <span id="gallery-hint" class="editor-hint">Hasta <?= PET_GALLERY_LIMIT ?> fotos adicionales en total, de hasta 5 MB cada una (JPG, PNG o WEBP).</span>
            </label>
            <?php if ($gallery): ?>
                <div class="field-wide">
                    <p class="editor-hint">Fotos actuales. Las marcadas se quitarán al guardar.</p>
                    <ul class="editor-gallery">
                        <?php foreach ($gallery as $position => $photo): ?>
                            <?php $url = petProfilePhotoUrl($photo['imagen']); ?>
                            <li>
                                <?php if ($url !== null): ?>
                                    <img src="<?= e($url) ?>" alt="<?= e($photo['texto_alternativo'] ?: 'Foto de galería ' . ($position + 1)) ?>" loading="lazy" referrerpolicy="no-referrer">
                                <?php else: ?>
                                    <span class="editor-missing-photo">Foto no disponible</span>
                                <?php endif; ?>
                                <label class="editor-photo-remove"><input type="checkbox" name="quitar_fotos[]" value="<?= e((string)$photo['id']) ?>"<?= in_array((string)$photo['id'], $removeIds, true) ? ' checked' : '' ?>> Quitar foto <?= $position + 1 ?></label>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            <?php endif; ?>
        <?php endif; ?>
    </div>
</fieldset>
