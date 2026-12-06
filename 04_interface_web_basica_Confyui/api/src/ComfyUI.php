<?php

declare(strict_types=1);

/**
 * MINIPROYECTO 04 - CLIENTE COMFYUI
 *
 * Esta clase centraliza exclusivamente la comunicación HTTP con ComfyUI.
 * No modifica workflows ni conoce las particularidades de cada funcionalidad.
 */
final class ComfyUI
{
    /** Dirección de ComfyUI dentro de la red Docker. */
    private string $baseUrl;

    /** Tiempo máximo de espera de una petición, en segundos. */
    private int $timeout;

    /**
     * Constructor.
     * Se pueden configurar COMFYUI_URL y COMFYUI_TIMEOUT mediante variables
     * de entorno. Los valores predeterminados sirven para este Compose.
     */
    public function __construct(?string $baseUrl = null, int $timeout = 30)
    {
        $url = $baseUrl ?? (getenv('COMFYUI_URL') ?: 'http://comfyui:8188');

        $this->baseUrl = rtrim($url, '/');
        $this->timeout = max(1, $timeout);
    }

    /** Realiza una petición GET y devuelve la respuesta JSON como array. */
    public function get(string $endpoint, array $query = []): array
    {
        if ($query !== []) {
            $endpoint .= '?' . http_build_query($query);
        }

        return $this->requestJson('GET', $endpoint);
    }

    /** Realiza una petición POST enviando un cuerpo JSON. */
    public function post(string $endpoint, array $data = []): array
    {
        return $this->requestJson('POST', $endpoint, $data);
    }

    /** Envía un workflow a la cola de ComfyUI. */
    public function queuePrompt(array $workflow, ?string $clientId = null): array
    {
        $data = ['prompt' => $workflow];

        if ($clientId !== null && $clientId !== '') {
            $data['client_id'] = $clientId;
        }

        return $this->post('/prompt', $data);
    }

    /** Consulta el historial de una generación concreta. */
    public function getHistory(string $promptId): array
    {
        return $this->get('/history/' . rawurlencode($promptId));
    }

    /** Consulta la cola de trabajos pendientes y en ejecución. */
    public function getQueue(): array
    {
        return $this->get('/queue');
    }

    /** Consulta las estadísticas y dispositivos detectados por ComfyUI. */
    public function getSystemStats(): array
    {
        return $this->get('/system_stats');
    }
/**
 * Obtiene los checkpoints disponibles en ComfyUI.
 *
 * Consulta la información del nodo CheckpointLoaderSimple
 * y extrae los nombres de los modelos instalados.
 *
 * @return array Lista de nombres de checkpoints.
 */
public function getCheckpointModels(): array
{
    $informacion = $this->get('/object_info/CheckpointLoaderSimple');

    $modelos = $informacion['CheckpointLoaderSimple']
        ['input']['required']['ckpt_name'][0] ?? null;

    if (!is_array($modelos)) {
        throw new RuntimeException(
            'ComfyUI no ha devuelto una lista válida de checkpoints.'
        );
    }

    // Conservar únicamente los nombres de modelo válidos.
    $modelos = array_filter(
        $modelos,
        static fn ($modelo): bool =>
            is_string($modelo) && trim($modelo) !== ''
    );

    return array_values($modelos);
}
    /**
     * Sube una imagen al directorio de entrada de ComfyUI.
     * Devuelve los datos JSON que proporciona /upload/image.
     */
    public function uploadImage(string $filePath, string $filename, bool $overwrite = false): array
    {
        if (!is_file($filePath) || !is_readable($filePath)) {
            throw new InvalidArgumentException('El archivo de imagen no existe o no se puede leer.');
        }

        $mimeType = mime_content_type($filePath) ?: 'application/octet-stream';
        $uploadedFile = new CURLFile($filePath, $mimeType, $filename);

        $curl = curl_init($this->baseUrl . '/upload/image');

        if ($curl === false) {
            throw new RuntimeException('No se pudo inicializar cURL.');
        }

        curl_setopt_array($curl, [
            CURLOPT_POST            => true,
            CURLOPT_POSTFIELDS      => [
                'image'     => $uploadedFile,
                'overwrite' => $overwrite ? 'true' : 'false',
                'type'      => 'input',
            ],
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_CONNECTTIMEOUT => 10,
            CURLOPT_TIMEOUT        => $this->timeout,
        ]);

        $response = curl_exec($curl);
        $statusCode = (int) curl_getinfo($curl, CURLINFO_HTTP_CODE);
        $curlError = curl_error($curl);
        curl_close($curl);

        if ($response === false) {
            throw new RuntimeException('Error al subir la imagen a ComfyUI: ' . $curlError);
        }

        return $this->decodeJsonResponse((string) $response, $statusCode);
    }

    /**
     * Recupera una imagen desde /view.
     * Devuelve el contenido binario y su tipo MIME para que el controlador
     * pueda enviarlo al navegador.
     */
    public function getImage(string $filename, string $subfolder = '', string $type = 'output'): array
    {
        $query = http_build_query([
            'filename'  => $filename,
            'subfolder' => $subfolder,
            'type'      => $type,
        ]);

        $result = $this->requestRaw('GET', '/view?' . $query);

        return [
            'data'         => $result['body'],
            'content_type' => $result['content_type'],
        ];
    }

    /** Ejecuta una petición HTTP cuyo resultado esperado es JSON. */
    private function requestJson(string $method, string $endpoint, ?array $data = null): array
    {
        $result = $this->requestRaw($method, $endpoint, $data);

        return $this->decodeJsonResponse($result['body'], $result['status']);
    }

    /** Ejecuta la petición cURL y devuelve el cuerpo sin interpretar. */
    private function requestRaw(string $method, string $endpoint, ?array $data = null): array
    {
        $curl = curl_init($this->baseUrl . '/' . ltrim($endpoint, '/'));

        if ($curl === false) {
            throw new RuntimeException('No se pudo inicializar cURL.');
        }

        $options = [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_CONNECTTIMEOUT => 10,
            CURLOPT_TIMEOUT        => $this->timeout,
            CURLOPT_CUSTOMREQUEST  => strtoupper($method),
            CURLOPT_HTTPHEADER     => ['Accept: application/json'],
        ];

        if ($data !== null) {
            $options[CURLOPT_POSTFIELDS] = json_encode(
                $data,
                JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR
            );
            $options[CURLOPT_HTTPHEADER][] = 'Content-Type: application/json';
        }

        curl_setopt_array($curl, $options);

        $response = curl_exec($curl);
        $statusCode = (int) curl_getinfo($curl, CURLINFO_HTTP_CODE);
        $contentType = (string) curl_getinfo($curl, CURLINFO_CONTENT_TYPE);
        $curlError = curl_error($curl);
        curl_close($curl);

        if ($response === false) {
            throw new RuntimeException('Error de comunicación con ComfyUI: ' . $curlError);
        }

        if ($statusCode < 200 || $statusCode >= 300) {
            throw new RuntimeException(
                sprintf('ComfyUI respondió con HTTP %d: %s', $statusCode, (string) $response)
            );
        }

        return [
            'body'         => (string) $response,
            'status'       => $statusCode,
            'content_type' => $contentType,
        ];
    }

    /** Convierte una respuesta JSON en array y genera errores claros si falla. */
    private function decodeJsonResponse(string $response, int $statusCode): array
    {
        try {
            $decoded = json_decode($response, true, 512, JSON_THROW_ON_ERROR);
        } catch (JsonException $exception) {
            throw new RuntimeException(
                sprintf('ComfyUI devolvió una respuesta JSON no válida (HTTP %d).', $statusCode),
                0,
                $exception
            );
        }

        if (!is_array($decoded)) {
            throw new RuntimeException('La respuesta de ComfyUI no contiene un objeto JSON válido.');
        }

        return $decoded;
    }
}
