<?php

/**
 * ============================================================
 * MINIPROYECTO 08 - SERVICIO OLLAMA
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


    /**
     * Obtiene información detallada de un modelo.
     *
     * Utiliza el endpoint /api/show de Ollama.
     *
     * @param string $nombre Nombre del modelo.
     *
     * @return array Información detallada del modelo.
     *
     * @throws InvalidArgumentException Si el nombre está vacío.
     * @throws OutOfBoundsException Si el modelo no existe.
     * @throws RuntimeException Si Ollama no responde.
     */
    public function obtenerModelo(string $nombre): array
    {
        // Comprobamos que se haya indicado un nombre.
        $nombre = trim($nombre);

        if ($nombre === '') {
            throw new InvalidArgumentException(
                'Debes indicar el nombre del modelo.'
            );
        }

        // Inicializamos la petición HTTP.
        $curl = curl_init(
            $this->baseUrl . '/api/show'
        );

        // Preparamos los datos que recibirá Ollama.
        $datos = json_encode([
            'name' => $nombre
        ], JSON_THROW_ON_ERROR);

        // Configuramos cURL.
        curl_setopt_array($curl, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_CONNECTTIMEOUT => 5,
            CURLOPT_TIMEOUT => 30,
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => $datos,
            CURLOPT_HTTPHEADER => [
                'Content-Type: application/json'
            ]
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
                'No se pudo consultar el modelo en Ollama: ' . $error
            );
        }

        // Comprobamos si el modelo no existe.
        if ($codigoHTTP === 404) {
            throw new OutOfBoundsException(
                'El modelo solicitado no existe: ' . $nombre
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


    /**
     * Genera una respuesta utilizando un modelo de Ollama.
     *
     * Utiliza el endpoint /api/generate.
     *
     * @param string $modelo Nombre del modelo.
     * @param string $prompt Texto que recibirá el modelo.
     *
     * @return array Respuesta completa de Ollama.
     *
     * @throws InvalidArgumentException Si faltan datos.
     * @throws OutOfBoundsException Si el modelo no existe.
     * @throws RuntimeException Si Ollama no responde.
     */
    public function generar(string $modelo, string $prompt): array
    {
        // Limpiamos los datos recibidos.
        $modelo = trim($modelo);
        $prompt = trim($prompt);

        // Comprobamos los campos obligatorios.
        if ($modelo === '' || $prompt === '') {
            throw new InvalidArgumentException(
                'Debes indicar un modelo y un prompt.'
            );
        }

        // Preparamos los datos para Ollama.
        $datos = json_encode([
            'model' => $modelo,
            'prompt' => $prompt,
            'stream' => false
        ], JSON_THROW_ON_ERROR);

        // Inicializamos la petición HTTP.
        $curl = curl_init(
            $this->baseUrl . '/api/generate'
        );

        // Configuramos cURL.
        curl_setopt_array($curl, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_CONNECTTIMEOUT => 5,

            // La generación puede tardar dependiendo del modelo.
            CURLOPT_TIMEOUT => 300,

            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => $datos,
            CURLOPT_HTTPHEADER => [
                'Content-Type: application/json'
            ]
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
                'No se pudo generar una respuesta con Ollama: ' . $error
            );
        }

        // Comprobamos si el modelo no existe.
        if ($codigoHTTP === 404) {
            throw new OutOfBoundsException(
                'El modelo solicitado no existe: ' . $modelo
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

        // Devolvemos todos los datos de Ollama.
        return $datos;
    }


    /**
     * Mantiene una conversación utilizando Ollama.
     *
     * Recibe un historial de mensajes y lo envía
     * al endpoint /api/chat.
     *
     * @param string $modelo Nombre del modelo.
     * @param array $mensajes Historial de mensajes.
     * @param array $opciones Opciones adicionales del modelo.
     *
     * @return array Respuesta completa de Ollama.
     *
     * @throws OutOfBoundsException Si el modelo no existe.
     * @throws RuntimeException Si Ollama no responde.
     */
    public function chat(
            string $modelo,
            array $mensajes,
            array $opciones = [],
            string|array|null $formato = null
    ): array {

        // Preparamos la petición.
    $datos = [
                'model' => $modelo,
                'messages' => $mensajes,
                'stream' => false,

                // Desactivar el razonamiento interno del modelo.
                'think' => false,

                // Opciones adicionales, por ejemplo temperature.
                'options' => $opciones
            ];

            // Añadir formato de respuesta si se ha solicitado.
        if ($formato !== null) {
                $datos['format'] = $formato;
            }

        // Inicializamos cURL.
        $ch = curl_init(
            $this->baseUrl . '/api/chat'
        );

        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_POST => true,
            CURLOPT_HTTPHEADER => [
                'Content-Type: application/json'
            ],
            CURLOPT_POSTFIELDS => json_encode(
                $datos,
                JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR
            ),
            CURLOPT_CONNECTTIMEOUT => 5,
            CURLOPT_TIMEOUT => 300
        ]);

        // Ejecutamos la petición.
        $respuesta = curl_exec($ch);

        // Recuperamos información HTTP.
        $codigoHTTP = curl_getinfo(
            $ch,
            CURLINFO_HTTP_CODE
        );

        $errorCurl = curl_error($ch);

        curl_close($ch);

        // Comprobamos errores de conexión.
        if ($respuesta === false) {
            throw new RuntimeException(
                'Error de conexión con Ollama: ' . $errorCurl
            );
        }

        // Comprobamos si el modelo no existe.
        if ($codigoHTTP === 404) {
            throw new OutOfBoundsException(
                'El modelo solicitado no existe en Ollama.'
            );
        }

        // Comprobamos errores HTTP.
        if ($codigoHTTP < 200 || $codigoHTTP >= 300) {
            throw new RuntimeException(
                'Ollama devolvió un error HTTP: '
                . $codigoHTTP
                . '. Detalles: '
                . $respuesta
            );
        }

        // Decodificamos la respuesta JSON.
        $resultado = json_decode(
            $respuesta,
            true
        );

        if (!is_array($resultado)) {
            throw new RuntimeException(
                'Ollama devolvió una respuesta JSON no válida.'
            );
        }

        return $resultado;
    }

}
