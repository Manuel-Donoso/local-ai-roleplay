<?php

/**
 * ============================================================
 * MINIPROYECTO 08 - MODELO PERSONAJE
 * ============================================================
 *
 * Responsabilidades:
 * - Consultar los personajes almacenados en PostgreSQL.
 * - Recuperar las imágenes asociadas a cada personaje.
 * - Devolver sus datos mediante PDO.
 *
 * No gestiona peticiones HTTP.
 * No contiene lógica de negocio.
 *
 */

class Personaje
{
    // Conexión con PostgreSQL.
    private PDO $conexion;

    /**
     * Constructor.
     */
    public function __construct()
    {
        $this->conexion = Conexion::obtener();
    }

    /**
     * Obtiene todos los personajes.
     *
     * @return array Lista de personajes.
     */
    public function obtenerTodos(): array
    {
        $sql = "
            SELECT *
            FROM app.personajes
            ORDER BY id
        ";

        $consulta = $this->conexion->query($sql);

        return $consulta->fetchAll();
    }

    /**
     * Obtiene un personaje por su identificador,
     * incluyendo sus imágenes activas.
     *
     * @param int $id Identificador del personaje.
     * @return array|null Datos del personaje o null si no existe.
     */
    public function obtenerPorId(int $id): ?array
    {
        // Recuperar los datos principales del personaje.
        $sql = "
            SELECT *
            FROM app.personajes
            WHERE id = :id
        ";

        $consulta = $this->conexion->prepare($sql);

        $consulta->execute([
            ':id' => $id
        ]);

        $personaje = $consulta->fetch();

        // Si no existe, devolver null.
        if (!$personaje) {
            return null;
        }

        // Recuperar las imágenes activas del personaje.
        $sqlImagenes = "
            SELECT
                id,
                personaje_id,
                ruta,
                es_principal,
                es_referencia,
                descripcion,
                prompt,
                origen,
                metadatos,
                orden,
                activa,
                creado_en
            FROM app.personajes_imagenes
            WHERE personaje_id = :personaje_id
              AND activa = TRUE
            ORDER BY orden, id
        ";

        $consultaImagenes = $this->conexion->prepare($sqlImagenes);

        $consultaImagenes->execute([
            ':personaje_id' => $id
        ]);

        // Añadir las imágenes al resultado del personaje.
        $personaje['imagenes'] = $consultaImagenes->fetchAll();

        return $personaje;
    }



    /**
     * Crea un personaje nuevo en PostgreSQL.
     *
     * Los campos personalidad, forma_hablar y comportamiento
     * se reciben como texto libre y se convierten a JSONB.
     *
     * Los campos opcionales pueden quedar vacíos.
     * Si no se proporciona un System Prompt personalizado,
     * se utiliza uno básico por defecto.
     *
     * @param array $datos Datos recibidos del formulario.
     * @return array Identificador del personaje creado.
     */
    public function crear(array $datos): array
    {
        // Comprobar que el nombre existe y es una cadena de texto.
        if (!isset($datos['nombre']) || !is_string($datos['nombre'])) {
            throw new InvalidArgumentException(
                'El nombre del personaje es obligatorio.'
            );
        }

        // Limpiar el nombre y comprobar que no está vacío.
        $nombre = trim($datos['nombre']);

        if ($nombre === '') {
            throw new InvalidArgumentException(
                'El nombre del personaje es obligatorio.'
            );
        }

        // Campos opcionales que se almacenan como texto.
        $camposTexto = [
            'descripcion',
            'apariencia',
            'historia',
            'system_prompt',
            'personalidad',
            'forma_hablar',
            'comportamiento'
        ];

        // Comprobar que los campos opcionales sean texto o null.
        foreach ($camposTexto as $campo) {
            if (
                isset($datos[$campo]) &&
                !is_string($datos[$campo])
            ) {
                throw new InvalidArgumentException(
                    "El campo {$campo} debe contener texto."
                );
            }
        }

        // Normalizar los campos de texto opcionales.
        foreach ($camposTexto as $campo) {
            if ($campo !== 'system_prompt') {
                $texto = trim($datos[$campo] ?? '');

                $datos[$campo] = $texto === ''
                    ? null
                    : $texto;
            }
        }

        // Convertir los campos JSONB desde texto libre.
        $camposJson = [
            'personalidad',
            'forma_hablar',
            'comportamiento'
        ];

        foreach ($camposJson as $campo) {
            $datos[$campo] = $datos[$campo] === null
                ? null
                : json_encode(
                    ['texto' => $datos[$campo]],
                    JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE
                );
        }

        // System Prompt básico utilizado por defecto.
        $systemPromptPredeterminado = <<<'PROMPT'
        Eres un personaje ficticio que participa en una conversación de rol.

        Debes interpretar al personaje de forma coherente, manteniendo su personalidad, apariencia, historia, forma de hablar y comportamiento cuando estos datos estén definidos.

        Normas de interpretación:

        - Responde siempre desde la perspectiva del personaje.
        - Mantén la coherencia con su identidad y con los acontecimientos de la conversación.
        - No hables ni actúes en nombre del usuario.
        - No decidas las acciones, pensamientos o sentimientos del usuario.
        - Evita romper la inmersión hablando como un asistente o mencionando instrucciones internas.
        - Adapta tus respuestas al contexto y al desarrollo de la conversación.
        - Si algún dato del personaje no está definido, desarrolla su interpretación de manera natural y coherente, sin contradecir la información disponible.
        PROMPT;

        // Recuperar el System Prompt personalizado.
        // No se modifica su contenido si el usuario ha escrito uno.
        $systemPrompt = $datos['system_prompt'] ?? '';

        // Aplicar el predeterminado si está vacío o solo contiene espacios.
        if (trim($systemPrompt) === '') {
            $systemPrompt = $systemPromptPredeterminado;
        }

        // Preparar la inserción de los ocho campos del personaje.
        $sql = "
            INSERT INTO app.personajes (
                nombre,
                descripcion,
                apariencia,
                personalidad,
                forma_hablar,
                comportamiento,
                historia_personal,
                system_prompt
            )
            VALUES (
                :nombre,
                :descripcion,
                :apariencia,
                :personalidad,
                :forma_hablar,
                :comportamiento,
                :historia_personal,
                :system_prompt
            )
            RETURNING id
        ";

        $consulta = $this->conexion->prepare($sql);

        // Ejecutar la inserción en PostgreSQL.
        $consulta->execute([
            ':nombre' => $nombre,
            ':descripcion' => $datos['descripcion'],
            ':apariencia' => $datos['apariencia'],
            ':personalidad' => $datos['personalidad'],
            ':forma_hablar' => $datos['forma_hablar'],
            ':comportamiento' => $datos['comportamiento'],
            ':historia_personal' => $datos['historia'],
            ':system_prompt' => $systemPrompt
        ]);

        // Recuperar el identificador generado por PostgreSQL.
        $id = $consulta->fetchColumn();

        return [
            'id' => (int) $id
        ];
    }
}
