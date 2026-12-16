
<?php

/**
 * ============================================================
 * MINIPROYECTO 07 - CONTROLADOR MEMORIA
 * ============================================================
 *
 * Gestiona las peticiones HTTP relacionadas con las memorias.
 *
 * Responsabilidades:
 * - Recuperar las memorias largas de un personaje.
 * - Validar el identificador recibido.
 * - Devolver las memorias en formato JSON.
 *
 */

class MemoriaController
{
    /**
     * Recupera las memorias largas de un personaje.
     *
     * Las memorias largas pertenecen al personaje y son
     * compartidas por todas sus conversaciones.
     *
     * @param int $personajeId Identificador del personaje.
     */
    public function largas(int $personajeId): void
    {
        try {

            // Comprobar que el identificador sea válido.
            if ($personajeId <= 0) {
                Respuesta::json([
                    'success' => false,
                    'error' => 'El identificador del personaje no es válido.'
                ], 400);
            }

            // Crear el modelo de memorias.
            $memoria = new Memoria();

            // Recuperar las memorias largas del personaje.
            $memorias = $memoria->obtenerMemoriasLargas($personajeId);

            // Devolver las memorias recuperadas.
            Respuesta::json([
                'success' => true,
                'personaje_id' => $personajeId,
                'total' => count($memorias),
                'memorias' => $memorias
            ]);

        } catch (Throwable $error) {

            // Registrar el error para facilitar su diagnóstico.
            error_log(
                'Error en MemoriaController::largas: '
                . $error->getMessage()
            );

            // Devolver un error genérico al cliente.
            Respuesta::json([
                'success' => false,
                'error' => 'No se pudieron recuperar las memorias largas.'
            ], 500);
        }
    }
}
