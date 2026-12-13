"use strict";

/**
 * ============================================================
 * MINIPROYECTO 04 - ESTADO DE CONEXIONES
 * ============================================================
 *
 * Responsabilidades:
 * - Comprobar la conexión con la API PHP.
 * - Comprobar la conexión con ComfyUI.
 * - Actualizar los indicadores visuales.
 * - Repetir las comprobaciones periódicamente.
 */

document.addEventListener("DOMContentLoaded", () => {
  // --------------------------------------------------------
  // CONFIGURACIÓN
  // --------------------------------------------------------

  const INTERVALO_COMPROBACION = 10000;

  // --------------------------------------------------------
  // ELEMENTOS DEL DOM
  // --------------------------------------------------------

  const conexiones = [
    {
      nombre: "API",
      endpoint: "/api/health",
      indicador: document.getElementById("connection-indicator-api"),
      titulo: document.getElementById("connection-API"),
      descripcion: document.getElementById("connection-description"),
      mensajeConectado: "La API PHP está funcionando correctamente.",
      mensajeDesconectado: "No se puede conectar con la API PHP.",
    },
    {
      nombre: "ComfyUI",
      endpoint: "/api/comfyui/health",
      indicador: document.getElementById("connection-indicator-confyui"),
      titulo: document.getElementById("connection-ConfyUI"),
      descripcion: document.getElementById("connection-ConfyUI-description"),
      mensajeConectado: "La comunicación con ComfyUI funciona correctamente.",
      mensajeDesconectado: "No se puede conectar con ComfyUI.",
    },
  ];

  // --------------------------------------------------------
  // ACTUALIZAR INDICADORES
  // --------------------------------------------------------

  function actualizarIndicador(conexion, estado, mensaje) {
    conexion.indicador.classList.remove(
      "connected",
      "disconnected",
      "checking",
    );

    conexion.indicador.classList.add(estado);

    if (estado === "connected") {
      conexion.titulo.textContent = `${conexion.nombre}: Conectado`;
    } else if (estado === "disconnected") {
      conexion.titulo.textContent = `${conexion.nombre}: Desconectado`;
    } else {
      conexion.titulo.textContent = `Comprobando conexión con ${conexion.nombre}`;
    }

    conexion.descripcion.textContent = mensaje;
  }

  // --------------------------------------------------------
  // COMPROBAR UNA CONEXIÓN
  // --------------------------------------------------------

  async function comprobarConexion(conexion) {
    try {
      const respuesta = await fetch(conexion.endpoint, {
        method: "GET",
        headers: {
          Accept: "application/json",
        },
        cache: "no-store",
      });

      const resultado = await respuesta.json();

      if (!respuesta.ok || resultado.status !== "ok") {
        throw new Error(resultado.message || "Servicio no disponible.");
      }

      actualizarIndicador(
        conexion,
        "connected",
        resultado.message || conexion.mensajeConectado,
      );

      console.log(`${conexion.nombre}: conexión correcta.`, resultado);
    } catch (error) {
      actualizarIndicador(
        conexion,
        "disconnected",
        conexion.mensajeDesconectado,
      );

      console.error(`Error de conexión con ${conexion.nombre}:`, error);
    }
  }

  // --------------------------------------------------------
  // COMPROBAR TODOS LOS SERVICIOS
  // --------------------------------------------------------

  async function comprobarServicios() {
    await Promise.all(
      conexiones.map((conexion) => comprobarConexion(conexion)),
    );
  }

  // --------------------------------------------------------
  // INICIAR COMPROBACIONES
  // --------------------------------------------------------

  comprobarServicios();

  setInterval(comprobarServicios, INTERVALO_COMPROBACION);
});
