<?php

declare(strict_types=1);

/**
 * ============================================================
 * MINIPROYECTO 08 - SERVICIO DE RETOQUE DE IMÁGENES
 * ============================================================
 *
 * Prepara y envía a ComfyUI un workflow para retocar una imagen
 * utilizando una imagen de referencia y un prompt de texto.
 *
 * Responsabilidades:
 *
 * - Validar la imagen de referencia.
 * - Validar el prompt recibido.
 * - Subir la imagen a ComfyUI.
 * - Cargar y preparar el workflow de retoque.
 * - Enviar el workflow a ComfyUI.
 *
 * La consulta del resultado y su almacenamiento temporal
 * corresponden a GeneracionImagenService.
 */

final class RetocarImagenService
{
    /** Cliente encargado de comunicarse con ComfyUI. */
    private ComfyUI $comfyUI;

    /** Ruta absoluta del workflow de retoque. */
    private string $workflowPath;

    /**
     * Constructor.
     *
     * @param ComfyUI $comfyUI Cliente HTTP de ComfyUI.
     * @param string|null $workflowPath Ruta opcional del workflow.
     */
    public function __construct(
        ComfyUI $comfyUI,
        ?string $workflowPath = null
    ) {
        $this->comfyUI = $comfyUI;

        $this->workflowPath = $workflowPath
            ?? '/var/www/workflows/retocar foto.json';
    }


    /**
     * Inicia el retoque de una imagen mediante ComfyUI.
     *
     * @param array $archivo Datos del archivo recibido mediante $_FILES.
     * @param string $prompt Instrucciones para modificar la imagen.
     * @return array Identificador de la generación iniciada.
     */
    public function retocar(array $archivo, string $prompt): array
    {
        // Validamos las instrucciones del retoque.
        $prompt = $this->validarPrompt($prompt);

        // Validamos el archivo de imagen recibido.
        $rutaImagen = $this->validarImagen($archivo);

        // Subimos la imagen de referencia a ComfyUI.
        $imagenSubida = $this->subirImagen($rutaImagen);

        // Cargamos una copia del workflow original.
        $workflow = $this->cargarWorkflow();

        // Aplicamos la imagen y el prompt al workflow.
        $workflow = $this->prepararWorkflow(
            $workflow,
            $imagenSubida['name'],
            $prompt
        );

        // Enviamos el workflow a ComfyUI.
        $respuesta = $this->comfyUI->queuePrompt($workflow);

        // Recuperamos y validamos el identificador de generación.
        $promptId = $this->validarPromptId($respuesta);

        return [
            'success' => true,
            'prompt_id' => $promptId,
            'message' => 'El retoque de imagen se ha iniciado correctamente.'
        ];
    }

    /**
     * Valida y normaliza las instrucciones del retoque.
     *
     * @param string $prompt Texto recibido del formulario.
     * @return string Prompt validado.
     */
    private function validarPrompt(string $prompt): string
    {
        // Eliminamos espacios innecesarios al principio y al final.
        $prompt = trim($prompt);

        // Comprobamos que el prompt no esté vacío.
        if ($prompt === '') {
            throw new InvalidArgumentException(
                'Debes escribir qué cambios quieres realizar en la imagen.'
            );
        }

        // Limitamos la longitud para evitar peticiones excesivamente grandes.
        if (mb_strlen($prompt, 'UTF-8') > 2000) {
            throw new InvalidArgumentException(
                'El prompt no puede superar los 2.000 caracteres.'
            );
        }

        return $prompt;
    }

    /**
     * Valida la imagen de referencia recibida mediante $_FILES.
     *
     * Comprueba la subida, el tamaño, el MIME, las dimensiones
     * y que GD pueda decodificar correctamente la imagen.
     *
     * @param array $archivo Datos del archivo recibido.
     * @return string Ruta temporal del archivo validado.
     */
    private function validarImagen(array $archivo): string
    {
        // Comprobamos que PHP haya recibido un archivo.
        if (
            !isset($archivo['error'])
            || !isset($archivo['tmp_name'])
        ) {
            throw new InvalidArgumentException(
                'No se ha recibido ninguna imagen de referencia.'
            );
        }

        // Comprobamos si se ha producido algún error durante la subida.
        if ($archivo['error'] !== UPLOAD_ERR_OK) {
            throw new InvalidArgumentException(
                'Se ha producido un error al recibir la imagen de referencia.'
            );
        }

        $rutaTemporal = $archivo['tmp_name'];

        // Comprobamos que sea una subida HTTP legítima.
        if (!is_uploaded_file($rutaTemporal)) {
            throw new InvalidArgumentException(
                'El archivo recibido no procede de una subida válida.'
            );
        }

        // Comprobamos el tamaño real del archivo.
        $tamano = filesize($rutaTemporal);

        if (
            $tamano === false
            || $tamano <= 0
            || $tamano > 8 * 1024 * 1024
        ) {
            throw new InvalidArgumentException(
                'La imagen debe ocupar más de 0 bytes y como máximo 8 MB.'
            );
        }

        // Detectamos el MIME real del archivo.
        $finfo = new finfo(FILEINFO_MIME_TYPE);
        $mime = $finfo->file($rutaTemporal);

        $formatosPermitidos = [
            'image/jpeg' => IMAGETYPE_JPEG,
            'image/png'  => IMAGETYPE_PNG,
            'image/webp' => IMAGETYPE_WEBP
        ];

        if (!isset($formatosPermitidos[$mime])) {
            throw new InvalidArgumentException(
                'Formato no permitido. Usa JPEG, PNG o WebP.'
            );
        }

        // Obtenemos las dimensiones y el formato interno.
        $informacionImagen = @getimagesize($rutaTemporal);

        if ($informacionImagen === false) {
            throw new InvalidArgumentException(
                'El archivo recibido no contiene una imagen válida.'
            );
        }

        $ancho = $informacionImagen[0];
        $alto = $informacionImagen[1];
        $tipo = $informacionImagen[2];

        // Comprobamos que las dimensiones sean válidas.
        if ($ancho <= 0 || $alto <= 0) {
            throw new InvalidArgumentException(
                'Las dimensiones de la imagen no son válidas.'
            );
        }

        // Comprobamos que el formato interno coincida con el MIME.
        if ($tipo !== $formatosPermitidos[$mime]) {
            throw new InvalidArgumentException(
                'El formato interno de la imagen no coincide con su MIME.'
            );
        }

        // Limitamos el número total de píxeles.
        if ($ancho * $alto > 20 * 1000 * 1000) {
            throw new InvalidArgumentException(
                'La imagen supera las dimensiones máximas de 20 megapíxeles.'
            );
        }

        // Leemos el contenido para comprobar que GD puede decodificarlo.
        $contenido = file_get_contents($rutaTemporal);

        if ($contenido === false) {
            throw new RuntimeException(
                'No se pudo leer la imagen de referencia.'
            );
        }

        $imagen = @imagecreatefromstring($contenido);

        if ($imagen === false) {
            throw new InvalidArgumentException(
                'La imagen está dañada o no se puede decodificar.'
            );
        }

        // Liberamos la memoria utilizada por GD.
        imagedestroy($imagen);

        return $rutaTemporal;
    }

    /**
     * Sube la imagen de referencia al directorio de entrada de ComfyUI.
     *
     * Genera un nombre aleatorio para evitar colisiones con otros archivos.
     *
     * @param string $rutaImagen Ruta temporal de la imagen validada.
     * @return array Datos de la imagen subida.
     */
    private function subirImagen(string $rutaImagen): array
    {
        // Detectamos el formato real de la imagen.
        $mime = mime_content_type($rutaImagen);

        $extensiones = [
            'image/jpeg' => 'jpg',
            'image/png'  => 'png',
            'image/webp' => 'webp'
        ];

        if (!isset($extensiones[$mime])) {
            throw new InvalidArgumentException(
                'El formato de la imagen de referencia no es válido.'
            );
        }

        // Generamos un nombre aleatorio para evitar sobrescribir imágenes.
        $nombreArchivo = bin2hex(random_bytes(16))
            . '.'
            . $extensiones[$mime];

        // Subimos la imagen al directorio input de ComfyUI.
        $respuesta = $this->comfyUI->uploadImage(
            $rutaImagen,
            $nombreArchivo
        );

        // Comprobamos que ComfyUI haya devuelto el nombre del archivo.
        if (
            !isset($respuesta['name'])
            || !is_string($respuesta['name'])
            || $respuesta['name'] === ''
        ) {
            throw new RuntimeException(
                'ComfyUI no ha devuelto el nombre de la imagen subida.'
            );
        }

        return $respuesta;
    }

    /**
     * Carga el workflow de retoque desde su archivo JSON.
     *
     * Devuelve una copia del workflow para poder modificarla
     * sin alterar el archivo original.
     *
     * @return array Workflow decodificado.
     */
    private function cargarWorkflow(): array
    {
        // Comprobamos que el archivo existe y se puede leer.
        if (
            !is_file($this->workflowPath)
            || !is_readable($this->workflowPath)
        ) {
            throw new RuntimeException(
                'No se encuentra el workflow: ' . $this->workflowPath
            );
        }

        // Leemos el contenido del archivo.
        $contenido = file_get_contents($this->workflowPath);

        if ($contenido === false) {
            throw new RuntimeException(
                'No se pudo leer el archivo del workflow de retoque.'
            );
        }

        // Convertimos el JSON en un array asociativo.
        try {
            $workflow = json_decode(
                $contenido,
                true,
                512,
                JSON_THROW_ON_ERROR
            );
        } catch (JsonException $exception) {
            throw new RuntimeException(
                'El archivo del workflow de retoque contiene JSON no válido.',
                0,
                $exception
            );
        }

        // Comprobamos que la estructura sea un array.
        if (!is_array($workflow)) {
            throw new RuntimeException(
                'La estructura del workflow de retoque no es válida.'
            );
        }

        return $workflow;
    }

    /**
     * Prepara el workflow con la imagen de referencia y el prompt.
     *
     * Solo modifica los dos campos necesarios para el retoque.
     * El resto de parámetros del workflow permanecen intactos.
     *
     * @param array $workflow Workflow original.
     * @param string $nombreImagen Nombre de la imagen subida a ComfyUI.
     * @param string $prompt Instrucciones del retoque.
     * @return array Workflow preparado.
     */
    private function prepararWorkflow(
        array $workflow,
        string $nombreImagen,
        string $prompt
    ): array {
        // Comprobamos que existen los nodos necesarios.
        foreach (['131', '132:74'] as $nodo) {
            if (!isset($workflow[$nodo]['inputs'])) {
                throw new RuntimeException(
                    'Falta el nodo ' . $nodo . ' en el workflow de retoque.'
                );
            }
        }

        // Nodo 131: imagen de referencia.
        $workflow['131']['inputs']['image'] = $nombreImagen;

        // Nodo 132:74: instrucciones del retoque.
        $workflow['132:74']['inputs']['text'] = $prompt;

        return $workflow;
    }

    /**
     * Valida el identificador devuelto por ComfyUI.
     *
     * @param array $respuesta Respuesta de ComfyUI.
     * @return string Identificador UUID validado.
     */
    private function validarPromptId(array $respuesta): string
    {
        // Comprobamos que exista un identificador de generación.
        if (
            !isset($respuesta['prompt_id'])
            || !is_string($respuesta['prompt_id'])
            || trim($respuesta['prompt_id']) === ''
        ) {
            throw new RuntimeException(
                'ComfyUI no ha devuelto un identificador de generación válido.'
            );
        }

        $promptId = $respuesta['prompt_id'];

        // Comprobamos que el identificador tenga formato UUID.
        if (!preg_match(
            '/^[a-f0-9]{8}-[a-f0-9]{4}-[a-f0-9]{4}-[a-f0-9]{4}-[a-f0-9]{12}$/i',
            $promptId
        )) {
            throw new InvalidArgumentException(
                'El identificador de generación no tiene un formato UUID válido.'
            );
        }

        return $promptId;
    }
}
