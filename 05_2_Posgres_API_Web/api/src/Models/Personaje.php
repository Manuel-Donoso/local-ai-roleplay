<?php

/**
 * ============================================================
 * MINIPROYECTO 05.2 - MODELO PERSONAJE
 * ============================================================
 *
 * Responsabilidades:
 * - Consultar los personajes almacenados en PostgreSQL.
 * - Devolver los resultados en formato asociativo.
 *
 * No gestiona peticiones HTTP ni respuestas JSON.
 *
 */

class Personaje
{
    /**
     * Obtiene todos los personajes.
     *
     * @return array Lista de personajes.
     */
    public function obtenerTodos(): array
    {
        // Obtenemos la conexión con PostgreSQL.
        $conexion = Conexion::obtener();

        // Preparamos la consulta SQL.
        $consulta = $conexion->query(
            'SELECT *
            FROM personajes
            ORDER BY id ASC'
        );

        // Obtenemos todos los registros.
        $personajes = $consulta->fetchAll();

        // Convertimos los campos JSONB de texto a estructuras PHP.
        foreach ($personajes as &$personaje) {

            if (isset($personaje['datos_extra'])) {

                $personaje['datos_extra'] = json_decode(
                    $personaje['datos_extra'],
                    true,
                    512,
                    JSON_THROW_ON_ERROR
                );
            }
        }

        // Liberamos la referencia al último elemento.
        unset($personaje);

        return $personajes;
    }

}
