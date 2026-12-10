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



    /**
     * Obtiene un personaje por su identificador.
     *
     * @param int $id Identificador del personaje.
     * @return array|null Datos del personaje o null si no existe.
     */
    public function obtenerPorId(int $id): ?array
    {
        // Obtenemos la conexión con PostgreSQL.
        $conexion = Conexion::obtener();

        // Preparamos una consulta parametrizada.
        $consulta = $conexion->prepare(
            'SELECT *
             FROM personajes
             WHERE id = :id'
        );

        // Ejecutamos la consulta con el identificador.
        $consulta->execute([
            'id' => $id
        ]);

        // Obtenemos el registro.
        $personaje = $consulta->fetch();

        // Si no existe, devolvemos null.
        if ($personaje === false) {
            return null;
        }

        // Convertimos el campo JSONB a una estructura PHP.
        if (isset($personaje['datos_extra'])) {
            $personaje['datos_extra'] = json_decode(
                $personaje['datos_extra'],
                true,
                512,
                JSON_THROW_ON_ERROR
            );
        }

        return $personaje;
    }

    

}
