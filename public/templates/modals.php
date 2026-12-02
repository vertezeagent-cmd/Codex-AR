<?php
declare(strict_types=1);
?>
<div id="settingsModal" class="modal-overlay" hidden role="dialog" aria-modal="true" aria-labelledby="settingsModalTitle">
    <div class="modal-card">
        <div class="modal-header">
            <h2 id="settingsModalTitle">Settings</h2>
            <button class="icon-btn modal-close" type="button" data-close-modal="settingsModal" aria-label="Close">
                <svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <line x1="18" y1="6" x2="6" y2="18"></line>
                    <line x1="6" y1="6" x2="18" y2="18"></line>
                </svg>
            </button>
        </div>

        <form id="settingsForm" class="modal-body">
            <div class="form-group">
                <label for="cfgModel">Default Model</label>
                <input id="cfgModel" name="model" type="text" class="form-control" list="modelSuggestions" placeholder="gpt-5-codex" />
                <datalist id="modelSuggestions"></datalist>
            </div>

            <div class="form-group">
                <label for="cfgWorkingDir">Working Directory</label>
                <div class="input-with-btn">
                    <input id="cfgWorkingDir" name="working_dir" type="text" class="form-control" placeholder="/data/data/com.termux/files/home" />
                    <button id="browseFromSettingsBtn" class="btn-secondary" type="button">Browse</button>
                </div>
            </div>

            <div class="form-row">
                <div class="form-group">
                    <label for="cfgSandbox">Sandbox Mode</label>
                    <select id="cfgSandbox" name="sandbox_mode" class="form-control">
                        <option value="workspace-write">Workspace Write</option>
                        <option value="read-only">Read Only</option>
                        <option value="danger-full-access">Full Access</option>
                    </select>
                </div>

                <div class="form-group">
                    <label for="cfgTheme">Appearance</label>
                    <select id="cfgTheme" name="theme" class="form-control">
                        <option value="dark">Dark (Default)</option>
                        <option value="amoled">AMOLED Black</option>
                        <option value="light">Light</option>
                    </select>
                </div>
            </div>

            <div class="form-row">
                <div class="form-group">
                    <label for="cfgFontSize">Text Size</label>
                    <select id="cfgFontSize" name="font_size" class="form-control">
                        <option value="small">Compact</option>
                        <option value="medium">Standard</option>
                        <option value="large">Large</option>
                    </select>
                </div>

                <div class="form-group">
                    <label for="cfgCodexBin">Codex Binary Path</label>
                    <input id="cfgCodexBin" name="codex_bin" type="text" class="form-control" placeholder="codex" />
                </div>
            </div>

            <div class="toggle-grid">
                <label class="toggle-row">
                    <span>Full Auto Execution (--full-auto)</span>
                    <input id="cfgFullAuto" name="full_auto" type="checkbox" />
                </label>
                <label class="toggle-row">
                    <span>Skip Git Repo Check</span>
                    <input id="cfgSkipGit" name="skip_git_repo_check" type="checkbox" />
                </label>
                <label class="toggle-row">
                    <span>Structured JSON Streaming (--json)</span>
                    <input id="cfgJsonStream" name="json_stream" type="checkbox" />
                </label>
                <label class="toggle-row">
                    <span>Show Reasoning Blocks</span>
                    <input id="cfgShowReasoning" name="show_reasoning" type="checkbox" />
                </label>
                <label class="toggle-row">
                    <span>Show Command Execution Cards</span>
                    <input id="cfgShowCommands" name="show_commands" type="checkbox" />
                </label>
            </div>

            <div class="form-group">
                <label for="cfgCustomInstructions">Custom System Instructions (Optional)</label>
                <textarea id="cfgCustomInstructions" name="custom_instructions" rows="3" dir="auto" class="form-control" placeholder="Optional instructions prepended to your prompts..."></textarea>
            </div>

            <div id="envDiagnostics" class="diagnostics-box"></div>

            <div class="modal-footer">
                <button class="btn-secondary" type="button" data-close-modal="settingsModal">Cancel</button>
                <button class="btn-primary" type="submit">Save Settings</button>
            </div>
        </form>
    </div>
</div>

<div id="workspaceModal" class="modal-overlay" hidden role="dialog" aria-modal="true" aria-labelledby="workspaceModalTitle">
    <div class="modal-card">
        <div class="modal-header">
            <h2 id="workspaceModalTitle">Select Working Directory</h2>
            <button class="icon-btn modal-close" type="button" data-close-modal="workspaceModal" aria-label="Close">
                <svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <line x1="18" y1="6" x2="6" y2="18"></line>
                    <line x1="6" y1="6" x2="18" y2="18"></line>
                </svg>
            </button>
        </div>

        <div class="modal-body">
            <div class="dir-bar">
                <button id="dirUpBtn" class="btn-secondary" type="button">Up</button>
                <button id="dirHomeBtn" class="btn-secondary" type="button">Home</button>
                <input id="dirCurrentInput" type="text" class="form-control" readonly />
            </div>

            <div id="dirList" class="dir-list"></div>

            <div class="modal-footer">
                <button class="btn-secondary" type="button" data-close-modal="workspaceModal">Cancel</button>
                <button id="selectDirConfirmBtn" class="btn-primary" type="button">Use This Folder</button>
            </div>
        </div>
    </div>
</div>

<div id="lightboxModal" class="lightbox-overlay" hidden role="dialog" aria-modal="true" aria-label="Image preview">
    <button id="lightboxCloseBtn" class="lightbox-close" type="button" aria-label="Close preview">&times;</button>
    <img id="lightboxImg" src="" alt="Attachment preview" />
</div>

<div id="toastContainer" class="toast-container" aria-live="polite"></div>
