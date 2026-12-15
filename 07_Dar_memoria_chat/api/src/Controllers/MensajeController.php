<?php

/**
 * ============================================================
 * MINIPROYECTO 07 - CONTROLADOR MENSAJE
 * ============================================================
 *
 * Gestiona las peticiones HTTP relacionadas con los mensajes
 * de las conversaciones.
 *
 * Responsabilidades:
 * - Recibir los mensajes enviados desde JavaScript.
 * - Recuperar el historial de una conversación.
 * - Validar los datos recibidos.
 * - Delegar el procesamiento en MensajeService.
 * - Devolver respuestas JSON.
 */
class MensajeController
{
    private MensajeService $servicio;

    /**
     * Inicializa el servicio.
     */
    public function __construct()
    {
        $this->servicio = new MensajeService();
    }


    /**
     * Recupera mensajes de una conversación.
     *
     * Parámetros GET:
     * - conversacion_id
     * - antes_de_id (opcional)
     *
     * Sin antes_de_id, recupera los últimos 10 mensajes.
     * Con antes_de_id, recupera los 10 mensajes anteriores.
     *
     * @return void
     */
    public function historial(): void
    {
        try {
            // Leer el identificador de la conversación.
            $conversacionId = filter_var(
                $_GET['conversacion_id'] ?? null,
                FILTER_VALIDATE_INT
            );

            if (
                $conversacionId === false ||
                $conversacionId === null ||
                $conversacionId <= 0
            ) {
                Respuesta::json([
                    'success' => false,
                    'error' => 'El identificador de conversación no es válido.'
                ], 400);
            }

            // Tamaño de cada bloque de mensajes.
            $limite = 10;

            // Comprobar si se solicitan mensajes anteriores.
            if (isset($_GET['antes_de_id'])) {

                $antesDeId = filter_var(
                    $_GET['antes_de_id'],
                    FILTER_VALIDATE_INT
                );

                if (
                    $antesDeId === false ||
                    $antesDeId === null ||
                    $antesDeId <= 0
                ) {
                    Respuesta::json([
                        'success' => false,
                        'error' => 'El identificador del mensaje no es válido.'
                    ], 400);
                }

                // Recuperar los mensajes anteriores.
                $mensajes = $this->servicio->obtenerMensajesAnteriores(
                    $conversacionId,
                    $antesDeId,
                    $limite
                );

            } else {

                // Primera carga: recuperar los últimos 10 mensajes.
                $mensajes = $this->servicio->obtenerUltimosMensajes(
                    $conversacionId,
                    $limite
                );
            }

            // Devolver los mensajes recuperados.
            Respuesta::json([
                'success' => true,
                'conversacion_id' => $conversacionId,
                'total' => count($mensajes),
                'mensajes' => $mensajes
            ]);

        } catch (InvalidArgumentException $e) {
            Respuesta::json([
                'success' => false,
                'error' => $e->getMessage()
            ], 400);

        } catch (RuntimeException $e) {
            Respuesta::json([
                'success' => false,
                'error' => $e->getMessage()
            ], 404);

        } catch (Throwable $e) {
            error_log(
                'Error en MensajeController::historial: '
                . $e->getMessage()
            );

            Respuesta::json([
                'success' => false,
                'error' => 'No se pudo recuperar el historial.'
            ], 500);
        }
    }


    /**
     * Recibe un mensaje enviado por el usuario.
     *
     * Espera un JSON con:
     * - conversacion_id
     * - contenido
     *
     * @return void
     */
    public function enviar(): void
    {
        try {
            // Leer el cuerpo de la petición HTTP.
            $datos = json_decode(
                file_get_contents('php://input'),
                true,
                512,
                JSON_THROW_ON_ERROR
            );

            if (!is_array($datos)) {
                Respuesta::json([
                    'success' => false,
                    'error' => 'El cuerpo de la petición no es válido.'
                ], 400);
            }

            // Validar el identificador de conversación.
            $conversacionId = filter_var(
                $datos['conversacion_id'] ?? null,
                FILTER_VALIDATE_INT
            );

            if (
                $conversacionId === false ||
                $conversacionId === null ||
                $conversacionId <= 0
            ) {
                Respuesta::json([
                    'success' => false,
                    'error' => 'El identificador de conversación no es válido.'
                ], 400);
            }

            // Validar el contenido del mensaje.
            $contenido = $datos['contenido'] ?? null;

            if (!is_string($contenido)) {
                Respuesta::json([
                    'success' => false,
                    'error' => 'El contenido del mensaje no es válido.'
                ], 400);
            }

            $contenido = trim($contenido);

            if ($contenido === '') {
                Respuesta::json([
                    'success' => false,
                    'error' => 'El mensaje no puede estar vacío.'
                ], 400);
            }

            // Procesar el mensaje completo.
            $resultado = $this->servicio->procesarMensaje(
                $conversacionId,
                $contenido
            );

            // Devolver los dos mensajes.
            Respuesta::json([
                'success' => true,
                'conversacion' => $resultado['conversacion'],
                'mensaje_usuario' => $resultado['mensaje_usuario'],
                'mensaje_personaje' => $resultado['mensaje_personaje']
            ]);

        } catch (JsonException $e) {
            Respuesta::json([
                'success' => false,
                'error' => 'El cuerpo de la petición no contiene un JSON válido.'
            ], 400);

        } catch (InvalidArgumentException $e) {
            Respuesta::json([
                'success' => false,
                'error' => $e->getMessage()
            ], 400);

        } catch (RuntimeException $e) {
            error_log(
                'Error de procesamiento en MensajeController::enviar: '
                . $e->getMessage()
            );

            Respuesta::json([
                'success' => false,
                'error' => $e->getMessage()
            ], 502);

        } catch (Throwable $e) {
            error_log(
                'Error en MensajeController::enviar: '
                . $e->getMessage()
            );

            Respuesta::json([
                'success' => false,
                'error' => 'No se pudo procesar el mensaje.'
            ], 500);
        }
    }

    

}
