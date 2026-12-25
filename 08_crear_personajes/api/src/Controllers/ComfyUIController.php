<?php

/**
 * ============================================================
 * MINIPROYECTO 08 - CONTROLADOR COMFYUI
 * ============================================================
 *
 * Gestiona las peticiones HTTP relacionadas con ComfyUI
 * y la generación temporal de imágenes.
 *
 * Responsabilidades:
 *
 * - Consultar los modelos disponibles.
 * - Iniciar generaciones de imágenes.
 * - Consultar el estado de una generación.
 * - Entregar imágenes almacenadas temporalmente.
 *
 * La lógica de generación y almacenamiento corresponde
 * a sus respectivos servicios.
 */

class ComfyUIController
{
    private GeneracionImagenService $generacionImagenService;
    private AlmacenamientoTemporalImagenService $almacenamientoTemporal;
    private ComfyUI $comfyUI;
    private RetocarImagenService $retocarImagenService;

    public function __construct(
        ComfyUI $comfyUI,
        GeneracionImagenService $generacionImagenService,
        AlmacenamientoTemporalImagenService $almacenamientoTemporal,
        RetocarImagenService $retocarImagenService
    ) {
        $this->comfyUI = $comfyUI;
        $this->generacionImagenService = $generacionImagenService;
        $this->almacenamientoTemporal = $almacenamientoTemporal;
        $this->retocarImagenService = $retocarImagenService;
    }

    /**
     * Obtiene los checkpoints disponibles en ComfyUI.
     */
    public function modelos(): void
    {
        try {
            // Consultamos los modelos disponibles.
            $modelos = $this->comfyUI->getCheckpointModels();


            Respuesta::json([
                'success' => true,
                'servicio' => 'comfyui',
                'total' => count($modelos),
                'modelos' => $modelos
            ]);
        } catch (Throwable $error) {

            Respuesta::json([
                'success' => false,
                'servicio' => 'comfyui',
                'error' => $error->getMessage()
            ], 503);
        }
    }

    /**
     * Inicia una nueva generación de imagen.
     *
     * Recibe los parámetros del workflow mediante JSON.
     */
    public function iniciarGeneracion(): void
    {
        try {
            // Recuperamos el cuerpo JSON de la petición.
            $contenido = file_get_contents('php://input');

            $datos = json_decode($contenido, true);

            // Comprobamos que el JSON sea válido.
            if (!is_array($datos)) {
                Respuesta::json([
                    'success' => false,
                    'error' => 'El cuerpo de la petición debe ser un JSON válido.'
                ], 400);
            }

            // Iniciamos la generación mediante el servicio.
            $resultado = $this->generacionImagenService->iniciarGeneracion(
                $datos
            );

            Respuesta::json($resultado, 202);
        } catch (InvalidArgumentException $error) {

            Respuesta::json([
                'success' => false,
                'error' => $error->getMessage()
            ], 400);
        } catch (Throwable $error) {

            Respuesta::json([
                'success' => false,
                'servicio' => 'comfyui',
                'error' => $error->getMessage()
            ], 503);
        }
    }

    /**
     * Consulta el estado de una generación.
     *
     * @param string $promptId Identificador de la generación.
     */
    public function consultarGeneracion(string $promptId): void
    {
        try {
            // Consultamos el estado mediante el servicio.
            $resultado = $this->generacionImagenService->consultarGeneracion(
                $promptId
            );

            Respuesta::json([
                'success' => true,
                'servicio' => 'comfyui',
                'generacion' => $resultado
            ]);
        } catch (InvalidArgumentException $error) {

            Respuesta::json([
                'success' => false,
                'error' => $error->getMessage()
            ], 400);
        } catch (Throwable $error) {

            Respuesta::json([
                'success' => false,
                'servicio' => 'comfyui',
                'error' => $error->getMessage()
            ], 503);
        }
    }

    /**
     * Consulta el estado de un retocado de imagen.
     *
     * Utiliza el nodo 133 del workflow de retocado.
     *
     * @param string $promptId Identificador de la generación.
     */
    public function consultarRetocado(string $promptId): void
    {
        try {
            // Consultamos el resultado utilizando el nodo de salida 133.
            $resultado = $this->generacionImagenService->consultarGeneracion(
                $promptId,
                '133'
            );

            Respuesta::json([
                'success' => true,
                'servicio' => 'comfyui',
                'generacion' => $resultado
            ]);
        } catch (InvalidArgumentException $error) {

            Respuesta::json([
                'success' => false,
                'error' => $error->getMessage()
            ], 400);
        } catch (Throwable $error) {

            Respuesta::json([
                'success' => false,
                'servicio' => 'comfyui',
                'error' => $error->getMessage()
            ], 503);
        }
    }

    /**
     * Recupera una imagen del almacenamiento temporal.
     *
     * Devuelve los bytes originales de la imagen.
     * No expone la ruta física del almacenamiento.
     *
     * @param string $nombre Nombre aleatorio del archivo.
     */
    public function obtenerImagenTemporal(string $nombre): void
    {
        try {
            // Recuperamos la imagen mediante el almacenamiento temporal.
            $imagen = $this->almacenamientoTemporal->obtenerImagen(
                $nombre
            );

            // Devolvemos el contenido binario con su MIME correspondiente.
            http_response_code(200);

            header('Content-Type: ' . $imagen['content_type']);
            header('Content-Length: ' . strlen($imagen['data']));
            header('Cache-Control: no-store');
            header('X-Content-Type-Options: nosniff');

            echo $imagen['data'];
            exit;
        } catch (InvalidArgumentException $error) {

            Respuesta::json([
                'success' => false,
                'error' => $error->getMessage()
            ], 400);
        } catch (OutOfBoundsException $error) {

            Respuesta::json([
                'success' => false,
                'error' => $error->getMessage()
            ], 404);
        } catch (Throwable $error) {

            Respuesta::json([
                'success' => false,
                'error' => $error->getMessage()
            ], 503);
        }
    }

    /**
     * Inicia el retocado de una imagen mediante ComfyUI.
     *
     * Recibe la imagen de referencia y el prompt
     * mediante una petición multipart/form-data.
     */
    public function iniciarRetocado(): void
    {
        try {
            // Recuperamos la imagen enviada por el navegador.
            $archivo = $_FILES['imagen'] ?? [];

            // Recuperamos las instrucciones del retoque.
            $prompt = $_POST['prompt'] ?? '';

            // Comprobamos que el prompt sea una cadena.
            if (!is_string($prompt)) {
                throw new InvalidArgumentException(
                    'El prompt recibido no tiene un formato válido.'
                );
            }

            // Iniciamos el retoque mediante el servicio.
            $resultado = $this->retocarImagenService->retocar(
                $archivo,
                $prompt
            );

            // ComfyUI ha aceptado el trabajo.
            Respuesta::json($resultado, 202);
        } catch (InvalidArgumentException $error) {

            Respuesta::json([
                'success' => false,
                'error' => $error->getMessage()
            ], 400);
        } catch (Throwable $error) {

            Respuesta::json([
                'success' => false,
                'servicio' => 'comfyui',
                'error' => $error->getMessage()
            ], 503);
        }
    }
}
