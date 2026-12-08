<?php
require_once __DIR__ . '/includes/auth.php';

$pageTitle = 'Mascotas disponibles | MyPetHome';
$type = trim($_GET['tipo'] ?? '');
$location = trim($_GET['ubicacion'] ?? '');
$keyword = trim($_GET['q'] ?? '');
$status = trim($_GET['estado'] ?? 'Disponible');
$page = max(1, (int)($_GET['pagina'] ?? 1));
$perPage = 9;

$conditions = [];
$params = [];
if ($type !== '') {
    $conditions[] = 'especie = :tipo';
    $params['tipo'] = $type;
}
if ($location !== '') {
    $conditions[] = 'ubicacion LIKE :ubicacion';
    $params['ubicacion'] = '%' . $location . '%';
}
if ($keyword !== '') {
    $conditions[] = '(nombre LIKE :q_nombre OR raza LIKE :q_raza OR descripcion LIKE :q_descripcion)';
    $params['q_nombre'] = '%' . $keyword . '%';
    $params['q_raza'] = '%' . $keyword . '%';
    $params['q_descripcion'] = '%' . $keyword . '%';
}
if ($status !== '') {
    $conditions[] = 'estado = :estado';
    $params['estado'] = $status;
}
$where = $conditions ? ' WHERE ' . implode(' AND ', $conditions) : '';

$countQuery = $pdo->prepare("SELECT COUNT(*) FROM mascotas{$where}");
$countQuery->execute($params);
$total = (int)$countQuery->fetchColumn();
$totalPages = max(1, (int)ceil($total / $perPage));
$offset = ($page - 1) * $perPage;

$listQuery = $pdo->prepare("SELECT * FROM mascotas{$where} ORDER BY fecha_registro DESC LIMIT :limit OFFSET :offset");
foreach ($params as $key => $value) {
    $listQuery->bindValue(':' . $key, $value);
}
$listQuery->bindValue(':limit', $perPage, PDO::PARAM_INT);
$listQuery->bindValue(':offset', $offset, PDO::PARAM_INT);
$listQuery->execute();
$pets = $listQuery->fetchAll();

include __DIR__ . '/includes/header.php';
?>
<section class="listing-hero section-shell">
    <p class="eyebrow">Encuentra a tu compañero</p>
    <h1>Un nuevo amigo<br>te está esperando.</h1>
    <p>Conoce a los animales que buscan un hogar lleno de cariño.</p>
</section>

<section class="listing-content section-shell">
    <form class="filter-bar" method="get" action="mascotas.php">
        <label><span class="filter-label"><span aria-hidden="true">✣</span> Especie</span>
            <select name="tipo">
                <option value="">Todas</option>
                <option value="Perro" <?= $type === 'Perro' ? 'selected' : '' ?>>Perro</option>
                <option value="Gato" <?= $type === 'Gato' ? 'selected' : '' ?>>Gato</option>
                <option value="Otro" <?= $type === 'Otro' ? 'selected' : '' ?>>Otro</option>
            </select>
        </label>
        <label><span class="filter-label"><span aria-hidden="true">⌖</span> Ubicación</span>
            <input type="text" name="ubicacion" value="<?= e($location) ?>" placeholder="Ciudad">
        </label>
        <label><span class="filter-label"><span aria-hidden="true">⌕</span> Palabra clave</span>
            <input type="search" name="q" value="<?= e($keyword) ?>" placeholder="Nombre, raza…">
        </label>
        <label><span class="filter-label"><span aria-hidden="true">♙</span> Estado</span>
            <select name="estado">
                <option value="">Todos</option>
                <option value="Disponible" <?= $status === 'Disponible' ? 'selected' : '' ?>>Disponible</option>
                <option value="En proceso" <?= $status === 'En proceso' ? 'selected' : '' ?>>En proceso</option>
                <option value="Adoptada" <?= $status === 'Adoptada' ? 'selected' : '' ?>>Adoptada</option>
            </select>
        </label>
        <button class="button button-primary" type="submit">Filtrar</button>
    </form>

    <p class="result-count"><?= $total ?> <?= $total === 1 ? 'compañero' : 'compañeros' ?> encontrados</p>
    <?php if ($pets): ?>
        <div class="pet-grid listing-grid">
            <?php
            $cardForProfile = false;
            foreach ($pets as $index => $cardPet) {
                $cardArched = false;
                include __DIR__ . '/includes/pet-card.php';
            }
            ?>
        </div>
        <?php if ($totalPages > 1): ?>
            <nav class="pagination" aria-label="Paginación">
                <?php for ($i = 1; $i <= $totalPages; $i++): ?>
                    <?php $query = http_build_query(array_merge($_GET, ['pagina' => $i])); ?>
                    <a class="<?= $i === $page ? 'active' : '' ?>" href="?<?= e($query) ?>" aria-current="<?= $i === $page ? 'page' : 'false' ?>"><?= $i ?></a>
                <?php endfor; ?>
            </nav>
        <?php endif; ?>
    <?php else: ?>
        <div class="empty-state">
            <h2>No encontramos resultados</h2>
            <p>Prueba con otra ubicación o cambia los filtros.</p>
            <a class="button button-outline" href="mascotas.php">Ver todas las mascotas</a>
        </div>
    <?php endif; ?>
</section>
<?php include __DIR__ . '/includes/footer.php'; ?>
