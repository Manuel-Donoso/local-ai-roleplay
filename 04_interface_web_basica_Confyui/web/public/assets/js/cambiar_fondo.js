/**
 * MODIFICAR UNA IMAGEN CON QWEN IMAGE EDIT
 *
 * Gestiona el envío del formulario y la consulta
 * del resultado generado por ComfyUI.
 */

// Elementos del formulario
const formulario = document.getElementById("dataForm");
const inputImagen = document.getElementById("imagenSubida");
const botonGenerar = formulario.querySelector('button[type="submit"]');

// Elementos de previsualización
const imagenGenerada = document.getElementById("generatedPreview");
const placeholderGenerada = document.getElementById("generatedPlaceholder");

// Configuración de la API
const API_MODIFICAR = "/api/comfyui/modificar";
const API_RESULTADO = "/api/comfyui/resultado";

// Intervalo entre consultas (milisegundos)
const INTERVALO_CONSULTA = 3000;

/**
 * Comprueba que el formulario contiene los datos necesarios.
 */
function validarFormulario() {
  // Comprobar que se ha seleccionado una imagen
  if (!inputImagen.files || inputImagen.files.length === 0) {
    alert("Selecciona una imagen antes de continuar.");
    return false;
  }

  // Comprobar los campos obligatorios del formulario
  if (!formulario.checkValidity()) {
    formulario.reportValidity();
    return false;
  }

  return true;
}

/**
 * Envía la imagen y los parámetros a la API.
 */
async function enviarFormulario() {
  const datos = new FormData(formulario);

  const respuesta = await fetch(API_MODIFICAR, {
    method: "POST",
    body: datos,
  });

  const resultado = await respuesta.json();

  if (!respuesta.ok || !resultado.success) {
    throw new Error(resultado.message || "No se pudo enviar la imagen.");
  }

  if (!resultado.prompt_id) {
    throw new Error("La API no ha devuelto el identificador prompt_id.");
  }

  return resultado.prompt_id;
}

/**
 * Consulta el estado de una generación.
 */
async function consultarResultado(promptId) {
  const url = `${API_RESULTADO}?prompt_id=${encodeURIComponent(promptId)}`;

  const respuesta = await fetch(url);
  const resultado = await respuesta.json();

  if (!respuesta.ok || !resultado.success) {
    throw new Error(resultado.message || "Error consultando el resultado.");
  }

  return resultado;
}

/**
 * Espera hasta que ComfyUI termine la generación.
 */
async function esperarGeneracion(promptId) {
  while (true) {
    const resultado = await consultarResultado(promptId);

    if (resultado.status === "completed") {
      return resultado.image_url;
    }

    if (resultado.status === "error") {
      throw new Error(resultado.message || "La generación ha fallado.");
    }

    if (resultado.status !== "pending" && resultado.status !== "processing") {
      throw new Error("ComfyUI ha devuelto un estado desconocido.");
    }

    await new Promise((resolve) => setTimeout(resolve, INTERVALO_CONSULTA));
  }
}

/**
 * Muestra la imagen generada en la previsualización.
 */
function mostrarImagenGenerada(imageUrl) {
  // Evitar reutilizar una imagen almacenada en caché
  const separador = imageUrl.includes("?") ? "&" : "?";

  imagenGenerada.src = `${imageUrl}${separador}t=${Date.now()}`;

  imagenGenerada.classList.remove("hidden");
  placeholderGenerada.classList.add("hidden");
}

/**
 * Gestiona el proceso completo de modificación de imagen.
 */
formulario.addEventListener("submit", async (evento) => {
  evento.preventDefault();

  if (!validarFormulario()) {
    return;
  }

  try {
    // Evitar envíos duplicados
    botonGenerar.disabled = true;
    botonGenerar.textContent = "Generando imagen...";

    // Preparar la zona de resultados
    imagenGenerada.src = "";
    imagenGenerada.classList.add("hidden");
    placeholderGenerada.textContent = "Enviando imagen a ComfyUI...";
    placeholderGenerada.classList.remove("hidden");

    // Enviar formulario y obtener identificador
    const promptId = await enviarFormulario();

    // Esperar hasta que termine la generación
    placeholderGenerada.textContent = "ComfyUI está generando la imagen...";
    const imageUrl = await esperarGeneracion(promptId);

    // Mostrar resultado
    mostrarImagenGenerada(imageUrl);
  } catch (error) {
    console.error("Error al modificar la imagen:", error);

    placeholderGenerada.textContent = error.message;
    placeholderGenerada.classList.remove("hidden");

    alert(error.message);
  } finally {
    // Permitir nuevos intentos
    botonGenerar.disabled = false;
    botonGenerar.textContent = "Generar Imagen";
  }
});
