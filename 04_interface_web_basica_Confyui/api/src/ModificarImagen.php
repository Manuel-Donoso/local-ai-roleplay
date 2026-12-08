<?php

declare(strict_types=1);

/**
 * MINIPROYECTO 04 - MODIFICAR IMÁGENES CON QWEN IMAGE EDIT
 *
 * Esta clase prepara y envía el workflow de edición de imágenes.
 *
 * Responsabilidades:
 * - Validar los datos recibidos del formulario.
 * - Subir la imagen original a ComfyUI.
 * - Cargar el workflow de Qwen Image Edit.
 * - Modificar los nodos necesarios.
 * - Enviar el workflow a ComfyUI.
 *
 * La comunicación HTTP se delega en la clase ComfyUI.
 */
final class ModificarImagen
{
    /** Cliente encargado de comunicarse con ComfyUI. */
    private ComfyUI $comfyUI;

    /** Ruta absoluta del workflow original. */
    private string $workflowPath;

    /** Valores predeterminados del modelo Qwen Image Edit. */
    private const MODELO_GGUF = 'Qwen_Image_Edit-Q3_K_M.gguf';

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
            ?? '/var/www/workflows/cabiar_fondo_qwen.json';
    }



    /**
     * Modifica una imagen utilizando Qwen Image Edit.
     *
     * @param array $datos Parámetros recibidos del formulario.
     * @param array $archivo Datos del archivo recibido mediante $_FILES.
     * @return array Respuesta de ComfyUI.
     */
    public function generar(array $datos, array $archivo): array
    {
        // Validar los parámetros del formulario.
        $datosValidados = $this->validarDatos($datos);

        // Validar el archivo de imagen.
        $imagenValidada = $this->validarImagen($archivo);

        // Subir la imagen original a ComfyUI.
        $imagenSubida = $this->comfyUI->uploadImage(
            $imagenValidada['ruta'],
            $imagenValidada['nombre'],
            true
        );

        // Comprobar que ComfyUI ha recibido la imagen.
        if (empty($imagenSubida['name'])) {
            throw new RuntimeException(
                'ComfyUI no ha devuelto el nombre de la imagen subida.'
            );
        }

        // Cargar una copia del workflow original.
        $workflow = $this->cargarWorkflow();

        // Aplicar los parámetros y la imagen al workflow.
        $workflow = $this->prepararWorkflow(
            $workflow,
            $datosValidados,
            $imagenSubida['name']
        );

        // Enviar el workflow a ComfyUI.
        $respuesta = $this->comfyUI->queuePrompt($workflow);

        // Comprobar que ComfyUI ha devuelto un identificador.
        if (empty($respuesta['prompt_id'])) {
            throw new RuntimeException(
                'ComfyUI no ha devuelto el identificador de generación.'
            );
        }

        return [
            'success'   => true,
            'prompt_id' => $respuesta['prompt_id'],
            'message'   => 'Edición de imagen enviada correctamente.',
        ];
    }


    /**
     * Valida los parámetros recibidos del formulario.
     */
    private function validarDatos(array $datos): array
    {
        // Validar el prompt principal.
        $prompt = trim((string) ($datos['PromptPrincipal'] ?? ''));

        if ($prompt === '') {
            throw new InvalidArgumentException(
                'El prompt de edición no puede estar vacío.'
            );
        }

        if (mb_strlen($prompt) > 5000) {
            throw new InvalidArgumentException(
                'El prompt no puede superar los 5000 caracteres.'
            );
        }

        // Validar la semilla.
        $semilla = filter_var(
            $datos['Semilla'] ?? null,
            FILTER_VALIDATE_INT
        );

        if ($semilla === false || $semilla === null || $semilla < 0) {
            throw new InvalidArgumentException(
                'La semilla debe ser un entero no negativo.'
            );
        }

        // Validar los pasos.
        $pasos = filter_var(
            $datos['Pasos'] ?? 20,
            FILTER_VALIDATE_INT
        );

        if ($pasos === false || $pasos < 1 || $pasos > 100) {
            throw new InvalidArgumentException(
                'Los pasos deben estar entre 1 y 100.'
            );
        }

        // Validar CFG.
        $cfg = filter_var(
            $datos['cfg'] ?? 2.5,
            FILTER_VALIDATE_FLOAT
        );

        if ($cfg === false || $cfg < 0 || $cfg > 20) {
            throw new InvalidArgumentException(
                'CFG debe estar entre 0 y 20.'
            );
        }

        // Validar el modo Lightning.
        $lightning = filter_var(
            $datos['lightning'] ?? false,
            FILTER_VALIDATE_BOOLEAN,
            FILTER_NULL_ON_FAILURE
        );

        if ($lightning === null) {
            throw new InvalidArgumentException(
                'El valor de Lightning no es válido.'
            );
        }

        // Nombre opcional para el archivo generado.
        $nombreGuardar = trim(
            (string) ($datos['NombreGuardar'] ?? 'imagen_editada')
        );

        // Evitar caracteres problemáticos en el nombre.
        $nombreGuardar = preg_replace(
            '/[^a-zA-Z0-9_-]/',
            '_',
            $nombreGuardar
        ) ?: 'imagen_editada';

        return [
            'prompt' => $prompt,
            'semilla' => $semilla,
            'pasos' => $pasos,
            'cfg' => $cfg,
            'lightning' => $lightning,
            'nombre_guardar' => $nombreGuardar,
        ];
    }



    /**
     * Valida la imagen recibida mediante $_FILES.
     *
     * @return array Ruta temporal y nombre del archivo.
     */
    private function validarImagen(array $archivo): array
    {
        // Comprobar que se ha recibido un archivo.
        if (empty($archivo) || !isset($archivo['error'])) {
            throw new InvalidArgumentException(
                'Debes seleccionar una imagen.'
            );
        }

        // Comprobar errores durante la subida.
        if ($archivo['error'] !== UPLOAD_ERR_OK) {
            throw new InvalidArgumentException(
                'Se ha producido un error al subir la imagen.'
            );
        }

        // Comprobar que existe un archivo temporal válido.
        $ruta = $archivo['tmp_name'] ?? '';

        if (
            !is_string($ruta)
            || $ruta === ''
            || !is_uploaded_file($ruta)
            || !is_readable($ruta)
        ) {
            throw new InvalidArgumentException(
                'El archivo subido no es válido.'
            );
        }

        // Limitar el tamaño a 20 MB.
        $tamano = filesize($ruta);

        if ($tamano === false || $tamano > 20 * 1024 * 1024) {
            throw new InvalidArgumentException(
                'La imagen no puede superar los 20 MB.'
            );
        }

        // Detectar el formato real de la imagen.
        $imagen = getimagesize($ruta);

        if ($imagen === false) {
            throw new InvalidArgumentException(
                'El archivo recibido no es una imagen válida.'
            );
        }

        $formatosPermitidos = [
            IMAGETYPE_JPEG => 'jpg',
            IMAGETYPE_PNG  => 'png',
            IMAGETYPE_WEBP => 'webp',
        ];

        $tipo = $imagen[2];

        if (!isset($formatosPermitidos[$tipo])) {
            throw new InvalidArgumentException(
                'Formato no permitido. Utiliza JPG, PNG o WEBP.'
            );
        }

        // Generar un nombre seguro para ComfyUI.
        $nombre = 'qwen_' . bin2hex(random_bytes(8))
            . '.' . $formatosPermitidos[$tipo];

        return [
            'ruta' => $ruta,
            'nombre' => $nombre,
        ];
    }


    /**
     * Carga el workflow de Qwen Image Edit.
     *
     * @return array Workflow convertido a un array PHP.
     */
    private function cargarWorkflow(): array
    {
        // Comprobar que existe el archivo.
        if (!is_file($this->workflowPath)) {
            throw new RuntimeException(
                'No se encuentra el workflow: ' . $this->workflowPath
            );
        }

        // Comprobar que el archivo se puede leer.
        if (!is_readable($this->workflowPath)) {
            throw new RuntimeException(
                'No se puede leer el archivo del workflow.'
            );
        }

        // Leer el contenido del archivo JSON.
        $contenido = file_get_contents($this->workflowPath);

        if ($contenido === false || $contenido === '') {
            throw new RuntimeException(
                'El archivo del workflow está vacío o no se ha podido leer.'
            );
        }

        // Convertir el JSON en un array asociativo.
        $workflow = json_decode(
            $contenido,
            true,
            512,
            JSON_THROW_ON_ERROR
        );

        // Comprobar que el workflow tiene una estructura válida.
        if (!is_array($workflow) || empty($workflow)) {
            throw new RuntimeException(
                'El workflow no contiene una estructura válida.'
            );
        }

        return $workflow;
    }


    /**
     * Prepara el workflow con los datos de la edición.
     *
     * @param array $workflow Workflow original.
     * @param array $datos Parámetros validados.
     * @param string $nombreImagen Nombre de la imagen subida a ComfyUI.
     * @return array Workflow preparado.
     */
    private function prepararWorkflow(
        array $workflow,
        array $datos,
        string $nombreImagen
    ): array {

        // Comprobar que existen los nodos necesarios.
        $nodosNecesarios = [
            '60',
            '78',
            '102:3',
            '102:37',
            '102:76',
            '102:103',
            '102:105',
            '102:106',
            '102:107',
            '102:111',
        ];

        foreach ($nodosNecesarios as $nodo) {
            if (
                !isset($workflow[$nodo]['inputs'])
                || !is_array($workflow[$nodo]['inputs'])
            ) {
                throw new RuntimeException(
                    'Falta el nodo necesario en el workflow: ' . $nodo
                );
            }
        }

        // Comprobar que se utiliza el modelo GGUF esperado.
        if (
            ($workflow['102:37']['inputs']['unet_name'] ?? null)
            !== self::MODELO_GGUF
        ) {
            throw new RuntimeException(
                'El workflow no utiliza el modelo GGUF esperado: '
                . self::MODELO_GGUF
            );
        }

        // Asignar la imagen original subida a ComfyUI.
        $workflow['78']['inputs']['image'] = $nombreImagen;

        // Asignar el prompt de edición.
        $workflow['102:76']['inputs']['prompt'] = $datos['prompt'];

        // Configurar la semilla.
        $workflow['102:3']['inputs']['seed'] = $datos['semilla'];

        // Configurar los parámetros del modo normal.
        $workflow['102:106']['inputs']['value'] = $datos['pasos'];
        $workflow['102:107']['inputs']['value'] = $datos['cfg'];

        // Configurar los parámetros fijos del modo Lightning.
        $workflow['102:103']['inputs']['value'] = 4;
        $workflow['102:105']['inputs']['value'] = 1.0;

        // Activar o desactivar Lightning.
        $workflow['102:111']['inputs']['value'] = $datos['lightning'];

        // Configurar el prefijo de los archivos generados.
        $workflow['60']['inputs']['filename_prefix'] =
            $datos['nombre_guardar'];

        return $workflow;
    }

}
