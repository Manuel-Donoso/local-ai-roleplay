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

    
    /**
     * Crea un nuevo personaje.
     *
     * @param array $datos Datos del personaje.
     * @return array Datos del personaje creado.
     */
    public function crear(array $datos): array
    {
        // Obtenemos la conexión con PostgreSQL.
        $conexion = Conexion::obtener();

        // Convertimos los datos adicionales a JSON.
        $datosExtra = json_encode(
            $datos['datos_extra'] ?? [],
            JSON_UNESCAPED_UNICODE |
            JSON_UNESCAPED_SLASHES |
            JSON_THROW_ON_ERROR
        );

        // Preparamos la consulta de inserción.
        $consulta = $conexion->prepare(
            'INSERT INTO personajes (
                nombre,
                edad,
                ocupacion,
                ciudad,
                descripcion,
                datos_extra,
                activo
            ) VALUES (
                :nombre,
                :edad,
                :ocupacion,
                :ciudad,
                :descripcion,
                CAST(:datos_extra AS jsonb),
                :activo
            )
            RETURNING *'
        );

        // Ejecutamos la inserción.
        $consulta->execute([
            'nombre' => $datos['nombre'],
            'edad' => $datos['edad'] ?? null,
            'ocupacion' => $datos['ocupacion'] ?? null,
            'ciudad' => $datos['ciudad'] ?? null,
            'descripcion' => $datos['descripcion'] ?? null,
            'datos_extra' => $datosExtra,
            'activo' => ($datos['activo'] ?? true) ? 'true' : 'false'
        ]);

        // Recuperamos el registro creado.
        $personaje = $consulta->fetch();

        // Convertimos JSONB a una estructura PHP.
        $personaje['datos_extra'] = json_decode(
            $personaje['datos_extra'],
            true,
            512,
            JSON_THROW_ON_ERROR
        );

        return $personaje;
    }


}
