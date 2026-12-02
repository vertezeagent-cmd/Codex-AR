#!/usr/bin/env bash
set -euo pipefail

for dir in "${PREFIX:-}/bin" "/usr/local/bin" "${HOME}/.local/bin"; do
    for cmd in codex-ar codex-web; do
        if [ -n "$dir" ] && [ -L "${dir}/${cmd}" ]; then
            rm -f "${dir}/${cmd}"
            echo "Removed ${dir}/${cmd}"
        fi
    done
done

echo "Codex-AR command uninstalled. You may now delete the repository folder if desired."
