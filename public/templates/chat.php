<?php
declare(strict_types=1);
?>
<main id="chatViewport" class="chat-viewport">
    <div id="welcomeState" class="welcome-state">
        <div class="welcome-emblem" aria-hidden="true">
            <svg viewBox="0 0 24 24" width="32" height="32" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                <polyline points="4 17 10 11 4 5"></polyline>
                <line x1="12" y1="19" x2="20" y2="19"></line>
            </svg>
        </div>
        <h2 class="welcome-title">Codex in Your Browser</h2>
        <p class="welcome-subtitle">
            Full RTL &amp; BiDi support, live streaming, image &amp; file uploads, and instant stop control powered by your local Codex CLI.
        </p>

        <div class="quick-prompts">
            <button class="quick-prompt-card" type="button" data-prompt="Inspect the files in my current workspace and give me an architecture summary.">
                <span class="qp-title">Explore Workspace</span>
                <span class="qp-desc">Summarize files, stack, and structure</span>
            </button>
            <button class="quick-prompt-card" type="button" data-prompt="Review git status and recent changes, then suggest improvements or fixes.">
                <span class="qp-title">Review Changes</span>
                <span class="qp-desc">Check git diff and catch issues early</span>
            </button>
            <button class="quick-prompt-card" type="button" data-prompt="Help me debug an error in this project and explain the root cause step by step.">
                <span class="qp-title">Debug &amp; Fix</span>
                <span class="qp-desc">Trace errors and apply clean patches</span>
            </button>
        </div>
    </div>

    <div id="messagesContainer" class="messages-container" aria-live="polite"></div>

    <button id="scrollBottomBtn" class="scroll-bottom-btn" type="button" hidden title="Scroll to bottom" aria-label="Scroll to bottom">
        <svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
            <polyline points="6 9 12 15 18 9"></polyline>
        </svg>
    </button>
</main>
