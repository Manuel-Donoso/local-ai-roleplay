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
}
