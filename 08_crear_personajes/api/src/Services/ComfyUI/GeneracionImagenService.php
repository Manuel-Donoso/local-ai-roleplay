<?php

declare(strict_types=1);

/**
 * ============================================================
 * MINIPROYECTO 08 - SERVICIO DE GENERACIÓN DE IMÁGENES
 * ============================================================
 *
 * Coordina el proceso completo de generación de imágenes
 * mediante ComfyUI.
 *
 * Responsabilidades:
 *
 * - Iniciar una generación de imagen.
 * - Consultar el estado de una generación.
 * - Recuperar la imagen generada desde ComfyUI.
 * - Guardar la imagen en el almacenamiento temporal.
 * - Guardar el estado de la generación para evitar duplicados.
 *
 * Esta clase no trabaja con personajes ni con PostgreSQL.
 */

class GeneracionImagenService
{
    private ComfyUI $comfyUI;
    private ImagenDesdeTexto $imagenDesdeTexto;
    private AlmacenamientoTemporalImagenService $almacenamientoTemporal;

    /**
     * Directorio donde se almacenará el estado de cada generación.
     *
     * Cada generación tendrá un archivo JSON identificado
     * mediante su prompt_id.
     */
    private string $directorioEstados = '/var/www/storage/temporal/generaciones';

    public function __construct(
        ComfyUI $comfyUI,
        ImagenDesdeTexto $imagenDesdeTexto,
        AlmacenamientoTemporalImagenService $almacenamientoTemporal
    ) {
        // Cliente encargado de comunicarse con ComfyUI.
        $this->comfyUI = $comfyUI;

        // Servicio encargado de preparar y enviar los workflows.
        $this->imagenDesdeTexto = $imagenDesdeTexto;

        // Servicio encargado de guardar y recuperar imágenes temporales.
        $this->almacenamientoTemporal = $almacenamientoTemporal;
    }

    /**
     * Inicia una nueva generación de imagen.
     *
     * Delega la preparación y el envío del workflow a ImagenDesdeTexto.
     *
     * No espera a que ComfyUI termine de generar la imagen.
     * Devuelve inmediatamente el identificador prompt_id.
     */
    public function iniciarGeneracion(array $datos): array
    {
        $resultado = $this->imagenDesdeTexto->generar($datos);

        // Comprobamos que ComfyUI haya devuelto un identificador válido.
        if (
            !isset($resultado['prompt_id'])
            || !is_string($resultado['prompt_id'])
            || trim($resultado['prompt_id']) === ''
        ) {
            throw new RuntimeException(
                'ComfyUI no ha devuelto un identificador de generación válido.'
            );
        }

        return [
            'success' => true,
            'prompt_id' => $resultado['prompt_id'],
            'message' => 'La generación de imagen se ha iniciado correctamente.'
        ];
    }

    /**
     * Guarda el estado de una generación en un archivo JSON.
     *
     * El nombre del archivo coincide con el prompt_id.
     * Esto permite recuperar posteriormente el resultado sin
     * volver a descargar y guardar la misma imagen.
     */
    private function guardarEstado(string $promptId, array $estado): void
    {
        // Comprobamos que el identificador tenga formato UUID.
        if (!preg_match(
            '/^[a-f0-9]{8}-[a-f0-9]{4}-[a-f0-9]{4}-[a-f0-9]{4}-[a-f0-9]{12}$/i',
            $promptId
        )) {
            throw new InvalidArgumentException(
                'El identificador de generación no tiene un formato válido.'
            );
        }

        // Construimos la ruta del archivo de estado.
        $rutaArchivo = $this->directorioEstados . '/' . $promptId . '.json';

        // Convertimos el estado a JSON.
        $contenido = json_encode(
            $estado,
            JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR
        );

        // Guardamos el archivo utilizando bloqueo de escritura.
        $resultado = file_put_contents(
            $rutaArchivo,
            $contenido,
            LOCK_EX
        );

        if ($resultado === false) {
            throw new RuntimeException(
                'No se ha podido guardar el estado de la generación.'
            );
        }
    }

    /**
     * Recupera el estado guardado de una generación.
     *
     * Si todavía no existe un archivo JSON, devuelve null.
     */
    private function obtenerEstado(string $promptId): ?array
    {
        // Comprobamos que el identificador tenga formato UUID.
        if (!preg_match(
            '/^[a-f0-9]{8}-[a-f0-9]{4}-[a-f0-9]{4}-[a-f0-9]{4}-[a-f0-9]{12}$/i',
            $promptId
        )) {
            throw new InvalidArgumentException(
                'El identificador de generación no tiene un formato válido.'
            );
        }

        $rutaArchivo = $this->directorioEstados . '/' . $promptId . '.json';

        // Si no existe el archivo, todavía no tenemos estado guardado.
        if (!is_file($rutaArchivo)) {
            return null;
        }

        // Leemos el contenido del archivo.
        $contenido = file_get_contents($rutaArchivo);

        if ($contenido === false) {
            throw new RuntimeException(
                'No se ha podido leer el estado de la generación.'
            );
        }

        // Decodificamos el JSON y comprobamos que sea un array.
        $estado = json_decode(
            $contenido,
            true,
            512,
            JSON_THROW_ON_ERROR
        );

        if (!is_array($estado)) {
            throw new RuntimeException(
                'El archivo de estado de la generación no contiene datos válidos.'
            );
        }

        return $estado;
    }

    /**
     * Consulta el estado de una generación.
     *
     * Cuando ComfyUI termina:
     *
     * 1. Recupera el nombre del archivo generado.
     * 2. Descarga los bytes de la imagen.
     * 3. Guarda la imagen en el almacenamiento temporal.
     * 4. Guarda el resultado en un archivo JSON.
     *
     * Las consultas posteriores reutilizan el resultado guardado.
     */
    public function consultarGeneracion(
        string $promptId,
        string $nodoSalida = '7'
    ): array {

        // Validamos el nodo de salida solicitado.
        if (!in_array($nodoSalida, ['7', '133'], true)) {
            throw new InvalidArgumentException(
                'El nodo de salida solicitado no es válido.'
            );
        }

        // Validamos el identificador recibido.
        if (!preg_match(
            '/^[a-f0-9]{8}-[a-f0-9]{4}-[a-f0-9]{4}-[a-f0-9]{4}-[a-f0-9]{12}$/i',
            $promptId
        )) {
            throw new InvalidArgumentException(
                'El identificador de generación no tiene un formato válido.'
            );
        }

        // Comprobamos si ya tenemos un resultado guardado.
        $estadoGuardado = $this->obtenerEstado($promptId);

        // Si ya terminó correctamente, reutilizamos el resultado.
        if (
            $estadoGuardado !== null
            && ($estadoGuardado['estado'] ?? null) === 'completed'
        ) {
            return $estadoGuardado;
        }

        // Si ya falló, devolvemos el error almacenado.
        if (
            $estadoGuardado !== null
            && ($estadoGuardado['estado'] ?? null) === 'failed'
        ) {
            return $estadoGuardado;
        }

        // Consultamos el historial de ComfyUI.
        $historial = $this->comfyUI->getHistory($promptId);

        // Recuperamos la información correspondiente a esta generación.
        $generacion = $historial[$promptId] ?? null;

        if (is_array($generacion)) {

            // Recuperamos la información del estado de ejecución.
            $estadoComfy = $generacion['status'] ?? [];

            // Comprobamos si ComfyUI ha comunicado un error.
            $haFallado = ($estadoComfy['status_str'] ?? '') === 'error';

            if ($haFallado) {

                $estado = [
                    'estado' => 'failed',
                    'prompt_id' => $promptId,
                    'mensaje' => 'ComfyUI no ha podido completar la generación.'
                ];

                $this->guardarEstado($promptId, $estado);

                return $estado;
            }

            // Comprobamos si ComfyUI ha terminado la generación.
            $haTerminado =
                ($estadoComfy['completed'] ?? false) === true
                || ($estadoComfy['completed'] ?? false) === 1;

            // Si todavía no ha terminado, informamos al navegador.
            if (!$haTerminado) {
                return [
                    'estado' => 'running',
                    'prompt_id' => $promptId,
                    'mensaje' => 'La imagen todavía se está generando.'
                ];
            }

            // Recuperamos la información de la primera imagen generada.
            $imagenes = $generacion['outputs'][$nodoSalida]['images'] ?? [];

            if (
                !is_array($imagenes)
                || !isset($imagenes[0])
                || !is_array($imagenes[0])
            ) {
                throw new RuntimeException(
                    'ComfyUI ha terminado, pero no ha devuelto ninguna imagen.'
                );
            }

            $datosImagen = $imagenes[0];

            // Recuperamos los datos necesarios para descargar la imagen.
            $nombreArchivo = $datosImagen['filename'] ?? null;
            $subfolder = $datosImagen['subfolder'] ?? '';
            $tipo = $datosImagen['type'] ?? 'output';

            if (
                !is_string($nombreArchivo)
                || trim($nombreArchivo) === ''
            ) {
                throw new RuntimeException(
                    'ComfyUI no ha devuelto un nombre de archivo válido.'
                );
            }

            // Descargamos los bytes de la imagen desde ComfyUI.
            $imagen = $this->comfyUI->getImage(
                $nombreArchivo,
                $subfolder,
                $tipo
            );

            if (
                !isset($imagen['data'])
                || !is_string($imagen['data'])
                || $imagen['data'] === ''
            ) {
                throw new RuntimeException(
                    'No se han podido recuperar los bytes de la imagen generada.'
                );
            }

            // Guardamos la imagen en el almacenamiento temporal.
            $imagenTemporal = $this->almacenamientoTemporal->guardarImagen(
                $imagen['data']
            );

            // Preparamos el estado definitivo de la generación.
            $estado = [
                'estado' => 'completed',
                'prompt_id' => $promptId,
                'imagen' => $imagenTemporal,
                'mensaje' => 'La imagen se ha generado y guardado correctamente.'
            ];

            // Guardamos el resultado para evitar descargas duplicadas.
            $this->guardarEstado($promptId, $estado);

            return $estado;
        }

        // Si la generación todavía no aparece en el historial,
        // consultamos la cola de ComfyUI.
        $cola = $this->comfyUI->getQueue();

        // Recuperamos las generaciones pendientes y en ejecución.
        $pendientes = $cola['queue_pending'] ?? [];
        $enEjecucion = $cola['queue_running'] ?? [];

        // Buscamos el prompt_id entre las generaciones pendientes.
        foreach ($pendientes as $elemento) {
            if (($elemento[1] ?? null) === $promptId) {
                return [
                    'estado' => 'pending',
                    'prompt_id' => $promptId,
                    'mensaje' => 'La generación está esperando para ejecutarse.'
                ];
            }
        }

        // Buscamos el prompt_id entre las generaciones en ejecución.
        foreach ($enEjecucion as $elemento) {
            if (($elemento[1] ?? null) === $promptId) {
                return [
                    'estado' => 'running',
                    'prompt_id' => $promptId,
                    'mensaje' => 'La imagen se está generando.'
                ];
            }
        }

        // No aparece ni en el historial ni en la cola.
        return [
            'estado' => 'unknown',
            'prompt_id' => $promptId,
            'mensaje' => 'No se encuentra la generación en el historial ni en la cola de ComfyUI.'
        ];
    }
}
