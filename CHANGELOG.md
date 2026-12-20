# Convota — Changelog

All notable changes to the Convota General Assembly Presence and Voting System will be documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.0.0/),
and this project adheres to Semantic Versioning.

---

## [Unreleased]

## [1.8.1] - 2026-12-20
### Security
- **A02.1 (Data Permissions)**: Enforced least-privilege permissions (`2770` dir, `0660` SQLite/WAL/SHM files, `0600` `mail.log`, zero world access, no `+x` on plain files) in `scripts/init_db.php`, `pull-push.sh` (separating private `data/` from public directories), `src/Database/Database.php`, and live `/projects/convota/data/`. Explicitly preserves `0640 root:www-data` on `config/config.local.php`.
- **A09.1 (Log Minimization)**: Changed `MailerService` to write only minimized structured JSONL operational metadata (`timestamp`, `correlation_id`, `event_type`, `status`, `driver`, `recipient`, redacted `reason`) to `data/mail.log` (`0600`) and `audit_logs` — excluding email bodies, vote choices, subject free-text, and credentials. Added `enableCapture()` / `getCapturedMessages()` for in-memory test assertions and `MailerService::redactSecrets()` for diagnostic strings.
- **A07.1 (Credential Revocation)**: `AuthService::resetPasswordWithToken()` now immediately revokes all `remember_tokens` and `api_tokens` for the user upon password reset.
- **A06.1 (Proxy Secrecy Transparency)**: Clarified in `src/Views/proposals/ballot.php` and `src/Views/proxies/index.php` (plain Greek) that when voting via proxy on a secret ballot, `anonymous_ballots` stays unlinked in the DB while the grantor is notified of the choice via email.

### Fixed
- **A03.1 (Single Source of Truth Version)**: Added `VERSION` (`1.8.1`) read directly by `config/config.php`, eliminating the `1.7.0` vs `1.8.0` mismatch.

### Added
- **Phase 10 Test Suite (`tests/test_phase10_audit_remediation.php`)**: Isolated controller-level and edge-case regression suite covering A01.1 (CRIT-1, CRIT-2, `/docs/*`), A02.1, A03.1, A05.1, A07.1, A08.1 (MED-4), A08.2, A09.1 (incl. `init_db.php` log truncation), and A10.1. Isolated ALL remaining legacy tests (`test_phase1/2/3/4/5/8/security_fixes/nginx_routing`) from live `data/mail.log` (zero pollution verified).
- **CLI Log Truncation (`scripts/init_db.php`)**: Truncates `data/mail.log` (and `data/*.log` on default reset, or `--mail-log=PATH`) to 0 bytes with mode `0600` (`www-data:www-data`). Safe with `--db=` test overrides (never touches live `mail.log`).

## [1.8.0] - 2026-12-20
### Added
- **Remember Me (`CONVOTA_REMEMBER`)**: Split-token selector/validator cookie (30 days, SHA-256 hashed in `remember_tokens`, rotated on reuse, deleted from DB + cookie expired on `/logout`). Migration `003_remember_and_api_tokens`.
- **Machine-to-Machine / Mobile REST API (`documentation/API_M2M.md`, `src/Controllers/ApiController.php`)**: Added `POST /api/login` (Bearer token `cvt_...`), `POST /api/logout`, `GET /api/me`, `GET /api/meetings`, `GET /api/proposals`, `POST /api/presence`, `GET /api/results` alongside existing `/api/quorum`, `/api/voting-status`, `/api/vote`. Exempts Bearer / `X-Organization-Key` / `/api/login` from form CSRF.
- **CLI Database Reset Tool (`scripts/init_db.php`)**: CLI-only fresh installer that wipes all data with `--confirm`, runs migrations, creates only the administrator account, and sets `www-data:www-data` ownership when run as root.
- **Greek User Guides with Real UI Screenshots (`md2pdf`)**:
  - `documentation/ODIGOS_MELON_EL.md` + `ODIGOS_MELON_EL.pdf` (8 pp, 5 embedded screenshots)
  - `documentation/ODIGOS_DIACHEIRISTON_EL.md` + `ODIGOS_DIACHEIRISTON_EL.pdf` (6 embedded screenshots)
  - Public read-only serving via `/docs/<file>` (`pdf`, `md`, `png`, `svg` allowlist) with links in the authenticated footer.
- **Dummy Open Test Proposal**: Seeded live proposal `#2` (`[ΔΟΚΙΜΗ] Έγκριση ημερήσιας διάταξης 1ης Γενικής Συνέλευσης 2026`, `open`, secret, `yes_no_abstain`).
- **Phase 9 Test Suite (`tests/test_phase9_features.php`)**: 16/16 PASS (total 9 phases, 211/211 PASS).

### Changed
- Translated all remaining secondary admin & auth views (`organizations/index|create|edit`, `proposals/create|monitor`, `csv/import|preview`, `audit/index`, `meetings/create`, `auth/forgot_password|reset_password`, `error`) to plain, friendly Greek with `.table--stack` (breakpoint raised to `900px` for portrait tablets).
- Updated About modal credit text to *"Ιδέα, Αρχιτεκτονική και υλοποίηση: Μηνάς Δασυγένης, Αν. Καθηγητής, Τμήμα Ηλεκτρολόγων Μηχανικών και Μηχανικών Υπολογιστών, Πανεπιστήμιο Δυτικής Μακεδονίας"* and updated `docs/images/convota_hero_banner.svg`.
- Updated `LICENSE` (PolyForm Noncommercial 1.0.0 with Mandatory Attribution, explicit authorization for GFOSS/ΕΕΛΛΑΚ & academic/non-profit bodies, and CC BY-NC-SA 4.0 for docs/assets; explains OSD #6 distinction).
- Deduplicated local `agent02` backend security headers for Convota via `/etc/nginx/conf.d/prefix_map.conf` + `/etc/nginx/sites-available/default` (and allowed `/docs/*.md` when `X-Forwarded-Prefix: /convota`). Note: upstream frontend proxy `arch.ece.uowm.gr` still appends its own `SAMEORIGIN` / `1; mode=block` headers (no SSH access to frontend proxy).

## [1.7.0] - 2026-12-20
### Added
- **Proxy Authorizations («Παροχή Εξουσιοδότησης»)** (`002_proxy_authorizations`, `src/Models/ProxyAuthorization.php`, `src/Controllers/ProxyController.php`, `src/Views/proxies/index.php`):
  - Members, Presidents, and Admins/Secretaries can authorize either another registered member or an external email address (authenticated via CSPRNG SHA-256-hashed token link `/proxy-login?token=...`).
  - Supports single-meeting scope and date-range validity (e.g. `2026-01-01` to `2026-12-31`).
  - Multiple received proxies automatically aggregate voting weight (`own + all active proxies`). Secret ballots store a single combined anonymous ballot; open ballots record per-org rows summing to total weight.
  - Prevents duplicate overlapping active proxies, circular delegations (`A <-> B`), and direct voting by grantors while an outgoing proxy is active.
  - Immediate Greek email notifications on proxy creation, revocation, and proxy vote cast — explicitly notifying the original grantor **that** and **what option** was voted.
  - QuorumService counts active proxy-represented voting organizations (without double counting) and surfaces proxy weight/status in the attendance roster.
  - Dedicated `/proxies` management menu with revocation support and optional signed-email reference notes.
  - Comprehensive test suite `tests/test_phase8_proxies.php` (20/20 PASS).

### Changed
- **UX Refinement for Non-IT Users** (following `Skills/ux-refinement`, `UI.Layout.Quality.md` B1–B20, `UX.Testing.md` U1–U14):
  - Refined core UI (`layout.php`, `auth_layout.php`, `login.php`, `dashboard/index.php`, `proxies/index.php`, `meetings/index.php`, `meetings/presence.php`, `organizations/portal.php`, `proposals/index.php`, `proposals/ballot.php`, `proposals/vote_confirmation.php`, `proposals/verify_receipt.php`, `proposals/results.php`) to plain, friendly Greek (`<html lang="el">`) with zero IT jargon.
  - Added 3-step onboarding guide on Dashboard, password show/hide toggle, big accessible choice cards for voting & proxy forms, double-submit prevention, skip link, `:focus-visible` outlines, 44px touch targets, stacked mobile tables (`.table--stack`), and 24-hour time formatting.
  - Added `public/assets/js/dev/ui_audit.js` (`?uiaudit=` loader) and verified `ui_check.py --ux` PASS (`fail=0`) across 24/24 profiles (`/login`, `/dashboard`, `/proxies`, `/meetings/presence?id=1`).

### Security & Fixed
- Migrated `CONVOTA_APP_KEY` to `/projects/LLM.Minas.ToolsMethods/.secrets.env` and git-ignored `config/config.local.php` (`640 root:www-data`); removed hardcoded fallback keys and plaintext default passwords from `config/config.php`, `CsvController.php`, `Seeder.php`, `DashboardController.php`, `tests/`, `AGENTS.md`, `README.md`, `README-GR.md`, and `ADMINISTRATOR_GUIDE.md`.
- Fixed `AuthService::startSession()` to use `SecurityHeaders::isHttps()` so `CONVOTA_SESSID` includes `Secure` behind `arch.ece.uowm.gr` TLS proxy.
- Fixed `MeetingController::sendPresenceReminders()` column name (`hash_auth_enabled`) and actor lookup (`user()['id']`).

## [1.6.0] - 2026-10-02
### Added
- **Comprehensive Administrator Guide (`documentation/ADMINISTRATOR_GUIDE.md`)**:
  - Authored a complete manual for administrators and assembly presidium officers covering collective deployment, delegation roster management, shared access key security, smart CSV imports/exports, real-time dynamic quorum calculation, attendance reminders, secret/open voting sessions, and cryptographic audit log verification.
- **Member & Delegate User Guide (`documentation/MEMBER_GUIDE.md`)**:
  - Authored a step-by-step delegate guide covering personal authentication, one-click shared access key URLs, delegation management, meeting presence registration, designating active voters, secret balloting, saving cryptographic voter receipts, and public tally verification.
- **Presidium Attendance Reminder Links for Unconfigured Organizations**:
  - Added Presidium attendance reminder dispatching in `/meetings/presence`:
    - Header batch action: `✉️ Send Reminder Link to All Unconfigured (X)` to notify all unconfigured delegations simultaneously.
    - Row-level action: dedicated `✉️ Remind` button on each absent/unconfigured organization row.
  - Implemented `MailerService::sendPresenceReminder()` dispatching customized reminder emails to every registered delegate of unconfigured organizations, incorporating discovered absolute URLs to the presence screen and direct one-click shared key login links (`/member_login.sh&hash=...`).
  - Cryptographically logs `presence_reminders_dispatched` and `presence_reminder` email events in `audit_logs`.
- **Expanded Test Suite (152 Tests)**:
  - Added automated test assertions in `tests/test_phase3.php` verifying presence reminder generation, email delivery, and audit logging. All 152 tests pass across all 6 test phases.

## [1.5.1] - 2026-10-02
### Fixed
- **Dynamic Origin, Domain, and Base Path Discovery in Email Links**:
  - Implemented automatic protocol, domain, and subpath auto-discovery via `App::discoverOrigin()`, `App::fullUrl()`, and `App::discoverBaseUrl()`.
  - Intelligently detects client-facing scheme (`https` vs `http`) and host across standard reverse proxy headers (`X-Forwarded-Proto`, `X-Forwarded-Scheme`, `X-Forwarded-Host`, `Host`, and `Referer`).
  - Added `MailerService::buildFullUrl()` ensuring all links dispatched in emails (password resets, member welcome & password setup, organization access key distribution, voting open notices, meeting scheduling alerts, and access key alerts) are strictly generated as fully qualified absolute URLs (e.g. `https://arch.ece.uowm.gr/convota/auth/reset-password?token=...`).
  - Added global helper `full_url($path)` for system-wide consistency.
  - Added automated test assertions in `tests/test_nginx_routing.php` verifying full URL auto-discovery under reverse proxy topologies. All 149 tests pass across all test suites.

## [1.5.0] - 2026-10-02
### Fixed
- **Email Delivery via Postfix Relay**:
  - Configured default `MAIL_DRIVER` in `config/config.php` to `'mail'` (with environment override `MAIL_DRIVER`), ensuring outbound emails invoke PHP's native `mail()` rather than defaulting strictly to internal file logging.
  - Resolved Postfix `SMTPUTF8` relay rejection (`SMTPUTF8 is required, but was not offered by host 10.100.101.10`) by disabling `smtputf8_enable` in Postfix configuration (`smtputf8_enable = no`), enabling seamless UTF-8 mail delivery to standard 8-bit clean relay servers.
  - Specified envelope sender `-f no-reply@email.vlsi.gr` in `MailerService::send()` for compliant bounce routing and relay authorization.
  - End-to-end verified password reset email delivery to `mdasyg@email.vlsi.gr` through relay server `10.100.101.10:25` (status `250 2.0.0 Message accepted for delivery`).

### Added
- **Explicit Email Delivery Status & Failure Reason Logging**:
  - Audit trail records `email_sent` with `status: "SUCCESS"` on confirmed delivery, and `email_failed` with `status: "FAILED"` and diagnostic reason when delivery fails or recipient address is invalid.
  - Detailed reason extraction via `error_get_last()` with descriptive fallbacks if MTA rejects execution.
  - Dual persistent logging in `data/mail.log` with `STATUS: SUCCESS` or `STATUS: FAILED (reason: ...)` alongside full timestamp and envelope metadata.
  - Enhanced audit log UI (`/audit` view) with high-visibility color-coded badges:
    - `✉️ email send : SUCCESS` (green)
    - `⚠️ email send : FAILED` (red) with explicit failure reason displayed in the audit trail.
- **Expanded Test Suite (143 Tests)**:
  - Added automated test assertions in `tests/test_phase2.php` verifying both `email_sent` (`status=SUCCESS`) and `email_failed` (`status=FAILED` with failure reason). All 143 tests pass across 6 phases.

## [1.4.0] - 2026-10-02
### Added
- **Organization Member Delegation Management in Edit View**:
  - Full delegation roster table in `/organizations/edit` allowing administrators to add, edit, and remove delegation members directly.
  - Dedicated "Set Primary" action that sets the designated member as primary delegate and automatically updates all other delegation members as substitutes.
  - In-place modal dialogs for editing member first name, surname, and phone number.
- **Convota Interactive About Modal**:
  - Triggered by clicking the "Convota" brand in the footer of all application layouts (`layout.php`, `auth_layout.php`).
  - Details system purpose, architecture, Latin etymology (*con* + *vota* = "Voting Together").
  - Includes exact credit and dedication: *"System Architecture and Implementation by Minas Dasygenis for my friend Aris Repoulias."*
  - Displays release date: `2026-10-02` and version string: `Version: 20261002`.
- **Favicons in Root and Public Directories**:
  - Generated multi-resolution `favicon.ico` (16x16, 32x32, 48x48), `favicon.png`, `favicon.svg`, and `apple-touch-icon.png` in both `/projects/convota/` and `/projects/convota/public/`.
  - Added HTML `<link rel="icon">` tags to all view layouts.
- **Indicative Images for GitHub in `README.md`**:
  - Generated SVG diagrams in `docs/images/`:
    - `convota_hero_banner.svg`: Header emblem and system badges.
    - `convota_architecture.svg`: Complete architectural overview and data flow.
    - `convota_dashboard_preview.svg`: Assembly dashboard with live dynamic quorum meter.
    - `convota_secret_ballot.svg`: Privacy-preserving decoupled ballot model with SHA-256 receipts.
    - `convota_projector_preview.svg`: Big-screen projector display with verified tallies.
  - Embedded preview images into `README.md`.
- **Meeting Scheduling Email Notification**:
  - Added checkbox option (default OFF / unchecked) in `/meetings/create` to notify all registered members of active member organizations by email when an assembly meeting is scheduled.
  - Dispatches `meeting_scheduled_alert` containing meeting title, UTC time, location, and presence registration link.
- **Smart CSV Import with Identical Line Detection**:
  - In `previewImport()`, detects rows matching the database in name, surname, email, and organization.
  - Summarizes matching rows as *"XX lines were identical with the database"* and omits them from the row-by-row table so only different lines are displayed.
  - On commit, confirms: *"XX new lines were inserted. YY lines were identical with the database."*
- **CSV Export with Shared Authorization Hash Option**:
  - Added option (default OFF / unchecked) in CSV export to append the shared Organization Access Key (`Authorization Hash`) to each row of the members roster CSV.
  - Allows administrators to export credentials for integration with external batch tools or mailing systems.
- **Direct Shared Key Login URL**:
  - Dynamically constructs direct access link: `https://.../convota/member_login.sh&hash=...` in `/organizations/portal`.
  - Added "Copy URL" button with clipboard feedback.
  - Router in `App.php` and `AuthController.php` supports `/member_login.sh` and extracts access key.
  - Updated toggle text to *"Notify all members by email on login via key: ON/OFF"*.
- **Comprehensive Email Event Logging in Cryptographic Audit Trail**:
  - All email dispatches (password setup, password reset, key usage alerts, key distribution, vote cast alerts, voting open alerts, meeting scheduled notices) log `email_sent` events into `audit_logs` with SHA-256 hash chaining.
  - Enhanced `/audit` view with readable event type formatting, recipients, and subjects.
- **Expanded Test Suite (141 Tests)**:
  - Added 11 automated test assertions in `tests/test_phase2.php` verifying identical CSV row detection, auth hash CSV export toggles, and email audit logging. All 141 tests pass across 6 phases.
### Added
- **Frontend Nginx Reverse Proxy Configuration (`convota.conf` & `config/convota.conf`)**:
  - Templated from production-tested `rtl2schematic.conf` and `chronos.conf`.
  - Configures modular location `/convota/` for deployment in frontend web servers (FreeBSD `/usr/local/etc/nginx/locations/` or Linux `/etc/nginx/locations/`).
  - Canonical trailing slash enforcement (`/convota` -> 301 to `https://$host/convota/`).
  - Regex priority shielding with `location ^~ /convota/` ensuring parent regex blocks (`~ \.php$`) do not intercept subpath API endpoints.
  - Proxy header propagation: `Host`, `X-Real-IP`, `X-Forwarded-For`, `X-Forwarded-Proto $scheme`, and `X-Forwarded-Prefix /convota`.
  - Buffer tuning, HTTP/1.1 persistent connections, and 50MB payload limit for CSV roster processing and real-time live displays.
  - Validated syntax with `nginx -t`.
  - Documented deployment instructions in `README.md`.

## [1.2.0] - 2026-10-01
### Changed
- **Default Superadmin Email**:
  - Changed default administrator email to `adminconvota@email.vlsi.gr` across configuration (`config/config.php`), database seeder (`src/Database/Seeder.php`), tests (`tests/test_phase1.php`), and documentation.
  - Executed migration in active production SQLite database (`data/convota.sqlite`).
- **Delegate Email Domain Safety Standard**:
  - Standardized all delegate, member, and demonstration email addresses to the safe test domain `@email.vlsi.gr` (e.g. `mdasyg@email.vlsi.gr`, `kmpakoulas@email.vlsi.gr`, `elena.rostova@email.vlsi.gr`, `marcus.vogel@email.vlsi.gr`, `sophie@email.vlsi.gr`, `astrid@email.vlsi.gr`, `tuomas@email.vlsi.gr`, `frederik@email.vlsi.gr`).
  - Removed all real-world domains (`@uowm.gr`, `@eorn.org`, `@standards-intl.org`, `@gec-ngo.org`, `@nordic-ai.org`, `@danish-consortium.dk`, etc.) to prevent inadvertent outbound email delivery to real-world individuals.
  - Updated all test suites (`test_phase1.php` through `test_phase5.php`) to validate using `@email.vlsi.gr`.
  - Updated placeholder attributes in all view templates (`src/Views/auth/login.php`, `forgot_password.php`, `csv/import.php`, `organizations/portal.php`, `organizations/create.php`).
  - Updated active SQLite database records in `users` table to point to `@email.vlsi.gr`.
- **System Mailer Default Sender**:
  - Changed default outbound system sender from `no-reply@convota.local` to `no-reply@email.vlsi.gr` in `config/config.php` and `src/Services/MailerService.php`.
- **Documentation**:
  - Updated `README.md` and `SPECIFICATIONS.md` with the new default credentials, domain safety standard, and comprehensive dual-deployment portability documentation (subfolder `/convota` vs root/subdomain `/`).

## [1.1.0] - 2026-10-01
### Added
- Nginx Web Server integration in `/etc/nginx/sites-available/rtl2schematic`:
  - 301 Redirect for `/convota` to `/convota/` (preserving query parameters).
  - Aliased prefix routing `location ^~ /convota/` pointing to `/projects/convota/public/`.
  - FastCGI integration with PHP-FPM 8.4 socket (`unix:/run/php/php8.4-fpm.sock`).
  - Fallback named rewrite location `@convota` routing requests through `/convota/index.php`.
  - Static asset cache rules for `.css`, `.js`, `.png`, `.svg`, etc. with 7-day expiration.
  - Strict security location blocks preventing direct access to `data/`, `src/`, `config/`, `tests/`, `.git/`, and `.sqlite/.log` files (returns HTTP 404).
  - Reverse proxy prefix and referer detection for seamless `/convota` routing.
- Subpath-Aware Routing & Dynamic URL Helper:
  - Added `App::detectBasePath()`, `App::baseUrl()`, and `App::redirectUrl()` in `src/App.php`.
  - Added global helper functions `url()` and `redirect()` in `src/helpers.php` (included via `src/Autoload.php`).
  - Dynamic route URI normalization stripping `/convota` prefix for router dispatch while preserving dual-environment portability (works standalone at `/` or under `/convota`).
  - Updated all controllers to use `redirect()`.
  - Updated all view templates, layouts, form actions, asset links, and navigation tags to use `url(...)`.
  - Updated AJAX fetch calls in `app.js` and `projector.js` to dynamically prefix requests with `<meta name="base-url">`.
- Phase 6 Test Suite:
  - Added `tests/test_nginx_routing.php` (10 passing tests) and updated master runner to execute 130 tests across all 6 phases.

## [1.0.0] - 2026-10-01

### Added
- Complete Web Application Router & Front Controller (`App.php`, `public/index.php`).
- Controllers:
  - `AuthController.php`: Dual-tabbed login (Member vs Shared Key), password reset token flow, session management.
  - `DashboardController.php`: Role-based views for collective administrators, presidium, and member delegates.
  - `OrganizationController.php`: CRUD, delegation roster management, primary/substitute delegates, shared key controls (email, rotate, toggle).
  - `MeetingController.php`: Assembly scheduling, presence tracking, dynamic quorum monitoring, roll-call check-in, attendance CSV export.
  - `ProposalController.php`: Proposal creation with calendar datetime picker, state machine transitions (`draft` -> `open` <-> `paused` -> `closed` -> `archived`), live monitor, sealed results, and assembly hall projector view.
  - `VoteController.php`: Ballot casting with anti-replay, single-use idempotency keys, receipt hash generation, intra-org alerts, and receipt verification tool.
  - `CsvController.php`: CSV roster upload, interactive conflict detection preview (red warnings for different org, checkboxes for same org), and export tools.
  - `AuditController.php`: Tamper-evident audit trail viewer with live SHA-256 chain verification badge.
  - `ApiController.php`: REST JSON endpoints for live quorum (`/api/quorum`), voting status (`/api/voting-status`), and authenticated idempotent voting (`/api/vote`).
- Views & Responsive Design:
  - Modern responsive design system in `public/assets/css/app.css`.
  - Big-screen high-contrast assembly hall styling in `public/assets/css/projector.css`.
  - Client-side AJAX polling & live clock in `public/assets/js/app.js` and `public/assets/js/projector.js`.
- Security configurations: `public/.htaccess` and `data/.htaccess`.
- Automated Phase 5 test suite (`tests/test_phase5.php`) and Master Test Runner (`tests/run_all_tests.php`) executing all 120 unit, integration, and security tests.

## [0.5.0] - 2026-10-01
### Added
- Proposal Model (`Proposal.php`) implementing a deterministic finite state machine (`draft` -> `open` <-> `paused` -> `closed` -> `archived`).
- Dual-Mode Voting Engine (`VotingService.php`):
  - Idempotent Voting API & Anti-Replay: Idempotency keys/nonces, `BEGIN IMMEDIATE TRANSACTION`, and duplicate vote rejection.
  - Secret Decoupled Ballot Box: Complete architectural decoupling in `anonymous_ballots` (zero foreign keys or relational linkage to voters or organizations).
  - Cryptographic voter receipt generation (`receipt_hash`) and self-verification tool.
  - Open Roll-Call Ballot Box: Preserves voter name and organization in public records.
  - Intra-Organization Transparency: Automated email notifications dispatched to all registered members when their organization's vote is cast.
  - Real-time participation monitor (AJAX/Fetch polling) that strictly hides vote selections during active voting.
  - Sealed Results Engine: Reveals mathematical tallies and majority/quorum percentages exclusively after closing.
- Automated Phase 4 test suite (`tests/test_phase4.php`) with 27 passing tests.

## [0.4.0] - 2026-10-01
### Added
- Meeting Model (`Meeting.php`) managing the full General Assembly lifecycle (`draft`, `registration`, `in_session`, `concluded`).
- Presence and Designated Representative Engine:
  - Supports self-login, common hash, and presidium roll-call check-in methods.
  - Active representative switching per assembly with immediate roster propagation.
- Dynamic Quorum Engine (`QuorumService.php`):
  - Dynamic attendance percentage calculation based exclusively on eligible voting organizations (preventing observer skew).
  - Configurable quorum threshold checks and human-readable status banners.
  - Full attendance roster with participant details and check-in metadata.
  - Attendance CSV export engine.
- Automated Phase 3 test suite (`tests/test_phase3.php`) with 24 passing tests.

## [0.3.0] - 2026-10-01
### Added
- Organization Model (`Organization.php`) with full metadata attributes, observer flags, voting weights, and president assignment.
- User / Member Model (`User.php`) with primary delegate assignment, substitute management, and member removal capability.
- Historical accountability logging: Recording who added/removed members, IP address, user-agent, and timestamps in tamper-evident logs.
- Smart CSV Service (`CsvService.php`) with conflict detection:
  - Detection of new members and new organizations.
  - Detection of existing members under the same organization (with update/skip option).
  - Prominent red warning and automated conflict prevention when an email is already registered under a different organization.
  - CSV exports for organizations and members roster.
- Nested transaction and SQLite savepoint engine in `Database.php`.
- Automated Phase 2 test suite (`tests/test_phase2.php`) with 26 passing tests.

## [0.2.0] - 2026-10-01
### Added
- Core database layer (`Database.php`) with SQLite WAL mode, foreign keys, busy timeout, and `BEGIN IMMEDIATE TRANSACTION`.
- Schema migrations (`Migrations.php`) covering all 12 tables and constraints.
- Initial seeder (`Seeder.php`) creating superadmin, sample organizations (with president and observer roles), and members.
- Cryptographic tamper-evident audit service (`AuditService.php`) with SHA-256 hash chaining and integrity verification.
- Security layer: Canonical HTTPS enforcement (`SecurityHeaders.php`), CSRF token generator & validator (`Csrf.php`), input validator & UTF-8 XSS escaping (`Validator.php`).
- Authentication services (`AuthService.php`, `HashAuth.php`) supporting Argon2id passwords, rate limiting, password reset tokens, and shared organization access keys.
- Mailer notification dispatcher (`MailerService.php`).
- PSR-4 autoloader (`Autoload.php`).
- Automated Phase 1 test suite (`tests/test_phase1.php`) with 31 passing unit & integration tests.

### [0.1.0] - 2026-10-01
#### Added
- Initial project layout and Git repository configuration.
- Comprehensive technical and security specifications in `SPECIFICATIONS.md`.
- Architecture outline and documentation in `README.md`.
- Threat modeling including HTTPS enforcement, strict CSRF defense, anti-replay, and idempotent voting API.
