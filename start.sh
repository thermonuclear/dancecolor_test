#!/usr/bin/env bash
# Запуск одной командой: копирует пример .env (если нет) и поднимает стек.
set -e
cd "$(dirname "$0")"

if [ ! -f .env ]; then
    cp .env.example .env
fi

docker compose up -d --build

echo
echo "Ready: http://localhost:8085"
