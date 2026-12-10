
<?php
/**
 * ============================================================
 * MINIPROYECTO 05.2 - CONTROLADOR PERSONAJE
 * ============================================================
 *
 * Responsabilidades:
 * - Atender las peticiones HTTP relacionadas con personajes.
 * - Solicitar los datos al servicio PersonajeService.
 * - Devolver las respuestas JSON correspondientes.
 *
 */

class PersonajeController
{
    // Servicio encargado de la lógica de negocio.
    private PersonajeService $servicio;

    /**
     * Constructor del controlador.
     */
    public function __construct()
    {
        $this->servicio = new PersonajeService();
    }

    /**
     * GET /api/personajes
     *
     * Devuelve todos los personajes.
     */
    public function obtenerTodos(): void
    {
        try {
            // Solicitamos los personajes al servicio.
            $personajes = $this->servicio->obtenerTodos();

            // Devolvemos los resultados.
            Respuesta::json([
                'success' => true,
                'total' => count($personajes),
                'datos' => $personajes
            ]);

        } catch (Throwable $error) {

            // Registramos el error en los logs del servidor.
            error_log(
                'Error al obtener personajes: ' . $error->getMessage()
            );

            // No exponemos detalles internos al cliente.
            Respuesta::json([
                'success' => false,
                'message' => 'Error al obtener los personajes'
            ], 500);
        }
    }
}
