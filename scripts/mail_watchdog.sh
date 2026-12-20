#!/usr/bin/env bash
# ==============================================================================
# Convota — Hourly email_failed watchdog (for cron / /etc/cron.d/convota)
#
# Scans ONLY new bytes appended to data/mail.log since the last COMMITTED run
# for JSONL entries with "status":"FAILED".
#
# Rotation & durability guarantees (A09.1):
#   1. Tracks file identity (inode) + byte offset + SHA-256 continuity anchor
#      of the bytes preceding the committed offset. Detects:
#        - shrinking / truncation
#        - logrotate rename+create (new inode)
#        - copytruncate / same-size replacement / truncate+grow past old offset
#   2. Never advances the committed offset when alert notification fails.
#      Leaves the failure uncommitted so the next run retries delivery;
#      once delivery succeeds, the offset commits and no duplicate is sent.
#   3. Never prints email bodies or secrets — only counts, correlation_id, event_type.
#
# Usage:
#   scripts/mail_watchdog.sh [--log=PATH] [--state=PATH] [--notifier=PATH] [--dry-run] [--verbose] [--help]
#
# Exit codes:
#   0 = OK (no new email_failed entries)
#   1 = WARN (new email_failed entries detected AND alert delivered cleanly, or --dry-run)
#   2 = ERROR (invalid arguments)
#   3 = ALERT_DELIVERY_FAILED (failures detected, but notifier missing/failed; offset NOT advanced)
# ==============================================================================

set -euo pipefail
export PATH=/usr/local/sbin:/usr/local/bin:/usr/sbin:/usr/bin:/sbin:/bin
export LC_ALL=C
umask 027

PROJECT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"
LOG_FILE="${PROJECT_DIR}/data/mail.log"
STATE_FILE="/var/lib/convota/mail_watchdog.state"
IMSG_BIN="/root/imsg-notify.sh"
DRY_RUN=0
VERBOSE=0

for arg in "$@"; do
    case "$arg" in
        --log=*)      LOG_FILE="${arg#--log=}" ;;
        --state=*)    STATE_FILE="${arg#--state=}" ;;
        --notifier=*) IMSG_BIN="${arg#--notifier=}" ;;
        --dry-run)    DRY_RUN=1 ;;
        --verbose|-v) VERBOSE=1 ;;
        --help|-h)
            sed -n '2,28p' "$0"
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

# Compute continuity anchor SHA-256 for bytes [0..offset):
#   - full prefix hash when offset <= 1 MiB (1048576 bytes)
#   - first 4 KiB + last 4 KiB before offset for larger files
compute_anchor() {
    local file="$1"
    local offset="$2"
    python3 - "$file" "$offset" <<'PY'
import hashlib, sys
path = sys.argv[1]
offset = int(sys.argv[2])
if offset <= 0:
    print("EMPTY")
    sys.exit(0)
h = hashlib.sha256()
with open(path, "rb") as f:
    if offset <= 1048576:
        remaining = offset
        while remaining > 0:
            chunk = f.read(min(65536, remaining))
            if not chunk:
                break
            h.update(chunk)
            remaining -= len(chunk)
    else:
        head = f.read(4096)
        h.update(head)
        h.update(b"|")
        f.seek(offset - 4096)
        tail = f.read(4096)
        h.update(tail)
print(h.hexdigest())
PY
}

save_state() {
    local inode="$1"
    local offset="$2"
    local anchor="$3"
    local pending="$4"
    local last_err="$5"
    if [[ "$DRY_RUN" -eq 1 ]]; then
        return 0
    fi
    local tmp_state="${STATE_FILE}.tmp.$$"
    python3 - "$tmp_state" "$inode" "$offset" "$anchor" "$pending" "$last_err" <<'PY'
import json, sys
tmp_path, inode, offset, anchor, pending, last_err = sys.argv[1:7]
data = {
    "version": 2,
    "inode": inode,
    "offset": int(offset),
    "anchor_sha256": anchor,
    "pending_retry": (pending == "1"),
    "last_delivery_error": last_err,
}
with open(tmp_path, "w", encoding="utf-8") as f:
    json.dump(data, f, ensure_ascii=False)
    f.write("\n")
PY
    mv -f "$tmp_state" "$STATE_FILE"
}

CURRENT_SIZE=$(stat -c '%s' "$LOG_FILE")
CURRENT_INODE=$(stat -c '%i' "$LOG_FILE")

LAST_INODE=""
LAST_OFFSET=0
LAST_ANCHOR=""
PENDING_RETRY=0

if [[ -f "$STATE_FILE" ]]; then
    read -r LAST_INODE LAST_OFFSET LAST_ANCHOR PENDING_RETRY < <(python3 - "$STATE_FILE" <<'PY'
import json, sys
path = sys.argv[1]
try:
    raw = open(path, "r", encoding="utf-8").read().strip()
except Exception:
    print("- 0 - 0")
    sys.exit(0)
if not raw:
    print("- 0 - 0")
    sys.exit(0)
if raw.isdigit():
    # Legacy numeric offset file
    print(f"- {raw} - 0")
    sys.exit(0)
try:
    obj = json.loads(raw)
except Exception:
    print("- 0 - 0")
    sys.exit(0)
inode = str(obj.get("inode", "")).strip() or "-"
offset = obj.get("offset", 0)
if not isinstance(offset, int) or offset < 0:
    offset = 0
anchor = str(obj.get("anchor_sha256", "")).strip() or "-"
pending = "1" if obj.get("pending_retry") else "0"
print(f"{inode} {offset} {anchor} {pending}")
PY
)
    [[ "$LAST_INODE" == "-" ]] && LAST_INODE=""
    [[ "$LAST_ANCHOR" == "-" ]] && LAST_ANCHOR=""
fi

RESET_REASON=""
if (( LAST_OFFSET > 0 )); then
    if [[ -n "$LAST_INODE" && "$LAST_INODE" != "$CURRENT_INODE" ]]; then
        RESET_REASON="inode changed ($LAST_INODE -> $CURRENT_INODE)"
        LAST_OFFSET=0
    elif (( CURRENT_SIZE < LAST_OFFSET )); then
        RESET_REASON="log shrank ($LAST_OFFSET -> $CURRENT_SIZE)"
        LAST_OFFSET=0
    elif [[ -n "$LAST_ANCHOR" ]]; then
        CHECK_ANCHOR=$(compute_anchor "$LOG_FILE" "$LAST_OFFSET")
        if [[ "$CHECK_ANCHOR" != "$LAST_ANCHOR" ]]; then
            RESET_REASON="continuity anchor mismatch at offset $LAST_OFFSET (copytruncate/replacement)"
            LAST_OFFSET=0
        fi
    fi
fi

if [[ -n "$RESET_REASON" && "$VERBOSE" -eq 1 ]]; then
    echo "INFO: Resetting read offset to 0 — ${RESET_REASON}."
fi

# When file is unchanged and has no pending retry, fast-path OK
if (( CURRENT_SIZE == LAST_OFFSET && PENDING_RETRY == 0 )); then
    # Upgrade legacy state file in place once continuity is known
    if [[ -z "$LAST_INODE" || ( "$LAST_OFFSET" -gt 0 && -z "$LAST_ANCHOR" ) ]]; then
        NEW_ANCHOR=$(compute_anchor "$LOG_FILE" "$CURRENT_SIZE")
        save_state "$CURRENT_INODE" "$CURRENT_SIZE" "$NEW_ANCHOR" "0" ""
    fi
    [[ "$VERBOSE" -eq 1 ]] && echo "OK: No new lines in $LOG_FILE (inode=$CURRENT_INODE, offset=$LAST_OFFSET)."
    exit 0
fi

# Snapshot target size/anchor BEFORE scanning so concurrent appends stay for next run
NEW_ANCHOR=$(compute_anchor "$LOG_FILE" "$CURRENT_SIZE")
SCAN_LEN=$(( CURRENT_SIZE - LAST_OFFSET ))

if (( SCAN_LEN <= 0 )); then
    save_state "$CURRENT_INODE" "$CURRENT_SIZE" "$NEW_ANCHOR" "0" ""
    [[ "$VERBOSE" -eq 1 ]] && echo "OK: No new bytes to scan in $LOG_FILE (offset=$LAST_OFFSET)."
    exit 0
fi

RESULT=$(python3 - "$LOG_FILE" "$LAST_OFFSET" "$SCAN_LEN" <<'PY'
import json, sys
path = sys.argv[1]
offset = int(sys.argv[2])
length = int(sys.argv[3])
failed = []
with open(path, "rb") as f:
    f.seek(offset)
    data = f.read(length)
for raw in data.decode("utf-8", errors="replace").splitlines():
    line = raw.strip()
    if not line:
        continue
    try:
        obj = json.loads(line)
    except Exception:
        if '"status":"FAILED"' in line or '"status": "FAILED"' in line:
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
PY
)

if [[ "$RESULT" == FAIL_COUNT=0 ]]; then
    save_state "$CURRENT_INODE" "$CURRENT_SIZE" "$NEW_ANCHOR" "0" ""
    [[ "$VERBOSE" -eq 1 ]] && echo "OK: Scanned bytes $(( LAST_OFFSET + 1 ))..${CURRENT_SIZE}, 0 FAILED entries."
    exit 0
fi

MSG="WARN [convota mail_watchdog] $(date '+%Y-%m-%d %H:%M:%S'): ${RESULT} in ${LOG_FILE}. Χρησιμοποιήστε scripts/resend_proxy_alert.php αν αφορά ψήφο εξουσιοδότησης."
echo "$MSG"

if [[ "$DRY_RUN" -eq 1 ]]; then
    exit 1
fi

# Commit new offset ONLY AFTER alert notification succeeds (A09.1 durability)
if [[ ! -x "$IMSG_BIN" ]]; then
    ERR_MSG="ALERT_DELIVERY_FAILED: notifier missing or not executable (${IMSG_BIN}); committed offset kept at ${LAST_OFFSET}."
    echo "$ERR_MSG" >&2
    save_state "$LAST_INODE" "$LAST_OFFSET" "$LAST_ANCHOR" "1" "$ERR_MSG"
    exit 3
fi

NOTIFY_RC=0
"$IMSG_BIN" '[convota] Αποτυχία αποστολής email (email_failed)' "$MSG" || NOTIFY_RC=$?
if [[ "$NOTIFY_RC" -ne 0 ]]; then
    ERR_MSG="ALERT_DELIVERY_FAILED: notifier exited ${NOTIFY_RC} (${IMSG_BIN}); committed offset kept at ${LAST_OFFSET} for retry."
    echo "$ERR_MSG" >&2
    save_state "$LAST_INODE" "$LAST_OFFSET" "$LAST_ANCHOR" "1" "$ERR_MSG"
    exit 3
fi

save_state "$CURRENT_INODE" "$CURRENT_SIZE" "$NEW_ANCHOR" "0" ""
[[ "$VERBOSE" -eq 1 ]] && echo "ALERT_DELIVERED: committed offset=${CURRENT_SIZE} (inode=${CURRENT_INODE})."
exit 1
