<?php

/**
 * ============================================================
 * MINIPROYECTO 05.2 - ENRUTADOR HTTP
 * ============================================================
 *
 * Gestiona las rutas de la API.
 *
 * Responsabilidades:
 * - Registrar rutas HTTP.
 * - Identificar el método HTTP.
 * - Identificar la URL solicitada.
 * - Ejecutar el controlador correspondiente.
 *
 */

class Router
{
    /**
     * Almacena las rutas registradas.
     *
     * Estructura:
     *
     * [
     *     'GET' => [
     *         '/api/health' => [Controlador, 'metodo']
     *     ]
     * ]
     */
    private array $rutas = [];


    /**
     * Registra una ruta GET.
     */
    public function get(string $ruta, array $controlador): void
    {
        $this->registrar('GET', $ruta, $controlador);
    }


    /**
     * Registra una ruta POST.
     */
    public function post(string $ruta, array $controlador): void
    {
        $this->registrar('POST', $ruta, $controlador);
    }


    /**
     * Registra una ruta PUT.
     */
    public function put(string $ruta, array $controlador): void
    {
        $this->registrar('PUT', $ruta, $controlador);
    }


    /**
     * Registra una ruta DELETE.
     */
    public function delete(string $ruta, array $controlador): void
    {
        $this->registrar('DELETE', $ruta, $controlador);
    }


    /**
     * Guarda una ruta asociada a un método HTTP.
     */
    private function registrar(
        string $metodo,
        string $ruta,
        array $controlador
    ): void {

        $this->rutas[$metodo][$ruta] = $controlador;
    }


    /**
     * Busca y ejecuta la ruta solicitada.
     */
    public function ejecutar(): void
    {
        // Obtenemos el método HTTP.
        $metodo = $_SERVER['REQUEST_METHOD'] ?? 'GET';

        // Obtenemos la ruta solicitada sin los parámetros ?...
        $ruta = parse_url(
            $_SERVER['REQUEST_URI'] ?? '/',
            PHP_URL_PATH
        );

        // Normalizamos la ruta.
        $ruta = rtrim($ruta, '/') ?: '/';

        // Comprobamos si existe la ruta.
        if (!isset($this->rutas[$metodo][$ruta])) {

            Respuesta::json([
                'success' => false,
                'message' => 'Endpoint no encontrado'
            ], 404);
        }

        // Recuperamos el controlador y su método.
        [$clase, $accion] = $this->rutas[$metodo][$ruta];

        // Creamos el controlador.
        $instancia = new $clase();

        // Ejecutamos su método.
        $instancia->$accion();
    }
}
