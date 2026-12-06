"use strict";

/**
 * ============================================================
 * MINIPROYECTO 04 - GENERAR IMAGEN DESDE TEXTO
 * ============================================================
 *
 * Responsabilidades:
 * - Recoger los datos del formulario.
 * - Validar y convertir los campos numéricos.
 * - Enviar los datos a la API PHP.
 * - Mostrar el resultado de la petición.
 *
 * La consulta del resultado final de ComfyUI se implementará
 * posteriormente.
 */

document.addEventListener("DOMContentLoaded", () => {
  // --------------------------------------------------------
  // ELEMENTOS DEL DOM
  // --------------------------------------------------------

  const formulario = document.getElementById("dataForm");

  const botonGenerar = formulario.querySelector('button[type="submit"]');

  const imagenGenerada = document.getElementById("generatedPreview");

  const mensajeResultado = document.getElementById("generatedPlaceholder");

  const selectorModelos = document.getElementById("model-select");
  // --------------------------------------------------------
  // COMPROBAR ELEMENTOS
  // --------------------------------------------------------

  if (!formulario || !botonGenerar || !mensajeResultado) {
    console.error("No se han encontrado todos los elementos del formulario.");

    return;
  }

  // --------------------------------------------------------
  // RECOGER Y CONVERTIR LOS DATOS
  // --------------------------------------------------------

  function recogerDatos() {
    const datos = new FormData(formulario);

    return {
      PromptPrincipal: datos.get("PromptPrincipal")?.trim() ?? "",
      PromptNegativo: datos.get("PromptNegativo")?.trim() ?? "",

      Semilla: Number(datos.get("Semilla")),
      Pasos: Number(datos.get("Pasos")),

      cfg: Number(datos.get("cfg")),
      ruido: Number(datos.get("ruido")),

      Ancho: Number(datos.get("Ancho")),
      Alto: Number(datos.get("Alto")),

      sampler_name: datos.get("sampler_name"),
      programadorSelect: datos.get("programadorSelect"),
      modeloSelect: datos.get("modeloSelect"),

      modeloCheckpoint: selectorModelos.value,

      NombreGuardar: datos.get("NombreGuardar")?.trim() ?? "",
    };
  }

  // --------------------------------------------------------
  // CARGAR MODELOS DISPONIBLES EN COMFYUI
  // --------------------------------------------------------

  async function cargarModelos() {
    if (!selectorModelos) {
      console.error("No se encuentra el selector de modelos.");
      return;
    }

    try {
      selectorModelos.disabled = true;
      selectorModelos.innerHTML =
        '<option value="">Cargando modelos...</option>';

      const respuesta = await fetch("/api/comfyui/modelos", {
        method: "GET",
        headers: {
          Accept: "application/json",
        },
      });

      const resultado = await respuesta.json();

      if (!respuesta.ok || !resultado.success) {
        throw new Error(
          resultado.message || "No se pudieron cargar los modelos.",
        );
      }

      selectorModelos.innerHTML = "";

      resultado.modelos.forEach((modelo) => {
        const opcion = document.createElement("option");

        opcion.value = modelo;
        opcion.textContent = modelo;

        selectorModelos.appendChild(opcion);
      });

      const modeloPredeterminado =
        "Juggernaut-XL_v9_RunDiffusionPhoto_v2.safetensors";

      if (resultado.modelos.includes(modeloPredeterminado)) {
        selectorModelos.value = modeloPredeterminado;
      }

      selectorModelos.disabled = false;
    } catch (error) {
      console.error("Error cargando modelos:", error);

      selectorModelos.innerHTML =
        '<option value="">Error al cargar modelos</option>';
    }
  }

  // --------------------------------------------------------
  // INICIAR CARGA DE MODELOS
  // --------------------------------------------------------

  cargarModelos();

  // --------------------------------------------------------
  // VALIDAR LOS CAMPOS NUMÉRICOS
  // --------------------------------------------------------

  function validarDatos(datos) {
    const enteros = ["Semilla", "Pasos", "Ancho", "Alto"];

    for (const campo of enteros) {
      if (!Number.isSafeInteger(datos[campo])) {
        throw new Error(`El campo ${campo} debe contener un entero válido.`);
      }
    }

    if (datos.Semilla < 0) {
      throw new Error("La semilla no puede ser negativa.");
    }

    if (datos.Pasos < 1 || datos.Pasos > 10000) {
      throw new Error("Los pasos deben estar entre 1 y 10000.");
    }

    if (!Number.isFinite(datos.cfg) || datos.cfg < 0 || datos.cfg > 100) {
      throw new Error("CFG debe estar entre 0 y 100.");
    }

    if (!Number.isFinite(datos.ruido) || datos.ruido < 0 || datos.ruido > 1) {
      throw new Error("El denoise debe estar entre 0 y 1.");
    }

    for (const campo of ["Ancho", "Alto"]) {
      const valor = datos[campo];

      if (valor < 64 || valor > 4096 || valor % 8 !== 0) {
        throw new Error(
          `${campo} debe estar entre 64 y 4096 y ser múltiplo de 8.`,
        );
      }
    }

    if (datos.PromptPrincipal === "") {
      throw new Error("El prompt principal no puede estar vacío.");
    }
  }

  // --------------------------------------------------------
  // ENVIAR PETICIÓN A LA API
  // --------------------------------------------------------

  async function enviarGeneracion(datos) {
    const respuesta = await fetch("/api/comfyui/generar", {
      method: "POST",

      headers: {
        "Content-Type": "application/json",
        Accept: "application/json",
      },

      body: JSON.stringify(datos),
    });

    let resultado;

    try {
      resultado = await respuesta.json();
    } catch {
      throw new Error(
        "La API ha devuelto una respuesta que no es JSON válido.",
      );
    }

    if (!respuesta.ok || !resultado.success) {
      throw new Error(resultado.message || "No se pudo enviar la generación.");
    }

    return resultado;
  }

  // --------------------------------------------------------
  // CONSULTAR EL ESTADO DE LA GENERACIÓN
  // --------------------------------------------------------

  const INTERVALO_CONSULTA = 1500;
  const TIEMPO_MAXIMO_ESPERA = 270000;

  async function consultarResultado(promptId) {
    const respuesta = await fetch(
      `/api/comfyui/resultado?prompt_id=${encodeURIComponent(promptId)}`,
      {
        method: "GET",
        headers: {
          Accept: "application/json",
        },
      },
    );

    const resultado = await respuesta.json();

    if (!respuesta.ok || !resultado.success) {
      throw new Error(
        resultado.message || "No se pudo consultar el resultado.",
      );
    }

    return resultado;
  }

  async function esperarResultado(promptId) {
    const inicio = Date.now();

    while (Date.now() - inicio < TIEMPO_MAXIMO_ESPERA) {
      const resultado = await consultarResultado(promptId);

      console.log("Estado de ComfyUI:", resultado);

      if (resultado.status === "completed") {
        return resultado;
      }

      if (resultado.status === "error") {
        throw new Error(
          resultado.message || "ComfyUI no pudo generar la imagen.",
        );
      }

      mostrarMensaje(
        resultado.status === "processing"
          ? "ComfyUI está generando la imagen..."
          : "La generación está en cola...",
      );

      await new Promise((resolve) => setTimeout(resolve, INTERVALO_CONSULTA));
    }

    throw new Error("Se ha agotado el tiempo de espera de la generación.");
  }

  // --------------------------------------------------------
  // MOSTRAR MENSAJES
  // --------------------------------------------------------

  function mostrarMensaje(mensaje) {
    mensajeResultado.textContent = mensaje;
    mensajeResultado.classList.remove("hidden");

    if (imagenGenerada) {
      imagenGenerada.classList.add("hidden");
    }
  }

  // --------------------------------------------------------
  // MOSTRAR LA IMAGEN GENERADA
  // --------------------------------------------------------

  function mostrarImagen(imageUrl) {
    if (!imagenGenerada) {
      throw new Error("No se encuentra el elemento de previsualización.");
    }

    return new Promise((resolve, reject) => {
      imagenGenerada.onload = () => {
        imagenGenerada.classList.remove("hidden");
        mensajeResultado.classList.add("hidden");
        resolve();
      };

      imagenGenerada.onerror = () => {
        reject(new Error("No se ha podido cargar la imagen generada."));
      };

      const separador = imageUrl.includes("?") ? "&" : "?";

      imagenGenerada.src = `${imageUrl}${separador}t=${Date.now()}`;
    });
  }

  // --------------------------------------------------------
  // EVENTO SUBMIT DEL FORMULARIO
  // --------------------------------------------------------

  formulario.addEventListener("submit", async (evento) => {
    evento.preventDefault();

    // Respetar las validaciones HTML del formulario.
    if (!formulario.reportValidity()) {
      return;
    }

    // Evitar envíos simultáneos.
    botonGenerar.disabled = true;
    botonGenerar.textContent = "Enviando...";

    mostrarMensaje("Preparando la generación...");

    try {
      // Recoger datos.
      const datos = recogerDatos();

      // Validar datos antes de enviarlos.
      validarDatos(datos);

      mostrarMensaje("Enviando solicitud a ComfyUI...");

      // Enviar petición.
      const resultado = await enviarGeneracion(datos);

      // Mostrar aceptación del trabajo.
      mostrarMensaje(
        `${resultado.message}\n\n` +
          `Identificador: ${resultado.prompt_id}\n\n` +
          "Esperando a que ComfyUI termine la generación...",
      );

      console.log("Generación aceptada por ComfyUI:", resultado);

      // Esperar hasta que ComfyUI termine.
      const resultadoFinal = await esperarResultado(resultado.prompt_id);

      console.log("Generación finalizada:", resultadoFinal);

      // Mostrar la imagen generada.
      mostrarMensaje("Cargando imagen generada...");

      await mostrarImagen(resultadoFinal.image_url);

      console.log("Imagen mostrada correctamente:", resultadoFinal.image_url);

      console.log("Generación finalizada:", resultadoFinal);

      console.log("Generación aceptada por ComfyUI:", resultado);
    } catch (error) {
      console.error("Error al generar la imagen:", error);

      mostrarMensaje(`Error: ${error.message}`);
    } finally {
      // Restaurar el botón.
      botonGenerar.disabled = false;
      botonGenerar.textContent = "Generar Imagen";
    }
  });
});
