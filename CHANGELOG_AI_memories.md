# Convota — AI Agent Memory & Session History

Structured history of sessions, decisions, fixes, and verification results for `/projects/convota/`.

---

## 2026-12-20 11:15 — convota v1.8.0: Remaining Greek views, Remember Me, M2M API, CLI init tool, MD/PDF guides & license — Antigravity (Gemini Helium)
- **Key Changes:**
  - Translated remaining admin & auth views (`organizations/*`, `proposals/create|monitor`, `csv/*`, `audit/index`, `meetings/create`, `auth/forgot_password|reset_password`, `error`) to plain Greek; raised `.table--stack` breakpoint to `900px` and fixed footer/table link `TARGET_24` heights.
  - Deduplicated local `agent02` backend security headers for Convota (`prefix_map.conf` + `sites-available/default`) and enabled `/docs/*.md` routing via `X-Forwarded-Prefix: /convota`. Frontend proxy `arch.ece.uowm.gr` still appends its own headers (no SSH).
  - Added Remember Me split-token cookie (`CONVOTA_REMEMBER`, 30 days, SHA-256 hashed in `remember_tokens`, rotated on reuse, deleted on `/logout`) and Bearer M2M API tokens (`api_tokens`, migration `003_remember_and_api_tokens`).
  - Expanded `ApiController.php` (`POST /api/login`, `POST /api/logout`, `GET /api/me`, `GET /api/meetings`, `GET /api/proposals`, `POST /api/presence`, `GET /api/results`, Bearer support on `/api/vote`) + `documentation/API_M2M.md`.
  - Added CLI-only `scripts/init_db.php` (`--confirm`, wipes all data, keeps only admin, sets `www-data:www-data`).
  - Created dummy open secret vote `#2` (`[ΔΟΚΙΜΗ] Έγκριση ημερήσιας διάταξης 1ης Γενικής Συνέλευσης 2026`).
  - Updated About modal credit text + `convota_hero_banner.svg` + `LICENSE` (PolyForm NC 1.0.0 + Mandatory Attribution + explicit ΕΛΛΑΚ/non-profit/academic + CC BY-NC-SA 4.0 docs).
  - Captured 10 real Greek screenshots (`documentation/images/guide_*.png`), authored `ODIGOS_MELON_EL.md` & `ODIGOS_DIACHEIRISTON_EL.md`, generated selectable-text PDFs with embedded images via `md2pdf` (`ODIGOS_MELON_EL.pdf` 684 KB / 5 imgs, `ODIGOS_DIACHEIRISTON_EL.pdf` 897 KB / 6 imgs), served publicly at `/docs/*` with footer links.
  - Added `tests/test_phase9_features.php` (16/16 PASS).
- **Verification:** `php -l` OK; 9/9 test suites PASS (211/211); live `/docs/*` HTTP 200; live M2M API login/me/proposals/logout/401 verified; `ui_check.py --ux` PASS 12/12 on `/organizations` & `/csv` (`fail=0`); PDF pages visually checked with `pdftoppm`.

## 2026-12-20 10:22 — convota v1.7.0: Παροχή Εξουσιοδότησης, non-IT Greek UX refinement, secrets migration & handoff — Antigravity (Gemini Helium)
- **Request:** Add «Παροχή Εξουσιοδότησης» (member or external email proxy, settable by member/president/admin-secretary, meeting or date-range scope, combined vote weight, management/revocation menu, email alert to grantor stating THAT and WHAT was voted), refine UX using `Skills/ux-refinement` for non-IT users, migrate passwords/`APP_KEY` to `.secrets.env`, run UX check & handoff, verify `https://arch.ece.uowm.gr/convota`.
- **Key Changes:**
  - Verified `https://arch.ece.uowm.gr/convota/` returns `302 -> /convota/login -> 200` (fixed upstream by owner).
  - Migration `002_proxy_authorizations`: added `proxy_authorizations` table (with indexes & SHA-256 `proxy_token_hash`) and nullable `via_proxy`, `proxy_authorization_id` columns on `vote_participation`. Live DB migrated automatically.
  - Added `src/Models/ProxyAuthorization.php`, `src/Controllers/ProxyController.php`, `src/Views/proxies/index.php`, `/proxies`, `/proxies/create`, `/proxies/revoke`, `/proxy-login` (rate-limited CSPRNG token scoped strictly to `$_SESSION['convota_proxy_auth']`).
  - Integrated proxy weight aggregation in `VotingService.php` (single combined anonymous ballot for secret votes, per-org rows for open votes, outgoing-proxy direct-vote guard, mandatory `sendProxyVoteCastAlert` with chosen option text to original grantor).
  - Updated `QuorumService.php` to count proxy-represented voting organizations (no double counting) and show effective weight/proxy status in attendance roster.
  - Added Greek `MailerService` methods: `sendProxyCreatedAlert`, `sendProxyRevokedAlert`, `sendProxyVoteCastAlert` (tokens redacted in `mail.log`).
  - UX refinement (`Skills/ux-refinement`, `UI.Layout.Quality.md` B1–B20, `UX.Testing.md` U1–U14): plain Greek `<html lang="el">`, 3-step onboarding guide on Dashboard, password show/hide toggle, big choice cards, double-submit prevention, skip link, `:focus-visible`, 44px touch targets, `.table--stack` mobile card-tables, embedded `public/assets/js/dev/ui_audit.js` (`?uiaudit=`).
  - Secrets migration: generated `CONVOTA_APP_KEY` in `/projects/LLM.Minas.ToolsMethods/.secrets.env` (600) and synced git-ignored `config/config.local.php` (640 `root:www-data`); scrubbed all hardcoded fallback keys & plaintext default passwords from `config/config.php`, `CsvController.php`, `Seeder.php`, `DashboardController.php`, `tests/`, `AGENTS.md`, `README.md`, `README-GR.md`, `ADMINISTRATOR_GUIDE.md`.
  - Pre-existing bugs fixed: `AuthService::startSession()` now uses `SecurityHeaders::isHttps()` (`secure` cookie verified behind proxy); `MeetingController::sendPresenceReminders()` fixed `hash_auth_enabled` & `user()['id']`.
- **Verification:**
  - `php -l` clean on all PHP files; all 8 test suites pass (Phase 1: 31, Phase 2: 39, Phase 3: 27, Phase 4: 27, Phase 5: 12, Phase 6: 16, Phase 7: 23, Phase 8: 20).
  - `tools/ui_check.py --ux`: 24/24 PASS (`fail=0`) across desktop 1920, laptop 1024, Pixel 5, 320px, landscape, tablet for `/login`, `/dashboard`, `/proxies`, `/meetings/presence?id=1`; screenshots visually inspected. Zero test pollution left.
  - `handoff_check.sh /projects/convota` run after AGENTS.md rebuild.
- **Not done / pending user decisions:** Remaining secondary admin views (`organizations/index.php`, `organizations/create.php`, `organizations/edit.php`, `proposals/create.php`, `proposals/monitor.php`, `csv/import.php`, `audit/index.php`) still use English copy and can be converted to the same friendly Greek style in a follow-up if desired. Notice duplicate security headers (`X-Frame-Options: DENY` + `SAMEORIGIN`) emitted by upstream proxy vs PHP.

## 2026-12-20 15:20 — convota v1.8.1: OWASP 2025 Security Audit Remediation — Antigravity (Gemini Helium)
- **Commit:** `918bd0c` (`main`, pushed to `origin`)
- **Summary:** Addressed findings in `auditing/Security_Audit_Convota.md` (baseline `48d2bea` preserved intact, full Remediation Response & Verification Log appended for re-audit).
- **Key Changes:** A02.1 least-privilege `data/` permissions (`2770`/`0660`/`0600`, `config.local.php` `0640`); A09.1 minimized JSONL `mail.log` & `audit_logs` + `enableCapture()`/`redactSecrets()`; A03.1 `VERSION` (`1.8.1`) read by `config/config.php`; A07.1 password-reset revocation of `remember_tokens` & `api_tokens`; A06.1 Greek proxy secrecy notices in `ballot.php` & `proxies/index.php`; Phase 10 isolated controller/edge-case test suite (28/28 PASS).
- **Verification:** 10/10 suites, 245/245 PASS, 0 FAIL; live HTTP 200 & `ui_check.py --ux` 6/6 PASS (`fail=0`, `warn=0`).

## 2026-12-20 15:27 — convota v1.8.1: A02.2 frontend HSTS diagnosis, full test log isolation & init_db log truncation — Antigravity (Gemini Helium)
- **A02.2 (read-only SSH to `arch.ece.uowm.gr` via `webdevel`):** Root cause of duplicate HSTS is `/home/webdevel/staging/config/nginx/arch.ece.uowm.gr:227` (server-level HSTS) + backend `SecurityHeaders.php:48`; fix is adding `proxy_hide_header Strict-Transport-Security;` inside `/usr/local/etc/nginx/locations/convota.conf` (`location ^~ /convota/`) and reloading nginx.
- **Test isolation:** Isolated all legacy suites (`test_phase1`, `test_phase2`, `test_phase3`, `test_phase5`, `test_security_fixes`, `test_nginx_routing`) to temp mail logs. Verified **10/10 suites, 246/246 PASS**, live `data/mail.log` unchanged (`ZERO_POLLUTION_OK`).
- **`scripts/init_db.php`:** Added safe log truncation (`data/mail.log` + `data/*.log` on default reset, or `--mail-log=PATH`) to 0 bytes with mode `0600` (`www-data:www-data`). Covered in Phase 10 (`29/29 PASS`).

## 2026-12-20 15:48 — convota: nginx HSTS hide header & inclusive wording in README/docs/UI — Antigravity (Gemini Helium)
- Added `proxy_hide_header Strict-Transport-Security;` to `config/convota.conf` and `convota.conf` (identical) ready to copy to frontend `/usr/local/etc/nginx/locations/convota.conf`.
- Replaced defensive "χωρίς γνώσεις πληροφορικής" / "χωρίς τεχνικές γνώσεις" / "μη πληροφορικούς" / "non-IT" phrasing with inclusive "για όλους" / "for Everyone" in `README.md`, `README-GR.md`, `documentation/ODIGOS_MELON_EL.md`, and `src/Views/layouts/auth_layout.php`.
- Rebuilt `documentation/ODIGOS_MELON_EL.pdf` via `md2pdf` (5/5 PNGs embedded, selectable Greek text verified) and confirmed live HTTP 200.

## 2026-12-20 16:48 — convota: Branding (favicon/logo), side-by-side PDF guide headers, duplicate convota.conf removal & toolkit v1.158 — Antigravity (Gemini Helium)
- **Commit (convota):** `47d145b` (`main`, pushed to `origin`) · **Commit (toolkit):** `db0bad9` (`VERSION 1.158`, pushed to `origin`).
- **Headers:** Confirmed live `https://arch.ece.uowm.gr/convota/{,login,api/me,docs/API_M2M.md,docs/ODIGOS_MELON_EL.pdf}` emit all 7 security headers (`CSP`, `Permissions-Policy`, `Referrer-Policy`, `Strict-Transport-Security`, `X-Content-Type-Options`, `X-Frame-Options`, `X-XSS-Protection`) **strictly once**.
- **Config cleanup:** Deleted duplicate root `/projects/convota/convota.conf` (kept `config/convota.conf`) and updated references in `README.md`, `README-GR.md`, `documentation/ADMINISTRATOR_GUIDE.md`, `AGENTS.md`.
- **Favicon & Logos:** Created crisp vector `favicon.svg` + `favicon.png` (32px) + multi-size `favicon.ico` (16/32/48) + `convota-logo.svg` + `apple-touch-icon.png` (180px) + `icon-192.png` + `convota-logo-512.png` + `documentation/images/convota_logo_guide.png`; wired into `layout.php`, `auth_layout.php`, `projector_layout.php` (`?v=2`), navbar (34px), login card (72px), and About modals (48px).
- **Guides:** Added side-by-side HTML header table (logo left, title/version `1.8.1`/author/ROBIS/license right, selectable Greek text) to all 5 guides in `documentation/` and rebuilt `ODIGOS_MELON_EL.pdf` (1.18 MB, 8 pages, 6 images) and `ODIGOS_DIACHEIRISTON_EL.pdf` (1.00 MB, 8 pages, 7 images) via `md2pdf` v2.1.0; page 1 & page 2 visually inspected.
- **Toolkit:** Added mandatory final completion timestamp line rule (`Ημερομηνία & Ώρα Ολοκλήρωσης Ενεργειών: YYYY-MM-DD HH:mm:ss`) to `/projects/LLM.Minas.ToolsMethods/Bootstrap.md` (§2 & §3).
- **Verification:** `php -l` OK; `run_all_tests.php` 10/10 PASS (`ZERO_POLLUTION_OK`); `ui_check.py --ux` 6/6 PASS on `/login`; authenticated Playwright check confirmed Dashboard/About modal logos (zero overflow/JS/network errors); temp PHP sessions deleted; `/tmp/convota_test.txt` written with mode `600`.

## 2026-12-20 16:54 — convota: Security Audit Addendum (A02.2 VERIFIED FIXED) — Antigravity (Gemini Helium)
- Updated `auditing/Security_Audit_Convota.md` §7–§8 (baseline preserved): marked A02.2 `VERIFIED FIXED` (all 7 headers emitted once), noted single `config/convota.conf` source, confirmed new static SVG/PNG/PDF assets introduce no new attack surface. Commit: `31529a9`.

## 2026-12-20 17:10 — convota: Codex Recheck Fixes (A06.1 wording, A10.1 tests & PHP-FPM, AGENTS.md) — Antigravity (Gemini Helium)
- Addressed actionable items from independent recheck `e2571ae` (commit `476b346`).
- **A06.1:** Harmonized proxy notification wording to "όλα τα ενεργά μέλη του εξουσιοδοτούντος φορέα" in `src/Views/proxies/index.php`, `src/Views/proposals/ballot.php`, `documentation/ODIGOS_MELON_EL.md` & rebuilt `ODIGOS_MELON_EL.pdf` (6 imgs, 8 pages). Formal policy sign-off on §5 cases 5–6 remains an owner decision.
- **A10.1:** Verified active PHP-FPM 8.4 (`display_errors=Off`, `display_startup_errors=Off`, `log_errors=On`, `expose_php=Off`, `config.local.php` unset); integrated mid-tx SQLite rollback trigger, post-commit mail-fail + idempotency replay, and A06.1 wording assertions into `tests/test_phase10_audit_remediation.php` (**32/32 PASS**, suite **249/249**, `ZERO_POLLUTION_OK`).
- **AGENTS.md & Audit:** Cleaned stale HSTS/count lines and appended remediation response to `auditing/Security_Audit_Convota.md`.

## 2026-12-20 17:17 — convota: A06.1 & A10.1 Closed (Participation-Only Proxy Emails & Ballot-Blind Resend) — Antigravity (Gemini Helium)
- **Commit:** `e7ab119` (`main`, pushed to `origin`).
- **A06.1 (Owner decision):** Removed `$chosenOptionText` completely from `MailerService::sendProxyVoteCastAlert()` and `VotingService::notifyProxyGrantor()`. Proxy notifications now confirm **participation ONLY** (never vote choice, secret or open, internal or external) to all active members of the authorizing organization.
- **A10.1 (Closed):** Added ballot-blind `VotingService::resendProxyParticipationAlert()` reading only `vote_participation`/`proxy_authorizations`/`proposals`/`organizations` (zero access to ballot tables, zero choice leak).
- **Docs & UI:** Updated `proxies/index.php`, `ballot.php`, `vote_confirmation.php`, `README.md`, `README-GR.md`, `AGENTS.md`, `auditing/Security_Audit_Convota.md` (now **12/12 OWASP 2025 IDs FIXED**), and all 5 manuals in `documentation/` (rebuilt both Greek PDFs via `md2pdf` v2.1.0, verified via `pdftotext`).
- **Verification:** `php -l` OK; `run_all_tests.php` **10/10 PASS (250/250, Phase 10: 33/33, `ZERO_POLLUTION_OK`)**; live `/proxies` checked via remote Playwright (0 overflow/JS/network errors, temp PHP sessions cleaned).

## 2026-12-20 18:23 — convota: 2nd Recheck Fixes (proxy_type email parity & CLI resend) — Antigravity (Gemini Helium)
- **Commit:** `8aba1dc` (`main`, pushed to `origin`).
- Fixed `'external_email'` → `'email'` + added `resolveExternalProxyHolder()` & `pu.surname` in `src/Services/VotingService.php` for exact subject/holderLabel parity between initial and resent proxy alerts (internal & external, open & secret).
- Added CLI-only `scripts/resend_proxy_alert.php` (ballot-blind resend after `email_failed`).
- Extended `tests/test_phase10_audit_remediation.php` with open/secret parity & end-to-end CLI tests (**35/35 PASS**, suite **252/252 PASS**, `ZERO_POLLUTION_OK`); updated `AGENTS.md` & `auditing/Security_Audit_Convota.md`.

## 2026-12-20 18:42 — convota: License switched to AGPL-3.0-or-later — Antigravity (Gemini Helium)
- Committed owner's updated `LICENSE` (AGPL-3.0) and `NOTICE` (fixed minor typo on warranty line), updated `README.md`, `README-GR.md`, `AGENTS.md`, `documentation/API_M2M.md`, `documentation/ODIGOS_MELON_EL.md`+`.pdf`, and `documentation/ODIGOS_DIACHEIRISTON_EL.md`+`.pdf`. Commit: `21babfc`.

## 2026-12-20 18:47 — convota: Operational Hardening (HIGH-2 SOP, HIGH-4 Rotation, Watchdog/Crontab, 1280px Navbar) — Antigravity (Gemini Helium)
- **Commit:** `6ef9bcf` (`main`, pushed to `origin`).
- **HIGH-2 SOP:** Added pre-GA key rotation SOP to `ODIGOS_DIACHEIRISTON_EL.md`+`.pdf`, `ADMINISTRATOR_GUIDE.md`, and `AGENTS.md`.
- **HIGH-4:** Rotated live admin password via `/auth/reset-password` UI flow (28-char random, `old_matches=false`, `new_matches=true`, tokens cleared, Playwright login verified). Updated `.secrets.env` and `/tmp/convota_test.txt` (both mode `0600`).
- **Logs & Debug:** Truncated `data/mail.log` to `0 bytes` (`0600 www-data:www-data`, DB SHA-256 untouched); set explicit `'app' => ['debug' => false]` in `config/config.local.php` (`0640`).
- **Watchdog/Cron:** Created `scripts/mail_watchdog.sh` (new-bytes `status:FAILED` scan, truncate-safe, iMsg alert) + `config/convota.crontab` (hourly `:17`, ready to symlink to `/etc/cron.d/convota`, includes `logrotate` block).
- **UI:** Shortened `Διαχειριστής / Γραμματέας` → `Διαχειριστής` & tightened navbar spacing in `app.css`; verified single-row navbar at `1280×800` via remote Playwright (0 overflow/JS/network errors).
- **Tests:** `run_all_tests.php` **10/10 PASS (252/252, `ZERO_POLLUTION_OK`)**; updated `auditing/Security_Audit_Convota.md`.

## 2026-12-20 18:53 — convota: Logged-in Change Password (/auth/change-password) — Antigravity (Gemini Helium)
- **Commit:** `c5a9d60` (`main`, pushed to `origin`).
- Added `AuthService::changePassword()`, `AuthController::changePassword()`, strict personal-user route `/auth/change-password` in `src/App.php`, plain-Greek `src/Views/auth/change_password.php` (3 password show/hide fields, CSRF, `data-prevent-double`), footer link in `layout.php`, and fixed `dashboard/index.php:16` link.
- Updated `README.md`, `README-GR.md`, `AGENTS.md`, `documentation/MEMBER_GUIDE.md`, and rebuilt both Greek PDFs (`ODIGOS_MELON_EL.pdf`, `ODIGOS_DIACHEIRISTON_EL.pdf`).
- Verified: `php -l` OK; `run_all_tests.php` **10/10 PASS (253/253, Phase 10: 36/36, `ZERO_POLLUTION_OK`)**; unauthenticated `302 -> /convota/login`; remote Playwright Desktop `1280×820` & Pixel 5 visually inspected (0 overflow/JS/network errors).

## 2026-12-20 19:05 — convota: Local Path Scrubbing & Full Bilingual UI (EL/EN) — Antigravity (Gemini Helium)
- **Commit:** `2a2c01b` (`main`, pushed to `origin`).
- **Path hygiene:** Removed all `/projects/`, `LLM.Minas`, and `file:///root` references from `README.md`, `README-GR.md`, `AGENTS.md`, `CLAUDE.md`, `GEMINI.md`, `SPECIFICATIONS.md`, `documentation/ADMINISTRATOR_GUIDE.md`, `config/config.php`, `config/convota.crontab`, `scripts/mail_watchdog.sh` (now dynamic `PROJECT_DIR`), and `public/assets/js/dev/ui_audit.js`. Replaced secret paths with `.secrets.env` outside web root.
- **Bilingual UI (EL default / EN):** Added `current_lang()`, `t()`, `lang_switcher_html()` (inline SVG Greek/UK flags) in `src/helpers.php`, safe same-origin `GET /lang?set=el|en` route in `src/App.php` (fixed `self::detectBasePath()`, open-redirect guard verified), CSS in `app.css` & `projector.css`, translated all **28/28 views** + `QuorumService` `status_message`. Selection persists in `$_SESSION['convota_lang']` and resets to Greek on session timeout.
- **Docs & PDFs:** Updated `README.md`, `README-GR.md`, `AGENTS.md`, `ODIGOS_MELON_EL.md`+`.pdf`, `ODIGOS_DIACHEIRISTON_EL.md`+`.pdf`.
- **Verification:** `ALL_PHP_LINT_OK`; `run_all_tests.php` **10/10 PASS (255/255, `ZERO_POLLUTION_OK`)** + Phase 3 **27/27 PASS** after `QuorumService` update; open-redirect check `302 -> /convota/login`; live remote Playwright EL→EN→persistence visually verified on `/login`, `/dashboard` (single-row `1280px` navbar!), and `/proxies` (`Pixel 5`), 0 overflow/JS/network errors.

## 2026-12-20 19:08 — convota: Arbitrary Subpath Portability (/mywebsites/theconvotasite) — Antigravity (Gemini Helium)
- **Commit:** `cd589eb` (`main`, pushed to `origin`).
- Upgraded `App::detectBasePath()` to auto-detect any subpath from `SCRIPT_NAME` (stripping `/public/index.php` or `/index.php`).
- Verified 6/6 cases (root, `/public/index.php`, `/mywebsites/theconvotasite/public/index.php`, `/mywebsites/theconvotasite/index.php`, `X-Forwarded-Prefix`, legacy `/convota`) + `test_nginx_routing.php` **16/16 PASS** + live `200 OK`.
- Documented relocation steps (`APP_BASE_URL`, `config/config.local.php`, `config/convota.conf`, perms, `MAIL_FROM_ADDRESS`) in `README.md`, `README-GR.md`, and `documentation/ADMINISTRATOR_GUIDE.md`.

## 2026-12-20 19:11 — convota: Security Audit Scope Addendum (post-6ef9bcf) — Antigravity (Gemini)
- **Commit:** `57903a0` (`main`, pushed to `origin`).
- Appended scope addendum to `auditing/Security_Audit_Convota.md` covering `c5a9d60` (`/auth/change-password`), `2a2c01b` (`/lang?set=el|en` + path scrubbing), and `cd589eb` (`App::detectBasePath()` + `X-Forwarded-Prefix`/`SecurityHeaders.php` CORS trust boundaries) marked `PENDING INDEPENDENT REVIEW`.
- Scrubbed `/projects/convota/` from our own authored lines (5, 293, 327–331, 382, 575); preserved verbatim Codex auditor lines 406 & 463.

## 2026-12-20 19:26 — convota: 3rd Audit Fixes, Wide Login & About Partial — Antigravity (Gemini)
- **Commit:** `888ee67` (`main`, pushed to `origin`).
- **A10.1 CLI:** Fixed `['db']['path']` → `['database']['path']` in `scripts/resend_proxy_alert.php`; tested without `--db`.
- **A09.1 Watchdog v2:** Upgraded `scripts/mail_watchdog.sh` to JSON state (`inode`, `offset`, `anchor_sha256`, `pending_retry`, `last_delivery_error`), handling shrink, same-size replacement, `copytruncate`, truncate+grow, and failing/missing notifier (exit `3`, retry without duplicates).
- **A07.1 / A01 / A02:** Switched password length checks to `mb_strlen(..., 'UTF-8')`; added `SecurityHeaders::isSameOrigin()` (scheme+host+effective port) used by CORS, `sanitizeRedirectUrl()`, and `/lang`.
- **UI / DRY:** Wide 2-column `auth-card` (`880px` desktop, compact mobile, zero scroll across desktop/laptop/Pixel 5); extracted single-source `src/Views/partials/about_modal.php` with «Ιδέα, Αρχιτεκτονική και Υλοποίηση» (included by `layout.php` & `auth_layout.php`, updated `README.md`); fixed `.lang-btn` nowrap & `.lang-switcher--auth` margin.
- **Verification:** `run_all_tests.php` **10/10 suites, 258/258 PASS** (Phase 10: **41/41**); `tools/ui_check.py --ux` **PASS** (6/6 profiles × 3 pages, 0 JS/overflow errors); screenshots + About modal visually verified.

## 2026-12-20 19:37 — convota: Watchdog v3 Persistent pending_alerts Queue (A09.1) — Antigravity (Gemini)
- **Commit:** `9096977` (`main`, pushed to `origin`).
- Upgraded `scripts/mail_watchdog.sh` to state v3 (atomic `mkstemp` + `fchmod 0600` + `fsync` + `os.replace`, `umask 077`, dir `0700`) storing minimal `pending_alerts` (`key`, `event_type`, `correlation_id`) independent of active `mail.log`; clears queue only after notifier exits `0`.
- Added both Codex 4th-recheck sequences to Phase 10: (7) notifier fail on `f7_old` → rename + SENT-only new inode → delivers `f7_old` once, 0 dupes; (8) notifier fail on `f8_old` → `copytruncate` + `f8_new` → delivers both `f8_old` and `f8_new` once, 0 dupes; verified mode `0600`.
- **Verification:** `run_all_tests.php` **10/10 suites, 258/258 PASS, 0 FAIL** (Phase 10: **41/41**). Updated `auditing/Security_Audit_Convota.md` (`PENDING INDEPENDENT RECHECK`).

## 2026-12-20 19:48 — convota: Nginx Error Log Check & Community-Release Handoff — Antigravity (Gemini)
- **Commit:** `cb96b63` (`main`, pushed to `origin`).
- Checked `/var/log/nginx/error.log` (clean since `11:25:57`; two earlier `AuthService.php:413` memory-exhaustion fatals predated recursive `logout()` fix; five benign FastCGI temp-buffer `[warn]` lines when streaming 1.2 MB `ODIGOS_MELON_EL.pdf`), `error.log.1` (0 convota matches), and `/var/log/php8.4-fpm.log` (clean).
- Updated `AGENTS.md` (13,291 B, zero local paths, reflects 5th Codex recheck `a4426c3` with **0 OPEN** code findings, 258/258 PASS, Watchdog v3, wide login, single-source `about_modal.php`, EL/EN i18n, AGPL-3.0-or-later, arbitrary subpath portability).

## 2026-12-20 19:52 — convota: Restore Default Path in config/convota.crontab — Antigravity (Gemini)
- **Commit:** `da2193f` (`main`, pushed to `origin`).
- Set default `/projects/convota` path in `config/convota.crontab` while retaining the comment instructing deployers to replace it with their actual installation directory outside the web root.
- Verified `bash scripts/mail_watchdog.sh --dry-run --verbose` exits `0`.
- Noted Debian `cron` caveat: symlink `/etc/cron.d/convota.crontab` contains a dot (ignored by `cron`); should be named `/etc/cron.d/convota`.
