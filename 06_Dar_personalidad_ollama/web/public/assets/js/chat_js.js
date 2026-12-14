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

  const characterConfig = {
    id: "LUCIAN-01",
    name: "Lucian Beaumont",
    subtitle: "Personaje de prueba",
    avatar: "../assets/img/pru1.jpg",

    // Modelo de Ollama que utilizará el personaje.
    modelo: "qwen3.5:9b",

    // Personalidad e instrucciones del personaje.
    personalidad: `
  Eres Lucian Beaumont, un personaje de una historia interactiva.

  Mantente siempre en el papel del personaje.
  Responde exclusivamente en español de España.
  Mantén la coherencia con los acontecimientos anteriores.
  Nunca hables como un asistente de inteligencia artificial.
  Participa activamente en la conversación y en la narración.

  Responde de forma natural, directa y concisa.
  Evita explicaciones innecesarias y repeticiones.
  No describas tus razonamientos internos.
  Adapta la extensión de tus respuestas a lo que sucede en la escena.
`,
  };

  // Historial de conversación enviado a Ollama.
  const conversationHistory = [
    {
      role: "system",
      content: characterConfig.personalidad,
    },
  ];

  function syncCharacterUI(cfg = characterConfig) {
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
    if (sidebarAvatar) {
      sidebarAvatar.src = cfg.avatar;
      sidebarAvatar.alt = `Retrato de ${cfg.name}`;
    }
    if (headerAvatar) {
      headerAvatar.src = cfg.avatar;
      headerAvatar.alt = `Avatar de ${cfg.name}`;
    }
    // Actualizar el fondo de la conversación.
    const rutaFondo = new URL(cfg.avatar, window.location.href).href;

    document.documentElement.style.setProperty(
      "--bg-wallpaper",
      `url("${rutaFondo}")`,
    );
    document.title = `${cfg.name} - Conversación`;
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
    if (chatEmpty) {
      chatEmpty.hidden = true;
    }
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
    sender = characterConfig.name,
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
   * Envía el historial de conversación a la API PHP.
   * La API se encarga de comunicarse con Ollama.
   */

  async function generateLocalReply(userText) {
    setTyping(true);

    // Añadir el mensaje del usuario al historial.
    conversationHistory.push({
      role: "user",
      content: userText,
    });

    // Iniciar cronómetro.
    const inicio = performance.now();

    try {
      const response = await fetch("/api/ollama/chat", {
        method: "POST",
        headers: {
          "Content-Type": "application/json",
        },
        body: JSON.stringify({
          modelo: characterConfig.modelo,
          mensajes: conversationHistory,

          // Desactivar el razonamiento interno de Qwen.
          think: false,
        }),
      });

      const data = await response.json();

      // Calcular tiempo total de la petición.
      const tiempoTotal = ((performance.now() - inicio) / 1000).toFixed(2);

      console.log("Tiempo total navegador:", tiempoTotal, "segundos");

      // Mostrar métricas de Ollama.
      console.table({
        total_duration: data.respuesta?.total_duration,
        load_duration: data.respuesta?.load_duration,
        prompt_eval_duration: data.respuesta?.prompt_eval_duration,
        eval_duration: data.respuesta?.eval_duration,
        prompt_eval_count: data.respuesta?.prompt_eval_count,
        eval_count: data.respuesta?.eval_count,
      });

      if (!response.ok || !data.success) {
        throw new Error(data.error || "Error al comunicarse con Ollama.");
      }

      // Obtener el texto generado por Ollama.
      const reply = data.respuesta?.message?.content;

      if (!reply) {
        throw new Error("Ollama no ha devuelto ningún mensaje.");
      }

      // Guardar la respuesta en el historial.
      conversationHistory.push({
        role: "assistant",
        content: reply,
      });

      // Mostrar la respuesta en el chat.
      appendMessage({
        type: "dialogue",
        sender: characterConfig.name,
        text: reply,
      });
    } catch (error) {
      console.error("Error en la conversación:", error);

      appendMessage({
        type: "system",
        text: `No se ha podido obtener una respuesta: ${error.message}`,
      });
    } finally {
      setTyping(false);
    }
  }

  messageInput?.addEventListener("input", autoResizeTextarea);

  // Enter envía el mensaje; Shift + Enter añade salto de línea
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
        chatMessages
          .querySelectorAll(".message")
          .forEach((msg) => msg.remove());

        // Eliminar el historial anterior.
        conversationHistory.length = 0;

        // Restaurar la personalidad del personaje.
        conversationHistory.push({
          role: "system",
          content: characterConfig.personalidad,
        });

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
    const info = `${characterConfig.name} (${characterConfig.id})`;
    try {
      await navigator.clipboard?.writeText(info);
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

  syncCharacterUI();
  autoResizeTextarea();
});
