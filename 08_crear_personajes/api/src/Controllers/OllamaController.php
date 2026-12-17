<?php

/**
 * ============================================================
 * MINIPROYECTO 08 - CONTROLADOR OLLAMA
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
            $ollama = new OllamaService();
            $resultado = $ollama->comprobarConexion();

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
     * Obtiene los modelos instalados en Ollama.
     *
     * Utiliza OllamaService::listarModelos().
     */
    public function modelos(): void
    {
        try {
            // Creamos el servicio.
            $ollama = new OllamaService();

            // Consultamos los modelos instalados.
            $resultado = $ollama->listarModelos();

            // Recuperamos la lista de modelos.
            $modelos = $resultado['models'] ?? [];

            // Devolvemos el resultado.
            Respuesta::json([
                'success' => true,
                'servicio' => 'ollama',
                'total' => count($modelos),
                'modelos' => $modelos
            ]);

        } catch (Throwable $error) {

            Respuesta::json([
                'success' => false,
                'servicio' => 'ollama',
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
            $nombre = rawurldecode($nombre);

            $ollama = new OllamaService();
            $resultado = $ollama->obtenerModelo($nombre);

            Respuesta::json([
                'success' => true,
                'servicio' => 'ollama',
                'modelo' => $nombre,
                'datos' => $resultado
            ]);

        } catch (OutOfBoundsException $error) {

            Respuesta::json([
                'success' => false,
                'servicio' => 'ollama',
                'error' => $error->getMessage()
            ], 404);

        } catch (Throwable $error) {

            Respuesta::json([
                'success' => false,
                'servicio' => 'ollama',
                'error' => $error->getMessage()
            ], 503);
        }
    }


    /**
     * Genera una respuesta utilizando Ollama.
     *
     * Recibe el modelo y el prompt mediante JSON.
     */
    public function generar(): void
    {
        try {
            $datos = json_decode(
                file_get_contents('php://input'),
                true
            );

            if (!is_array($datos)) {
                Respuesta::json([
                    'success' => false,
                    'error' => 'El cuerpo de la petición debe ser un JSON válido.'
                ], 400);
            }

            $modelo = trim($datos['modelo'] ?? '');
            $prompt = trim($datos['prompt'] ?? '');

            if ($modelo === '' || $prompt === '') {
                Respuesta::json([
                    'success' => false,
                    'error' => 'Los campos modelo y prompt son obligatorios.'
                ], 400);
            }

            $ollama = new OllamaService();

            $resultado = $ollama->generar(
                $modelo,
                $prompt
            );

            Respuesta::json([
                'success' => true,
                'servicio' => 'ollama',
                'modelo' => $modelo,
                'respuesta' => $resultado
            ]);

        } catch (OutOfBoundsException $error) {

            Respuesta::json([
                'success' => false,
                'servicio' => 'ollama',
                'error' => $error->getMessage()
            ], 404);

        } catch (Throwable $error) {

            Respuesta::json([
                'success' => false,
                'servicio' => 'ollama',
                'error' => $error->getMessage()
            ], 503);
        }
    }


    /**
     * Mantiene una conversación utilizando Ollama.
     *
     * Recibe el modelo y el historial de mensajes mediante JSON.
     */
    public function chat(): void
    {
        try {
            $datos = json_decode(
                file_get_contents('php://input'),
                true
            );

            if (!is_array($datos)) {
                Respuesta::json([
                    'success' => false,
                    'error' => 'El cuerpo de la petición debe ser un JSON válido.'
                ], 400);
            }

            $modelo = trim($datos['modelo'] ?? '');
            $mensajes = $datos['mensajes'] ?? null;

            if ($modelo === '' || !is_array($mensajes) || empty($mensajes)) {
                Respuesta::json([
                    'success' => false,
                    'error' => 'Los campos modelo y mensajes son obligatorios.'
                ], 400);
            }

            $ollama = new OllamaService();

            $resultado = $ollama->chat(
                $modelo,
                $mensajes
            );

            Respuesta::json([
                'success' => true,
                'servicio' => 'ollama',
                'modelo' => $modelo,
                'respuesta' => $resultado
            ]);

        } catch (OutOfBoundsException $error) {

            Respuesta::json([
                'success' => false,
                'servicio' => 'ollama',
                'error' => $error->getMessage()
            ], 404);

        } catch (Throwable $error) {

            Respuesta::json([
                'success' => false,
                'servicio' => 'ollama',
                'error' => $error->getMessage()
            ], 503);
        }
    }
}
