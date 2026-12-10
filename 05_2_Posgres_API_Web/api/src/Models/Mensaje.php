<?php

/**
 * Modelo Mensaje
 *
 * Contiene las consultas SQL relacionadas con los mensajes
 * y las búsquedas dentro del campo JSONB metadatos.
 */
class Mensaje
{
    /**
     * Busca mensajes que tengan una emoción determinada.
     *
     * Extraemos el valor de "emocion" del JSONB como texto
     * mediante el operador ->>.
     */
    public function buscarPorEmocion(string $emocion): array
    {
        $conexion = Conexion::obtener();

        $consulta = $conexion->prepare(
            "SELECT
                id,
                personaje_id,
                contenido,
                enviado_por,
                metadatos,
                enviado_en
            FROM mensajes
            WHERE metadatos ->> 'emocion' = :emocion
            ORDER BY enviado_en ASC"
        );

        $consulta->execute([
            ':emocion' => $emocion
        ]);

        $mensajes = $consulta->fetchAll();

// Convertir metadatos JSONB en estructuras PHP.
foreach ($mensajes as &$mensaje) {
    $mensaje['metadatos'] = json_decode(
        $mensaje['metadatos'],
        true,
        512,
        JSON_THROW_ON_ERROR
    );
}

unset($mensaje);

return $mensajes;
    }

    /**
     * Obtiene todas las emociones diferentes
     * almacenadas en los metadatos de los mensajes.
     */
    public function obtenerEmociones(): array
    {
        $conexion = Conexion::obtener();

        $consulta = $conexion->query(
            "SELECT DISTINCT
                metadatos ->> 'emocion' AS emocion
            FROM mensajes
            WHERE jsonb_exists(metadatos, 'emocion')
            ORDER BY emocion ASC"
        );

        return $consulta->fetchAll();
    }

    /**
     * Cuenta cuántos mensajes existen para cada emoción.
     */
    public function obtenerEstadisticasEmociones(): array
    {
        $conexion = Conexion::obtener();

        $consulta = $conexion->query(
            "SELECT
                metadatos ->> 'emocion' AS emocion,
                COUNT(*) AS total
            FROM mensajes
            WHERE jsonb_exists(metadatos, 'emocion')
            GROUP BY metadatos ->> 'emocion'
            ORDER BY total DESC, emocion ASC"
        );

        return $consulta->fetchAll();
    }
}
