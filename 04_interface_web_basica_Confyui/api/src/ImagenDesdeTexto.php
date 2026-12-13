<?php
declare(strict_types=1);

/**
 * MINIPROYECTO 04 - GENERACIÓN DE IMÁGENES DESDE TEXTO
 *
 * Esta clase prepara y envía el workflow de texto a imagen.
 *
 * Responsabilidades:
 * - Validar los datos recibidos del formulario.
 * - Cargar el workflow original.
 * - Modificar los nodos necesarios.
 * - Enviar el workflow a ComfyUI.
 *
 * La comunicación HTTP se delega en la clase ComfyUI.
 */
final class ImagenDesdeTexto
{
    /** Cliente encargado de comunicarse con ComfyUI. */
    private ComfyUI $comfyUI;

    /** Ruta absoluta del workflow original. */
    private string $workflowPath;

    /**
     * Valores admitidos por el nodo KSampler.
     *
     * Se corresponden con la instalación ComfyUI 0.46.0
     * que hemos consultado mediante /object_info/KSampler.
     */
    private const SAMPLERS = [
        'euler',
        'euler_cfg_pp',
        'euler_ancestral',
        'euler_ancestral_cfg_pp',
        'heun',
        'heunpp2',
        'exp_heun_2_x0',
        'exp_heun_2_x0_sde',
        'dpm_2',
        'dpm_2_ancestral',
        'lms',
        'dpm_fast',
        'dpm_adaptive',
        'dpmpp_2s_ancestral',
        'dpmpp_2s_ancestral_cfg_pp',
        'dpmpp_sde',
        'dpmpp_sde_gpu',
        'dpmpp_2m',
        'dpmpp_2m_cfg_pp',
        'dpmpp_2m_sde',
        'dpmpp_2m_sde_gpu',
        'dpmpp_2m_sde_heun',
        'dpmpp_2m_sde_heun_gpu',
        'dpmpp_3m_sde',
        'dpmpp_3m_sde_gpu',
        'ddpm',
        'lcm',
        'ipndm',
        'ipndm_v',
        'deis',
        'cfgpp_ud10_ab',
        'res_multistep',
        'res_multistep_cfg_pp',
        'res_multistep_ancestral',
        'res_multistep_ancestral_cfg_pp',
        'gradient_estimation',
        'gradient_estimation_cfg_pp',
        'er_sde',
        'seeds_2',
        'seeds_3',
        'sa_solver',
        'sa_solver_pece',
        'ddim',
        'uni_pc',
        'uni_pc_bh2',
    ];

    private const SCHEDULERS = [
        'simple',
        'sgm_uniform',
        'karras',
        'exponential',
        'ddim_uniform',
        'beta',
        'normal',
        'linear_quadratic',
        'kl_optimal',
    ];

    private const SEED_CONTROLS = [
        'fixed',
        'increment',
        'decrement',
        'randomize',
    ];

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
        ??  '/var/www/workflows/texto a imagen.json';
    }

    /**
     * Genera una imagen a partir de los datos del formulario.
     *
     * @param array $datos Parámetros recibidos del navegador.
     * @return array Respuesta de ComfyUI.
     */
    public function generar(array $datos): array
    {
        // Comprobar y normalizar los parámetros.
        $datosValidados = $this->validarDatos($datos);

        // Cargar una copia del workflow original.
        $workflow = $this->cargarWorkflow();

        // Aplicar los parámetros a los nodos.
        $workflow = $this->prepararWorkflow(
            $workflow,
            $datosValidados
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
            'success'  => true,
            'prompt_id' => $respuesta['prompt_id'],
            'message'  => 'Generación enviada correctamente.',
        ];
    }

/**
 * Prepara el workflow sin enviarlo a ComfyUI.
 *
 * Útil para pruebas y validación de parámetros.
 */
public function preparar(array $datos): array
{
    $datosValidados = $this->validarDatos($datos);
    $workflow = $this->cargarWorkflow();

    return $this->prepararWorkflow($workflow, $datosValidados);
}

    /**
     * Valida los datos recibidos del formulario.
     */
    private function validarDatos(array $datos): array
    {
        $promptPrincipal = trim((string) ($datos['PromptPrincipal'] ?? ''));
        $promptNegativo = trim((string) ($datos['PromptNegativo'] ?? ''));

        if ($promptPrincipal === '') {
            throw new InvalidArgumentException(
                'El prompt principal no puede estar vacío.'
            );
        }

        $semilla = filter_var(
            $datos['Semilla'] ?? null,
            FILTER_VALIDATE_INT
        );

        if ($semilla === false || $semilla === null || $semilla < 0) {
            throw new InvalidArgumentException(
                'La semilla debe ser un número entero no negativo.'
            );
        }

        $pasos = filter_var(
            $datos['Pasos'] ?? null,
            FILTER_VALIDATE_INT
        );

        if ($pasos === false || $pasos === null || $pasos < 1 || $pasos > 10000) {
            throw new InvalidArgumentException(
                'Los pasos deben estar entre 1 y 10000.'
            );
        }

        $cfg = filter_var(
            $datos['cfg'] ?? null,
            FILTER_VALIDATE_FLOAT
        );

        if ($cfg === false || $cfg < 0 || $cfg > 100) {
            throw new InvalidArgumentException(
                'CFG debe estar entre 0 y 100.'
            );
        }

        $denoise = filter_var(
            $datos['ruido'] ?? null,
            FILTER_VALIDATE_FLOAT
        );

        if ($denoise === false || $denoise < 0 || $denoise > 1) {
            throw new InvalidArgumentException(
                'El denoise debe estar entre 0 y 1.'
            );
        }

        $ancho = filter_var(
            $datos['Ancho'] ?? null,
            FILTER_VALIDATE_INT
        );

        $alto = filter_var(
            $datos['Alto'] ?? null,
            FILTER_VALIDATE_INT
        );

        foreach (['Ancho' => $ancho, 'Alto' => $alto] as $nombre => $valor) {
            if (
                $valor === false
                || $valor === null
                || $valor < 64
                || $valor > 4096
                || $valor % 8 !== 0
            ) {
                throw new InvalidArgumentException(
                    $nombre . ' debe estar entre 64 y 4096 y ser múltiplo de 8.'
                );
            }
        }

        $sampler = (string) ($datos['sampler_name'] ?? 'dpmpp_2m');
        $scheduler = (string) ($datos['programadorSelect'] ?? 'karras');
        $controlSemilla = (string) ($datos['modeloSelect'] ?? 'fixed');

        // Checkpoint seleccionado en el desplegable de la web.
        $modeloCheckpoint = trim(
            (string) ($datos['modeloCheckpoint'] ?? '')
        );

        if ($modeloCheckpoint === '') {
            throw new InvalidArgumentException(
                'Debes seleccionar un checkpoint.'
            );
        }

        // Consultar los checkpoints disponibles en ComfyUI.
        $modelosDisponibles = $this->comfyUI->getCheckpointModels();

        // Comprobar que el modelo recibido existe realmente.
        if (!in_array($modeloCheckpoint, $modelosDisponibles, true)) {
            throw new InvalidArgumentException(
                'El checkpoint seleccionado no está disponible en ComfyUI.'
            );
        }

        if (!in_array($sampler, self::SAMPLERS, true)) {
            throw new InvalidArgumentException('Sampler no válido.');
        }

        if (!in_array($scheduler, self::SCHEDULERS, true)) {
            throw new InvalidArgumentException('Scheduler no válido.');
        }

        if (!in_array($controlSemilla, self::SEED_CONTROLS, true)) {
            throw new InvalidArgumentException('Control de semilla no válido.');
        }

        // Nombre opcional para el archivo generado.
        $nombreGuardar = trim((string) ($datos['NombreGuardar'] ?? 'imagen'));

        // Evitar caracteres problemáticos en el prefijo de ComfyUI.
        $nombreGuardar = preg_replace(
            '/[^a-zA-Z0-9_\-]/',
            '_',
            $nombreGuardar
        ) ?: 'imagen';

        return [
            'prompt_principal' => $promptPrincipal,
            'prompt_negativo'  => $promptNegativo,
            'semilla'          => $semilla,
            'pasos'            => $pasos,
            'cfg'              => $cfg,
            'denoise'          => $denoise,
            'ancho'             => $ancho,
            'alto'              => $alto,
            'sampler'           => $sampler,
            'scheduler'         => $scheduler,
            'control_semilla'   => $controlSemilla,
            'modelo_checkpoint' => $modeloCheckpoint,
            'nombre_guardar'    => $nombreGuardar,
        ];
    }

    /**
     * Lee el JSON original y devuelve su contenido como array.
     */
    private function cargarWorkflow(): array
    {
        if (!is_file($this->workflowPath) || !is_readable($this->workflowPath)) {
            throw new RuntimeException(
                'No se encuentra el workflow: ' . $this->workflowPath
            );
        }

        $contenido = file_get_contents($this->workflowPath);

        if ($contenido === false) {
            throw new RuntimeException(
                'No se pudo leer el archivo del workflow.'
            );
        }

        try {
            $workflow = json_decode(
                $contenido,
                true,
                512,
                JSON_THROW_ON_ERROR
            );
        } catch (JsonException $exception) {
            throw new RuntimeException(
                'El archivo del workflow contiene JSON no válido.',
                0,
                $exception
            );
        }

        if (!is_array($workflow)) {
            throw new RuntimeException(
                'La estructura del workflow no es válida.'
            );
        }

        return $workflow;
    }

    /**
     * Modifica los nodos del workflow en memoria.
     *
     * No escribe ni modifica el JSON original.
     */
    private function prepararWorkflow(
        array $workflow,
        array $datos
    ): array {
        // Comprobar que existen los nodos necesarios.
        foreach (['7', '10', '11', '12', '13', '15'] as $nodo) {
            if (!isset($workflow[$nodo]['inputs'])) {
                throw new RuntimeException(
                    'Falta el nodo ' . $nodo . ' en el workflow.'
                );
            }
        }

        // Nodo 15: modelo checkpoint seleccionado.
        $workflow['15']['inputs']['ckpt_name'] =
            $datos['modelo_checkpoint'];

        // Nodo 7: nombre del archivo generado.
        $workflow['7']['inputs']['filename_prefix'] =
            $datos['nombre_guardar'];

        // Nodo 10: prompt positivo.
        $workflow['10']['inputs']['text'] =
            $datos['prompt_principal'];

        // Nodo 11: prompt negativo.
        $workflow['11']['inputs']['text'] =
            $datos['prompt_negativo'];

        // Nodo 12: parámetros del KSampler.
        $workflow['12']['inputs']['seed'] =
            $datos['semilla'];

        $workflow['12']['inputs']['control_after_generate'] =
            $datos['control_semilla'];

        $workflow['12']['inputs']['steps'] =
            $datos['pasos'];

        $workflow['12']['inputs']['cfg'] =
            $datos['cfg'];

        $workflow['12']['inputs']['sampler_name'] =
            $datos['sampler'];

        $workflow['12']['inputs']['scheduler'] =
            $datos['scheduler'];

        $workflow['12']['inputs']['denoise'] =
            $datos['denoise'];

        // Nodo 13: dimensiones de la imagen.
        $workflow['13']['inputs']['width'] =
            $datos['ancho'];

        $workflow['13']['inputs']['height'] =
            $datos['alto'];

        return $workflow;
    }
}
