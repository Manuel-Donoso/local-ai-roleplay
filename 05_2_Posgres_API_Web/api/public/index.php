<?php

/**
 * ============================================================
 * MINIPROYECTO 05.2 - PUNTO DE ENTRADA DE LA API
 * ============================================================
 *
 * Todas las peticiones HTTP llegan a este archivo.
 *
 */

// ------------------------------------------------------------
// CARGA DE CLASES
// ------------------------------------------------------------

require_once __DIR__ . '/../src/Core/Respuesta.php';
require_once __DIR__ . '/../src/Core/Router.php';
require_once __DIR__ . '/../src/Database/Conexion.php';
require_once __DIR__ . '/../src/Controllers/HealthController.php';

// ------------------------------------------------------------
// CREACIÓN DEL ROUTER
// ------------------------------------------------------------

$router = new Router();

// ------------------------------------------------------------
// REGISTRO DE RUTAS
// ------------------------------------------------------------

require_once __DIR__ . '/../routes/api.php';

// ------------------------------------------------------------
// EJECUCIÓN DE LA PETICIÓN
// ------------------------------------------------------------

$router->ejecutar();
