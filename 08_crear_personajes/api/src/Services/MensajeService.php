<?php

/**
 * ============================================================
 * MINIPROYECTO 08 - SERVICIO MENSAJE
 * ============================================================
 *
 * Gestiona el procesamiento de los mensajes de una conversación.
 *
 * Responsabilidades:
 * - Comprobar que una conversación existe y está activa.
 * - Guardar mensajes en PostgreSQL.
 * - Recuperar los últimos mensajes de una conversación.
 * - Construir el contexto para Ollama.
 * - Enviar el contexto al modelo.
 * - Guardar la respuesta del personaje.
 *
 * PostgreSQL es la fuente de verdad del historial.
 */
class MensajeService
{
    private Mensaje $mensaje;
    private OllamaService $ollama;
    private MemoriaService $memoria;

    /**
     * Inicializa los modelos y servicios.
     */
    public function __construct()
    {
        $this->mensaje = new Mensaje();
        $this->ollama = new OllamaService();
        $this->memoria = new MemoriaService();
    }

    /**
     * Comprueba que una conversación existe y está activa.
     *
     * @param int $conversacionId
     * @return array
     *
     * @throws InvalidArgumentException
     * @throws RuntimeException
     */
    public function obtenerConversacionActiva(int $conversacionId): array
    {
        if ($conversacionId <= 0) {
            throw new InvalidArgumentException(
                'El identificador de conversación no es válido.'
            );
        }

        $conversacion = $this->mensaje->obtenerConversacion(
            $conversacionId
        );

        if ($conversacion === null) {
            throw new RuntimeException(
                'La conversación no existe o no está activa.'
            );
        }

        return $conversacion;
    }

    /**
     * Guarda un mensaje en una conversación.
     *
     * @param int $conversacionId
     * @param string $emisorTipo usuario|personaje
     * @param string $contenido
     * @param string $tipoContenido dialogo|descripcion|accion
     * @return array
     */
    public function guardarMensaje(
        int $conversacionId,
        string $emisorTipo,
        string $contenido,
        string $tipoContenido = 'dialogo'
    ): array {
        // Comprobar que la conversación está activa.
        $this->obtenerConversacionActiva($conversacionId);

        // Delegar el guardado en el modelo.
        return $this->mensaje->guardar(
            $conversacionId,
            $emisorTipo,
            $contenido,
            $tipoContenido
        );
    }


    /**
     * Recupera los últimos mensajes de una conversación.
     *
     * Los devuelve en orden cronológico:
     * del más antiguo al más reciente.
     *
     * @param int $conversacionId
     * @param int $limite
     * @return array
     */
    public function obtenerUltimosMensajes(
        int $conversacionId,
        int $limite = 12
    ): array {
        if ($limite <= 0) {
            throw new InvalidArgumentException(
                'El límite de mensajes debe ser mayor que cero.'
            );
        }

        // Comprobar que la conversación está activa.
        $this->obtenerConversacionActiva($conversacionId);

        // Recuperar los mensajes desde PostgreSQL.
        return $this->mensaje->obtenerUltimos(
            $conversacionId,
            $limite
        );
    }



    /**
     * Recupera mensajes anteriores a uno ya cargado.
     *
     * @param int $conversacionId
     * @param int $antesDeId ID del mensaje más antiguo visible.
     * @param int $limite Número máximo de mensajes.
     * @return array
     */
    public function obtenerMensajesAnteriores(
        int $conversacionId,
        int $antesDeId,
        int $limite = 10
    ): array {
        if ($antesDeId <= 0) {
            throw new InvalidArgumentException(
                'El identificador del mensaje no es válido.'
            );
        }

        if ($limite <= 0) {
            throw new InvalidArgumentException(
                'El límite de mensajes debe ser mayor que cero.'
            );
        }

        // Comprobar que la conversación está activa.
        $this->obtenerConversacionActiva($conversacionId);

        // Recuperar los mensajes anteriores desde PostgreSQL.
        return $this->mensaje->obtenerAnteriores(
            $conversacionId,
            $antesDeId,
            $limite
        );
    }

    /**
     * Procesa un mensaje completo del usuario.
     *
     * Flujo:
     * 1. Comprueba la conversación.
     * 2. Guarda el mensaje del usuario.
     * 3. Lee la configuración del personaje.
     * 4. Recupera los últimos mensajes.
     * 5. Construye el contexto para Ollama.
     * 6. Solicita una respuesta al modelo.
     * 7. Guarda la respuesta del personaje.
     *
     * El mensaje del usuario se guarda antes de llamar a Ollama.
     * Si Ollama falla, el mensaje permanece en PostgreSQL.
     *
     * @param int $conversacionId
     * @param string $contenido
     * @return array
     *
     * @throws InvalidArgumentException
     * @throws RuntimeException
     */
    public function procesarMensaje(
        int $conversacionId,
        string $contenido
    ): array {
        // ----------------------------------------------------
        // 1. Comprobar que la conversación está activa.
        // ----------------------------------------------------

        $conversacion = $this->obtenerConversacionActiva(
            $conversacionId
        );

        // ----------------------------------------------------
        // 2. Guardar primero el mensaje del usuario.
        // ----------------------------------------------------

        $mensajeUsuario = $this->mensaje->guardar(
            $conversacionId,
            'usuario',
            $contenido,
            'dialogo'
        );

        // ----------------------------------------------------
        // 3. Leer la configuración del personaje.
        // ----------------------------------------------------

        $configuracion = $conversacion['configuracion'] ?? [];

        // PostgreSQL puede devolver JSONB como texto.
        if (is_string($configuracion)) {
            try {
                $configuracion = json_decode(
                    $configuracion,
                    true,
                    512,
                    JSON_THROW_ON_ERROR
                );
            } catch (JsonException $e) {
                throw new RuntimeException(
                    'No se pudo interpretar la configuración del personaje.',
                    0,
                    $e
                );
            }
        }

        if (!is_array($configuracion)) {
            throw new RuntimeException(
                'La configuración del personaje no es válida.'
            );
        }

        // Modelo configurado para este personaje.
        $modelo = trim(
            (string) ($configuracion['modelo'] ?? '')
        );

        if ($modelo === '') {
            throw new RuntimeException(
                'El personaje no tiene un modelo de Ollama configurado.'
            );
        }

        // Temperatura configurada para este personaje.
        $temperatura = filter_var(
            $configuracion['temperatura'] ?? 0.8,
            FILTER_VALIDATE_FLOAT
        );

        if (
            $temperatura === false ||
            $temperatura < 0 ||
            $temperatura > 2
        ) {
            throw new RuntimeException(
                'La temperatura del personaje no es válida. Debe estar entre 0 y 2.'
            );
        }

        // Número máximo de mensajes individuales que se enviarán.
        $limite = filter_var(
            $configuracion['mensajes_memoria_corta'] ?? 12,
            FILTER_VALIDATE_INT
        );

        if ($limite === false || $limite <= 0) {
            throw new RuntimeException(
                'El límite de memoria corta no es válido.'
            );
        }

        // ----------------------------------------------------
        // 4. Recuperar los últimos mensajes de PostgreSQL.
        // ----------------------------------------------------

        // El mensaje del usuario ya está guardado.
        // Por tanto, también estará incluido en estos últimos N.
        $historial = $this->mensaje->obtenerUltimos(
            $conversacionId,
            $limite
        );

        // ----------------------------------------------------
        // 5. Construir el contexto para Ollama.
        // ----------------------------------------------------

        $systemPrompt = trim(
            (string) ($conversacion['system_prompt'] ?? '')
        );

        if ($systemPrompt === '') {
            throw new RuntimeException(
                'El personaje no tiene un prompt de sistema configurado.'
            );
        }

        $mensajesOllama = [
            [
                'role' => 'system',
                'content' => $systemPrompt
            ]
        ];

        // Convertir los emisores de PostgreSQL
        // a los roles que entiende la API de Ollama.
        foreach ($historial as $mensaje) {
            $rol = $mensaje['emisor_tipo'] === 'usuario'
                ? 'user'
                : 'assistant';

            $mensajesOllama[] = [
                'role' => $rol,
                'content' => $mensaje['contenido']
            ];
        }

        // ----------------------------------------------------
        // 6. Enviar el contexto y las opciones a Ollama.
        // ----------------------------------------------------

        $resultadoOllama = $this->ollama->chat(
            $modelo,
            $mensajesOllama,
            [
                'temperature' => $temperatura
            ]
        );

        // Extraer el contenido de la respuesta.
        $respuesta = trim(
            (string) (
                $resultadoOllama['message']['content'] ?? ''
            )
        );

        if ($respuesta === '') {
            throw new RuntimeException(
                'Ollama no ha devuelto una respuesta válida.'
            );
        }

        // ----------------------------------------------------
        // 7. Guardar la respuesta del personaje.
        // ----------------------------------------------------

        $mensajePersonaje = $this->mensaje->guardar(
            $conversacionId,
            'personaje',
            $respuesta,
            'dialogo'
        );

        // ----------------------------------------------------
        // 8. Comprobar y generar las memorias.
        // ----------------------------------------------------

        try {
            // Intentar generar una memoria media.
            $this->memoria->procesarMemoriaMedia(
                (int) $conversacion['personaje_id'],
                $conversacionId,
                $modelo
            );
        } catch (Throwable $e) {
            error_log(
                'Error al generar memoria media: ' . $e->getMessage()
            );
        }

        try {
            // Intentar consolidar tres memorias medias
            // en memorias largas.
            $this->memoria->procesarMemoriaLarga(
                (int) $conversacion['personaje_id'],
                $modelo
            );
        } catch (Throwable $e) {
            error_log(
                'Error al generar memoria larga: ' . $e->getMessage()
            );
        }
        
        // ----------------------------------------------------
        // 9. Devolver el resultado.
        // ----------------------------------------------------

        return [
            'conversacion' => $conversacion,
            'mensaje_usuario' => $mensajeUsuario,
            'mensaje_personaje' => $mensajePersonaje
        ];
    }
}
