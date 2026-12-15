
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

  // Identificador temporal del personaje que vamos a cargar.
  const personajeId = 2;

  // Configuración que se rellenará desde PostgreSQL.
  let characterConfig = null;

  // Historial temporal de la conversación.
  const conversationHistory = [];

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

    // Actualizar las imágenes del personaje.
    if (cfg.avatar) {
      if (sidebarAvatar) {
        sidebarAvatar.src = cfg.avatar;
        sidebarAvatar.alt = `Retrato de ${cfg.name}`;
      }

      if (headerAvatar) {
        headerAvatar.src = cfg.avatar;
        headerAvatar.alt = `Avatar de ${cfg.name}`;
      }

      // Actualizar el fondo de la interfaz.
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
   *
   * Las rutas almacenadas en PostgreSQL son relativas
   * a la raíz pública de la web.
   */
  function obtenerRutaImagen(imagen) {
    if (!imagen?.ruta) return null;

    const ruta = imagen.ruta.startsWith("/")
      ? imagen.ruta
      : `/${imagen.ruta}`;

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

      // PostgreSQL devuelve los campos JSONB como cadenas.
      const configuracion =
        typeof personaje.configuracion === "string"
          ? JSON.parse(personaje.configuracion)
          : personaje.configuracion || {};

      // Recuperar las imágenes activas desde PostgreSQL.
      const imagenes = Array.isArray(personaje.imagenes)
        ? personaje.imagenes
        : [];

      // Buscar la imagen principal (avatar).
      const imagenPrincipal = imagenes.find(
        (imagen) => imagen.tipo === "principal",
      );

      // Buscar la imagen de referencia.
      const imagenReferencia = imagenes.find(
        (imagen) => imagen.tipo === "referencia",
      );

      // Construir la configuración utilizada por el chat.
      characterConfig = {
        id: personaje.id,
        name: personaje.nombre,
        subtitle: "Conversación privada · PostgreSQL",

        // Imágenes procedentes de PostgreSQL.
        avatar: obtenerRutaImagen(imagenPrincipal),
        referencia: obtenerRutaImagen(imagenReferencia),

        modelo: configuracion.modelo || "qwen3.5:9b",
        personalidad: personaje.system_prompt || "",
      };

      if (!characterConfig.personalidad.trim()) {
        throw new Error("El personaje no tiene un system_prompt configurado.");
      }

      // Inicializar el historial con la personalidad recuperada.
      conversationHistory.length = 0;

      conversationHistory.push({
        role: "system",
        content: characterConfig.personalidad,
      });

      // Actualizar la interfaz.
      syncCharacterUI(characterConfig);

      console.log("Personaje cargado desde PostgreSQL:", characterConfig);

      console.log("Imágenes del personaje:", {
        principal: characterConfig.avatar,
        referencia: characterConfig.referencia,
      });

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

  function autoResizeTextarea() {
    if (!messageInput) return;

    messageInput.style.height = "auto";
    messageInput.style.height = `${messageInput.scrollHeight}px`;
  }

  function getCurrentTime() {
    return new Date().toLocaleTimeString("es-ES", {
      hour: "2-digit",
      minute: "2-digit",
    });
  }

  function hideEmptyState() {
    if (chatEmpty) chatEmpty.hidden = true;
  }

  function scrollToBottom() {
    if (!chatMessages) return;
    chatMessages.scrollTop = chatMessages.scrollHeight;
  }

  /**
   * type: "user" | "dialogue" | "description" | "system"
   */
  function appendMessage({
    type = "dialogue",
    sender = characterConfig?.name || "Sistema",
    text = "",
    time = getCurrentTime(),
  }) {
    hideEmptyState();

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

    chatMessages.appendChild(article);
    scrollToBottom();
  }

  function setTyping(isTyping) {
    if (!typingIndicator) return;

    typingIndicator.hidden = !isTyping;

    if (sendButton) sendButton.disabled = isTyping;

    if (isTyping) scrollToBottom();
  }

  /**
   * Envía el historial temporal a Ollama a través de PHP.
   */
  async function generateLocalReply(userText) {
    setTyping(true);

    // Añadir el mensaje del usuario al historial.
    conversationHistory.push({
      role: "user",
      content: userText,
    });

    try {
      const inicio = performance.now();

      const respuesta = await fetch("/api/ollama/chat", {
        method: "POST",
        headers: {
          "Content-Type": "application/json",
        },
        body: JSON.stringify({
          modelo: characterConfig.modelo,
          mensajes: conversationHistory,
        }),
      });

      const data = await respuesta.json();

      if (!respuesta.ok || !data.success) {
        throw new Error(data.error || "Error al comunicarse con Ollama.");
      }

      const contenido = data.respuesta?.message?.content;

      if (!contenido) {
        throw new Error("Ollama no devolvió contenido.");
      }

      // Guardar la respuesta en el historial temporal.
      conversationHistory.push({
        role: "assistant",
        content: contenido,
      });

      appendMessage({
        type: "dialogue",
        sender: characterConfig.name,
        text: contenido,
      });

      const tiempoTotal = (performance.now() - inicio) / 1000;

      console.log(`Tiempo de respuesta: ${tiempoTotal.toFixed(2)} segundos`);

      // Mostrar métricas de generación en consola.
      if (data.respuesta) {
        console.table({
          total_duration: data.respuesta.total_duration,
          load_duration: data.respuesta.load_duration,
          prompt_eval_duration: data.respuesta.prompt_eval_duration,
          eval_duration: data.respuesta.eval_duration,
          prompt_eval_count: data.respuesta.prompt_eval_count,
          eval_count: data.respuesta.eval_count,
        });
      }
    } catch (error) {
      console.error("Error al generar respuesta:", error);

      // Retirar el mensaje del usuario del historial si falla la petición.
      conversationHistory.pop();

      appendMessage({
        type: "system",
        text: `Error al generar la respuesta: ${error.message}`,
      });
    } finally {
      setTyping(false);
    }
  }

  messageInput?.addEventListener("input", autoResizeTextarea);

  // Enter envía el mensaje; Shift + Enter añade un salto de línea.
  messageInput?.addEventListener("keydown", (event) => {
    if (event.key === "Enter" && !event.shiftKey) {
      event.preventDefault();
      messageForm?.requestSubmit();
    }
  });

  messageForm?.addEventListener("submit", async (event) => {
    event.preventDefault();

    const text = messageInput.value.trim();

    if (!text) return;

    // Evitar enviar mensajes antes de cargar el personaje.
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

    await generateLocalReply(text);
  });

  document.querySelectorAll(".quick-action-btn").forEach((btn) => {
    btn.addEventListener("click", () => {
      const action = btn.dataset.quickAction;

      if (action === "clear") {
        chatMessages.querySelectorAll(".message").forEach((msg) => msg.remove());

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

  bookButton?.addEventListener("click", () => {
    appendMessage({
      type: "system",
      text: "Libro / notas: conecta aquí tu modal o panel de notas.",
    });
  });

  settingsButton?.addEventListener("click", () => {
    appendMessage({
      type: "system",
      text: "Configuración: conecta aquí tu modal de ajustes.",
    });
  });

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

  // Inicializar la interfaz y cargar el personaje desde PostgreSQL.
  autoResizeTextarea();

  cargarPersonaje();
});
