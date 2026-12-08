<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';
requireAdmin();
require_once __DIR__ . '/includes/adoption.php';

header('Cache-Control: no-store, private');
$pageTitle = 'Solicitudes de adopción | MyPetHome';
$schema = fase2Schema($pdo);
$requests = [];
$page = $totalPages = 1;
if ($schema === 'ready') {
    $perPage = 20;
    $total = (int)$pdo->query('SELECT COUNT(*) FROM solicitudes_adopcion')->fetchColumn();
    $totalPages = max(1, (int)ceil($total / $perPage));
    $requestedPage = filter_var($_GET['pagina'] ?? '', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    $page = min($totalPages, $requestedPage ?: 1);
    $query = $pdo->prepare('SELECT mascota_id, mascota_id_original, mascota_nombre, nombre, email, telefono, vivienda, mensaje, fecha_solicitud
        FROM solicitudes_adopcion ORDER BY fecha_solicitud DESC, id DESC LIMIT :size OFFSET :offset');
    $query->bindValue(':size', $perPage, PDO::PARAM_INT);
    $query->bindValue(':offset', ($page - 1) * $perPage, PDO::PARAM_INT);
    $query->execute();
    $requests = $query->fetchAll();
}

include __DIR__ . '/includes/header.php';
?>
<section class="admin-page section-shell">
    <div class="admin-topline">
        <div><p class="eyebrow">Panel de administración</p><h1>Solicitudes de adopción</h1></div>
        <div class="admin-actions"><a class="button button-outline" href="admin.php">Volver al panel</a></div>
    </div>
    <p>Consulta las solicitudes recibidas y los datos de contacto de cada persona.</p>
    <?php if ($schema !== 'ready'): ?>
        <p class="notice phase-notice"><?= e(fase2Notice($schema)) ?></p>
    <?php else: ?>
        <div class="table-scroll">
            <table class="adoption-requests">
                <thead><tr><th scope="col">Recibida</th><th scope="col">Mascota</th><th scope="col">Solicitante</th><th scope="col">Vivienda</th><th scope="col">Mensaje</th></tr></thead>
                <tbody>
                    <?php foreach ($requests as $request): ?>
                        <tr>
                            <td><?= e(date('d/m/Y H:i', strtotime($request['fecha_solicitud']))) ?></td>
                            <td>
                                <?php if ($request['mascota_id'] !== null): ?>
                                    <a href="mascota.php?id=<?= e((string)$request['mascota_id']) ?>"><?= e($request['mascota_nombre']) ?></a>
                                <?php else: ?>
                                    <?= e($request['mascota_nombre']) ?><small>Ficha eliminada (#<?= e((string)$request['mascota_id_original']) ?>)</small>
                                <?php endif; ?>
                            </td>
                            <td>
                                <strong><?= e($request['nombre']) ?></strong>
                                <span><?= e($request['email']) ?></span>
                                <?php if ($request['telefono'] !== null): ?><span><?= e($request['telefono']) ?></span><?php endif; ?>
                            </td>
                            <td><?= e(ADOPTION_HOUSING[$request['vivienda']] ?? '—') ?></td>
                            <td class="adoption-request-message"><?= e($request['mensaje'] ?? '—') ?></td>
                        </tr>
                    <?php endforeach; ?>
                    <?php if (!$requests): ?><tr><td colspan="5">Todavía no se han recibido solicitudes.</td></tr><?php endif; ?>
                </tbody>
            </table>
        </div>
        <?php if ($totalPages > 1): ?>
            <nav class="pagination" aria-label="Páginas de solicitudes">
                <?php if ($page > 1): ?><a href="solicitudes.php?pagina=<?= $page - 1 ?>">Anterior</a><?php endif; ?>
                <span>Página <?= $page ?> de <?= $totalPages ?></span>
                <?php if ($page < $totalPages): ?><a href="solicitudes.php?pagina=<?= $page + 1 ?>">Siguiente</a><?php endif; ?>
            </nav>
        <?php endif; ?>
    <?php endif; ?>
</section>
<?php include __DIR__ . '/includes/footer.php'; ?>
