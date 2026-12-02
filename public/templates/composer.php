<?php
declare(strict_types=1);
?>
<footer class="composer-area">
    <div id="dropOverlay" class="drop-overlay" hidden>
        <div class="drop-overlay-inner">Drop images or files to attach</div>
    </div>

    <div class="composer-shell">
        <div id="attachmentTray" class="attachment-tray" hidden></div>

        <form id="chatForm" class="composer-bar" autocomplete="off">
            <input id="fileInput" type="file" multiple hidden accept="image/*,.txt,.md,.json,.csv,.xml,.yaml,.yml,.php,.js,.ts,.jsx,.tsx,.py,.java,.c,.cpp,.h,.go,.rs,.sh,.sql,.html,.css,.pdf,.zip,.log,.env,.ini,.toml" />

            <button id="attachBtn" class="composer-icon-btn" type="button" title="Upload images or files" aria-label="Upload images or files">
                <svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <line x1="12" y1="5" x2="12" y2="19"></line>
                    <line x1="5" y1="12" x2="19" y2="12"></line>
                </svg>
            </button>

            <textarea
                id="promptInput"
                class="composer-input"
                rows="1"
                dir="auto"
                placeholder="Ask Codex anything..."
                aria-label="Message Codex"
            ></textarea>

            <button id="sendBtn" class="send-btn" type="submit" title="Send message" aria-label="Send message">
                <svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round">
                    <line x1="12" y1="19" x2="12" y2="5"></line>
                    <polyline points="5 12 12 5 19 12"></polyline>
                </svg>
            </button>

            <button id="stopBtn" class="stop-btn" type="button" hidden title="Stop generating" aria-label="Stop generating">
                <svg viewBox="0 0 24 24" width="16" height="16" fill="currentColor">
                    <rect x="6" y="6" width="12" height="12" rx="2.5"></rect>
                </svg>
            </button>
        </form>
    </div>
</footer>
