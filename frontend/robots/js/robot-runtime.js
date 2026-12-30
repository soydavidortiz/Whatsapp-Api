function startMessagePolling() {
    stopMessagePolling();

    if (!robotEnabled) return;

    pollingInterval = setInterval(async () => {
        await checkNewMessages();
    }, 5000);
}

function stopMessagePolling() {
    if (pollingInterval) {
        clearInterval(pollingInterval);
        pollingInterval = null;
    }
}

async function checkNewMessages() {
    console.log('🔄 Revisando mensajes nuevos...');
    try {
        const response = await fetch(`${API_BASE}?path=whatsapp/messages/new`);
        const result = await response.json();
        console.log('📩 Respuesta mensajes nuevos:', result);

        if (result.status === 'success' && Array.isArray(result.data) && result.data.length) {
            for (const message of result.data) {
                await processIncomingMessage(message.content, message.phone);
            }
        }
    } catch (error) {
        console.error('Error revisando mensajes nuevos:', error);
    }
}

/**
 * NUEVO: motor conversacional con estado por teléfono.
 * Se apoya en un endpoint backend que devolverá reglas activas.
 *
 * Estrategia:
 *  - Si backend responde reglas configuradas => modo conversacional
 *  - Si no => fallback a tu sistema actual de flows
 */
async function processIncomingMessage(message, phoneNumber) {
    if (!robotEnabled) return;

    const text = normalizeIncomingText(message);

    // 1) Intentar modo conversacional (si existe en backend)
    try {
        const conv = await tryProcessConversationalMode(text, phoneNumber);
        if (conv && conv.handled) return;
    } catch (e) {
        console.warn('⚠️ Conversational mode falló, usando flows tradicionales.', e);
        // Continuamos a modo tradicional
    }

    // 2) Modo tradicional (TU LÓGICA ACTUAL)
    const flow = findMatchingFlow(message);
    if (!flow) return;

    await executeFlow(flow, phoneNumber, message);
}

function normalizeIncomingText(input) {
    return String(input || '')
        .toLowerCase()
        .trim();
}

/**
 * Calcula un score simple por coincidencia de keywords.
 * Sin terceros: solo contiene/palabras.
 */
function scoreMatch(userText, ruleKeywords) {
    if (!userText) return 0;
    const tokens = userText
        .replace(/[^\p{L}\p{N}\s]/gu, ' ')
        .split(/\s+/)
        .map(t => t.trim())
        .filter(Boolean);

    let best = 0;

    // keywords puede venir como "a,b,c" (comas)
    // o como "frase 1|frase 2" (si backend decide así)
    const normalized = ruleKeywords || '';
    const separators = normalized.includes('|') ? '|' : ',';
    const parts = normalized
        .split(separators)
        .map(s => s.trim().toLowerCase())
        .filter(Boolean);

    if (!parts.length) return 0;

    for (const p of parts) {
        if (!p) continue;

        // Score por frase exacta contenida
        if (userText.includes(p)) {
            best = Math.max(best, Math.min(100, p.length));
        } else {
            // Score por token overlap (simple)
            const pTokens = p
                .replace(/[^\p{L}\p{N}\s]/gu, ' ')
                .split(/\s+/)
                .map(t => t.trim())
                .filter(Boolean);

            if (!pTokens.length) continue;

            let hits = 0;
            for (const pt of pTokens) {
                if (tokens.includes(pt)) hits++;
            }

            // score proporcional
            const localScore = hits * 20;
            best = Math.max(best, localScore);
        }
    }

    return best;
}

async function tryProcessConversationalMode(text, phoneNumber) {
    // Endpoint: robot/conversation/get-state-and-rules
    // Devuelve:
    //  {
    //    handled: boolean,
    //    reason?: string,
    //    current_state?: string,
    //    matched_rule?: { id, response_text, state_to, ... },
    //    rules_count?: number
    //  }
    const response = await fetch(`${API_BASE}?path=robot/conversation/handle`, {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({
            phone: phoneNumber,
            message: text
        })
    });

    const result = await response.json();
    if (!result || result.status !== 'success') {
        // Si backend no implementó esto aún, lo marcamos como no manejado
        return { handled: false };
    }

    if (result.data && result.data.handled === true) {
        // Backend ya decidió la respuesta_text. Enviamos nosotros el texto (reutilizamos tu sendTextMessage)
        const replyText = result.data.reply_text;
        const nextState = result.data.next_state;

        if (replyText) {
            await sendTextMessage(phoneNumber, replyText);
            return { handled: true, nextState };
        }

        // Si backend dijo que handled pero no trae reply_text, caemos a flows
        return { handled: false };
    }

    return { handled: false };
}

/* ===========================
   TU LÓGICA ACTUAL (sin romper)
   =========================== */

function findMatchingFlow(message) {
    const text = (message || '').toLowerCase().trim();
    const activeFlows = flows.filter(flow => flow.active);
    for (const flow of activeFlows) {
        if (!flow.trigger) continue;
        const triggers = String(flow.trigger)
            .split(',')
            .map(t => t.trim().toLowerCase())
            .filter(Boolean);
        for (const trigger of triggers) {
            if (text.includes(trigger)) {
                return flow;
            }
        }
    }
    return null;
}

async function executeFlow(flow, phoneNumber, originalMessage) {
    try {
        const steps = await loadFlowSteps(flow.id);

        if (!steps || !steps.length) return;

        for (let i = 0; i < steps.length; i++) {
            const step = steps[i];
            await executeStep(step, phoneNumber, flow, originalMessage);

            if (i < steps.length - 1) {
                await delay(1000);
            }
        }
    } catch (error) {
        console.error('Error ejecutando flujo:', error);
    }
}

async function executeStep(step, phoneNumber) {
    console.log('🚀 Ejecutando paso:', step);

    switch (step.step_type) {
        case 'text':
            console.log('📝 Enviando texto:', step.content);
            await sendTextMessage(phoneNumber, step.content);
            break;

        case 'menu':
            console.log('📋 Enviando menú:', {
                content: step.content,
                options: step.options
            });
            await sendMenuMessage(phoneNumber, step.content, step.options);
            break;

        case 'media':
            console.log('🖼️ Enviando media:', {
                content: step.content,
                media_url: step.media_url,
                media_type: step.media_type
            });
            await sendMediaMessage(phoneNumber, step.content, step.media_url, step.media_type);
            break;

        default:
            console.warn('Tipo de paso no soportado:', step.step_type);
    }
}

async function sendTextMessage(phoneNumber, content) {
    try {
        const response = await fetch(`${API_BASE}?path=whatsapp/send/text`, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({
                phone: phoneNumber,
                message: content
            })
        });

        const result = await response.json();

        if (result.status !== 'success') {
            console.error('Error enviando texto:', result.message);
        }
    } catch (error) {
        console.error('Error en sendTextMessage:', error);
    }
}

async function sendMenuMessage(phoneNumber, content, options) {
    let menuText = content ? `${content}\n\n` : '';

    if (Array.isArray(options)) {
        options.forEach((option, index) => {
            menuText += `${index + 1}. ${option.text || option.value || 'Opción'}\n`;
        });
    }

    await sendTextMessage(phoneNumber, menuText);
}

async function sendMediaMessage(phoneNumber, content, mediaUrl, mediaType) {
    try {
        const normalizedType = String(mediaType || 'image').toLowerCase().trim();

        console.log('📤 Payload media al API:', {
            phone: phoneNumber,
            media_url: mediaUrl,
            media_type: normalizedType,
            caption: content
        });

        const response = await fetch(`${API_BASE}?path=whatsapp/send/media`, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({
                phone: phoneNumber,
                media_url: mediaUrl,
                media_type: normalizedType,
                caption: content
            })
        });

        const result = await response.json();
        console.log('📥 Respuesta send/media:', result);

        if (result.status !== 'success') {
            console.error('Error enviando media:', result.message, result.data || {});
        }
    } catch (error) {
        console.error('Error en sendMediaMessage:', error);
    }
}

function delay(ms) {
    return new Promise(resolve => setTimeout(resolve, ms));
}
