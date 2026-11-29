<?php

/**
 * ============================================================
 * MINIPROYECTO 02 - API PHP
 * Punto de entrada principal.
 * ============================================================
 */

// Todas las respuestas de la API utilizarán JSON.
header('Content-Type: application/json; charset=utf-8');

// Obtenemos la ruta solicitada.
$uri = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);

// Endpoint de comprobación de funcionamiento.
if ($uri === '/api/health') {

    http_response_code(200);

    echo json_encode([
        'status' => 'ok',
        'service' => 'api_php',
        'message' => 'La API PHP está funcionando correctamente.'
    ], JSON_UNESCAPED_UNICODE);

    exit;
}

// Ruta no encontrada.
http_response_code(404);

echo json_encode([
    'status' => 'error',
    'message' => 'Endpoint no encontrado.'
], JSON_UNESCAPED_UNICODE);
