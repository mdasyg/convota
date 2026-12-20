# AGENTS.md — Convota Developer & AI Agent Guidelines

> Last sync: 2026-12-20 10:22 (Antigravity / Gemini Helium) · Tier 2 · Bootstrap: /projects/LLM.Minas.ToolsMethods/Bootstrap.md

---

## 1. Project Identity & Environment
- **Name / Purpose:** **Convota** — General Assembly Presence, Proxy Authorization (`Παροχή Εξουσιοδότησης`), Dynamic Quorum & Cryptographic Voting System (`v1.7.0`).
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
  - *Syntax & Backend:* `php -l` on modified PHP files + `MAIL_DRIVER=log php tests/run_all_tests.php` (8 phases, must pass 100%, zero leftover `test_*.sqlite` / `test_*.log`).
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

# Full test suite (Phases 1–8) with toolkit secrets loaded
set -a && . /projects/LLM.Minas.ToolsMethods/.secrets.env && set +a
MAIL_DRIVER=log php /projects/convota/tests/run_all_tests.php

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
  - Proxy migration (`002_proxy_authorizations`): `proxy_authorizations` (`grantor_organization_id`, `proxy_type` `'member'|'email'`, `proxy_token_hash` SHA-256, `scope_type` `'meeting'|'date_range'`, `status`, `authorization_source` `'member_self'|'president'|'admin_secretary'`, `reference_note`) + `vote_participation.via_proxy` & `proxy_authorization_id`.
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
- **Working:** Full meeting/presence/quorum lifecycle, secret & open dual-mode voting with SHA-256 receipts, CSV import/export with HMAC verification, tamper-evident audit trail, **Proxy Authorizations (`/proxies`, v1.7.0)**, friendly non-IT Greek UI on all main user-facing screens, live HTTPS at `https://arch.ece.uowm.gr/convota/`.
- **Known minor items / follow-ups:**
  1. Secondary admin views (`organizations/index.php`, `organizations/create.php`, `organizations/edit.php`, `proposals/create.php`, `proposals/monitor.php`, `csv/import.php`, `audit/index.php`) still contain English copy — convert to matching plain Greek if requested.
  2. Upstream proxy emits duplicate `X-Frame-Options: SAMEORIGIN` / `X-XSS-Protection: 1; mode=block` alongside PHP's `DENY` / `0`.
  3. Minor `ui_audit` warnings accepted: `BUTTON_WRAP` on navbar `Έξοδος` (`77 px` heuristic false positive in screenshot check), `TARGET_44` on inline footer `Convota` text link (32px).
  4. Consider rotating the live admin password from the original seeded default (tracked in `.secrets.env`).

---

## 8. NEXT SESSION HANDOFF
- **Completed in last session:** 2026-12-20 — Implemented full «Παροχή Εξουσιοδότησης» (member + external email proxy, meeting + date-range scope, combined vote weight, president/admin-secretary assignment, revocation, grantor email with chosen option, quorum proxy support), refined core UI/UX for non-IT Greek users (`ui_check.py --ux` PASS 24/24 profiles), migrated `CONVOTA_APP_KEY` to `.secrets.env` + git-ignored `config/config.local.php`, scrubbed plaintext secrets from Git/docs/tests, fixed `AuthService` HTTPS cookie flag & `MeetingController` reminder bugs, added `tests/test_phase8_proxies.php`, created `CLAUDE.md`/`GEMINI.md`/`CHANGELOG_AI_memories.md`.
- **Verified status:**
  - `https://arch.ece.uowm.gr/convota/` → `302 -> /convota/login -> 200`, `CONVOTA_SESSID` includes `secure; HttpOnly; SameSite=Strict`.
  - Live `data/convota.sqlite` migrated cleanly to `002_proxy_authorizations`.
  - All 8 PHP test suites pass (Phase 1: 31, Phase 2: 39, Phase 3: 27, Phase 4: 27, Phase 5: 12, Phase 6: 16, Phase 7: 23, Phase 8: 20 = 195/195 PASS).
  - `tools/ui_check.py --ux`: `/login` (6/6 PASS, `fail=0`), `/dashboard`, `/proxies`, `/meetings/presence?id=1` (18/18 PASS, `fail=0`), clean screenshots visually inspected.
  - Zero test pollution left.
- **Git & uncommitted changes:** Branch `main`; pending commit & push of v1.7.0 changes (reported in final message with commit hash).
- **Pending user decisions:** (1) Should secondary admin screens (`organizations/*`, `proposals/create|monitor`, `csv/*`, `audit/*`) also be translated to plain Greek (recommended: yes)? (2) Should the upstream proxy duplicate headers (`X-Frame-Options: SAMEORIGIN`) be cleaned up on `arch.ece.uowm.gr`?
- **Exact resumption point:** `/projects/convota/src/Views/proxies/index.php` and `/projects/convota/src/Views/organizations/index.php` (if translating secondary admin screens).
- **Immediate next steps:**
  1. Test a live end-to-end proxy flow manually in the browser with `convota@email.vlsi.gr` if desired.
  2. Translate remaining admin views (`organizations/*`, `proposals/create|monitor`, `csv/*`, `audit/*`) to Greek if approved.
  3. Re-run `tests/run_all_tests.php` and `ui_check.py --ux` on any changed views.
- **Blockers & do-not-change guardrails:** Keep `anonymous_ballots` free of any voter/org foreign key; keep `MailerService` catch-all guard (`convota@email.vlsi.gr`); never commit `config/config.local.php`, `data/convota.sqlite`, or `data/mail.log`.
