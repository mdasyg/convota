#!/usr/bin/env bash
# ==============================================================================
# Convota — Hourly email_failed watchdog (for cron / /etc/cron.d/convota)
#
# Scans ONLY new bytes appended to data/mail.log since the last run for
# JSONL entries with "status":"FAILED".
#
# Rotation & durability guarantees (A09.1, state v3):
#   1. Tracks active file identity (inode) + byte offset + SHA-256 continuity
#      anchor of the bytes preceding the offset. Detects:
#        - shrinking / truncation
#        - logrotate rename+create (new inode)
#        - copytruncate / same-size replacement / truncate+grow past old offset
#   2. Maintains a protected (mode 0600), persistent pending_alerts queue inside
#      the state file containing ONLY minimal metadata (event_type,
#      correlation_id — never email bodies, choices, recipients, or secrets).
#      Pending alerts are completely independent of the active mail.log and
#      survive rename+create, copytruncate, and repeated notifier outages.
#   3. Clears pending_alerts ONLY after the notifier exits 0. Re-runs after
#      successful delivery send zero duplicates.
#
# Usage:
#   scripts/mail_watchdog.sh [--log=PATH] [--state=PATH] [--notifier=PATH] [--dry-run] [--verbose] [--help]
#
# Exit codes:
#   0 = OK (no new or pending email_failed entries)
#   1 = WARN (email_failed alert(s) delivered cleanly, or pending in --dry-run)
#   2 = ERROR (invalid arguments)
#   3 = ALERT_DELIVERY_FAILED (alert(s) queued in pending_alerts; notifier missing/failed)
# ==============================================================================

set -euo pipefail
export PATH=/usr/local/sbin:/usr/local/bin:/usr/sbin:/usr/bin:/sbin:/bin
export LC_ALL=C
umask 077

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
            sed -n '2,29p' "$0"
            exit 0
            ;;
        *)
            echo "ERROR: Unknown argument: $arg" >&2
            exit 2
            ;;
    esac
done

STATE_DIR="$(dirname "$STATE_FILE")"
if [[ "$DRY_RUN" -eq 0 ]]; then
    mkdir -p "$STATE_DIR"
    chmod 700 "$STATE_DIR" 2>/dev/null || true
fi

# One atomic Python pass inspects state + active log (if present), detects
# rotation/truncation/copytruncate, merges newly discovered FAILED events into
# the persistent pending_alerts queue, persists the updated queue + cursor
# atomically (mode 0600, unless --dry-run), and emits a summary line.
SCAN_OUT=$(python3 - "$LOG_FILE" "$STATE_FILE" "$DRY_RUN" "$VERBOSE" <<'PY'
import hashlib, json, os, stat, sys, tempfile

log_file, state_file, dry_run_s, verbose_s = sys.argv[1:5]
dry_run = (dry_run_s == "1")
verbose = (verbose_s == "1")

def compute_anchor(path: str, offset: int) -> str:
    if offset <= 0:
        return "EMPTY"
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
            h.update(f.read(4096))
            h.update(b"|")
            f.seek(offset - 4096)
            h.update(f.read(4096))
    return h.hexdigest()

def load_state(path: str) -> dict:
    empty = {
        "version": 3,
        "inode": "",
        "offset": 0,
        "anchor_sha256": "",
        "pending_alerts": [],
        "last_delivery_error": "",
    }
    if not os.path.isfile(path):
        return empty
    try:
        raw = open(path, "r", encoding="utf-8").read().strip()
    except Exception:
        return empty
    if not raw:
        return empty
    if raw.isdigit():
        empty["offset"] = int(raw)
        return empty
    try:
        obj = json.loads(raw)
    except Exception:
        return empty
    if not isinstance(obj, dict):
        return empty
    pending = []
    raw_pending = obj.get("pending_alerts", [])
    if isinstance(raw_pending, list):
        for item in raw_pending:
            if not isinstance(item, dict):
                continue
            evt = str(item.get("event_type", "n/a"))
            cid = str(item.get("correlation_id", "n/a"))
            key = str(item.get("key", f"{evt}|{cid}"))
            pending.append({"key": key, "event_type": evt, "correlation_id": cid})
    offset = obj.get("offset", 0)
    if not isinstance(offset, int) or offset < 0:
        offset = 0
    return {
        "version": 3,
        "inode": str(obj.get("inode", "")).strip(),
        "offset": offset,
        "anchor_sha256": str(obj.get("anchor_sha256", "")).strip(),
        "pending_alerts": pending,
        "last_delivery_error": str(obj.get("last_delivery_error", "")),
    }

def save_state_atomic(path: str, state: dict) -> None:
    if dry_run:
        return
    d = os.path.dirname(os.path.abspath(path))
    os.makedirs(d, mode=0o700, exist_ok=True)
    fd, tmp_path = tempfile.mkstemp(prefix=".mail_watchdog.", dir=d)
    try:
        os.fchmod(fd, 0o600)
        with os.fdopen(fd, "w", encoding="utf-8") as f:
            json.dump(state, f, ensure_ascii=False)
            f.write("\n")
            f.flush()
            os.fsync(f.fileno())
        os.replace(tmp_path, path)
    except Exception:
        try:
            os.unlink(tmp_path)
        except OSError:
            pass
        raise

state = load_state(state_file)
pending_list = list(state["pending_alerts"])
seen_keys = {item["key"] for item in pending_list}
new_failures = 0
reset_reason = ""

if os.path.isfile(log_file):
    st = os.stat(log_file)
    cur_size = int(st.st_size)
    cur_inode = str(st.st_ino)
    last_offset = state["offset"]
    last_inode = state["inode"]
    last_anchor = state["anchor_sha256"]

    if last_offset > 0:
        if last_inode and last_inode != cur_inode:
            reset_reason = f"inode changed ({last_inode} -> {cur_inode})"
            last_offset = 0
        elif cur_size < last_offset:
            reset_reason = f"log shrank ({last_offset} -> {cur_size})"
            last_offset = 0
        elif last_anchor:
            check_anchor = compute_anchor(log_file, last_offset)
            if check_anchor != last_anchor:
                reset_reason = f"continuity anchor mismatch at offset {last_offset} (copytruncate/replacement)"
                last_offset = 0

    new_anchor = compute_anchor(log_file, cur_size)
    scan_len = cur_size - last_offset

    if scan_len > 0:
        with open(log_file, "rb") as f:
            f.seek(last_offset)
            data = f.read(scan_len)
        for raw_line in data.decode("utf-8", errors="replace").splitlines():
            line = raw_line.strip()
            if not line:
                continue
            evt = None
            cid = None
            try:
                obj = json.loads(line)
                if isinstance(obj, dict) and str(obj.get("status", "")).upper() == "FAILED":
                    evt = str(obj.get("event_type", "n/a"))
                    cid = str(obj.get("correlation_id", "n/a"))
            except Exception:
                if '"status":"FAILED"' in line or '"status": "FAILED"' in line:
                    evt = "unparsed_line"
                    cid = "unknown"
            if evt is None:
                continue
            if cid and cid not in ("n/a", "unknown", "none", ""):
                key = f"{evt}|{cid}"
            else:
                digest = hashlib.sha256(line.encode("utf-8", errors="replace")).hexdigest()[:12]
                key = f"{evt}|{cid}|{digest}"
            if key not in seen_keys:
                seen_keys.add(key)
                pending_list.append({
                    "key": key,
                    "event_type": evt,
                    "correlation_id": cid,
                })
                new_failures += 1

    # Persist cursor + merged pending_alerts atomically so rotation can NEVER drop a queued alert
    state["inode"] = cur_inode
    state["offset"] = cur_size
    state["anchor_sha256"] = new_anchor
    state["pending_alerts"] = pending_list
    if pending_list or scan_len > 0 or reset_reason or not last_inode or (cur_size > 0 and not last_anchor):
        save_state_atomic(state_file, state)

    if verbose and reset_reason:
        print(f"INFO: Resetting read offset to 0 — {reset_reason}.", file=sys.stderr)

if not pending_list:
    if verbose:
        if os.path.isfile(log_file):
            print(f"OK: No pending or new FAILED entries in {log_file} (inode={state['inode']}, offset={state['offset']}).", file=sys.stderr)
        else:
            print(f"OK: Mail log not present yet ({log_file}) and 0 pending alerts.", file=sys.stderr)
    print("PENDING_COUNT=0")
else:
    summary = ", ".join(f"{item['event_type']}({item['correlation_id']})" for item in pending_list[:10])
    if len(pending_list) > 10:
        summary += f" +{len(pending_list)-10} more"
    print(f"PENDING_COUNT={len(pending_list)} NEW_COUNT={new_failures} SUMMARY={summary}")
PY
)

if [[ "$SCAN_OUT" == "PENDING_COUNT=0" ]]; then
    exit 0
fi

MSG="WARN [convota mail_watchdog] $(date '+%Y-%m-%d %H:%M:%S'): ${SCAN_OUT} in ${LOG_FILE}. Χρησιμοποιήστε scripts/resend_proxy_alert.php αν αφορά ψήφο εξουσιοδότησης."
echo "$MSG"

if [[ "$DRY_RUN" -eq 1 ]]; then
    exit 1
fi

mark_delivery_error() {
    local err_msg="$1"
    python3 - "$STATE_FILE" "$err_msg" <<'PY'
import json, os, sys, tempfile
state_file, err_msg = sys.argv[1:3]
with open(state_file, "r", encoding="utf-8") as f:
    state = json.load(f)
state["last_delivery_error"] = err_msg
d = os.path.dirname(os.path.abspath(state_file))
fd, tmp_path = tempfile.mkstemp(prefix=".mail_watchdog.", dir=d)
try:
    os.fchmod(fd, 0o600)
    with os.fdopen(fd, "w", encoding="utf-8") as f:
        json.dump(state, f, ensure_ascii=False)
        f.write("\n")
        f.flush()
        os.fsync(f.fileno())
    os.replace(tmp_path, state_file)
except Exception:
    try:
        os.unlink(tmp_path)
    except OSError:
        pass
    raise
PY
}

clear_pending_alerts() {
    python3 - "$STATE_FILE" <<'PY'
import json, os, sys, tempfile
state_file = sys.argv[1]
with open(state_file, "r", encoding="utf-8") as f:
    state = json.load(f)
state["pending_alerts"] = []
state["last_delivery_error"] = ""
d = os.path.dirname(os.path.abspath(state_file))
fd, tmp_path = tempfile.mkstemp(prefix=".mail_watchdog.", dir=d)
try:
    os.fchmod(fd, 0o600)
    with os.fdopen(fd, "w", encoding="utf-8") as f:
        json.dump(state, f, ensure_ascii=False)
        f.write("\n")
        f.flush()
        os.fsync(f.fileno())
    os.replace(tmp_path, state_file)
except Exception:
    try:
        os.unlink(tmp_path)
    except OSError:
        pass
    raise
PY
}

if [[ ! -x "$IMSG_BIN" ]]; then
    ERR_MSG="ALERT_DELIVERY_FAILED: notifier missing or not executable (${IMSG_BIN}); pending_alerts preserved for retry."
    echo "$ERR_MSG" >&2
    mark_delivery_error "$ERR_MSG"
    exit 3
fi

NOTIFY_RC=0
"$IMSG_BIN" '[convota] Αποτυχία αποστολής email (email_failed)' "$MSG" || NOTIFY_RC=$?
if [[ "$NOTIFY_RC" -ne 0 ]]; then
    ERR_MSG="ALERT_DELIVERY_FAILED: notifier exited ${NOTIFY_RC} (${IMSG_BIN}); pending_alerts preserved for retry."
    echo "$ERR_MSG" >&2
    mark_delivery_error "$ERR_MSG"
    exit 3
fi

clear_pending_alerts
[[ "$VERBOSE" -eq 1 ]] && echo "ALERT_DELIVERED: pending_alerts cleared cleanly."
exit 1
