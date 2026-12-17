document.addEventListener("DOMContentLoaded", () => {
  const messageForm = document.getElementById("messageForm");
  const messageInput = document.getElementById("messageInput");
  const sendButton = document.getElementById("sendButton");
  const chatMessages = document.getElementById("chatMessages");
  const chatEmpty = document.getElementById("chatEmpty");
  const typingIndicator = document.getElementById("typingIndicator");

  const bookButton = document.getElementById("bookButton");
  const settingsButton = document.getElementById("settingsButton");
  const shareCharacterButton = document.getElementById("shareCharacterButton");

  // Identificadores de la conversación y del personaje.
  const personajeId = 2;
  const conversacionId = 3;

  // Configuración visual del personaje.
  let characterConfig = null;

  // Estado del historial.
  let historialCargado = false;
  let cargandoAnteriores = false;
  let hayMensajesAnteriores = true;
  let primerMensajeId = null;
  let permitirCargaAnteriores = false;

  // Número de mensajes recuperados en cada petición.
  const LIMITE_MENSAJES = 10;

  /**
   * Actualiza los elementos visuales del personaje.
   */
  function syncCharacterUI(cfg) {
    const headerName = document.getElementById("headerCharacterName");
    const sidebarName = document.getElementById("sidebarCharacterName");
    const sidebarSubtitle = document.getElementById("sidebarCharacterSubtitle");
    const sidebarAvatar = document.getElementById("sidebarAvatar");
    const headerAvatar = document.getElementById("characterAvatar");
    const idBadge = document.getElementById("characterIdBadge");

    if (headerName) headerName.textContent = cfg.name;
    if (sidebarName) sidebarName.textContent = cfg.name;
    if (sidebarSubtitle) sidebarSubtitle.textContent = cfg.subtitle;
    if (idBadge) idBadge.textContent = `ID: ${cfg.id}`;

    if (cfg.avatar) {
      if (sidebarAvatar) {
        sidebarAvatar.src = cfg.avatar;
        sidebarAvatar.alt = `Retrato de ${cfg.name}`;
      }

      if (headerAvatar) {
        headerAvatar.src = cfg.avatar;
        headerAvatar.alt = `Avatar de ${cfg.name}`;
      }

      document.documentElement.style.setProperty(
        "--bg-wallpaper",
        `url("${cfg.avatar}")`,
      );
    } else {
      console.warn("El personaje no tiene una imagen principal.");
    }

    document.title = `${cfg.name} - Conversación`;
  }

  /**
   * Convierte la ruta de una imagen en una URL absoluta.
   */
  function obtenerRutaImagen(imagen) {
    if (!imagen?.ruta) return null;

    const ruta = imagen.ruta.startsWith("/") ? imagen.ruta : `/${imagen.ruta}`;

    return new URL(ruta, window.location.origin).href;
  }

  /**
   * Recupera los datos del personaje desde la API.
   */
  async function cargarPersonaje() {
    try {
      const respuesta = await fetch(`/api/personajes/${personajeId}`);
      const data = await respuesta.json();

      if (!respuesta.ok || !data.success || !data.personaje) {
        throw new Error(data.error || "No se pudo recuperar el personaje.");
      }

      const personaje = data.personaje;

      const imagenes = Array.isArray(personaje.imagenes)
        ? personaje.imagenes
        : [];

      const imagenPrincipal = imagenes.find(
        (imagen) => imagen.tipo === "principal",
      );

      const imagenReferencia = imagenes.find(
        (imagen) => imagen.tipo === "referencia",
      );

      characterConfig = {
        id: personaje.id,
        name: personaje.nombre,
        subtitle: "Conversación privada · PostgreSQL",
        avatar: obtenerRutaImagen(imagenPrincipal),
        referencia: obtenerRutaImagen(imagenReferencia),
      };

      syncCharacterUI(characterConfig);

      console.log("Personaje cargado desde PostgreSQL:", characterConfig);

      return true;
    } catch (error) {
      console.error("Error al cargar el personaje:", error);

      appendMessage({
        type: "system",
        text: `No se pudo cargar el personaje: ${error.message}`,
      });

      return false;
    }
  }

  /**
   * Ajusta automáticamente la altura del textarea.
   */
  function autoResizeTextarea() {
    if (!messageInput) return;

    messageInput.style.height = "auto";
    messageInput.style.height = `${messageInput.scrollHeight}px`;
  }

  /**
   * Obtiene la hora actual.
   */
  function getCurrentTime() {
    return new Date().toLocaleTimeString("es-ES", {
      hour: "2-digit",
      minute: "2-digit",
    });
  }

  /**
   * Convierte la fecha de PostgreSQL a hora local.
   */
  function formatearHora(fecha) {
    if (!fecha) return getCurrentTime();

    const fechaISO = fecha.replace(" ", "T");
    const fechaObjeto = new Date(fechaISO);

    if (Number.isNaN(fechaObjeto.getTime())) {
      return getCurrentTime();
    }

    return fechaObjeto.toLocaleTimeString("es-ES", {
      hour: "2-digit",
      minute: "2-digit",
    });
  }

  /**
   * Oculta el mensaje de conversación vacía.
   */
  function hideEmptyState() {
    if (chatEmpty) chatEmpty.hidden = true;
  }

  function scrollToBottom() {
    if (!chatMessages) return;

    requestAnimationFrame(() => {
      chatMessages.scrollTop = chatMessages.scrollHeight;
    });
  }
  /**
   * Crea el elemento visual de un mensaje.
   *
   * No lo inserta en el chat.
   */
  function crearElementoMensaje({
    type = "dialogue",
    sender = characterConfig?.name || "Sistema",
    text = "",
    time = getCurrentTime(),
  }) {
    const article = document.createElement("article");
    article.classList.add("message", `message-${type}`);

    if (type === "dialogue" && sender) {
      const senderEl = document.createElement("span");
      senderEl.className = "sender-name";
      senderEl.textContent = sender;
      article.appendChild(senderEl);
    }

    const contentEl = document.createElement("div");
    contentEl.className = "message-content";
    contentEl.textContent = text;
    article.appendChild(contentEl);

    if (type !== "system") {
      const timeEl = document.createElement("span");
      timeEl.className = "time";
      timeEl.textContent = time;
      article.appendChild(timeEl);
    }

    return article;
  }

  /**
   * Añade un mensaje al final de la conversación.
   */
  function appendMessage({
    type = "dialogue",
    sender = characterConfig?.name || "Sistema",
    text = "",
    time = getCurrentTime(),
  }) {
    hideEmptyState();

    const article = crearElementoMensaje({
      type,
      sender,
      text,
      time,
    });

    chatMessages.appendChild(article);
    scrollToBottom();
  }

  /**
   * Convierte un mensaje de PostgreSQL en un elemento visual.
   */
  function crearMensajeDesdeHistorial(mensaje) {
    const esUsuario = mensaje.emisor_tipo === "usuario";

    return crearElementoMensaje({
      type: esUsuario ? "user" : "dialogue",
      sender: esUsuario ? "" : characterConfig.name,
      text: mensaje.contenido,
      time: formatearHora(mensaje.creado_en),
    });
  }

  /**
   * Recupera los últimos 10 mensajes de la conversación.
   */
  async function cargarHistorial() {
    try {
      const respuesta = await fetch(
        `/api/mensajes?conversacion_id=${conversacionId}`,
      );

      const data = await respuesta.json();

      if (!respuesta.ok || !data.success) {
        throw new Error(data.error || "No se pudo recuperar el historial.");
      }

      if (!Array.isArray(data.mensajes)) {
        throw new Error("El historial recibido no tiene un formato válido.");
      }

      chatMessages
        .querySelectorAll(".message")
        .forEach((mensaje) => mensaje.remove());

      data.mensajes.forEach((mensaje) => {
        chatMessages.appendChild(crearMensajeDesdeHistorial(mensaje));
      });

      if (data.mensajes.length > 0) {
        primerMensajeId = Number(data.mensajes[0].id);
      } else {
        primerMensajeId = null;
        hayMensajesAnteriores = false;
      }

      hayMensajesAnteriores = data.mensajes.length === LIMITE_MENSAJES;

      historialCargado = true;

      if (data.mensajes.length === 0 && chatEmpty) {
        chatEmpty.hidden = false;
      }

      console.log(
        `Historial inicial recuperado: ${data.mensajes.length} mensajes.`,
      );

      scrollToBottom();

      // Activar la paginación después de posicionar el chat al final.
      requestAnimationFrame(() => {
        requestAnimationFrame(() => {
          permitirCargaAnteriores = true;
        });
      });

      return true;
    } catch (error) {
      console.error("Error al recuperar el historial:", error);

      appendMessage({
        type: "system",
        text: `No se pudo recuperar el historial: ${error.message}`,
      });

      return false;
    }
  }

  /**
   * Recupera los 10 mensajes anteriores al primero visible.
   *
   * Los inserta al principio y conserva la posición del scroll.
   */
  async function cargarMensajesAnteriores() {
    if (
      !historialCargado ||
      cargandoAnteriores ||
      !hayMensajesAnteriores ||
      primerMensajeId === null
    ) {
      return;
    }

    cargandoAnteriores = true;

    // Guardar la posición actual del contenedor.
    const alturaAnterior = chatMessages.scrollHeight;
    const posicionAnterior = chatMessages.scrollTop;

    try {
      const respuesta = await fetch(
        `/api/mensajes?conversacion_id=${conversacionId}&antes_de_id=${primerMensajeId}`,
      );

      const data = await respuesta.json();

      if (!respuesta.ok || !data.success) {
        throw new Error(
          data.error || "No se pudieron recuperar los mensajes anteriores.",
        );
      }

      if (!Array.isArray(data.mensajes)) {
        throw new Error("Los mensajes anteriores tienen un formato inválido.");
      }

      if (data.mensajes.length === 0) {
        hayMensajesAnteriores = false;
        console.log("No quedan mensajes anteriores.");
        return;
      }

      // Insertar los mensajes antiguos antes del primer mensaje visible.
      const primerElemento = chatMessages.querySelector(".message");

      const fragmento = document.createDocumentFragment();

      data.mensajes.forEach((mensaje) => {
        fragmento.appendChild(crearMensajeDesdeHistorial(mensaje));
      });

      if (primerElemento) {
        chatMessages.insertBefore(fragmento, primerElemento);
      } else {
        chatMessages.appendChild(fragmento);
      }

      // Actualizar el ID más antiguo.
      primerMensajeId = Number(data.mensajes[0].id);

      // Si llegan menos de 10, hemos alcanzado el principio.
      if (data.mensajes.length < LIMITE_MENSAJES) {
        hayMensajesAnteriores = false;
      }

      // Restaurar la posición visual del usuario.
      const alturaNueva = chatMessages.scrollHeight;

      chatMessages.scrollTop =
        posicionAnterior + (alturaNueva - alturaAnterior);

      console.log(
        `Mensajes anteriores recuperados: ${data.mensajes.length}. Primer ID: ${primerMensajeId}`,
      );
    } catch (error) {
      console.error("Error al cargar mensajes anteriores:", error);

      appendMessage({
        type: "system",
        text: `No se pudieron cargar los mensajes anteriores: ${error.message}`,
      });
    } finally {
      cargandoAnteriores = false;
    }
  }

  /**
   * Detecta cuándo el usuario llega al principio del chat.
   */
  chatMessages?.addEventListener("scroll", () => {
    if (!permitirCargaAnteriores) return;

    if (chatMessages.scrollTop <= 50) {
      cargarMensajesAnteriores();
    }
  });
  /**
   * Controla el indicador de escritura.
   */
  function setTyping(isTyping) {
    if (!typingIndicator) return;

    typingIndicator.hidden = !isTyping;

    if (sendButton) sendButton.disabled = isTyping;

    if (isTyping) scrollToBottom();
  }

  /**
   * Envía un mensaje a PHP.
   *
   * JavaScript solamente envía:
   * - conversacion_id
   * - contenido
   */
  async function enviarMensaje(contenido) {
    setTyping(true);

    try {
      const inicio = performance.now();

      const respuesta = await fetch("/api/mensajes", {
        method: "POST",
        headers: {
          "Content-Type": "application/json",
        },
        body: JSON.stringify({
          conversacion_id: conversacionId,
          contenido: contenido,
        }),
      });

      const data = await respuesta.json();

      if (!respuesta.ok || !data.success) {
        throw new Error(data.error || "No se pudo procesar el mensaje.");
      }

      const mensajePersonaje = data.mensaje_personaje;

      if (!mensajePersonaje?.contenido) {
        throw new Error(
          "El servidor no ha devuelto la respuesta del personaje.",
        );
      }

      appendMessage({
        type: "dialogue",
        sender: characterConfig.name,
        text: mensajePersonaje.contenido,
        time: formatearHora(mensajePersonaje.creado_en),
      });

      const tiempoTotal = (performance.now() - inicio) / 1000;

      console.log(
        `Tiempo total de respuesta: ${tiempoTotal.toFixed(2)} segundos`,
      );

      console.log("Mensaje guardado:", data.mensaje_usuario);
      console.log("Respuesta guardada:", mensajePersonaje);
    } catch (error) {
      console.error("Error al enviar el mensaje:", error);

      appendMessage({
        type: "system",
        text: `Error al generar la respuesta: ${error.message}`,
      });
    } finally {
      setTyping(false);
    }
  }

  // ----------------------------------------------------------
  // EVENTOS DE LA INTERFAZ
  // ----------------------------------------------------------

  messageInput?.addEventListener("input", autoResizeTextarea);

  // Enter envía el mensaje; Shift + Enter añade un salto de línea.
  messageInput?.addEventListener("keydown", (event) => {
    if (event.key === "Enter" && !event.shiftKey) {
      event.preventDefault();
      messageForm?.requestSubmit();
    }
  });

  // Envío del formulario.
  messageForm?.addEventListener("submit", async (event) => {
    event.preventDefault();

    const text = messageInput.value.trim();

    if (!text) return;

    if (!historialCargado) {
      appendMessage({
        type: "system",
        text: "Estamos recuperando la conversación. Espera un momento.",
      });

      return;
    }

    if (!characterConfig) {
      appendMessage({
        type: "system",
        text: "El personaje todavía no está cargado.",
      });

      return;
    }

    if (sendButton?.disabled) return;

    appendMessage({
      type: "user",
      text,
    });

    messageInput.value = "";
    autoResizeTextarea();

    await enviarMensaje(text);
  });

  // ----------------------------------------------------------
  // ACCIONES RÁPIDAS
  // ----------------------------------------------------------

  document.querySelectorAll(".quick-action-btn").forEach((btn) => {
    btn.addEventListener("click", () => {
      const action = btn.dataset.quickAction;

      if (action === "clear") {
        chatMessages
          .querySelectorAll(".message")
          .forEach((msg) => msg.remove());

        if (chatEmpty) chatEmpty.hidden = false;
      } else if (action === "notes") {
        bookButton?.click();
      } else {
        appendMessage({
          type: "system",
          text: `Acción rápida "${action}" lista para conectar con tu lógica.`,
        });
      }
    });
  });

  // ----------------------------------------------------------
  // LIBRO / MEMORIAS LARGAS
  // ----------------------------------------------------------

  const memoryModal = document.getElementById("memoryModal");
  const closeMemoryModal = document.getElementById("closeMemoryModal");
  const memoryStatus = document.getElementById("memoryStatus");
  const memoryCategories = document.getElementById("memoryCategories");
  const memoryTotal = document.getElementById("memoryTotal");

  // Elementos del formulario de memorias.
  const addMemoryButton = document.getElementById("addMemoryButton");
  const memoryForm = document.getElementById("memoryForm");
  const memoryFormTitle = document.getElementById("memoryFormTitle");
  const memoryCategory = document.getElementById("memoryCategory");
  const memoryContent = document.getElementById("memoryContent");
  const memoryImportance = document.getElementById("memoryImportance");
  const saveMemoryButton = document.getElementById("saveMemoryButton");
  const cancelMemoryButton = document.getElementById("cancelMemoryButton");

  // Categorías disponibles para las memorias largas.
  const categoriasMemoria = {
    identidad: "Identidad",
    preferencias: "Preferencias",
    relaciones: "Relaciones",
    acontecimientos: "Acontecimientos",
    acuerdos: "Acuerdos",
  };

  // ID de la memoria que estamos editando.
  // null significa que estamos creando una memoria nueva.
  let memoriaEditandoId = null;

  /**
   * Muestra el formulario para crear una memoria.
   */
  function mostrarFormularioNuevaMemoria() {
    memoriaEditandoId = null;

    memoryForm.reset();

    memoryFormTitle.textContent = "Añadir memoria";
    saveMemoryButton.textContent = "Guardar memoria";

    memoryForm.hidden = false;
    memoryStatus.hidden = true;

    memoryContent.focus();
  }

  /**
   * Muestra el formulario con los datos de una memoria existente.
   */
  function mostrarFormularioEdicion(memoria) {
    memoriaEditandoId = memoria.id;

    memoryForm.reset();

    memoryFormTitle.textContent = "Editar memoria";
    saveMemoryButton.textContent = "Guardar cambios";

    memoryCategory.value = categoriasMemoria[memoria.categoria]
      ? memoria.categoria
      : "identidad";

    memoryContent.value = memoria.contenido;
    memoryImportance.value = memoria.importancia ?? 5;

    memoryForm.hidden = false;
    memoryStatus.hidden = true;

    memoryContent.focus();
  }

  /**
   * Oculta y limpia el formulario.
   */
  function cancelarFormularioMemoria() {
    memoriaEditandoId = null;

    memoryForm.reset();
    memoryForm.hidden = true;

    memoryFormTitle.textContent = "Añadir memoria";
    saveMemoryButton.textContent = "Guardar memoria";
  }

  /**
   * Crea la tarjeta visual de una memoria.
   */
  function crearTarjetaMemoria(memoria) {
    const tarjeta = document.createElement("article");
    tarjeta.className = "memory-card";

    const contenido = document.createElement("p");
    contenido.className = "memory-card-content";
    contenido.textContent = memoria.contenido;

    const importancia = document.createElement("span");
    importancia.className = "memory-card-importance";
    importancia.textContent = `Importancia: ${memoria.importancia}/10`;

    const acciones = document.createElement("div");
    acciones.className = "memory-card-actions";

    // Botón para editar la memoria.
    const editarButton = document.createElement("button");
    editarButton.type = "button";
    editarButton.className = "memory-edit-button";
    editarButton.textContent = "Editar";

    editarButton.addEventListener("click", () => {
      mostrarFormularioEdicion(memoria);
    });

    // Botón para eliminar la memoria.
    const eliminarButton = document.createElement("button");
    eliminarButton.type = "button";
    eliminarButton.className = "memory-delete-button";
    eliminarButton.textContent = "Eliminar";

    eliminarButton.addEventListener("click", () => {
      eliminarMemoria(memoria);
    });

    acciones.append(editarButton, eliminarButton);

    tarjeta.append(contenido, importancia, acciones);

    return tarjeta;
  }

  /**
   * Recupera y muestra las memorias largas del personaje.
   */
  async function cargarMemorias() {
    memoryStatus.hidden = false;
    memoryStatus.textContent = "Cargando memorias...";

    memoryCategories.innerHTML = "";
    memoryTotal.textContent = "0 memorias";

    try {
      const respuesta = await fetch(`/api/memorias/largas/${personajeId}`);

      const datos = await respuesta.json();

      if (!respuesta.ok || !datos.success) {
        throw new Error(
          datos.error || "No se pudieron recuperar las memorias.",
        );
      }

      const memorias = Array.isArray(datos.memorias) ? datos.memorias : [];

      memoryTotal.textContent = `${memorias.length} ${
        memorias.length === 1 ? "memoria" : "memorias"
      }`;

      if (memorias.length === 0) {
        memoryStatus.textContent =
          "Este personaje todavía no tiene memorias largas.";
        return;
      }

      memoryStatus.hidden = true;

      // Agrupar las memorias por categoría.
      const grupos = {};

      memorias.forEach((memoria) => {
        const categoria = memoria.categoria || "sin_categoria";

        if (!grupos[categoria]) {
          grupos[categoria] = [];
        }

        grupos[categoria].push(memoria);
      });

      // Mostrar las categorías en el orden establecido.
      Object.entries(categoriasMemoria).forEach(([clave, nombre]) => {
        const memoriasCategoria = grupos[clave];

        if (!memoriasCategoria || memoriasCategoria.length === 0) {
          return;
        }

        const seccion = document.createElement("section");
        seccion.className = "memory-category";

        const titulo = document.createElement("h3");
        titulo.textContent = nombre;

        seccion.appendChild(titulo);

        memoriasCategoria.forEach((memoria) => {
          seccion.appendChild(crearTarjetaMemoria(memoria));
        });

        memoryCategories.appendChild(seccion);
      });

      // Mostrar también categorías desconocidas, si las hubiera.
      Object.entries(grupos).forEach(([clave, memoriasCategoria]) => {
        if (categoriasMemoria[clave]) return;

        const seccion = document.createElement("section");
        seccion.className = "memory-category";

        const titulo = document.createElement("h3");
        titulo.textContent = "Otras memorias";

        seccion.appendChild(titulo);

        memoriasCategoria.forEach((memoria) => {
          seccion.appendChild(crearTarjetaMemoria(memoria));
        });

        memoryCategories.appendChild(seccion);
      });
    } catch (error) {
      console.error("Error al cargar las memorias:", error);

      memoryStatus.hidden = false;
      memoryStatus.textContent =
        "No se pudieron cargar las memorias. Inténtalo de nuevo.";
    }
  }

  /**
   * Elimina una memoria larga del personaje.
   */
  async function eliminarMemoria(memoria) {
    const confirmar = window.confirm(
      "¿Seguro que quieres eliminar esta memoria? Esta acción no se puede deshacer.",
    );

    if (!confirmar) {
      return;
    }

    try {
      const respuesta = await fetch(
        `/api/memorias/largas/${personajeId}/${memoria.id}`,
        {
          method: "DELETE",
        },
      );

      const datos = await respuesta.json();

      if (!respuesta.ok || !datos.success) {
        throw new Error(datos.error || "No se pudo eliminar la memoria.");
      }

      // Actualizar el listado después de eliminar.
      await cargarMemorias();
    } catch (error) {
      console.error("Error al eliminar la memoria:", error);

      memoryStatus.hidden = false;
      memoryStatus.textContent =
        error.message || "No se pudo eliminar la memoria.";
    }
  }

  /**
   * Abre el modal y recupera las memorias del personaje.
   */
  async function abrirMemorias() {
    if (!memoryModal) return;

    cancelarFormularioMemoria();

    memoryModal.hidden = false;
    memoryModal.setAttribute("aria-hidden", "false");

    await cargarMemorias();
  }

  /**
   * Guarda una memoria nueva o actualiza una existente.
   */
  async function guardarMemoria(evento) {
    evento.preventDefault();

    const contenido = memoryContent.value.trim();
    const categoria = memoryCategory.value;
    const importancia = Number(memoryImportance.value);

    if (!contenido) {
      memoryContent.focus();
      return;
    }

    if (!Number.isInteger(importancia) || importancia < 1 || importancia > 10) {
      memoryImportance.focus();
      return;
    }

    const memoria = {
      categoria,
      contenido,
      importancia,
    };

    const editando = memoriaEditandoId !== null;

    const url = editando
      ? `/api/memorias/largas/${personajeId}/${memoriaEditandoId}`
      : `/api/memorias/largas/${personajeId}`;

    const metodo = editando ? "PUT" : "POST";

    saveMemoryButton.disabled = true;
    saveMemoryButton.textContent = "Guardando...";

    try {
      const respuesta = await fetch(url, {
        method: metodo,
        headers: {
          "Content-Type": "application/json",
        },
        body: JSON.stringify(memoria),
      });

      const datos = await respuesta.json();

      if (!respuesta.ok || !datos.success) {
        throw new Error(datos.error || "No se pudo guardar la memoria.");
      }

      cancelarFormularioMemoria();

      await cargarMemorias();
    } catch (error) {
      console.error("Error al guardar la memoria:", error);

      memoryStatus.hidden = false;
      memoryStatus.textContent = `No se pudo guardar la memoria: ${error.message}`;
    } finally {
      saveMemoryButton.disabled = false;
      saveMemoryButton.textContent =
        memoriaEditandoId === null ? "Guardar memoria" : "Guardar cambios";
    }
  }

  /**
   * Cierra el modal.
   */
  function cerrarMemorias() {
    if (!memoryModal) return;

    cancelarFormularioMemoria();

    memoryModal.hidden = true;
    memoryModal.setAttribute("aria-hidden", "true");
  }

  // Abrir el formulario para crear una memoria.
  addMemoryButton?.addEventListener("click", mostrarFormularioNuevaMemoria);

  // Guardar una memoria nueva o modificada.
  memoryForm?.addEventListener("submit", guardarMemoria);

  // Cancelar la creación o edición.
  cancelMemoryButton?.addEventListener("click", cancelarFormularioMemoria);

  // Eventos del modal.
  bookButton?.addEventListener("click", abrirMemorias);
  closeMemoryModal?.addEventListener("click", cerrarMemorias);

  // Cerrar al pulsar fuera de la ventana.
  memoryModal?.addEventListener("click", (evento) => {
    if (evento.target === memoryModal) {
      cerrarMemorias();
    }
  });

  // Cerrar al pulsar Escape.
  document.addEventListener("keydown", (evento) => {
    if (evento.key === "Escape" && !memoryModal?.hidden) {
      cerrarMemorias();
    }
  });

  // ----------------------------------------------------------
  // CONFIGURACIÓN
  // ----------------------------------------------------------

  settingsButton?.addEventListener("click", () => {
    appendMessage({
      type: "system",
      text: "Configuración: conecta aquí tu modal de ajustes.",
    });
  });

  // ----------------------------------------------------------
  // COMPARTIR PERSONAJE
  // ----------------------------------------------------------

  shareCharacterButton?.addEventListener("click", async () => {
    if (!characterConfig) return;

    const info = `${characterConfig.name} (ID: ${characterConfig.id})`;

    try {
      await navigator.clipboard.writeText(info);

      appendMessage({
        type: "system",
        text: `Copiado al portapapeles: ${info}`,
      });
    } catch {
      appendMessage({
        type: "system",
        text: info,
      });
    }
  });

  // ----------------------------------------------------------
  // INICIALIZACIÓN
  // ----------------------------------------------------------

  async function inicializarChat() {
    autoResizeTextarea();

    const personajeCargado = await cargarPersonaje();

    if (!personajeCargado) return;

    await cargarHistorial();
  }

  inicializarChat();
});
