<?php

/**
 * ============================================================
 * MINIPROYECTO 06 - CONTROLADOR OLLAMA
 * ============================================================
 *
 * Gestiona los endpoints relacionados con Ollama.
 *
 * Responsabilidades:
 * - Recibir las peticiones HTTP.
 * - Utilizar OllamaService para consultar Ollama.
 * - Preparar las respuestas JSON de la API.
 *
 */

class OllamaController
{
    /**
     * Comprueba el estado de conexión con Ollama.
     *
     * GET /api/ollama/health
     */
    public function health(): void
    {
        try {

            // Creamos el servicio de comunicación con Ollama.
            $ollama = new OllamaService();

            // Consultamos la versión de Ollama.
            $resultado = $ollama->comprobarConexion();

            // Devolvemos el resultado satisfactorio.
            Respuesta::json([
                'success' => true,
                'servicio' => 'ollama',
                'estado' => 'conectado',
                'version' => $resultado['version'] ?? null
            ]);

        } catch (Throwable $error) {

            // Ollama no está disponible o ha devuelto un error.
            Respuesta::json([
                'success' => false,
                'servicio' => 'ollama',
                'estado' => 'desconectado',
                'error' => $error->getMessage()
            ], 503);
        }
    }
}
