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
    private PersonajeService $personajeService;
    private PersonajeImagenService $personajeImagenService;
    private SubidaImagenService $subidaImagenService;

    /**
     * Recibe los servicios necesarios para gestionar los personajes.
     */
    public function __construct(
        PersonajeService $personajeService,
        PersonajeImagenService $personajeImagenService,
        SubidaImagenService $subidaImagenService
    ) {
        $this->personajeService = $personajeService;
        $this->personajeImagenService = $personajeImagenService;
        $this->subidaImagenService = $subidaImagenService;
    }


    /**
     * Crea un personaje nuevo a partir de los datos recibidos
     * mediante una petición HTTP POST con contenido JSON.
     *
     * @return void
     */
    public function crear(): void
    {
        try {
            // Leer el contenido JSON enviado por el cliente.
            $contenido = file_get_contents('php://input');

            // Decodificar el JSON y convertirlo en un array asociativo.
            $datos = json_decode(
                $contenido,
                true,
                512,
                JSON_THROW_ON_ERROR
            );

            // Comprobar que los datos recibidos sean un objeto JSON.
            if (!is_array($datos) || array_is_list($datos)) {
                Respuesta::json([
                    'success' => false,
                    'error' => 'Los datos enviados no tienen un formato válido.'
                ], 400);
            }

            // Comprobar que el nombre exista y sea una cadena de texto.
            if (
                !isset($datos['nombre']) ||
                !is_string($datos['nombre']) ||
                trim($datos['nombre']) === ''
            ) {
                Respuesta::json([
                    'success' => false,
                    'error' => 'El nombre del personaje es obligatorio.'
                ], 400);
            }

            // Campos opcionales que deben contener texto o null.
            $camposOpcionales = [
                'descripcion',
                'personalidad',
                'apariencia',
                'historia',
                'forma_hablar',
                'comportamiento',
                'system_prompt'
            ];

            // Validar el tipo de dato de los campos opcionales.
            foreach ($camposOpcionales as $campo) {

                if (
                    isset($datos[$campo]) &&
                    !is_string($datos[$campo])
                ) {
                    Respuesta::json([
                        'success' => false,
                        'error' => "El campo {$campo} debe contener texto."
                    ], 400);
                }

                // Normalizar los campos que no se hayan enviado.
                if (!array_key_exists($campo, $datos)) {
                    $datos[$campo] = null;
                }
            }

            // Crear el personaje mediante el servicio correspondiente.
            $resultado = $this->personajeService->crear($datos);

            // Devolver el identificador del personaje creado.
            Respuesta::json([
                'success' => true,
                'mensaje' => 'El personaje se ha creado correctamente.',
                'personaje_id' => $resultado['id']
            ], 201);
        } catch (JsonException $error) {

            // El contenido recibido no es un JSON válido.
            Respuesta::json([
                'success' => false,
                'error' => 'El contenido JSON enviado no es válido.'
            ], 400);
        } catch (InvalidArgumentException $error) {

            // Error de validación de los datos del personaje.
            Respuesta::json([
                'success' => false,
                'error' => $error->getMessage()
            ], 400);
        } catch (Throwable $error) {

            // Registrar el error real para facilitar su diagnóstico.
            error_log(
                'Error al crear el personaje: ' . $error->getMessage()
            );

            // No mostrar detalles internos al cliente.
            Respuesta::json([
                'success' => false,
                'error' => 'No se pudo crear el personaje.'
            ], 500);
        }
    }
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


            // Consultamos el personaje.
            $resultado = $this->personajeService->obtenerPorId($id);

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

    /**
     * Obtiene la galería completa de imágenes de un personaje.
     *
     * @param int $id Identificador del personaje.
     */
    public function obtenerGaleria(int $id): void
    {
        try {
            // Comprobamos que el identificador sea válido.
            if ($id <= 0) {
                Respuesta::json([
                    'success' => false,
                    'error' => 'El identificador del personaje no es válido.'
                ], 400);
            }

            // Comprobamos que el personaje exista.
            $personaje = $this->personajeService->obtenerPorId($id);

            if ($personaje === null) {
                Respuesta::json([
                    'success' => false,
                    'error' => 'El personaje solicitado no existe.'
                ], 404);
            }

            // Recuperamos todas las imágenes de su galería.
            $imagenes = $this->personajeImagenService->obtenerGaleria($id);

            // Devolvemos la galería.
            Respuesta::json([
                'success' => true,
                'personaje_id' => $id,
                'imagenes' => $imagenes
            ]);
        } catch (Throwable $error) {

            // Error durante la consulta.
            Respuesta::json([
                'success' => false,
                'error' => $error->getMessage()
            ], 503);
        }
    }

    /**
     * Marca una imagen de la galería como principal.
     *
     * @param int $id Identificador del personaje.
     * @param int $imagenId Identificador de la imagen.
     */
    public function marcarImagenComoPrincipal(
        int $id,
        int $imagenId
    ): void {
        try {

            // Comprobamos que el identificador del personaje sea válido.
            if ($id <= 0) {
                Respuesta::json([
                    'success' => false,
                    'error' => 'El identificador del personaje no es válido.'
                ], 400);
            }

            // Comprobamos que el identificador de la imagen sea válido.
            if ($imagenId <= 0) {
                Respuesta::json([
                    'success' => false,
                    'error' => 'El identificador de la imagen no es válido.'
                ], 400);
            }

            // Comprobamos que el personaje exista.
            $personaje = $this->personajeService->obtenerPorId($id);

            if ($personaje === null) {
                Respuesta::json([
                    'success' => false,
                    'error' => 'El personaje solicitado no existe.'
                ], 404);
            }

            // Marcamos la imagen seleccionada como principal.
            $this->personajeImagenService->marcarComoPrincipal(
                $id,
                $imagenId
            );

            // Devolvemos la confirmación de la operación.
            Respuesta::json([
                'success' => true,
                'mensaje' => 'La imagen principal se ha actualizado correctamente.',
                'personaje_id' => $id,
                'imagen_id' => $imagenId
            ]);
        } catch (InvalidArgumentException $error) {

            // Error de validación o recurso inexistente.
            Respuesta::json([
                'success' => false,
                'error' => $error->getMessage()
            ], 400);
        } catch (Throwable $error) {

            // Error inesperado durante la operación.
            Respuesta::json([
                'success' => false,
                'error' => $error->getMessage()
            ], 503);
        }
    }

    /**
     * Marca una imagen de la galería como referencia.
     *
     * @param int $id Identificador del personaje.
     * @param int $imagenId Identificador de la imagen.
     */
    public function marcarImagenComoReferencia(
        int $id,
        int $imagenId
    ): void {
        try {

            // Comprobamos que el identificador del personaje sea válido.
            if ($id <= 0) {
                Respuesta::json([
                    'success' => false,
                    'error' => 'El identificador del personaje no es válido.'
                ], 400);
            }

            // Comprobamos que el identificador de la imagen sea válido.
            if ($imagenId <= 0) {
                Respuesta::json([
                    'success' => false,
                    'error' => 'El identificador de la imagen no es válido.'
                ], 400);
            }

            // Comprobamos que el personaje exista.
            $personaje = $this->personajeService->obtenerPorId($id);

            if ($personaje === null) {
                Respuesta::json([
                    'success' => false,
                    'error' => 'El personaje solicitado no existe.'
                ], 404);
            }

            // Marcamos la imagen seleccionada como referencia.
            $this->personajeImagenService->marcarComoReferencia(
                $id,
                $imagenId
            );

            // Devolvemos la confirmación de la operación.
            Respuesta::json([
                'success' => true,
                'mensaje' => 'La imagen de referencia se ha actualizado correctamente.',
                'personaje_id' => $id,
                'imagen_id' => $imagenId
            ]);
        } catch (InvalidArgumentException $error) {

            // Error de validación o recurso inexistente.
            Respuesta::json([
                'success' => false,
                'error' => $error->getMessage()
            ], 400);
        } catch (Throwable $error) {

            // Error inesperado durante la operación.
            Respuesta::json([
                'success' => false,
                'error' => $error->getMessage()
            ], 503);
        }
    }

    /**
     * Desactiva una imagen de la galería de un personaje.
     *
     * @param int $id Identificador del personaje.
     * @param int $imagenId Identificador de la imagen.
     */
    public function desactivarImagen(
        int $id,
        int $imagenId
    ): void {

        // Comprueba que el identificador del personaje sea válido.
        if ($id <= 0) {
            Respuesta::json([
                'success' => false,
                'error' => 'El identificador del personaje no es válido.'
            ], 400);
        }

        // Comprueba que el identificador de la imagen sea válido.
        if ($imagenId <= 0) {
            Respuesta::json([
                'success' => false,
                'error' => 'El identificador de la imagen no es válido.'
            ], 400);
        }

        try {

            // Comprueba que el personaje exista.
            $personaje = $this->personajeService->obtenerPorId($id);

            if ($personaje === null) {
                Respuesta::json([
                    'success' => false,
                    'error' => 'El personaje no existe.'
                ], 404);
            }

            // Desactiva la imagen mediante el servicio de galería.
            $this->personajeImagenService->desactivarImagen(
                $id,
                $imagenId
            );

            // Devuelve la confirmación de la operación.
            Respuesta::json([
                'success' => true,
                'mensaje' => 'La imagen se ha desactivado correctamente.',
                'personaje_id' => $id,
                'imagen_id' => $imagenId
            ]);
        } catch (InvalidArgumentException $e) {

            // Devuelve los errores de validación.
            Respuesta::json([
                'success' => false,
                'error' => $e->getMessage()
            ], 400);
        } catch (Throwable $e) {

            // Devuelve los errores inesperados del servidor.
            Respuesta::json([
                'success' => false,
                'error' => 'No se pudo desactivar la imagen.'
            ], 503);
        }
    }

    /**
     * Reactiva una imagen de la galería de un personaje.
     *
     * @param int $id Identificador del personaje.
     * @param int $imagenId Identificador de la imagen.
     */
    public function reactivarImagen(
        int $id,
        int $imagenId
    ): void {

        // Comprueba que el identificador del personaje sea válido.
        if ($id <= 0) {
            Respuesta::json([
                'success' => false,
                'error' => 'El identificador del personaje no es válido.'
            ], 400);
        }

        // Comprueba que el identificador de la imagen sea válido.
        if ($imagenId <= 0) {
            Respuesta::json([
                'success' => false,
                'error' => 'El identificador de la imagen no es válido.'
            ], 400);
        }

        try {

            // Comprueba que el personaje exista.
            $personaje = $this->personajeService->obtenerPorId($id);

            if ($personaje === null) {
                Respuesta::json([
                    'success' => false,
                    'error' => 'El personaje no existe.'
                ], 404);
            }

            // Reactiva la imagen mediante el servicio de galería.
            $this->personajeImagenService->reactivarImagen(
                $id,
                $imagenId
            );

            // Devuelve la confirmación de la operación.
            Respuesta::json([
                'success' => true,
                'mensaje' => 'La imagen se ha reactivado correctamente.',
                'personaje_id' => $id,
                'imagen_id' => $imagenId
            ]);
        } catch (InvalidArgumentException $e) {

            // Devuelve los errores de validación.
            Respuesta::json([
                'success' => false,
                'error' => $e->getMessage()
            ], 400);
        } catch (Throwable $e) {

            // Devuelve los errores inesperados del servidor.
            Respuesta::json([
                'success' => false,
                'error' => 'No se pudo reactivar la imagen.'
            ], 503);
        }
    }

    /**
     * Elimina definitivamente una imagen de la galería.
     *
     * @param int $id Identificador del personaje.
     * @param int $imagenId Identificador de la imagen.
     */
    public function eliminarImagen(
        int $id,
        int $imagenId
    ): void {

        // Comprueba que el identificador del personaje sea válido.
        if ($id <= 0) {
            Respuesta::json([
                'success' => false,
                'error' => 'El identificador del personaje no es válido.'
            ], 400);
        }

        // Comprueba que el identificador de la imagen sea válido.
        if ($imagenId <= 0) {
            Respuesta::json([
                'success' => false,
                'error' => 'El identificador de la imagen no es válido.'
            ], 400);
        }

        try {

            // Comprueba que el personaje exista.
            $personaje = $this->personajeService->obtenerPorId($id);

            if ($personaje === null) {
                Respuesta::json([
                    'success' => false,
                    'error' => 'El personaje no existe.'
                ], 404);
            }

            // Elimina el registro y el archivo físico.
            $this->personajeImagenService->eliminarImagen(
                $id,
                $imagenId
            );

            // Devuelve la confirmación de la operación.
            Respuesta::json([
                'success' => true,
                'mensaje' => 'La imagen se ha eliminado correctamente.',
                'personaje_id' => $id,
                'imagen_id' => $imagenId
            ]);
        } catch (InvalidArgumentException $e) {

            // Devuelve los errores de validación.
            Respuesta::json([
                'success' => false,
                'error' => $e->getMessage()
            ], 400);
        } catch (Throwable $e) {

            // Puede haber fallado la operación antes o después
            // de confirmar la eliminación en PostgreSQL.
            Respuesta::json([
                'success' => false,
                'error' => 'No se pudo completar la eliminación de la imagen.',
                'detalle' => $e->getMessage()
            ], 503);
        }
    }

    /**
     * Sube una imagen y la incorpora a la galería del personaje.
     *
     * La petición debe utilizar multipart/form-data.
     *
     * @param int $id Identificador del personaje.
     */
    public function subirImagen(int $id): void
    {
        try {
            // Comprobamos que el identificador sea válido.
            if ($id <= 0) {
                Respuesta::json([
                    'success' => false,
                    'error' => 'El identificador del personaje no es válido.'
                ], 400);
            }

            // Comprobamos que el personaje exista.
            $personaje = $this->personajeService->obtenerPorId($id);

            if ($personaje === null) {
                Respuesta::json([
                    'success' => false,
                    'error' => 'El personaje solicitado no existe.'
                ], 404);
            }

            // Comprobamos que se haya enviado el archivo.
            if (!isset($_FILES['imagen'])) {
                Respuesta::json([
                    'success' => false,
                    'error' => 'No se ha recibido ningún archivo en el campo imagen.'
                ], 400);
            }

            $archivo = $_FILES['imagen'];

            // Comprobamos que la estructura del archivo sea válida.
            if (
                !isset($archivo['error'], $archivo['tmp_name']) ||
                !is_string($archivo['tmp_name'])
            ) {
                Respuesta::json([
                    'success' => false,
                    'error' => 'La información del archivo recibido no es válida.'
                ], 400);
            }

            // Comprobamos el resultado de la subida HTTP.
            if ($archivo['error'] !== UPLOAD_ERR_OK) {

                $codigo = $archivo['error'];

                $mensaje = match ($codigo) {
                    UPLOAD_ERR_INI_SIZE,
                    UPLOAD_ERR_FORM_SIZE =>
                    'La imagen supera el tamaño máximo permitido.',

                    UPLOAD_ERR_PARTIAL =>
                    'La imagen se ha recibido parcialmente.',

                    UPLOAD_ERR_NO_FILE =>
                    'No se ha seleccionado ninguna imagen.',

                    default =>
                    'Se ha producido un error al recibir la imagen.'
                };

                $estado = match ($codigo) {
                    UPLOAD_ERR_INI_SIZE,
                    UPLOAD_ERR_FORM_SIZE => 413,

                    UPLOAD_ERR_NO_FILE,
                    UPLOAD_ERR_PARTIAL => 400,

                    default => 500
                };

                Respuesta::json([
                    'success' => false,
                    'error' => $mensaje
                ], $estado);
            }

            // Comprobamos que PHP reconoce el archivo como una subida HTTP.
            if (!is_uploaded_file($archivo['tmp_name'])) {
                Respuesta::json([
                    'success' => false,
                    'error' => 'El archivo recibido no es una subida válida.'
                ], 400);
            }

            // Recuperamos los indicadores opcionales.
            $esPrincipal = filter_var(
                $_POST['es_principal'] ?? 'false',
                FILTER_VALIDATE_BOOLEAN,
                FILTER_NULL_ON_FAILURE
            );

            $esReferencia = filter_var(
                $_POST['es_referencia'] ?? 'false',
                FILTER_VALIDATE_BOOLEAN,
                FILTER_NULL_ON_FAILURE
            );

            // Comprobamos que los indicadores sean válidos.
            if ($esPrincipal === null || $esReferencia === null) {
                Respuesta::json([
                    'success' => false,
                    'error' => 'Los indicadores de imagen principal o referencia no son válidos.'
                ], 400);
            }

            // Recuperamos la descripción opcional.
            $descripcion = isset($_POST['descripcion'])
                ? trim($_POST['descripcion'])
                : null;

            // Coordinamos el almacenamiento y el registro de la imagen.
            $imagenId = $this->subidaImagenService->subirImagen(
                $id,
                $archivo['tmp_name'],
                $descripcion,
                null,
                null,
                $esPrincipal,
                $esReferencia
            );

            // Devolvemos el identificador de la imagen creada.
            Respuesta::json([
                'success' => true,
                'message' => 'La imagen se ha añadido correctamente a la galería.',
                'personaje_id' => $id,
                'imagen_id' => $imagenId
            ], 201);
        } catch (InvalidArgumentException $error) {

            // Error de validación.
            Respuesta::json([
                'success' => false,
                'error' => $error->getMessage()
            ], 400);
        } catch (Throwable $error) {

            // Error durante el almacenamiento o el registro.
            Respuesta::json([
                'success' => false,
                'error' => $error->getMessage()
            ], 503);
        }
    }

    /**
     * Obtiene la imagen principal de un personaje.
     *
     * @param int $id Identificador del personaje.
     */
    public function obtenerImagenPrincipal(int $id): void
    {
        try {
            // Comprobamos que el identificador sea válido.
            if ($id <= 0) {
                Respuesta::json([
                    'success' => false,
                    'error' => 'El identificador del personaje no es válido.'
                ], 400);
            }

            // Comprobamos que el personaje exista.
            $personaje = $this->personajeService->obtenerPorId($id);

            if ($personaje === null) {
                Respuesta::json([
                    'success' => false,
                    'error' => 'El personaje solicitado no existe.'
                ], 404);
            }

            // Recuperamos la imagen principal.
            $imagen = $this->personajeImagenService->obtenerImagenPrincipal($id);

            // Devolvemos el resultado.
            Respuesta::json([
                'success' => true,
                'personaje_id' => $id,
                'imagen_principal' => $imagen
            ]);
        } catch (Throwable $error) {

            // Error durante la consulta.
            Respuesta::json([
                'success' => false,
                'error' => $error->getMessage()
            ], 503);
        }
    }

    /**
     * Obtiene la imagen de referencia de un personaje.
     *
     * @param int $id Identificador del personaje.
     */
    public function obtenerImagenReferencia(int $id): void
    {
        try {
            // Comprobamos que el identificador sea válido.
            if ($id <= 0) {
                Respuesta::json([
                    'success' => false,
                    'error' => 'El identificador del personaje no es válido.'
                ], 400);
            }

            // Comprobamos que el personaje exista.
            $personaje = $this->personajeService->obtenerPorId($id);

            if ($personaje === null) {
                Respuesta::json([
                    'success' => false,
                    'error' => 'El personaje solicitado no existe.'
                ], 404);
            }

            // Recuperamos la imagen de referencia.
            $imagen = $this->personajeImagenService->obtenerImagenReferencia($id);

            // Devolvemos el resultado.
            Respuesta::json([
                'success' => true,
                'personaje_id' => $id,
                'imagen_referencia' => $imagen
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
