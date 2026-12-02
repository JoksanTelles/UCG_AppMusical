# SoundSync — UCG_AppMusical (PHP + MySQL)

Aplicación web musical multi-página en **PHP (PDO) + MySQL** sobre el esquema de 7 tablas `UCG_AppMusical` con integridad referencial (`ON UPDATE CASCADE ON DELETE CASCADE`), filtro global por usuario, portadas locales/URL, reproducción MP3/YouTube y panel administrador modular.

## Estructura del Proyecto

```text
UCG_AppMusical/
├── .gitignore                # Ignora archivos locales, multimedia subido y respaldos
├── .htaccess                 # Rutas limpias hacia index.php y protección de carpetas internas
├── .user.ini                 # Límites de subida PHP (32 MB)
├── index.php                 # Front Controller único (enruta todas las vistas limpias)
├── README.md
├── api/                      # Endpoints REST en PHP (PDO)
│   ├── _helpers.php
│   ├── admin.php
│   ├── artists.php
│   ├── bootstrap.php
│   ├── catalog.php
│   ├── home.php
│   ├── playback.php
│   ├── search.php
│   ├── songs.php
│   ├── stats.php
│   ├── upload.php
│   ├── users.php
│   └── wrapped.php
├── assets/
│   └── js/
│       ├── app.js            # Cliente frontend (usuario + reproductor MP3/YouTube)
│       └── admin.js          # Cliente del módulo administrador (Dashboard + CRUD)
├── config/
│   └── db.php                # Conexión PDO a MySQL (UCG_AppMusical)
├── docs/                     # Guías técnicas del proyecto
│   ├── GUIA_CONSULTAS_PHP_JS.md        # Guía para principiantes (PHP + JS + MySQL)
│   └── DOCUMENTACION_BASE_DE_DATOS.md  # Documentación oficial de BD y catálogo SQL
├── modules/
│   ├── layouts/              # Plantillas y encabezados compartidos
│   │   ├── bootstrap_ui.php
│   │   ├── user_top.php
│   │   ├── user_bottom.php
│   │   ├── admin_top.php
│   │   ├── admin_bottom.php
│   │   └── admin_crud_view.php
│   ├── user/                 # Vistas de la interfaz de usuario
│   │   ├── inicio.php        # Ruta: /
│   │   ├── catalogo.php      # Ruta: /catalogo
│   │   ├── estadisticas.php  # Ruta: /estadisticas
│   │   └── usuarios.php      # Ruta: /usuarios
│   └── admin/                # Vistas del panel administrador
│       ├── dashboard.php     # Ruta: /admin
│       ├── generos.php       # Ruta: /admin/generos
│       ├── artistas.php      # Ruta: /admin/artistas
│       ├── albumes.php       # Ruta: /admin/albumes
│       ├── canciones.php     # Ruta: /admin/canciones
│       ├── usuarios.php      # Ruta: /admin/usuarios
│       └── historial.php     # Ruta: /admin/historial
├── sql/
│   ├── database.sql          # Esquema DDL limpio (7 tablas + ON DELETE CASCADE, sin INSERT INTO)
│   └── consultas.sql         # Catálogo de consultas SQL (Q01–Q15)
└── uploads/
    ├── audio/                # MP3 subidos localmente (ignorado por Git)
    └── covers/               # Portadas subidas localmente (ignorado por Git)
```

## Base de Datos (`sql/database.sql` — 7 Tablas, solo estructura DDL)

1. **`generos`**: `id_genero`, `nombre (UQ)`, `descripcion`, `color_hex`
2. **`artistas`**: `id_artista`, `nombre (UQ)`, `pais_origen`, `fecha_nacimiento (NOT NULL)`
3. **`artistas_has_generos`** *(N:M)*: `artistas_id_artista`, `generos_id_genero` (`ON DELETE CASCADE`)
4. **`albumes`**: `id_album`, `nombre`, `fecha_lanzamiento (NOT NULL)`, `id_artista` (`ON DELETE CASCADE`), `portada`
5. **`canciones`**: `id_cancion`, `titulo`, `duracion (TIME)`, `id_album`, `generos_id_genero`, `emoji` *(opcional)*, `audio_url` (`ON DELETE CASCADE`)
6. **`usuarios`**: `id_usuario`, `nombre_usuario (UQ)`
7. **`historial_reproducciones`**: `id_reproduccion`, `id_cancion`, `fecha_reproduccion`, `duracion_escuchada (TIME)`, `usuarios_id_usuario` (`ON DELETE CASCADE`)

## Rutas Disponibles

### Usuario
- **`/`**: Inicio (Top 11 2026, géneros, álbumes destacados, éxitos 2025, clásicos/homónimos).
- **`/catalogo`**: Álbumes, artistas y géneros.
- **`/estadisticas`**: Dashboard BDDR/SQL, gráficas Canvas, Diccionario de Datos, Modelo Relacional y consultas SQL.
- **`/usuarios`**: Gestión y actividad por usuario.

### Administrador
- **`/admin`**: Dashboard General en vivo de todas las tablas y métricas multimedia.
- **`/admin/generos`**, **`/admin/artistas`** *(con selección y enlace automático de género en `artistas_has_generos`)*, **`/admin/albumes`**, **`/admin/canciones`**, **`/admin/usuarios`**, **`/admin/historial`**.

## Cómo Ejecutar

1. **Crear el esquema de base de datos en MySQL 8.0+ / MariaDB 10.6+**:
   ```bash
   mysql -u root -p < sql/database.sql
   ```
2. **Levantar el servidor PHP local**:
   ```bash
   php -d upload_max_filesize=32M -d post_max_size=36M -S localhost:8000
   ```
3. **Abrir en el navegador**:
   - Aplicación: `http://localhost:8000/`
   - Panel Administrador: `http://localhost:8000/admin`

## Guías y Documentación

- [Guía de Consultas a la Base de Datos para Principiantes (PHP + JavaScript)](docs/GUIA_CONSULTAS_PHP_JS.md)
- [Documentación Técnica de la Base de Datos y Catálogo Completo de Consultas](docs/DOCUMENTACION_BASE_DE_DATOS.md)
