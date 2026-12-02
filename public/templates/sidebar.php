<?php
declare(strict_types=1);
?>
<div id="sidebarBackdrop" class="sidebar-backdrop" aria-hidden="true"></div>

<aside id="sidebar" class="sidebar" aria-label="Conversations">
    <div class="sidebar-header">
        <div class="brand-lockup">
            <span class="brand-icon" aria-hidden="true">
                <svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <polyline points="4 17 10 11 4 5"></polyline>
                    <line x1="12" y1="19" x2="20" y2="19"></line>
                </svg>
            </span>
            <div class="brand-text">
                <span class="brand-name"><?php echo htmlspecialchars((string) $config['app_name'], ENT_QUOTES, 'UTF-8'); ?></span>
                <span class="brand-sub">Termux &amp; Desktop UI</span>
            </div>
        </div>
        <button id="closeSidebarBtn" class="icon-btn mobile-only" type="button" title="Close sidebar" aria-label="Close sidebar">
            <svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <line x1="18" y1="6" x2="6" y2="18"></line>
                <line x1="6" y1="6" x2="18" y2="18"></line>
            </svg>
        </button>
    </div>

    <div class="sidebar-actions">
        <button id="newChatBtn" class="btn-new-chat" type="button">
            <svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <line x1="12" y1="5" x2="12" y2="19"></line>
                <line x1="5" y1="12" x2="19" y2="12"></line>
            </svg>
            <span>New Chat</span>
        </button>
    </div>

    <div class="sidebar-section-label">Recent Conversations</div>
    <nav id="sessionList" class="session-list" aria-label="Chat history">
        <div class="session-empty">Loading chats...</div>
    </nav>

    <div class="sidebar-footer">
        <button id="workspacePickerBtn" class="workspace-card" type="button" title="Change working directory">
            <div class="workspace-card-top">
                <svg viewBox="0 0 24 24" width="15" height="15" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M22 19a2 2 0 0 1-2 2H4a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h5l2 3h9a2 2 0 0 1 2 2z"></path>
                </svg>
                <span>Workspace</span>
            </div>
            <div id="workspacePathLabel" class="workspace-path"><?php echo htmlspecialchars((string) $config['working_dir'], ENT_QUOTES, 'UTF-8'); ?></div>
        </button>

        <div id="cliStatusPill" class="cli-status-pill" title="Codex CLI status">
            <span class="status-dot"></span>
            <span class="status-text">Checking Codex CLI...</span>
        </div>
    </div>
</aside>
