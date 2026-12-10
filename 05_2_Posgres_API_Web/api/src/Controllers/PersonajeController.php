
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


    /**
     * GET /api/personajes/{id}
     *
     * Devuelve un personaje concreto.
     *
     * @param int $id Identificador del personaje.
     */
    public function obtenerPorId(int $id): void
    {
        try {
            // Solicitamos el personaje al servicio.
            $personaje = $this->servicio->obtenerPorId($id);

            // Si no existe, devolvemos un error 404.
            if ($personaje === null) {
                Respuesta::json([
                    'success' => false,
                    'message' => 'Personaje no encontrado'
                ], 404);
            }

            // Devolvemos el personaje encontrado.
            Respuesta::json([
                'success' => true,
                'datos' => $personaje
            ]);

        } catch (Throwable $error) {

            // Registramos el error en los logs.
            error_log(
                'Error al obtener personaje: ' . $error->getMessage()
            );

            // No exponemos detalles internos.
            Respuesta::json([
                'success' => false,
                'message' => 'Error al obtener el personaje'
            ], 500);
        }
    }


    /**
     * POST /api/personajes
     *
     * Crea un nuevo personaje.
     */
    public function crear(): void
    {
        try {
            // Leemos el cuerpo de la petición HTTP.
            $contenido = file_get_contents('php://input');

            // Convertimos el JSON recibido a un array PHP.
            $datos = json_decode(
                $contenido,
                true,
                512,
                JSON_THROW_ON_ERROR
            );

            // Comprobamos que hemos recibido un objeto JSON.
            if (!is_array($datos) || array_is_list($datos)) {
                Respuesta::json([
                    'success' => false,
                    'message' => 'El cuerpo debe ser un objeto JSON'
                ], 400);
            }

            // Comprobamos que el nombre está presente.
            if (
                !isset($datos['nombre']) ||
                !is_string($datos['nombre']) ||
                trim($datos['nombre']) === ''
            ) {
                Respuesta::json([
                    'success' => false,
                    'message' => 'El nombre es obligatorio'
                ], 422);
            }

            // Normalizamos el nombre.
            $datos['nombre'] = trim($datos['nombre']);

            // Comprobamos la longitud del nombre.
            if (mb_strlen($datos['nombre']) > 100) {
                Respuesta::json([
                    'success' => false,
                    'message' => 'El nombre no puede superar los 100 caracteres'
                ], 422);
            }

            // Validamos la edad si se ha proporcionado.
            if (isset($datos['edad'])) {
                if (
                    !is_int($datos['edad']) ||
                    $datos['edad'] < 0 ||
                    $datos['edad'] > 32767
                ) {
                    Respuesta::json([
                        'success' => false,
                        'message' => 'La edad debe ser un entero entre 0 y 32767'
                    ], 422);
                }
            }

            // Validamos datos_extra si se ha proporcionado.
            if (
                isset($datos['datos_extra']) &&
                !is_array($datos['datos_extra'])
            ) {
                Respuesta::json([
                    'success' => false,
                    'message' => 'datos_extra debe ser un objeto o array JSON'
                ], 422);
            }

            // Validamos activo si se ha proporcionado.
            if (
                array_key_exists('activo', $datos) &&
                !is_bool($datos['activo'])
            ) {
                Respuesta::json([
                    'success' => false,
                    'message' => 'activo debe ser un valor booleano'
                ], 422);
            }

            // Creamos el personaje mediante el servicio.
            $personaje = $this->servicio->crear($datos);

            // Devolvemos el registro creado.
            Respuesta::json([
                'success' => true,
                'message' => 'Personaje creado correctamente',
                'datos' => $personaje
            ], 201);

        } catch (JsonException $error) {

            // El contenido recibido no es JSON válido.
            Respuesta::json([
                'success' => false,
                'message' => 'El cuerpo de la petición contiene JSON no válido'
            ], 400);

        } catch (PDOException $error) {

            // Registramos el error para diagnóstico.
            error_log(
                'Error al crear personaje: ' . $error->getMessage()
            );

            // PostgreSQL: violación de restricción UNIQUE.
            if ($error->getCode() === '23505') {
                Respuesta::json([
                    'success' => false,
                    'message' => 'Ya existe un personaje con ese nombre'
                ], 409);
            }

            // No exponemos detalles internos.
            Respuesta::json([
                'success' => false,
                'message' => 'Error al crear el personaje'
            ], 500);

        } catch (Throwable $error) {

            error_log(
                'Error al crear personaje: ' . $error->getMessage()
            );

            Respuesta::json([
                'success' => false,
                'message' => 'Error interno al crear el personaje'
            ], 500);
        }
    }

}
