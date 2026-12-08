# API REST de MyPetHome

Todas las respuestas son JSON y usan `ok`, `data` y `meta` en respuestas correctas. Los errores usan `ok: false` y `error`. La API no utiliza la sesión PHP del panel.

## Autenticación

### `POST /api/auth.php`

```bash
curl -X POST http://localhost:8000/api/auth.php \
  -H 'Content-Type: application/json' \
  -d '{"email":"admin@correo.com","password":"TU_PASSWORD"}'
```

Devuelve un JWT HS256 con `sub`, `email`, `name`, `role`, `iat` y `exp`. En las operaciones privadas se envía `Authorization: Bearer TOKEN`. El token dura una hora.

## Mascotas

- `GET /api/mascotas.php`: lista pública. Parámetros: `page`, `limit`, `especie`, `estado`, `sexo`, `tamano`, `ubicacion`.
- `GET /api/mascotas.php?id=1`: detalle.
- `POST /api/mascotas.php`: privado; crea una mascota.
- `PUT` o `PATCH /api/mascotas.php?id=1`: privado; actualiza campos enviados.
- `DELETE /api/mascotas.php?id=1`: privado.

Campos base: `nombre`, `especie` (`Perro`, `Gato`, `Otro`), `raza`, `edad` (0 a 255), `ubicacion`, `sexo` (`Hembra`, `Macho` o vacío), `tamano` (`Pequeño`, `Mediano`, `Grande`), `descripcion`, `estado` (`Disponible`, `En proceso`, `Adoptada`) e `imagen`.

Ejemplo privado:

```bash
curl -X POST http://localhost:8000/api/mascotas.php \
  -H 'Authorization: Bearer TOKEN' -H 'Content-Type: application/json' \
  -d '{"nombre":"Kira","especie":"Perro","ubicacion":"Madrid","edad":2,"tamano":"Mediano","estado":"Disponible"}'
```

## Refugios

- `GET /api/refugios.php` y `GET /api/refugios.php?id=1` son públicos.
- `POST`, `PUT`, `PATCH` y `DELETE` son privados.
- Campos: `nombre`, `ubicacion`, `email_publico`, `telefono_publico`, `nota_visitas`.
- Devuelve `503` si no existe el esquema de fase 2.

## Solicitudes de adopción

- `POST /api/solicitudes.php` es público. Requiere `mascota_id`, `nombre`, `email`, `vivienda` (`casa`, `piso`, `otro`) y acepta `telefono` y `mensaje`.
- `GET /api/solicitudes.php` es privado y admite `page` y `limit`.
- Se rechaza una mascota no disponible con `409`; una solicitud igual en las últimas 24 horas se trata como recibida sin duplicarla.
- Devuelve `503` cuando falta la migración avanzada.

## Códigos HTTP

`200` correcto, `201` creado, `204` preflight CORS, `400` entrada inválida, `401` token o credenciales inválidas, `404` recurso inexistente, `405` método no permitido, `409` conflicto de disponibilidad, `500` error interno y `503` esquema avanzado no instalado.

## Probar localmente

1. Importa `database.sql` en MySQL/MariaDB.
2. Ejecuta `migrations/002_fase2.sql` una vez y después `migrations/003_especie_otro.sql` si la base ya existía.
3. Define las variables de entorno del proceso en Apache/PHP, o crea `config/local.php` en hosting compartido siguiendo `DEPLOY.md`. El proyecto no carga archivos `.env` automáticamente; `.env.example` solo sirve como referencia.
4. Cambia la contraseña del administrador de ejemplo antes de publicar.
5. Ejecuta `php -S localhost:8000` y prueba los comandos anteriores.

El JWT usa `JWT_SECRET`. El valor temporal interno solo permite desarrollo local; producción debe configurar un secreto aleatorio largo y privado.
