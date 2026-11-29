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
    /**
     * Dirección del servidor Ollama.
     */
    private string $baseUrl;

    /**
     * Constructor.
     *
     * Obtiene la dirección de Ollama desde las variables
     * de entorno definidas en docker-compose.yml.
     */
    public function __construct()
    {
        $this->baseUrl = rtrim(
            getenv('OLLAMA_URL') ?: 'http://ollama:11434',
            '/'
        );
    }

    /**
     * Consulta los modelos instalados en Ollama.
     *
     * Endpoint:
     * GET /api/tags
     *
     * @return array
     * @throws Exception
     */
    public function getModels(): array
    {
        $url = $this->baseUrl . '/api/tags';

        $curl = curl_init($url);

        curl_setopt_array($curl, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT => 15,
            CURLOPT_CONNECTTIMEOUT => 5,
            CURLOPT_HTTPHEADER => [
                'Accept: application/json'
            ]
        ]);

        $response = curl_exec($curl);

        if ($response === false) {

            $error = curl_error($curl);

            curl_close($curl);

            throw new Exception(
                'No se pudo conectar con Ollama: ' . $error
            );
        }

        $httpCode = curl_getinfo(
            $curl,
            CURLINFO_HTTP_CODE
        );

        curl_close($curl);

        if ($httpCode !== 200) {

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

        return $data['models'] ?? [];
    }
}
