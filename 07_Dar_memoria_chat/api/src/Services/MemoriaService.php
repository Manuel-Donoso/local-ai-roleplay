<?php

/**
 * ============================================================
 * MINIPROYECTO 07 - SERVICIO DE MEMORIA
 * ============================================================
 *
 * Gestiona la generación automática de memorias.
 *
 * Responsabilidades:
 * - Comprobar los mensajes pendientes de resumir.
 * - Generar resúmenes mediante Ollama.
 * - Guardar las memorias utilizando el modelo Memoria.
 *
 * No realiza consultas SQL directamente.
 */
class MemoriaService
{
    private Memoria $memoria;
    private Mensaje $mensaje;
    private OllamaService $ollama;

    // Número mínimo de mensajes para generar una memoria media.
    private const UMBRAL_MEMORIA_MEDIA = 20;

    /**
     * Inicializa los modelos y servicios.
     */
    public function __construct()
    {
        $this->memoria = new Memoria();
        $this->mensaje = new Mensaje();
        $this->ollama = new OllamaService();
    }

    /**
     * Comprueba si hay mensajes suficientes y genera
     * una memoria media cuando corresponde.
     *
     * @param int $personajeId
     * @param int $conversacionId
     * @param string $modelo
     * @return array|null
     */
    public function procesarMemoriaMedia(
        int $personajeId,
        int $conversacionId,
        string $modelo
    ): ?array {

        if ($personajeId <= 0 || $conversacionId <= 0) {
            throw new InvalidArgumentException(
                'Los identificadores de memoria no son válidos.'
            );
        }

        $modelo = trim($modelo);

        if ($modelo === '') {
            throw new InvalidArgumentException(
                'Debes indicar un modelo de Ollama.'
            );
        }

        // 1. Consultar hasta qué mensaje hemos resumido.
        $ultimoMensajeResumido =
            $this->memoria->obtenerUltimoMensajeResumido(
                $personajeId,
                $conversacionId
            );

        // 2. Recuperar los mensajes pendientes.
        $mensajes = $this->mensaje->obtenerMensajesPendientesMemoria(
            $conversacionId,
            $ultimoMensajeResumido
        );

        // 3. Comprobar el umbral mínimo.
        if (count($mensajes) < self::UMBRAL_MEMORIA_MEDIA) {
            return null;
        }

        // 4. Identificar los límites del bloque.
        $mensajeDesdeId = (int) $mensajes[0]['id'];
        $mensajeHastaId = (int) $mensajes[count($mensajes) - 1]['id'];

        // 5. Preparar el contenido para Ollama.
        $conversacionTexto = '';

        foreach ($mensajes as $mensaje) {
            $emisor = $mensaje['emisor_tipo'] === 'usuario'
                ? 'Usuario'
                : 'Personaje';

            $conversacionTexto .=
                $emisor . ': ' . $mensaje['contenido'] . "\n\n";
        }

        // 6. Instrucciones para generar el resumen.
        $prompt = <<<PROMPT
Eres un sistema encargado de crear memorias para una conversación de rol.

Tu tarea es resumir la conversación proporcionada para que el personaje
pueda recordar posteriormente los acontecimientos importantes.

Conserva especialmente:
- Los acontecimientos relevantes.
- La información personal compartida.
- Las decisiones y acuerdos.
- Las relaciones entre los participantes.
- Los temas importantes tratados.
- Los detalles que puedan ser necesarios para continuar la conversación.

No inventes información.
No añadas acontecimientos que no aparezcan en la conversación.
Distingue claramente lo que ha dicho el usuario de lo que ha dicho el personaje.
Escribe el resumen en tercera persona y de forma clara y cronológica.

Devuelve únicamente el resumen, sin introducciones ni explicaciones.

CONVERSACIÓN:

$conversacionTexto
PROMPT;

        // 7. Solicitar el resumen a Ollama.
        $resultado = $this->ollama->chat(
            $modelo,
            [
                [
                    'role' => 'user',
                    'content' => $prompt
                ]
            ],
            [
                'temperature' => 0.2
            ]
        );

        $resumen = trim(
            (string) ($resultado['message']['content'] ?? '')
        );

        if ($resumen === '') {
            throw new RuntimeException(
                'Ollama no ha generado un resumen válido.'
            );
        }

        // 8. Guardar la memoria media.
        return $this->memoria->guardarMemoriaMedia(
            $personajeId,
            $conversacionId,
            $resumen,
            $mensajeDesdeId,
            $mensajeHastaId,
            5
        );
    }
}
