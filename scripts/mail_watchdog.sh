#!/usr/bin/env bash
# ==============================================================================
# Convota — Hourly email_failed watchdog (for cron / /etc/cron.d/convota)
#
# Scans ONLY new bytes appended to data/mail.log since the last run for
# JSONL entries with "status":"FAILED". Handles truncate/logrotate cleanly.
# Never prints email bodies or secrets — only counts, correlation_id, event_type.
#
# Usage:
#   scripts/mail_watchdog.sh [--log=PATH] [--state=PATH] [--dry-run] [--verbose] [--help]
#
# Exit codes:
#   0 = OK (no new email_failed entries)
#   1 = WARN (new email_failed entries detected; alert dispatched)
#   2 = ERROR (invalid arguments or missing log file)
# ==============================================================================

set -euo pipefail
export PATH=/usr/local/sbin:/usr/local/bin:/usr/sbin:/usr/bin:/sbin:/bin
export LC_ALL=C
umask 027

PROJECT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"
LOG_FILE="${PROJECT_DIR}/data/mail.log"
STATE_FILE="/var/lib/convota/mail_watchdog.offset"
IMSG_BIN="/root/imsg-notify.sh"
DRY_RUN=0
VERBOSE=0

for arg in "$@"; do
    case "$arg" in
        --log=*)     LOG_FILE="${arg#--log=}" ;;
        --state=*)   STATE_FILE="${arg#--state=}" ;;
        --dry-run)   DRY_RUN=1 ;;
        --verbose|-v) VERBOSE=1 ;;
        --help|-h)
            sed -n '2,18p' "$0"
            exit 0
            ;;
        *)
            echo "ERROR: Unknown argument: $arg" >&2
            exit 2
            ;;
    esac
done

if [[ ! -f "$LOG_FILE" ]]; then
    if [[ "$VERBOSE" -eq 1 ]]; then
        echo "OK: Mail log not present yet ($LOG_FILE)."
    fi
    exit 0
fi

STATE_DIR="$(dirname "$STATE_FILE")"
if [[ "$DRY_RUN" -eq 0 ]]; then
    mkdir -p "$STATE_DIR"
fi

CURRENT_SIZE=$(wc -c < "$LOG_FILE" | tr -d '[:space:]')
LAST_OFFSET=0
if [[ -f "$STATE_FILE" ]]; then
    RAW_OFFSET=$(tr -d '[:space:]' < "$STATE_FILE" || echo "0")
    if [[ "$RAW_OFFSET" =~ ^[0-9]+$ ]]; then
        LAST_OFFSET="$RAW_OFFSET"
    fi
fi

# Handle truncate / logrotate cleanly
if (( CURRENT_SIZE < LAST_OFFSET )); then
    [[ "$VERBOSE" -eq 1 ]] && echo "INFO: Log shrank ($LAST_OFFSET -> $CURRENT_SIZE), resetting offset to 0."
    LAST_OFFSET=0
fi

if (( CURRENT_SIZE == LAST_OFFSET )); then
    [[ "$VERBOSE" -eq 1 ]] && echo "OK: No new lines in $LOG_FILE (offset=$LAST_OFFSET)."
    exit 0
fi

START_BYTE=$(( LAST_OFFSET + 1 ))
RESULT=$(tail -c +"$START_BYTE" "$LOG_FILE" | python3 -c '
import json, sys
failed = []
for raw in sys.stdin:
    line = raw.strip()
    if not line:
        continue
    try:
        obj = json.loads(line)
    except Exception:
        if "\"status\":\"FAILED\"" in line or "\"status\": \"FAILED\"" in line:
            failed.append(("unknown", "unparsed_line"))
        continue
    if str(obj.get("status", "")).upper() == "FAILED":
        cid = str(obj.get("correlation_id", "n/a"))
        evt = str(obj.get("event_type", "n/a"))
        failed.append((cid, evt))
if failed:
    summary = ", ".join(f"{e}({c})" for c, e in failed[:5])
    if len(failed) > 5:
        summary += f" +{len(failed)-5} more"
    print(f"FAIL_COUNT={len(failed)} SUMMARY={summary}")
else:
    print("FAIL_COUNT=0")
')

# Persist new offset (unless dry-run)
if [[ "$DRY_RUN" -eq 0 ]]; then
    TMP_STATE="${STATE_FILE}.tmp.$$"
    printf '%s\n' "$CURRENT_SIZE" > "$TMP_STATE"
    mv -f "$TMP_STATE" "$STATE_FILE"
fi

if [[ "$RESULT" == FAIL_COUNT=0 ]]; then
    [[ "$VERBOSE" -eq 1 ]] && echo "OK: Scanned bytes ${START_BYTE}..${CURRENT_SIZE}, 0 FAILED entries."
    exit 0
fi

MSG="WARN [convota mail_watchdog] $(date '+%Y-%m-%d %H:%M:%S'): ${RESULT} in ${LOG_FILE}. Χρησιμοποιήστε scripts/resend_proxy_alert.php αν αφορά ψήφο εξουσιοδότησης."
echo "$MSG"

if [[ "$DRY_RUN" -eq 0 && -x "$IMSG_BIN" ]]; then
    "$IMSG_BIN" '[convota] Αποτυχία αποστολής email (email_failed)' "$MSG" || true
fi

exit 1
