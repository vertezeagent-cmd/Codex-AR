#!/usr/bin/env bash
set -euo pipefail

REPO_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"
IS_TERMUX=0

if [ -n "${TERMUX_VERSION:-}" ] || [[ "${PREFIX:-}" == *"com.termux"* ]]; then
    IS_TERMUX=1
fi

echo "==> Installing Codex-AR..."

if [ "$IS_TERMUX" -eq 1 ]; then
    echo "==> Termux environment detected."
    if ! command -v php >/dev/null 2>&1 || ! command -v node >/dev/null 2>&1 || ! command -v git >/dev/null 2>&1; then
        echo "==> Installing required Termux packages (git, php, nodejs)..."
        pkg update -y
        pkg install -y git php nodejs
    fi
    BIN_DIR="${PREFIX}/bin"
else
    if ! command -v php >/dev/null 2>&1; then
        echo "Error: PHP 8.0+ is required. Please install PHP first."
        exit 1
    fi
    if [ -w "/usr/local/bin" ]; then
        BIN_DIR="/usr/local/bin"
    else
        BIN_DIR="${HOME}/.local/bin"
        mkdir -p "$BIN_DIR"
    fi
fi

if ! command -v codex >/dev/null 2>&1; then
    if command -v npm >/dev/null 2>&1; then
        echo "==> OpenAI Codex CLI not found. Installing @openai/codex globally..."
        npm install -g @openai/codex || echo "Warning: Automatic npm install failed. Run 'npm install -g @openai/codex' manually."
    else
        echo "Warning: npm not found. Install Node.js and run: npm install -g @openai/codex"
    fi
fi

chmod +x "${REPO_DIR}/bin/codex-ar" "${REPO_DIR}/start.sh" "${REPO_DIR}/install.sh" "${REPO_DIR}/uninstall.sh"
mkdir -p "${REPO_DIR}/storage/sessions" "${REPO_DIR}/storage/uploads" "${REPO_DIR}/storage/run"

ln -sf "${REPO_DIR}/bin/codex-ar" "${BIN_DIR}/codex-ar"
ln -sf "${REPO_DIR}/bin/codex-ar" "${BIN_DIR}/codex-web"

echo ""
echo "=================================================="
echo "  Codex-AR installed successfully!"
echo "=================================================="
echo "  Command linked: ${BIN_DIR}/codex-ar"
if [[ ":${PATH}:" != *":${BIN_DIR}:"* ]]; then
    echo "  Note: Add '${BIN_DIR}' to your PATH:"
    echo "    export PATH=\"${BIN_DIR}:\$PATH\""
fi
echo ""
echo "  Next steps:"
echo "    1. Sign in to Codex CLI (if not already): codex login"
echo "    2. Start the web server:                  codex-ar"
echo "    3. Open in your browser:                  http://127.0.0.1:8080"
echo "=================================================="
