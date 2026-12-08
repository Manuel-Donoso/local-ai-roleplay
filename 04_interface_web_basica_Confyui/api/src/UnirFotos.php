<?php

declare(strict_types=1);

/**
 * MINIPROYECTO 04 - UNIR DOS AVATARES
 *
 * Prepara y envía el workflow de unión de dos fotografías.
 *
 * Responsabilidades:
 * - Validar los datos del formulario.
 * - Validar las dos imágenes.
 * - Subir ambas imágenes a ComfyUI.
 * - Cargar el workflow FLUX.2 Klein 4B.
 * - Modificar los nodos necesarios.
 * - Enviar el workflow a ComfyUI.
 *
 * La comunicación HTTP se delega en la clase ComfyUI.
 */

final class UnirFotos
{
    /** Cliente encargado de comunicarse con ComfyUI. */
    private ComfyUI $comfyUI;

    /** Ruta absoluta del workflow original. */
    private string $workflowPath;

    /**
     * Constructor.
     */
    public function __construct(
        ComfyUI $comfyUI,
        ?string $workflowPath = null
    ) {
        $this->comfyUI = $comfyUI;

        $this->workflowPath = $workflowPath
            ?? '/var/www/workflows/unir_fotos.json';
    }

    /**
     * Une dos fotografías utilizando FLUX.2 Klein 4B.
     *
     * @param array $datos Datos recibidos del formulario.
     * @param array $archivo1 Primera fotografía.
     * @param array $archivo2 Segunda fotografía.
     * @return array Respuesta de ComfyUI.
     */
    public function generar(
        array $datos,
        array $archivo1,
        array $archivo2
    ): array {

        // Validar los parámetros del formulario.
        $datosValidados = $this->validarDatos($datos);

        // Validar las dos fotografías.
        $imagen1 = $this->validarImagen($archivo1, 'avatar1');
        $imagen2 = $this->validarImagen($archivo2, 'avatar2');

        // Subir la primera fotografía.
        $subida1 = $this->comfyUI->uploadImage(
            $imagen1['ruta'],
            $imagen1['nombre'],
            true
        );

        if (empty($subida1['name'])) {
            throw new RuntimeException(
                'ComfyUI no ha devuelto el nombre de la primera imagen.'
            );
        }

        // Subir la segunda fotografía.
        $subida2 = $this->comfyUI->uploadImage(
            $imagen2['ruta'],
            $imagen2['nombre'],
            true
        );

        if (empty($subida2['name'])) {
            throw new RuntimeException(
                'ComfyUI no ha devuelto el nombre de la segunda imagen.'
            );
        }

        // Cargar una copia del workflow original.
        $workflow = $this->cargarWorkflow();

        // Preparar el workflow con las imágenes y parámetros.
        $workflow = $this->prepararWorkflow(
            $workflow,
            $datosValidados,
            $subida1['name'],
            $subida2['name']
        );

        // Enviar el workflow a ComfyUI.
        $respuesta = $this->comfyUI->queuePrompt($workflow);

        if (empty($respuesta['prompt_id'])) {
            throw new RuntimeException(
                'ComfyUI no ha devuelto el identificador de generación.'
            );
        }

        return [
            'success' => true,
            'prompt_id' => $respuesta['prompt_id'],
            'message' => 'Unión de avatares enviada correctamente.',
        ];
    }

    /**
     * Valida los parámetros recibidos del formulario.
     */
    private function validarDatos(array $datos): array
    {
        // Prompt positivo obligatorio.
        $prompt = trim(
            (string) ($datos['PromptPrincipal'] ?? '')
        );

        if ($prompt === '') {
            throw new InvalidArgumentException(
                'El prompt principal no puede estar vacío.'
            );
        }

        if (mb_strlen($prompt) > 5000) {
            throw new InvalidArgumentException(
                'El prompt principal no puede superar los 5000 caracteres.'
            );
        }

        // Prompt negativo opcional.
        $promptNegativo = trim(
            (string) ($datos['PromptNegativo'] ?? '')
        );

        if (mb_strlen($promptNegativo) > 5000) {
            throw new InvalidArgumentException(
                'El prompt negativo no puede superar los 5000 caracteres.'
            );
        }

        // Semilla.
        $semilla = filter_var(
            $datos['Semilla'] ?? null,
            FILTER_VALIDATE_INT
        );

        if (
            $semilla === false
            || $semilla === null
            || $semilla < 0
        ) {
            throw new InvalidArgumentException(
                'La semilla debe ser un entero no negativo.'
            );
        }

        // Pasos.
        $pasos = filter_var(
            $datos['Pasos'] ?? 20,
            FILTER_VALIDATE_INT
        );

        if ($pasos === false || $pasos < 1 || $pasos > 100) {
            throw new InvalidArgumentException(
                'Los pasos deben estar entre 1 y 100.'
            );
        }

        // CFG.
        $cfg = filter_var(
            $datos['cfg'] ?? 5,
            FILTER_VALIDATE_FLOAT
        );

        if ($cfg === false || $cfg < 0 || $cfg > 20) {
            throw new InvalidArgumentException(
                'CFG debe estar entre 0 y 20.'
            );
        }

        // Nombre de salida.
        $nombreGuardar = trim(
            (string) ($datos['NombreGuardar'] ?? 'avatares_unidos')
        );

        $nombreGuardar = preg_replace(
            '/[^a-zA-Z0-9_-]/',
            '_',
            $nombreGuardar
        ) ?: 'avatares_unidos';

        return [
            'prompt' => $prompt,
            'prompt_negativo' => $promptNegativo,
            'semilla' => $semilla,
            'pasos' => $pasos,
            'cfg' => $cfg,
            'nombre_guardar' => $nombreGuardar,
        ];
    }

    /**
     * Valida una imagen recibida mediante $_FILES.
     *
     * @param array $archivo Datos del archivo.
     * @param string $prefijo Prefijo para el nombre temporal.
     */
    private function validarImagen(
        array $archivo,
        string $prefijo
    ): array {

        if (
            empty($archivo)
            || !isset($archivo['error'])
        ) {
            throw new InvalidArgumentException(
                'Debes seleccionar las dos fotografías.'
            );
        }

        if ($archivo['error'] !== UPLOAD_ERR_OK) {
            throw new InvalidArgumentException(
                'Se ha producido un error al subir la imagen: '
                . $prefijo
            );
        }

        $ruta = $archivo['tmp_name'] ?? '';

        if (
            !is_string($ruta)
            || $ruta === ''
            || !is_uploaded_file($ruta)
            || !is_readable($ruta)
        ) {
            throw new InvalidArgumentException(
                'El archivo subido no es válido: ' . $prefijo
            );
        }

        // Límite de 20 MB por fotografía.
        $tamano = filesize($ruta);

        if (
            $tamano === false
            || $tamano > 20 * 1024 * 1024
        ) {
            throw new InvalidArgumentException(
                'Cada fotografía debe ocupar como máximo 20 MB.'
            );
        }

        // Detectar el formato real.
        $imagen = getimagesize($ruta);

        if ($imagen === false) {
            throw new InvalidArgumentException(
                'El archivo recibido no es una imagen válida: '
                . $prefijo
            );
        }

        $formatosPermitidos = [
            IMAGETYPE_JPEG => 'jpg',
            IMAGETYPE_PNG => 'png',
            IMAGETYPE_WEBP => 'webp',
        ];

        $tipo = $imagen[2];

        if (!isset($formatosPermitidos[$tipo])) {
            throw new InvalidArgumentException(
                'Formato no permitido. Utiliza JPG, PNG o WEBP.'
            );
        }

        // Nombre aleatorio para evitar colisiones.
        $nombre = $prefijo . '_' . bin2hex(random_bytes(8))
            . '.' . $formatosPermitidos[$tipo];

        return [
            'ruta' => $ruta,
            'nombre' => $nombre,
        ];
    }

    /**
     * Carga el workflow FLUX.2 Klein 4B.
     */
    private function cargarWorkflow(): array
    {
        if (!is_file($this->workflowPath)) {
            throw new RuntimeException(
                'No se encuentra el workflow: ' . $this->workflowPath
            );
        }

        if (!is_readable($this->workflowPath)) {
            throw new RuntimeException(
                'No se puede leer el archivo del workflow.'
            );
        }

        $contenido = file_get_contents($this->workflowPath);

        if ($contenido === false || $contenido === '') {
            throw new RuntimeException(
                'El archivo del workflow está vacío o no se ha podido leer.'
            );
        }

        $workflow = json_decode(
            $contenido,
            true,
            512,
            JSON_THROW_ON_ERROR
        );

        if (!is_array($workflow) || empty($workflow)) {
            throw new RuntimeException(
                'El workflow no contiene una estructura válida.'
            );
        }

        return $workflow;
    }

    /**
     * Prepara el workflow con las dos fotografías y los parámetros.
     */
    private function prepararWorkflow(
        array $workflow,
        array $datos,
        string $nombreImagen1,
        string $nombreImagen2
    ): array {

        // Nodos e inputs que necesitamos modificar.
        $nodosNecesarios = [
            '1' => ['image'],
            '2' => ['image'],
            '131:113' => ['text'],
            '131:87' => ['text'],
            '131:105' => ['noise_seed'],
            '131:115' => ['steps'],
            '131:114' => ['cfg'],
            '132' => ['filename_prefix'],
        ];

        foreach ($nodosNecesarios as $nodo => $inputs) {
            foreach ($inputs as $input) {
                if (
                    !isset($workflow[$nodo]['inputs'])
                    || !array_key_exists(
                        $input,
                        $workflow[$nodo]['inputs']
                    )
                ) {
                    throw new RuntimeException(
                        'Falta el nodo o entrada necesaria: '
                        . $nodo . ' -> ' . $input
                    );
                }
            }
        }

        // Comprobar el modelo FLUX.2 Klein 4B.
        if (
            ($workflow['131:106']['inputs']['unet_name'] ?? null)
            !== 'flux-2-klein-4b-fp8.safetensors'
        ) {
            throw new RuntimeException(
                'El workflow no utiliza el modelo FLUX.2 Klein 4B esperado.'
            );
        }

        // Primera fotografía.
        $workflow['1']['inputs']['image'] = $nombreImagen1;

        // Segunda fotografía.
        $workflow['2']['inputs']['image'] = $nombreImagen2;

        // Prompt positivo.
        $workflow['131:113']['inputs']['text'] =
            $datos['prompt'];

        // Prompt negativo.
        $workflow['131:87']['inputs']['text'] =
            $datos['prompt_negativo'];

        // Semilla.
        $workflow['131:105']['inputs']['noise_seed'] =
            $datos['semilla'];

        // Pasos.
        $workflow['131:115']['inputs']['steps'] =
            $datos['pasos'];

        // CFG.
        $workflow['131:114']['inputs']['cfg'] =
            $datos['cfg'];

        // Prefijo de los archivos generados.
        $workflow['132']['inputs']['filename_prefix'] =
            $datos['nombre_guardar'];

        return $workflow;
    }
}
