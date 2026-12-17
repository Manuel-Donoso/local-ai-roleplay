<?php

/**
 * ============================================================
 * MINIPROYECTO 6 - RUTAS DE LA API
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
    [PersonajeController::class, 'obtenerPorId']);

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


