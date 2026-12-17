/**
 * Utilidades comunes compartidas entre las páginas de la aplicación.
 * Expone `window.AppCommon` para scripts clásicos cargados con `defer`.
 */
(function (global) {
  "use strict";

  function getCurrentTime(locale = "es-ES") {
    return new Date().toLocaleTimeString(locale, {
      hour: "2-digit",
      minute: "2-digit",
    });
  }

  function formatTime(fecha, locale = "es-ES") {
    if (!fecha) return getCurrentTime(locale);

    const fechaISO = String(fecha).replace(" ", "T");
    const fechaObjeto = new Date(fechaISO);

    if (Number.isNaN(fechaObjeto.getTime())) {
      return getCurrentTime(locale);
    }

    return fechaObjeto.toLocaleTimeString(locale, {
      hour: "2-digit",
      minute: "2-digit",
    });
  }

  function resolveAssetUrl(ruta) {
    if (!ruta) return null;
    const normalizada = ruta.startsWith("/") ? ruta : `/${ruta}`;
    return new URL(normalizada, global.location.origin).href;
  }

  function autoResizeTextarea(textarea, maxHeight = null) {
    if (!textarea) return;

    textarea.style.height = "auto";
    const computedMax =
      maxHeight ??
      (parseFloat(global.getComputedStyle(textarea).maxHeight) || Infinity);

    textarea.style.height = `${Math.min(textarea.scrollHeight, computedMax)}px`;
  }

  async function requestJSON(url, options = {}) {
    const config = { ...options };
    const headers = new Headers(config.headers || {});

    if (config.body && typeof config.body === "object" && !(config.body instanceof FormData)) {
      if (!headers.has("Content-Type")) {
        headers.set("Content-Type", "application/json");
      }
      config.body = JSON.stringify(config.body);
    }

    config.headers = headers;

    const response = await fetch(url, config);
    let payload = null;

    try {
      payload = await response.json();
    } catch {
      payload = null;
    }

    if (!response.ok) {
      const msg =
        payload?.error ||
        payload?.message ||
        `Error HTTP ${response.status} al consultar ${url}`;
      throw new Error(msg);
    }

    if (payload && payload.success === false) {
      throw new Error(payload.error || "La operación no se completó.");
    }

    return payload;
  }

  async function copyToClipboard(text) {
    if (global.navigator?.clipboard?.writeText) {
      await global.navigator.clipboard.writeText(text);
      return true;
    }

    const temp = document.createElement("textarea");
    temp.value = text;
    temp.setAttribute("readonly", "");
    temp.style.position = "fixed";
    temp.style.opacity = "0";
    document.body.appendChild(temp);
    temp.select();

    const ok = document.execCommand("copy");
    document.body.removeChild(temp);
    return ok;
  }

  /**
   * Gestiona apertura/cierre de un modal con soporte para clic fuera y Escape.
   */
  function createModalController({ modal, onOpen, onClose } = {}) {
    function open() {
      if (!modal) return;
      modal.hidden = false;
      modal.setAttribute("aria-hidden", "false");
      if (typeof onOpen === "function") onOpen();
    }

    function close() {
      if (!modal || modal.hidden) return;
      modal.hidden = true;
      modal.setAttribute("aria-hidden", "true");
      if (typeof onClose === "function") onClose();
    }

    modal?.addEventListener("click", (event) => {
      if (event.target === modal) {
        close();
      }
    });

    document.addEventListener("keydown", (event) => {
      if (event.key === "Escape" && modal && !modal.hidden) {
        close();
      }
    });

    return { open, close };
  }

  global.AppCommon = {
    getCurrentTime,
    formatTime,
    resolveAssetUrl,
    autoResizeTextarea,
    requestJSON,
    copyToClipboard,
    createModalController,
  };
})(window);