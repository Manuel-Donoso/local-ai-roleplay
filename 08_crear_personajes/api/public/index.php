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

// ComfyUI
require_once __DIR__ . '/../src/Controllers/ComfyUIController.php';

// Servicios
require_once __DIR__ . '/../src/Services/OllamaService.php';
require_once __DIR__ . '/../src/Services/MemoriaService.php';
require_once __DIR__ . '/../src/Services/MensajeService.php';

// ComfyUI
require_once __DIR__ . '/../src/Services/ComfyUI/ComfyUI.php';
require_once __DIR__ . '/../src/Services/ComfyUI/ImagenDesdeTexto.php';
require_once __DIR__ . '/../src/Services/ComfyUI/RetocarImagenService.php';
require_once __DIR__ . '/../src/Services/ComfyUI/ModificarImagen.php';
require_once __DIR__ . '/../src/Services/ComfyUI/GeneracionImagenService.php';

// Servicios de imágenes
require_once __DIR__ . '/../src/Services/Imagenes/AlmacenamientoImagenService.php';
require_once __DIR__ . '/../src/Services/Imagenes/PersonajeImagenService.php';
require_once __DIR__ . '/../src/Services/Imagenes/SubidaImagenService.php';
require_once __DIR__ . '/../src/Services/Imagenes/AlmacenamientoTemporalImagenService.php';
// Servicio coordinador de la creación de personajes y su galería.
require_once __DIR__ . '/../src/Services/CrearPersonajeService.php';

// ------------------------------------------------------------
// INSTANCIACIÓN DE SERVICIOS DE IMÁGENES
// ------------------------------------------------------------

// Servicio encargado del almacenamiento físico de imágenes.
$almacenamientoImagenService = new AlmacenamientoImagenService(
    '/var/www/storage/personajes'
);

// Servicio encargado de gestionar la galería de PostgreSQL.
$personajeImagenService = new PersonajeImagenService(
    Conexion::obtener(),
    $almacenamientoImagenService
);

// Servicio encargado de coordinar la subida de imágenes.
$subidaImagenService = new SubidaImagenService(
    $almacenamientoImagenService,
    $personajeImagenService
);

// Servicio encargado del almacenamiento temporal de imágenes.
$almacenamientoTemporalImagenService = new AlmacenamientoTemporalImagenService(
    '/var/www/storage/temporal/imagenes'
);

// ------------------------------------------------------------
// INSTANCIACIÓN DEL SERVICIO DE GENERACIÓN DE IMÁGENES
// ------------------------------------------------------------

// Cliente compartido para todas las operaciones con ComfyUI.
$comfyUI = new ComfyUI();

// Servicio encargado de preparar y enviar los workflows de texto a imagen.
$imagenDesdeTexto = new ImagenDesdeTexto($comfyUI);

// Servicio encargado de preparar y enviar los workflows de retocado.
$retocarImagenService = new RetocarImagenService($comfyUI);

// Servicio que coordina la generación y el almacenamiento temporal.
$generacionImagenService = new GeneracionImagenService(
    $comfyUI,
    $imagenDesdeTexto,
    $almacenamientoTemporalImagenService
);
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
// INSTANCIACIÓN DEL CONTROLADOR COMFYUI
// ------------------------------------------------------------

// Controlador encargado de las peticiones de generación de imágenes.
$comfyUIController = new ComfyUIController(
    $comfyUI,
    $generacionImagenService,
    $almacenamientoTemporalImagenService,
    $retocarImagenService
);

// ------------------------------------------------------------
// INSTANCIACIÓN DEL CONTROLADOR DE PERSONAJES
// ------------------------------------------------------------

// Servicio encargado de coordinar la creación del personaje
// y el almacenamiento inicial de toda su galería.
$crearPersonajeService = new CrearPersonajeService(
    Conexion::obtener(),
    new Personaje(),
    $almacenamientoImagenService,
    $personajeImagenService,
    new Memoria()
);

// Servicio encargado de la lógica de negocio de los personajes.
$personajeService = new PersonajeService(
    new Memoria()
);

// Controlador de personajes con sus dependencias.
$personajeController = new PersonajeController(
    $personajeService,
    $personajeImagenService,
    $subidaImagenService,
    $crearPersonajeService
);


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
