#!/usr/bin/env bash
set -euo pipefail

PROJECT_ROOT="${1:-$(pwd)}"
TIMEOUT_SECONDS="${2:-45}"
LIFECYCLE_DIR="$PROJECT_ROOT/storage/app/infra-lifecycle"
HEARTBEAT_FILE="$LIFECYCLE_DIR/heartbeat.lock"
PIDS_FILE="$LIFECYCLE_DIR/pids.json"
LOG_FILE="$LIFECYCLE_DIR/watchdog.log"

log_wd() {
  echo "[$(date '+%Y-%m-%d %H:%M:%S')] $1" >> "$LOG_FILE"
}

log_wd "Watchdog started (timeout=${TIMEOUT_SECONDS}s)."

while true; do
  sleep 10
  if [[ ! -f "$HEARTBEAT_FILE" ]]; then
    log_wd "Heartbeat removed cleanly. Watchdog exiting."
    exit 0
  fi

  SUP_PID=$(php -r "echo json_decode(file_get_contents('$HEARTBEAT_FILE'), true)['supervisor_pid'] ?? 0;" 2>/dev/null || echo 0)
  BEAT_TS=$(php -r "echo strtotime(json_decode(file_get_contents('$HEARTBEAT_FILE'), true)['timestamp'] ?? '') ?: 0;" 2>/dev/null || echo 0)
  NOW_TS=$(date +%s)
  AGE=$((NOW_TS - BEAT_TS))

  if [[ "$SUP_PID" -gt 0 ]] && ! kill -0 "$SUP_PID" 2>/dev/null && [[ "$AGE" -gt "$TIMEOUT_SECONDS" ]]; then
    log_wd "Supervisor PID $SUP_PID missing and heartbeat stale (${AGE}s). Running cleanup."
    if [[ -f "$PIDS_FILE" ]]; then
      for pid in $(php -r "echo implode(' ', array_values(json_decode(file_get_contents('$PIDS_FILE'), true) ?? []));" 2>/dev/null); do
        if [[ "$pid" -gt 0 && "$pid" != "$$" ]]; then
          kill -TERM "$pid" 2>/dev/null || true
        fi
      done
      rm -f "$PIDS_FILE"
    fi
    (cd "$PROJECT_ROOT" && docker compose -p infra-platform down --remove-orphans >/dev/null 2>&1 || true)
    rm -f "$HEARTBEAT_FILE"
    log_wd "Cleanup complete. Watchdog exiting."
    exit 0
  fi
done
