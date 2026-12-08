# Despliegue PHP/MySQL gratuito

## GitHub

1. Crea un repositorio privado o público y sube el proyecto sin `.env`, `config/local.php` ni imágenes subidas a `assets/images/uploads/`. Conserva los archivos `.gitkeep` y `.htaccess` de esa carpeta.
2. No subas contraseñas, tokens ni datos reales. Cambia la contraseña de `admin@correo.com` tras importar la base.
3. Descarga el ZIP desde GitHub para subirlo al hosting, o usa el gestor de archivos del proveedor.

## InfinityFree (u otro hosting Apache PHP/MySQL)

1. Crea una cuenta y un sitio. Activa HTTPS si el proveedor ofrece certificado.
2. En el panel MySQL crea una base y un usuario. Anota el host MySQL, nombre completo, usuario y contraseña que muestra el proveedor; no siempre coinciden con `localhost`.
3. Abre phpMyAdmin del hosting e importa `database.sql` seleccionando la base creada. Si el archivo intenta crear/usar `mypethome` y el proveedor no permite `CREATE DATABASE`, elimina esas dos instrucciones y selecciona la base del panel.
4. Ejecuta en phpMyAdmin `migrations/002_fase2.sql` una sola vez y luego `migrations/003_especie_otro.sql` si es una instalación existente. La migración 002 crea las tablas de refugios, galería y solicitudes y agrega las columnas avanzadas.
5. Sube el proyecto al directorio público (`htdocs` o equivalente). Mantén `api/` accesible; no lo protejas con el `.htaccess` de `includes/`.
6. Configura las variables de entorno del proceso si el panel las permite; el proyecto no carga archivos `.env` automáticamente. En hosting sin variables, crea `config/local.php` con este formato y permisos privados:

```php
<?php
return [
    'DB_HOST' => 'host-mysql-del-panel',
    'DB_PORT' => '3306',
    'DB_NAME' => 'base-del-panel',
    'DB_USER' => 'usuario-del-panel',
    'DB_PASS' => 'contraseña-del-panel',
    'JWT_SECRET' => 'genera-un-secreto-aleatorio-de-32-o-mas-caracteres',
    'API_CORS_ORIGIN' => 'https://tu-dominio.example',
];
```

7. Configura `JWT_SECRET` con un secreto fuerte y privado. El valor temporal del código sirve solo para desarrollo local.
8. Cambia la contraseña inicial del administrador mediante el panel o una actualización segura con `password_hash`.
9. Comprueba `https://tu-dominio/api/mascotas.php`, inicia sesión en `api/auth.php` y prueba una operación privada.
10. Da permisos de escritura a `assets/images/uploads/` y conserva su `.htaccess`, que impide ejecutar PHP allí. Si el hosting bloquea el `.htaccess`, no permitas extensiones PHP en esa carpeta desde el panel.

## Límites del hosting gratuito

El plan gratuito puede imponer límites de CPU, tamaño de subida, conexiones, correo y disponibilidad. La API no envía emails: las solicitudes se consultan en el panel o mediante `GET /api/solicitudes.php`. Usa HTTPS para que credenciales y JWT no viajen sin cifrar. Haz copias de la base antes de migraciones y comprueba que el proveedor permite PHP 8, PDO MySQL y `fileinfo`.
