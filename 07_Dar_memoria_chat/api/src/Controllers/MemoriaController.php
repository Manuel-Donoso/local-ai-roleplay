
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

    /**
     * Crea una memoria larga manual para un personaje.
     *
     * Recibe un JSON con:
     * - categoria
     * - contenido
     * - importancia (opcional, por defecto 5)
     */
    public function crear(int $personajeId): void
    {
        try {

            if ($personajeId <= 0) {
                Respuesta::json([
                    'success' => false,
                    'error' => 'El identificador del personaje no es válido.'
                ], 400);
            }

            // Leer el cuerpo JSON.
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

            $categoria = $datos['categoria'] ?? null;
            $contenido = $datos['contenido'] ?? null;

            $importancia = filter_var(
                $datos['importancia'] ?? 5,
                FILTER_VALIDATE_INT
            );

            if (!is_string($categoria) || !is_string($contenido)) {
                Respuesta::json([
                    'success' => false,
                    'error' => 'La categoría o el contenido no son válidos.'
                ], 400);
            }

            if (
                $importancia === false ||
                $importancia < 1 ||
                $importancia > 10
            ) {
                Respuesta::json([
                    'success' => false,
                    'error' => 'La importancia debe estar entre 1 y 10.'
                ], 400);
            }

            // Reutilizar el método de inserción del modelo.
            $memoria = new Memoria();

            $resultado = $memoria->guardarMemoriaLarga(
                $personajeId,
                $contenido,
                $categoria,
                $importancia
            );

            Respuesta::json([
                'success' => true,
                'mensaje' => 'Memoria creada correctamente.',
                'memoria' => $resultado
            ], 201);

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

        } catch (Throwable $e) {

            error_log(
                'Error en MemoriaController::crear: '
                . $e->getMessage()
            );

            Respuesta::json([
                'success' => false,
                'error' => 'No se pudo crear la memoria.'
            ], 500);
        }
    }


    /**
     * Actualiza una memoria larga existente.
     *
     * Recibe un JSON con:
     * - categoria
     * - contenido
     * - importancia
     */
    public function actualizar(
        int $personajeId,
        int $memoriaId
    ): void {

        try {

            if ($personajeId <= 0 || $memoriaId <= 0) {
                Respuesta::json([
                    'success' => false,
                    'error' => 'Los identificadores no son válidos.'
                ], 400);
            }

            // Leer el cuerpo JSON.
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

            $categoria = $datos['categoria'] ?? null;
            $contenido = $datos['contenido'] ?? null;

            $importancia = filter_var(
                $datos['importancia'] ?? null,
                FILTER_VALIDATE_INT
            );

            if (!is_string($categoria) || !is_string($contenido)) {
                Respuesta::json([
                    'success' => false,
                    'error' => 'La categoría o el contenido no son válidos.'
                ], 400);
            }

            if (
                $importancia === false ||
                $importancia === null ||
                $importancia < 1 ||
                $importancia > 10
            ) {
                Respuesta::json([
                    'success' => false,
                    'error' => 'La importancia debe estar entre 1 y 10.'
                ], 400);
            }

            // Actualizar únicamente una memoria del personaje.
            $memoria = new Memoria();

            $resultado = $memoria->actualizarMemoriaLarga(
                $personajeId,
                $memoriaId,
                $contenido,
                $categoria,
                $importancia
            );

            if ($resultado === null) {
                Respuesta::json([
                    'success' => false,
                    'error' => 'La memoria no existe o no pertenece a este personaje.'
                ], 404);
            }

            Respuesta::json([
                'success' => true,
                'mensaje' => 'Memoria actualizada correctamente.',
                'memoria' => $resultado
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

        } catch (Throwable $e) {

            error_log(
                'Error en MemoriaController::actualizar: '
                . $e->getMessage()
            );

            Respuesta::json([
                'success' => false,
                'error' => 'No se pudo actualizar la memoria.'
            ], 500);
        }
    }


    /**
     * Elimina una memoria larga de un personaje.
     *
     * DELETE /api/memorias/largas/{personajeId}/{memoriaId}
     */
    public function eliminar(
        int $personajeId,
        int $memoriaId
    ): void {

        try {

            if ($personajeId <= 0 || $memoriaId <= 0) {
                Respuesta::json([
                    'success' => false,
                    'error' => 'Los identificadores no son válidos.'
                ], 400);
            }

            $memoria = new Memoria();

            $eliminada = $memoria->eliminarMemoriaLarga(
                $personajeId,
                $memoriaId
            );

            if (!$eliminada) {
                Respuesta::json([
                    'success' => false,
                    'error' => 'La memoria no existe o no pertenece a este personaje.'
                ], 404);
            }

            Respuesta::json([
                'success' => true,
                'mensaje' => 'Memoria eliminada correctamente.'
            ]);

        } catch (InvalidArgumentException $e) {

            Respuesta::json([
                'success' => false,
                'error' => $e->getMessage()
            ], 400);

        } catch (Throwable $e) {

            error_log(
                'Error en MemoriaController::eliminar: '
                . $e->getMessage()
            );

            Respuesta::json([
                'success' => false,
                'error' => 'No se pudo eliminar la memoria.'
            ], 500);
        }
    }

}
