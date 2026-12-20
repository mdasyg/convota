# Convota — AI Agent Memory & Session History

Structured history of sessions, decisions, fixes, and verification results for `/projects/convota/`.

---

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
