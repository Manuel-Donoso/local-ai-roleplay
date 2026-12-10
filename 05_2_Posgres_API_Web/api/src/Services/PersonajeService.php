<?php

/**
 * ============================================================
 * MINIPROYECTO 05.2 - SERVICIO PERSONAJE
 * ============================================================
 *
 * Responsabilidades:
 * - Gestionar la lógica de negocio de los personajes.
 * - Solicitar los datos al modelo Personaje.
 *
 * No ejecuta directamente consultas SQL.
 * No gestiona peticiones ni respuestas HTTP.
 *
 */

class PersonajeService
{
    // Modelo encargado de acceder a PostgreSQL.
    private Personaje $personaje;

    /**
     * Constructor del servicio.
     */
    public function __construct()
    {
        $this->personaje = new Personaje();
    }

    /**
     * Obtiene todos los personajes.
     *
     * @return array Lista de personajes.
     */
    public function obtenerTodos(): array
    {
        return $this->personaje->obtenerTodos();
    }


    /**
     * Obtiene un personaje por su identificador.
     *
     * @param int $id Identificador del personaje.
     * @return array|null Datos del personaje o null si no existe.
     */
    public function obtenerPorId(int $id): ?array
    {
        return $this->personaje->obtenerPorId($id);
    }


    /**
     * Crea un nuevo personaje.
     *
     * @param array $datos Datos recibidos para crear el personaje.
     * @return array Datos del personaje creado.
     */
    public function crear(array $datos): array
    {
        return $this->personaje->crear($datos);
    }

}
