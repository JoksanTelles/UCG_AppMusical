<?php
declare(strict_types=1);

require_once __DIR__ . '/_helpers.php';

/**
 * Esquema administrativo para las tablas de UCG_AppMusical (db.sql)
 * con operaciones CRUD completas, enlace automático artista-género y ON DELETE CASCADE.
 *
 * @return array<string, array<string, mixed>>
 */
function getAdminSchema(): array
{
    return [
        'generos' => [
            'label'          => 'Géneros',
            'singular'       => 'Género',
            'route'          => '/admin/generos',
            'icon'           => '🎸',
            'description'    => 'Catálogo de géneros musicales con descripción y color para gráficas.',
            'pk'             => ['id_genero'],
            'auto_increment' => true,
            'cascade_note'   => 'Eliminar un género borra en cascada sus vínculos en artistas_has_generos, sus canciones y el historial de reproducción asociado.',
            'fields'         => [
                ['name' => 'id_genero', 'label' => 'ID', 'type' => 'number', 'readonly' => true, 'pk' => true],
                ['name' => 'nombre', 'label' => 'Nombre', 'type' => 'text', 'required' => true, 'maxlength' => 80],
                ['name' => 'descripcion', 'label' => 'Descripción', 'type' => 'text', 'required' => true, 'maxlength' => 180],
                ['name' => 'color_hex', 'label' => 'Color Hex', 'type' => 'color', 'required' => true, 'default' => '#8B5CF6', 'maxlength' => 7],
            ],
        ],
        'artistas' => [
            'label'          => 'Artistas',
            'singular'       => 'Artista',
            'route'          => '/admin/artistas',
            'icon'           => '🎤',
            'description'    => 'Catálogo de artistas con selección de género(s) enlazados automáticamente en artistas_has_generos.',
            'pk'             => ['id_artista'],
            'auto_increment' => true,
            'cascade_note'   => 'Eliminar un artista borra en cascada sus géneros asignados, álbumes, canciones y el historial de reproducciones asociado.',
            'fields'         => [
                ['name' => 'id_artista', 'label' => 'ID', 'type' => 'number', 'readonly' => true, 'pk' => true],
                ['name' => 'nombre', 'label' => 'Nombre', 'type' => 'text', 'required' => true, 'maxlength' => 150],
                ['name' => 'pais_origen', 'label' => 'País de Origen', 'type' => 'text', 'required' => false, 'nullable' => true, 'maxlength' => 100],
                ['name' => 'fecha_nacimiento', 'label' => 'Nacimiento / Debut', 'type' => 'date', 'required' => true, 'default' => '2000-01-01'],
                ['name' => 'generos_ids', 'label' => 'Género(s) Musical(es)', 'type' => 'multi_fk', 'fk_table' => 'generos', 'required' => true, 'virtual' => true],
            ],
        ],
        'albumes' => [
            'label'          => 'Álbumes',
            'singular'       => 'Álbum',
            'route'          => '/admin/albumes',
            'icon'           => '💿',
            'description'    => 'Álbumes, EPs y sencillos con portada local (uploads/covers/) o URL externa.',
            'pk'             => ['id_album'],
            'auto_increment' => true,
            'cascade_note'   => 'Eliminar un álbum borra en cascada todas sus canciones y su historial de reproducciones.',
            'fields'         => [
                ['name' => 'id_album', 'label' => 'ID', 'type' => 'number', 'readonly' => true, 'pk' => true],
                ['name' => 'nombre', 'label' => 'Nombre del Álbum', 'type' => 'text', 'required' => true, 'maxlength' => 150],
                ['name' => 'fecha_lanzamiento', 'label' => 'Lanzamiento', 'type' => 'date', 'required' => true, 'default' => '2025-01-01'],
                ['name' => 'id_artista', 'label' => 'Artista', 'type' => 'fk', 'fk_table' => 'artistas', 'required' => true],
                ['name' => 'portada', 'label' => 'Portada (Subir o URL)', 'type' => 'image', 'required' => false, 'nullable' => true, 'maxlength' => 255],
            ],
        ],
        'canciones' => [
            'label'          => 'Canciones',
            'singular'       => 'Canción',
            'route'          => '/admin/canciones',
            'icon'           => '🎵',
            'description'    => 'Pistas del catálogo musical con duración TIME, emoji opcional (si no hay portada) y MP3/YouTube.',
            'pk'             => ['id_cancion'],
            'auto_increment' => true,
            'cascade_note'   => 'Eliminar una canción borra en cascada todos sus registros en historial_reproducciones.',
            'fields'         => [
                ['name' => 'id_cancion', 'label' => 'ID', 'type' => 'number', 'readonly' => true, 'pk' => true],
                ['name' => 'titulo', 'label' => 'Título', 'type' => 'text', 'required' => true, 'maxlength' => 200],
                ['name' => 'duracion', 'label' => 'Duración (HH:MM:SS)', 'type' => 'time', 'required' => true, 'default' => '00:03:00'],
                ['name' => 'id_album', 'label' => 'Álbum', 'type' => 'fk', 'fk_table' => 'albumes', 'required' => true],
                ['name' => 'generos_id_genero', 'label' => 'Género', 'type' => 'fk', 'fk_table' => 'generos', 'required' => true],
                ['name' => 'emoji', 'label' => 'Emoji (opcional)', 'type' => 'text', 'required' => false, 'nullable' => true, 'maxlength' => 16],
                ['name' => 'audio_url', 'label' => 'Audio MP3 o URL YouTube', 'type' => 'audio', 'required' => false, 'nullable' => true, 'maxlength' => 255],
            ],
        ],
        'usuarios' => [
            'label'          => 'Usuarios',
            'singular'       => 'Usuario',
            'route'          => '/admin/usuarios',
            'icon'           => '👥',
            'description'    => 'Perfiles de usuario que registran actividad en el historial.',
            'pk'             => ['id_usuario'],
            'auto_increment' => true,
            'cascade_note'   => 'Eliminar un usuario borra en cascada todo su historial en historial_reproducciones.',
            'fields'         => [
                ['name' => 'id_usuario', 'label' => 'ID', 'type' => 'number', 'readonly' => true, 'pk' => true],
                ['name' => 'nombre_usuario', 'label' => 'Nombre de Usuario', 'type' => 'text', 'required' => true, 'maxlength' => 45],
            ],
        ],
        'historial_reproducciones' => [
            'label'          => 'Historial de Reproducciones',
            'singular'       => 'Reproducción',
            'route'          => '/admin/historial',
            'icon'           => '▶',
            'description'    => 'Registro transaccional de escuchas por canción y usuario.',
            'pk'             => ['id_reproduccion'],
            'auto_increment' => true,
            'cascade_note'   => 'Elimina únicamente este evento del historial de reproducciones.',
            'fields'         => [
                ['name' => 'id_reproduccion', 'label' => 'ID', 'type' => 'number', 'readonly' => true, 'pk' => true],
                ['name' => 'id_cancion', 'label' => 'Canción', 'type' => 'fk', 'fk_table' => 'canciones', 'required' => true],
                ['name' => 'fecha_reproduccion', 'label' => 'Fecha y Hora', 'type' => 'datetime', 'required' => true, 'default' => date('Y-m-d H:i:s')],
                ['name' => 'duracion_escuchada', 'label' => 'Duración Escuchada (HH:MM:SS)', 'type' => 'time', 'required' => true, 'default' => '00:03:00'],
                ['name' => 'usuarios_id_usuario', 'label' => 'Usuario', 'type' => 'fk', 'fk_table' => 'usuarios', 'required' => true],
            ],
        ],
        'artistas_has_generos' => [
            'label'          => 'Artista ↔ Género',
            'singular'       => 'Relación Artista-Género',
            'route'          => '/admin/artistas',
            'icon'           => '🔗',
            'description'    => 'Tabla puente N:M administrada automáticamente desde /admin/artistas.',
            'pk'             => ['artistas_id_artista', 'generos_id_genero'],
            'auto_increment' => false,
            'cascade_note'   => 'Elimina únicamente la asociación entre este artista y este género.',
            'fields'         => [
                ['name' => 'artistas_id_artista', 'label' => 'Artista', 'type' => 'fk', 'fk_table' => 'artistas', 'required' => true, 'pk' => true],
                ['name' => 'generos_id_genero', 'label' => 'Género', 'type' => 'fk', 'fk_table' => 'generos', 'required' => true, 'pk' => true],
            ],
        ],
    ];
}

/**
 * @return array<string, int>
 */
function fetchAllTableCounts(PDO $pdo): array
{
    $counts = [];
    foreach (array_keys(getAdminSchema()) as $t) {
        $counts[$t] = (int) $pdo->query("SELECT COUNT(*) FROM `{$t}`")->fetchColumn();
    }
    return $counts;
}

/**
 * Datos generales consolidados para el Dashboard Administrativo (/admin).
 *
 * @return array<string, mixed>
 */
function fetchAdminDashboardData(PDO $pdo): array
{
    $counts = fetchAllTableCounts($pdo);

    $media = $pdo->query(
        "SELECT
            (SELECT COUNT(*) FROM albumes WHERE portada IS NOT NULL AND TRIM(portada) <> '') AS albumes_con_portada,
            (SELECT COUNT(*) FROM canciones WHERE audio_url IS NOT NULL AND TRIM(audio_url) <> '' AND (audio_url LIKE '%youtube.com%' OR audio_url LIKE '%youtu.be%')) AS canciones_youtube,
            (SELECT COUNT(*) FROM canciones WHERE audio_url IS NOT NULL AND TRIM(audio_url) <> '' AND audio_url NOT LIKE '%youtube.com%' AND audio_url NOT LIKE '%youtu.be%') AS canciones_mp3,
            (SELECT COUNT(*) FROM canciones WHERE audio_url IS NULL OR TRIM(audio_url) = '') AS canciones_simuladas,
            (SELECT COUNT(DISTINCT artistas_id_artista) FROM artistas_has_generos) AS artistas_con_genero,
            (SELECT ROUND(COALESCE(SUM(TIME_TO_SEC(duracion_escuchada)), 0) / 3600, 1) FROM historial_reproducciones) AS horas_totales"
    )->fetch() ?: [];

    $recentPlays = $pdo->query(
        'SELECT
            h.id_reproduccion,
            h.fecha_reproduccion,
            h.duracion_escuchada,
            c.titulo AS cancion_titulo,
            c.emoji,
            al.portada,
            a.nombre AS artista_nombre,
            u.nombre_usuario
         FROM historial_reproducciones h
         INNER JOIN canciones c ON h.id_cancion = c.id_cancion
         INNER JOIN albumes al  ON c.id_album = al.id_album
         INNER JOIN artistas a  ON al.id_artista = a.id_artista
         INNER JOIN usuarios u  ON h.usuarios_id_usuario = u.id_usuario
         ORDER BY h.fecha_reproduccion DESC, h.id_reproduccion DESC
         LIMIT 8'
    )->fetchAll();

    $genresSummary = $pdo->query(
        'SELECT
            g.id_genero,
            g.nombre,
            g.color_hex,
            COUNT(DISTINCT c.id_cancion) AS total_canciones,
            COUNT(DISTINCT ahg.artistas_id_artista) AS total_artistas
         FROM generos g
         LEFT JOIN canciones c ON g.id_genero = c.generos_id_genero
         LEFT JOIN artistas_has_generos ahg ON g.id_genero = ahg.generos_id_genero
         GROUP BY g.id_genero, g.nombre, g.color_hex
         ORDER BY total_canciones DESC, g.nombre ASC'
    )->fetchAll();

    return [
        'counts'        => $counts,
        'media'         => [
            'albumes_con_portada' => (int) ($media['albumes_con_portada'] ?? 0),
            'canciones_youtube'   => (int) ($media['canciones_youtube'] ?? 0),
            'canciones_mp3'       => (int) ($media['canciones_mp3'] ?? 0),
            'canciones_simuladas' => (int) ($media['canciones_simuladas'] ?? 0),
            'artistas_con_genero' => (int) ($media['artistas_con_genero'] ?? 0),
            'horas_totales'       => (float) ($media['horas_totales'] ?? 0.0),
        ],
        'recentPlays'   => $recentPlays,
        'genresSummary' => $genresSummary,
        'usersSummary'  => fetchUsersWithStats($pdo),
    ];
}

/**
 * @return array<string, array<int, array{id: int, label: string}>>
 */
function fetchLookupOptions(PDO $pdo): array
{
    $cast = static fn(array $rows): array => array_map(
        static fn(array $r): array => ['id' => (int) $r['id'], 'label' => (string) $r['label']],
        $rows
    );

    return [
        'generos'   => $cast($pdo->query('SELECT id_genero AS id, nombre AS label FROM generos ORDER BY nombre ASC')->fetchAll()),
        'artistas'  => $cast($pdo->query("SELECT id_artista AS id, CONCAT(nombre, ' (', COALESCE(pais_origen, 'Global'), ')') AS label FROM artistas ORDER BY nombre ASC")->fetchAll()),
        'albumes'   => $cast($pdo->query(
            "SELECT al.id_album AS id, CONCAT(al.nombre, ' — ', a.nombre, ' (', YEAR(al.fecha_lanzamiento), ')') AS label
             FROM albumes al
             INNER JOIN artistas a ON al.id_artista = a.id_artista
             ORDER BY al.nombre ASC"
        )->fetchAll()),
        'canciones' => $cast($pdo->query(
            "SELECT c.id_cancion AS id, CONCAT(COALESCE(NULLIF(c.emoji, ''), '🎵'), ' ', c.titulo, ' — ', a.nombre) AS label
             FROM canciones c
             INNER JOIN albumes al ON c.id_album = al.id_album
             INNER JOIN artistas a ON al.id_artista = a.id_artista
             ORDER BY c.titulo ASC"
        )->fetchAll()),
        'usuarios'  => $cast($pdo->query('SELECT id_usuario AS id, nombre_usuario AS label FROM usuarios ORDER BY nombre_usuario ASC')->fetchAll()),
    ];
}

/**
 * @param array<string, mixed> $pk
 * @return array<int, array{table: string, label: string, count: int}>
 */
function computeCascadeImpact(PDO $pdo, string $table, array $pk): array
{
    $impact = [];

    if ($table === 'generos') {
        $id = (int) ($pk['id_genero'] ?? 0);
        if ($id <= 0) {
            return [];
        }
        $s1 = $pdo->prepare('SELECT COUNT(*) FROM artistas_has_generos WHERE generos_id_genero = :id');
        $s1->execute([':id' => $id]);
        $s2 = $pdo->prepare('SELECT COUNT(*) FROM canciones WHERE generos_id_genero = :id');
        $s2->execute([':id' => $id]);
        $s3 = $pdo->prepare(
            'SELECT COUNT(*) FROM historial_reproducciones h
             INNER JOIN canciones c ON h.id_cancion = c.id_cancion
             WHERE c.generos_id_genero = :id'
        );
        $s3->execute([':id' => $id]);

        $impact = [
            ['table' => 'artistas_has_generos', 'label' => 'Vínculos Artista↔Género', 'count' => (int) $s1->fetchColumn()],
            ['table' => 'canciones', 'label' => 'Canciones', 'count' => (int) $s2->fetchColumn()],
            ['table' => 'historial_reproducciones', 'label' => 'Historial de Reproducciones', 'count' => (int) $s3->fetchColumn()],
        ];
    } elseif ($table === 'artistas') {
        $id = (int) ($pk['id_artista'] ?? 0);
        if ($id <= 0) {
            return [];
        }
        $s1 = $pdo->prepare('SELECT COUNT(*) FROM artistas_has_generos WHERE artistas_id_artista = :id');
        $s1->execute([':id' => $id]);
        $s2 = $pdo->prepare('SELECT COUNT(*) FROM albumes WHERE id_artista = :id');
        $s2->execute([':id' => $id]);
        $s3 = $pdo->prepare(
            'SELECT COUNT(*) FROM canciones c
             INNER JOIN albumes al ON c.id_album = al.id_album
             WHERE al.id_artista = :id'
        );
        $s3->execute([':id' => $id]);
        $s4 = $pdo->prepare(
            'SELECT COUNT(*) FROM historial_reproducciones h
             INNER JOIN canciones c ON h.id_cancion = c.id_cancion
             INNER JOIN albumes al  ON c.id_album = al.id_album
             WHERE al.id_artista = :id'
        );
        $s4->execute([':id' => $id]);

        $impact = [
            ['table' => 'artistas_has_generos', 'label' => 'Vínculos Artista↔Género', 'count' => (int) $s1->fetchColumn()],
            ['table' => 'albumes', 'label' => 'Álbumes', 'count' => (int) $s2->fetchColumn()],
            ['table' => 'canciones', 'label' => 'Canciones', 'count' => (int) $s3->fetchColumn()],
            ['table' => 'historial_reproducciones', 'label' => 'Historial de Reproducciones', 'count' => (int) $s4->fetchColumn()],
        ];
    } elseif ($table === 'albumes') {
        $id = (int) ($pk['id_album'] ?? 0);
        if ($id <= 0) {
            return [];
        }
        $s1 = $pdo->prepare('SELECT COUNT(*) FROM canciones WHERE id_album = :id');
        $s1->execute([':id' => $id]);
        $s2 = $pdo->prepare(
            'SELECT COUNT(*) FROM historial_reproducciones h
             INNER JOIN canciones c ON h.id_cancion = c.id_cancion
             WHERE c.id_album = :id'
        );
        $s2->execute([':id' => $id]);

        $impact = [
            ['table' => 'canciones', 'label' => 'Canciones', 'count' => (int) $s1->fetchColumn()],
            ['table' => 'historial_reproducciones', 'label' => 'Historial de Reproducciones', 'count' => (int) $s2->fetchColumn()],
        ];
    } elseif ($table === 'canciones') {
        $id = (int) ($pk['id_cancion'] ?? 0);
        if ($id <= 0) {
            return [];
        }
        $s1 = $pdo->prepare('SELECT COUNT(*) FROM historial_reproducciones WHERE id_cancion = :id');
        $s1->execute([':id' => $id]);
        $impact = [
            ['table' => 'historial_reproducciones', 'label' => 'Historial de Reproducciones', 'count' => (int) $s1->fetchColumn()],
        ];
    } elseif ($table === 'usuarios') {
        $id = (int) ($pk['id_usuario'] ?? 0);
        if ($id <= 0) {
            return [];
        }
        $s1 = $pdo->prepare('SELECT COUNT(*) FROM historial_reproducciones WHERE usuarios_id_usuario = :id');
        $s1->execute([':id' => $id]);
        $impact = [
            ['table' => 'historial_reproducciones', 'label' => 'Historial de Reproducciones', 'count' => (int) $s1->fetchColumn()],
        ];
    }

    return array_values(array_filter($impact, static fn(array $it): bool => $it['count'] > 0));
}

/**
 * @return array{rows: array<int, array<string, mixed>>, total: int, page: int, limit: int, total_pages: int}
 */
function fetchAdminTableRows(PDO $pdo, string $table, int $page, int $limit, string $q): array
{
    $offset = ($page - 1) * $limit;
    $params = [];
    $where = '';
    $groupBy = '';

    switch ($table) {
        case 'generos':
            $from = 'FROM generos t';
            $select = 'SELECT t.*';
            $countSql = 'SELECT COUNT(*)';
            $order = 'ORDER BY t.id_genero ASC';
            if ($q !== '') {
                $where = "WHERE t.nombre LIKE CONCAT('%', :q1, '%') OR t.descripcion LIKE CONCAT('%', :q2, '%') OR CAST(t.id_genero AS CHAR) = :q3";
                $params = [':q1' => $q, ':q2' => $q, ':q3' => $q];
            }
            break;

        case 'artistas':
            $from = 'FROM artistas t LEFT JOIN artistas_has_generos ahg ON t.id_artista = ahg.artistas_id_artista LEFT JOIN generos g ON ahg.generos_id_genero = g.id_genero';
            $select = "SELECT t.*, GROUP_CONCAT(DISTINCT g.nombre ORDER BY g.nombre SEPARATOR ', ') AS _generos_label, GROUP_CONCAT(DISTINCT g.id_genero ORDER BY g.id_genero SEPARATOR ',') AS generos_ids";
            $countSql = 'SELECT COUNT(DISTINCT t.id_artista)';
            $groupBy = 'GROUP BY t.id_artista, t.nombre, t.pais_origen, t.fecha_nacimiento';
            $order = 'ORDER BY t.id_artista DESC';
            if ($q !== '') {
                $where = "WHERE t.nombre LIKE CONCAT('%', :q1, '%') OR t.pais_origen LIKE CONCAT('%', :q2, '%') OR g.nombre LIKE CONCAT('%', :q3, '%') OR CAST(t.id_artista AS CHAR) = :q4";
                $params = [':q1' => $q, ':q2' => $q, ':q3' => $q, ':q4' => $q];
            }
            break;

        case 'artistas_has_generos':
            $from = 'FROM artistas_has_generos t INNER JOIN artistas a ON t.artistas_id_artista = a.id_artista INNER JOIN generos g ON t.generos_id_genero = g.id_genero';
            $select = 'SELECT t.*, a.nombre AS _artista_label, g.nombre AS _genero_label';
            $countSql = 'SELECT COUNT(*)';
            $order = 'ORDER BY a.nombre ASC, g.nombre ASC';
            if ($q !== '') {
                $where = "WHERE a.nombre LIKE CONCAT('%', :q1, '%') OR g.nombre LIKE CONCAT('%', :q2, '%')";
                $params = [':q1' => $q, ':q2' => $q];
            }
            break;

        case 'albumes':
            $from = 'FROM albumes t INNER JOIN artistas a ON t.id_artista = a.id_artista';
            $select = 'SELECT t.*, a.nombre AS _artista_label';
            $countSql = 'SELECT COUNT(*)';
            $order = 'ORDER BY t.id_album DESC';
            if ($q !== '') {
                $where = "WHERE t.nombre LIKE CONCAT('%', :q1, '%') OR a.nombre LIKE CONCAT('%', :q2, '%') OR CAST(t.id_album AS CHAR) = :q3";
                $params = [':q1' => $q, ':q2' => $q, ':q3' => $q];
            }
            break;

        case 'canciones':
            $from = 'FROM canciones t INNER JOIN albumes al ON t.id_album = al.id_album INNER JOIN generos g ON t.generos_id_genero = g.id_genero';
            $select = 'SELECT t.*, al.nombre AS _album_label, g.nombre AS _genero_label';
            $countSql = 'SELECT COUNT(*)';
            $order = 'ORDER BY t.id_cancion DESC';
            if ($q !== '') {
                $where = "WHERE t.titulo LIKE CONCAT('%', :q1, '%') OR al.nombre LIKE CONCAT('%', :q2, '%') OR g.nombre LIKE CONCAT('%', :q3, '%') OR CAST(t.id_cancion AS CHAR) = :q4";
                $params = [':q1' => $q, ':q2' => $q, ':q3' => $q, ':q4' => $q];
            }
            break;

        case 'usuarios':
            $from = 'FROM usuarios t';
            $select = 'SELECT t.*';
            $countSql = 'SELECT COUNT(*)';
            $order = 'ORDER BY t.id_usuario ASC';
            if ($q !== '') {
                $where = "WHERE t.nombre_usuario LIKE CONCAT('%', :q1, '%') OR CAST(t.id_usuario AS CHAR) = :q2";
                $params = [':q1' => $q, ':q2' => $q];
            }
            break;

        case 'historial_reproducciones':
            $from = 'FROM historial_reproducciones t INNER JOIN canciones c ON t.id_cancion = c.id_cancion INNER JOIN usuarios u ON t.usuarios_id_usuario = u.id_usuario';
            $select = 'SELECT t.*, c.titulo AS _cancion_label, u.nombre_usuario AS _usuario_label';
            $countSql = 'SELECT COUNT(*)';
            $order = 'ORDER BY t.id_reproduccion DESC';
            if ($q !== '') {
                $where = "WHERE c.titulo LIKE CONCAT('%', :q1, '%') OR u.nombre_usuario LIKE CONCAT('%', :q2, '%') OR CAST(t.fecha_reproduccion AS CHAR) LIKE CONCAT('%', :q3, '%') OR CAST(t.id_reproduccion AS CHAR) = :q4";
                $params = [':q1' => $q, ':q2' => $q, ':q3' => $q, ':q4' => $q];
            }
            break;

        default:
            sendError('Tabla no permitida.', 400);
    }

    $stmtCount = $pdo->prepare("{$countSql} {$from} {$where}");
    $stmtCount->execute($params);
    $total = (int) $stmtCount->fetchColumn();

    $stmtRows = $pdo->prepare("{$select} {$from} {$where} {$groupBy} {$order} LIMIT :limit OFFSET :offset");
    foreach ($params as $k => $v) {
        $stmtRows->bindValue($k, $v, PDO::PARAM_STR);
    }
    $stmtRows->bindValue(':limit', $limit, PDO::PARAM_INT);
    $stmtRows->bindValue(':offset', $offset, PDO::PARAM_INT);
    $stmtRows->execute();

    return [
        'rows'        => $stmtRows->fetchAll(),
        'total'       => $total,
        'page'        => $page,
        'limit'       => $limit,
        'total_pages' => max(1, (int) ceil($total / $limit)),
    ];
}

/**
 * Extrae IDs enteros positivos para relaciones multi_fk (ej. artistas_has_generos).
 *
 * @return int[]
 */
function parseMultiFkIds(mixed $raw): array
{
    if (is_array($raw)) {
        $vals = $raw;
    } elseif (is_string($raw) && trim($raw) !== '') {
        $vals = explode(',', $raw);
    } else {
        return [];
    }
    $clean = [];
    foreach ($vals as $v) {
        $id = (int) $v;
        if ($id > 0) {
            $clean[$id] = $id;
        }
    }
    return array_values($clean);
}

/**
 * @param array<string, mixed> $tableDef
 * @param array<string, mixed> $input
 * @return array<string, mixed>
 */
function sanitizePayload(array $tableDef, array $input): array
{
    $clean = [];
    foreach ($tableDef['fields'] as $field) {
        if (!empty($field['readonly']) || !empty($field['virtual'])) {
            continue;
        }
        $name = $field['name'];
        $type = $field['type'];
        $required = !empty($field['required']);
        $nullable = !empty($field['nullable']);
        $raw = array_key_exists($name, $input) ? $input[$name] : ($field['default'] ?? null);

        if ($type === 'number' || $type === 'fk') {
            if ($raw === '' || $raw === null) {
                if ($required) {
                    sendError("El campo \"{$field['label']}\" es obligatorio.", 400);
                }
                $clean[$name] = null;
                continue;
            }
            $val = (int) $raw;
            if ($type === 'fk' && $val <= 0) {
                sendError("Debes seleccionar un valor válido para \"{$field['label']}\".", 400);
            }
            $clean[$name] = $val;
            continue;
        }

        if ($type === 'time') {
            $normalized = normalizeTimeInput((string) ($raw ?? ''));
            if ($normalized === null) {
                sendError("El campo \"{$field['label']}\" debe tener formato HH:MM:SS o MM:SS (ej. 00:03:15).", 400);
            }
            $clean[$name] = $normalized;
            continue;
        }

        if ($type === 'date') {
            $val = trim((string) ($raw ?? ''));
            if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $val)) {
                sendError("El campo \"{$field['label']}\" debe tener formato YYYY-MM-DD.", 400);
            }
            $clean[$name] = $val;
            continue;
        }

        if ($type === 'datetime') {
            $val = str_replace('T', ' ', trim((string) ($raw ?? '')));
            if (preg_match('/^\d{4}-\d{2}-\d{2} \d{2}:\d{2}$/', $val)) {
                $val .= ':00';
            }
            if (!preg_match('/^\d{4}-\d{2}-\d{2} \d{2}:\d{2}:\d{2}$/', $val)) {
                sendError("El campo \"{$field['label']}\" debe tener fecha y hora válidas.", 400);
            }
            $clean[$name] = $val;
            continue;
        }

        if ($type === 'color') {
            $val = strtoupper(trim((string) ($raw ?? '#8B5CF6')));
            if (!preg_match('/^#[0-9A-F]{6}$/', $val)) {
                sendError("El campo \"{$field['label']}\" debe ser un color hexadecimal válido (#RRGGBB).", 400);
            }
            $clean[$name] = $val;
            continue;
        }

        $val = trim((string) ($raw ?? ''));
        if ($val === '') {
            if ($nullable) {
                $clean[$name] = null;
                continue;
            }
            if ($required) {
                sendError("El campo \"{$field['label']}\" es obligatorio.", 400);
            }
        }
        if (isset($field['maxlength'])) {
            $val = mb_substr($val, 0, (int) $field['maxlength']);
        }
        $clean[$name] = $val;
    }

    return $clean;
}

/**
 * Sincroniza la tabla puente artistas_has_generos al crear o editar un artista.
 *
 * @param int[] $genreIds
 */
function syncArtistGenres(PDO $pdo, int $artistId, array $genreIds): void
{
    if (empty($genreIds)) {
        $defaultGenreId = (int) ($pdo->query('SELECT id_genero FROM generos ORDER BY id_genero ASC LIMIT 1')->fetchColumn() ?: 0);
        if ($defaultGenreId > 0) {
            $genreIds = [$defaultGenreId];
        }
    }

    $stmtDel = $pdo->prepare('DELETE FROM artistas_has_generos WHERE artistas_id_artista = :id_artista');
    $stmtDel->execute([':id_artista' => $artistId]);

    $stmtIns = $pdo->prepare(
        'INSERT IGNORE INTO artistas_has_generos (artistas_id_artista, generos_id_genero)
         VALUES (:id_artista, :id_genero)'
    );
    foreach ($genreIds as $gid) {
        $stmtIns->execute([
            ':id_artista' => $artistId,
            ':id_genero'  => $gid,
        ]);
    }
}

/**
 * @param string[] $pkCols
 * @param array<string, mixed> $pkValues
 * @return array{where: string, params: array<string, int>}
 */
function buildPkWhere(array $pkCols, array $pkValues): array
{
    $conds = [];
    $params = [];
    foreach ($pkCols as $idx => $col) {
        if (!isset($pkValues[$col]) || (int) $pkValues[$col] <= 0) {
            sendError("Falta la llave primaria requerida: {$col}.", 400);
        }
        $ph = ":pk_{$idx}";
        $conds[] = "`{$col}` = {$ph}";
        $params[$ph] = (int) $pkValues[$col];
    }
    return ['where' => implode(' AND ', $conds), 'params' => $params];
}

// =============================================================================
// ENRUTADOR PRINCIPAL DEL MÓDULO ADMINISTRADOR (UCG_AppMusical)
// =============================================================================
$schema = getAdminSchema();
$method = $_SERVER['REQUEST_METHOD'];

try {
    $pdo = obtenerConexion();

    if ($method === 'GET') {
        $action = trim((string) ($_GET['action'] ?? 'meta'));

        if ($action === 'dashboard') {
            sendJson([
                'ok'        => true,
                'schema'    => $schema,
                'dashboard' => fetchAdminDashboardData($pdo),
            ]);
        }

        if ($action === 'meta') {
            sendJson([
                'ok'      => true,
                'schema'  => $schema,
                'counts'  => fetchAllTableCounts($pdo),
                'lookups' => fetchLookupOptions($pdo),
            ]);
        }

        $table = trim((string) ($_GET['table'] ?? ''));
        if (!isset($schema[$table])) {
            sendError('Tabla no válida.', 400);
        }

        if ($action === 'cascade_preview') {
            $pk = json_decode((string) ($_GET['pk'] ?? '{}'), true);
            if (!is_array($pk)) {
                sendError('Parámetro pk inválido.', 400);
            }
            $impact = computeCascadeImpact($pdo, $table, $pk);
            sendJson([
                'ok'            => true,
                'table'         => $table,
                'cascade_note'  => $schema[$table]['cascade_note'],
                'impact'        => $impact,
                'total_cascade' => array_sum(array_column($impact, 'count')),
            ]);
        }

        if ($action === 'list') {
            $page = max(1, (int) ($_GET['page'] ?? 1));
            $limit = max(5, min(100, (int) ($_GET['limit'] ?? 25)));
            $q = trim((string) ($_GET['q'] ?? ''));
            $result = fetchAdminTableRows($pdo, $table, $page, $limit, $q);

            sendJson([
                'ok'     => true,
                'table'  => $table,
                'counts' => fetchAllTableCounts($pdo),
            ] + $result);
        }

        sendError('Acción GET no reconocida.', 400);
    }

    $body = getJsonBody();
    $table = trim((string) ($body['table'] ?? ''));
    if (!isset($schema[$table])) {
        sendError('Tabla no válida.', 400);
    }
    $tableDef = $schema[$table];

    if ($method === 'POST') {
        $data = is_array($body['data'] ?? null) ? $body['data'] : [];
        $clean = sanitizePayload($tableDef, $data);

        $cols = array_keys($clean);
        $colSql = implode(', ', array_map(static fn(string $c): string => "`{$c}`", $cols));
        $placeholders = [];
        $params = [];
        foreach ($cols as $idx => $c) {
            $ph = ":v_{$idx}";
            $placeholders[] = $ph;
            $params[$ph] = $clean[$c];
        }

        try {
            $pdo->beginTransaction();

            $stmt = $pdo->prepare("INSERT INTO `{$table}` ({$colSql}) VALUES (" . implode(', ', $placeholders) . ")");
            $stmt->execute($params);
            $insertedId = $tableDef['auto_increment'] ? (int) $pdo->lastInsertId() : null;

            // Enlazar automáticamente artista con género(s) en artistas_has_generos
            if ($table === 'artistas' && $insertedId) {
                $genreIds = parseMultiFkIds($data['generos_ids'] ?? []);
                syncArtistGenres($pdo, $insertedId, $genreIds);
            }

            $pdo->commit();
        } catch (PDOException $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            if ((string) $e->getCode() === '23000') {
                sendError('Conflicto de integridad: registro duplicado o llave foránea inexistente.', 409);
            }
            throw $e;
        }

        sendJson([
            'ok'      => true,
            'id'      => $insertedId,
            'counts'  => fetchAllTableCounts($pdo),
            'lookups' => fetchLookupOptions($pdo),
            'mensaje' => $table === 'artistas'
                ? 'Artista creado y enlazado a su(s) género(s) correctamente.'
                : "{$tableDef['singular']} creado correctamente.",
        ], 201);
    }

    if ($method === 'PUT') {
        $pk = is_array($body['pk'] ?? null) ? $body['pk'] : [];
        $data = is_array($body['data'] ?? null) ? $body['data'] : [];
        $clean = sanitizePayload($tableDef, $data);
        $pkWhere = buildPkWhere($tableDef['pk'], $pk);

        $sets = [];
        $params = $pkWhere['params'];
        $idx = 0;
        foreach ($clean as $col => $val) {
            $ph = ":u_{$idx}";
            $sets[] = "`{$col}` = {$ph}";
            $params[$ph] = $val;
            $idx++;
        }

        try {
            $pdo->beginTransaction();

            $stmt = $pdo->prepare("UPDATE `{$table}` SET " . implode(', ', $sets) . " WHERE {$pkWhere['where']}");
            $stmt->execute($params);

            if ($table === 'artistas' && isset($pk['id_artista'])) {
                $genreIds = parseMultiFkIds($data['generos_ids'] ?? []);
                syncArtistGenres($pdo, (int) $pk['id_artista'], $genreIds);
            }

            $pdo->commit();
        } catch (PDOException $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            if ((string) $e->getCode() === '23000') {
                sendError('Conflicto de integridad: valores duplicados o llave foránea inválida.', 409);
            }
            throw $e;
        }

        sendJson([
            'ok'      => true,
            'counts'  => fetchAllTableCounts($pdo),
            'lookups' => fetchLookupOptions($pdo),
            'mensaje' => "{$tableDef['singular']} actualizado correctamente.",
        ]);
    }

    if ($method === 'DELETE') {
        $pk = is_array($body['pk'] ?? null) ? $body['pk'] : [];
        $pkWhere = buildPkWhere($tableDef['pk'], $pk);
        $impactBefore = computeCascadeImpact($pdo, $table, $pk);

        $stmt = $pdo->prepare("DELETE FROM `{$table}` WHERE {$pkWhere['where']}");
        $stmt->execute($pkWhere['params']);
        if ($stmt->rowCount() === 0) {
            sendError('El registro especificado no existe o ya fue eliminado.', 404);
        }

        $totalCascade = array_sum(array_column($impactBefore, 'count'));
        $msg = $totalCascade > 0
            ? "{$tableDef['singular']} eliminado junto con {$totalCascade} registros dependientes en cascada."
            : "{$tableDef['singular']} eliminado correctamente.";

        sendJson([
            'ok'             => true,
            'deleted'        => true,
            'cascade_impact' => $impactBefore,
            'total_cascade'  => $totalCascade,
            'counts'         => fetchAllTableCounts($pdo),
            'lookups'        => fetchLookupOptions($pdo),
            'mensaje'        => $msg,
        ]);
    }

    sendError('Método HTTP no permitido.', 405);
} catch (Throwable $e) {
    sendError('Error en el módulo administrador: ' . $e->getMessage(), 500);
}
