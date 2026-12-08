# MyPetHome

Plataforma web Full-Stack de adopción responsable de mascotas desarrollada con **PHP 8**, **PDO**, **MySQL**, **HTML5**, **CSS3** y **JavaScript Vanilla** (sin frameworks externos), acompañada de una **API REST JSON** con autenticación **JWT (HS256)**.

Proyecto nacido en Puerto Rico para centralizar la visibilidad de animales rescatados, conectar refugios locales con adoptantes y facilitar solicitudes de adopción responsables.

- **Aplicación desplegada:** [https://mypethome.wuaze.com/index.php](https://mypethome.wuaze.com/index.php)
- **Repositorio:** [https://github.com/JanJ0/MyPetHome](https://github.com/JanJ0/MyPetHome)

---

## Contexto académico

- **Curso:** COMP2053 — Desarrollo de una Aplicación Web Full-Stack
- **Institución:** Universidad Interamericana de Puerto Rico — Recinto de Fajardo
- **Estudiante:** Jean Luis Muñoz Rivera

---

## Funcionalidades principales

### Sitio público
- **Portada (`index.php`):** buscador rápido por especie y ubicación, resumen del proceso de adopción en cuatro pasos y vista previa de las mascotas disponibles más recientes.
- **Catálogo filtrable y paginado (`mascotas.php`):** 9 fichas por página con filtros combinables por especie (`Perro`, `Gato`, `Otro`), ubicación, palabra clave (nombre, raza o descripción) y estado (`Disponible`, `En proceso`, `Adoptada`).
- **Ficha completa de mascota (`mascota.php`):** galería interactiva con carrusel y visor ampliado, datos físicos, estado sanitario (vacunado, esterilizado, microchip, educado en casa), compatibilidad (niños, perros, gatos, otros animales), historia ampliada, datos del refugio responsable, mascotas relacionadas y botón para compartir.
- **Solicitudes de adopción en línea (`mascota.php`):** disponibles para fichas en estado `Disponible`, con validación en servidor, límite de 5 intentos cada 10 minutos por sesión, bloqueo pesimista transaccional (`SELECT ... FOR UPDATE`) y control anti-duplicados de 24 horas por correo y mascota.
- **Sobre nosotros (`sobre-nosotros.php`):** historia y misión del proyecto en Puerto Rico, listado dinámico de refugios colaboradores consumido desde `/api/refugios.php` mediante `fetch()` y formulario de contacto.

### Panel de administración
- **Autenticación segura (`login.php`, `logout.php`):** sesiones PHP con cookies `HttpOnly`, `SameSite=Lax`, flag `Secure` automático bajo HTTPS y regeneración de ID tras iniciar sesión.
- **Tablero principal (`admin.php`):** métricas en tiempo real (total de mascotas, disponibles, adoptadas y registros de los últimos 30 días), búsqueda por nombre, especie o ciudad y acciones rápidas.
- **Gestión CRUD de mascotas (`nuevo.php`, `editar.php`, `eliminar.php`):** alta, edición completa y borrado transaccional con limpieza automática de imágenes huérfanas.
- **Gestión de refugios (`refugios.php`):** alta y edición de refugios colaboradores con datos de contacto públicos y horario o nota de visitas.
- **Bandeja de solicitudes (`solicitudes.php`):** listado paginado (20 por página) con datos del solicitante y la mascota, protegido con cabecera `Cache-Control: no-store, private`. No se envían correos automáticos.

### Seguridad
- Consultas SQL preparadas nativas (`PDO::ATTR_EMULATE_PREPARES => false`).
- Protección contra XSS mediante escape contextual (`htmlspecialchars` con `ENT_QUOTES | ENT_SUBSTITUTE` en UTF-8).
- Tokens CSRF de 256 bits (`random_bytes(32)`) verificados con `hash_equals()` en formularios administrativos y de adopción.
- Contraseñas almacenadas con `password_hash()` (Bcrypt) y verificadas con `password_verify()`.
- Protección de directorios sensibles (`config/.htaccess`, `includes/.htaccess`) y bloqueo de ejecución PHP en `assets/images/uploads/.htaccess`.

---

## Tecnologías utilizadas

- **Frontend:** HTML5 semántico, CSS3 con variables personalizadas, JavaScript ES6+ Vanilla, fuentes locales (`DM Sans`, `DM Serif Display`), Google Fonts (páginas internas) y Phosphor Icons v2.1.2 (CDN en `mascota.php`).
- **Backend:** PHP 8.1+ (`declare(strict_types=1)`), extensiones `pdo_mysql` y `fileinfo`.
- **Base de datos:** MySQL 5.7+ / 8.0 o MariaDB 10.4+ (motor InnoDB, codificación `utf8mb4_unicode_ci`).
- **API:** REST JSON con autenticación JWT (`HMAC-SHA256`) y soporte CORS configurable.

---

## Requisitos

- PHP 8.1 o superior con las extensiones `pdo_mysql` y `fileinfo` habilitadas.
- MySQL 5.7+ / 8.0+ o MariaDB 10.4+.
- Servidor web Apache, Nginx o el servidor integrado de PHP (`php -S`).
- Permisos de escritura en `assets/images/uploads/` (la carpeta se crea automáticamente si no existe).
- Conexión a Internet para Google Fonts en páginas internas, Phosphor Icons en la ficha de mascota y fotos externas de ejemplo.

---

## Instalación y configuración local

1. **Clonar el repositorio:**
   ```sh
   git clone https://github.com/JanJ0/MyPetHome.git
   cd MyPetHome
   ```

2. **Importar la base de datos base:**
   Importa [`database.sql`](database.sql) en MySQL/MariaDB (por ejemplo desde phpMyAdmin o CLI). Este script crea la base de datos `mypethome`, las tablas `administradores` y `mascotas` (con `ENUM('Perro', 'Gato', 'Otro')`) e inserta datos de ejemplo junto con la cuenta administrativa inicial `admin@correo.com`.
   > Cambia la contraseña de `admin@correo.com` antes de publicar en un entorno real.

3. **Configurar variables de entorno o configuración local:**
   El proyecto resuelve la configuración en `config/environment.php` con el siguiente orden de prioridad:
   1. `getenv($key)`
   2. `$_ENV[$key]`
   3. `$_SERVER[$key]`
   4. `config/local.php` (opcional para hostings compartidos sin variables de entorno; este archivo está ignorado en Git).

   Usa [`.env.example`](.env.example) como referencia para las variables disponibles (el proyecto no carga archivos `.env` automáticamente):

   | Variable | Valor por defecto local | Descripción |
   | --- | --- | --- |
   | `DB_HOST` | `localhost` | Host del servidor MySQL |
   | `DB_PORT` | `3306` | Puerto de conexión MySQL |
   | `DB_NAME` | `mypethome` | Nombre de la base de datos |
   | `DB_USER` | `root` | Usuario de la base de datos |
   | `DB_PASS` | *(vacío)* | Contraseña de la base de datos |
   | `JWT_SECRET` | *(clave temporal dev)* | Secreto largo y privado para firmar JWT HS256 en producción |
   | `API_CORS_ORIGIN` | *(vacío)* | Origen permitido para CORS en la API (ej. `http://localhost:8000`) |

   Ejemplo de `config/local.php` (no subir a Git):
   ```php
   <?php
   return [
       'DB_HOST' => 'localhost',
       'DB_PORT' => '3306',
       'DB_NAME' => 'mypethome',
       'DB_USER' => 'root',
       'DB_PASS' => '',
       'JWT_SECRET' => 'cambia-por-un-secreto-aleatorio-largo-en-produccion',
       'API_CORS_ORIGIN' => 'http://localhost:8000',
   ];
   ```

4. **Ejecutar en local:**
   - **Con XAMPP / WAMP / Laragon:** coloca la carpeta en `htdocs` o `www` y abre `http://localhost/mypethome/`.
   - **Con el servidor integrado de PHP:**
     ```sh
     php -d upload_max_filesize=5M -d post_max_size=50M -d max_file_uploads=10 -S localhost:8000
     ```
     Luego abre `http://localhost:8000/index.php`.

---

## Base de datos y modos de esquema

- [`database.sql`](database.sql) crea el esquema base (`administradores` y `mascotas`) con los índices y registros iniciales.
- La aplicación detecta dinámicamente el estado del esquema mediante `fase2Schema()` en [`includes/fase2.php`](includes/fase2.php):
  - **Modo base (`base`):** cuando solo existen las tablas de `database.sql`. Permite consultar el catálogo, ver fichas básicas y realizar CRUD sencillo de mascotas.
  - **Modo avanzado (`ready`):** cuando además existen las tablas `refugios`, `mascota_fotos` y `solicitudes_adopcion`, los campos ampliados en `mascotas` (`historia`, `color`, `tipo_pelo`, `personalidad`, `educado_en_casa`, `esterilizado`, `vacunado`, `microchip`, `compatible_*`, `refugio_id`) y sus llaves foráneas (`SET NULL` / `CASCADE`). Habilita refugios, galerías de hasta 8 fotos adicionales y solicitudes de adopción.
  - **Esquema parcial (`partial`):** si faltan columnas o llaves foráneas esperadas del esquema ampliado, el sistema bloquea escrituras para evitar inconsistencias hasta completar la estructura.

---

## API REST (`/api/*`)

Todas las respuestas devuelven `Content-Type: application/json; charset=utf-8` con formato `{ "ok": true, "data": ..., "meta": {} }` en éxito y `{ "ok": false, "error": "..." }` en error. La API es independiente de la sesión PHP del panel web.

### Autenticación — `POST /api/auth.php`
Valida `email` y `password` contra `administradores` y devuelve un token JWT `HS256` válido por 1 hora (`3600` segundos).

```sh
curl -X POST http://localhost:8000/api/auth.php \
  -H "Content-Type: application/json" \
  -d '{"email":"admin@correo.com","password":"TU_PASSWORD"}'
```

En los endpoints privados debe enviarse la cabecera:
```
Authorization: Bearer TU_TOKEN_JWT
```

### Mascotas — `/api/mascotas.php`
- `GET /api/mascotas.php`: listado público paginado. Parámetros opcionales: `page` (def. `1`), `limit` (`1–100`, def. `20`), `especie`, `estado`, `sexo`, `tamano`, `ubicacion`.
- `GET /api/mascotas.php?id={id}`: detalle individual de una mascota.
- `POST /api/mascotas.php` *(JWT)*: crea una mascota (`201 Created`). Campos requeridos: `nombre`, `especie` (`Perro`, `Gato`, `Otro`), `ubicacion`, `edad` (`0–255`), `tamano` (`Pequeño`, `Mediano`, `Grande`), `estado` (`Disponible`, `En proceso`, `Adoptada`). Opcionales: `raza`, `sexo` (`""`, `Hembra`, `Macho`), `descripcion`, `imagen`.
- `PUT` / `PATCH /api/mascotas.php?id={id}` *(JWT)*: actualización parcial o completa de campos enviados.
- `DELETE /api/mascotas.php?id={id}` *(JWT)*: elimina una mascota.

### Refugios — `/api/refugios.php`
*(Requiere la tabla `refugios`; responde `503` si no está disponible)*
- `GET /api/refugios.php` y `GET /api/refugios.php?id={id}`: públicos. Incluyen `mascotas_count` cuando existe `mascotas.refugio_id`.
- `POST`, `PUT`, `PATCH`, `DELETE` *(JWT)*: gestión de refugios (`nombre`, `ubicacion`, `email_publico`, `telefono_publico`, `nota_visitas`).

### Solicitudes de adopción — `/api/solicitudes.php`
*(Requiere la tabla `solicitudes_adopcion`; responde `503` si no está disponible)*
- `POST /api/solicitudes.php` *(Público)*: registra una solicitud para una mascota en estado `Disponible`. Campos requeridos: `mascota_id`, `nombre`, `email`, `vivienda` (`casa`, `piso`, `otro`); opcionales: `telefono`, `mensaje`. Responde `409` si la mascota no está disponible y evita duplicados del mismo correo para la misma mascota dentro de 24 horas.
- `GET /api/solicitudes.php` *(JWT)*: listado paginado (`page`, `limit`) ordenado de más reciente a más antiguo.

### Códigos HTTP de la API
`200` OK · `201` Created · `204` No Content (preflight CORS) · `400` Bad Request · `401` Unauthorized · `404` Not Found · `405` Method Not Allowed · `409` Conflict · `500` Internal Server Error · `503` Service Unavailable.

---

## Carga de imágenes

- Permite **1 imagen principal (portada)** y hasta **8 fotos adicionales** de galería por mascota.
- Formatos permitidos: **JPG**, **PNG** y **WEBP**, con un máximo de **5 MiB** por archivo.
- Se valida tamaño, extensión coincidente, tipo MIME real (`finfo`) y cabecera de imagen (`getimagesize()`).
- Los archivos se guardan con nombres aleatorios de 32 caracteres hexadecimales en `assets/images/uploads/`.
- Para subir lotes completos en producción, configura `php.ini`:
  ```ini
  file_uploads = On
  upload_max_filesize = 5M
  post_max_size = 50M
  max_file_uploads = 10
  ```

---

## Estructura del repositorio

```text
mypethome/
├── .env.example                 # Referencia de variables de entorno
├── .gitignore                   # Exclusiones de Git (secrets, uploads, docs locales)
├── README.md                    # Documentación principal del proyecto
├── database.sql                 # Esquema base e inicialización MySQL
├── index.php                    # Portada pública y buscador rápido
├── mascotas.php                 # Catálogo público con filtros y paginación
├── mascota.php                  # Ficha detallada, galería y solicitud de adopción
├── sobre-nosotros.php           # Historia, red de refugios y contacto
├── login.php / logout.php       # Inicio y cierre de sesión administrativa
├── admin.php                    # Panel de métricas y listado de mascotas
├── nuevo.php / editar.php       # Alta y edición de fichas e imágenes
├── eliminar.php                 # Borrado transaccional de mascotas
├── refugios.php                 # Gestión de refugios colaboradores
├── solicitudes.php              # Bandeja paginada de solicitudes recibidas
├── api/
│   ├── _bootstrap.php           # Bootstrap JSON, CORS, errores y JWT HS256
│   ├── auth.php                 # Emisión de token Bearer para administradores
│   ├── mascotas.php             # CRUD REST de mascotas
│   ├── refugios.php             # CRUD REST de refugios
│   └── solicitudes.php          # Registro público y consulta privada de solicitudes
├── config/
│   ├── .htaccess                # Bloqueo de acceso HTTP directo
│   ├── database.php             # Conexión PDO MySQL (utf8mb4)
│   └── environment.php          # Resolución de variables de entorno y config/local.php
├── includes/
│   ├── .htaccess                # Bloqueo de acceso HTTP directo
│   ├── adoption.php             # Lógica transaccional y rate-limit de solicitudes
│   ├── auth.php                 # Configuración de sesión segura
│   ├── fase2.php                # Verificador de esquema avanzado y validadores
│   ├── functions.php            # Escape XSS, CSRF, requireAdmin() e imageUrl()
│   ├── header.php / footer.php  # Plantilla compartida de navegación y pie
│   ├── local-partner-card.php   # Tarjeta de refugio colaborador
│   ├── pet-card.php             # Tarjeta de mascota en catálogo
│   ├── pet-editor.php           # Validación y guardado de mascotas y galería
│   ├── pet-editor-page.php      # Vista compartida de nuevo/editar mascota
│   ├── pet-fields.php           # Definición y sanitización de campos extendidos
│   ├── pet-images.php           # Validación MIME, guardado y limpieza de fotos
│   └── pet-profile.php          # Consultas de ficha completa y relacionadas
└── assets/
    ├── css/                     # styles.css, home.css, mascota.css, sobre-nosotros.css
    ├── fonts/                   # DM Sans y DM Serif Display locales
    ├── images/                  # Recursos gráficos y uploads/ protegida con .htaccess
    └── js/                      # main.js, mascota.js, sobre-nosotros.js
```
