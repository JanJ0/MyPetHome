<?php
require_once __DIR__ . '/includes/auth.php';

if (!empty($_SESSION['admin_id'])) {
    header('Location: admin.php');
    exit;
}
$pageTitle = 'Acceso de administración | MyPetHome';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrf();
    $identity = trim($_POST['identity'] ?? '');
    $password = (string)($_POST['password'] ?? '');

    $query = $pdo->prepare('SELECT id, nombre, email, password FROM administradores WHERE email = :email LIMIT 1');
    $query->execute(['email' => $identity]);
    $admin = $query->fetch();

    if ($admin && password_verify($password, $admin['password'])) {
        session_regenerate_id(true);
        $_SESSION['admin_id'] = (int)$admin['id'];
        $_SESSION['admin_name'] = $admin['nombre'];
        header('Location: admin.php');
        exit;
    }
    $error = 'El correo o la contraseña no son correctos.';
}
include __DIR__ . '/includes/header.php';
?>
<section class="login-page">
    <form class="login-card" method="post">
        <a class="brand login-brand" href="index.php"><span>MyPetHome</span></a>
        <p class="eyebrow">Espacio de administración</p>
        <h1>Qué bueno verte</h1>
        <p>Inicia sesión para gestionar los perfiles.</p>
        <?php if ($error): ?><p class="notice error"><?= e($error) ?></p><?php endif; ?>
        <?= csrfField() ?>
        <label>Correo electrónico<input type="email" name="identity" autocomplete="username" required></label>
        <label>Contraseña
            <span class="password-wrap"><input id="password" type="password" name="password" autocomplete="current-password" required><button type="button" class="show-password" data-toggle-password aria-label="Mostrar contraseña">Ver</button></span>
        </label>
        <button class="button button-primary login-submit" type="submit">Iniciar sesión</button>
        <a class="back-link" href="index.php">← Volver a la página principal</a>
    </form>
</section>
<?php include __DIR__ . '/includes/footer.php'; ?>
