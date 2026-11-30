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
| GET /api/models
|--------------------------------------------------------------------------
*/

if ($uri === '/api/models' && $method === 'GET') {
    try {
        $ollama = new Ollama();

        $models = $ollama->getModels();

        http_response_code(200);

        echo json_encode([
            'status' => 'ok',
            'models' => $models
        ], JSON_UNESCAPED_UNICODE);

    } catch (Throwable $e) {
        http_response_code(502);

        echo json_encode([
            'status' => 'error',
            'message' => 'No se pudo consultar Ollama.',
            'details' => $e->getMessage()
        ], JSON_UNESCAPED_UNICODE);
    }

    exit;
}

/*
|--------------------------------------------------------------------------
| POST /api/chat
|--------------------------------------------------------------------------
| Recibe mensajes, consulta Ollama y devuelve la respuesta.
*/

if ($uri === '/api/chat' && $method === 'POST') {
    try {
        // Leer el cuerpo JSON de la petición.
        $input = json_decode(
            file_get_contents('php://input'),
            true
        );

        if (!is_array($input)) {
            http_response_code(400);

            echo json_encode([
                'status' => 'error',
                'message' => 'El cuerpo de la petición no contiene JSON válido.'
            ], JSON_UNESCAPED_UNICODE);

            exit;
        }

        // Comprobar que se han enviado mensajes.
        $messages = $input['messages'] ?? null;

        if (
            !is_array($messages)
            || empty($messages)
        ) {
            http_response_code(400);

            echo json_encode([
                'status' => 'error',
                'message' => 'Debes proporcionar al menos un mensaje.'
            ], JSON_UNESCAPED_UNICODE);

            exit;
        }

        // Comprobar que cada mensaje tiene rol y contenido.
        foreach ($messages as $message) {
            if (
                !is_array($message)
                || !isset($message['role'], $message['content'])
                || !is_string($message['role'])
                || !is_string($message['content'])
                || !in_array($message['role'], ['system', 'user', 'assistant'], true)
            ) {
                http_response_code(400);

                echo json_encode([
                    'status' => 'error',
                    'message' => 'El formato de los mensajes no es válido.'
                ], JSON_UNESCAPED_UNICODE);

                exit;
            }
        }

        // Obtener el modelo solicitado.
        $model = $input['model'] ?? null;

        if ($model !== null && (!is_string($model) || trim($model) === '')) {
            http_response_code(400);

            echo json_encode([
                'status' => 'error',
                'message' => 'El modelo indicado no es válido.'
            ], JSON_UNESCAPED_UNICODE);

            exit;
        }

        // Consultar Ollama.
        $ollama = new Ollama();

        $response = $ollama->chat($messages, $model);

        http_response_code(200);

        echo json_encode([
            'status' => 'ok',
            'response' => $response['message']['content'] ?? '',
            'model' => $response['model'] ?? $model
        ], JSON_UNESCAPED_UNICODE);

    } catch (Throwable $e) {
        http_response_code(502);

        echo json_encode([
            'status' => 'error',
            'message' => 'No se pudo generar la respuesta.',
            'details' => $e->getMessage()
        ], JSON_UNESCAPED_UNICODE);
    }

    exit;
}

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
