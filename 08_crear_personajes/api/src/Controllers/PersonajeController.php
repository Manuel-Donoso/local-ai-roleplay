<?php

/**
 * ============================================================
 * MINIPROYECTO 08 - CONTROLADOR PERSONAJE
 * ============================================================
 *
 * Gestiona las peticiones HTTP relacionadas con los personajes.
 *
 */

class PersonajeController
{
    /**
     * Obtiene un personaje mediante su identificador.
     *
     * @param int $id Identificador del personaje.
     */
    public function obtenerPorId(int $id): void
    {
        try {
            // Comprobamos que el identificador sea válido.
            if ($id <= 0) {
                Respuesta::json([
                    'success' => false,
                    'error' => 'El identificador del personaje no es válido.'
                ], 400);
            }

            // Creamos el servicio.
            $personajes = new PersonajeService();

            // Consultamos el personaje.
            $resultado = $personajes->obtenerPorId($id);

            // Comprobamos si existe.
            if ($resultado === null) {
                Respuesta::json([
                    'success' => false,
                    'error' => 'El personaje solicitado no existe.'
                ], 404);
            }

            // Devolvemos los datos completos.
            Respuesta::json([
                'success' => true,
                'personaje' => $resultado
            ]);

        } catch (Throwable $error) {

            // Error durante la consulta.
            Respuesta::json([
                'success' => false,
                'error' => $error->getMessage()
            ], 503);
        }
    }
}
