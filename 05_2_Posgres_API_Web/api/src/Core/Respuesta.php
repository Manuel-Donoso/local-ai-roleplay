<?php

/**
 * ============================================================
 * MINIPROYECTO 05.2 - RESPUESTAS HTTP
 * ============================================================
 *
 * Centraliza las respuestas JSON de la API.
 *
 * Responsabilidades:
 * - Establecer el código de estado HTTP.
 * - Establecer la cabecera Content-Type.
 * - Convertir los datos a JSON.
 * - Finalizar la petición.
 *
 */

class Respuesta
{
    /**
     * Envía una respuesta JSON.
     *
     * @param mixed $datos Datos que queremos devolver.
     * @param int $codigo Código de estado HTTP.
     */
    public static function json(
        mixed $datos,
        int $codigo = 200
    ): void {

        // Establecemos el código HTTP.
        http_response_code($codigo);

        // Indicamos que la respuesta es JSON UTF-8.
        header('Content-Type: application/json; charset=utf-8');

        // Convertimos los datos a JSON y los mostramos.
        echo json_encode(
            $datos,
            JSON_UNESCAPED_UNICODE |
            JSON_UNESCAPED_SLASHES |
            JSON_THROW_ON_ERROR
        );

        // Finalizamos la ejecución.
        exit;
    }
}
