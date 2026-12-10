
<?php

/**
 * ============================================================
 * MINIPROYECTO 05.2 - CONTROLADOR DE SALUD
 * ============================================================
 *
 * Comprueba el estado de los servicios de la aplicación.
 *
 * Responsabilidades:
 * - Comprobar que la API está operativa.
 * - Comprobar la conexión con PostgreSQL.
 * - Devolver el estado mediante JSON.
 *
 */

class HealthController
{
    /**
     * Comprueba el estado de la API y PostgreSQL.
     */
    public function check(): void
    {
        try {

            // Obtenemos la conexión con PostgreSQL.
            $conexion = Conexion::obtener();

            // Ejecutamos una consulta sencilla para comprobar
            // que PostgreSQL responde correctamente.
            $consulta = $conexion->query(
                'SELECT current_database() AS base_datos,
                        current_user AS usuario,
                        NOW() AS fecha_servidor'
            );

            // Recuperamos la información de PostgreSQL.
            $baseDatos = $consulta->fetch();

            // Devolvemos el resultado satisfactorio.
            Respuesta::json([
                'success' => true,
                'message' => 'API funcionando correctamente',
                'servicios' => [
                    'api' => 'operativa',
                    'postgresql' => 'conectado'
                ],
                'base_datos' => $baseDatos
            ]);

        } catch (Throwable $error) {

            // Si PostgreSQL no responde o falla la consulta,
            // devolvemos un error de servicio.
            Respuesta::json([
                'success' => false,
                'message' => 'Error al comprobar los servicios',
                'servicios' => [
                    'api' => 'operativa',
                    'postgresql' => 'no disponible'
                ]
            ], 503);
        }
    }
}
