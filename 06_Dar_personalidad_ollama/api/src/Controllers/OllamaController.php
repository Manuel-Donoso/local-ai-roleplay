<?php

/**
 * ============================================================
 * MINIPROYECTO 06 - CONTROLADOR OLLAMA
 * ============================================================
 *
 * Gestiona las peticiones HTTP relacionadas con Ollama.
 *
 */

class OllamaController
{
    /**
     * Comprueba la conexión con Ollama.
     */
    public function health(): void
    {
        try {
            // Creamos el servicio.
            $ollama = new OllamaService();

            // Consultamos la versión.
            $resultado = $ollama->comprobarConexion();

            // Devolvemos el resultado.
            Respuesta::json([
                'success' => true,
                'servicio' => 'ollama',
                'estado' => 'conectado',
                'version' => $resultado['version'] ?? null
            ]);

        } catch (Throwable $error) {

            Respuesta::json([
                'success' => false,
                'servicio' => 'ollama',
                'estado' => 'desconectado',
                'error' => $error->getMessage()
            ], 503);
        }
    }


    /**
     * Obtiene información detallada de un modelo.
     *
     * @param string $nombre Nombre del modelo.
     */
    public function modelo(string $nombre): void
    {
        try {
            // Decodificamos el nombre recibido en la URL.
            $nombre = rawurldecode($nombre);

            // Creamos el servicio.
            $ollama = new OllamaService();

            // Consultamos el modelo.
            $resultado = $ollama->obtenerModelo($nombre);

            // Devolvemos toda la información recibida.
            Respuesta::json([
                'success' => true,
                'servicio' => 'ollama',
                'modelo' => $nombre,
                'datos' => $resultado
            ]);

        } catch (OutOfBoundsException $error) {

            // El modelo solicitado no existe.
            Respuesta::json([
                'success' => false,
                'servicio' => 'ollama',
                'error' => $error->getMessage()
            ], 404);

        } catch (Throwable $error) {

            // Error de comunicación u otro problema.
            Respuesta::json([
                'success' => false,
                'servicio' => 'ollama',
                'error' => $error->getMessage()
            ], 503);
        }
    }
}