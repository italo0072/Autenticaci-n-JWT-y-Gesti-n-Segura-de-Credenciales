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

## Probar el flujo desde PowerShell

Deja el servidor abierto y usa una segunda terminal. En el primer bloque, escribe el correo y elige la contraseña de tu cuenta local. Ejecuta la línea de registro una sola vez por correo.

```powershell
$api = 'http://127.0.0.1:8000/api'
$json = 'application/json; charset=utf-8'
$cred = Get-Credential -UserName 'ana@example.test' -Message 'Ingresa la contraseña local de tu bibliotecario'
$login = @{ email = $cred.UserName; password = $cred.GetNetworkCredential().Password }
$registro = $login + @{ name = 'Ana' }
Invoke-RestMethod -Method Post -Uri "$api/auth/register" -ContentType $json -Body ($registro | ConvertTo-Json)

$sesion = Invoke-RestMethod -Method Post -Uri "$api/auth/login" -ContentType $json -Body ($login | ConvertTo-Json)
$headers = @{ Authorization = "Bearer $($sesion.access_token)" }
Invoke-RestMethod -Uri "$api/auth/me" -Headers $headers
```

Crea un ejemplar y presta ese mismo `id`. El ejemplo fija el vencimiento a siete días de hoy.

```powershell
$libro = @{ title = 'Cuentos de barro'; author = 'Salarrué' }
$ejemplar = (Invoke-RestMethod -Method Post -Uri "$api/books" -Headers $headers -ContentType $json -Body ($libro | ConvertTo-Json)).data
$datos = @{
    book_id = $ejemplar.id
    borrower_name = 'María López'
    borrower_reference = 'L-001'
    due_on = (Get-Date).AddDays(7).ToString('yyyy-MM-dd')
}
$prestamo = (Invoke-RestMethod -Method Post -Uri "$api/loans" -Headers $headers -ContentType $json -Body ($datos | ConvertTo-Json)).data
Invoke-RestMethod -Uri "$api/loans?status=active" -Headers $headers
Invoke-RestMethod -Method Patch -Uri "$api/loans/$($prestamo.id)/return" -Headers $headers
Invoke-RestMethod -Method Post -Uri "$api/auth/logout" -Headers $headers
```

Comprueba la revocación reutilizando el mismo token. El resultado esperado es `401`.

```powershell
try {
    Invoke-RestMethod -Uri "$api/books" -Headers $headers -ErrorAction Stop
} catch {
    [int]$_.Exception.Response.StatusCode
}
```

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
