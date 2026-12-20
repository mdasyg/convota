# AGENTS.md — Convota Developer & AI Agent Guidelines

> Last sync: 2026-12-20 11:15 (Antigravity / Gemini Helium) · Tier 2 · Bootstrap: /projects/LLM.Minas.ToolsMethods/Bootstrap.md

---

## 1. Project Identity & Environment
- **Name / Purpose:** **Convota** — General Assembly Presence, Proxy Authorization (`Παροχή Εξουσιοδότησης`), Dynamic Quorum & Cryptographic Voting System (`v1.8.0`).
- **Tier:** 2 (single PHP web application + SQLite WAL).
- **Branch / Remote:** `main` · `https://github.com/mdasyg/convota`.
- **Stack:** PHP `8.4.28` (no Node/npm), SQLite (WAL mode, `data/convota.sqlite`), vanilla JS, responsive CSS (`UI.Layout.Quality.md` B1–B20).
- **Hosting Mode:** `local-live` on `10.100.8.102` (`agent02`), symlink `/var/www/convota -> /projects/convota/public`, prefix mapped in `/etc/nginx/conf.d/prefix_map.conf`.
  - Local URL: `http://10.100.8.102/convota/`
  - Public URL: `https://arch.ece.uowm.gr/convota/` (HTTPS front proxy, `convota.conf`)
- **Secrets (names only — values live in `/projects/LLM.Minas.ToolsMethods/.secrets.env`, mode 600):**
  - `CONVOTA_APP_KEY` (also synced to git-ignored `config/config.local.php`, mode `640 root:www-data` for PHP-FPM HMAC verification)
  - `CONVOTA_ADMIN_USER`, `CONVOTA_ADMIN_PASSWORD`
  - `CONVOTA_MEMBER_USER`, `CONVOTA_MEMBER_PASSWORD`
  - `TEST_INSTRUCTOR_USER`, `TEST_INSTRUCTOR_PASSWORD`, `TEST_STUDENT_USER`, `TEST_STUDENT_PASSWORD`
- **VM Invariant:** `agent02` has 4 CPU cores / 6.0 GiB RAM → strictly sequential execution (one heavy command/check at a time).

---

## 2. MANDATORY OPERATIONAL WORKFLOWS & PIPELINES
- **Git Cycle:** `git pull origin main` → edits → tests + Playwright/UX checks → `git add <specific files>` → Conventional Commit (`feat/fix/docs/chore(scope): summary`) → `git push origin main` → report commit hash. Keep `README.md` and `README-GR.md` in sync in the same commit.
- **Test Matrix:**
  - *Syntax & Backend:* `php -l` on modified PHP files + `MAIL_DRIVER=log php tests/run_all_tests.php` (9 phases, 211/211 PASS, zero leftover `test_*.sqlite` / `test_*.log`).
  - *Web / Playwright & UX:* NO local browsers allowed. Use remote Playwright (`http://10.100.9.111:3000/execute`) via `/projects/LLM.Minas.ToolsMethods/tools/ui_check.py --ux` inside `(ulimit -v 2097152 && timeout -k 10 15m ...)`. `overflow_elements == []`, `page_js_errors == []`, audit `fail=0` across all 6 profiles (desktop 1920×1080, laptop 1024×768, Pixel 5, 320×640, landscape, tablet). Inspect clean screenshots and follow `UI.Layout.Quality.md` §4 + `UX.Testing.md` U1–U14. Always destroy temporary sessions/cookie files in `finally`.
  - *Proxy / Custom UA:* Send custom `User-Agent` to `arch.ece.uowm.gr` (bot trap gzip bomb).
- **Completion:** Append one-line entry to `/root/AI_agent-cli.log`, structured entry to `/root/AI_agent-cli_memories.md` and `/projects/convota/CHANGELOG_AI_memories.md`, then dispatch one Greek iMsg via `/root/imsg-notify.sh '[convota | /projects/convota] <τίτλος>' '<2-3 προτάσεις>'` and verify exit code `0`.
- **Remote builds:** N/A (PHP/SQLite interpreted web app).
- **Release & deploy:** `local-live` (changes take effect immediately; DB migrations run automatically via `Migrations::run()` on request).
- **Helper agents:** Only on explicit user command (`HelperAgents.Codex.Antigravity.md`).

---

## 3. Local Build, Run & Test Commands
```bash
# Pull latest
git -C /projects/convota pull origin main

# Syntax check all PHP files
for f in $(find /projects/convota/src /projects/convota/config /projects/convota/tests -name '*.php' | sort); do php -l "$f" || exit 1; done

# Full test suite (Phases 1–9) with toolkit secrets loaded
set -a && . /projects/LLM.Minas.ToolsMethods/.secrets.env && set +a
MAIL_DRIVER=log php /projects/convota/tests/run_all_tests.php

# Fresh database reset (CLI only — wipes ALL data, keeps ONLY admin)
php /projects/convota/scripts/init_db.php --confirm --admin-email="admin@org.gr" --admin-password="<PASS>"

# Remote Playwright + layout audit on public login page
cd /tmp && (ulimit -v 2097152 && timeout -k 10 15m python3 /projects/LLM.Minas.ToolsMethods/tools/ui_check.py \
  https://arch.ece.uowm.gr/convota/login --name convota-login --ux)

# Handoff verification
bash /projects/LLM.Minas.ToolsMethods/tools/handoff_check.sh /projects/convota
```

---

## 4. Architecture & Shared Contracts
- **Entry & Router:** `public/index.php` → `src/App.php` (auto-detects subpath `/convota` and `X-Forwarded-*` headers; enforces CSRF, SecurityHeaders CSP nonce, auto-runs `Migrations::run()` & `Seeder::seed()`).
- **Database (`data/convota.sqlite`, WAL mode):**
  - Core tables (`001_initial_schema`): `organizations`, `users`, `meetings`, `meeting_presence`, `proposals`, `proposal_supervisors`, `proposal_options`, `vote_participation`, `open_ballots`, `anonymous_ballots` (zero FK to voter/org), `audit_logs` (SHA-256 hash chain), `rate_limits`.
  - Proxy migration (`002_proxy_authorizations`): `proxy_authorizations` + `vote_participation.via_proxy` & `proxy_authorization_id`.
  - Auth token migration (`003_remember_and_api_tokens`): `remember_tokens` (30d split-token `CONVOTA_REMEMBER`, rotated on reuse, deleted on `/logout`) & `api_tokens` (Bearer `cvt_...` for M2M/mobile API).
- **M2M / Mobile API (`documentation/API_M2M.md`, `src/Controllers/ApiController.php`):** `POST /api/login`, `POST /api/logout`, `GET /api/me`, `GET /api/meetings`, `GET /api/proposals`, `POST /api/presence`, `GET /api/quorum`, `GET /api/voting-status`, `POST /api/vote` (idempotent, proxy-aware), `GET /api/results`. Bearer / `X-Organization-Key` / `/api/login` exempt from form CSRF.
- **Public Documentation (`/docs/<file>`):** Serve allowlisted `pdf|md|png|svg` from `documentation/` (`ODIGOS_MELON_EL.pdf/.md`, `ODIGOS_DIACHEIRISTON_EL.pdf/.md`, `API_M2M.md`).
- **CLI Reset Tool:** `scripts/init_db.php` (CLI-only, `--confirm`, wipes everything, keeps only admin, sets `www-data:www-data`).
- **Proxy Invariants (`src/Models/ProxyAuthorization.php`, `VotingService.php`, `QuorumService.php`):**
  - Single-hop only; circular pairs (`A <-> B`) and duplicate overlapping active proxies rejected.
  - Effective weight = own weight + all active eligible incoming proxies. Secret ballots store 1 combined `anonymous_ballots` row; open ballots store per-org rows summing to total weight.
  - Original grantor cannot vote directly while an outgoing proxy is active (must revoke first).
  - External email proxies authenticate via `/proxy-login?token=...` (rate-limited, scoped strictly to `$_SESSION['convota_proxy_auth']`).
  - Voting via proxy immediately sends Greek email (`sendProxyVoteCastAlert`) to grantor explicitly stating **that** and **what option** was cast.
- **Test Mailbox Guard:** `MailerService` routes all non-admin outbound mail strictly to `convota@email.vlsi.gr` (preserving `adminconvota@email.vlsi.gr`). Tokens/hashes/keys are auto-redacted in `data/mail.log`.
- **Subpath Portability:** Always use `url('/path')` and `full_url('/path')` — never hardcode `/convota/` or hostnames in views/JS/emails.

---

## 5. Subsystems Registry
N/A — Tier 2 (single unified PHP web application).

---

## 6. Development Rules & Security Boundaries
- **No plaintext secrets in Git:** Never commit passwords, tokens, or `APP_KEY`. All tests read env vars or generate ephemeral test values.
- **UI/UX Rules:** Primary user-facing screens use plain, jargon-free Greek (`<html lang="el">`), 24-hour time (`HH:mm:ss`, `'el-GR', {hour12:false}`), responsive `.table--stack` tables, 44px touch targets on mobile/tablet, `:focus-visible` outlines, and `public/assets/js/dev/ui_audit.js` loaded only with `?uiaudit=`.
- **Session Security:** `AuthService::startSession()` checks `SecurityHeaders::isHttps()` so `CONVOTA_SESSID` sets `secure; HttpOnly; SameSite=Strict` behind `arch.ece.uowm.gr`.
- **Zero-pollution:** Never leave `test_*.sqlite`, `test_*.log`, cookie files, or test PHP sessions.
- **Approval required:** Deleting production data, wiping `convota.sqlite`, schema drops, or sending real external emails outside `convota@email.vlsi.gr`.

---

## 7. Current State, Active Priorities & Known Risks
- **Working:** Full meeting/presence/quorum lifecycle, secret & open voting with SHA-256 receipts, CSV import/export with HMAC verification, tamper-evident audit trail, **Proxy Authorizations (`/proxies`)**, **Remember Me (`CONVOTA_REMEMBER`)**, **M2M/Mobile REST API (`/api/*` + `/docs/API_M2M.md`)**, **CLI DB reset (`scripts/init_db.php`)**, **100% Greek plain-language UI** across all screens (`.table--stack` at `900px`), **public Greek PDF/MD user guides** with embedded real screenshots (`/docs/ODIGOS_MELON_EL.pdf`, `/docs/ODIGOS_DIACHEIRISTON_EL.pdf`), live HTTPS at `https://arch.ece.uowm.gr/convota/`.
- **Known minor items:**
  1. Local `agent02` backend security headers are deduplicated (`prefix_map.conf` + `sites-available/default`); frontend proxy `arch.ece.uowm.gr` still emits its own `X-Frame-Options: SAMEORIGIN` / `X-XSS-Protection: 1; mode=block` (requires SSH on frontend proxy).
  2. Accepted `ui_audit` warns: navbar `Έξοδος` `BUTTON_WRAP` heuristic (`77 px`), `ROW_GAP` on `/organizations` header checkbox group, `TARGET_44` on native `13×13` checkbox input inside full-height `<label>`.
  3. Consider rotating the live admin password before production deployment (tracked in `.secrets.env`).

---

## 8. NEXT SESSION HANDOFF
- **Completed in last session:** 2026-12-20 (`v1.8.0`) — Translated all remaining secondary admin & auth screens to plain Greek (`.table--stack` at `900px`), deduplicated local `agent02` backend security headers (`prefix_map.conf` + `sites-available/default`), added Remember Me split-token cookie (`CONVOTA_REMEMBER`, deleted on logout) & Bearer M2M API tokens (`003_remember_and_api_tokens`), expanded `ApiController` + `documentation/API_M2M.md`, added CLI reset tool `scripts/init_db.php`, created dummy open vote `#2`, updated About modal credits & `LICENSE` (PolyForm NC 1.0.0 + attribution + GFOSS/ΕΕΛΛΑΚ + CC BY-NC-SA 4.0 docs), generated Greek user guides with embedded real screenshots via `md2pdf` (`ODIGOS_MELON_EL.md/.pdf`, `ODIGOS_DIACHEIRISTON_EL.md/.pdf`) served publicly at `/docs/*` with footer links, added `tests/test_phase9_features.php`.
- **Verified status:**
  - All 9 PHP test suites pass (211/211 assertions, incl. `test_phase9_features.php` 16/16).
  - Live `https://arch.ece.uowm.gr/convota/docs/{ODIGOS_MELON_EL.pdf,ODIGOS_DIACHEIRISTON_EL.pdf,ODIGOS_MELON_EL.md,ODIGOS_DIACHEIRISTON_EL.md,API_M2M.md}` return `HTTP 200`.
  - Live M2M API smoke test: `POST /api/login` → `GET /api/me` → `GET /api/proposals?status=open` (1 open) → `POST /api/logout` → `GET /api/me` (`401`).
  - `tools/ui_check.py --ux`: `/organizations` + `/csv` 12/12 PASS (`fail=0`, zero overflow on tablet/mobile/320px); previous 24/24 PASS on `/login`, `/dashboard`, `/proxies`, `/meetings/presence?id=1`.
  - PDF visual check via `pdftoppm` + `pdfimages -list`: `ODIGOS_MELON_EL.pdf` (8 pp, 5/5 screenshots), `ODIGOS_DIACHEIRISTON_EL.pdf` (6/6 screenshots).
  - Local `agent02` backend emits single authoritative `X-Frame-Options: DENY` / `X-XSS-Protection: 0` (frontend proxy `arch.ece.uowm.gr` still adds its own `SAMEORIGIN` / `1; mode=block`).
- **Git & uncommitted changes:** Branch `main`; pending commit & push of v1.8.0 (hash reported in final reply).
- **Pending user decisions:** (1) Clean up frontend proxy `arch.ece.uowm.gr` duplicate `X-Frame-Options: SAMEORIGIN` header (requires SSH on frontend host). (2) Confirm whether PolyForm NC 1.0.0 + Attribution + CC BY-NC-SA 4.0 docs suffices for ΕΛΛΑΚ or if dual-licensing (e.g. AGPL-3.0 for non-profits) is desired.
- **Exact resumption point:** `/projects/convota/documentation/ODIGOS_MELON_EL.md` & `/projects/convota/src/Controllers/ApiController.php`.
- **Immediate next steps:**
  1. Test a live end-to-end proxy flow manually in the browser with `convota@email.vlsi.gr` if desired.
  2. Translate remaining admin views (`organizations/*`, `proposals/create|monitor`, `csv/*`, `audit/*`) to Greek if approved.
  3. Re-run `tests/run_all_tests.php` and `ui_check.py --ux` on any changed views.
- **Blockers & do-not-change guardrails:** Keep `anonymous_ballots` free of any voter/org foreign key; keep `MailerService` catch-all guard (`convota@email.vlsi.gr`); never commit `config/config.local.php`, `data/convota.sqlite`, or `data/mail.log`.
