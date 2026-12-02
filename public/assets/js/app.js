(function () {
    'use strict';

    const state = {
        config: (window.CODEX_BOOTSTRAP && window.CODEX_BOOTSTRAP.config) || {},
        status: null,
        sessions: [],
        activeSessionId: null,
        pendingAttachments: [],
        isStreaming: false,
        activeRequestId: null,
        abortController: null,
        dirTarget: 'sidebar',
        browsingDir: '',
        browsingParent: null,
        browsingHome: '/',
    };

    const dom = {
        appShell: document.getElementById('appShell'),
        sidebar: document.getElementById('sidebar'),
        sidebarBackdrop: document.getElementById('sidebarBackdrop'),
        menuToggleBtn: document.getElementById('menuToggleBtn'),
        closeSidebarBtn: document.getElementById('closeSidebarBtn'),
        newChatBtn: document.getElementById('newChatBtn'),
        headerNewChatBtn: document.getElementById('headerNewChatBtn'),
        sessionList: document.getElementById('sessionList'),
        workspacePickerBtn: document.getElementById('workspacePickerBtn'),
        workspacePathLabel: document.getElementById('workspacePathLabel'),
        cliStatusPill: document.getElementById('cliStatusPill'),

        modelPillBtn: document.getElementById('modelPillBtn'),
        activeModelLabel: document.getElementById('activeModelLabel'),
        modelMenu: document.getElementById('modelMenu'),

        chatViewport: document.getElementById('chatViewport'),
        welcomeState: document.getElementById('welcomeState'),
        messagesContainer: document.getElementById('messagesContainer'),
        scrollBottomBtn: document.getElementById('scrollBottomBtn'),

        chatForm: document.getElementById('chatForm'),
        promptInput: document.getElementById('promptInput'),
        attachBtn: document.getElementById('attachBtn'),
        fileInput: document.getElementById('fileInput'),
        attachmentTray: document.getElementById('attachmentTray'),
        sendBtn: document.getElementById('sendBtn'),
        stopBtn: document.getElementById('stopBtn'),
        dropOverlay: document.getElementById('dropOverlay'),

        openSettingsBtn: document.getElementById('openSettingsBtn'),
        settingsModal: document.getElementById('settingsModal'),
        settingsForm: document.getElementById('settingsForm'),
        browseFromSettingsBtn: document.getElementById('browseFromSettingsBtn'),
        envDiagnostics: document.getElementById('envDiagnostics'),

        workspaceModal: document.getElementById('workspaceModal'),
        dirUpBtn: document.getElementById('dirUpBtn'),
        dirHomeBtn: document.getElementById('dirHomeBtn'),
        dirCurrentInput: document.getElementById('dirCurrentInput'),
        dirList: document.getElementById('dirList'),
        selectDirConfirmBtn: document.getElementById('selectDirConfirmBtn'),

        lightboxModal: document.getElementById('lightboxModal'),
        lightboxImg: document.getElementById('lightboxImg'),
        lightboxCloseBtn: document.getElementById('lightboxCloseBtn'),
        toastContainer: document.getElementById('toastContainer'),
    };

    function isMobile() {
        return window.innerWidth <= 900;
    }

    function showToast(message, type) {
        const el = document.createElement('div');
        el.className = 'toast' + (type === 'error' ? ' error' : '');
        el.textContent = message;
        dom.toastContainer.appendChild(el);
        setTimeout(function () {
            el.remove();
        }, 3200);
    }

    function formatBytes(bytes) {
        if (!bytes || bytes < 1024) return (bytes || 0) + ' B';
        if (bytes < 1024 * 1024) return (bytes / 1024).toFixed(1) + ' KB';
        return (bytes / (1024 * 1024)).toFixed(1) + ' MB';
    }

    function makeRequestId() {
        return 'req_' + Date.now().toString(36) + '_' + Math.random().toString(36).slice(2, 10);
    }

    async function apiJson(url, options) {
        const res = await fetch(url, options || {});
        const data = await res.json().catch(function () { return {}; });
        if (!res.ok || data.ok === false) {
            throw new Error(data.error || 'Request failed (' + res.status + ')');
        }
        return data;
    }

    function applyThemeAndFont() {
        document.documentElement.setAttribute('data-theme', state.config.theme || 'dark');
        document.documentElement.setAttribute('data-font-size', state.config.font_size || 'medium');
        dom.activeModelLabel.textContent = state.config.model || 'gpt-5-codex';
        dom.workspacePathLabel.textContent = state.config.working_dir || '';
    }

    function renderModelMenu() {
        const models = Array.isArray(state.config.available_models) ? state.config.available_models : ['gpt-5-codex'];
        dom.modelMenu.innerHTML = '';

        models.forEach(function (modelName) {
            const btn = document.createElement('button');
            btn.type = 'button';
            btn.className = 'model-option' + (modelName === state.config.model ? ' active' : '');
            btn.setAttribute('role', 'option');
            btn.innerHTML = '<span>' + window.CodexMarkdown.escapeHtml(modelName) + '</span>' +
                (modelName === state.config.model ? '<span>&#10003;</span>' : '');
            btn.addEventListener('click', async function () {
                dom.modelMenu.hidden = true;
                dom.modelPillBtn.setAttribute('aria-expanded', 'false');
                if (modelName === state.config.model) return;
                try {
                    const data = await apiJson('/api/config.php', {
                        method: 'POST',
                        headers: { 'Content-Type': 'application/json' },
                        body: JSON.stringify({ model: modelName }),
                    });
                    state.config = data.config;
                    applyThemeAndFont();
                    renderModelMenu();
                    showToast('Model switched to ' + modelName);
                } catch (err) {
                    showToast(err.message, 'error');
                }
            });
            dom.modelMenu.appendChild(btn);
        });
    }

    async function loadStatus() {
        try {
            const data = await apiJson('/api/status.php');
            state.status = data;
            if (data.config) {
                state.config = data.config;
                applyThemeAndFont();
                renderModelMenu();
            }

            dom.cliStatusPill.classList.remove('ok', 'error');
            const textEl = dom.cliStatusPill.querySelector('.status-text');
            if (data.codex && data.codex.installed) {
                dom.cliStatusPill.classList.add('ok');
                textEl.textContent = data.codex.version || 'Codex CLI Ready';
            } else {
                dom.cliStatusPill.classList.add('error');
                textEl.textContent = 'Codex CLI not found';
            }
        } catch (err) {
            dom.cliStatusPill.classList.add('error');
            dom.cliStatusPill.querySelector('.status-text').textContent = 'Server error';
        }
    }

    async function loadSessions() {
        try {
            const data = await apiJson('/api/sessions.php');
            state.sessions = data.sessions || [];
            renderSessionList();
        } catch (err) {
            showToast('Could not load conversations', 'error');
        }
    }

    function renderSessionList() {
        dom.sessionList.innerHTML = '';

        if (!state.sessions.length) {
            const empty = document.createElement('div');
            empty.className = 'session-empty';
            empty.textContent = 'No conversations yet';
            dom.sessionList.appendChild(empty);
            return;
        }

        state.sessions.forEach(function (sess) {
            const row = document.createElement('div');
            row.className = 'session-item' + (sess.id === state.activeSessionId ? ' active' : '');

            const title = document.createElement('span');
            title.className = 'session-item-title';
            title.dir = 'auto';
            title.textContent = sess.title || 'New Chat';

            const del = document.createElement('button');
            del.type = 'button';
            del.className = 'session-delete-btn';
            del.title = 'Delete conversation';
            del.setAttribute('aria-label', 'Delete conversation');
            del.innerHTML = '<svg viewBox="0 0 24 24" width="14" height="14" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="3 6 5 6 21 6"></polyline><path d="M19 6l-1 14a2 2 0 0 1-2 2H8a2 2 0 0 1-2-2L5 6"></path></svg>';

            del.addEventListener('click', async function (e) {
                e.stopPropagation();
                await deleteSession(sess.id);
            });

            row.addEventListener('click', function () {
                openSession(sess.id);
                if (isMobile()) closeMobileSidebar();
            });

            row.appendChild(title);
            row.appendChild(del);
            dom.sessionList.appendChild(row);
        });
    }

    async function openSession(sessionId) {
        if (state.isStreaming) {
            showToast('Stop the current stream before switching chats');
            return;
        }
        try {
            const data = await apiJson('/api/sessions.php?id=' + encodeURIComponent(sessionId));
            const session = data.session;
            state.activeSessionId = session.id;
            renderSessionList();
            renderMessages(session.messages || []);
            if (session.working_dir) {
                dom.workspacePathLabel.textContent = session.working_dir;
            }
            scrollToBottom(true);
        } catch (err) {
            showToast(err.message, 'error');
        }
    }

    async function deleteSession(sessionId) {
        try {
            await apiJson('/api/sessions.php?id=' + encodeURIComponent(sessionId), {
                method: 'DELETE',
            });
            state.sessions = state.sessions.filter(function (s) { return s.id !== sessionId; });
            if (state.activeSessionId === sessionId) {
                startNewChat();
            } else {
                renderSessionList();
            }
        } catch (err) {
            showToast(err.message, 'error');
        }
    }

    function startNewChat() {
        if (state.isStreaming) {
            stopGeneration();
        }
        state.activeSessionId = null;
        dom.messagesContainer.innerHTML = '';
        dom.welcomeState.hidden = false;
        renderSessionList();
        dom.workspacePathLabel.textContent = state.config.working_dir || '';
        dom.promptInput.focus();
        if (isMobile()) closeMobileSidebar();
    }

    function renderMessages(messages) {
        dom.messagesContainer.innerHTML = '';
        dom.welcomeState.hidden = messages.length > 0;
        messages.forEach(function (msg) {
            if (msg.role === 'user') {
                dom.messagesContainer.appendChild(createUserMessageEl(msg.content || '', msg.attachments || []));
            } else {
                dom.messagesContainer.appendChild(createAssistantMessageEl(msg));
            }
        });
    }

    function createUserMessageEl(content, attachments) {
        const row = document.createElement('div');
        row.className = 'message-row user';

        if (attachments && attachments.length) {
            const attWrap = document.createElement('div');
            attWrap.className = 'user-attachments';
            attachments.forEach(function (att) {
                if (att.is_image) {
                    const img = document.createElement('img');
                    img.className = 'msg-att-img';
                    img.src = att.url;
                    img.alt = att.name || 'Image';
                    img.loading = 'lazy';
                    img.addEventListener('click', function () {
                        openLightbox(att.url);
                    });
                    attWrap.appendChild(img);
                } else {
                    const link = document.createElement('a');
                    link.className = 'msg-att-file';
                    link.href = att.url;
                    link.target = '_blank';
                    link.rel = 'noopener noreferrer';
                    link.textContent = (att.name || 'File') + (att.size ? ' (' + formatBytes(att.size) + ')' : '');
                    attWrap.appendChild(link);
                }
            });
            row.appendChild(attWrap);
        }

        if (content && content.trim() !== '') {
            const bubble = document.createElement('div');
            bubble.className = 'user-bubble';
            bubble.dir = 'auto';
            bubble.textContent = content;
            row.appendChild(bubble);
        }

        return row;
    }

    function createAssistantMessageEl(msg) {
        const row = document.createElement('div');
        row.className = 'message-row assistant';

        const block = document.createElement('div');
        block.className = 'assistant-block';

        const top = document.createElement('div');
        top.className = 'assistant-meta-top';
        top.innerHTML =
            '<span class="assistant-badge">&gt;_</span>' +
            '<span>' + window.CodexMarkdown.escapeHtml(msg.model || state.config.model || 'Codex') + '</span>';

        const activityStack = document.createElement('div');
        activityStack.className = 'activity-stack';

        if (state.config.show_reasoning !== false && Array.isArray(msg.reasoning)) {
            msg.reasoning.forEach(function (text) {
                if (text && text.trim()) {
                    activityStack.appendChild(createReasoningCard(text, false));
                }
            });
        }

        if (state.config.show_commands !== false && Array.isArray(msg.commands)) {
            msg.commands.forEach(function (cmd) {
                activityStack.appendChild(createCommandCard(cmd));
            });
        }

        if (Array.isArray(msg.file_changes)) {
            msg.file_changes.forEach(function (fc) {
                activityStack.appendChild(createFileChangeCard(fc));
            });
        }

        const contentEl = document.createElement('div');
        contentEl.className = 'assistant-content markdown-body';
        contentEl.innerHTML = window.CodexMarkdown.render(msg.content || '');

        const footer = document.createElement('div');
        footer.className = 'assistant-footer';

        const copyBtn = document.createElement('button');
        copyBtn.type = 'button';
        copyBtn.className = 'msg-action-btn';
        copyBtn.textContent = 'Copy';
        copyBtn.addEventListener('click', function () {
            copyText(msg.content || '', copyBtn);
        });
        footer.appendChild(copyBtn);

        if (msg.duration) {
            const dur = document.createElement('span');
            dur.textContent = msg.duration + 's';
            footer.appendChild(dur);
        }

        if (msg.stopped) {
            const stoppedTag = document.createElement('span');
            stoppedTag.className = 'stopped-tag';
            stoppedTag.textContent = 'Stopped';
            footer.appendChild(stoppedTag);
        }

        block.appendChild(top);
        if (activityStack.children.length) {
            block.appendChild(activityStack);
        }
        block.appendChild(contentEl);
        block.appendChild(footer);
        row.appendChild(block);

        return row;
    }

    function createReasoningCard(text, openByDefault) {
        const details = document.createElement('details');
        details.className = 'activity-card';
        if (openByDefault) details.open = true;

        const summary = document.createElement('summary');
        summary.innerHTML = '<span class="activity-title">Reasoning</span><span class="activity-pill">Thoughts</span>';

        const body = document.createElement('div');
        body.className = 'activity-body';
        body.dir = 'auto';
        body.textContent = text;

        details.appendChild(summary);
        details.appendChild(body);
        return details;
    }

    function createCommandCard(cmd) {
        const details = document.createElement('details');
        details.className = 'activity-card';

        const summary = document.createElement('summary');
        const exitCode = cmd.exit_code;
        let pillClass = 'activity-pill';
        let pillLabel = cmd.status || 'running';

        if (exitCode === 0) {
            pillClass += ' ok';
            pillLabel = 'exit 0';
        } else if (exitCode !== null && exitCode !== undefined) {
            pillClass += ' err';
            pillLabel = 'exit ' + exitCode;
        }

        summary.innerHTML =
            '<span class="activity-title"><span>Command:</span><span class="activity-cmd">' +
            window.CodexMarkdown.escapeHtml(cmd.command || 'shell') +
            '</span></span>' +
            '<span class="' + pillClass + '">' + window.CodexMarkdown.escapeHtml(pillLabel) + '</span>';

        const body = document.createElement('div');
        body.className = 'activity-body mono';
        body.textContent = cmd.output || '(no output)';

        details.appendChild(summary);
        details.appendChild(body);
        return details;
    }

    function createFileChangeCard(fc) {
        const details = document.createElement('details');
        details.className = 'activity-card';
        const changes = Array.isArray(fc.changes) ? fc.changes : [];

        const summary = document.createElement('summary');
        summary.innerHTML =
            '<span class="activity-title">File Changes</span>' +
            '<span class="activity-pill ok">' + changes.length + ' file(s)</span>';

        const body = document.createElement('div');
        body.className = 'activity-body mono';
        body.textContent = changes.map(function (c) {
            return (c.kind || 'update').toUpperCase() + '  ' + (c.path || '');
        }).join('\n') || 'Workspace updated';

        details.appendChild(summary);
        details.appendChild(body);
        return details;
    }

    function updateSendButtonState() {
        const hasText = dom.promptInput.value.trim().length > 0;
        const hasFiles = state.pendingAttachments.length > 0;
        dom.sendBtn.disabled = !hasText && !hasFiles;
    }

    function setStreamingUI(active) {
        state.isStreaming = active;
        dom.sendBtn.hidden = active;
        dom.stopBtn.hidden = !active;
        dom.attachBtn.disabled = active;
        if (!active) {
            updateSendButtonState();
        }
    }

    function autoResizeInput() {
        dom.promptInput.style.height = 'auto';
        dom.promptInput.style.height = Math.min(dom.promptInput.scrollHeight, 180) + 'px';
        updateSendButtonState();
    }

    function renderAttachmentTray() {
        dom.attachmentTray.innerHTML = '';
        if (!state.pendingAttachments.length) {
            dom.attachmentTray.hidden = true;
            updateSendButtonState();
            return;
        }

        dom.attachmentTray.hidden = false;
        state.pendingAttachments.forEach(function (att) {
            const chip = document.createElement('div');
            chip.className = 'att-chip';

            if (att.is_image) {
                const img = document.createElement('img');
                img.src = att.url;
                img.alt = att.name;
                img.addEventListener('click', function () { openLightbox(att.url); });
                chip.appendChild(img);
            }

            const nameEl = document.createElement('span');
            nameEl.className = 'att-chip-name';
            nameEl.textContent = att.name;
            chip.appendChild(nameEl);

            const removeBtn = document.createElement('button');
            removeBtn.type = 'button';
            removeBtn.className = 'att-chip-remove';
            removeBtn.innerHTML = '&times;';
            removeBtn.setAttribute('aria-label', 'Remove attachment');
            removeBtn.addEventListener('click', function () {
                state.pendingAttachments = state.pendingAttachments.filter(function (a) { return a.id !== att.id; });
                renderAttachmentTray();
            });
            chip.appendChild(removeBtn);

            dom.attachmentTray.appendChild(chip);
        });

        updateSendButtonState();
    }

    async function uploadFiles(fileList) {
        if (!fileList || !fileList.length) return;
        const formData = new FormData();
        Array.from(fileList).forEach(function (f) {
            formData.append('files[]', f);
        });

        showToast('Uploading ' + fileList.length + ' file(s)...');
        try {
            const res = await fetch('/api/upload.php', {
                method: 'POST',
                body: formData,
            });
            const data = await res.json();
            if (!res.ok || !data.ok) {
                throw new Error(data.error || 'Upload failed');
            }
            state.pendingAttachments = state.pendingAttachments.concat(data.attachments || []);
            renderAttachmentTray();
            if (data.errors && data.errors.length) {
                showToast(data.errors[0], 'error');
            }
        } catch (err) {
            showToast(err.message, 'error');
        } finally {
            dom.fileInput.value = '';
        }
    }

    function isNearBottom() {
        const el = dom.chatViewport;
        return el.scrollHeight - el.scrollTop - el.clientHeight < 120;
    }

    function scrollToBottom(force) {
        if (force || isNearBottom()) {
            dom.chatViewport.scrollTop = dom.chatViewport.scrollHeight;
        }
    }

    async function sendPrompt() {
        if (state.isStreaming) return;

        const prompt = dom.promptInput.value.trim();
        const attachments = state.pendingAttachments.slice();
        if (!prompt && !attachments.length) return;

        dom.welcomeState.hidden = true;
        dom.promptInput.value = '';
        autoResizeInput();
        state.pendingAttachments = [];
        renderAttachmentTray();

        dom.messagesContainer.appendChild(createUserMessageEl(prompt, attachments));

        // Create live streaming assistant container
        const streamRow = document.createElement('div');
        streamRow.className = 'message-row assistant';

        const block = document.createElement('div');
        block.className = 'assistant-block';

        const top = document.createElement('div');
        top.className = 'assistant-meta-top';
        top.innerHTML =
            '<span class="assistant-badge">&gt;_</span>' +
            '<span>' + window.CodexMarkdown.escapeHtml(state.config.model || 'Codex') + '</span>' +
            '<span class="streaming-badge"><span class="streaming-dot"></span><span>Streaming...</span></span>';

        const activityStack = document.createElement('div');
        activityStack.className = 'activity-stack';

        const contentEl = document.createElement('div');
        contentEl.className = 'assistant-content markdown-body';

        const footer = document.createElement('div');
        footer.className = 'assistant-footer';

        block.appendChild(top);
        block.appendChild(activityStack);
        block.appendChild(contentEl);
        block.appendChild(footer);
        streamRow.appendChild(block);
        dom.messagesContainer.appendChild(streamRow);
        scrollToBottom(true);

        const requestId = makeRequestId();
        state.activeRequestId = requestId;
        state.abortController = new AbortController();
        setStreamingUI(true);

        const itemTexts = {};
        let plainBuffer = '';
        const reasoningCards = {};
        const commandCards = {};
        let finalTextSnapshot = '';
        let renderQueued = false;

        function computeFullText() {
            const parts = [];
            Object.keys(itemTexts).forEach(function (k) {
                if (itemTexts[k]) parts.push(itemTexts[k]);
            });
            if (plainBuffer) parts.push(plainBuffer);
            return parts.join('\n\n');
        }

        function scheduleRender() {
            if (renderQueued) return;
            renderQueued = true;
            requestAnimationFrame(function () {
                renderQueued = false;
                finalTextSnapshot = computeFullText();
                contentEl.innerHTML = window.CodexMarkdown.render(finalTextSnapshot);
                scrollToBottom(false);
            });
        }

        function handleSseEvent(eventName, payload) {
            if (eventName === 'meta') {
                if (payload.session_id) {
                    state.activeSessionId = payload.session_id;
                }
                return;
            }

            if (eventName === 'assistant_text') {
                itemTexts[payload.item_id || 'main'] = payload.text || '';
                scheduleRender();
                return;
            }

            if (eventName === 'assistant_delta') {
                plainBuffer += payload.delta || '';
                scheduleRender();
                return;
            }

            if (eventName === 'reasoning' || eventName === 'reasoning_delta') {
                if (state.config.show_reasoning === false) return;
                const key = payload.item_id || '_stream';
                if (!reasoningCards[key]) {
                    const card = createReasoningCard('', false);
                    reasoningCards[key] = card;
                    activityStack.appendChild(card);
                }
                const body = reasoningCards[key].querySelector('.activity-body');
                if (eventName === 'reasoning') {
                    body.textContent = payload.text || '';
                } else {
                    body.textContent += payload.delta || '';
                }
                scrollToBottom(false);
                return;
            }

            if (eventName === 'command') {
                if (state.config.show_commands === false) return;
                const key = payload.item_id || 'cmd';
                const card = createCommandCard(payload);
                if (commandCards[key]) {
                    commandCards[key].replaceWith(card);
                } else {
                    activityStack.appendChild(card);
                }
                commandCards[key] = card;
                scrollToBottom(false);
                return;
            }

            if (eventName === 'file_change') {
                activityStack.appendChild(createFileChangeCard(payload));
                scrollToBottom(false);
                return;
            }

            if (eventName === 'error') {
                const msg = payload.message || 'Codex execution error';
                plainBuffer += (plainBuffer ? '\n\n' : '') + '**Error:** ' + msg;
                scheduleRender();
                showToast(msg, 'error');
                return;
            }

            if (eventName === 'stopped') {
                const tag = document.createElement('span');
                tag.className = 'stopped-tag';
                tag.textContent = 'Stopped';
                footer.appendChild(tag);
                return;
            }

            if (eventName === 'done') {
                const badge = top.querySelector('.streaming-badge');
                if (badge) badge.remove();

                finalTextSnapshot = computeFullText();
                if (finalTextSnapshot) {
                    contentEl.innerHTML = window.CodexMarkdown.render(finalTextSnapshot);
                }

                const copyBtn = document.createElement('button');
                copyBtn.type = 'button';
                copyBtn.className = 'msg-action-btn';
                copyBtn.textContent = 'Copy';
                copyBtn.addEventListener('click', function () {
                    copyText(finalTextSnapshot, copyBtn);
                });
                footer.prepend(copyBtn);

                if (payload.duration) {
                    const dur = document.createElement('span');
                    dur.textContent = payload.duration + 's';
                    footer.appendChild(dur);
                }

                loadSessions();
            }
        }

        try {
            const response = await fetch('/api/stream.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                signal: state.abortController.signal,
                body: JSON.stringify({
                    session_id: state.activeSessionId || '',
                    request_id: requestId,
                    prompt: prompt,
                    model: state.config.model,
                    working_dir: state.config.working_dir,
                    attachments: attachments.map(function (a) { return a.id; }),
                }),
            });

            if (!response.ok || !response.body) {
                throw new Error('Failed to connect to Codex stream (' + response.status + ')');
            }

            const reader = response.body.getReader();
            const decoder = new TextDecoder('utf-8');
            let buffer = '';

            while (true) {
                const chunk = await reader.read();
                if (chunk.done) break;

                buffer += decoder.decode(chunk.value, { stream: true });
                const frames = buffer.split('\n\n');
                buffer = frames.pop() || '';

                frames.forEach(function (frame) {
                    const lines = frame.split('\n');
                    let eventName = 'message';
                    const dataLines = [];

                    lines.forEach(function (line) {
                        if (line.startsWith(':')) return;
                        if (line.startsWith('event:')) {
                            eventName = line.slice(6).trim();
                        } else if (line.startsWith('data:')) {
                            dataLines.push(line.slice(5).trim());
                        }
                    });

                    if (dataLines.length) {
                        try {
                            const parsed = JSON.parse(dataLines.join('\n'));
                            handleSseEvent(eventName, parsed);
                        } catch (e) {
                            // Ignore partial frame
                        }
                    }
                });
            }
        } catch (err) {
            const badge = top.querySelector('.streaming-badge');
            if (badge) badge.remove();

            if (err && err.name === 'AbortError') {
                if (!footer.querySelector('.stopped-tag')) {
                    const tag = document.createElement('span');
                    tag.className = 'stopped-tag';
                    tag.textContent = 'Stopped';
                    footer.appendChild(tag);
                }
            } else {
                const msg = (err && err.message) ? err.message : 'Stream disconnected';
                contentEl.innerHTML = window.CodexMarkdown.render(
                    (finalTextSnapshot ? finalTextSnapshot + '\n\n' : '') + '**Error:** ' + msg
                );
                showToast(msg, 'error');
            }
        } finally {
            setStreamingUI(false);
            state.activeRequestId = null;
            state.abortController = null;
            loadSessions();
        }
    }

    async function stopGeneration() {
        if (!state.isStreaming) return;
        const reqId = state.activeRequestId;
        const sessId = state.activeSessionId;

        showToast('Stopping Codex...');

        try {
            await fetch('/api/stop.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({
                    request_id: reqId || '',
                    session_id: sessId || '',
                }),
            });
        } catch (e) {
            // Abort below handles fallback termination
        }

        if (state.abortController) {
            state.abortController.abort();
        }
    }

    async function copyText(text, btn) {
        try {
            await navigator.clipboard.writeText(text);
            const original = btn.textContent;
            btn.textContent = 'Copied';
            setTimeout(function () {
                btn.textContent = original;
            }, 1400);
        } catch (e) {
            showToast('Clipboard unavailable', 'error');
        }
    }

    function openSettingsModal() {
        const c = state.config;
        document.getElementById('cfgModel').value = c.model || 'gpt-5-codex';
        document.getElementById('cfgWorkingDir').value = c.working_dir || '';
        document.getElementById('cfgSandbox').value = c.sandbox_mode || 'workspace-write';
        document.getElementById('cfgTheme').value = c.theme || 'dark';
        document.getElementById('cfgFontSize').value = c.font_size || 'medium';
        document.getElementById('cfgCodexBin').value = c.codex_bin || 'codex';
        document.getElementById('cfgFullAuto').checked = c.full_auto !== false;
        document.getElementById('cfgSkipGit').checked = c.skip_git_repo_check !== false;
        document.getElementById('cfgJsonStream').checked = c.json_stream !== false;
        document.getElementById('cfgShowReasoning').checked = c.show_reasoning !== false;
        document.getElementById('cfgShowCommands').checked = c.show_commands !== false;
        document.getElementById('cfgCustomInstructions').value = c.custom_instructions || '';

        const list = document.getElementById('modelSuggestions');
        list.innerHTML = '';
        (c.available_models || []).forEach(function (m) {
            const opt = document.createElement('option');
            opt.value = m;
            list.appendChild(opt);
        });

        if (state.status) {
            const env = state.status.environment || {};
            const cdx = state.status.codex || {};
            dom.envDiagnostics.innerHTML =
                'PHP: ' + window.CodexMarkdown.escapeHtml(env.php_version || 'unknown') +
                ' | Workers: ' + window.CodexMarkdown.escapeHtml(env.workers || '1') +
                ' | Termux: ' + (env.is_termux ? 'Yes' : 'No') + '<br />' +
                'Codex CLI: ' + (cdx.installed
                    ? window.CodexMarkdown.escapeHtml((cdx.version || 'Installed') + ' (' + cdx.path + ')')
                    : 'Not found (run: npm install -g @openai/codex)');
        }

        dom.settingsModal.hidden = false;
    }

    async function saveSettings(e) {
        e.preventDefault();
        const payload = {
            model: document.getElementById('cfgModel').value.trim(),
            working_dir: document.getElementById('cfgWorkingDir').value.trim(),
            sandbox_mode: document.getElementById('cfgSandbox').value,
            theme: document.getElementById('cfgTheme').value,
            font_size: document.getElementById('cfgFontSize').value,
            codex_bin: document.getElementById('cfgCodexBin').value.trim(),
            full_auto: document.getElementById('cfgFullAuto').checked,
            skip_git_repo_check: document.getElementById('cfgSkipGit').checked,
            json_stream: document.getElementById('cfgJsonStream').checked,
            show_reasoning: document.getElementById('cfgShowReasoning').checked,
            show_commands: document.getElementById('cfgShowCommands').checked,
            custom_instructions: document.getElementById('cfgCustomInstructions').value,
        };

        try {
            const data = await apiJson('/api/config.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify(payload),
            });
            state.config = data.config;
            applyThemeAndFont();
            renderModelMenu();
            dom.settingsModal.hidden = true;
            showToast('Settings saved');
            loadStatus();
        } catch (err) {
            showToast(err.message, 'error');
        }
    }

    async function openWorkspaceBrowser(target, initialPath) {
        state.dirTarget = target;
        dom.workspaceModal.hidden = false;
        await loadDirectory(initialPath || state.config.working_dir || '');
    }

    async function loadDirectory(path) {
        dom.dirList.innerHTML = '<div class="session-empty">Loading folders...</div>';
        try {
            const data = await apiJson('/api/browse.php?path=' + encodeURIComponent(path || ''));
            state.browsingDir = data.current;
            state.browsingParent = data.parent;
            state.browsingHome = data.home;
            dom.dirCurrentInput.value = data.current;
            dom.dirUpBtn.disabled = !data.parent;

            dom.dirList.innerHTML = '';
            const dirs = data.directories || [];
            if (!dirs.length) {
                dom.dirList.innerHTML = '<div class="session-empty">No subdirectories</div>';
                return;
            }

            dirs.forEach(function (d) {
                const btn = document.createElement('button');
                btn.type = 'button';
                btn.className = 'dir-entry';
                btn.innerHTML = '<span>&#128193;</span><span>' + window.CodexMarkdown.escapeHtml(d.name) + '</span>';
                btn.addEventListener('click', function () {
                    loadDirectory(d.path);
                });
                dom.dirList.appendChild(btn);
            });
        } catch (err) {
            showToast(err.message, 'error');
        }
    }

    function openLightbox(url) {
        dom.lightboxImg.src = url;
        dom.lightboxModal.hidden = false;
    }

    function openMobileSidebar() {
        dom.appShell.classList.add('sidebar-open');
    }

    function closeMobileSidebar() {
        dom.appShell.classList.remove('sidebar-open');
    }

    function toggleSidebar() {
        if (isMobile()) {
            dom.appShell.classList.toggle('sidebar-open');
        } else {
            dom.appShell.classList.toggle('sidebar-collapsed');
        }
    }

    function bindEvents() {
        dom.menuToggleBtn.addEventListener('click', toggleSidebar);
        dom.closeSidebarBtn.addEventListener('click', closeMobileSidebar);
        dom.sidebarBackdrop.addEventListener('click', closeMobileSidebar);

        dom.newChatBtn.addEventListener('click', startNewChat);
        dom.headerNewChatBtn.addEventListener('click', startNewChat);

        dom.modelPillBtn.addEventListener('click', function (e) {
            e.stopPropagation();
            const open = dom.modelMenu.hidden;
            dom.modelMenu.hidden = !open;
            dom.modelPillBtn.setAttribute('aria-expanded', open ? 'true' : 'false');
        });

        document.addEventListener('click', function () {
            if (!dom.modelMenu.hidden) {
                dom.modelMenu.hidden = true;
                dom.modelPillBtn.setAttribute('aria-expanded', 'false');
            }
        });

        dom.attachBtn.addEventListener('click', function () {
            dom.fileInput.click();
        });

        dom.fileInput.addEventListener('change', function () {
            uploadFiles(dom.fileInput.files);
        });

        dom.promptInput.addEventListener('input', autoResizeInput);

        dom.promptInput.addEventListener('keydown', function (e) {
            if (e.key === 'Enter' && !e.shiftKey && !isMobile()) {
                e.preventDefault();
                sendPrompt();
            }
        });

        dom.promptInput.addEventListener('paste', function (e) {
            const items = e.clipboardData && e.clipboardData.items;
            if (!items) return;
            const pastedFiles = [];
            for (let i = 0; i < items.length; i++) {
                if (items[i].kind === 'file') {
                    const file = items[i].getAsFile();
                    if (file) pastedFiles.push(file);
                }
            }
            if (pastedFiles.length) {
                e.preventDefault();
                uploadFiles(pastedFiles);
            }
        });

        dom.chatForm.addEventListener('submit', function (e) {
            e.preventDefault();
            sendPrompt();
        });

        dom.stopBtn.addEventListener('click', stopGeneration);

        document.querySelectorAll('.quick-prompt-card').forEach(function (btn) {
            btn.addEventListener('click', function () {
                dom.promptInput.value = btn.getAttribute('data-prompt') || '';
                autoResizeInput();
                sendPrompt();
            });
        });

        dom.messagesContainer.addEventListener('click', function (e) {
            const copyBtn = e.target.closest('.copy-code-btn');
            if (!copyBtn) return;
            const wrap = copyBtn.closest('.code-block-wrap');
            const codeEl = wrap && wrap.querySelector('pre code');
            if (codeEl) {
                copyText(codeEl.textContent || '', copyBtn);
            }
        });

        dom.chatViewport.addEventListener('scroll', function () {
            dom.scrollBottomBtn.hidden = isNearBottom();
        });

        dom.scrollBottomBtn.addEventListener('click', function () {
            scrollToBottom(true);
        });

        // Drag and drop file upload
        let dragCounter = 0;
        window.addEventListener('dragenter', function (e) {
            if (e.dataTransfer && Array.from(e.dataTransfer.types).includes('Files')) {
                dragCounter++;
                dom.dropOverlay.hidden = false;
            }
        });
        window.addEventListener('dragover', function (e) {
            e.preventDefault();
        });
        window.addEventListener('dragleave', function () {
            dragCounter = Math.max(0, dragCounter - 1);
            if (dragCounter === 0) dom.dropOverlay.hidden = true;
        });
        window.addEventListener('drop', function (e) {
            e.preventDefault();
            dragCounter = 0;
            dom.dropOverlay.hidden = true;
            if (e.dataTransfer && e.dataTransfer.files && e.dataTransfer.files.length) {
                uploadFiles(e.dataTransfer.files);
            }
        });

        // Settings & workspace modals
        dom.openSettingsBtn.addEventListener('click', openSettingsModal);
        dom.settingsForm.addEventListener('submit', saveSettings);

        dom.workspacePickerBtn.addEventListener('click', function () {
            openWorkspaceBrowser('sidebar', state.config.working_dir);
        });

        dom.browseFromSettingsBtn.addEventListener('click', function () {
            const val = document.getElementById('cfgWorkingDir').value.trim();
            openWorkspaceBrowser('settings', val || state.config.working_dir);
        });

        dom.dirUpBtn.addEventListener('click', function () {
            if (state.browsingParent) loadDirectory(state.browsingParent);
        });

        dom.dirHomeBtn.addEventListener('click', function () {
            loadDirectory(state.browsingHome);
        });

        dom.selectDirConfirmBtn.addEventListener('click', async function () {
            const chosen = state.browsingDir;
            dom.workspaceModal.hidden = true;

            if (state.dirTarget === 'settings') {
                document.getElementById('cfgWorkingDir').value = chosen;
                return;
            }

            try {
                const data = await apiJson('/api/config.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ working_dir: chosen }),
                });
                state.config = data.config;
                applyThemeAndFont();
                showToast('Workspace set to ' + chosen);
            } catch (err) {
                showToast(err.message, 'error');
            }
        });

        document.querySelectorAll('[data-close-modal]').forEach(function (btn) {
            btn.addEventListener('click', function () {
                const id = btn.getAttribute('data-close-modal');
                const modal = document.getElementById(id);
                if (modal) modal.hidden = true;
            });
        });

        [dom.settingsModal, dom.workspaceModal].forEach(function (modal) {
            modal.addEventListener('click', function (e) {
                if (e.target === modal) modal.hidden = true;
            });
        });

        dom.lightboxCloseBtn.addEventListener('click', function () {
            dom.lightboxModal.hidden = true;
            dom.lightboxImg.src = '';
        });

        dom.lightboxModal.addEventListener('click', function (e) {
            if (e.target === dom.lightboxModal) {
                dom.lightboxModal.hidden = true;
                dom.lightboxImg.src = '';
            }
        });

        document.addEventListener('keydown', function (e) {
            if (e.key === 'Escape') {
                dom.settingsModal.hidden = true;
                dom.workspaceModal.hidden = true;
                dom.lightboxModal.hidden = true;
                if (state.isStreaming) {
                    stopGeneration();
                }
            }
            if ((e.ctrlKey || e.metaKey) && e.key.toLowerCase() === 'k') {
                e.preventDefault();
                startNewChat();
            }
        });
    }

    function init() {
        applyThemeAndFont();
        renderModelMenu();
        updateSendButtonState();
        bindEvents();
        loadStatus();
        loadSessions();
    }

    init();
})();
