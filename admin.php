<?php
require_once __DIR__ . '/includes/auth.php';
requireAdmin();
require_once __DIR__ . '/includes/fase2.php';

$pageTitle = 'Administración | MyPetHome';
$schema = fase2Schema($pdo);
$deleteError = $_SESSION['pet_delete_error'] ?? null;
unset($_SESSION['pet_delete_error']);
$search = is_string($_GET['q'] ?? null) ? trim($_GET['q']) : '';
$condition = '';
$params = [];
if ($search !== '') {
    $condition = ' WHERE nombre LIKE :q_nombre OR especie LIKE :q_especie OR ubicacion LIKE :q_ubicacion';
    $params['q_nombre'] = '%' . $search . '%';
    $params['q_especie'] = '%' . $search . '%';
    $params['q_ubicacion'] = '%' . $search . '%';
}
$totals = $pdo->query("SELECT COUNT(*) total, SUM(estado='Disponible') disponibles, SUM(estado='Adoptada') adoptadas FROM mascotas")->fetch();
$list = $pdo->prepare("SELECT id,nombre,especie,edad,ubicacion,estado,fecha_registro FROM mascotas{$condition} ORDER BY fecha_registro DESC");
$list->execute($params);
$pets = $list->fetchAll();

include __DIR__ . '/includes/header.php';
?>
<section class="admin-page section-shell">
    <div class="admin-topline">
        <div><p class="eyebrow">Gestión de adopciones</p><h1>Hola, <?= e($_SESSION['admin_name'] ?? 'admin') ?>.</h1></div>
        <div class="admin-actions">
            <?php if ($schema !== 'partial'): ?><a class="button button-primary" href="nuevo.php">+ Nueva mascota</a><?php endif; ?>
            <a class="button button-outline" href="refugios.php">Refugios</a>
            <a class="button button-outline" href="solicitudes.php">Solicitudes</a>
            <a class="text-link" href="logout.php">Cerrar sesión</a>
        </div>
    </div>
    <?php if ($schema !== 'ready'): ?><p class="notice phase-notice"><?= e(fase2Notice($schema)) ?></p><?php endif; ?>
    <?php if ($deleteError): ?><p class="notice error" role="alert"><?= e($deleteError) ?></p><?php endif; ?>
    <div class="stats-grid">
        <article><span>Total de mascotas</span><strong><?= (int)$totals['total'] ?></strong></article>
        <article><span>Disponibles</span><strong><?= (int)$totals['disponibles'] ?></strong></article>
        <article><span>Adoptadas</span><strong><?= (int)$totals['adoptadas'] ?></strong></article>
        <article><span>Registros recientes</span><strong><?= count(array_filter($pets, fn($pet) => strtotime($pet['fecha_registro']) >= strtotime('-30 days'))) ?></strong></article>
    </div>
    <div class="table-heading"><h2>Mascotas</h2>
        <form class="admin-search" method="get"><label class="sr-only" for="admin-q">Buscar</label><input id="admin-q" name="q" value="<?= e($search) ?>" placeholder="Nombre, especie o ciudad"><button class="button button-outline">Buscar</button></form>
    </div>
    <div class="table-scroll">
        <table><thead><tr><th>Nombre</th><th>Especie</th><th>Edad</th><th>Ubicación</th><th>Estado</th><th>Registro</th><th>Acciones</th></tr></thead>
            <tbody><?php foreach ($pets as $pet): ?><tr>
                <td><?= e($pet['nombre']) ?></td><td><?= e($pet['especie']) ?></td><td><?= (int)$pet['edad'] ?></td>
                <td><?= e($pet['ubicacion']) ?></td><td><span class="status"><?= e($pet['estado']) ?></span></td>
                <td><?= e(date('d/m/Y', strtotime($pet['fecha_registro']))) ?></td>
                <td class="row-actions">
                    <?php if ($schema !== 'partial'): ?>
                        <a href="editar.php?id=<?= e((string)$pet['id']) ?>">Editar</a>
                        <form action="eliminar.php" method="post" data-confirm="¿Eliminar el perfil de <?= e($pet['nombre']) ?>?">
                            <?= csrfField() ?><input type="hidden" name="id" value="<?= e((string)$pet['id']) ?>">
                            <button type="submit" class="delete-link">Eliminar</button>
                        </form>
                    <?php else: ?>
                        <a href="mascota.php?id=<?= e((string)$pet['id']) ?>">Ver ficha</a>
                    <?php endif; ?>
                </td>
            </tr><?php endforeach; ?>
            <?php if (!$pets): ?><tr><td colspan="7">No hay mascotas registradas.</td></tr><?php endif; ?></tbody>
        </table>
    </div>
</section>
<?php include __DIR__ . '/includes/footer.php'; ?>
