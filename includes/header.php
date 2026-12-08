<?php
$pageTitle = $pageTitle ?? 'MyPetHome | Adopción responsable';
$currentPage = basename($_SERVER['PHP_SELF'] ?? '');
$contactHref = match ($currentPage) {
    'sobre-nosotros.php' => '#contacto',
    'index.php' => '#site-footer',
    default => 'index.php#site-footer',
};
?>
<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#f7f3e9">
    <title><?= e($pageTitle) ?></title>
    <link rel="icon" href="assets/images/home/paw-mark.png" type="image/png">
    <?php if ($currentPage !== 'index.php'): ?>
        <link rel="preconnect" href="https://fonts.googleapis.com">
        <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
        <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=DM+Serif+Display&display=swap" rel="stylesheet">
    <?php endif; ?>
    <link rel="stylesheet" href="assets/css/styles.css">
    <?php if ($currentPage === 'index.php'): ?>
        <link rel="stylesheet" href="assets/css/home.css?v=6">
    <?php elseif ($currentPage === 'mascota.php'): ?>
        <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/@phosphor-icons/web@2.1.2/src/regular/style.css">
        <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/@phosphor-icons/web@2.1.2/src/fill/style.css">
        <link rel="stylesheet" href="assets/css/mascota.css">
        <script src="assets/js/mascota.js" defer></script>
    <?php elseif ($currentPage === 'sobre-nosotros.php'): ?>
        <link rel="stylesheet" href="assets/css/sobre-nosotros.css?v=1">
        <script src="assets/js/sobre-nosotros.js" defer></script>
    <?php endif; ?>
    <script src="assets/js/main.js" defer></script>
</head>
<body class="<?= $currentPage === 'index.php' ? 'page-home' : 'page-inner' ?><?= $currentPage === 'mascota.php' ? ' page-pet-profile' : '' ?><?= $currentPage === 'sobre-nosotros.php' ? ' page-about' : '' ?>">
<header class="site-header">
    <div class="header-inner">
        <a class="brand" href="index.php" aria-label="MyPetHome, página principal">
            <span>MyPetHome</span>
            <img class="brand-mark" src="assets/images/home/paw-mark.png" width="35" height="35" alt="" aria-hidden="true">
        </a>
        <button class="menu-toggle" type="button" aria-label="Abrir menú" aria-expanded="false" aria-controls="main-nav">
            <span></span><span></span><span></span>
        </button>
        <nav class="main-nav" id="main-nav">
            <a href="index.php">Inicio</a>
            <a href="mascotas.php">Adopta</a>
            <a href="index.php#como-funciona">Cómo funciona</a>
            <a href="sobre-nosotros.php">Nosotros</a>
            <a href="<?= e($contactHref) ?>">Contacto</a>
            <a class="<?= $currentPage === 'index.php' ? 'home-nav-admin' : ($currentPage === 'mascota.php' ? 'profile-nav-admin' : 'inner-nav-admin') ?>" href="<?= !empty($_SESSION['admin_id']) ? 'admin.php' : 'login.php' ?>">
                <?= !empty($_SESSION['admin_id']) ? 'Panel Admin' : 'Área Admin' ?>
            </a>
        </nav>
        <a class="admin-link" href="<?= !empty($_SESSION['admin_id']) ? 'admin.php' : 'login.php' ?>">
            <?= !empty($_SESSION['admin_id']) ? 'Panel Admin' : 'Área Admin' ?>
        </a>
    </div>
</header>
<main>
