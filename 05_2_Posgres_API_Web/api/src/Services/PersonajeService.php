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
}
