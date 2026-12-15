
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
 * - Consultar el último mensaje incluido en un resumen.
 *
 */

class Memoria
{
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
     *
     * @return array Memoria guardada.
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
     *
     * @return array Memoria guardada.
     */
    public function guardarMemoriaLarga(
        int $personajeId,
        string $contenido,
        ?string $categoria = null,
        int $importancia = 5
    ): array {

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
     *
     * @return array Memoria guardada.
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
     *
     * @return array Lista de memorias medias.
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
     * Recupera las memorias largas de un personaje.
     *
     * No necesita conversacion_id porque estas memorias
     * son compartidas por todas las conversaciones.
     *
     * @return array Lista de memorias largas.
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
     * Obtiene el último mensaje incluido en una memoria media.
     *
     * Permite saber desde qué mensaje debemos continuar
     * cuando generemos el siguiente resumen.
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
