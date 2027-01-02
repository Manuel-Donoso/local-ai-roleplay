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
    private CrearPersonajeService $crearPersonajeService;

    /**
     * Recibe los servicios necesarios para gestionar los personajes.
     */
    public function __construct(
        PersonajeService $personajeService,
        PersonajeImagenService $personajeImagenService,
        SubidaImagenService $subidaImagenService,
        CrearPersonajeService $crearPersonajeService
    ) {
        $this->personajeService = $personajeService;
        $this->personajeImagenService = $personajeImagenService;
        $this->subidaImagenService = $subidaImagenService;
        $this->crearPersonajeService = $crearPersonajeService;
    }


    /**
     * Crea un personaje nuevo y almacena su galería inicial.
     *
     * Recibe una petición multipart/form-data con:
     * - datos: JSON con la información del personaje.
     * - imagenes[]: archivos de la galería.
     * - metadatos_imagenes: JSON con el origen y nombre original.
     * - principal: índice de la imagen principal.
     * - referencia: índice de la imagen de ficha.
     *
     * @return void
     */
    public function crear(): void
    {
        try {
            // Comprobar que se hayan recibido los datos del personaje.
            if (
                !isset($_POST['datos'])
                || !is_string($_POST['datos'])
            ) {
                throw new InvalidArgumentException(
                    'No se han recibido los datos del personaje.'
                );
            }

            // Decodificar los datos JSON del personaje.
            $datos = json_decode(
                $_POST['datos'],
                true,
                512,
                JSON_THROW_ON_ERROR
            );

            // Comprobar que los datos recibidos sean un objeto JSON.
            if (!is_array($datos) || array_is_list($datos)) {
                throw new InvalidArgumentException(
                    'Los datos del personaje no tienen un formato válido.'
                );
            }

            // Comprobar que el nombre sea válido.
            if (
                !isset($datos['nombre'])
                || !is_string($datos['nombre'])
                || trim($datos['nombre']) === ''
            ) {
                throw new InvalidArgumentException(
                    'El nombre del personaje es obligatorio.'
                );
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

            // Validar los campos opcionales.
            foreach ($camposOpcionales as $campo) {

                if (
                    isset($datos[$campo])
                    && !is_string($datos[$campo])
                ) {
                    throw new InvalidArgumentException(
                        "El campo {$campo} debe contener texto."
                    );
                }

                // Normalizar los campos que no se hayan enviado.
                if (!array_key_exists($campo, $datos)) {
                    $datos[$campo] = null;
                }
            }
            // Decodificar las memorias iniciales del personaje.
            $memorias = json_decode(
                $_POST['memorias'] ?? '[]',
                true,
                512,
                JSON_THROW_ON_ERROR
            );

            // Comprobar que las memorias sean una lista.
            if (!is_array($memorias) || !array_is_list($memorias)) {
                throw new InvalidArgumentException(
                    'Las memorias recibidas no tienen un formato válido.'
                );
            }
            // Decodificar los metadatos de las imágenes.
            $metadatos = json_decode(
                $_POST['metadatos_imagenes'] ?? '[]',
                true,
                512,
                JSON_THROW_ON_ERROR
            );

            // Comprobar que los metadatos sean una lista.
            if (!is_array($metadatos) || !array_is_list($metadatos)) {
                throw new InvalidArgumentException(
                    'Los metadatos de las imágenes no son válidos.'
                );
            }

            // Inicializar la lista de imágenes que recibirá el servicio.
            $imagenes = [];

            // Comprobar si se han recibido archivos.
            if (isset($_FILES['imagenes'])) {

                $archivos = $_FILES['imagenes'];

                // Comprobar la estructura del envío de archivos.
                foreach (['name', 'tmp_name', 'error'] as $campo) {
                    if (
                        !isset($archivos[$campo])
                        || !is_array($archivos[$campo])
                    ) {
                        throw new InvalidArgumentException(
                            'La estructura de los archivos recibidos no es válida.'
                        );
                    }
                }

                // Comprobar que todos los arrays tienen la misma longitud.
                $totalImagenes = count($archivos['name']);

                if (
                    count($archivos['tmp_name']) !== $totalImagenes
                    || count($archivos['error']) !== $totalImagenes
                    || count($metadatos) !== $totalImagenes
                ) {
                    throw new InvalidArgumentException(
                        'Los archivos y sus metadatos no coinciden.'
                    );
                }

                // Procesar cada imagen recibida.
                foreach ($archivos['name'] as $indice => $nombreOriginal) {

                    // Comprobar el resultado de la subida.
                    if ($archivos['error'][$indice] !== UPLOAD_ERR_OK) {
                        throw new InvalidArgumentException(
                            'No se ha podido recibir una de las imágenes.'
                        );
                    }

                    // Obtener la ruta temporal creada por PHP.
                    $rutaTemporal = $archivos['tmp_name'][$indice];

                    // Comprobar que sea un archivo subido mediante HTTP.
                    if (
                        !is_string($rutaTemporal)
                        || !is_uploaded_file($rutaTemporal)
                    ) {
                        throw new InvalidArgumentException(
                            'Uno de los archivos recibidos no es válido.'
                        );
                    }

                    // Obtener los metadatos correspondientes a la imagen.
                    $meta = $metadatos[$indice];

                    if (!is_array($meta)) {
                        throw new InvalidArgumentException(
                            'Los metadatos de una imagen no son válidos.'
                        );
                    }

                    // Obtener el origen indicado por el frontend.
                    $origenFrontend = $meta['source'] ?? null;

                    // Traducir el origen al formato del backend.
                    if ($origenFrontend === 'upload') {
                        $origen = 'subida';
                    } elseif (
                        $origenFrontend === 'generated'
                        || $origenFrontend === 'retouched'
                    ) {
                        $origen = 'comfyui';
                    } else {
                        throw new InvalidArgumentException(
                            'El origen de una imagen no es válido.'
                        );
                    }

                    // Validar el nombre original del archivo.
                    $nombre = $meta['nombre_original'] ?? null;

                    if ($nombre !== null && !is_string($nombre)) {
                        throw new InvalidArgumentException(
                            'El nombre original de una imagen no es válido.'
                        );
                    }

                    // Preparar los metadatos que se guardarán en PostgreSQL.
                    $datosMetadatos = [
                        'source' => $origenFrontend,
                        'nombre_original' => $nombre
                    ];

                    // Añadir la imagen a la lista del servicio coordinador.
                    $imagenes[] = [
                        'ruta_temporal' => $rutaTemporal,
                        'origen' => $origen,
                        'metadatos' => $datosMetadatos
                    ];
                }
            } elseif (!empty($metadatos)) {

                // No puede haber metadatos si no se han enviado imágenes.
                throw new InvalidArgumentException(
                    'Se han recibido metadatos sin archivos de imagen.'
                );
            }

            // Obtener el índice de la imagen principal.
            $indicePrincipal = $this->obtenerIndiceImagen(
                $_POST['principal'] ?? ''
            );

            // Obtener el índice de la imagen de referencia.
            $indiceReferencia = $this->obtenerIndiceImagen(
                $_POST['referencia'] ?? ''
            );

            // Comprobar que los índices correspondan a imágenes recibidas.
            foreach ([$indicePrincipal, $indiceReferencia] as $indice) {
                if (
                    $indice !== null
                    && ($indice < 0 || $indice >= count($imagenes))
                ) {
                    throw new InvalidArgumentException(
                        'El índice de una imagen seleccionada no es válido.'
                    );
                }
            }

            // Crear el personaje y almacenar toda su galería.
            $resultado = $this->crearPersonajeService->crear(
                $datos,
                $imagenes,
                $indicePrincipal,
                $indiceReferencia,
                $memorias
            );

            // Devolver el identificador del personaje creado.
            Respuesta::json([
                'success' => true,
                'mensaje' => 'El personaje se ha creado correctamente.',
                'personaje_id' => $resultado['id']
            ], 201);
        } catch (JsonException $error) {

            // El contenido JSON recibido no es válido.
            Respuesta::json([
                'success' => false,
                'error' => 'El contenido JSON enviado no es válido.'
            ], 400);
        } catch (InvalidArgumentException $error) {

            // Error de validación de los datos o archivos recibidos.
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
     * Convierte un índice recibido desde el formulario en un entero.
     *
     * @param mixed $valor Valor recibido desde POST.
     * @return int|null Índice validado o null si está vacío.
     */
    private function obtenerIndiceImagen(mixed $valor): ?int
    {
        // Un valor vacío indica que no se ha seleccionado esa imagen.
        if ($valor === '') {
            return null;
        }

        // Validar que el valor represente un número entero.
        $indice = filter_var($valor, FILTER_VALIDATE_INT);

        if ($indice === false) {
            throw new InvalidArgumentException(
                'El índice de una imagen seleccionada no es válido.'
            );
        }

        return $indice;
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
