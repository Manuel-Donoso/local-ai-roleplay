<?php

/**
 * ============================================================
 * MINIPROYECTO 02 - API PHP
 * ============================================================
 *
 * Punto de entrada de la API.
 */

header('Content-Type: application/json; charset=utf-8');

require_once dirname(__DIR__) . '/src/Ollama.php';

// Obtener ruta y método HTTP.
$uri = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
$method = $_SERVER['REQUEST_METHOD'];

/*
|--------------------------------------------------------------------------
| GET /api/health
|--------------------------------------------------------------------------
*/

if ($uri === '/api/health' && $method === 'GET') {
    http_response_code(200);

    echo json_encode([
        'status' => 'ok',
        'service' => 'api_php',
        'message' => 'La API PHP está funcionando correctamente.'
    ], JSON_UNESCAPED_UNICODE);

    exit;
}



/*
|--------------------------------------------------------------------------
| POST 
|--------------------------------------------------------------------------
|
*/


/*
|--------------------------------------------------------------------------
| Ruta no encontrada
|--------------------------------------------------------------------------
*/

http_response_code(404);

echo json_encode([
    'status' => 'error',
    'message' => 'Endpoint no encontrado.'
], JSON_UNESCAPED_UNICODE);
