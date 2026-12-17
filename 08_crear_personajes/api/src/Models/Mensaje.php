<?php

/**
 * ============================================================
 * MINIPROYECTO 08 - MODELO MENSAJE
 * ============================================================
 *
 * Responsabilidades:
 * - Comprobar que una conversación existe y está activa.
 * - Obtener los datos de una conversación.
 * - Guardar mensajes en PostgreSQL.
 * - Recuperar el historial de una conversación.
 *
 * No gestiona peticiones HTTP.
 * No contiene lógica de Ollama.
 * No construye memorias.
 *
 */

class Mensaje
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
     * Obtiene una conversación y los datos de su personaje.
     *
     * Solo devuelve conversaciones activas.
     *
     * @param int $conversacionId Identificador de la conversación.
     * @return array|null Datos de la conversación o null.
     */
    public function obtenerConversacion(int $conversacionId): ?array
    {
        $sql = "
            SELECT
                c.id AS conversacion_id,
                c.personaje_id,
                c.titulo,
                c.estado,
                p.nombre AS personaje_nombre,
                p.system_prompt,
                p.configuracion
            FROM app.conversaciones c
            INNER JOIN app.personajes p
                ON p.id = c.personaje_id
            WHERE c.id = :conversacion_id
              AND c.estado = 'activa'
        ";

        $consulta = $this->conexion->prepare($sql);

        $consulta->execute([
            ':conversacion_id' => $conversacionId
        ]);

        $resultado = $consulta->fetch();

        return $resultado ?: null;
    }

  
    /**
     * Guarda un mensaje en una conversación.
     *
     * @param int $conversacionId Identificador de la conversación.
     * @param string $emisorTipo usuario o personaje.
     * @param string $contenido Texto del mensaje.
     * @param string $tipoContenido dialogo, descripcion o accion.
     * @return array Mensaje guardado.
     */
    public function guardar(
        int $conversacionId,
        string $emisorTipo,
        string $contenido,
        string $tipoContenido = 'dialogo'
    ): array {

        // Validar quién genera el mensaje.
        if (!in_array($emisorTipo, ['usuario', 'personaje'], true)) {
            throw new InvalidArgumentException(
                'El emisor debe ser usuario o personaje.'
            );
        }

        // Validar el tipo de contenido.
        if (!in_array($tipoContenido, ['dialogo', 'descripcion', 'accion'], true)) {
            throw new InvalidArgumentException(
                'El tipo de contenido no es válido.'
            );
        }

        // Evitar guardar mensajes vacíos.
        if (trim($contenido) === '') {
            throw new InvalidArgumentException(
                'El contenido del mensaje no puede estar vacío.'
            );
        }

        $sql = "
            INSERT INTO app.mensajes (
                conversacion_id,
                emisor_tipo,
                tipo_contenido,
                contenido
            )
            VALUES (
                :conversacion_id,
                :emisor_tipo,
                :tipo_contenido,
                :contenido
            )
            RETURNING
                id,
                conversacion_id,
                emisor_tipo,
                tipo_contenido,
                contenido,
                creado_en
        ";

        $consulta = $this->conexion->prepare($sql);

        $consulta->execute([
            ':conversacion_id' => $conversacionId,
            ':emisor_tipo' => $emisorTipo,
            ':tipo_contenido' => $tipoContenido,
            ':contenido' => $contenido
        ]);

        return $consulta->fetch();
    }


    /**
     * Recupera los últimos mensajes de una conversación.
     *
     * Se consultan en orden cronológico inverso para limitar
     * el número de registros y después se devuelven en orden
     * cronológico normal.
     *
     * @param int $conversacionId Identificador de la conversación.
     * @param int $limite Número máximo de mensajes.
     * @return array Historial cronológico.
     */
    public function obtenerUltimos(
        int $conversacionId,
        int $limite
    ): array {

        $sql = "
            SELECT
                id,
                conversacion_id,
                emisor_tipo,
                tipo_contenido,
                contenido,
                creado_en
            FROM (
                SELECT
                    id,
                    conversacion_id,
                    emisor_tipo,
                    tipo_contenido,
                    contenido,
                    creado_en
                FROM app.mensajes
                WHERE conversacion_id = :conversacion_id
                ORDER BY id DESC
                LIMIT :limite
            ) AS ultimos
            ORDER BY id ASC
        ";

        $consulta = $this->conexion->prepare($sql);

        $consulta->bindValue(
            ':conversacion_id',
            $conversacionId,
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
     * Recupera mensajes anteriores a un identificador.
     *
     * Devuelve los mensajes en orden cronológico normal.
     *
     * @param int $conversacionId Identificador de la conversación.
     * @param int $antesDeId ID del mensaje más antiguo cargado.
     * @param int $limite Número máximo de mensajes.
     * @return array Mensajes anteriores.
     */
    public function obtenerAnteriores(
        int $conversacionId,
        int $antesDeId,
        int $limite
    ): array {

        $sql = "
            SELECT
                id,
                conversacion_id,
                emisor_tipo,
                tipo_contenido,
                contenido,
                creado_en
            FROM (
                SELECT
                    id,
                    conversacion_id,
                    emisor_tipo,
                    tipo_contenido,
                    contenido,
                    creado_en
                FROM app.mensajes
                WHERE conversacion_id = :conversacion_id
                  AND id < :antes_de_id
                ORDER BY id DESC
                LIMIT :limite
            ) AS anteriores
            ORDER BY id ASC
        ";

        $consulta = $this->conexion->prepare($sql);

        $consulta->bindValue(
            ':conversacion_id',
            $conversacionId,
            PDO::PARAM_INT
        );

        $consulta->bindValue(
            ':antes_de_id',
            $antesDeId,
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
     * Recupera los mensajes pendientes de resumir.
     *
     * Solo devuelve mensajes posteriores al último resumen
     * y termina en la última respuesta del personaje.
     *
     * @param int $conversacionId
     * @param int $despuesDeId Último mensaje resumido.
     * @return array
     */
    public function obtenerMensajesPendientesMemoria(
        int $conversacionId,
        int $despuesDeId
    ): array {

        $sql = "
            WITH ultima_respuesta AS (
                SELECT MAX(id) AS mensaje_hasta_id
                FROM app.mensajes
                WHERE conversacion_id = :conversacion_id_ultima
                  AND emisor_tipo = 'personaje'
                  AND id > :despues_de_id_ultima
            )
            SELECT
                m.id,
                m.conversacion_id,
                m.emisor_tipo,
                m.tipo_contenido,
                m.contenido,
                m.creado_en
            FROM app.mensajes m
            CROSS JOIN ultima_respuesta u
            WHERE m.conversacion_id = :conversacion_id_mensajes
              AND m.id > :despues_de_id_mensajes
              AND m.id <= u.mensaje_hasta_id
            ORDER BY m.id ASC
        ";

        $consulta = $this->conexion->prepare($sql);

        $consulta->execute([
            ':conversacion_id_ultima' => $conversacionId,
            ':despues_de_id_ultima' => $despuesDeId,
            ':conversacion_id_mensajes' => $conversacionId,
            ':despues_de_id_mensajes' => $despuesDeId
        ]);

        return $consulta->fetchAll();
    }

}
