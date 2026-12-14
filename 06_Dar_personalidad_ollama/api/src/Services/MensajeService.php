
<?php

/**
 * Servicio Mensaje
 *
 * Gestiona las operaciones relacionadas con los mensajes.
 * Delega las consultas SQL en el modelo Mensaje.
 */
class MensajeService
{
    private Mensaje $mensaje;

    /**
     * Inicializa el modelo.
     */
    public function __construct()
    {
        $this->mensaje = new Mensaje();
    }

  
}
