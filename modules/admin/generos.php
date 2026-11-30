<?php
declare(strict_types=1);

$ADMIN_MODE = 'crud';
$ADMIN_TABLE = 'generos';
$ADMIN_TITLE = 'Admin — Géneros';
require dirname(__DIR__) . '/layouts/admin_top.php';
require dirname(__DIR__) . '/layouts/admin_crud_view.php';
require dirname(__DIR__) . '/layouts/admin_bottom.php';
