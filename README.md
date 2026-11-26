# Biblioteca Comunitaria · API de libros y préstamos

API REST desarrollada con Laravel 12 y `tymon/jwt-auth`. Un bibliotecario puede registrar ejemplares, consultar quién tiene cada uno y registrar su devolución. Cada préstamo conserva el lector, la fecha prevista y la cuenta que entregó y recibió el libro.

## Iniciar el proyecto

Necesitas MySQL 8, Composer 2 y PHP 8.2 a 8.5 con PDO MySQL, Sodium, OpenSSL, mbstring, DOM/XML y soporte para Argon2id. Para comprobar el controlador en PowerShell, ejecuta `php -m | Select-String pdo_mysql`. Si falta, usa `php --ini` para localizar el archivo activo y habilita `extension=pdo_mysql`.

### 1. Preparar MySQL en Workbench

Inicia MySQL y abre la conexión a tu servidor en Workbench. Para cada archivo usa **File → Open SQL Script** y ejecuta el script completo con el botón del rayo. Los tres archivos están en `database/`.

| Orden | Archivo | Cuándo ejecutarlo | Resultado |
|---|---|---|---|
| 1 | `01_crear_base_datos.sql` | Al instalar | Crea y selecciona `biblioteca_jwt`. |
| 2 | `02_crear_tablas.sql` | Después del primero | Crea usuarios, libros, préstamos, claves foráneas y tablas internas de Laravel. Registra la versión del esquema. |
| 3 | `03_datos_demo_opcional.sql` | Solo si quieres ejemplos | Agrega 2 bibliotecarios, 10 libros y 8 préstamos. Al final muestra el catálogo, los préstamos pendientes y el historial de devoluciones. |

Si ya usas la base de la versión anterior con sus migraciones aplicadas, puedes pasar directamente a la configuración de la API. En una instalación nueva puedes omitir el tercer archivo y registrar tu primer usuario con `POST /api/auth/register`. El SQL de ejemplo omite la carga cuando ya existe `demo.biblioteca@example.test`.

Ejecuta los scripts con una cuenta de MySQL que pueda crear la base y las tablas. El tercer archivo usa un procedimiento temporal de carga y necesita permisos de rutinas. Para comprobar el esquema en Workbench, ejecuta:

```sql
USE biblioteca_jwt;
SHOW TABLES;
SELECT COUNT(*) AS ejemplares FROM books;
```

En una base recién creada el conteo es 0 después del paso 2 y 10 después de cargar los ejemplos.

### 2. Conectar e iniciar la API

En la carpeta que contiene `artisan`, abre PowerShell. Si ya tienes un `.env` de este proyecto, conserva sus claves y credenciales. Para una instalación nueva:

```powershell
if (!(Test-Path .env)) { Copy-Item .env.example .env }
notepad .env
```

Configura `DB_CONNECTION=mysql`, `DB_DATABASE=biblioteca_jwt` y ajusta `DB_HOST`, `DB_PORT`, `DB_USERNAME` y `DB_PASSWORD` a tu instancia. El puerto habitual es 3306. Si tu instancia usa 3307, escribe `DB_PORT=3307`. Para el funcionamiento normal de la API bastan permisos de lectura, inserción, actualización y eliminación de registros.

```powershell
composer start
```

Este comando instala dependencias, genera las claves locales que falten y arranca el servidor. En los siguientes arranques también puedes usar `php artisan serve`. La creación de tablas y la carga de ejemplos se hacen desde Workbench.

```powershell
php artisan serve
```

luego solo se iniciari con este comando el servidor ya que tendriamos todo actualizado he instalado con este comando solo correriamos el servidor

### 3. Consultar desde Postman

Abre `http://127.0.0.1:8000/up` para comprobar el servidor. Si cargaste los ejemplos, envía este JSON a `POST /api/auth/login`:

```json
{"email":"demo.biblioteca@example.test","password":"BibliotecaDemo2026!"}
```

Usa el `access_token` como Bearer Token en `GET /api/books` o `GET /api/loans?status=overdue`. Al cargar los ejemplos hay 3 préstamos activos, uno vencido y 5 devueltos.

## Rutas

Envía los cuerpos como JSON. Para las rutas que requieren JWT, incluye `Authorization: Bearer <access_token>`. Los identificadores `{id}` son los números que devuelve la API al crear un libro o préstamo.

| Método | Ruta | ¿Requiere JWT? | Resultado |
|---|---|---|---|
| POST | `/api/auth/register` | No | `201`, crea una cuenta con `name`, `email` y `password` de 8 a 128 caracteres. |
| POST | `/api/auth/login` | No | `200`, devuelve `access_token`, `token_type` y `expires_in` en segundos. |
| GET | `/api/auth/me` | Sí | `200`, muestra el identificador, nombre y correo de la cuenta. |
| POST | `/api/auth/logout` | Sí | `204`, invalida inmediatamente el token presentado. |
| GET | `/api/books` | Sí | `200`, lista los ejemplares en `data`, 20 por página. Usa `?page=2` para continuar. |
| GET | `/api/books/{id}` | Sí | `200`, muestra un ejemplar y su estado `is_on_loan`. |
| POST | `/api/books` | Sí | `201`, crea un ejemplar con `title`, `author` e `isbn` opcional. |
| PUT | `/api/books/{id}` | Sí | `200`, reemplaza título y autor. Si se omite `isbn`, queda vacío. |
| PATCH | `/api/books/{id}` | Sí | `200`, actualiza únicamente los campos enviados. |
| DELETE | `/api/books/{id}` | Sí | `204`, retira el ejemplar del catálogo y conserva su historial. |
| POST | `/api/loans` | Sí | `201`, registra el ejemplar, el lector y el vencimiento. |
| GET | `/api/loans` | Sí | `200`, lista el historial por página. Admite `book_id` y `status=active`, `returned` u `overdue`. |
| GET | `/api/loans/{id}` | Sí | `200`, muestra quién recibió el libro, cuándo vence y quién registró cada movimiento. |
| PATCH | `/api/loans/{id}/return` | Sí | `200`, registra la devolución. Repetirla conserva la fecha y la cuenta originales. |

Cada libro representa **un ejemplar físico**. Dos copias pueden tener el mismo ISBN y cada una se presta por su propio `id`. En `POST /api/loans` envía `book_id`, `borrower_name`, `borrower_reference` (carnet o código del lector) y `due_on` en formato `AAAA-MM-DD`. La API toma la fecha del préstamo y la identidad del bibliotecario de la petición autenticada. La fecha prevista se interpreta con `APP_TIMEZONE`, configurado para El Salvador.

## Requisitos solicitados

| Requisito | Evidencia en el repositorio |
| --- | --- |
| Código fuente completo de Laravel 12 | La lógica de la API está en [app/](app/). El proyecto incluye [artisan](artisan), el [arranque de Laravel](bootstrap/app.php) y las dependencias declaradas en [composer.json](composer.json) con sus versiones fijadas en [composer.lock](composer.lock). |
| Migraciones de base de datos | [database/migrations/](database/migrations/) contiene cinco migraciones para usuarios, caché, trabajos en cola, libros y préstamos. |
| Modelos User y Book | [User.php](app/Models/User.php) representa al usuario autenticado con JWT. [Book.php](app/Models/Book.php) representa un ejemplar del catálogo y su estado de préstamo. |
| Controladores AuthController y BookController | [AuthController.php](app/Http/Controllers/AuthController.php) gestiona el registro, el inicio y cierre de sesión y la consulta del perfil. [BookController.php](app/Http/Controllers/BookController.php) permite listar, consultar, crear, actualizar y eliminar libros. |
| Rutas de la API | [routes/api.php](routes/api.php) define las rutas de autenticación y el CRUD de libros. El perfil, el cierre de sesión y las operaciones sobre libros requieren un JWT mediante el middleware `auth:api`. |
| Plantilla de configuración | [.env.example](.env.example) contiene las variables de conexión a MySQL, la clave de Laravel (`APP_KEY`), el secreto de firma (`JWT_SECRET`) y la duración del token (`JWT_TTL`). |
| Exclusiones de Git | [.gitignore](.gitignore) excluye las credenciales locales de `.env`, las dependencias de `vendor/` y los archivos generados. La regla `!.env.example` permite publicar la plantilla de configuración. |


## Probar el flujo en Postman

Con MySQL y la API en ejecución, abre Postman y crea una colección. La URL base local es `http://127.0.0.1:8000/api`. Si Laravel muestra otro puerto al arrancar, usa ese puerto en las peticiones. Para cada prueba, selecciona el método, pega la URL, prepara los campos indicados y pulsa **Send**. Para enviar JSON utiliza **Body → raw → JSON**.

### Registro e inicio de sesión

1. Envía **POST** a `http://127.0.0.1:8000/api/auth/register` con **Authorization → No Auth** y el siguiente JSON. Usa un correo nuevo para la prueba. Espera **201 Created**.

   ```json
   {
     "name": "Ana López",
     "email": "ana.postman@example.test",
     "password": "LecturaDemo2026!"
   }
   ```

2. Envía **POST** a `http://127.0.0.1:8000/api/auth/login` con **No Auth** y las mismas credenciales. Espera **200 OK** y copia el valor de `access_token`.

   ```json
   {
     "email": "ana.postman@example.test",
     "password": "LecturaDemo2026!"
   }
   ```

   Si cargaste los datos opcionales, también puedes iniciar sesión con `demo.biblioteca@example.test` y `BibliotecaDemo2026!`.

3. Envía **GET** a `http://127.0.0.1:8000/api/books` con **No Auth**. Espera **401 Unauthorized**. A continuación, en **Authorization** de la colección elige **Bearer Token** y pega el token sin comillas. En las peticiones protegidas usa **Inherit auth from parent**. Envía **GET** a `http://127.0.0.1:8000/api/auth/me` y comprueba que responde **200 OK** con el correo de tu usuario.

### Catálogo de libros

Crea un ejemplar para esta prueba. Copia el número de `data.id` que devuelve el POST. En los ejemplos, el libro tiene ID **12**. Sustituye el 12 por el ID de tu ejemplar de prueba cada vez que aparezca, incluida la petición DELETE. Escribe el número directamente en la URL.

**POST** `http://127.0.0.1:8000/api/books`

```json
{
  "title": "Cuentos de barro",
  "author": "Salarrué"
}
```

Resultado esperado **201** y el ID del nuevo ejemplar.

**GET** `http://127.0.0.1:8000/api/books`

Body vacío.

Resultado esperado **200** y el catálogo paginado en `data`.

**GET** `http://127.0.0.1:8000/api/books/12`

Body vacío.

Resultado esperado **200** con el título y el autor enviados.

**PATCH** `http://127.0.0.1:8000/api/books/12`

```json
{
  "title": "Cuentos de barro (prueba)"
}
```

Resultado esperado **200**. Cambia el título y se conserva el autor.

**PUT** `http://127.0.0.1:8000/api/books/12`

```json
{
  "title": "Cuentos de barro",
  "author": "Salarrué"
}
```

Resultado esperado **200** con los datos actualizados.

### Préstamo y devolución

1. Envía **POST** a `http://127.0.0.1:8000/api/loans` con el siguiente cuerpo. Cambia la fecha de ejemplo por una fecha futura. En `book_id`, escribe el ID de tu ejemplar como número.

   ```json
   {
     "book_id": 12,
     "borrower_name": "Ana López",
     "borrower_reference": "LECTOR-001",
     "due_on": "2030-12-15"
   }
   ```

2. Espera **201 Created**. Copia el `data.id` de esta respuesta: identifica el préstamo. Para la devolución se usa **9** como ejemplo. Envía **GET** a `http://127.0.0.1:8000/api/loans?status=active&book_id=12` y comprueba que aparece el préstamo.
3. Sustituye el 9 por el ID real del préstamo y envía **PATCH** a `http://127.0.0.1:8000/api/loans/9/return` con **Body → none**. Espera **200 OK** con una fecha en `data.returned_at`.

### Eliminación y cierre de sesión

| Método | URL | Resultado esperado |
| --- | --- | --- |
| DELETE | `http://127.0.0.1:8000/api/books/12` | **204 No Content** al eliminar el ejemplar de prueba después de devolverlo. |
| GET | `http://127.0.0.1:8000/api/books/12` | **404 Not Found** al consultar el ejemplar eliminado. |
| POST | `http://127.0.0.1:8000/api/auth/logout` | **204 No Content** al cerrar sesión con el token actual. |
| GET | `http://127.0.0.1:8000/api/auth/me` | **401 Unauthorized** al reutilizar exactamente el mismo token. |

## Credenciales y control de acceso

- Las contraseñas se guardan con Argon2id. El inicio de sesión entrega un JWT firmado con HS256, válido por 60 minutos por defecto. `JWT_TTL` se expresa en minutos.
- Las rutas de la API verifican el token enviado en la cabecera y funcionan sin cookies de sesión. La tabla `cache` conserva los identificadores revocados entre peticiones y reinicios. Vaciar esa caché elimina también las revocaciones vigentes.
- En local puedes registrar la cuenta de la práctica directamente. Para restringir las altas a bibliotecarios invitados, define un valor privado en `LIBRARY_REGISTRATION_CODE` y envíalo como `invitation_code` al registrarte. En `APP_ENV=production` el registro exige ese código. Las peticiones de un despliegue público deben usar HTTPS.
- Ante credenciales o tokens inválidos se devuelve `401`. Un identificador inexistente en una consulta devuelve `404`, prestar o retirar un ejemplar ocupado devuelve `409` y los datos de entrada inválidos devuelven `422`. Al superar el límite de intentos de registro o inicio de sesión se devuelve `429`.

## Verificación y entrega

Las pruebas reconstruyen las tablas de `biblioteca_jwt_test`. Reserva esa base exclusivamente para datos de prueba. Créala en la misma instancia y da al usuario configurado en `.env` permisos para crear y eliminar tablas en ella.

```sql
CREATE DATABASE IF NOT EXISTS biblioteca_jwt_test CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
```

```shell
php artisan config:clear
php artisan route:list --path=api
php artisan test
```

Las pruebas utilizan MySQL y una clave JWT temporal. Cubren el registro, la protección de rutas, la caducidad y revocación del token, el CRUD con PUT y PATCH, los préstamos duplicados y la conservación del historial después de retirar un libro.

Para GitHub, publica el contenido de la carpeta que contiene `artisan`, con `composer.lock`, `.env.example` y `.gitignore`. Git excluye las claves de `.env`, las dependencias de `vendor/` y los archivos generados.

Consulta la documentación del paquete sobre [instalación y clave secreta](https://jwt-auth.readthedocs.io/en/develop/laravel-installation/) y [operaciones del guard JWT](https://jwt-auth.readthedocs.io/en/develop/auth-guard/).
