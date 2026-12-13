/**
 * ============================================================
 * MINIPROYECTO 02 - INTERFAZ WEB BÁSICA CON OLLAMA
 * ============================================================
 */

const API_URL = '/api';

// Elementos de la interfaz.
const modelSelect = document.getElementById('model-select');

const connectionIndicator = document.getElementById('connection-indicator');
const connectionTitle = document.getElementById('connection-title');
const connectionDescription = document.getElementById('connection-description');

const chatMessages = document.getElementById('chat-messages');
const welcomeMessage = document.getElementById('welcome-message');

const chatForm = document.getElementById('chat-form');
const messageInput = document.getElementById('message-input');
const sendButton = document.getElementById('send-button');
const clearChatButton = document.getElementById('clear-chat');

// Estado de la aplicación.
const state = {
    model: null,
    messages: [],
    isGenerating: false
};

/**
 * Comprueba la conexión con la API PHP.
 */
async function checkConnection() {
    try {
        const response = await fetch(`${API_URL}/health`);

        if (!response.ok) {
            throw new Error('La API no responde correctamente.');
        }

        const data = await response.json();

        if (data.status !== 'ok') {
            throw new Error('Estado de API no válido.');
        }

        connectionIndicator.classList.add('online');
        connectionIndicator.classList.remove('offline');

        connectionTitle.textContent = 'Conexión establecida';
        connectionDescription.textContent = 'API PHP disponible';

        return true;

    } catch (error) {
        console.error('Error de conexión:', error);

        connectionIndicator.classList.remove('online');
        connectionIndicator.classList.add('offline');

        connectionTitle.textContent = 'Sin conexión';
        connectionDescription.textContent = 'No se puede acceder a la API';

        return false;
    }
}

/**
 * Carga los modelos disponibles en Ollama.
 */
async function loadModels() {
    try {
        const response = await fetch(`${API_URL}/models`);

        if (!response.ok) {
            throw new Error('No se pudieron cargar los modelos.');
        }

        const data = await response.json();

        modelSelect.innerHTML = '';

        if (!Array.isArray(data.models) || data.models.length === 0) {
            const option = document.createElement('option');
            option.value = '';
            option.textContent = 'No hay modelos disponibles';

            modelSelect.appendChild(option);
            return;
        }

        data.models.forEach(model => {
            const option = document.createElement('option');

            option.value = model.name;
            option.textContent = model.name;

            modelSelect.appendChild(option);
        });

        const defaultModel = 'qwen3.5:9b';

        if (data.models.some(model => model.name === defaultModel)) {
            modelSelect.value = defaultModel;
        }

        state.model = modelSelect.value;

        updateSendButton();

    } catch (error) {
        console.error('Error cargando modelos:', error);

        modelSelect.innerHTML = '';

        const option = document.createElement('option');
        option.value = '';
        option.textContent = 'Error al cargar modelos';

        modelSelect.appendChild(option);
    }
}

/**
 * Actualiza el modelo seleccionado.
 */
modelSelect.addEventListener('change', () => {
    state.model = modelSelect.value;
    updateSendButton();
});

/**
 * Controla el estado del botón de envío.
 */
function updateSendButton() {
    const hasMessage = messageInput.value.trim().length > 0;
    const hasModel = Boolean(state.model);

    sendButton.disabled = (
        !hasMessage ||
        !hasModel ||
        state.isGenerating
    );
}

/**
 * Crea una burbuja de mensaje.
 */
function addMessage(role, content) {
    // Ocultar el mensaje de bienvenida.
    welcomeMessage.hidden = true;

    const messageElement = document.createElement('div');
    messageElement.classList.add('message', role);

    const bubble = document.createElement('div');
    bubble.classList.add('message-bubble');

    const author = document.createElement('div');
    author.classList.add('message-author');

    author.textContent = role === 'user'
        ? 'Tú'
        : 'Ollama';

    const text = document.createElement('div');
    text.classList.add('message-content');

    // textContent evita interpretar el contenido como HTML.
    text.textContent = content;

    bubble.appendChild(author);
    bubble.appendChild(text);
    messageElement.appendChild(bubble);

    chatMessages.appendChild(messageElement);

    chatMessages.scrollTop = chatMessages.scrollHeight;

    return messageElement;
}

/**
 * Envía el historial de conversación a Ollama.
 */
async function sendMessage(content) {
    if (!content || !state.model || state.isGenerating) {
        return;
    }

    state.isGenerating = true;
    updateSendButton();

    // Añadir mensaje del usuario al historial.
    state.messages.push({
        role: 'user',
        content: content
    });

    addMessage('user', content);

    try {
        const response = await fetch(`${API_URL}/chat`, {
            method: 'POST',

            headers: {
                'Content-Type': 'application/json'
            },

            body: JSON.stringify({
                model: state.model,
                messages: state.messages
            })
        });

        const data = await response.json();

        if (!response.ok) {
            throw new Error(data.message || 'Error al consultar Ollama.');
        }

        const answer = data.response;

        if (!answer) {
            throw new Error('El modelo ha devuelto una respuesta vacía.');
        }

        // Guardar respuesta en el historial.
        state.messages.push({
            role: 'assistant',
            content: answer
        });

        addMessage('assistant', answer);

    } catch (error) {
        console.error('Error enviando mensaje:', error);

        addMessage(
            'assistant',
            `Error: ${error.message}`
        );

        // Retirar el mensaje del usuario del historial
        // para no reenviar una petición que ha fallado.
        state.messages.pop();

    } finally {
        state.isGenerating = false;
        updateSendButton();
        messageInput.focus();
    }
}

/**
 * Evento de envío del formulario.
 */
chatForm.addEventListener('submit', async (event) => {
    event.preventDefault();

    const content = messageInput.value.trim();

    if (!content) {
        return;
    }

    messageInput.value = '';
    messageInput.style.height = 'auto';

    updateSendButton();

    await sendMessage(content);
});

/**
 * Ajusta automáticamente la altura del textarea.
 */
messageInput.addEventListener('input', () => {
    updateSendButton();

    messageInput.style.height = 'auto';
    messageInput.style.height = `${messageInput.scrollHeight}px`;
});

/**
 * Limpia la conversación.
 */
clearChatButton.addEventListener('click', () => {
    if (state.isGenerating) {
        return;
    }

    state.messages = [];

    chatMessages.innerHTML = '';

    welcomeMessage.hidden = false;

    updateSendButton();
});

/**
 * Inicialización de la aplicación.
 */
async function initializeApp() {
    const connected = await checkConnection();

    if (connected) {
        await loadModels();
    }

    updateSendButton();
}

initializeApp();
