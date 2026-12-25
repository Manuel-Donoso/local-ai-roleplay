<?php

/**
 * ============================================================
 * MINIPROYECTO 8 - RUTAS DE LA API
 * ============================================================
 *
 * Aquí registramos todos los endpoints disponibles.
 *
 * No implementamos la lógica de los endpoints aquí.
 * Esa responsabilidad corresponde a los controladores.
 * @var Router $router
 */

// ------------------------------------------------------------
// ENDPOINTS DE SALUD
// ------------------------------------------------------------


// ============================================================
// HEALTH CHECK
// ============================================================
// Comprueba el funcionamiento de PHP y PostgreSQL.
$router->get(
    '/api/health',
    [HealthController::class, 'check']
);

// ------------------------------------------------------------
// ENDPOINTS OLLAMA
// ------------------------------------------------------------

// Comprueba la conexión y versión de Ollama.
$router->get(
    '/api/ollama/health',
    [OllamaController::class, 'health']
);

// Obtiene los modelos instalados en Ollama.
$router->get(
    '/api/ollama/modelos',
    [OllamaController::class, 'modelos']
);


// Consultar información de un modelo concreto.
$router->get(
    '/api/ollama/modelo/{nombre}',
    [OllamaController::class, 'modelo']
);

// Generar una respuesta utilizando Ollama.
$router->post(
    '/api/ollama/generar',
    [OllamaController::class, 'generar']
);

// Mantener una conversación utilizando Ollama.
$router->post(
    '/api/ollama/chat',
    [OllamaController::class, 'chat']
);

// Obtener un personaje por su identificador.
$router->get(
    '/api/personajes/{id}',
    [$personajeController, 'obtenerPorId']
);

// Obtener la galería completa de imágenes de un personaje.
$router->get(
    '/api/personajes/{id}/imagenes',
    [$personajeController, 'obtenerGaleria']
);


// Obtener la imagen principal de un personaje.
$router->get(
    '/api/personajes/{id}/imagen-principal',
    [$personajeController, 'obtenerImagenPrincipal']
);

// Obtener la imagen de referencia de un personaje.
$router->get(
    '/api/personajes/{id}/imagen-referencia',
    [$personajeController, 'obtenerImagenReferencia']
);

// Marcar una imagen de la galería como principal.
$router->put(
    '/api/personajes/{id}/imagenes/{imagenId}/principal',
    [$personajeController, 'marcarImagenComoPrincipal']
);

// Marcar una imagen de la galería como referencia.
$router->put(
    '/api/personajes/{id}/imagenes/{imagenId}/referencia',
    [$personajeController, 'marcarImagenComoReferencia']
);

// Desactivar una imagen de la galería.
$router->put(
    '/api/personajes/{id}/imagenes/{imagenId}/desactivar',
    [$personajeController, 'desactivarImagen']
);

// Reactivar una imagen de la galería.
$router->put(
    '/api/personajes/{id}/imagenes/{imagenId}/reactivar',
    [$personajeController, 'reactivarImagen']
);

// Eliminar definitivamente una imagen de la galería.
$router->delete(
    '/api/personajes/{id}/imagenes/{imagenId}',
    [$personajeController, 'eliminarImagen']
);

// Subir una imagen a la galería de un personaje.
$router->post(
    '/api/personajes/{id}/imagenes',
    [$personajeController, 'subirImagen']
);

// Crear un nuevo personaje.
$router->post(
    '/api/personajes',
    [$personajeController, 'crear']
);

// ------------------------------------------------------------
// ENDPOINTS COMFYUI E IMÁGENES TEMPORALES
// ------------------------------------------------------------

// Obtener los checkpoints disponibles en ComfyUI.
$router->get(
    '/api/comfyui/modelos',
    [$comfyUIController, 'modelos']
);

// Iniciar una generación de imagen.
$router->post(
    '/api/imagenes/generar',
    [$comfyUIController, 'iniciarGeneracion']
);

// Consultar el estado de una generación.
$router->get(
    '/api/imagenes/generar/{promptId}',
    [$comfyUIController, 'consultarGeneracion']
);

// Obtener una imagen almacenada temporalmente.
$router->get(
    '/api/imagenes/temporal/{nombre}',
    [$comfyUIController, 'obtenerImagenTemporal']
);

// ------------------------------------------------------------
// ENDPOINTS DE MENSAJES
// ------------------------------------------------------------

// Recibir y guardar un mensaje en una conversación.
$router->post(
    '/api/mensajes',
    [MensajeController::class, 'enviar']
);

// Recuperar el historial de una conversación.
$router->get(
    '/api/mensajes',
    [MensajeController::class, 'historial']
);

// ------------------------------------------------------------
// ENDPOINTS DE MEMORIAS
// ------------------------------------------------------------

// Recuperar las memorias largas de un personaje.
$router->get(
    '/api/memorias/largas/{personajeId}',
    [MemoriaController::class, 'largas']
);

// Crear una memoria larga manual.
$router->post(
    '/api/memorias/largas/{personajeId}',
    [MemoriaController::class, 'crear']
);


// Actualizar una memoria larga existente.
$router->put(
    '/api/memorias/largas/{personajeId}/{memoriaId}',
    [MemoriaController::class, 'actualizar']
);

// Eliminar una memoria larga existente.
$router->delete(
    '/api/memorias/largas/{personajeId}/{memoriaId}',
    [MemoriaController::class, 'eliminar']
);

// ------------------------------------------------------------
// ENDPOINTS DE RETOQUE DE IMÁGENES
// ------------------------------------------------------------

// Iniciar el retocado de una imagen.
$router->post(
    '/api/imagenes/retocar',
    [$comfyUIController, 'iniciarRetocado']
);

// Consultar el estado de un retocado.
$router->get(
    '/api/imagenes/retocar/{promptId}',
    [$comfyUIController, 'consultarRetocado']
);
