
<?php

/**
 * ============================================================
 * MINIPROYECTO 06 - SERVICIO OLLAMA
 * ============================================================
 *
 * Gestiona la comunicación HTTP entre PHP y Ollama.
 *
 * Responsabilidades:
 * - Leer la configuración de Ollama.
 * - Realizar peticiones HTTP.
 * - Comprobar la disponibilidad del servicio.
 * - Gestionar errores de comunicación.
 *
 * No gestiona:
 * - Consultas a PostgreSQL.
 * - Mensajes de conversaciones.
 * - Personalidad de personajes.
 * - Memorias.
 *
 */

class OllamaService
{
    // Dirección base de la API de Ollama.
    private string $baseUrl;


    /**
     * Constructor.
     *
     * Recupera la dirección de Ollama
     * desde las variables de entorno.
     */
    public function __construct()
    {
        $this->baseUrl = rtrim(
            getenv('OLLAMA_BASE_URL') ?: 'http://ollama:11434',
            '/'
        );
    }


    /**
     * Comprueba la conexión con Ollama.
     *
     * Utiliza el endpoint /api/version.
     *
     * @return array Información de la versión.
     *
     * @throws RuntimeException Si Ollama no responde.
     */
    public function comprobarConexion(): array
    {
        // Inicializamos la petición HTTP.
        $curl = curl_init(
            $this->baseUrl . '/api/version'
        );

        // Configuramos cURL.
        curl_setopt_array($curl, [

            // Devolver la respuesta en lugar de imprimirla.
            CURLOPT_RETURNTRANSFER => true,

            // Tiempo máximo para establecer la conexión.
            CURLOPT_CONNECTTIMEOUT => 5,

            // Tiempo máximo total de la petición.
            CURLOPT_TIMEOUT => 10,

            // Método HTTP.
            CURLOPT_HTTPGET => true

        ]);

        // Ejecutamos la petición.
        $respuesta = curl_exec($curl);

        // Recuperamos el código HTTP.
        $codigoHTTP = curl_getinfo(
            $curl,
            CURLINFO_HTTP_CODE
        );

        // Recuperamos posibles errores.
        $error = curl_error($curl);

        // Cerramos la conexión.
        curl_close($curl);


        // Comprobamos errores de comunicación.
        if ($respuesta === false) {

            throw new RuntimeException(
                'No se pudo conectar con Ollama: ' . $error
            );
        }


        // Comprobamos que Ollama haya respondido correctamente.
        if ($codigoHTTP !== 200) {

            throw new RuntimeException(
                'Ollama respondió con el código HTTP: ' . $codigoHTTP
            );
        }


        // Convertimos la respuesta JSON a un array.
        $datos = json_decode(
            $respuesta,
            true
        );


        // Comprobamos que la respuesta sea válida.
        if (!is_array($datos)) {

            throw new RuntimeException(
                'Ollama devolvió una respuesta JSON no válida.'
            );
        }


        // Devolvemos la información obtenida.
        return $datos;
    }



        /**
     * Obtiene los modelos instalados en Ollama.
     *
     * Utiliza el endpoint /api/tags.
     *
     * @return array Lista de modelos.
     *
     * @throws RuntimeException Si Ollama no responde.
     */
    public function listarModelos(): array
    {
        // Inicializamos la petición HTTP.
        $curl = curl_init(
            $this->baseUrl . '/api/tags'
        );

        // Configuramos cURL.
        curl_setopt_array($curl, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_CONNECTTIMEOUT => 5,
            CURLOPT_TIMEOUT => 15,
            CURLOPT_HTTPGET => true
        ]);

        // Ejecutamos la petición.
        $respuesta = curl_exec($curl);

        // Recuperamos el código HTTP.
        $codigoHTTP = curl_getinfo(
            $curl,
            CURLINFO_HTTP_CODE
        );

        // Recuperamos posibles errores.
        $error = curl_error($curl);

        // Cerramos la conexión.
        curl_close($curl);

        // Comprobamos errores de comunicación.
        if ($respuesta === false) {
            throw new RuntimeException(
                'No se pudieron consultar los modelos de Ollama: ' . $error
            );
        }

        // Comprobamos el código HTTP.
        if ($codigoHTTP !== 200) {
            throw new RuntimeException(
                'Ollama respondió con el código HTTP: ' . $codigoHTTP
            );
        }

        // Convertimos el JSON a un array.
        $datos = json_decode($respuesta, true);

        // Comprobamos que la respuesta sea válida.
        if (!is_array($datos)) {
            throw new RuntimeException(
                'Ollama devolvió una respuesta JSON no válida.'
            );
        }

        return $datos;
    }
}
