<?php

/**
 * Controlador Mensaje
 *
 * Gestiona las peticiones HTTP relacionadas con las
 * búsquedas y estadísticas de emociones de los mensajes.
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
     * Busca mensajes por una emoción concreta.
     *
     * Ejemplo:
     * GET /api/mensajes/buscar?emocion=alegría
     */
    public function buscarPorEmocion(): void
    {
        try {
            $emocion = trim($_GET['emocion'] ?? '');

            if ($emocion === '') {
                Respuesta::json([
                    'success' => false,
                    'message' => 'Debes indicar una emoción'
                ], 400);
            }

            $mensajes = $this->servicio->buscarPorEmocion($emocion);

            Respuesta::json([
                'success' => true,
                'emocion' => $emocion,
                'total' => count($mensajes),
                'datos' => $mensajes
            ]);

        } catch (Throwable $e) {
            error_log($e->getMessage());

            Respuesta::json([
                'success' => false,
                'message' => 'Error al buscar mensajes'
            ], 500);
        }
    }

    /**
     * Obtiene todas las emociones sin repetir.
     *
     * Ejemplo:
     * GET /api/mensajes/emociones
     */
    public function obtenerEmociones(): void
    {
        try {
            $emociones = $this->servicio->obtenerEmociones();

            Respuesta::json([
                'success' => true,
                'total' => count($emociones),
                'datos' => $emociones
            ]);

        } catch (Throwable $e) {
            error_log($e->getMessage());

            Respuesta::json([
                'success' => false,
                'message' => 'Error al obtener las emociones'
            ], 500);
        }
    }

    /**
     * Obtiene el número de mensajes por emoción.
     *
     * Ejemplo:
     * GET /api/mensajes/emociones/estadisticas
     */
    public function obtenerEstadisticasEmociones(): void
    {
        try {
            $estadisticas = $this->servicio->obtenerEstadisticasEmociones();

            Respuesta::json([
                'success' => true,
                'total_emociones' => count($estadisticas),
                'datos' => $estadisticas
            ]);

        } catch (Throwable $e) {
            error_log($e->getMessage());

            Respuesta::json([
                'success' => false,
                'message' => 'Error al obtener las estadísticas'
            ], 500);
        }
    }
}
