# Codex-AR

A modern, lightweight **PHP** web interface for the **OpenAI Codex CLI** (`@openai/codex`), built specifically for **Termux (Android)** as well as **Linux and macOS**.

Termux terminals often break or reverse right-to-left (RTL) languages such as Arabic. **Codex-AR** solves this by launching a fast local PHP host directly from Termux so you can interact with Codex CLI inside any mobile or desktop browser with proper BiDi/RTL typography, live streaming, file & image uploads, and instant stop controls.

---

## Features

- **Native PHP Architecture** — Runs directly on PHP's built-in multi-worker server (`php -S`) with zero external web servers, databases, or Composer dependencies.
- **Full RTL & BiDi Support** — Automatic text direction (`dir="auto"` and `unicode-bidi: plaintext`) renders Arabic and English seamlessly alongside LTR code blocks.
- **Real-Time Streaming (SSE)** — Streams Codex responses, reasoning blocks, terminal command executions, and file changes live as they happen.
- **Instant Stop Control** — Dedicated Stop button immediately terminates the active Codex CLI process tree on the backend and preserves partial output.
- **Image & File Uploads** — Upload multiple screenshots, images (passed via Codex `-i`), and code/text files (referenced cleanly in your prompt) via button, drag-and-drop, or clipboard paste.
- **Session Persistence & Thread Resume** — Automatically saves chat history locally and resumes Codex CLI threads across turns.
- **Interactive Workspace Picker** — Browse and switch the Codex working directory directly from the browser.
- **Responsive Mobile & Desktop UI** — Mobile-first `100dvh` layout with slide-out drawer, desktop collapsible sidebar, and Dark / AMOLED / Light themes.

---

## Requirements

- **PHP 8.0+** (with standard `proc_open` enabled)
- **Node.js & npm** (for installing OpenAI Codex CLI)
- **OpenAI Codex CLI** (`@openai/codex`) authenticated via `codex login` or `OPENAI_API_KEY`

---

## Installation

### 1. Termux (Android)

Open Termux and install the prerequisites:

```bash
pkg update && pkg upgrade -y
pkg install -y git php nodejs
npm install -g @openai/codex
```

Sign in to Codex CLI (using your ChatGPT account or API key):

```bash
codex login
```

Clone **Codex-AR** and run the installer:

```bash
git clone https://github.com/vertezeagent-cmd/Codex-AR.git
cd Codex-AR
chmod +x install.sh
./install.sh
```

Start the local web host:

```bash
codex-ar
```

Then open your mobile browser at:

```text
http://127.0.0.1:8080
```

> **Tip:** Run `codex-ar --open` in Termux to open the browser automatically (requires `termux-open-url`).

---

### 2. Updating an Existing Installation

If you already cloned `Codex-AR` previously, update it cleanly with:

```bash
cd ~/Codex-AR
git pull
chmod +x install.sh
./install.sh
```

Or perform a fresh reinstall:

```bash
cd ~
rm -rf Codex-AR
git clone https://github.com/vertezeagent-cmd/Codex-AR.git
cd Codex-AR
chmod +x install.sh
./install.sh
```

---

### 3. Linux / macOS

Ensure `php`, `node`, `npm`, and `@openai/codex` are installed, then run:

```bash
git clone https://github.com/vertezeagent-cmd/Codex-AR.git
cd Codex-AR
chmod +x install.sh
./install.sh
codex-ar --open
```

You can also run it directly without installing globally:

```bash
./start.sh
```

---

## CLI Usage & Options

```bash
codex-ar [options]
```

| Flag | Description | Default |
| --- | --- | --- |
| `-p, --port <port>` | Port for the local PHP server | `8080` |
| `-H, --host <host>` | Host interface to bind | `127.0.0.1` |
| `-d, --dir <path>` | Starting workspace directory for Codex | Current directory |
| `--lan` | Bind to `0.0.0.0` to access from another device on the same Wi-Fi | Off |
| `--open` | Automatically open the UI in your default browser | Off |
| `-w, --workers <num>` | Number of concurrent PHP server workers (required for Stop API during SSE) | `4` |
| `-h, --help` | Display help message | — |

### Examples

```bash
# Run on port 9000 inside a specific project folder
codex-ar --port 9000 --dir ~/projects/my-app

# Access Termux Codex-AR from your laptop on the same Wi-Fi
codex-ar --lan --port 8080
```

---

## Project Structure

```text
Codex-AR/
├── bin/
│   └── codex-ar              # Global CLI launcher
├── config/
│   └── defaults.php          # Default model, sandbox, and UI settings
├── src/
│   ├── bootstrap.php         # Core helpers and path initialization
│   ├── Config.php            # Persistent settings manager
│   ├── SessionStore.php      # JSON-based chat history and thread tracking
│   ├── ProcessManager.php    # PID registry and process-tree termination
│   ├── UploadManager.php     # Secure file/image upload handling
│   └── CodexRunner.php       # Codex CLI command builder and NDJSON stream parser
├── public/
│   ├── index.php             # Main PHP web application page
│   ├── router.php            # PHP built-in server router
│   ├── api/                  # REST & SSE PHP endpoints (stream, stop, upload, sessions, etc.)
│   ├── templates/            # Modular PHP UI partials
│   └── assets/               # Responsive CSS, zero-dependency Markdown renderer, and JS app
├── storage/                  # Local config, sessions, uploads, and runtime PIDs
├── install.sh                # Automatic Termux/Linux/macOS installer
├── uninstall.sh              # Clean CLI uninstaller
└── start.sh                  # Direct local launcher
```

---

## Configuration

Click the **Settings** gear icon in the top bar to adjust:

- **Default Model** (e.g., `gpt-5-codex`, `gpt-5`, `codex-mini-latest`, `o4-mini`, `o3`)
- **Working Directory** (or use the built-in folder browser)
- **Sandbox Mode** (`workspace-write`, `read-only`, `danger-full-access`)
- **Full Auto Mode** (`--full-auto`)
- **Skip Git Repo Check** (`--skip-git-repo-check`, enabled by default for non-git Termux folders)
- **Structured JSON Streaming** (`--json`)
- **Appearance & Text Size** (`Dark`, `AMOLED Black`, `Light`)
- **Custom System Instructions**

---

## Troubleshooting

- **Codex CLI not found:** Ensure `npm install -g @openai/codex` succeeded and that `which codex` returns a valid path. You can also set the full binary path in **Settings -> Codex Binary Path**.
- **Authentication errors:** Run `codex login` in Termux or export `OPENAI_API_KEY` before starting `codex-ar`.
- **Stop button seems delayed:** Keep `--workers` at `2` or higher (default is `4`) so `/api/stop.php` can run concurrently alongside the active SSE stream.
- **Android storage access in Termux:** Run `termux-setup-storage` once if you want Codex to browse or edit files inside `~/storage/shared`.

---

## Uninstall

```bash
./uninstall.sh
```

---

## License

Released under the [MIT License](LICENSE).
