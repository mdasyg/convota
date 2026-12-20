# AGENTS.md — Convota Developer & AI Agent Guidelines

> Last sync: 2026-12-20 19:48 (Antigravity / Gemini) · Tier 2 · Bootstrap: toolkit `Bootstrap.md`

---

## 1. Project Identity & Environment
- **Name / Purpose:** **Convota** — General Assembly Presence, Proxy Authorization (`Παροχή Εξουσιοδότησης`), Dynamic Quorum & Cryptographic Voting System (`v1.8.1`, single source of truth: `VERSION`, license: `AGPL-3.0-or-later`).
- **Tier:** 2 (single PHP web application + SQLite WAL).
- **Branch / Remote:** `main` · `https://github.com/mdasyg/convota`.
- **Stack:** PHP `8.4.28` (no Node/npm), SQLite (WAL mode, `data/convota.sqlite`), vanilla JS, responsive CSS (`UI.Layout.Quality.md`).
- **Hosting Mode:** `local-live` on `10.100.8.102` (`agent02`), symlink `/var/www/convota -> <convota-root>/public`, prefix mapped in `/etc/nginx/conf.d/prefix_map.conf`.
  - Local URL: `http://10.100.8.102/convota/`
  - Public URL: `https://arch.ece.uowm.gr/convota/` (HTTPS front proxy, `config/convota.conf`)
- **Secrets (names only — values live in `.secrets.env` outside the web root, mode 600):**
  - `CONVOTA_APP_KEY` (synced to git-ignored `config/config.local.php`, mode `640 root:www-data`, with explicit `'app' => ['debug' => false]`)
  - `CONVOTA_ADMIN_USER`, `CONVOTA_ADMIN_PASSWORD` (rotated 2026-12-20 to 28-char random value via UI reset)
  - `CONVOTA_MEMBER_USER`, `CONVOTA_MEMBER_PASSWORD`
  - `TEST_INSTRUCTOR_USER`, `TEST_INSTRUCTOR_PASSWORD`, `TEST_STUDENT_USER`, `TEST_STUDENT_PASSWORD`
- **VM Invariant:** `agent02` has 4 CPU cores / 6.0 GiB RAM → strictly sequential execution (one heavy command/check at a time).

---

## 2. MANDATORY OPERATIONAL WORKFLOWS & PIPELINES
- **Git Cycle:** `git pull origin main` → edits → tests + Playwright/UX checks → `git add <specific files>` → Conventional Commit (`feat/fix/docs/chore(scope): summary`) → `git push origin main` → report commit hash. Keep `README.md` and `README-GR.md` in sync in the same commit.
- **Test Matrix:**
  - *Syntax & Backend:* `php -l` on modified PHP files + `bash -n scripts/mail_watchdog.sh` + `MAIL_DRIVER=log php tests/run_all_tests.php` (**10 suites, 258/258 PASS**, Phase 10: **41/41**; zero leftover `test_*.sqlite` / `test_*.log` / live `data/mail.log` pollution).
  - *Web / Playwright & UX:* NO local browsers. Use remote Playwright (`http://10.100.9.111:3000/execute`) via toolkit `tools/ui_check.py --ux` inside `(ulimit -v 2097152 && timeout -k 10 15m ...)`. `overflow_elements == []`, `page_js_errors == []`, audit `fail=0` across all 6 profiles. Visually inspect screenshots (`UI.Layout.Quality.md` §4 + `UX.Testing.md` U1–U14). Delete temporary PHP sessions after checks.
  - *Proxy / Custom UA:* Send custom `User-Agent` to `arch.ece.uowm.gr` (bot trap gzip bomb).
- **Completion:** One-line entry in global agent log, structured entry in global and project `CHANGELOG_AI_memories.md`, one Greek iMsg via `/root/imsg-notify.sh '[convota] <τίτλος>' '<2-3 προτάσεις>'` (verify exit code `0`).
- **Remote builds:** N/A (interpreted PHP/SQLite web app).
- **Release & deploy:** `local-live` (changes take effect immediately; DB migrations run automatically via `Migrations::run()` on request).
- **Helper agents:** Only on explicit user command (`HelperAgents.Codex.Antigravity.md`).

---

## 3. Local Build, Run & Test Commands
```bash
# Pull latest
git pull origin main

# Syntax check all PHP + watchdog script
for f in $(find src config tests scripts -name '*.php' | sort); do php -l "$f" || exit 1; done
bash -n scripts/mail_watchdog.sh

# Full test suite (Phases 1–10)
set -a && . /path/to/.secrets.env && set +a
MAIL_DRIVER=log php tests/run_all_tests.php

# Fresh database reset (CLI only — wipes ALL data, keeps ONLY admin)
php scripts/init_db.php --confirm --admin-email="admin@org.gr" --admin-password="<PASS>"

# Independent participation-only proxy alert resend (CLI only, reads database.path)
php scripts/resend_proxy_alert.php --proposal=<ID> --org=<ID>

# Hourly email_failed watchdog (dry-run test)
bash scripts/mail_watchdog.sh --dry-run --verbose

# Remote Playwright + layout audit on public login page
cd /tmp && (ulimit -v 2097152 && timeout -k 10 15m python3 <toolkit>/tools/ui_check.py \
  https://arch.ece.uowm.gr/convota/login --name convota-login --ux)

# Handoff verification
bash <toolkit>/tools/handoff_check.sh .
```

---

## 4. Architecture & Shared Contracts
- **Entry & Router:** `public/index.php` → `src/App.php`. `App::detectBasePath()` auto-detects any arbitrary subpath (e.g. `/mywebsites/theconvotasite`) from `base_url`, `X-Forwarded-Prefix`, or `SCRIPT_NAME`. Enforces global CSRF (`POST`/`PUT`/`DELETE` except Bearer/`X-Organization-Key`/`/api/login`), CSP nonces, `SecurityHeaders::isSameOrigin()` (scheme + host + effective port), and auto-runs `Migrations::run()` & `Seeder::seed()`.
- **Database (`data/convota.sqlite`, WAL mode):**
  - `001_initial_schema`: `organizations`, `users`, `meetings`, `meeting_presence`, `proposals`, `proposal_supervisors`, `proposal_options`, `vote_participation`, `open_ballots`, `anonymous_ballots` (zero FK to voter/org), `audit_logs` (SHA-256 hash chain), `rate_limits`.
  - `002_proxy_authorizations`: `proxy_authorizations` + `vote_participation.via_proxy` & `proxy_authorization_id`.
  - `003_remember_and_api_tokens`: `remember_tokens` (30d split-token `CONVOTA_REMEMBER`, rotated on reuse) & `api_tokens` (Bearer `cvt_...`).
- **Key Routes & Shared UI:**
  - Auth: `/login` (wide 2-col layout, zero scroll desktop/laptop/Pixel 5), `/auth/forgot-password`, `/auth/reset-password`, `/auth/change-password` (personal accounts only, `403` for org-hash/proxy, `mb_strlen(..., 'UTF-8') >= 8`, revokes `remember_tokens` & `api_tokens`, regenerates session ID).
  - i18n: `GET /lang?set=el|en` (`$_SESSION['convota_lang']`, default `el`, inline SVG flags, full same-origin `Referer` check, resets to `el` on timeout).
  - Shared partial: `src/Views/partials/about_modal.php` (single source of truth included by `layout.php` & `auth_layout.php`; credit: *«Ιδέα, Αρχιτεκτονική και Υλοποίηση»*).
  - M2M API (`documentation/API_M2M.md`): `/api/{login,logout,me,meetings,proposals,presence,quorum,voting-status,vote,results}`.
  - Public docs (`/docs/<file>`): allowlisted `pdf|md|png|svg` (`ODIGOS_MELON_EL.pdf/.md`, `ODIGOS_DIACHEIRISTON_EL.pdf/.md`, `API_M2M.md`).
- **CLI & Ops Tools:**
  - `scripts/init_db.php` (CLI-only, `--confirm`, wipes DB, keeps admin, truncates `mail.log` to `0600`).
  - `scripts/resend_proxy_alert.php` (CLI-only, uses `database.path` with optional `--db`, ballot-blind resend of participation-only proxy confirmation).
  - `scripts/mail_watchdog.sh` (state v3 JSON, dir `0700`, file `0600`, atomic writes): tracks `inode`, `offset`, `anchor_sha256`, and persistent `pending_alerts` queue (`key`, `event_type`, `correlation_id` only) surviving `rename+create`, `copytruncate`, and notifier outages (`exit 3` on delivery failure, zero duplicates after recovery).
  - `config/convota.crontab`: ready-to-symlink template (NOT installed in `/etc/cron.d/` yet), includes sample `logrotate` block.
- **Proxy Invariants (`ProxyAuthorization.php`, `VotingService.php`, `QuorumService.php`):**
  - Single-hop only; circular pairs and duplicate overlapping active proxies rejected. Grantor cannot vote directly while an outgoing proxy is active.
  - Voting via proxy sends **participation-only** confirmation (`sendProxyVoteCastAlert`) to all active members of the authorizing org — **NEVER** the vote choice (**A06.1 policy 2026-12-20**). `VotingService::resendProxyParticipationAlert()` provides ballot-blind resend (**A10.1**).
- **Mail / Log Privacy:** `MailerService` guards non-admin outbound mail strictly to `convota@email.vlsi.gr`. `data/mail.log` (`0600`) and `audit_logs` record only minimized JSONL metadata (zero body/choice/subject free-text).
- **Permissions:** `data/` `2770 www-data:www-data`, DB/WAL/SHM `0660`, `data/mail.log` `0600`, `config/config.local.php` `0640 root:www-data`.
- **Subpath Portability:** Always use `url('/path')` / `full_url('/path')` — never hardcode `/convota/` or hostnames in views/JS/emails.

---

## 5. Subsystems Registry
N/A — Tier 2 (single unified PHP web application).

---

## 6. Development Rules & Security Boundaries
- **No plaintext secrets or local machine paths in Git:** Keep `.secrets.env` outside web root; avoid machine-specific paths in public docs/configs/code.
- **UI/UX Rules:** Bilingual EL (default) / EN across all 28 views + `QuorumService::status_message`, 24-hour time (`HH:mm:ss`), single-row admin navbar at `1280px`, `.table--stack` responsive tables, 44px touch targets on mobile/tablet, `:focus-visible` outlines.
- **Session Security:** `AuthService::startSession()` checks `SecurityHeaders::isHttps()` for `secure; HttpOnly; SameSite=Strict`.
- **Zero-pollution:** Never leave `test_*.sqlite`, `test_*.log`, cookie files, or test PHP sessions.
- **Approval required:** Deleting production data, wiping `convota.sqlite`, schema drops, sending real external emails outside `convota@email.vlsi.gr`, or symlinking `config/convota.crontab` into `/etc/cron.d/`.

---

## 7. Current State, Active Priorities & Known Risks
- **Security Audit Status (5th Codex recheck `a4426c3`, 2026-12-20):** **0 `OPEN` code findings.** All 12/12 OWASP Top 10:2025 IDs + follow-ups (`A06.1`, `A10.1` CLI w/ & w/o `--db`, `A09.1` watchdog v3 `pending_alerts` across `rename` & `copytruncate`, `A07.1` Unicode `mb_strlen`, `A01/A02` full `isSameOrigin()`, `A02.2` single headers) are **`FIXED`**.
- **Operational `UNVERIFIED` (production deployment only):**
  1. `/etc/cron.d/convota` & `/etc/logrotate.d/convota` not yet installed (template at `config/convota.crontab`); real `iMsg` receipt test pending activation.
  2. `HIGH-2` SOP documented (`ODIGOS_DIACHEIRISTON_EL.md`+`.pdf`, `ADMINISTRATOR_GUIDE.md`); rotate org keys & send links only to active members before each real GA.
  3. `HIGH-4` live admin password rotated (28 chars, read-only `password_reset_completed` event verified by auditor).
  4. Optional enhancement (not `OPEN`): watchdog alert batching ≤10 IDs per message (currently summarizes first 10 IDs + `+N more` and clears queue).
  5. Blank external proxy name falls back to email in `ProxyAuthorization.php:159-161` (0 email leak when name is provided).
  6. Nginx `error.log` check (2026-12-20): clean since `11:25:57` (only benign FastCGI temp-buffer `[warn]` when streaming 1.2 MB `ODIGOS_MELON_EL.pdf`; two old `11:24/11:25` memory-exhaustion fatals predated the recursive `logout()` fix).

---

## 8. NEXT SESSION HANDOFF
- **Completed in last session:** 2026-12-20 (`v1.8.1`) — Full hardening, bilingual EL/EN UI (28 views + `QuorumService`), path scrubbing, AGPL-3.0-or-later license sync, arbitrary subpath auto-detection (`SCRIPT_NAME`), wide 2-column login (zero scroll desktop/laptop/Pixel 5), single-source `src/Views/partials/about_modal.php` (*«Υλοποίηση»*), single-row 1280px admin navbar, logged-in `/auth/change-password`, `HIGH-2` SOP, `HIGH-4` live admin password rotation, live `mail.log` truncation (`0 bytes`), explicit `app.debug=false`, CLI `resend_proxy_alert.php` (`database.path`), watchdog v3 (`0600` persistent `pending_alerts` queue), Unicode `mb_strlen`, `SecurityHeaders::isSameOrigin()`, and Nginx error log check. **Ready for community release.**
- **Verified status:**
  - `run_all_tests.php`: **10/10 suites, 258/258 PASS, 0 FAIL** (Phase 10: **41/41**); **75/75 PHP lint OK**, `bash -n` & `sh -n` OK.
  - 5th independent Codex recheck (`a4426c3`): **0 `OPEN` code findings**.
  - `tools/ui_check.py --ux` on `/login`, `/login?tab=hash`, `/auth/forgot-password`: **PASS (6/6 profiles, `js_errors=[]`, `overflow=[]`)**; About modal & wide login visually verified.
  - Live `https://arch.ece.uowm.gr/convota/`: all 7 security headers emitted strictly once, `HTTP 200`.
  - Nginx `error.log` / `php8.4-fpm.log`: zero active errors (last fatal was `11:25:57` before `logout()` recursion fix).
- **Git & uncommitted changes:** Branch `main`, synced with `origin/main` (at `a4426c3` prior to this handoff commit).
- **Pending user decisions:**
  1. When deploying to production, symlink `config/convota.crontab` → `/etc/cron.d/convota` and install the `logrotate` block (recommended).
  2. Optional: batch watchdog notifications at ≤10 IDs per iMsg instead of `+N more` summary.
  3. Optional: tune Nginx `fastcgi_buffers` (or `X-Accel-Redirect`) to silence benign PDF buffer `[warn]`.
- **Exact resumption point:** Wait for community/user feedback after publication; production activation starts at `config/convota.crontab`.
- **Immediate next steps:**
  1. Publish community release (user-initiated).
  2. After any user-reported issue, `git pull origin main`, reproduce, fix, run `tests/run_all_tests.php` + `ui_check.py --ux`.
  3. If activating cron on `agent02`, run one controlled end-to-end `iMsg` receipt check.
- **Blockers & do-not-change guardrails:** Keep `anonymous_ballots` free of voter/org foreign keys; keep `MailerService` catch-all guard (`convota@email.vlsi.gr`); never commit `config/config.local.php`, `data/convota.sqlite`, or `data/mail.log`.
