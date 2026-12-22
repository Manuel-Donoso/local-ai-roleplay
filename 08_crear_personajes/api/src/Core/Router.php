<?php

/**
 * ============================================================
 * MINIPROYECTO 08 - ROUTER
 * ============================================================
 *
 * Responsabilidades:
 * - Registrar las rutas de la API.
 * - Identificar el método HTTP y la URL solicitada.
 * - Reconocer parámetros dinámicos en las rutas.
 * - Ejecutar el controlador correspondiente.
 *
 */

class Router
{
    // Rutas registradas.
    private array $rutas = [];

    public function get(string $ruta, array $controlador): void
    {
        $this->registrar('GET', $ruta, $controlador);
    }

    public function post(string $ruta, array $controlador): void
    {
        $this->registrar('POST', $ruta, $controlador);
    }

    public function put(string $ruta, array $controlador): void
    {
        $this->registrar('PUT', $ruta, $controlador);
    }

    public function delete(string $ruta, array $controlador): void
    {
        $this->registrar('DELETE', $ruta, $controlador);
    }

    /**
     * Registra una ruta.
     */
    private function registrar(
        string $metodo,
        string $ruta,
        array $controlador
    ): void {
        $this->rutas[$metodo][$ruta] = $controlador;
    }

    /**
     * Ejecuta la ruta que coincide con la petición.
     */
    public function ejecutar(): void
    {
        // Obtenemos el método HTTP.
        $metodo = $_SERVER['REQUEST_METHOD'] ?? 'GET';

        // Obtenemos la ruta solicitada.
        $ruta = parse_url(
            $_SERVER['REQUEST_URI'] ?? '/',
            PHP_URL_PATH
        );

        $ruta = rtrim($ruta, '/') ?: '/';

        // Buscamos una ruta que coincida.
        foreach ($this->rutas[$metodo] ?? [] as $rutaRegistrada => $controlador) {

            // Convertimos los parámetros {nombre} en expresiones regulares.
            $patron = preg_replace_callback(
                '/\{([a-zA-Z_][a-zA-Z0-9_]*)\}/',
                function ($coincidencia) {
                    // Aceptamos cualquier carácter excepto una barra.
                    // Esto permite nombres como qwen3.5:9b.
                    return '(?P<' . $coincidencia[1] . '>[^/]+)';
                },
                $rutaRegistrada
            );

            // Comprobamos si la URL coincide.
            if (preg_match('#^' . $patron . '$#', $ruta, $coincidencias)) {

                // Eliminamos las coincidencias numéricas.
                $parametros = array_filter(
                    $coincidencias,
                    'is_string',
                    ARRAY_FILTER_USE_KEY
                );

                // Obtenemos el controlador y el método que debemos ejecutar.
                [$clase, $accion] = $controlador;

                // Comprobamos si hemos recibido una instancia o el nombre de una clase.
                if (is_object($clase)) {

                    // Utilizamos la instancia recibida.
                    $instancia = $clase;
                } else {

                    // Creamos el controlador cuando se ha recibido el nombre de una clase.
                    $instancia = new $clase();
                }

                // Ejecutamos el método pasando los parámetros.
                $instancia->$accion(...array_values($parametros));

                return;
            }
        }

        // Si ninguna ruta coincide, devolvemos un 404.
        Respuesta::json([
            'success' => false,
            'message' => 'Endpoint no encontrado'
        ], 404);
    }
}
