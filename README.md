# MyPetHome

Sitio de adopción de mascotas con PHP, PDO y MySQL. El frontend usa CSS propio y JavaScript sin dependencias; no hay frameworks.

## Funcionalidades

- Catálogo público con filtros por especie, ubicación, palabra clave y estado, con paginación.
- Ficha de cada mascota con galería, datos físicos, salud, compatibilidad, historia, refugio y mascotas relacionadas.
- Solicitud de adopción en línea para fichas disponibles, con límite de intentos y control de duplicados recientes.
- Panel de administración con acceso por sesión, métricas, búsqueda, alta/edición/borrado de mascotas, gestión de refugios y consulta de solicitudes.
- Subida de una imagen principal y hasta 8 fotos adicionales por mascota.
- Protección CSRF en formularios, consultas preparadas y validación de datos y archivos.

## Requisitos

- PHP 8.1 o superior con las extensiones `pdo_mysql` y `fileinfo`.
- MySQL 5.7+ o MariaDB 10.4+.
- Apache, Nginx o el servidor integrado de PHP.
- Permisos de escritura en `assets/images/uploads/` (la carpeta se crea automáticamente si no existe).
- Conexión a Internet para Google Fonts en las páginas internas y para las fotos de ejemplo de Unsplash.

## Instalación

1. Copia el proyecto en `htdocs` (XAMPP) o `www` (WAMP) e inicia Apache y MySQL.
2. En una instalación nueva, importa [`database.sql`](database.sql) desde phpMyAdmin. Crea la base `mypethome`, el esquema base y datos de ejemplo.
3. Configura la conexión mediante las variables de proceso `DB_HOST`, `DB_PORT`, `DB_NAME`, `DB_USER` y `DB_PASS`. El proyecto no carga archivos `.env` automáticamente; en hosting sin variables de entorno puedes crear `config/local.php` siguiendo [`DEPLOY.md`](DEPLOY.md). No guardes ese archivo en Git.
4. Ejecuta [`migrations/002_fase2.sql`](migrations/002_fase2.sql) una sola vez sobre la base `mypethome`. Habilita refugios, galería, campos ampliados y solicitudes.
5. Ejecuta [`migrations/003_especie_otro.sql`](migrations/003_especie_otro.sql) una sola vez sobre `mypethome` para permitir la especie «Otro» en instalaciones existentes.
6. Define `JWT_SECRET` con un secreto fuerte en producción y `API_CORS_ORIGIN` con el origen exacto del frontend.
7. Abre `http://localhost/mypethome/`.

Para usar el servidor integrado de PHP, desde la carpeta del proyecto:

```sh
php -S localhost:8000
```

## Base de datos

- [`database.sql`](database.sql) crea el esquema base (`administradores` y `mascotas`) e inserta datos de ejemplo. Incluye la cuenta de administración `admin@correo.com`; cambia su contraseña antes de publicar el sitio.
- [`migrations/002_fase2.sql`](migrations/002_fase2.sql) crea `refugios`, `mascota_fotos` y `solicitudes_adopcion`, y agrega a `mascotas` los campos ampliados y sus claves foráneas. No la reimportes si ya se aplicó.
- [`migrations/003_especie_otro.sql`](migrations/003_especie_otro.sql) amplía de forma aditiva el ENUM de `mascotas.especie`; mantiene `Perro` y `Gato` y añade `Otro`, sin alterar los registros. Ejecutar una sola vez en instalaciones existentes.
- Si la migración queda a medias, la aplicación detecta el esquema parcial y bloquea las escrituras. Completa las sentencias pendientes o restaura una copia de seguridad; no repitas el archivo completo.
- Sin la migración el sitio funciona en modo básico: fichas con los datos base y CRUD sencillo. Con la migración se habilitan refugios, galería, campos ampliados y solicitudes.

## Panel de administración

- `login.php` y `logout.php`: acceso y cierre de sesión.
- `admin.php`: métricas, búsqueda y listado de mascotas.
- `nuevo.php`, `editar.php` y `eliminar.php`: alta, edición y borrado de fichas.
- `refugios.php`: alta y edición de refugios.
- `solicitudes.php`: solicitudes recibidas con los datos de contacto, visibles solo para el administrador. No se envían correos.

## Imágenes

- Una portada y hasta 8 fotos adicionales por mascota.
- Formatos JPG, PNG y WEBP, con un máximo de 5 MiB por archivo.
- Se validan extensión, tipo MIME y contenido; los archivos se guardan con nombres aleatorios en `assets/images/uploads/`.
- El `.htaccess` de esa carpeta impide ejecutar PHP. En Nginx, configúrala para servir solo archivos estáticos.
- Para subir un lote completo, ajusta `php.ini` y reinicia PHP o Apache:

```ini
file_uploads = On
upload_max_filesize = 5M
post_max_size = 50M
max_file_uploads = 10
```

Con el servidor integrado puedes probar sin modificar `php.ini`:

```sh
php -d upload_max_filesize=5M -d post_max_size=50M -d max_file_uploads=10 -S localhost:8000
```

## Estructura

```
admin.php, login.php...     Páginas públicas y del panel
config/database.php         Conexión PDO
includes/                   Autenticación, helpers, editor y fichas
migrations/                 Migración del esquema ampliado
assets/                     CSS, JavaScript, fuentes e imágenes
```
