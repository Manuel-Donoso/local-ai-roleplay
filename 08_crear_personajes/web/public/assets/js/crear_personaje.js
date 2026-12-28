/* ============================================================
   crear_personaje.js
   Lógica completa de la página de creación de personaje:
   - Toggle Subir / Generar (imagen principal)
   - Previsualización de la ficha (nombre / descripción)
   - Imagen principal: subir archivo o generar con ComfyUI
   - Imágenes secundarias opcionales (se desbloquean con principal)
   - Prompts autogenerados desde los campos del personaje
   - Backend simulado (sustituir requestComfyImages por fetch real)
   ============================================================ */

(() => {
    "use strict";

    const $ = (sel) => document.querySelector(sel);
    const $$ = (sel) => document.querySelectorAll(sel);

    /* ============================================================
     0) Cargar modelos Checkpoint disponibles en ComfyUI
     ============================================================ */

    async function cargarModelosCheckpoint() {
        const selector = $("#modeloCheckpoint");

        if (!selector) return;

        try {
            const respuesta = await fetch("/api/comfyui/modelos");

            if (!respuesta.ok) {
                throw new Error(`Error HTTP ${respuesta.status} al consultar ComfyUI.`);
            }

            const datos = await respuesta.json();

            if (!datos.success || !Array.isArray(datos.modelos)) {
                throw new Error("La API no ha devuelto una lista válida de modelos.");
            }

            selector.innerHTML = "";

            if (datos.modelos.length === 0) {
                selector.add(new Option("No hay modelos disponibles", ""));
                return;
            }

            datos.modelos.forEach((modelo) => {
                selector.add(new Option(modelo, modelo));
            });

            // Preferimos Juggernaut XL v9 si está instalado.
            const modeloPreferido = "Juggernaut-XL_v9_RunDiffusionPhoto_v2.safetensors";

            if (datos.modelos.includes(modeloPreferido)) {
                selector.value = modeloPreferido;
            } else {
                selector.selectedIndex = 0;
            }
        } catch (error) {
            console.error("Error cargando checkpoints:", error);

            selector.innerHTML = "";
            selector.add(new Option("Error al cargar los modelos", ""));
        }
    }

    // Cargamos los checkpoints al inicializar la página.
    cargarModelosCheckpoint();

    /* ============================================================
     1) Toggle Subir / Generar (imagen principal)
     ============================================================ */

    const toggleButtons = $$(".toggle-btn");
    const panels = $$(".image-panel");

    toggleButtons.forEach((btn) => {
        btn.addEventListener("click", () => {
            const mode = btn.dataset.mode;

            toggleButtons.forEach((b) => {
                const active = b === btn;
                b.classList.toggle("active", active);
                b.setAttribute("aria-pressed", active);
            });

            // Solo afecta a los paneles principales (no al de secundarias)
            panels.forEach((p) => {
                if (p.classList.contains("image-panel--secondary")) return;
                p.hidden = p.dataset.panel !== mode;
            });
        });
    });

    /* ============================================================
     2) Previsualización de la ficha (nombre / descripción)
     ============================================================ */

    const nombreInput = $("#nombre");
    const descInput = $("#descripcion");
    const previewName = $("#previewName");
    const previewDesc = $("#previewDesc");

    function updatePreview() {
        previewName.textContent = nombreInput.value.trim() || "Nombre del personaje";
        previewDesc.textContent = descInput.value.trim() || "Descripción breve…";
    }

    if (nombreInput) nombreInput.addEventListener("input", updatePreview);
    if (descInput) descInput.addEventListener("input", updatePreview);

    /* ============================================================
     3) Estado global de imágenes
     ============================================================ */

    // Colección única de imágenes del personaje.
    let galleryImages = [];

    // Imagen utilizada en el panel de generación.
    let mainImage = null;

    // Imagen utilizada en la ficha del personaje.
    let characterImage = null;
    /* ---------- Imagen principal: refs ---------- */

    const characterPreview = $("#characterPreview");
    const characterPlaceholder = $("#characterPlaceholder");
    const generatedPreview = $("#generatedPreview");
    const generatedPlaceholder = $("#generatedPlaceholder");
    const mainImageSource = $("#mainImageSource");

    /* ---------- Secundarias: refs ---------- */

    const secondaryPanel = $("#secondaryPanel");
    const secondaryLockedNote = $("#secondaryLockedNote");
    const secondarySectionTitle = $("#secondarySectionTitle");
    const secondaryLockBadge = $("#secondaryLockBadge");
    const secondaryGallery = $("#secondaryGallery");
    const secondaryCount = $("#secondaryCount");
    const secondaryEmpty = $("#secondaryEmpty");

    /* ============================================================
     4) Funciones de render
     ============================================================ */

    function setCharacterImage(url) {
        if (!characterPreview) return;
        characterPreview.src = url;
        characterPreview.classList.remove("hidden");
        if (characterPlaceholder) characterPlaceholder.classList.add("hidden");
    }

    function renderMainImage() {
        if (!generatedPreview || !generatedPlaceholder) return;

        if (!mainImage) {
            generatedPreview.classList.add("hidden");
            generatedPreview.src = "";
            generatedPlaceholder.classList.remove("hidden");
            generatedPlaceholder.textContent = "Esperando generación…";
            if (mainImageSource) mainImageSource.textContent = "—";

            updateSecondaryLock();
            return;
        }

        generatedPreview.src = mainImage.url;
        generatedPreview.classList.remove("hidden");
        generatedPlaceholder.classList.add("hidden");

        if (mainImageSource) {
            mainImageSource.textContent = mainImage.source === "upload" ? "Subida" : "Generada";
        }

        updateSecondaryLock();
    }

    function updateSecondaryLock() {
        // El retocado requiere una imagen seleccionada para la ficha.
        const unlocked = !!characterImage;

        if (secondaryPanel) secondaryPanel.hidden = !unlocked;
        if (secondaryLockedNote) secondaryLockedNote.hidden = unlocked;

        if (secondarySectionTitle) {
            secondarySectionTitle.classList.toggle("is-unlocked", unlocked);
        }

        if (secondaryLockBadge) {
            secondaryLockBadge.textContent = unlocked ? "Disponible" : "Requiere imagen de ficha";
        }
    }
    function renderSecondaryGallery() {
        if (!secondaryGallery || !secondaryCount || !secondaryEmpty) return;

        secondaryCount.textContent = galleryImages.length;

        if (galleryImages.length === 0) {
            secondaryGallery.hidden = true;
            secondaryGallery.innerHTML = "";
            secondaryEmpty.hidden = false;
            return;
        }

        secondaryEmpty.hidden = true;
        secondaryGallery.hidden = false;
        secondaryGallery.innerHTML = "";

        galleryImages.forEach((img, idx) => {
            const esPrincipal = img === mainImage;

            const item = document.createElement("div");
            item.className = "gallery-item";
            item.dataset.index = idx;

            if (esPrincipal) {
                item.classList.add("is-selected");
            }

            const esImagenFicha = img === characterImage;

            item.innerHTML = `
    <img src="${img.url}" alt="Imagen ${idx + 1}" />

    <span class="gallery-badge">
        ${esPrincipal ? "Principal" : idx + 1}
        ${esImagenFicha ? " · Ficha" : ""}
    </span>

    <div class="gallery-actions">
        ${
            esPrincipal
                ? ""
                : '<button type="button" class="gallery-use gallery-use-main">Usar como principal</button>'
        }

        ${
            esImagenFicha
                ? ""
                : '<button type="button" class="gallery-use gallery-use-character">Usar en ficha</button>'
        }
    </div>
`;
            // Pulsar la tarjeta selecciona la imagen principal.
            item.addEventListener("click", () => {
                promoteToMain(img);
            });

            // Botón para utilizar la imagen en el panel principal.
            const botonPrincipal = item.querySelector(".gallery-use-main");

            if (botonPrincipal) {
                botonPrincipal.addEventListener("click", (ev) => {
                    ev.stopPropagation();
                    promoteToMain(img);
                });
            }

            // Botón para utilizar la imagen en la ficha del personaje.
            const botonFicha = item.querySelector(".gallery-use-character");

            if (botonFicha) {
                botonFicha.addEventListener("click", (ev) => {
                    ev.stopPropagation();

                    characterImage = img;
                    setCharacterImage(img.url);

                    // Actualizar la disponibilidad del panel de retocado.
                    updateSecondaryLock();

                    renderSecondaryGallery();
                });
            }

            secondaryGallery.appendChild(item);
        });
    }

    function promoteToMain(img) {
        // Seleccionar la imagen para el panel principal.
        mainImage = img;

        // Actualizar únicamente la vista previa principal.
        renderMainImage();

        // Actualizar la galería y marcar la selección.
        renderSecondaryGallery();
    }

    /* ============================================================
     5) Punto único para aplicar imagen principal
        (usado por subir, generar y promover secundaria)
     ============================================================ */

    function applyMainImage(url, source, nombreOriginal = null) {
        // Comprobar si la imagen ya existe en la galería.
        let imagenExistente = galleryImages.find((img) => img.url === url);

        // Si no existe, añadirla a la colección.
        if (!imagenExistente) {
            imagenExistente = { url, source, nombreOriginal };
            galleryImages.push(imagenExistente);
        }

        // Si todavía no hay imagen principal, asignar la primera.
        if (!mainImage) {
            mainImage = imagenExistente;
            renderMainImage();
        }

        // Si todavía no hay imagen para la ficha, asignar la primera.
        if (!characterImage) {
            characterImage = imagenExistente;
            setCharacterImage(imagenExistente.url);
            updateSecondaryLock();
        }

        // Actualizar la galería.
        renderSecondaryGallery();
    }

    /* ============================================================
     6) Imagen principal: subir archivo
     ============================================================ */

    const archivoInput = $("#imagenArchivo");

    if (archivoInput) {
        archivoInput.addEventListener("change", () => {
            const file = archivoInput.files?.[0];
            if (!file) return;

            const url = URL.createObjectURL(file);
            applyMainImage(url, "upload", file.name);
        });
    }

    /* ============================================================
     7) Prompts autogenerados desde los campos del personaje
     ============================================================ */

    function buildPromptFromCharacter() {
        const nombre = ($("#nombre")?.value || "").trim();
        const descripcion = ($("#descripcion")?.value || "").trim();
        const apariencia = ($("#apariencia")?.value || "").trim();
        const personalidad = ($("#personalidad")?.value || "").trim();
        const historia = ($("#historia")?.value || "").trim();

        const partes = [];
        if (nombre) partes.push(`portrait of ${nombre}`);
        if (apariencia) partes.push(apariencia);
        if (descripcion) partes.push(descripcion);
        if (personalidad) partes.push(`personality: ${personalidad}`);
        if (historia) partes.push(`background: ${historia}`);

        partes.push(
            "highly detailed",
            "cinematic lighting",
            "character concept art",
            "digital painting",
            "8k",
        );

        return partes.join(", ");
    }

    function buildNegativePrompt() {
        return [
            "low quality",
            "blurry",
            "extra fingers",
            "distorted anatomy",
            "watermark",
            "text",
            "logo",
            "deformed",
            "bad proportions",
        ].join(", ");
    }

    const btnGenerarPrompt = $("#btnGenerarPrompt");
    const btnGenerarNegativo = $("#btnGenerarNegativo");
    const promptPrincipal = $("#PromptPrincipal");
    const promptNegativo = $("#PromptNegativo");

    if (btnGenerarPrompt && promptPrincipal) {
        btnGenerarPrompt.addEventListener("click", () => {
            const prompt = buildPromptFromCharacter();
            if (!prompt.trim()) {
                promptPrincipal.focus();
                return;
            }
            promptPrincipal.value = prompt;
            promptPrincipal.focus();
        });
    }

    if (btnGenerarNegativo && promptNegativo) {
        btnGenerarNegativo.addEventListener("click", () => {
            promptNegativo.value = buildNegativePrompt();
            promptNegativo.focus();
        });
    }

    /* ============================================================
     8) Backend simulado (ComfyUI)
        Sustituye el cuerpo por tu fetch real.
     ============================================================ */

    async function requestComfyImages(payload, count = 1) {
        // === SIMULACIÓN: placeholders SVG ==============================
        // Cuando tengas el backend:
        // const res = await fetch("/api/comfy/generate", {
        //   method: "POST",
        //   headers: { "Content-Type": "application/json" },
        //   body: JSON.stringify({ ...payload, count }),
        // });
        // const { images } = await res.json();
        // return images; // array de URLs
        // ===============================================================

        const placeholders = [];
        for (let i = 0; i < count; i++) {
            const svg = `
        <svg xmlns='http://www.w3.org/2000/svg' width='384' height='512'>
          <defs>
            <linearGradient id='g' x1='0' y1='0' x2='1' y2='1'>
              <stop offset='0%' stop-color='#2b2433'/>
              <stop offset='100%' stop-color='#15121a'/>
            </linearGradient>
          </defs>
          <rect width='100%' height='100%' fill='url(#g)'/>
          <text x='50%' y='48%' fill='#c8baff' font-family='system-ui'
                font-size='22' text-anchor='middle'>Imagen ${i + 1}</text>
          <text x='50%' y='58%' fill='#8f8683' font-family='system-ui'
                font-size='13' text-anchor='middle'>simulación ComfyUI</text>
        </svg>
      `;
            placeholders.push("data:image/svg+xml;utf8," + encodeURIComponent(svg.trim()));
        }
        return placeholders;
    }

    /* ============================================================
     9) Imagen principal: generar con ComfyUI
     ============================================================ */

    const generateMainBtn = $("#generateMainButton");
    if (generateMainBtn && promptPrincipal) {
        generateMainBtn.addEventListener("click", async () => {
            if (!promptPrincipal.value.trim()) {
                promptPrincipal.focus();
                promptPrincipal.style.borderColor = "rgba(220, 60, 75, 0.7)";
                setTimeout(() => (promptPrincipal.style.borderColor = ""), 1500);
                return;
            }

            const payload = {
                PromptPrincipal: promptPrincipal.value.trim(),
                PromptNegativo: promptNegativo?.value.trim() || "",
                Semilla: Number($("#Semilla")?.value),
                Pasos: Number($("#Pasos")?.value),
                cfg: Number($("#cfg")?.value),
                ruido: Number($("#ruido")?.value),
                Ancho: Number($("#Ancho")?.value),
                Alto: Number($("#Alto")?.value),
                sampler_name: $("#sampler_name")?.value,
                programadorSelect: $("#programadorSelect")?.value,
                modeloSelect: $("#modeloSelect")?.value,
                modeloCheckpoint: $("#modeloCheckpoint")?.value,
                NombreGuardar: nombreInput?.value.trim() || "personaje",
            };

            if (!payload.modeloCheckpoint) {
                if (generatedPlaceholder) {
                    generatedPlaceholder.textContent = "Selecciona un modelo de generación.";
                    generatedPlaceholder.classList.remove("hidden");
                }
                return;
            }

            if (generatedPlaceholder) {
                generatedPlaceholder.textContent = "Enviando generación a ComfyUI…";
                generatedPlaceholder.classList.remove("hidden");
            }

            if (generatedPreview) generatedPreview.classList.add("hidden");

            generateMainBtn.disabled = true;

            try {
                // 1. Iniciar la generación en el backend.
                const respuestaInicio = await fetch("/api/imagenes/generar", {
                    method: "POST",
                    headers: {
                        "Content-Type": "application/json",
                    },
                    body: JSON.stringify(payload),
                });

                const datosInicio = await respuestaInicio.json();

                if (!respuestaInicio.ok || !datosInicio.success) {
                    throw new Error(datosInicio.error || "No se pudo iniciar la generación.");
                }

                const promptId = datosInicio.prompt_id;

                if (!promptId) {
                    throw new Error("El backend no ha devuelto un identificador.");
                }

                // 2. Consultar periódicamente el estado de ComfyUI.
                const tiempoMaximo = 5 * 60 * 1000;
                const intervalo = 1500;
                const inicio = Date.now();

                let generacionCompletada = false;

                while (Date.now() - inicio < tiempoMaximo) {
                    await new Promise((resolve) => setTimeout(resolve, intervalo));

                    const respuestaEstado = await fetch(
                        `/api/imagenes/generar/${encodeURIComponent(promptId)}`,
                    );

                    const datosEstado = await respuestaEstado.json();

                    if (!respuestaEstado.ok) {
                        throw new Error(datosEstado.error || "Error consultando la generación.");
                    }

                    // El backend devuelve el resultado dentro de "generacion".
                    const generacion = datosEstado.generacion;

                    if (!generacion) {
                        throw new Error("No se recibió el estado de la generación.");
                    }

                    // Comprobamos si ComfyUI ha terminado con un error.
                    if (generacion.estado === "failed") {
                        throw new Error(generacion.error || "ComfyUI no pudo generar la imagen.");
                    }

                    // Si la generación ha terminado correctamente, recuperamos la imagen.
                    if (generacion.estado === "completed") {
                        const nombreImagen = generacion.imagen?.nombre;

                        if (!nombreImagen) {
                            throw new Error("La generación terminó, pero no se recibió la imagen.");
                        }

                        const urlImagen = `/api/imagenes/temporal/${encodeURIComponent(nombreImagen)}`;

                        applyMainImage(urlImagen, "generated");
                        generacionCompletada = true;
                        break;
                    }

                    // Actualizamos el mensaje mientras ComfyUI sigue trabajando.
                    if (generatedPlaceholder) {
                        generatedPlaceholder.textContent =
                            generacion.estado === "pending"
                                ? "Generación en cola…"
                                : "Generando imagen principal…";
                    }
                }

                if (!generacionCompletada) {
                    throw new Error("La generación ha superado el tiempo máximo de espera.");
                }
            } catch (error) {
                console.error("Error generando imagen principal:", error);

                if (generatedPlaceholder) {
                    generatedPlaceholder.textContent =
                        error.message || "Error al generar la imagen.";
                    generatedPlaceholder.classList.remove("hidden");
                }
            } finally {
                generateMainBtn.disabled = false;
            }
        });
    }

    /* ============================================================
     10) Retocar imagen de ficha con ComfyUI
         Utiliza characterImage como referencia y añade el resultado
         a la galería sin cambiar las imágenes seleccionadas.
     ============================================================ */

    const retouchImageButton = $("#retouchImageButton");
    const retouchPrompt = $("#retouchPrompt");
    const retouchStatus = $("#retouchStatus");

    if (retouchImageButton && retouchPrompt && retouchStatus) {
        retouchImageButton.addEventListener("click", async () => {
            // Comprobar que existe una imagen seleccionada para la ficha.
            if (!characterImage?.url) {
                retouchStatus.textContent =
                    "Selecciona primero una imagen para la ficha del personaje.";
                return;
            }

            // Comprobar que se han indicado los cambios deseados.
            const prompt = retouchPrompt.value.trim();

            if (!prompt) {
                retouchPrompt.focus();
                retouchStatus.textContent =
                    "Describe los cambios que quieres realizar en la imagen.";
                return;
            }

            // Evitar que se inicien varios retoques simultáneamente.
            retouchImageButton.disabled = true;

            try {
                retouchStatus.textContent = "Preparando imagen de referencia...";

                // 1. Recuperar la imagen seleccionada en la ficha.
                const respuestaImagen = await fetch(characterImage.url);

                if (!respuestaImagen.ok) {
                    throw new Error("No se ha podido recuperar la imagen de ficha.");
                }

                const blobImagen = await respuestaImagen.blob();

                if (!blobImagen.size) {
                    throw new Error("La imagen de referencia está vacía.");
                }

                // Determinar la extensión según el MIME real de la imagen.
                const extensionImagen =
                    blobImagen.type === "image/jpeg"
                        ? "jpg"
                        : blobImagen.type === "image/webp"
                          ? "webp"
                          : "png";

                // 2. Preparar los datos para enviarlos al backend.
                const datosFormulario = new FormData();

                datosFormulario.append("imagen", blobImagen, `referencia.${extensionImagen}`);

                datosFormulario.append("prompt", prompt);

                retouchStatus.textContent = "Enviando retoque a ComfyUI...";

                // 3. Iniciar el retocado.
                const respuestaInicio = await fetch("/api/imagenes/retocar", {
                    method: "POST",
                    body: datosFormulario,
                });

                const datosInicio = await respuestaInicio.json();

                if (!respuestaInicio.ok || !datosInicio.success) {
                    throw new Error(datosInicio.error || "No se ha podido iniciar el retocado.");
                }

                const promptId = datosInicio.prompt_id;

                if (!promptId) {
                    throw new Error("El backend no ha devuelto el identificador de generación.");
                }

                // 4. Consultar periódicamente el estado del retocado.
                const tiempoMaximo = 5 * 60 * 1000;
                const intervalo = 1500;
                const inicio = Date.now();

                let retocadoCompletado = false;

                while (Date.now() - inicio < tiempoMaximo) {
                    await new Promise((resolve) => setTimeout(resolve, intervalo));

                    const respuestaEstado = await fetch(
                        `/api/imagenes/retocar/${encodeURIComponent(promptId)}`,
                    );

                    const datosEstado = await respuestaEstado.json();

                    if (!respuestaEstado.ok) {
                        throw new Error(
                            datosEstado.error || "Error consultando el estado del retocado.",
                        );
                    }

                    const generacion = datosEstado.generacion;

                    if (!generacion) {
                        throw new Error("No se ha recibido el estado del retocado.");
                    }

                    // Comprobar si ComfyUI ha comunicado un error.
                    if (generacion.estado === "failed") {
                        throw new Error(
                            generacion.mensaje || "ComfyUI no ha podido retocar la imagen.",
                        );
                    }

                    // Comprobar si la imagen ya está disponible.
                    if (generacion.estado === "completed") {
                        const nombreImagen = generacion.imagen?.nombre;

                        if (!nombreImagen) {
                            throw new Error("El retocado terminó, pero no se recibió la imagen.");
                        }

                        const urlImagen = `/api/imagenes/temporal/${encodeURIComponent(nombreImagen)}`;

                        // 5. Añadir el resultado a la galería.
                        // No utilizamos applyMainImage porque no queremos
                        // cambiar la imagen principal ni la imagen de ficha.
                        const imagenExistente = galleryImages.find((img) => img.url === urlImagen);

                       if (!imagenExistente) {
                            galleryImages.push({
                                url: urlImagen,
                                source: "retouched",
                                nombreOriginal: null,
                            });
                        }

                        renderSecondaryGallery();

                        retouchStatus.textContent =
                            "Imagen retocada correctamente. Se ha añadido a la galería.";

                        retocadoCompletado = true;
                        break;
                    }

                    // Mostrar el estado actual mientras esperamos.
                    retouchStatus.textContent =
                        generacion.estado === "pending"
                            ? "El retocado está en cola..."
                            : "Retocando imagen...";
                }

                // Comprobar si se ha agotado el tiempo de espera.
                if (!retocadoCompletado) {
                    throw new Error("El retocado ha superado el tiempo máximo de espera.");
                }
            } catch (error) {
                console.error("Error retocando imagen:", error);

                retouchStatus.textContent =
                    error.message || "Ha ocurrido un error al retocar la imagen.";
            } finally {
                // Reactivar el botón tanto si termina bien como si falla.
                retouchImageButton.disabled = false;
            }
        });
    }

    /* ============================================================
     11) Guardar los datos del personaje en PostgreSQL
     ============================================================ */

    const characterForm = $("#characterForm");

    if (characterForm) {
        characterForm.addEventListener("submit", async (event) => {
            // Evitar el envío tradicional del formulario.
            event.preventDefault();

            // Recuperar los datos del personaje.
            const datosPersonaje = {
                nombre: $("#nombre").value.trim(),
                descripcion: $("#descripcion").value.trim(),
                personalidad: $("#personalidad").value.trim(),
                apariencia: $("#apariencia").value.trim(),
                historia: $("#historia").value.trim(),
                forma_hablar: $("#forma_hablar").value.trim(),
                comportamiento: $("#comportamiento").value.trim(),
                system_prompt: $("#system_prompt").value,
            };

            // Referencia al botón de guardado.
            const botonGuardar = characterForm.querySelector('button[type="submit"]');

            // Evitar peticiones duplicadas.
            if (botonGuardar.disabled) return;

            botonGuardar.disabled = true;
            botonGuardar.textContent = "Guardando personaje...";

            try {
           // Crear el formulario multipart.
                const formData = new FormData();

                // Añadir los datos del personaje.
                formData.append("datos", JSON.stringify(datosPersonaje));

                // Obtener los índices de las imágenes seleccionadas.
                const indicePrincipal = galleryImages.indexOf(mainImage);
                const indiceReferencia = galleryImages.indexOf(characterImage);

                // Añadir los índices de las imágenes.
                formData.append(
                    "principal",
                    indicePrincipal >= 0 ? String(indicePrincipal) : ""
                );

                formData.append(
                    "referencia",
                    indiceReferencia >= 0 ? String(indiceReferencia) : ""
                );

                // Preparar los metadatos de la galería.
                const metadatosImagenes = galleryImages.map((img) => ({
                    source: img.source,
                    nombre_original: img.nombreOriginal ?? null,
                }));

                formData.append(
                    "metadatos_imagenes",
                    JSON.stringify(metadatosImagenes)
                );

                // Recuperar y adjuntar todas las imágenes.
                for (let i = 0; i < galleryImages.length; i++) {
                    const imagen = galleryImages[i];

                    const respuestaImagen = await fetch(imagen.url);

                    if (!respuestaImagen.ok) {
                        throw new Error(`No se pudo recuperar la imagen ${i + 1}.`);
                    }

                    const blob = await respuestaImagen.blob();

                    const nombreArchivo =
                        imagen.nombreOriginal || `imagen-${i + 1}.png`;

                    formData.append("imagenes[]", blob, nombreArchivo);
                }

                // Enviar los datos y las imágenes a la API.
                // El navegador establecerá automáticamente Content-Type.
                const respuesta = await fetch("/api/personajes", {
                    method: "POST",
                    body: formData,
                });             

                // Recuperar la respuesta JSON del servidor.
                const resultado = await respuesta.json();

                // Comprobar si el servidor ha rechazado la petición.
                if (!respuesta.ok || !resultado.success) {
                    throw new Error(resultado.error || "No se pudo guardar el personaje.");
                }

                // Mostrar confirmación de creación.
                alert(`Personaje creado correctamente.\nID: ${resultado.personaje_id}`);
            } catch (error) {
                // Mostrar el error sin perder los datos del formulario.
                console.error("Error al guardar el personaje:", error);

                alert(error.message || "Ha ocurrido un error al guardar el personaje.");
            } finally {
                // Reactivar el botón de guardado.
                botonGuardar.disabled = false;
                botonGuardar.textContent = "Guardar personaje";
            }
        });
    }

    /* ============================================================
     12) Render inicial
     ============================================================ */

    updatePreview();
    renderMainImage();
    renderSecondaryGallery();
    updateSecondaryLock();

    /* ============================================================
     13) Limpieza de URLs objeto
     ============================================================ */

    window.addEventListener("beforeunload", () => {
        // Recopilar las URL temporales de las imágenes subidas.
        const urls = new Set();

        galleryImages.forEach((img) => {
            if (img.url.startsWith("blob:")) {
                urls.add(img.url);
            }
        });

        // Liberar las URL temporales.
        urls.forEach((url) => URL.revokeObjectURL(url));
    });

    /* ============================================================
     14) API pública opcional (para debugging / extensiones)
     ============================================================ */

    window.CrearPersonaje = {
        getMainImage: () => mainImage,
        getSecondaryImages: () => galleryImages,
        setMainImage: (url, source = "upload") => applyMainImage(url, source),
        clearSecondary: () => {
            galleryImages = [];
            mainImage = null;
            characterImage = null;

            // Limpiar las previsualizaciones.
            if (characterPreview) {
                characterPreview.src = "";
                characterPreview.classList.add("hidden");
            }

            if (characterPlaceholder) {
                characterPlaceholder.classList.remove("hidden");
            }

            // Actualizar los paneles y la galería.
            renderMainImage();
            renderSecondaryGallery();
            updateSecondaryLock();
        },
    };
})();
