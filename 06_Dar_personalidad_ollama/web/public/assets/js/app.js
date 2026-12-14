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
    subtitle: "Conversación privada · Modo local",
    avatar: "../assets/img/pru2.jpg",
  };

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

  // Sustituye esta función por tu llamada real a tu backend / modelo local
  async function generateLocalReply(userText) {
    setTyping(true);
    await new Promise((resolve) => setTimeout(resolve, 650));
    setTyping(false);

    appendMessage({
      type: "description",
      text: `Lucian observa en silencio mientras procesa: "${userText.slice(0, 80)}${userText.length > 80 ? "..." : ""}".`,
    });

    appendMessage({
      type: "dialogue",
      sender: characterConfig.name,
      text: "Te escucho. ¿Cómo quieres continuar la escena?",
    });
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
