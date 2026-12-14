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


        /**
     * Genera una respuesta utilizando Ollama.
     *
     * Recibe el modelo y el prompt mediante JSON.
     */
    public function generar(): void
    {
        try {
            // Recuperamos los datos enviados en el cuerpo JSON.
            $datos = json_decode(
                file_get_contents('php://input'),
                true
            );

            // Comprobamos que el JSON sea válido.
            if (!is_array($datos)) {
                Respuesta::json([
                    'success' => false,
                    'error' => 'El cuerpo de la petición debe ser un JSON válido.'
                ], 400);
            }

            // Recuperamos los campos obligatorios.
            $modelo = trim($datos['modelo'] ?? '');
            $prompt = trim($datos['prompt'] ?? '');

            // Comprobamos los campos.
            if ($modelo === '' || $prompt === '') {
                Respuesta::json([
                    'success' => false,
                    'error' => 'Los campos modelo y prompt son obligatorios.'
                ], 400);
            }

            // Creamos el servicio.
            $ollama = new OllamaService();

            // Solicitamos la generación.
            $resultado = $ollama->generar(
                $modelo,
                $prompt
            );

            // Devolvemos la respuesta completa.
            Respuesta::json([
                'success' => true,
                'servicio' => 'ollama',
                'modelo' => $modelo,
                'respuesta' => $resultado
            ]);

        } catch (OutOfBoundsException $error) {

            // El modelo solicitado no existe.
            Respuesta::json([
                'success' => false,
                'servicio' => 'ollama',
                'error' => $error->getMessage()
            ], 404);

        } catch (Throwable $error) {

            // Error durante la generación.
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
            // Recuperamos los datos enviados en JSON.
            $datos = json_decode(
                file_get_contents('php://input'),
                true
            );

            // Comprobamos que el JSON sea válido.
            if (!is_array($datos)) {
                Respuesta::json([
                    'success' => false,
                    'error' => 'El cuerpo de la petición debe ser un JSON válido.'
                ], 400);
            }

            // Recuperamos los campos obligatorios.
            $modelo = trim($datos['modelo'] ?? '');
            $mensajes = $datos['mensajes'] ?? null;

            // Comprobamos el modelo y el historial.
            if ($modelo === '' || !is_array($mensajes) || empty($mensajes)) {
                Respuesta::json([
                    'success' => false,
                    'error' => 'Los campos modelo y mensajes son obligatorios.'
                ], 400);
            }

            // Creamos el servicio.
            $ollama = new OllamaService();

            // Solicitamos la generación conversacional.
            $resultado = $ollama->chat(
                $modelo,
                $mensajes
            );

            // Devolvemos la respuesta completa.
            Respuesta::json([
                'success' => true,
                'servicio' => 'ollama',
                'modelo' => $modelo,
                'respuesta' => $resultado
            ]);

        } catch (OutOfBoundsException $error) {

            // El modelo solicitado no existe.
            Respuesta::json([
                'success' => false,
                'servicio' => 'ollama',
                'error' => $error->getMessage()
            ], 404);

        } catch (Throwable $error) {

            // Error durante la conversación.
            Respuesta::json([
                'success' => false,
                'servicio' => 'ollama',
                'error' => $error->getMessage()
            ], 503);
        }
    }

}