"use strict";

/**
 * MINIPROYECTO 04 - UNIR DOS AVATARES
 *
 * Responsabilidades:
 * - Previsualizar las dos imágenes seleccionadas.
 * - Gestionar el comportamiento de la semilla.
 * - Enviar las fotografías y los parámetros a la API.
 * - Consultar el estado de la generación en ComfyUI.
 * - Mostrar la imagen generada.
 */

document.addEventListener("DOMContentLoaded", () => {
  // --------------------------------------------------
  // ELEMENTOS DEL DOM
  // --------------------------------------------------

  const formulario = document.getElementById("dataForm");

  const avatar1Input = document.getElementById("avatar1Input");
  const avatar2Input = document.getElementById("avatar2Input");

  const avatar1Preview = document.getElementById("avatar1Preview");
  const avatar2Preview = document.getElementById("avatar2Preview");

  const avatar1Placeholder = document.getElementById("avatar1Placeholder");
  const avatar2Placeholder = document.getElementById("avatar2Placeholder");

  const semillaInput = document.getElementById("Semilla");
  const comportamientoSemilla = document.getElementById(
    "comportamientoSemilla",
  );

  const generatedPreview = document.getElementById("generatedPreview");
  const generatedPlaceholder = document.getElementById("generatedPlaceholder");

  const botonEnviar = formulario.querySelector('button[type="submit"]');

  // --------------------------------------------------
  // CONFIGURACIÓN
  // --------------------------------------------------

  const URL_API = "/api/comfyui/unir";
  const URL_RESULTADO = "/api/comfyui/resultado";

  const INTERVALO_CONSULTA = 1500;
  const TIEMPO_MAXIMO = 270000;

  // --------------------------------------------------
  // PREVISUALIZACIÓN DE IMÁGENES
  // --------------------------------------------------

  function previsualizarImagen(input, preview, placeholder) {
    const archivo = input.files[0];

    if (!archivo) {
      preview.src = "";
      preview.classList.add("hidden");
      placeholder.classList.remove("hidden");
      return;
    }

    const url = URL.createObjectURL(archivo);

    preview.src = url;
    preview.classList.remove("hidden");
    placeholder.classList.add("hidden");

    preview.onload = () => URL.revokeObjectURL(url);
  }

  avatar1Input.addEventListener("change", () => {
    previsualizarImagen(avatar1Input, avatar1Preview, avatar1Placeholder);
  });

  avatar2Input.addEventListener("change", () => {
    previsualizarImagen(avatar2Input, avatar2Preview, avatar2Placeholder);
  });

  // --------------------------------------------------
  // GESTIÓN DE LA SEMILLA
  // --------------------------------------------------

  function actualizarSemilla(semillaOriginal) {
    let semilla = semillaOriginal;

    switch (comportamientoSemilla.value) {
      case "increment":
        semilla = semilla >= Number.MAX_SAFE_INTEGER ? 0 : semilla + 1;
        break;

      case "decrement":
        semilla = Math.max(0, semilla - 1);
        break;

      case "randomize":
        semilla = Math.floor(Math.random() * Number.MAX_SAFE_INTEGER);
        break;

      case "fixed":
      default:
        break;
    }

    semillaInput.value = semilla;
  }

  // --------------------------------------------------
  // MENSAJES DE ESTADO
  // --------------------------------------------------

  function mostrarMensaje(mensaje) {
    generatedPlaceholder.textContent = mensaje;
    generatedPlaceholder.classList.remove("hidden");
    generatedPreview.classList.add("hidden");
  }

  // --------------------------------------------------
  // PETICIÓN A LA API
  // --------------------------------------------------

  async function enviarGeneracion(datos) {
    const respuesta = await fetch(URL_API, {
      method: "POST",
      body: datos,
    });

    const resultado = await respuesta.json();

    if (!respuesta.ok || !resultado.success) {
      throw new Error(resultado.message || "No se pudo iniciar la generación.");
    }

    if (!resultado.prompt_id) {
      throw new Error("La API no ha devuelto el identificador de generación.");
    }

    return resultado;
  }

  // --------------------------------------------------
  // CONSULTA DEL RESULTADO
  // --------------------------------------------------

  function esperar(ms) {
    return new Promise((resolve) => setTimeout(resolve, ms));
  }

  async function consultarResultado(promptId) {
    const url = `${URL_RESULTADO}?prompt_id=${encodeURIComponent(promptId)}`;

    const respuesta = await fetch(url);
    const resultado = await respuesta.json();

    if (!respuesta.ok || !resultado.success) {
      throw new Error(resultado.message || "Error al consultar la generación.");
    }

    return resultado;
  }

  async function esperarResultado(promptId) {
    const inicio = Date.now();

    while (Date.now() - inicio < TIEMPO_MAXIMO) {
      const resultado = await consultarResultado(promptId);

      switch (resultado.status) {
        case "pending":
          mostrarMensaje("Esperando a que ComfyUI inicie la generación...");
          break;

        case "processing":
          mostrarMensaje("Generando la imagen. Espera un momento...");
          break;

        case "completed":
          return resultado;

        case "error":
          throw new Error(
            resultado.message || "ComfyUI no pudo generar la imagen.",
          );

        default:
          throw new Error(
            `Estado de generación desconocido: ${resultado.status}`,
          );
      }

      await esperar(INTERVALO_CONSULTA);
    }

    throw new Error("Se ha agotado el tiempo de espera de la generación.");
  }

  // --------------------------------------------------
  // MOSTRAR IMAGEN GENERADA
  // --------------------------------------------------

  function mostrarImagen(urlImagen) {
    const url = new URL(urlImagen, window.location.origin);

    // Evitar mostrar una imagen almacenada en caché.
    url.searchParams.set("_", Date.now());

    generatedPreview.src = url.toString();

    generatedPreview.onload = () => {
      generatedPreview.classList.remove("hidden");
      generatedPlaceholder.classList.add("hidden");
    };

    generatedPreview.onerror = () => {
      mostrarMensaje("La imagen se ha generado, pero no se pudo cargar.");
    };
  }

  // --------------------------------------------------
  // ENVÍO DEL FORMULARIO
  // --------------------------------------------------

  formulario.addEventListener("submit", async (evento) => {
    evento.preventDefault();

    if (!formulario.reportValidity()) {
      return;
    }

    const semillaEnviada = Number(semillaInput.value);

    if (!Number.isSafeInteger(semillaEnviada) || semillaEnviada < 0) {
      mostrarMensaje("La semilla debe ser un número entero válido.");
      semillaInput.focus();
      return;
    }

    // Recoger todos los campos y las dos fotografías.
    const datos = new FormData(formulario);

    // Evitar envíos simultáneos.
    botonEnviar.disabled = true;
    botonEnviar.textContent = "Procesando...";

    try {
      mostrarMensaje("Enviando fotografías a ComfyUI...");

      // Iniciar la generación.
      const respuesta = await enviarGeneracion(datos);

      // Actualizar la semilla solo cuando la API acepta el trabajo.
      actualizarSemilla(semillaEnviada);

      console.info("Generación aceptada:", respuesta.prompt_id);

      mostrarMensaje("Fotografías recibidas. Preparando generación...");

      // Esperar hasta que ComfyUI termine.
      const resultado = await esperarResultado(respuesta.prompt_id);

      // Mostrar la imagen final.
      mostrarImagen(resultado.image_url);

      console.info("Generación completada:", respuesta.prompt_id);
    } catch (error) {
      console.error("Error al unir los avatares:", error);
      mostrarMensaje(error.message);
    } finally {
      botonEnviar.disabled = false;
      botonEnviar.textContent = "Unir Avatares";
    }
  });

  // --------------------------------------------------
  // FIN DE LA INICIALIZACIÓN
  // --------------------------------------------------

  console.info("Unir dos avatares: interfaz inicializada.");
});
