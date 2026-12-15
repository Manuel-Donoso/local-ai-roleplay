<?php

/**
 * ============================================================
 * MINIPROYECTO 6 - PUNTO DE ENTRADA DE LA API
 * ============================================================
 *
 * Todas las peticiones HTTP llegan a este archivo.
 *
 */

// ------------------------------------------------------------
// CARGA DE CLASES
// ------------------------------------------------------------

// ============================================================
// ARCHIVOS GENERALES
// ============================================================

require_once __DIR__ . '/../src/Core/Respuesta.php';
require_once __DIR__ . '/../src/Core/Router.php';
require_once __DIR__ . '/../src/Database/Conexion.php';


// Personajes
require_once __DIR__ . '/../src/Models/Personaje.php';
require_once __DIR__ . '/../src/Services/PersonajeService.php';
// ============================================================
// CONTROLADORES Y SUS DEPENDENCIAS
// ============================================================

// Health
require_once __DIR__ . '/../src/Controllers/HealthController.php';

// Ollama
require_once __DIR__ . '/../src/Services/OllamaService.php';
require_once __DIR__ . '/../src/Controllers/OllamaController.php';

// Personaje
require_once __DIR__ . '/../src/Controllers/PersonajeController.php';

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
