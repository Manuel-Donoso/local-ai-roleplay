<?php
declare(strict_types=1);

/**
 * ============================================================
 * MINIPROYECTO 04 - API PHP
 * ============================================================
 *
 * Punto de entrada y router de la API.
 *
 * Responsabilidades:
 * - Cargar las clases necesarias.
 * - Identificar la ruta y el método HTTP.
 * - Delegar cada funcionalidad en su clase correspondiente.
 * - Devolver respuestas JSON.
 */

// Todas las respuestas serán JSON.
header('Content-Type: application/json; charset=utf-8');

// Cargar las clases necesarias.
require_once dirname(__DIR__) . '/src/ComfyUI.php';
require_once dirname(__DIR__) . '/src/ImagenDesdeTexto.php';
require_once dirname(__DIR__) . '/src/ModificarImagen.php';
require_once dirname(__DIR__) . '/src/UnirFotos.php';

// Obtener ruta y método HTTP.
$uri = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
$method = $_SERVER['REQUEST_METHOD'];

/*
|--------------------------------------------------------------------------
| GET /api/health
|--------------------------------------------------------------------------
|
| Comprueba que la API está funcionando.
|
*/

if ($uri === '/api/health' && $method === 'GET') {
    http_response_code(200);

    echo json_encode([
        'status'  => 'ok',
        'service' => 'api_php',
        'message' => 'La API PHP está funcionando correctamente.'
    ], JSON_UNESCAPED_UNICODE);

    exit;
}

/*
|--------------------------------------------------------------------------
| GET /api/comfyui/health
|--------------------------------------------------------------------------
|
| Comprueba la comunicación entre PHP y ComfyUI.
|
*/

if ($uri === '/api/comfyui/health' && $method === 'GET') {
    try {
        $comfyUI = new ComfyUI();

        $stats = $comfyUI->getSystemStats();

        http_response_code(200);

        echo json_encode([
            'status'  => 'ok',
            'service' => 'comfyui',
            'version' => $stats['system']['comfyui_version'] ?? null,
            'message' => 'La comunicación con ComfyUI funciona correctamente.'
        ], JSON_UNESCAPED_UNICODE);

    } catch (Throwable $exception) {
        http_response_code(503);

        echo json_encode([
            'status'  => 'error',
            'service' => 'comfyui',
            'message' => $exception->getMessage()
        ], JSON_UNESCAPED_UNICODE);
    }

    exit;
}

/*
|--------------------------------------------------------------------------
| POST /api/comfyui/generar
|--------------------------------------------------------------------------
|
| Recibe los parámetros del formulario y solicita a ComfyUI
| que ejecute el workflow de generación de imágenes.
|
| El navegador envía los datos mediante JSON.
|
*/

if ($uri === '/api/comfyui/generar') {

    // Esta ruta solamente admite POST.
    if ($method !== 'POST') {
        http_response_code(405);
        header('Allow: POST');

        echo json_encode([
            'success' => false,
            'message' => 'Método HTTP no permitido. Utiliza POST.'
        ], JSON_UNESCAPED_UNICODE);

        exit;
    }

    try {
        // Leer el cuerpo de la petición.
        $contenido = file_get_contents('php://input');

        if ($contenido === false || trim($contenido) === '') {
            throw new InvalidArgumentException(
                'La petición no contiene datos.'
            );
        }

        // Convertir el JSON recibido en un array PHP.
        $datos = json_decode(
            $contenido,
            true,
            512,
            JSON_THROW_ON_ERROR
        );

        if (!is_array($datos)) {
            throw new InvalidArgumentException(
                'Los datos recibidos no tienen un formato válido.'
            );
        }

        // Crear el cliente de comunicación con ComfyUI.
        $comfyUI = new ComfyUI();

        // Crear el servicio de generación.
        $generador = new ImagenDesdeTexto($comfyUI);

        // Validar, preparar y enviar el workflow.
        $resultado = $generador->generar($datos);

        // ComfyUI ha aceptado el trabajo.
        http_response_code(202);

        echo json_encode(
            $resultado,
            JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
        );

    } catch (JsonException $exception) {

        // El JSON recibido no se puede interpretar.
        http_response_code(400);

        echo json_encode([
            'success' => false,
            'message' => 'El JSON recibido no es válido.'
        ], JSON_UNESCAPED_UNICODE);

    } catch (InvalidArgumentException $exception) {

        // Los parámetros recibidos no superan la validación.
        http_response_code(400);

        echo json_encode([
            'success' => false,
            'message' => $exception->getMessage()
        ], JSON_UNESCAPED_UNICODE);

    } catch (RuntimeException $exception) {

        // Error al comunicarse con ComfyUI o procesar el workflow.
        http_response_code(502);

        echo json_encode([
            'success' => false,
            'message' => $exception->getMessage()
        ], JSON_UNESCAPED_UNICODE);

    } catch (Throwable $exception) {

        // Cualquier otro error inesperado del servidor.
        http_response_code(500);

        echo json_encode([
            'success' => false,
            'message' => 'Se ha producido un error interno en la API.'
        ], JSON_UNESCAPED_UNICODE);
    }

    exit;
}


/*
|--------------------------------------------------------------------------
| POST /api/comfyui/modificar
|--------------------------------------------------------------------------
|
| Recibe una imagen y los parámetros de edición.
|
| El navegador envía los datos mediante multipart/form-data.
|
*/

if ($uri === '/api/comfyui/modificar') {

    // Esta ruta solamente admite POST.
    if ($method !== 'POST') {
        http_response_code(405);
        header('Allow: POST');

        echo json_encode([
            'success' => false,
            'message' => 'Método HTTP no permitido. Utiliza POST.'
        ], JSON_UNESCAPED_UNICODE);

        exit;
    }

    try {
        // Comprobar que se ha recibido la imagen.
        if (!isset($_FILES['imagenSubida'])) {
            throw new InvalidArgumentException(
                'No se ha recibido ninguna imagen.'
            );
        }

        // Crear el cliente de comunicación con ComfyUI.
        $comfyUI = new ComfyUI();

        // Crear el servicio de edición de imágenes.
        $modificador = new ModificarImagen($comfyUI);

        // Validar, preparar y enviar el workflow.
        $resultado = $modificador->generar(
            $_POST,
            $_FILES['imagenSubida']
        );

        // ComfyUI ha aceptado el trabajo.
        http_response_code(202);

        echo json_encode(
            $resultado,
            JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
        );

    } catch (InvalidArgumentException $exception) {

        http_response_code(400);

        echo json_encode([
            'success' => false,
            'message' => $exception->getMessage()
        ], JSON_UNESCAPED_UNICODE);

    } catch (RuntimeException $exception) {

        http_response_code(502);

        echo json_encode([
            'success' => false,
            'message' => $exception->getMessage()
        ], JSON_UNESCAPED_UNICODE);

    } catch (Throwable $exception) {

        http_response_code(500);

        echo json_encode([
            'success' => false,
            'message' => 'Se ha producido un error interno en la API.'
        ], JSON_UNESCAPED_UNICODE);
    }

    exit;
}


/*
|--------------------------------------------------------------------------
| POST /api/comfyui/unir
|--------------------------------------------------------------------------
|
| Recibe dos fotografías y los parámetros para unirlas.
|
| El navegador envía los datos mediante multipart/form-data.
|
*/

if ($uri === '/api/comfyui/unir') {

    // Esta ruta solamente admite POST.
    if ($method !== 'POST') {
        http_response_code(405);
        header('Allow: POST');

        echo json_encode([
            'success' => false,
            'message' => 'Método HTTP no permitido. Utiliza POST.'
        ], JSON_UNESCAPED_UNICODE);

        exit;
    }

    try {
        // Comprobar que se han recibido las dos fotografías.
        if (
            !isset($_FILES['avatar1'])
            || !isset($_FILES['avatar2'])
        ) {
            throw new InvalidArgumentException(
                'Debes seleccionar las dos fotografías.'
            );
        }

        // Crear el cliente de comunicación con ComfyUI.
        $comfyUI = new ComfyUI();

        // Crear el servicio de unión de fotografías.
        $unidor = new UnirFotos($comfyUI);

        // Validar, preparar y enviar el workflow.
        $resultado = $unidor->generar(
            $_POST,
            $_FILES['avatar1'],
            $_FILES['avatar2']
        );

        // ComfyUI ha aceptado el trabajo.
        http_response_code(202);

        echo json_encode(
            $resultado,
            JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
        );

    } catch (InvalidArgumentException $exception) {

        http_response_code(400);

        echo json_encode([
            'success' => false,
            'message' => $exception->getMessage()
        ], JSON_UNESCAPED_UNICODE);

    } catch (RuntimeException $exception) {

        http_response_code(502);

        echo json_encode([
            'success' => false,
            'message' => $exception->getMessage()
        ], JSON_UNESCAPED_UNICODE);

    } catch (Throwable $exception) {

        http_response_code(500);

        echo json_encode([
            'success' => false,
            'message' => 'Se ha producido un error interno en la API.'
        ], JSON_UNESCAPED_UNICODE);
    }

    exit;
}


/*
|--------------------------------------------------------------------------
| GET /api/comfyui/modelos
|--------------------------------------------------------------------------
|
| Obtiene los checkpoints disponibles en ComfyUI.
|
*/

if ($uri === '/api/comfyui/modelos') {

    // Esta ruta solamente admite GET.
    if ($method !== 'GET') {
        http_response_code(405);
        header('Allow: GET');

        echo json_encode([
            'success' => false,
            'message' => 'Método HTTP no permitido. Utiliza GET.'
        ], JSON_UNESCAPED_UNICODE);

        exit;
    }

    try {
        // Crear el cliente de comunicación con ComfyUI.
        $comfyUI = new ComfyUI();

        // Obtener los checkpoints instalados.
        $modelos = $comfyUI->getCheckpointModels();

        http_response_code(200);

        echo json_encode([
            'success' => true,
            'total' => count($modelos),
            'modelos' => $modelos,
            'message' => count($modelos) > 0
                ? 'Modelos obtenidos correctamente.'
                : 'No se han encontrado checkpoints instalados.'
        ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

    } catch (RuntimeException $exception) {

        http_response_code(502);

        echo json_encode([
            'success' => false,
            'message' => $exception->getMessage()
        ], JSON_UNESCAPED_UNICODE);

    } catch (Throwable $exception) {

        http_response_code(500);

        echo json_encode([
            'success' => false,
            'message' => 'Error interno al consultar los modelos.'
        ], JSON_UNESCAPED_UNICODE);
    }

    exit;
}


/*
|--------------------------------------------------------------------------
| GET /api/comfyui/resultado
|--------------------------------------------------------------------------
|
| Consulta el estado de una generación concreta.
|
*/

if ($uri === '/api/comfyui/resultado') {

    if ($method !== 'GET') {
        http_response_code(405);
        header('Allow: GET');

        echo json_encode([
            'success' => false,
            'message' => 'Método HTTP no permitido. Utiliza GET.'
        ], JSON_UNESCAPED_UNICODE);

        exit;
    }

    try {
        $promptId = trim($_GET['prompt_id'] ?? '');

        if ($promptId === '') {
            throw new InvalidArgumentException(
                'Falta el identificador prompt_id.'
            );
        }

        $comfyUI = new ComfyUI();
        $historial = $comfyUI->getHistory($promptId);

        if (!isset($historial[$promptId])) {
            http_response_code(200);

            echo json_encode([
                'success' => true,
                'status' => 'pending',
                'message' => 'La generación todavía no aparece en el historial.'
            ], JSON_UNESCAPED_UNICODE);

            exit;
        }

        $generacion = $historial[$promptId];

        if (!empty($generacion['status']['status_str'])
            && $generacion['status']['status_str'] === 'error') {

            http_response_code(200);

            echo json_encode([
                'success' => true,
                'status' => 'error',
                'message' => 'ComfyUI no pudo completar la generación.'
            ], JSON_UNESCAPED_UNICODE);

            exit;
        }

        $imagenes = [];

        foreach (($generacion['outputs'] ?? []) as $salida) {
            foreach (($salida['images'] ?? []) as $imagen) {
                $imagenes[] = $imagen;
            }
        }

        if ($imagenes === []) {
            http_response_code(200);

            echo json_encode([
                'success' => true,
                'status' => 'processing',
                'message' => 'ComfyUI está generando la imagen.'
            ], JSON_UNESCAPED_UNICODE);

            exit;
        }

        http_response_code(200);

        echo json_encode([
            'success' => true,
            'status' => 'completed',
            'image_url' => '/api/comfyui/imagen?prompt_id=' . rawurlencode($promptId),
            'message' => 'Imagen generada correctamente.'
        ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

    } catch (InvalidArgumentException $exception) {
        http_response_code(400);

        echo json_encode([
            'success' => false,
            'message' => $exception->getMessage()
        ], JSON_UNESCAPED_UNICODE);

    } catch (Throwable $exception) {
        http_response_code(502);

        echo json_encode([
            'success' => false,
            'message' => $exception->getMessage()
        ], JSON_UNESCAPED_UNICODE);
    }

    exit;
}

/*
|--------------------------------------------------------------------------
| GET /api/comfyui/imagen
|--------------------------------------------------------------------------
|
| Recupera la imagen generada y la envía al navegador.
|
*/

if ($uri === '/api/comfyui/imagen') {

    if ($method !== 'GET') {
        http_response_code(405);
        header('Allow: GET');

        echo json_encode([
            'success' => false,
            'message' => 'Método HTTP no permitido. Utiliza GET.'
        ], JSON_UNESCAPED_UNICODE);

        exit;
    }

    try {
        $promptId = trim($_GET['prompt_id'] ?? '');

        if ($promptId === '') {
            throw new InvalidArgumentException(
                'Falta el identificador prompt_id.'
            );
        }

        $comfyUI = new ComfyUI();
        $historial = $comfyUI->getHistory($promptId);

        $imagenes = [];

        foreach (($historial[$promptId]['outputs'] ?? []) as $salida) {
            foreach (($salida['images'] ?? []) as $imagen) {
                $imagenes[] = $imagen;
            }
        }

        if ($imagenes === []) {
            throw new RuntimeException(
                'Todavía no hay ninguna imagen disponible para esta generación.'
            );
        }

        $imagen = $imagenes[0];

        $archivo = $comfyUI->getImage(
            $imagen['filename'],
            $imagen['subfolder'] ?? '',
            $imagen['type'] ?? 'output'
        );

        header('Content-Type: ' . $archivo['content_type']);
        header('Cache-Control: no-store');

        echo $archivo['data'];

    } catch (InvalidArgumentException $exception) {
        http_response_code(400);

        echo json_encode([
            'success' => false,
            'message' => $exception->getMessage()
        ], JSON_UNESCAPED_UNICODE);

    } catch (Throwable $exception) {
        http_response_code(502);

        header('Content-Type: application/json; charset=utf-8');

        echo json_encode([
            'success' => false,
            'message' => $exception->getMessage()
        ], JSON_UNESCAPED_UNICODE);
    }

    exit;
}

/*
|--------------------------------------------------------------------------
| RUTA NO ENCONTRADA
|--------------------------------------------------------------------------
*/

http_response_code(404);

echo json_encode([
    'status'  => 'error',
    'message' => 'Endpoint no encontrado.'
], JSON_UNESCAPED_UNICODE);
