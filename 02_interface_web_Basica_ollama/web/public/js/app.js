/**
 * ============================================================
 * MINIPROYECTO 02 - INTERFAZ WEB BÁSICA CON OLLAMA
 * Archivo principal de JavaScript.
 * ============================================================
 */

/**
 * ============================================================
 * CONFIGURACIÓN
 * ============================================================
 */

const API_URL = "/api";

/**
 * ============================================================
 * ELEMENTOS DEL DOM
 * ============================================================
 */

const modelSelect = document.getElementById("model-select");

const connectionIndicator = document.getElementById("connection-indicator");

const connectionTitle = document.getElementById("connection-title");

const connectionDescription = document.getElementById("connection-description");

const chatMessages = document.getElementById("chat-messages");

const welcomeMessage = document.getElementById("welcome-message");

const chatForm = document.getElementById("chat-form");

const messageInput = document.getElementById("message-input");

const sendButton = document.getElementById("send-button");

const clearChatButton = document.getElementById("clear-chat");

/**
 * ============================================================
 * ESTADO DE LA APLICACIÓN
 * ============================================================
 */

const state = {
  // Modelo seleccionado actualmente.
  model: null,

  // Historial de mensajes de la conversación.
  messages: [],

  // Indica si estamos esperando una respuesta.
  isGenerating: false,
};

/**
 * ============================================================
 * COMPROBAR CONEXIÓN CON LA API
 * ============================================================
 */

async function checkConnection() {
  try {
    const response = await fetch(`${API_URL}/health`);

    if (!response.ok) {
      throw new Error("La API no responde correctamente.");
    }

    const data = await response.json();

    if (data.status !== "ok") {
      throw new Error("Estado de API no válido.");
    }

    // Actualizamos la interfaz.
    connectionIndicator.classList.add("online");
    connectionIndicator.classList.remove("offline");

    connectionTitle.textContent = "Conexión establecida";

    connectionDescription.textContent = "API PHP disponible";

    return true;
  } catch (error) {
    console.error("Error de conexión:", error);

    connectionIndicator.classList.remove("online");
    connectionIndicator.classList.add("offline");

    connectionTitle.textContent = "Sin conexión";

    connectionDescription.textContent = "No se puede acceder a la API";

    return false;
  }
}

/**
 * ============================================================
 * CARGAR MODELOS DISPONIBLES
 * ============================================================
 */

async function loadModels() {
  try {
    const response = await fetch(`${API_URL}/models`);

    if (!response.ok) {
      throw new Error("No se pudieron cargar los modelos.");
    }

    const data = await response.json();

    // Limpiamos las opciones anteriores.
    modelSelect.innerHTML = "";

    if (!Array.isArray(data.models) || data.models.length === 0) {
      const option = document.createElement("option");

      option.value = "";
      option.textContent = "No hay modelos disponibles";

      modelSelect.appendChild(option);

      return;
    }

    // Creamos una opción por cada modelo.
    data.models.forEach((model) => {
      const option = document.createElement("option");

      option.value = model.name;
      option.textContent = model.name;

      modelSelect.appendChild(option);
    });

    // Seleccionamos el modelo predeterminado si está disponible.
    const defaultModel = "qwen3.5:9b";

    if (data.models.some((model) => model.name === defaultModel)) {
      modelSelect.value = defaultModel;
    }

    // Guardamos el modelo seleccionado.
    state.model = modelSelect.value;

    // Habilitamos el envío si hay un modelo.
    updateSendButton();
  } catch (error) {
    console.error("Error cargando modelos:", error);

    modelSelect.innerHTML = "";

    const option = document.createElement("option");

    option.value = "";
    option.textContent = "Error al cargar modelos";

    modelSelect.appendChild(option);
  }
}

/**
 * ============================================================
 * CAMBIAR MODELO
 * ============================================================
 */

modelSelect.addEventListener("change", () => {
  state.model = modelSelect.value;

  updateSendButton();
});

/**
 * ============================================================
 * HABILITAR O DESHABILITAR ENVÍO
 * ============================================================
 */

function updateSendButton() {
  const hasMessage = messageInput.value.trim().length > 0;

  const hasModel = Boolean(state.model);

  sendButton.disabled = !hasMessage || !hasModel || state.isGenerating;
}

/**
 * ============================================================
 * EVENTOS DEL CAMPO DE TEXTO
 * ============================================================
 */

messageInput.addEventListener("input", () => {
  updateSendButton();

  // Ajustamos automáticamente la altura del textarea.
  messageInput.style.height = "auto";

  messageInput.style.height = `${messageInput.scrollHeight}px`;
});

/**
 * ============================================================
 * INICIALIZACIÓN
 * ============================================================
 */

async function initializeApp() {
  const connected = await checkConnection();

  if (connected) {
    await loadModels();
  }

  updateSendButton();
}

// Iniciamos la aplicación.
initializeApp();
