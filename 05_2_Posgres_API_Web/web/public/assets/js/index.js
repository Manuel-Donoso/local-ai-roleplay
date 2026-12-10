const API = "/api";

const resultado = document.getElementById("resultado");
const estadoTexto = document.getElementById("estadoTexto");

// Mostrar la respuesta JSON de la API.
function mostrarResultado(datos) {
  resultado.textContent = JSON.stringify(datos, null, 2);
}

// Función común para realizar peticiones HTTP.
async function peticion(endpoint, opciones = {}) {
  try {
    const respuesta = await fetch(`${API}${endpoint}`, {
      ...opciones,
      headers: {
        "Content-Type": "application/json",
        ...opciones.headers,
      },
    });

    const datos = await respuesta.json();

    mostrarResultado({
      http_status: respuesta.status,
      ...datos,
    });

    return { respuesta, datos };
  } catch (error) {
    mostrarResultado({
      success: false,
      message: "No se pudo conectar con la API",
      error: error.message,
    });

    return null;
  }
}

// Comprobar conexión con PHP y PostgreSQL.
async function comprobarHealth() {
  const resultadoPeticion = await peticion("/health");

  if (!resultadoPeticion) {
    estadoTexto.textContent = "No se pudo conectar con la API";
    return;
  }

  const { respuesta, datos } = resultadoPeticion;

  estadoTexto.textContent =
    respuesta.ok && datos.success
      ? "API y PostgreSQL operativos"
      : "Error en la conexión";
}

// Listar personajes.
async function listarPersonajes() {
  await peticion("/personajes");
}

// Consultar un personaje por ID.
async function consultarPersonaje() {
  const id = document.getElementById("personajeId").value;

  if (!id || Number(id) < 1) {
    alert("Introduce un ID válido.");
    return;
  }

  const resultadoPeticion = await peticion(`/personajes/${id}`);

  if (resultadoPeticion?.datos?.datos) {
    cargarFormulario(resultadoPeticion.datos.datos);
  }
}

// Cargar los datos de un personaje en el formulario.
function cargarFormulario(personaje) {
  document.getElementById("personajeId").value = personaje.id ?? "";
  document.getElementById("nombre").value = personaje.nombre ?? "";
  document.getElementById("edad").value = personaje.edad ?? "";
  document.getElementById("ocupacion").value = personaje.ocupacion ?? "";
  document.getElementById("ciudad").value = personaje.ciudad ?? "";
  document.getElementById("descripcion").value = personaje.descripcion ?? "";
  document.getElementById("datosExtra").value = JSON.stringify(
    personaje.datos_extra ?? {},
    null,
    2,
  );
  document.getElementById("activo").checked = personaje.activo ?? true;
}

// Obtener los datos del formulario.
function obtenerDatosFormulario() {
  const datosExtraTexto = document.getElementById("datosExtra").value.trim();

  let datosExtra;

  try {
    datosExtra = JSON.parse(datosExtraTexto || "{}");
  } catch {
    throw new Error("El campo Datos extra no contiene un JSON válido.");
  }

  return {
    nombre: document.getElementById("nombre").value.trim(),
    edad:
      document.getElementById("edad").value === ""
        ? null
        : Number(document.getElementById("edad").value),
    ocupacion: document.getElementById("ocupacion").value.trim() || null,
    ciudad: document.getElementById("ciudad").value.trim() || null,
    descripcion: document.getElementById("descripcion").value.trim() || null,
    datos_extra: datosExtra,
    activo: document.getElementById("activo").checked,
  };
}

// Crear personaje.
async function crearPersonaje(evento) {
  evento.preventDefault();

  try {
    const datos = obtenerDatosFormulario();

    if (!datos.nombre) {
      alert("El nombre es obligatorio.");
      return;
    }

    await peticion("/personajes", {
      method: "POST",
      body: JSON.stringify(datos),
    });
  } catch (error) {
    mostrarResultado({ success: false, message: error.message });
  }
}

// Actualizar personaje.
async function actualizarPersonaje() {
  const id = document.getElementById("personajeId").value;

  if (!id || Number(id) < 1) {
    alert("Introduce el ID del personaje que quieres actualizar.");
    return;
  }

  try {
    const datos = obtenerDatosFormulario();

    if (!datos.nombre) {
      alert("El nombre es obligatorio.");
      return;
    }

    await peticion(`/personajes/${id}`, {
      method: "PUT",
      body: JSON.stringify(datos),
    });
  } catch (error) {
    mostrarResultado({ success: false, message: error.message });
  }
}

// Eliminar personaje.
async function eliminarPersonaje() {
  const id = document.getElementById("personajeId").value;

  if (!id || Number(id) < 1) {
    alert("Introduce el ID del personaje que quieres eliminar.");
    return;
  }

  if (!confirm(`¿Seguro que quieres eliminar el personaje ${id}?`)) {
    return;
  }

  await peticion(`/personajes/${id}`, {
    method: "DELETE",
  });
}

// Buscar mensajes por emoción.
async function buscarMensajes() {
  const emocion = document.getElementById("emocionBuscar").value.trim();

  if (!emocion) {
    alert("Introduce una emoción.");
    return;
  }

  const parametros = new URLSearchParams({ emocion });

  await peticion(`/mensajes/buscar?${parametros.toString()}`);
}

// Obtener emociones distintas.
async function obtenerEmociones() {
  await peticion("/mensajes/emociones");
}

// Obtener estadísticas de emociones.
async function obtenerEstadisticas() {
  await peticion("/mensajes/emociones/estadisticas");
}

// Eventos de los botones.
document.getElementById("btnHealth").addEventListener("click", comprobarHealth);

document
  .getElementById("btnListar")
  .addEventListener("click", listarPersonajes);

document
  .getElementById("btnConsultar")
  .addEventListener("click", consultarPersonaje);

document
  .getElementById("btnEliminar")
  .addEventListener("click", eliminarPersonaje);

document
  .getElementById("formPersonaje")
  .addEventListener("submit", crearPersonaje);

document
  .getElementById("btnActualizar")
  .addEventListener("click", actualizarPersonaje);

document
  .getElementById("btnBuscarEmocion")
  .addEventListener("click", buscarMensajes);

document
  .getElementById("btnEmociones")
  .addEventListener("click", obtenerEmociones);

document
  .getElementById("btnEstadisticas")
  .addEventListener("click", obtenerEstadisticas);

document.getElementById("btnLimpiarResultado").addEventListener("click", () => {
  resultado.textContent = "Aquí aparecerán las respuestas de los endpoints.";
});

// Comprobaciones iniciales.
comprobarHealth();
