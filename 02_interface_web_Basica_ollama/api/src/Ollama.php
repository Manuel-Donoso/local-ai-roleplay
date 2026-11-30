<?php

/**
 * ============================================================
 * MINIPROYECTO 02 - CLIENTE OLLAMA
 * ============================================================
 *
 * Gestiona la comunicación entre nuestra API PHP y Ollama.
 */

class Ollama
{
    private string $baseUrl;
    private string $defaultModel;

    public function __construct()
    {
        $this->baseUrl = rtrim(
            getenv('OLLAMA_URL') ?: 'http://ollama:11434',
            '/'
        );

        $this->defaultModel = getenv('OLLAMA_MODEL') ?: 'qwen3.5:9b';
    }

    /**
     * Obtiene los modelos instalados en Ollama.
     */
    public function getModels(): array
    {
        $response = $this->request('GET', '/api/tags');

        return $response['models'] ?? [];
    }

    /**
     * Envía una conversación al modelo seleccionado.
     *
     * @param array $messages Historial de mensajes.
     * @param string|null $model Modelo que se utilizará.
     */
    public function chat(array $messages, ?string $model = null): array
    {
        $payload = [
            'model' => $model ?: $this->defaultModel,
            'messages' => $messages,
            'stream' => false
        ];

        return $this->request('POST', '/api/chat', $payload);
    }

    /**
     * Ejecuta una petición HTTP contra Ollama.
     */
    private function request(
        string $method,
        string $endpoint,
        ?array $payload = null
    ): array {
        $curl = curl_init($this->baseUrl . $endpoint);

        $options = [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT => 300,
            CURLOPT_CONNECTTIMEOUT => 5,
            CURLOPT_HTTPHEADER => [
                'Accept: application/json',
                'Content-Type: application/json'
            ],
            CURLOPT_CUSTOMREQUEST => $method
        ];

        if ($payload !== null) {
            $options[CURLOPT_POSTFIELDS] = json_encode(
                $payload,
                JSON_UNESCAPED_UNICODE
            );
        }

        curl_setopt_array($curl, $options);

        $response = curl_exec($curl);

        if ($response === false) {
            $error = curl_error($curl);
            curl_close($curl);

            throw new Exception(
                'No se pudo conectar con Ollama: ' . $error
            );
        }

        $httpCode = curl_getinfo($curl, CURLINFO_HTTP_CODE);

        curl_close($curl);

        if ($httpCode < 200 || $httpCode >= 300) {
            throw new Exception(
                'Ollama respondió con el código HTTP ' . $httpCode
            );
        }

        $data = json_decode($response, true);

        if (!is_array($data)) {
            throw new Exception(
                'La respuesta de Ollama no contiene JSON válido.'
            );
        }

        return $data;
    }
}
