import { cloneTemplate, templateText } from './templates';
import { flashCopied } from './clipboard';
import { formatMoment } from './dates';
import { renderMarkdown } from './markdown';

// ─── Utilities ────────────────────────────────────────────────────────────────

function getCookie(name) {
    const value = `; ${document.cookie}`;
    const parts = value.split(`; ${name}=`);

    if (parts.length === 2) {
        return decodeURIComponent(parts.pop().split(';').shift());
    }

    return null;
}

async function ensureCsrfCookie() {
    if (!getCookie('XSRF-TOKEN')) {
        await fetch('/sanctum/csrf-cookie', { credentials: 'same-origin' });
    }
}

// ─── Chat App ─────────────────────────────────────────────────────────────────

document.addEventListener('DOMContentLoaded', () => {
    const form = document.getElementById('chat-form');

    if (!form) {
        return;
    }

    const promptEl = document.getElementById('prompt');
    const messagesEl = document.getElementById('messages');
    const messagesViewport = document.getElementById('messages-viewport');
    const sendBtn = document.getElementById('send-btn');
    const cancelEditBtn = document.getElementById('cancel-edit-btn');
    const editNotice = document.getElementById('edit-notice');
    const chatContainer = document.querySelector('[data-agent-config-id]');
    const modelSelect = document.getElementById('model-select');
    const turnCounterEl = document.getElementById('turn-counter');
    const turnLimitBanner = document.getElementById('turn-limit-banner');
    const selectedAgentConfigId = chatContainer?.dataset.agentConfigId ?? null;
    const modelStorageKey = selectedAgentConfigId ? `model-select:${selectedAgentConfigId}` : null;
    const turnLimit = parseInt(chatContainer?.dataset.turnLimit ?? '0', 10);
    let conversationId = null;
    let isStreaming = false;
    let userTurnCount = 0;

    /**
     * Tracks all rendered messages in order: [{type, text, el}]
     * Indices here correspond directly to DB row positions, enabling
     * position-based branching when a message is edited.
     */
    let chatMessages = [];

    /**
     * When non-null, the user is editing a previous message.
     * @type {{ branchFromConversationId: string, keepMessageCount: number, removed: Array<{type: string, text: string, el: Element}> } | null}
     */
    let pendingEdit = null;

    // ─ Auto-resize textarea ───────────────────────────────────────────────────
    function autoResize() {
        promptEl.style.height = 'auto';
        promptEl.style.height = Math.min(promptEl.scrollHeight, 192) + 'px';
    }

    // ─ Persist selected model ─────────────────────────────────────────────────
    if (modelSelect && modelStorageKey) {
        const savedModel = localStorage.getItem(modelStorageKey);
        if (savedModel && modelSelect.querySelector(`option[value="${savedModel}"]`)) {
            modelSelect.value = savedModel;
        }
        modelSelect.addEventListener('change', () => {
            localStorage.setItem(modelStorageKey, modelSelect.value);
        });
    }

    promptEl.addEventListener('input', autoResize);

    // ─ Enter to send, Shift+Enter for newline ─────────────────────────────────
    promptEl.addEventListener('keydown', (e) => {
        if (e.key === 'Enter' && !e.shiftKey) {
            e.preventDefault();

            if (!isStreaming) {
                form.requestSubmit();
            }
        }

        if (e.key === 'Escape' && pendingEdit) {
            cancelEdit();
        }
    });

    // ─ Copy / edit buttons (event delegation) ─────────────────────────────────
    messagesEl.addEventListener('click', (e) => {
        const codeBtn = e.target.closest('.copy-code-btn');

        if (codeBtn) {
            const code = decodeURIComponent(codeBtn.dataset.code);
            navigator.clipboard?.writeText(code).then(() => flashCopied(codeBtn));
            return;
        }

        const msgBtn = e.target.closest('.copy-msg-btn');

        if (msgBtn) {
            const text = decodeURIComponent(msgBtn.dataset.text);
            navigator.clipboard?.writeText(text).then(() => flashCopied(msgBtn));
            return;
        }

        const editBtn = e.target.closest('.edit-msg-btn');

        if (editBtn && !isStreaming) {
            const index = parseInt(editBtn.dataset.index, 10);
            startEdit(index);
        }
    });

    // ─ Cancel edit button ─────────────────────────────────────────────────────
    if (cancelEditBtn) {
        cancelEditBtn.addEventListener('click', cancelEdit);
    }

    // ─ Edit state helpers ─────────────────────────────────────────────────────
    function startEdit(index) {
        const originalText = chatMessages[index]?.text ?? '';
        const removed = chatMessages.splice(index);

        pendingEdit = {
            branchFromConversationId: conversationId,
            keepMessageCount: index,
            removed,
        };

        removed.forEach((m) => m.el.remove());

        // Recalculate turn count from remaining messages
        userTurnCount = chatMessages.filter((m) => m.type === 'user').length;
        unlockChat();
        updateTurnCounter();

        promptEl.value = originalText;
        autoResize();
        promptEl.focus();
        setEditMode(true);
    }

    function cancelEdit() {
        if (!pendingEdit) {
            return;
        }

        pendingEdit.removed.forEach((m) => {
            messagesEl.appendChild(m.el);
            chatMessages.push(m);
        });

        // Restore turn count from full message list
        userTurnCount = chatMessages.filter((m) => m.type === 'user').length;
        updateTurnCounter();

        pendingEdit = null;
        promptEl.value = '';
        autoResize();
        setEditMode(false);
    }

    function setEditMode(active) {
        if (active) {
            editNotice?.style.removeProperty('display');
        } else {
            editNotice?.style.setProperty('display', 'none');
        }
    }

    // ─ DOM helpers ────────────────────────────────────────────────────────────
    function scrollBottom() {
        messagesViewport.scrollTop = messagesViewport.scrollHeight;
    }

    function addUserMessage(text, skipCountIncrement = false) {
        const index = chatMessages.length;
        const el = cloneTemplate('tpl-user-message');

        const textEl = el.querySelector('[data-slot="text"]');
        const editBtn = el.querySelector('.edit-msg-btn');
        const copyBtn = el.querySelector('.copy-msg-btn');

        if (textEl) { textEl.textContent = text; }
        if (editBtn) { editBtn.dataset.index = String(index); }
        if (copyBtn) { copyBtn.dataset.text = encodeURIComponent(text); }

        messagesEl.appendChild(el);
        scrollBottom();

        chatMessages.push({ type: 'user', text, el });

        if (!skipCountIncrement) {
            userTurnCount++;
            updateTurnCounter();
        }
    }

    /**
     * @param {'thinking' | null} state The mark breathes for as long as there is a state, see assistant-mark.blade.php.
     */
    function createAssistantBubble(state = null) {
        const el = cloneTemplate('tpl-assistant-message');

        if (state) { el.dataset.state = state; }

        messagesEl.appendChild(el);
        scrollBottom();

        return {
            el,
            contentEl: el.querySelector('[data-slot="content"]'),
            copyBtn: el.querySelector('.copy-msg-btn'),
        };
    }

    function addErrorMessage(text) {
        const el = cloneTemplate('tpl-error-message');
        const textEl = el.querySelector('[data-slot="text"]');
        if (textEl) { textEl.textContent = text; }
        messagesEl.appendChild(el);
        scrollBottom();
    }

    // ─ Loading state ───────────────────────────────────────────────────────────
    function setLoading(loading) {
        isStreaming = loading;
        messagesEl.setAttribute('aria-busy', String(loading));
        sendBtn.disabled = loading || (turnLimit > 0 && userTurnCount >= turnLimit);
        promptEl.focus();
    }

    // ─ Turn limit helpers ──────────────────────────────────────────────────────
    function updateTurnCounter() {
        if (!turnLimit || turnLimit <= 0) { return; }

        const remaining = turnLimit - userTurnCount;

        if (turnCounterEl) {
            turnCounterEl.textContent = templateText('tpl-turn-counter-text')
                .replace(':used', String(userTurnCount))
                .replace(':limit', String(turnLimit));
            turnCounterEl.toggleAttribute('data-low', remaining <= 5);
        }

        if (remaining <= 0) {
            lockChat();
        }
    }

    function lockChat() {
        if (turnLimitBanner) { turnLimitBanner.style.removeProperty('display'); }
        if (form) { form.style.setProperty('display', 'none'); }
    }

    function unlockChat() {
        if (turnLimitBanner) { turnLimitBanner.style.setProperty('display', 'none'); }
        if (form) { form.style.removeProperty('display'); }
    }

    /**
     * Undo a turn the server did not store. This keeps chatMessages aligned with the stored
     * messages (edits branch by position) and gives the user their prompt back to try again.
     */
    function rollbackTurn(prompt, edit, assistantEl) {
        assistantEl?.remove();
        chatMessages.pop()?.el.remove();
        userTurnCount = chatMessages.filter((m) => m.type === 'user').length;

        pendingEdit = edit;
        setEditMode(edit !== null);

        unlockChat();
        updateTurnCounter();

        promptEl.value = prompt;
        autoResize();
    }

    // ─ Submit ──────────────────────────────────────────────────────────────────
    form.addEventListener('submit', async (e) => {
        e.preventDefault();

        const prompt = promptEl.value.trim();

        if (!prompt || isStreaming) {
            return;
        }

        promptEl.value = '';
        promptEl.style.height = 'auto';

        const edit = pendingEdit;
        let branchFrom = null;

        if (pendingEdit) {
            branchFrom = {
                conversationId: pendingEdit.branchFromConversationId,
                keepMessageCount: pendingEdit.keepMessageCount,
            };
            pendingEdit = null;
            setEditMode(false);
        }

        addUserMessage(prompt);
        const { el: assistantEl, contentEl, copyBtn } = createAssistantBubble('thinking');
        setLoading(true);

        try {
            await ensureCsrfCookie();

            const body = { prompt, agentConfigId: selectedAgentConfigId };

            if (modelSelect && modelSelect.value) {
                body.model = modelSelect.value;
            }

            if (branchFrom) {
                body.branchFrom = branchFrom;
            } else if (conversationId) {
                body.conversationId = conversationId;
            }

            const res = await fetch('/api/agent', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                    'X-XSRF-TOKEN': getCookie('XSRF-TOKEN') ?? '',
                },
                credentials: 'same-origin',
                body: JSON.stringify(body),
            });

            if (!res.ok) {
                rollbackTurn(prompt, edit, assistantEl);

                if (res.status === 401) {
                    addErrorMessage(templateText('tpl-session-expired'));
                    return;
                }

                // Rate limiting also answers 429, but (unlike the turn limit) includes Retry-After.
                if (res.status === 429 && !res.headers.has('Retry-After')) {
                    lockChat();
                    return;
                }

                addErrorMessage((await res.text()) || `Error ${res.status}`);
                return;
            }

            const reader = res.body.getReader();
            const decoder = new TextDecoder();
            let buffer = '';
            let rawText = '';
            let rafPending = false;
            let errorMessage = null;

            function renderChunk() {
                rafPending = false;
                contentEl.innerHTML = renderMarkdown(rawText);
                scrollBottom();
            }

            while (true) {
                const { done, value } = await reader.read();

                if (done) {
                    break;
                }

                buffer += decoder.decode(value, { stream: true });

                const lines = buffer.split('\n');
                buffer = lines.pop() ?? '';

                for (const line of lines) {
                    if (!line.startsWith('data: ')) {
                        continue;
                    }

                    const raw = line.slice(6).trim();

                    if (raw === '[DONE]') {
                        break;
                    }

                    try {
                        const event = JSON.parse(raw);

                        if (event.type === 'text_delta') {
                            rawText += event.delta;
                            assistantEl.dataset.state = 'answering';

                            if (!rafPending) {
                                rafPending = true;
                                requestAnimationFrame(renderChunk);
                            }
                        } else if (event.type === 'conversation_id') {
                            conversationId = event.conversation_id;
                            loadConversations();
                            setActiveConversation(conversationId);
                        } else if (event.type === 'error') {
                            errorMessage = event.message;
                        }
                    } catch {
                        // ignore malformed events
                    }
                }
            }

            if (errorMessage !== null) {
                rollbackTurn(prompt, edit, assistantEl);
                addErrorMessage(errorMessage);
                return;
            }

            // Final render, attach copy text, and track the message
            delete assistantEl.dataset.state;
            contentEl.innerHTML = renderMarkdown(rawText);
            copyBtn.dataset.text = encodeURIComponent(rawText);
            chatMessages.push({ type: 'assistant', text: rawText, el: assistantEl });
            scrollBottom();
        } catch (err) {
            rollbackTurn(prompt, edit, assistantEl);
            addErrorMessage(err?.message ?? 'Network error');
        } finally {
            setLoading(false);
        }
    });

    // ─ Conversations Sidebar ──────────────────────────────────────────────────

    const conversationsList = document.getElementById('conversations-list');

    function setActiveConversation(id) {
        conversationsList?.querySelectorAll('[data-conversation-id]').forEach((btn) => {
            btn.setAttribute('aria-current', String(btn.dataset.conversationId === id));
        });
    }

    async function loadConversations() {
        if (!conversationsList || !selectedAgentConfigId) {
            return;
        }

        try {
            const res = await fetch(`/api/conversations?agentConfigId=${encodeURIComponent(selectedAgentConfigId)}`, {
                headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                credentials: 'same-origin',
            });

            if (!res.ok) {
                return;
            }

            const conversations = await res.json();

            renderConversationList(conversations);

            if (conversationId) {
                setActiveConversation(conversationId);
            }
        } catch {
            // silently ignore
        }
    }

    function renderConversationList(conversations) {
        if (!conversationsList) { return; }

        conversationsList.innerHTML = '';

        if (conversations.length === 0) {
            conversationsList.appendChild(cloneTemplate('tpl-no-conversations'));

            return;
        }

        conversations.forEach((conv) => {
            const btn = cloneTemplate('tpl-conversation-item');
            btn.dataset.conversationId = conv.id;
            const titleEl = btn.querySelector('[data-slot="title"]');
            const timeEl = btn.querySelector('[data-slot="time"]');
            if (titleEl) { titleEl.textContent = conv.title; }
            if (timeEl) { timeEl.textContent = formatMoment(conv.updated_at); }
            btn.addEventListener('click', () => selectConversation(conv.id));
            conversationsList.appendChild(btn);
        });
    }

    async function selectConversation(id) {
        if (isStreaming) { return; }

        try {
            const res = await fetch(`/api/conversations/${encodeURIComponent(id)}/messages`, {
                headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                credentials: 'same-origin',
            });

            if (!res.ok) { return; }

            const messages = await res.json();

            messagesEl.innerHTML = '';
            chatMessages = [];
            pendingEdit = null;
            setEditMode(false);
            conversationId = id;
            userTurnCount = 0;

            messages.forEach((msg) => {
                if (msg.role === 'user') {
                    addUserMessage(msg.content, true);
                    userTurnCount++;
                } else if (msg.role === 'assistant') {
                    const { el: assistantEl, contentEl, copyBtn } = createAssistantBubble();
                    contentEl.innerHTML = renderMarkdown(msg.content);
                    copyBtn.dataset.text = encodeURIComponent(msg.content);
                    chatMessages.push({ type: 'assistant', text: msg.content, el: assistantEl });
                }
            });

            unlockChat();
            updateTurnCounter();

            setActiveConversation(id);
            scrollBottom();
        } catch {
            // silently ignore
        }
    }

    function startNewChat() {
        if (isStreaming) { return; }

        messagesEl.innerHTML = '';
        chatMessages = [];
        pendingEdit = null;
        setEditMode(false);
        conversationId = null;
        userTurnCount = 0;
        unlockChat();
        updateTurnCounter();
        setActiveConversation(null);
        promptEl.focus();
    }

    document.querySelectorAll('[data-new-chat]').forEach((btn) => btn.addEventListener('click', startNewChat));

    updateTurnCounter();
    loadConversations();
});
