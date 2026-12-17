<?php

/**
 * ============================================================
 * MINIPROYECTO 07 - MODELO MEMORIA
 * ============================================================
 *
 * Gestiona el almacenamiento y recuperación de memorias.
 *
 * Tipos de memoria:
 *
 * - medio:
 *   Resúmenes asociados a una conversación concreta.
 *
 * - largo:
 *   Información permanente asociada a un personaje.
 *   Se comparte entre todas las conversaciones del personaje.
 *
 * Responsabilidades:
 * - Guardar memorias.
 * - Recuperar memorias medias.
 * - Recuperar memorias largas.
 * - Consultar memorias medias pendientes de procesar.
 * - Consultar el último mensaje incluido en un resumen.
 */

class Memoria
{
    /**
     * Categorías permitidas para las memorias largas.
     */
    public const CATEGORIAS_MEMORIA_LARGA = [
        'identidad',
        'preferencias',
        'relaciones',
        'acontecimientos',
        'acuerdos'
    ];

    /**
     * Conexión con PostgreSQL.
     */
    private PDO $conexion;

    /**
     * Constructor.
     *
     * Reutiliza la conexión PDO existente.
     */
    public function __construct()
    {
        $this->conexion = Conexion::obtener();
    }

    /**
     * Guarda una memoria media.
     *
     * La memoria queda vinculada a un personaje
     * y a una conversación concreta.
     */
    public function guardarMemoriaMedia(
        int $personajeId,
        int $conversacionId,
        string $contenido,
        int $mensajeDesdeId,
        int $mensajeHastaId,
        int $importancia = 5
    ): array {

        return $this->guardar(
            $personajeId,
            'medio',
            $contenido,
            $importancia,
            $conversacionId,
            $mensajeDesdeId,
            $mensajeHastaId
        );
    }

    /**
     * Guarda una memoria larga.
     *
     * La memoria pertenece al personaje y se comparte
     * entre todas sus conversaciones.
     *
     * Por tanto, conversacion_id queda en NULL.
     */
    public function guardarMemoriaLarga(
        int $personajeId,
        string $contenido,
        string $categoria,
        int $importancia = 5
    ): array {

        $categoria = strtolower(trim($categoria));

        if (!in_array(
            $categoria,
            self::CATEGORIAS_MEMORIA_LARGA,
            true
        )) {
            throw new InvalidArgumentException(
                'La categoría de la memoria larga no es válida.'
            );
        }

        return $this->guardar(
            $personajeId,
            'largo',
            $contenido,
            $importancia,
            null,
            null,
            null,
            $categoria
        );
    }

    /**
     * Guarda una memoria en PostgreSQL.
     *
     * Método interno compartido por los dos tipos.
     */
    private function guardar(
        int $personajeId,
        string $tipoMemoria,
        string $contenido,
        int $importancia,
        ?int $conversacionId,
        ?int $mensajeDesdeId,
        ?int $mensajeHastaId,
        ?string $categoria = null
    ): array {

        if ($personajeId <= 0) {
            throw new InvalidArgumentException(
                'El identificador del personaje no es válido.'
            );
        }

        if (trim($contenido) === '') {
            throw new InvalidArgumentException(
                'El contenido de la memoria no puede estar vacío.'
            );
        }

        if (!in_array($tipoMemoria, ['medio', 'largo'], true)) {
            throw new InvalidArgumentException(
                'El tipo de memoria no es válido.'
            );
        }

        if ($importancia < 1 || $importancia > 10) {
            throw new InvalidArgumentException(
                'La importancia debe estar entre 1 y 10.'
            );
        }

        if (
            $tipoMemoria === 'medio' &&
            (
                $conversacionId === null ||
                $mensajeDesdeId === null ||
                $mensajeHastaId === null
            )
        ) {
            throw new InvalidArgumentException(
                'La memoria media necesita conversación y rango de mensajes.'
            );
        }

        if (
            $tipoMemoria === 'medio' &&
            (
                $mensajeDesdeId <= 0 ||
                $mensajeHastaId < $mensajeDesdeId
            )
        ) {
            throw new InvalidArgumentException(
                'El rango de mensajes de la memoria no es válido.'
            );
        }

        $sql = "
            INSERT INTO app.memorias (
                personaje_id,
                conversacion_id,
                tipo_memoria,
                categoria,
                contenido,
                importancia,
                mensaje_desde_id,
                mensaje_hasta_id
            )
            VALUES (
                :personaje_id,
                :conversacion_id,
                :tipo_memoria,
                :categoria,
                :contenido,
                :importancia,
                :mensaje_desde_id,
                :mensaje_hasta_id
            )
            RETURNING *
        ";

        $consulta = $this->conexion->prepare($sql);

        $consulta->execute([
            ':personaje_id' => $personajeId,
            ':conversacion_id' => $conversacionId,
            ':tipo_memoria' => $tipoMemoria,
            ':categoria' => $categoria,
            ':contenido' => trim($contenido),
            ':importancia' => $importancia,
            ':mensaje_desde_id' => $mensajeDesdeId,
            ':mensaje_hasta_id' => $mensajeHastaId
        ]);

        return $consulta->fetch();
    }

    /**
     * Recupera las memorias medias de una conversación.
     *
     * Devuelve los resúmenes en orden cronológico.
     */
    public function obtenerMemoriasMedias(
        int $personajeId,
        int $conversacionId
    ): array {

        $sql = "
            SELECT *
            FROM app.memorias
            WHERE personaje_id = :personaje_id
              AND conversacion_id = :conversacion_id
              AND tipo_memoria = 'medio'
            ORDER BY mensaje_desde_id ASC, id ASC
        ";

        $consulta = $this->conexion->prepare($sql);

        $consulta->execute([
            ':personaje_id' => $personajeId,
            ':conversacion_id' => $conversacionId
        ]);

        return $consulta->fetchAll();
    }

    /**
     * Recupera todas las memorias largas de un personaje.
     *
     * Se comparten entre todas sus conversaciones.
     */
    public function obtenerMemoriasLargas(
        int $personajeId
    ): array {

        $sql = "
            SELECT *
            FROM app.memorias
            WHERE personaje_id = :personaje_id
              AND tipo_memoria = 'largo'
              AND conversacion_id IS NULL
            ORDER BY importancia DESC, creado_en DESC
        ";

        $consulta = $this->conexion->prepare($sql);

        $consulta->execute([
            ':personaje_id' => $personajeId
        ]);

        return $consulta->fetchAll();
    }


    /**
     * Actualiza una memoria larga de un personaje.
     *
     * Comprueba que la memoria:
     * - Existe.
     * - Pertenece al personaje indicado.
     * - Es de tipo largo.
     * - No pertenece a ninguna conversación.
     */
    public function actualizarMemoriaLarga(
        int $personajeId,
        int $memoriaId,
        string $contenido,
        string $categoria,
        int $importancia
    ): ?array {

        if ($personajeId <= 0 || $memoriaId <= 0) {
            throw new InvalidArgumentException(
                'Los identificadores no son válidos.'
            );
        }

        if (trim($contenido) === '') {
            throw new InvalidArgumentException(
                'El contenido no puede estar vacío.'
            );
        }

        $categoria = strtolower(trim($categoria));

        if (!in_array(
            $categoria,
            self::CATEGORIAS_MEMORIA_LARGA,
            true
        )) {
            throw new InvalidArgumentException(
                'La categoría de memoria no es válida.'
            );
        }

        if ($importancia < 1 || $importancia > 10) {
            throw new InvalidArgumentException(
                'La importancia debe estar entre 1 y 10.'
            );
        }

        $sql = "
            UPDATE app.memorias
            SET
                contenido = :contenido,
                categoria = :categoria,
                importancia = :importancia
            WHERE id = :memoria_id
              AND personaje_id = :personaje_id
              AND tipo_memoria = 'largo'
              AND conversacion_id IS NULL
            RETURNING *
        ";

        $consulta = $this->conexion->prepare($sql);

        $consulta->execute([
            ':contenido' => trim($contenido),
            ':categoria' => $categoria,
            ':importancia' => $importancia,
            ':memoria_id' => $memoriaId,
            ':personaje_id' => $personajeId
        ]);

        $resultado = $consulta->fetch(PDO::FETCH_ASSOC);

        return $resultado ?: null;
    }



    /**
     * Elimina una memoria larga de un personaje.
     *
     * Solo permite eliminar memorias largas independientes,
     * no memorias medias ni recuerdos de otros personajes.
     */
    public function eliminarMemoriaLarga(
        int $personajeId,
        int $memoriaId
    ): bool {

        if ($personajeId <= 0 || $memoriaId <= 0) {
            throw new InvalidArgumentException(
                'Los identificadores deben ser válidos.'
            );
        }

        $sql = "
            DELETE FROM app.memorias
            WHERE id = :memoria_id
              AND personaje_id = :personaje_id
              AND tipo_memoria = 'largo'
              AND conversacion_id IS NULL
            RETURNING id
        ";

        $consulta = $this->conexion->prepare($sql);

        $consulta->execute([
            ':memoria_id' => $memoriaId,
            ':personaje_id' => $personajeId
        ]);

        return $consulta->fetch(PDO::FETCH_ASSOC) !== false;
    }




    /**
     * Recupera memorias medias pendientes de procesar.
     *
     * Busca en todas las conversaciones del personaje.
     *
     * Una memoria se considera procesada cuando existe
     * al menos un registro asociado en la tabla
     * memoria_media_procesada.
     *
     * Las memorias se recuperan de más antigua a más reciente.
     */
    public function obtenerMemoriasMediasPendientes(
        int $personajeId,
        int $limite = 3
    ): array {

        if ($personajeId <= 0) {
            throw new InvalidArgumentException(
                'El identificador del personaje no es válido.'
            );
        }

        if ($limite <= 0) {
            throw new InvalidArgumentException(
                'El límite de memorias debe ser mayor que cero.'
            );
        }

        $sql = "
            SELECT m.*
            FROM app.memorias m
            WHERE m.personaje_id = :personaje_id
              AND m.tipo_memoria = 'medio'
              AND NOT EXISTS (
                  SELECT 1
                  FROM app.memoria_media_procesada p
                  WHERE p.memoria_media_id = m.id
                    AND p.personaje_id = m.personaje_id
              )
            ORDER BY m.id ASC
            LIMIT :limite
        ";

        $consulta = $this->conexion->prepare($sql);

        $consulta->bindValue(
            ':personaje_id',
            $personajeId,
            PDO::PARAM_INT
        );

        $consulta->bindValue(
            ':limite',
            $limite,
            PDO::PARAM_INT
        );

        $consulta->execute();

        return $consulta->fetchAll();
    }



    /**
     * Obtiene el último mensaje incluido en una memoria media.
     *
     * Si todavía no hay resúmenes, devuelve 0.
     */
    public function obtenerUltimoMensajeResumido(
        int $personajeId,
        int $conversacionId
    ): int {

        $sql = "
            SELECT COALESCE(MAX(mensaje_hasta_id), 0)
            FROM app.memorias
            WHERE personaje_id = :personaje_id
              AND conversacion_id = :conversacion_id
              AND tipo_memoria = 'medio'
        ";

        $consulta = $this->conexion->prepare($sql);

        $consulta->execute([
            ':personaje_id' => $personajeId,
            ':conversacion_id' => $conversacionId
        ]);

        return (int) $consulta->fetchColumn();
    }

    /**
     * Guarda una consolidación completa de memoria larga.
     *
     * Crea o actualiza memorias largas y registra las relaciones
     * con las memorias medias que han contribuido a ellas.
     *
     * Todas las operaciones se ejecutan dentro de una única
     * transacción para evitar consolidaciones incompletas.
     */
    public function guardarConsolidacionMemoriaLarga(
        int $personajeId,
        array $memoriasMediasIds,
        array $operaciones,
        array $memoriasLargasOriginales
    ): array {

        if ($personajeId <= 0) {
            throw new InvalidArgumentException(
                'El identificador del personaje no es válido.'
            );
        }

        if (!array_is_list($memoriasMediasIds)) {
            throw new InvalidArgumentException(
                'La lista de memorias medias no es válida.'
            );
        }

        if (count($memoriasMediasIds) !== 3) {
            throw new InvalidArgumentException(
                'La consolidación necesita exactamente tres memorias medias.'
            );
        }

        foreach ($memoriasMediasIds as $id) {
            if (!is_int($id) || $id <= 0) {
                throw new InvalidArgumentException(
                    'Los identificadores de memorias medias no son válidos.'
                );
            }
        }

        $memoriasMediasIds = array_values(
            array_unique($memoriasMediasIds)
        );

        if (count($memoriasMediasIds) !== 3) {
            throw new InvalidArgumentException(
                'Las tres memorias medias deben tener IDs diferentes.'
            );
        }

        sort($memoriasMediasIds);

        if (!array_is_list($operaciones)) {
            throw new InvalidArgumentException(
                'Las operaciones de consolidación no son válidas.'
            );
        }

        if (!array_is_list($memoriasLargasOriginales)) {
            throw new InvalidArgumentException(
                'La lista de memorias largas originales no es válida.'
            );
        }

        $idsMemoriasLargasOriginales = [];
        $memoriasLargasOriginalesPorId = [];

        foreach ($memoriasLargasOriginales as $memoria) {
            if (
                !is_array($memoria)
                || count($memoria) !== 4
                || !isset(
                    $memoria['id'],
                    $memoria['categoria'],
                    $memoria['contenido'],
                    $memoria['importancia']
                )
            ) {
                throw new InvalidArgumentException(
                    'La estructura de una memoria larga original no es válida.'
                );
            }

            if (
                !is_int($memoria['id'])
                || $memoria['id'] <= 0
                || !is_string($memoria['categoria'])
                || !in_array(
                    $memoria['categoria'],
                    self::CATEGORIAS_MEMORIA_LARGA,
                    true
                )
                || !is_string($memoria['contenido'])
                || trim($memoria['contenido']) === ''
                || !is_int($memoria['importancia'])
                || $memoria['importancia'] < 1
                || $memoria['importancia'] > 10
            ) {
                throw new InvalidArgumentException(
                    'Los datos de una memoria larga original no son válidos.'
                );
            }

            if (in_array(
                $memoria['id'],
                $idsMemoriasLargasOriginales,
                true
            )) {
                throw new InvalidArgumentException(
                    'Hay identificadores duplicados en las memorias largas originales.'
                );
            }

            $idsMemoriasLargasOriginales[] = $memoria['id'];
            $memoriasLargasOriginalesPorId[$memoria['id']] = $memoria;
        }

        $memoriasMediasProcesadas = [];
        $memoriasLargasGuardadas = [];
        $relacionesGuardadas = [];

        $memoriasLargasActualizadas = [];

        try {
            $this->conexion->beginTransaction();
            // Bloquear el personaje para evitar consolidaciones simultáneas.
            // Solo se permite una consolidación activa por personaje.
            $sqlPersonaje = "
                SELECT id
                FROM app.personajes
                WHERE id = :personaje_id
                FOR UPDATE
            ";

            $consulta = $this->conexion->prepare($sqlPersonaje);

            $consulta->execute([
                ':personaje_id' => $personajeId
            ]);

            if ($consulta->fetchColumn() === false) {
                throw new RuntimeException(
                    'El personaje de la consolidación no existe.'
                );
            }

            // Crear parámetros individuales para las tres memorias.
            $marcadores = [];
            $parametros = [
                ':personaje_id' => $personajeId
            ];

            foreach ($memoriasMediasIds as $indice => $id) {
                $marcador = ':media_' . $indice;

                $marcadores[] = $marcador;
                $parametros[$marcador] = $id;
            }

            $listaMarcadores = implode(', ', $marcadores);

            // Comprobar que las tres memorias medias pertenecen
            // al personaje y bloquearlas durante la operación.
            $sqlMedias = "
                SELECT id
                FROM app.memorias
                WHERE id IN ($listaMarcadores)
                  AND personaje_id = :personaje_id
                  AND tipo_memoria = 'medio'
                ORDER BY id
                FOR UPDATE
            ";

            $consulta = $this->conexion->prepare($sqlMedias);
            $consulta->execute($parametros);

            $mediasEncontradas = array_map(
                'intval',
                $consulta->fetchAll(PDO::FETCH_COLUMN)
            );

            sort($mediasEncontradas);

            if ($mediasEncontradas !== $memoriasMediasIds) {
                throw new RuntimeException(
                    'Alguna memoria media no existe o no pertenece al personaje.'
                );
            }

            // Comprobar que ninguna memoria media ya fue procesada.
            $sqlPendientes = "
                SELECT 1
                FROM app.memoria_media_procesada
                WHERE memoria_media_id IN ($listaMarcadores)
                  AND personaje_id = :personaje_id
                LIMIT 1
            ";

            $consulta = $this->conexion->prepare($sqlPendientes);
            $consulta->execute($parametros);

            if ($consulta->fetchColumn() !== false) {
                throw new RuntimeException(
                    'Alguna memoria media ya ha sido procesada.'
                );
            }

                        // Comprobar que las memorias largas originales
            // no han cambiado desde que se consultaron.
            if (!empty($idsMemoriasLargasOriginales)) {

                $marcadoresLargas = [];
                $parametrosLargas = [
                    ':personaje_id' => $personajeId
                ];

                foreach (
                    $idsMemoriasLargasOriginales as $indice => $id
                ) {
                    $marcador = ':larga_' . $indice;

                    $marcadoresLargas[] = $marcador;
                    $parametrosLargas[$marcador] = $id;
                }

                $listaMarcadoresLargas = implode(
                    ', ',
                    $marcadoresLargas
                );

                // Recuperar y bloquear las memorias largas originales.
                $sqlLargas = "
                    SELECT
                        id,
                        categoria,
                        contenido,
                        importancia
                    FROM app.memorias
                    WHERE id IN ($listaMarcadoresLargas)
                      AND personaje_id = :personaje_id
                      AND tipo_memoria = 'largo'
                      AND conversacion_id IS NULL
                    ORDER BY id
                    FOR UPDATE
                ";

                $consulta = $this->conexion->prepare($sqlLargas);
                $consulta->execute($parametrosLargas);

                $largasActuales = $consulta->fetchAll(
                    PDO::FETCH_ASSOC
                );

                // Si falta alguna memoria original, cancelar.
                if (
                    count($largasActuales)
                    !== count($memoriasLargasOriginales)
                ) {
                    throw new RuntimeException(
                        'Las memorias largas originales han cambiado o ya no existen.'
                    );
                }

                // Preparar las memorias originales por su ID.
                $originalesPorId = [];

                foreach ($memoriasLargasOriginales as $original) {
                    $originalesPorId[$original['id']] = $original;
                }

                // Comparar los datos actuales con los originales.
                foreach ($largasActuales as $actual) {

                    $id = (int) $actual['id'];
                    $original = $originalesPorId[$id] ?? null;

                    if (
                        $original === null
                        || $actual['categoria'] !== $original['categoria']
                        || $actual['contenido'] !== $original['contenido']
                        || (int) $actual['importancia']
                            !== $original['importancia']
                    ) {
                        throw new RuntimeException(
                            'Una memoria larga ha cambiado durante la consolidación. Es necesario volver a procesar las memorias medias.'
                        );
                    }
                }
            }
            // Preparar las relaciones de cada memoria media.
            $relaciones = [];

            foreach ($memoriasMediasIds as $id) {
                $relaciones[$id] = [];
            }

            // Procesar las operaciones de creación y actualización.
            foreach ($operaciones as $operacion) {

                if (!is_array($operacion)) {
                    throw new InvalidArgumentException(
                        'Una operación de consolidación no es válida.'
                    );
                }

                $accion = $operacion['accion'] ?? null;
                $categoria = $operacion['categoria'] ?? null;
                $contenido = $operacion['contenido'] ?? null;
                $importancia = $operacion['importancia'] ?? 5;
                $mediasIds = $operacion['memorias_medias_ids'] ?? null;

                if (
                    !is_string($accion) ||
                    !in_array($accion, ['crear', 'actualizar'], true)
                ) {
                    throw new InvalidArgumentException(
                        'La acción de memoria larga no es válida.'
                    );
                }

                // Validar los campos permitidos según la operación.
                $camposPermitidos = [
                    'accion',
                    'categoria',
                    'contenido',
                    'importancia',
                    'memorias_medias_ids'
                ];

                if ($accion === 'actualizar') {
                    $camposPermitidos[] = 'id';
                }

                if (
                    array_diff(
                        array_keys($operacion),
                        $camposPermitidos
                    )
                ) {
                    throw new InvalidArgumentException(
                        'La operación contiene campos no permitidos.'
                    );
                }

                if (!is_string($categoria)) {
                    throw new InvalidArgumentException(
                        'La categoría de memoria larga no es válida.'
                    );
                }

                $categoria = strtolower(trim($categoria));

                if (!in_array(
                    $categoria,
                    self::CATEGORIAS_MEMORIA_LARGA,
                    true
                )) {
                    throw new InvalidArgumentException(
                        'La categoría de memoria larga no es válida.'
                    );
                }

                if (!is_string($contenido)) {
                    throw new InvalidArgumentException(
                        'El contenido de la memoria larga no es válido.'
                    );
                }

                $contenido = trim($contenido);

                if ($contenido === '') {
                    throw new InvalidArgumentException(
                        'El contenido de la memoria larga está vacío.'
                    );
                }

                if (
                    !is_int($importancia) ||
                    $importancia < 1 ||
                    $importancia > 10
                ) {
                    throw new InvalidArgumentException(
                        'La importancia debe estar entre 1 y 10.'
                    );
                }

                if (
                    !is_array($mediasIds) ||
                    !array_is_list($mediasIds) ||
                    empty($mediasIds)
                ) {
                    throw new InvalidArgumentException(
                        'Cada memoria larga debe indicar sus memorias medias de origen.'
                    );
                }

                foreach ($mediasIds as $mediaId) {
                    if (
                        !is_int($mediaId) ||
                        !in_array($mediaId, $memoriasMediasIds, true)
                    ) {
                        throw new InvalidArgumentException(
                            'Una operación contiene un ID de memoria media desconocido.'
                        );
                    }
                }

                $mediasIds = array_values(
                    array_unique($mediasIds)
                );

                if ($accion === 'crear') {

                    $sql = "
                        INSERT INTO app.memorias (
                            personaje_id,
                            conversacion_id,
                            tipo_memoria,
                            categoria,
                            contenido,
                            importancia
                        )
                        VALUES (
                            :personaje_id,
                            NULL,
                            'largo',
                            :categoria,
                            :contenido,
                            :importancia
                        )
                        RETURNING *
                    ";

                    $consulta = $this->conexion->prepare($sql);

                    $consulta->execute([
                        ':personaje_id' => $personajeId,
                        ':categoria' => $categoria,
                        ':contenido' => $contenido,
                        ':importancia' => $importancia
                    ]);

                } else {

                    $memoriaId = $operacion['id'] ?? null;

                    if (!is_int($memoriaId) || $memoriaId <= 0) {
                        throw new InvalidArgumentException(
                            'El ID de la memoria larga que se actualizará no es válido.'
                        );
                    }

                    // Solo se pueden actualizar memorias largas
                    // que Ollama recibió como contexto original.
                    if (!in_array(
                        $memoriaId,
                        $idsMemoriasLargasOriginales,
                        true
                    )) {
                        throw new InvalidArgumentException(
                            'No se puede actualizar una memoria larga que no estaba incluida en el contexto original.'
                        );
                    }

                    // No permitir actualizar dos veces la misma memoria.
                    if (in_array(
                        $memoriaId,
                        $memoriasLargasActualizadas,
                        true
                    )) {
                        throw new InvalidArgumentException(
                            'Una memoria larga no puede actualizarse dos veces en la misma consolidación.'
                        );
                    }
                    // Recuperar la memoria original que recibió Ollama.
                    $memoriaOriginal = $memoriasLargasOriginalesPorId[$memoriaId];

                    // Rechazar actualizaciones que no introduzcan ningún cambio.
                    if (
                        $categoria === $memoriaOriginal['categoria']
                        && $contenido === $memoriaOriginal['contenido']
                        && $importancia === $memoriaOriginal['importancia']
                    ) {
                        throw new InvalidArgumentException(
                            'No se puede actualizar una memoria larga sin modificar sus datos.'
                        );
                    }
                    $memoriasLargasActualizadas[] = $memoriaId;

                    $sql = "
                        UPDATE app.memorias
                        SET
                            categoria = :categoria,
                            contenido = :contenido,
                            importancia = :importancia
                        WHERE id = :memoria_id
                          AND personaje_id = :personaje_id
                          AND tipo_memoria = 'largo'
                          AND conversacion_id IS NULL
                        RETURNING *
                    ";

                    $consulta = $this->conexion->prepare($sql);

                    $consulta->execute([
                        ':categoria' => $categoria,
                        ':contenido' => $contenido,
                        ':importancia' => $importancia,
                        ':memoria_id' => $memoriaId,
                        ':personaje_id' => $personajeId
                    ]);
                }

                $memoriaLarga = $consulta->fetch(PDO::FETCH_ASSOC);

                if (!$memoriaLarga) {
                    throw new RuntimeException(
                        'No se pudo guardar la memoria larga. Comprueba que existe y pertenece al personaje.'
                    );
                }

                $memoriaLarga['id'] = (int) $memoriaLarga['id'];

                $memoriasLargasGuardadas[] = $memoriaLarga;

                foreach ($mediasIds as $mediaId) {
                    $relaciones[$mediaId][] = $memoriaLarga['id'];
                }
            }

            // Registrar todas las memorias medias como procesadas.
            $sqlRelacion = "
                INSERT INTO app.memoria_media_procesada (
                    memoria_media_id,
                    memoria_larga_id,
                    personaje_id
                )
                VALUES (
                    :memoria_media_id,
                    :memoria_larga_id,
                    :personaje_id
                )
                RETURNING *
            ";

            foreach ($relaciones as $mediaId => $largasIds) {

                // Si no contribuyó a ninguna memoria larga,
                // se registra una única relación NULL.
                if (empty($largasIds)) {
                    $largasIds = [null];
                } else {
                    $largasIds = array_values(
                        array_unique($largasIds)
                    );
                }

                foreach ($largasIds as $largaId) {

                    $consulta = $this->conexion->prepare($sqlRelacion);

                    $consulta->execute([
                        ':memoria_media_id' => $mediaId,
                        ':memoria_larga_id' => $largaId,
                        ':personaje_id' => $personajeId
                    ]);

                    $relacion = $consulta->fetch(PDO::FETCH_ASSOC);

                    if (!$relacion) {
                        throw new RuntimeException(
                            'No se pudo registrar una relación de memoria.'
                        );
                    }

                    $relacionesGuardadas[] = $relacion;
                }

                $memoriasMediasProcesadas[] = $mediaId;
            }

            $this->conexion->commit();

            return [
                'memorias_medias_procesadas' => $memoriasMediasProcesadas,
                'memorias_largas' => $memoriasLargasGuardadas,
                'relaciones' => $relacionesGuardadas
            ];

        } catch (Throwable $e) {

            if ($this->conexion->inTransaction()) {
                $this->conexion->rollBack();
            }

            throw $e;
        }
    }
}
