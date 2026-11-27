#!/usr/bin/env bash
set -euo pipefail

ROOT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"
PHP_PORT="${PHP_PORT:-8080}"
BOT_PORT="${BOT_PORT:-8000}"

echo "=== Démarrage d'e-Fanabe ==="

# 1. Vérifier MySQL
if ! mysqladmin ping -h"${EFANABE_DB_HOST:-localhost}" -u"${EFANABE_DB_USER:-root}" --silent 2>/dev/null; then
    echo "MySQL ne répond pas. Tentative de démarrage du service..."
    sudo systemctl start mysql || true
fi

# 2. Démarrer le chatbot Python en arrière-plan s'il est configuré
BOT_PID=""
cleanup() {
    echo ""
    echo "Arrêt des services..."
    if [[ -n "$BOT_PID" ]] && kill -0 "$BOT_PID" 2>/dev/null; then
        kill "$BOT_PID" 2>/dev/null || true
    fi
}
trap cleanup EXIT INT TERM

if [[ -d "$ROOT_DIR/chatbot/Boty/.venv" ]]; then
    echo "Lancement de Boty Malagasy sur http://127.0.0.1:$BOT_PORT ..."
    (
        cd "$ROOT_DIR/chatbot/Boty"
        source .venv/bin/activate
        exec uvicorn lohany.fanombohana:fampiharana --host 127.0.0.1 --port "$BOT_PORT"
    ) &
    BOT_PID=$!
else
    echo "Note : chatbot/Boty/.venv introuvable (le chatbot ne sera pas lancé)."
fi

# 3. Démarrer le serveur PHP au premier plan
echo "Lancement du serveur PHP sur http://localhost:$PHP_PORT ..."
cd "$ROOT_DIR"
php -S "localhost:$PHP_PORT"
