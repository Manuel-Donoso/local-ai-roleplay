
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


    /**
     * PUT /api/personajes/{id}
     *
     * Actualiza un personaje existente.
     *
     * @param int $id Identificador del personaje.
     */
    public function actualizar(int $id): void
    {
        try {
            // Leemos el cuerpo de la petición.
            $contenido = file_get_contents('php://input');

            // Decodificamos el JSON recibido.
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

            // Campos que se pueden modificar.
            $camposPermitidos = [
                'nombre',
                'edad',
                'ocupacion',
                'ciudad',
                'descripcion',
                'datos_extra',
                'activo'
            ];

            // Rechazamos campos no permitidos.
            $camposRecibidos = array_keys($datos);
            $camposNoPermitidos = array_diff(
                $camposRecibidos,
                $camposPermitidos
            );

            if (!empty($camposNoPermitidos)) {
                Respuesta::json([
                    'success' => false,
                    'message' => 'Se han enviado campos no modificables',
                    'campos' => array_values($camposNoPermitidos)
                ], 422);
            }

            // Comprobamos que se ha enviado algún campo.
            if (empty($datos)) {
                Respuesta::json([
                    'success' => false,
                    'message' => 'Debes enviar al menos un campo para actualizar'
                ], 422);
            }

            // Validamos el nombre si se ha enviado.
            if (array_key_exists('nombre', $datos)) {

                if (
                    !is_string($datos['nombre']) ||
                    trim($datos['nombre']) === '' ||
                    mb_strlen(trim($datos['nombre'])) > 100
                ) {
                    Respuesta::json([
                        'success' => false,
                        'message' => 'El nombre debe contener entre 1 y 100 caracteres'
                    ], 422);
                }

                $datos['nombre'] = trim($datos['nombre']);
            }

            // Validamos la edad.
            if (array_key_exists('edad', $datos)) {

                if (
                    $datos['edad'] !== null &&
                    (
                        !is_int($datos['edad']) ||
                        $datos['edad'] < 0 ||
                        $datos['edad'] > 32767
                    )
                ) {
                    Respuesta::json([
                        'success' => false,
                        'message' => 'La edad debe ser null o un entero entre 0 y 32767'
                    ], 422);
                }
            }

            // Validamos datos_extra.
            if (
                array_key_exists('datos_extra', $datos) &&
                !is_array($datos['datos_extra'])
            ) {
                Respuesta::json([
                    'success' => false,
                    'message' => 'datos_extra debe ser un objeto o array JSON'
                ], 422);
            }

            // Validamos activo.
            if (
                array_key_exists('activo', $datos) &&
                !is_bool($datos['activo'])
            ) {
                Respuesta::json([
                    'success' => false,
                    'message' => 'activo debe ser un valor booleano'
                ], 422);
            }

            // Validamos los campos de texto opcionales.
            $camposTexto = [
                'ocupacion' => 120,
                'ciudad' => 100,
                'descripcion' => null
            ];

            foreach ($camposTexto as $campo => $longitudMaxima) {

                if (
                    array_key_exists($campo, $datos) &&
                    $datos[$campo] !== null &&
                    !is_string($datos[$campo])
                ) {
                    Respuesta::json([
                        'success' => false,
                        'message' => "{$campo} debe ser texto o null"
                    ], 422);
                }

                if (
                    $longitudMaxima !== null &&
                    isset($datos[$campo]) &&
                    mb_strlen($datos[$campo]) > $longitudMaxima
                ) {
                    Respuesta::json([
                        'success' => false,
                        'message' => "{$campo} supera la longitud permitida"
                    ], 422);
                }
            }

            // Solicitamos la actualización al servicio.
            $personaje = $this->servicio->actualizar($id, $datos);

            // Si no existe, devolvemos 404.
            if ($personaje === null) {
                Respuesta::json([
                    'success' => false,
                    'message' => 'Personaje no encontrado'
                ], 404);
            }

            // Devolvemos el personaje actualizado.
            Respuesta::json([
                'success' => true,
                'message' => 'Personaje actualizado correctamente',
                'datos' => $personaje
            ]);

        } catch (JsonException $error) {

            Respuesta::json([
                'success' => false,
                'message' => 'El cuerpo de la petición contiene JSON no válido'
            ], 400);

        } catch (PDOException $error) {

            error_log(
                'Error al actualizar personaje: ' . $error->getMessage()
            );

            // Nombre duplicado.
            if ($error->getCode() === '23505') {
                Respuesta::json([
                    'success' => false,
                    'message' => 'Ya existe un personaje con ese nombre'
                ], 409);
            }

            Respuesta::json([
                'success' => false,
                'message' => 'Error al actualizar el personaje'
            ], 500);

        } catch (Throwable $error) {

            error_log(
                'Error al actualizar personaje: ' . $error->getMessage()
            );

            Respuesta::json([
                'success' => false,
                'message' => 'Error interno al actualizar el personaje'
            ], 500);
        }
    }

    /**
 * Elimina un personaje por su ID.
 */
public function eliminar(int $id): void
{
    try {
        $personaje = $this->servicio->eliminar($id);

        if ($personaje === null) {
            Respuesta::json([
                'success' => false,
                'message' => 'Personaje no encontrado'
            ], 404);
        }

        Respuesta::json([
            'success' => true,
            'message' => 'Personaje eliminado correctamente',
            'datos' => $personaje
        ]);
    } catch (Throwable $e) {
        error_log($e->getMessage());

        Respuesta::json([
            'success' => false,
            'message' => 'Error al eliminar el personaje'
        ], 500);
    }
}
}
