<?php

/**
 * Controlador Mensaje
 *
 * Gestiona las peticiones HTTP relacionadas con las
 * búsquedas y estadísticas de emociones de los mensajes.
 */
class MensajeController
{
    private MensajeService $servicio;

    /**
     * Inicializa el servicio.
     */
    public function __construct()
    {
        $this->servicio = new MensajeService();
    }


}
