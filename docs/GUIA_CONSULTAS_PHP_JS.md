# Guía para Principiantes: Cómo Consulta la Base de Datos SoundSync (PHP + JavaScript + MySQL)

Esta guía explica paso a paso, desde cero y con ejemplos reales del proyecto **SoundSync (`UCG_AppMusical`)**, cómo se comunica una aplicación web hecha con **JavaScript** en el navegador y **PHP + MySQL** en el servidor.

---

## 1. ¿Cómo funciona la arquitectura general?

Cuando haces clic en un botón de la aplicación (por ejemplo, buscar una canción, cambiar de usuario o crear un artista), el navegador **nunca** habla directamente con MySQL. En su lugar, la petición sigue siempre el mismo viaje de 5 pasos:

```mermaid
sequenceDiagram
    actor U as Usuario (Navegador)
    participant JS as JavaScript (assets/js/)
    participant PHP as Endpoint PHP (api/*.php)
    participant PDO as Conexión PDO (config/db.php)
    participant DB as MySQL (UCG_AppMusical)

    U->>JS: 1. Hace clic o escribe en un formulario
    JS->>PHP: 2. Envía petición HTTP con fetch() (GET/POST/PUT/DELETE)
    PHP->>PDO: 3. Prepara y ejecuta consulta SQL segura (Prepared Statement)
    PDO->>DB: 4. MySQL procesa el SQL y devuelve filas o ID insertado
    DB-->>PHP: Filas como arreglo asociativo
    PHP-->>JS: 5. Responde en formato JSON ({ ok: true, ... })
    JS-->>U: Actualiza el HTML en pantalla sin recargar toda la página
```

### ¿Por qué JavaScript no se conecta directamente a MySQL?
1. **Seguridad**: Todo el código JavaScript es visible para cualquier visitante (clic derecho → *Ver código fuente*). Si pusieras la contraseña de MySQL en JS, cualquiera podría borrar tu base de datos.
2. **Control y validación**: PHP actúa como "guardia de seguridad": valida que los datos sean correctos, revisa los tipos, ejecuta el SQL de forma segura y decide exactamente qué información devolver.
3. **Separación de responsabilidades**:
   - `index.php` + `modules/` → entregan la **interfaz visual (HTML)** de cada ruta (`/`, `/catalogo`, `/estadisticas`, `/usuarios`, `/admin`, etc.).
   - `api/*.php` → son los **endpoints de datos (JSON)** que consultan y modifican MySQL.
   - `assets/js/app.js` y `assets/js/admin.js` → piden datos a `api/*.php` usando `fetch()` y los dibujan en pantalla.

---

## 2. Paso 1 en el Servidor: Conectar PHP con MySQL usando PDO

Toda la conexión está centralizada en un único archivo: `config/db.php`. Así, si cambias de servidor o contraseña, solo editas un lugar.

```php
// config/db.php
function obtenerConexion(): PDO
{
    static $pdo = null; // Patrón Singleton: reutiliza la misma conexión en la petición
    if ($pdo instanceof PDO) {
        return $pdo;
    }

    // Lee variables de entorno o usa valores locales por defecto
    $host = getenv('DB_HOST') ?: '127.0.0.1';
    $port = getenv('DB_PORT') ?: '3306';
    $db   = getenv('DB_NAME') ?: 'UCG_AppMusical';
    $user = getenv('DB_USER') ?: 'root';
    $pass = getenv('DB_PASS') !== false ? getenv('DB_PASS') : '1234';

    // DSN (Data Source Name): dirección de la base de datos
    $dsn = sprintf('mysql:host=%s;port=%s;dbname=%s;charset=utf8mb4', $host, $port, $db);

    $opciones = [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION, // Lanza excepciones si falla SQL
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,       // Devuelve arreglos ['columna' => valor]
        PDO::ATTR_EMULATE_PREPARES   => false,                  // Usa sentencias preparadas nativas de MySQL
    ];

    $pdo = new PDO($dsn, $user, $pass, $opciones);
    $pdo->exec('SET NAMES utf8mb4 COLLATE utf8mb4_unicode_ci');
    $pdo->exec('SET SESSION group_concat_max_len = 8192');

    return $pdo;
}
```

### ¿Qué significa cada configuración importante?
| Opción | ¿Para qué sirve? |
| :--- | :--- |
| `static $pdo = null` | Evita abrir múltiples conexiones a MySQL durante una misma petición HTTP. |
| `charset=utf8mb4` + `SET NAMES ...` | Permite guardar y leer acentos (`ñ`, `á`) y emojis (`🎵`, `💜`) sin corromper texto ni provocar errores de colación (`ERROR 1267`). |
| `PDO::ATTR_ERRMODE => ERRMODE_EXCEPTION` | Si ocurre un error en SQL, PHP lanza una excepción capturable con `try / catch` en lugar de fallar en silencio. |
| `PDO::ATTR_DEFAULT_FETCH_MODE => FETCH_ASSOC` | Hace que cada fila venga como `['titulo' => 'FULANITO', 'duracion' => '00:02:38']` (ideal para convertirlo directamente a JSON). |
| `PDO::ATTR_EMULATE_PREPARES => false` | Obliga a MySQL a compilar por separado el SQL y los datos del usuario, brindando protección real contra **Inyección SQL**. |
| `group_concat_max_len = 8192` | Amplía el límite de `GROUP_CONCAT()` (por defecto 1024 caracteres) al concatenar géneros de un artista. |

---

## 3. Paso 2 en el Servidor: Recibir datos y responder JSON (`api/_helpers.php`)

Todos los archivos dentro de `api/` incluyen `api/_helpers.php`, que provee tres utilidades clave:

1. **Leer el cuerpo JSON enviado por JavaScript** (`POST`, `PUT`, `PATCH`, `DELETE`):
   ```php
   function getJsonBody(): array
   {
       $raw = (string) file_get_contents('php://input');
       $decoded = json_decode($raw, true);
       return is_array($decoded) ? $decoded : [];
   }
   ```
   > **Nota para principiantes**: Cuando JavaScript envía datos con `GET` (ej. `/api/search.php?q=pop&user_id=1`), PHP los lee en `$_GET['q']`. Cuando JavaScript envía un objeto JSON en el cuerpo de un `POST`/`PUT`/`DELETE`, PHP **no** lo pone en `$_POST`; por eso se lee desde `php://input` con `getJsonBody()`.

2. **Responder con éxito en JSON**:
   ```php
   function sendJson(array $payload, int $status = 200): never
   {
       http_response_code($status);
       header('Content-Type: application/json; charset=utf-8');
       echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
       exit;
   }
   ```

3. **Responder con error estandarizado**:
   ```php
   function sendError(string $message, int $status = 400): never
   {
       sendJson(['ok' => false, 'error' => $message], $status);
   }
   ```
   Así JavaScript siempre sabe si la petición funcionó revisando `data.ok` y puede mostrar `data.error` en una notificación (*toast*).

---

## 4. Paso 3 en el Servidor: Hacer Consultas SQL Seguras

En PHP con PDO existen **dos formas** de ejecutar una consulta:

### A. Sin datos del usuario: `$pdo->query()`
Solo úsalo cuando la consulta es 100% fija y **no recibe ningún parámetro externo** (como contar géneros en `api/_helpers.php`):
```php
$rows = $pdo->query(
    'SELECT g.id_genero, g.nombre, g.descripcion, g.color_hex,
            COUNT(c.id_cancion) AS total_canciones
     FROM generos g
     LEFT JOIN canciones c ON g.id_genero = c.generos_id_genero
     GROUP BY g.id_genero, g.nombre, g.descripcion, g.color_hex
     ORDER BY g.id_genero ASC'
)->fetchAll();
```
- `fetchAll()` devuelve **todas** las filas encontradas (un arreglo de arreglos).
- `fetch()` devuelve solo **una** fila (o `false` si no existe).
- `fetchColumn()` devuelve un **único valor** (ej. el número de un `SELECT COUNT(*)`).

### B. Con datos del usuario: `$pdo->prepare()` + `$stmt->execute()` (OBLIGATORIO)
Nunca hagas esto:
```php
// ❌ PELIGROSO — Vulnerable a Inyección SQL (SQL Injection)
$q = $_GET['q'];
$pdo->query("SELECT * FROM artistas WHERE nombre LIKE '%$q%'");
```
Si alguien escribe `' OR '1'='1`, podría manipular tu consulta.

En SoundSync siempre usamos **marcadores de posición (placeholders)** con dos puntos (`:q`, `:id_artista`, `:uid`):
```php
// ✅ SEGURO — Ejemplo real de api/search.php
$stmtArtists = $pdo->prepare(
    "SELECT id_artista, nombre, COALESCE(pais_origen, 'Internacional') AS pais_origen
     FROM artistas
     WHERE nombre LIKE CONCAT('%', :q, '%')
     ORDER BY nombre ASC
     LIMIT 15"
);
$stmtArtists->execute([':q' => $q]);
$artists = $stmtArtists->fetchAll();
```

> **Regla importante de PDO nativo (`ATTR_EMULATE_PREPARES => false`)**:
> No repitas el mismo nombre de marcador (`:q`) varias veces dentro de la misma consulta o MySQL/PDO lanzará el error `SQLSTATE[HY093]: Invalid parameter number`. Por eso en `api/search.php` se usan nombres distintos:
> ```php
> WHERE c.titulo  LIKE CONCAT('%', :q1, '%')
>    OR a.nombre  LIKE CONCAT('%', :q2, '%')
>    OR al.nombre LIKE CONCAT('%', :q3, '%')
>    OR g.nombre  LIKE CONCAT('%', :q4, '%')
> ```
> Y se pasan en `$stmt->execute([':q1' => $q, ':q2' => $q, ':q3' => $q, ':q4' => $q])`.

### C. Filtros opcionales (Ejemplo: Filtro por Usuario Activo)
En SoundSync el usuario puede elegir *"Todos los usuarios"* (`user_id = 0`) o un perfil concreto (`user_id = 3`). Fíjate en cómo lo resolvemos de forma limpia y segura en `api/_helpers.php` y `api/stats.php`:

```php
$userId = max(0, (int) ($_GET['user_id'] ?? 0)); // Siempre convertir a entero
$userJoinAnd = $userId > 0 ? 'AND h.usuarios_id_usuario = :uid' : '';

$stmt = $pdo->prepare("
    SELECT c.id_cancion, c.titulo, COUNT(h.id_reproduccion) AS total_reproducciones
    FROM canciones c
    LEFT JOIN historial_reproducciones h
      ON c.id_cancion = h.id_cancion {$userJoinAnd}
    GROUP BY c.id_cancion, c.titulo
");

$params = $userId > 0 ? [':uid' => $userId] : [];
$stmt->execute($params);
```
Nota que la única parte que se inserta en el string SQL es una cláusula fija escrita por el programador (`AND h.usuarios_id_usuario = :uid`); el valor real del usuario **siempre** viaja por separado en `$params[':uid']`.

---

## 5. Paso 4 en el Servidor: Insertar, Actualizar, Eliminar y Transacciones

### A. `INSERT` simple con manejo de duplicados (`api/users.php`)
```php
try {
    $stmt = $pdo->prepare('INSERT INTO usuarios (nombre_usuario) VALUES (:nombre)');
    $stmt->execute([':nombre' => mb_substr($nombre, 0, 45)]);
} catch (PDOException $e) {
    // Código SQLSTATE 23000 = Violación de restricción UNIQUE o FOREIGN KEY
    if ((string) $e->getCode() === '23000') {
        sendError("Ya existe el usuario \"{$nombre}\".", 409); // 409 Conflict
    }
    throw $e;
}

// Recuperar el ID autogenerado (AUTO_INCREMENT)
$nuevoId = (int) $pdo->lastInsertId();
sendJson(['ok' => true, 'id_usuario' => $nuevoId], 201); // 201 Created
```

### B. Transacciones: cuando debes escribir en 2 tablas al mismo tiempo (`api/artists.php` y `api/admin.php`)
Al crear un artista, debemos:
1. Insertar el artista en `artistas`.
2. Enlazarlo con sus géneros seleccionados en la tabla puente `artistas_has_generos`.

¿Qué pasa si el paso 1 funciona pero el paso 2 falla? Sin una transacción quedaría un artista "huérfano" sin género. Con una **transacción** garantizamos *"todo o nada"* (atomicidad):

```php
try {
    $pdo->beginTransaction(); // 1. Inicia la transacción

    $stmt = $pdo->prepare(
        'INSERT INTO artistas (nombre, pais_origen, fecha_nacimiento)
         VALUES (:nombre, :pais_origen, :fecha_nacimiento)'
    );
    $stmt->execute([
        ':nombre'           => $nombre,
        ':pais_origen'      => $pais ?: null,
        ':fecha_nacimiento' => $fecha,
    ]);
    $artistId = (int) $pdo->lastInsertId();

    $stmtLink = $pdo->prepare(
        'INSERT IGNORE INTO artistas_has_generos (artistas_id_artista, generos_id_genero)
         VALUES (:id_artista, :id_genero)'
    );
    foreach ($generosIds as $gid) {
        $stmtLink->execute([':id_artista' => $artistId, ':id_genero' => (int) $gid]);
    }

    $pdo->commit(); // 2. Si todo salió bien, confirma los cambios en MySQL
} catch (PDOException $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack(); // 3. Si algo falló, deshace TODO lo anterior
    }
    throw $e;
}
```

### C. `UPDATE` y `DELETE` con `ON DELETE CASCADE` (`api/playback.php` y `api/admin.php`)
```php
// Actualizar tiempo real escuchado (api/playback.php)
$stmt = $pdo->prepare(
    'UPDATE historial_reproducciones
     SET duracion_escuchada = :duracion_escuchada
     WHERE id_reproduccion = :id_reproduccion'
);
$stmt->execute([
    ':duracion_escuchada' => secondsToTime($segundosReales),
    ':id_reproduccion'    => $playbackId,
]);

// Eliminar un registro (api/admin.php): MySQL borra automáticamente los hijos por ON DELETE CASCADE
$stmt = $pdo->prepare('DELETE FROM `albumes` WHERE `id_album` = :pk_0');
$stmt->execute([':pk_0' => $idAlbum]);
```

---

## 6. Paso 5 en el Navegador: Cómo JavaScript Llama a PHP (`fetch` + `async/await`)

En lugar de repetir `fetch(...)` con cabeceras y validaciones en todas partes, SoundSync envuelve todo en una función reutilizable (`apiRequest` en `assets/js/app.js` y `apiCall` en `assets/js/admin.js`):

```javascript
// assets/js/app.js
const APP_BASE = window.APP_BASE || '';

function apiUrl(relPath) {
  return `${APP_BASE}/${String(relPath).replace(/^\/+/, '')}`;
}

async function apiRequest(url, options = {}) {
  const resolvedUrl = /^(?:https?:|\/)/i.test(url) ? url : apiUrl(url);
  const res = await fetch(resolvedUrl, {
    headers: { 'Content-Type': 'application/json', Accept: 'application/json' },
    ...options,
  });

  // Convierte el texto JSON de PHP en un objeto JavaScript real
  const data = await res.json().catch(() => ({
    ok: false,
    error: 'Respuesta JSON inválida del servidor.',
  }));

  // Si HTTP no es 2xx o PHP devolvió ok: false, lanza un error para el catch()
  if (!res.ok || data.ok === false) {
    throw new Error(data.error || `Error HTTP ${res.status}`);
  }
  return data;
}
```

### ¿Por qué existe `window.APP_BASE` y `apiUrl()`?
Como la app tiene páginas en subrutas (`/catalogo`, `/admin/artistas`), si hicieras `fetch('api/admin.php')` desde `/admin/artistas`, el navegador buscaría `/admin/api/admin.php` (404).
En cambio, PHP inyecta `window.APP_BASE` (vacío `""` en `localhost:8000`, o `"/UCG_AppMusical"` en XAMPP `htdocs/UCG_AppMusical`), y `apiUrl('api/admin.php')` siempre genera la ruta exacta `/api/admin.php`.

### Ejemplos prácticos de los 4 métodos HTTP desde JavaScript

#### 1) Lectura (`GET`) con parámetros en la URL
Usa siempre `encodeURIComponent()` para que espacios, acentos o símbolos (`&`, `?`) no rompan la URL:
```javascript
async function buscarCanciones(texto, userId) {
  try {
    const url = `api/search.php?q=${encodeURIComponent(texto)}&user_id=${userId}`;
    const data = await apiRequest(url); // GET es el método por defecto
    console.log('Canciones encontradas:', data.songs);
  } catch (err) {
    showToast(`⚠️ ${err.message}`);
  }
}
```

#### 2) Creación (`POST`) enviando JSON
```javascript
async function crearUsuario(nombre) {
  try {
    const res = await apiRequest('api/users.php', {
      method: 'POST',
      body: JSON.stringify({ nombre_usuario: nombre }),
    });
    showToast(`✅ ${res.mensaje} (ID #${res.id_usuario})`);
  } catch (err) {
    showToast(`⚠️ ${err.message}`);
  }
}
```

#### 3) Actualización (`PUT` / `PATCH`) y Eliminación (`DELETE`)
```javascript
// PATCH: actualizar segundos escuchados en api/playback.php
await apiRequest('api/playback.php', {
  method: 'PATCH',
  body: JSON.stringify({
    id_reproduccion: currentPlaybackId,
    segundos_reales: 95,
  }),
});

// DELETE: eliminar un registro desde el panel admin
await apiCall(apiUrl('api/admin.php'), {
  method: 'DELETE',
  body: JSON.stringify({
    table: 'canciones',
    pk: { id_cancion: 42 },
  }),
});
```

#### 4) Subir archivos (Portadas e MP3) con `FormData`
Los archivos binarios **no** se envían como JSON. Se usa `FormData` y **no** se define el header `Content-Type` manualmente (el navegador coloca `multipart/form-data` con su límite automáticamente):
```javascript
async function uploadMediaFile(file, type) {
  const fd = new FormData();
  fd.append('type', type); // 'cover' o 'audio'
  fd.append('file', file);

  const res = await fetch(apiUrl('api/upload.php'), { method: 'POST', body: fd });
  const data = await res.json();
  // data.path devuelve "uploads/covers/cover_....jpg" o "uploads/audio/audio_....mp3"
  // Después ese texto corto es lo que se guarda en MySQL (no el archivo binario).
  return data;
}
```

### Pintar los datos en HTML sin vulnerabilidades XSS
Antes de insertar textos provenientes de la base de datos dentro de `innerHTML`, SoundSync los pasa por `escapeHtml()` para neutralizar etiquetas como `<script>`:

```javascript
function escapeHtml(str) {
  return String(str ?? '')
    .replace(/&/g, '&amp;')
    .replace(/</g, '&lt;')
    .replace(/>/g, '&gt;')
    .replace(/"/g, '&quot;')
    .replace(/'/g, '&#39;');
}

// Uso seguro al renderizar una lista de canciones:
container.innerHTML = songs.map((s) => `
  <div class="p-3 rounded-xl">
    <strong>${escapeHtml(s.titulo)}</strong>
    <span>${escapeHtml(s.artista)}</span>
  </div>
`).join('');
```

---

## 7. Taller Práctico: Cómo Agregar una Nueva Consulta en 4 Pasos

Supongamos que quieres agregar un endpoint que devuelva **las 5 canciones más largas del catálogo**.

### Paso 1: Escribe y prueba la consulta SQL
```sql
SELECT c.id_cancion, c.titulo, c.duracion, a.nombre AS artista
FROM canciones c
INNER JOIN albumes al ON c.id_album = al.id_album
INNER JOIN artistas a ON al.id_artista = a.id_artista
ORDER BY TIME_TO_SEC(c.duracion) DESC
LIMIT :limite;
```

### Paso 2: Crea el archivo PHP `api/longest.php`
```php
<?php
declare(strict_types=1);
require_once __DIR__ . '/_helpers.php';

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    sendError('Método no permitido. Usa GET.', 405);
}

try {
    $pdo = obtenerConexion();
    $limite = max(1, min(20, (int) ($_GET['limit'] ?? 5)));

    $stmt = $pdo->prepare(
        'SELECT c.id_cancion, c.titulo, c.duracion, a.nombre AS artista
         FROM canciones c
         INNER JOIN albumes al ON c.id_album = al.id_album
         INNER JOIN artistas a ON al.id_artista = a.id_artista
         ORDER BY TIME_TO_SEC(c.duracion) DESC
         LIMIT :limite'
    );
    // Para LIMIT con ATTR_EMULATE_PREPARES = false, enlaza como entero (PARAM_INT)
    $stmt->bindValue(':limite', $limite, PDO::PARAM_INT);
    $stmt->execute();

    sendJson([
        'ok'    => true,
        'songs' => $stmt->fetchAll(),
    ]);
} catch (Throwable $e) {
    sendError('Error al consultar canciones más largas: ' . $e->getMessage(), 500);
}
```

### Paso 3: Consúmelo desde JavaScript
```javascript
async function cargarCancionesMasLargas() {
  try {
    const res = await apiRequest('api/longest.php?limit=5');
    const html = res.songs
      .map((s) => `<li>${escapeHtml(s.titulo)} — ${escapeHtml(s.artista)} (${escapeHtml(s.duracion)})</li>`)
      .join('');
    document.getElementById('miLista').innerHTML = html;
  } catch (err) {
    showToast(`⚠️ ${err.message}`);
  }
}
```

### Paso 4: Pruébalo rápido desde el navegador o la terminal
- Abre `http://localhost:8000/api/longest.php?limit=5` en el navegador y verifica que ves un JSON válido con `"ok": true`.
- Revisa la pestaña **Network (Red)** de las DevTools del navegador (`F12`) para inspeccionar el código HTTP, los parámetros enviados y la respuesta JSON.

---

## 8. Errores Comunes de Principiantes y Cómo Resolverlos

| Error / Síntoma | Causa típica | Cómo solucionarlo |
| :--- | :--- | :--- |
| `Respuesta JSON inválida del servidor` | PHP imprimió un `Warning` o HTML antes de `echo json_encode(...)`. | Abre el endpoint directo en el navegador o revisa la pestaña *Network → Response* en DevTools para leer el mensaje real de PHP. |
| `SQLSTATE[HY093]: Invalid parameter number` | Reutilizaste el mismo marcador `:q` dos veces con `ATTR_EMULATE_PREPARES => false`, o enviaste en `execute()` una clave que no está en el SQL. | Usa nombres únicos (`:q1`, `:q2`) y asegúrate de que las claves del arreglo coincidan exactamente con el SQL. |
| `SQLSTATE[23000]: Integrity constraint violation` | Intentaste insertar un valor `UNIQUE` repetido (ej. mismo `nombre_usuario`) o un `id_*` de llave foránea que no existe. | Captura `PDOException`, revisa `$e->getCode() === '23000'` y devuelve un error amigable HTTP `409`. |
| `SQLSTATE[HY000] [1267] Illegal mix of collations` | La conexión usa `utf8mb4_0900_ai_ci` y las tablas `utf8mb4_unicode_ci`. | Mantén `SET NAMES utf8mb4 COLLATE utf8mb4_unicode_ci` en `config/db.php` y todas las tablas en `utf8mb4_unicode_ci`. |
| `LIMIT :limit` falla con error de sintaxis SQL | Pasaste `:limit` dentro de `$stmt->execute([':limit' => 25])` (PDO lo trata como string `'25'`). | Usa `$stmt->bindValue(':limit', $limit, PDO::PARAM_INT);` antes de `$stmt->execute()`. |
| `Promise { <pending> }` en consola JS | Olvidaste escribir `await` delante de `apiRequest(...)` o `res.json()`. | Marca la función contenedora como `async` y antepone `await`. |
| `404 Not Found` al llamar a `api/...` desde `/admin/artistas` | Se usó ruta relativa sin base (`api/admin.php`) desde una subcarpeta virtual. | Usa siempre `apiUrl('api/...')` para construir la ruta absoluta desde `window.APP_BASE`. |
