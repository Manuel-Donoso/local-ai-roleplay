<?php

/**
 * ============================================================
 * MINIPROYECTO 8 - PUNTO DE ENTRADA DE LA API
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

// Mensajes
require_once __DIR__ . '/../src/Models/Mensaje.php';

// Memorias
require_once __DIR__ . '/../src/Models/Memoria.php';

// Servicios
require_once __DIR__ . '/../src/Services/OllamaService.php';
require_once __DIR__ . '/../src/Services/MemoriaService.php';
require_once __DIR__ . '/../src/Services/MensajeService.php';

// ComfyUI
require_once __DIR__ . '/../src/Services/ComfyUI/ComfyUI.php';
require_once __DIR__ . '/../src/Services/ComfyUI/ImagenDesdeTexto.php';
require_once __DIR__ . '/../src/Services/ComfyUI/ModificarImagen.php';
// ============================================================
// CONTROLADORES Y SUS DEPENDENCIAS
// ============================================================

// Health
require_once __DIR__ . '/../src/Controllers/HealthController.php';

// Ollama
require_once __DIR__ . '/../src/Controllers/OllamaController.php';

// Personaje
require_once __DIR__ . '/../src/Controllers/PersonajeController.php';


// Mensaje
require_once __DIR__ . '/../src/Controllers/MensajeController.php';

// Memoria
require_once __DIR__ . '/../src/Controllers/MemoriaController.php';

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
