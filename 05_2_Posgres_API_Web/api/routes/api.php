<?php

/**
 * ============================================================
 * MINIPROYECTO 05.2 - RUTAS DE LA API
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

// ============================================================
// PERSONAJES
// ============================================================

// Obtiene todos los personajes.
$router->get(
    '/api/personajes',
    [PersonajeController::class, 'obtenerTodos']
);


// Obtiene un personaje por su identificador.
$router->get(
    '/api/personajes/{id}',
    [PersonajeController::class, 'obtenerPorId']
);


// Crea un nuevo personaje.
$router->post(
    '/api/personajes',
    [PersonajeController::class, 'crear']
);


// Actualiza un personaje por su identificador.
$router->put(
    '/api/personajes/{id}',
    [PersonajeController::class, 'actualizar']
);

// DELETE eliminar personaje por ID
$router->delete(
    '/api/personajes/{id}', 
    [PersonajeController::class, 'eliminar']
);

// ============================================
// MENSAJES - CONSULTAS JSONB
// ============================================

// GET buscar mensajes por emoción
$router->get(
    '/api/mensajes/buscar',
    [MensajeController::class, 'buscarPorEmocion']
);

// GET obtener emociones sin repetir
$router->get(
    '/api/mensajes/emociones',
    [MensajeController::class, 'obtenerEmociones']
);

// GET estadísticas de mensajes por emoción
$router->get(
    '/api/mensajes/emociones/estadisticas',
    [MensajeController::class, 'obtenerEstadisticasEmociones']
);

// GET obtener emociones sin repetir
$router->get(
    '/api/mensajes/emociones',
    [MensajeController::class, 'obtenerEmociones']
);