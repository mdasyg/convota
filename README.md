# Convota — Ψηφίζουμε Μαζί (Voting Together)

<p align="center">
  <img src="docs/images/convota_hero_banner.svg" alt="Convota — Ψηφίζουμε Μαζί" width="100%">
</p>

<p align="center">
  <strong><a href="#el">Ελληνικά (Προεπιλογή)</a></strong> &nbsp;·&nbsp;
  <a href="#en">English</a> &nbsp;·&nbsp;
  <a href="documentation/ODIGOS_MELON_EL.pdf">Οδηγός Μελών (PDF)</a> &nbsp;·&nbsp;
  <a href="documentation/ODIGOS_DIACHEIRISTON_EL.pdf">Οδηγός Διαχειριστών (PDF)</a> &nbsp;·&nbsp;
  <a href="documentation/API_M2M.md">API / M2M</a> &nbsp;·&nbsp;
  <a href="LICENSE">Άδεια / License</a>
</p>

---

<a id="el"></a>

## Ελληνικά

Το **Convota** (*«Ψηφίζουμε Μαζί»*, από το λατινικό *con-* + *vota*) είναι ένα ανοιχτό, απλό και ασφαλές πληροφοριακό σύστημα διαχείρισης **Γενικής Συνέλευσης, Παρουσιών, Εξουσιοδοτήσεων, Δυναμικής Απαρτίας και Ψηφοφοριών**, υλοποιημένο με **PHP 8.4** και **SQLite3 (WAL mode)** χωρίς εξωτερικά frameworks.

Έχει σχεδιαστεί για **όλους** — με καθαρή δομή και απλή γλώσσα — σε πανεπιστήμια, συλλόγους, ομοσπονδίες, συνεταιρισμούς, ΜΚΟ και κοινότητες όπως η ΕΛΛΑΚ.

> **Βασική αρχή:** *Η ψήφος ανήκει στον φορέα· ο ορισμένος εκπρόσωπος είναι το ταυτοποιημένο άτομο που ασκεί το δικαίωμα ψήφου του φορέα.*

### Πώς φαίνεται το σύστημα (Ελληνικά screenshots)

#### 1. Είσοδος (Με Email, Κωδικό Φορέα & Remember Me 30 ημερών)
<p align="center">
  <img src="documentation/images/guide_login.png" alt="Οθόνη εισόδου Convota" width="90%">
</p>

#### 2. Αρχική οθόνη απλού μέλους (Οδηγός 3 βημάτων)
<p align="center">
  <img src="documentation/images/guide_member_dashboard.png" alt="Αρχική οθόνη απλού μέλους" width="90%">
</p>

#### 3. Παροχή & διαχείριση εξουσιοδοτήσεων (απλό μέλος)
<p align="center">
  <img src="documentation/images/guide_member_proxies.png" alt="Παροχή εξουσιοδότησης μέλους" width="90%">
</p>

#### 4. Κάλπη ψηφοφορίας (με εμφάνιση βαρύτητας ψήφου)
<p align="center">
  <img src="documentation/images/guide_ballot.png" alt="Κάλπη ψηφοφορίας" width="90%">
</p>

#### 5. Ο φορέας μου (εκπρόσωποι, αναπληρωτές & κοινός κωδικός)
<p align="center">
  <img src="documentation/images/guide_portal.png" alt="Διαχείριση φορέα" width="90%">
</p>

#### 6. Πίνακας ελέγχου Διαχειριστή / Προέδρου
<p align="center">
  <img src="documentation/images/guide_admin_dashboard.png" alt="Αρχική οθόνη διαχειριστή" width="90%">
</p>

#### 7. Παρουσίες & δυναμική απαρτία (συμπεριλαμβάνονται οι εξουσιοδοτήσεις)
<p align="center">
  <img src="documentation/images/guide_presence.png" alt="Παρουσίες και απαρτία" width="90%">
</p>

#### 8. Ζωντανή παρακολούθηση ψηφοφορίας
<p align="center">
  <img src="documentation/images/guide_monitor.png" alt="Ζωντανή παρακολούθηση ψηφοφορίας" width="90%">
</p>

#### 9. Διαχείριση φορέων & εισαγωγή λίστας CSV
<p align="center">
  <img src="documentation/images/guide_organizations.png" alt="Λίστα φορέων" width="90%">
</p>
<p align="center">
  <img src="documentation/images/guide_csv.png" alt="Εισαγωγή και εξαγωγή CSV" width="90%">
</p>

#### 10. Αρχιτεκτονική συστήματος & μυστική αποσυνδεδεμένη κάλπη
<p align="center">
  <img src="docs/images/convota_architecture.svg" alt="Αρχιτεκτονική συστήματος Convota" width="100%">
</p>
<p align="center">
  <img src="docs/images/convota_secret_ballot.svg" alt="Μυστική αποσυνδεδεμένη κάλπη" width="100%">
</p>

### Βασικά Χαρακτηριστικά
- **Απλό, φιλικό ελληνικό UX για όλους:** οδηγός 3 βημάτων στην αρχική οθόνη, καθαρή γλώσσα, responsive πίνακες (μετατρέπονται σε κάρτες σε κινητά και tablet), πλήρης προσβασιμότητα WCAG 2.2 AA (`ui_check.py --ux` PASS).
- **Παροχή Εξουσιοδότησης (`/proxies`):**
  - Επιλογή είτε **άλλου μέλους** είτε **εξωτερικού email** (προσωπικός σύνδεσμος `/proxy-login?token=...` με SHA-256 hash).
  - Ορισμός από **μέλος**, **Πρόεδρο** (π.χ. από ενυπόγραφο email) ή **Διαχειριστή / Γραμματέα**.
  - Ισχύς για **μία συνεδρίαση** ή για **χρονικό διάστημα** (π.χ. `01/01/2026`–`31/12/2026`).
  - **Άθροιση ψήφων:** η ψήφος του εξουσιοδοτημένου αθροίζει τη δική του + όλες τις ενεργές εξουσιοδοτήσεις.
  - **Άμεση ενημέρωση με email (μόνο συμμετοχή):** όταν ψηφίζει κάποιος με εξουσιοδότηση, όλα τα ενεργά μέλη του εξουσιοδοτούντος φορέα λαμβάνουν email **επιβεβαίωσης συμμετοχής μόνο** — **ποτέ** την επιλογή ψήφου.
  - **Ανάκληση:** οποιοδήποτε μέλος/πρόεδρος/διαχειριστής μπορεί να αποσύρει ενεργή εξουσιοδότηση.
- **Μυστικές & Ονομαστικές Ψηφοφορίες:** `anonymous_ballots` χωρίς κανένα FK προς χρήστη/φορέα, SHA-256 απόδειξη ψήφου, idempotent API, σφραγισμένα αποτελέσματα μέχρι τη λήξη, λειτουργία projector.
- **Δίγλωσση διεπαφή (EL / EN):** Προεπιλογή Ελληνικά (`el`) με επιλογέα γλώσσας (σημαίες SVG `EL` / `EN`) σε **κάθε** σελίδα (`/lang?set=el|en`)· η επιλογή διατηρείται σε όλο το session και επανέρχεται στα Ελληνικά μετά από λήξη/timeout του session.
- **Ασφάλεια, Αλλαγή κωδικού & Remember Me:** `/auth/change-password` (αλλαγή τρέχοντος κωδικού για συνδεδεμένους χρήστες με αυτόματη ανάκληση tokens), `CONVOTA_REMEMBER` split-token cookie (30 ημέρες, SHA-256, rotation, πλήρης διαγραφή στο `/logout`), Argon2id, CSP nonces, CSRF, rate limiting, αλυσίδα ελέγχου SHA-256 (`audit_logs`).
- **Έξυπνη Εισαγωγή/Εξαγωγή CSV:** αυτόματος εντοπισμός ίδιων γραμμών, κόκκινη προειδοποίηση συγκρούσεων, υπογραφή HMAC-SHA256.
- **Machine-to-Machine / Mobile API (`/api/*`):** Bearer tokens (`POST /api/login`, `/logout`, `/me`, `/meetings`, `/proposals`, `/presence`, `/quorum`, `/voting-status`, `/vote`, `/results`) — πλήρης οδηγός: [`documentation/API_M2M.md`](documentation/API_M2M.md).

### Ελληνικοί Οδηγοί Χρήσης (Markdown + PDF)
- **Οδηγός Χρήσης Μελών:** [`documentation/ODIGOS_MELON_EL.md`](documentation/ODIGOS_MELON_EL.md) · [`documentation/ODIGOS_MELON_EL.pdf`](documentation/ODIGOS_MELON_EL.pdf) *(live: `https://arch.ece.uowm.gr/convota/docs/ODIGOS_MELON_EL.pdf`)*
- **Οδηγός Χρήσης Διαχειριστών:** [`documentation/ODIGOS_DIACHEIRISTON_EL.md`](documentation/ODIGOS_DIACHEIRISTON_EL.md) · [`documentation/ODIGOS_DIACHEIRISTON_EL.pdf`](documentation/ODIGOS_DIACHEIRISTON_EL.pdf) *(live: `https://arch.ece.uowm.gr/convota/docs/ODIGOS_DIACHEIRISTON_EL.pdf`)*
- **Τεκμηρίωση M2M / Mobile API:** [`documentation/API_M2M.md`](documentation/API_M2M.md) *(live: `https://arch.ece.uowm.gr/convota/docs/API_M2M.md`)*

### Γρήγορη Εκκίνηση & Αρχικοποίηση Βάσης (CLI)
```bash
# Τοπική εκτέλεση
cd convota
php -S 0.0.0.0:8000 -t public/

# Καθαρή αρχικοποίηση βάσης (διαγράφει ΟΛΑ τα δεδομένα, αφήνει μόνο τον admin)
php scripts/init_db.php --confirm \
  --admin-email="admin@my-org.gr" \
  --admin-password="<STRONG_PASSWORD>"

# Εκτέλεση όλων των tests (9 σουίτες, 211+ assertions)
MAIL_DRIVER=log php tests/run_all_tests.php
```

> **Δοκιμαστικοί λογαριασμοί & μυστικά:** Οι κωδικοί (`$CONVOTA_ADMIN_PASSWORD`, `$CONVOTA_MEMBER_PASSWORD`) και το `$CONVOTA_APP_KEY` **δεν** αποθηκεύονται στο Git — φυλάσσονται σε `.secrets.env` εκτός web root (και τοπικά στο git-ignored `config/config.local.php`). Εγκεκριμένα test emails: `adminconvota@email.vlsi.gr` (admin) και `convota@email.vlsi.gr` (πρόεδρος/μέλη).

### Ανάπτυξη σε οποιαδήποτε υποδιαδρομή (π.χ. `/mywebsites/theconvotasite`)
Το Convota είναι φορητό σε **οποιαδήποτε** διαδρομή (`/` ή `/convota/` ή `/mywebsites/theconvotasite/`):
1. **Απευθείας σε Apache / Nginx:** η διαδρομή ανιχνεύεται αυτόματα από το `SCRIPT_NAME`. Για πλήρη βεβαιότητα (και σωστά links σε emails/CLI), ορίστε προαιρετικά στο `config/config.local.php`:
   ```php
   'app' => [
       'base_url' => 'https://example.org/mywebsites/theconvotasite',
       'debug' => false,
       'app_key' => '<τυχαίο-hex-32-bytes>',
   ],
   ```
   (ή τη μεταβλητή περιβάλλοντος `APP_BASE_URL=/mywebsites/theconvotasite`).
2. **Πίσω από reverse proxy (Nginx):** αντιγράψτε το `config/convota.conf` και αλλάξτε το `/convota` σε `/mywebsites/theconvotasite` (`location ^~ /mywebsites/theconvotasite/` και `proxy_set_header X-Forwarded-Prefix /mywebsites/theconvotasite;`).
3. **Δικαιώματα & αρχικοποίηση:** `data/` με `2770 www-data:www-data`, `data/*.sqlite` `0660`, `data/mail.log` `0600`, `config/config.local.php` `0640 root:www-data`, και τρέξτε `php scripts/init_db.php --confirm` για καθαρή βάση. Προαιρετικά ορίστε `MAIL_FROM_ADDRESS` (ή `'mail' => ['from_address' => '...']`).

### Δημιουργός & Άδεια Χρήσης
**Ιδέα, Αρχιτεκτονική και υλοποίηση:** Μηνάς Δασυγένης, Αν. Καθηγητής, Τμήμα Ηλεκτρολόγων Μηχανικών και Μηχανικών Υπολογιστών, Πανεπιστήμιο Δυτικής Μακεδονίας  
Εργαστήριο Ρομποτικής, Ενσωματωμένων και Ολοκληρωμένων Συστημάτων  
<http://arch.ece.uowm.gr>

**Άδεια:** **GNU Affero General Public License v3.0 (`AGPL-3.0-or-later`)** — ελεύθερο λογισμικό με ισχυρό copyleft για υπηρεσίες δικτύου. Δείτε [`LICENSE`](LICENSE) και [`NOTICE`](NOTICE).

---

<a id="en"></a>

## English

**Convota** (*"Voting Together"*, from Latin *con-* + *vota*) is a self-hosted, secure, privacy-preserving **General Assembly Presence, Proxy Authorization, Dynamic Quorum, and Voting System** built with **native PHP 8.4** and **SQLite3 (WAL mode)** with zero third-party framework dependencies.

Designed for universities, academic senates, research consortia, associations, cooperatives, NGOs, and open-source non-profits such as **GFOSS / ΕΕΛΛΑΚ**.

> **Core Axiom:** *The vote belongs to the organization; the designated representative is the authenticated person exercising that organization's voting right.*

### Key Features
- **Simple, Friendly Greek UI for Everyone:** 3-step onboarding guide, plain language across every screen, responsive stacked card-tables on mobile/tablet, WCAG 2.2 AA accessibility (`ui_check.py --ux` PASS).
- **Proxy Authorizations (`/proxies`):**
  - Delegate voting rights to either another **registered member** or an **external email address** (SHA-256-hashed CSPRNG token link `/proxy-login?token=...`).
  - Settable by **members**, the **President** (e.g., from a signed email), or the **Administrator / Secretary**.
  - Scoped to either a **single meeting** or a **date range** (e.g. `2026-01-01` to `2026-12-31`).
  - **Vote weight aggregation:** proxy holder's vote automatically adds all active incoming proxy weights (`own + proxies`).
  - **Immediate grantor participation confirmation:** whenever a proxy votes, all active members of the authorizing organization receive an email confirming **participation only** — the vote choice is **never** sent by email.
  - Revocable at any time; prevents duplicates, circular pairs (`A <-> B`), and direct voting while an outgoing proxy is active.
- **Dual-Mode Voting Engine:**
  - **Secret Decoupled Ballot:** `anonymous_ballots` contains zero foreign keys to voters or organizations; voters receive SHA-256 receipts for independent verification.
  - **Open Roll-Call Ballot:** records organization and representative name in public minutes after closing.
  - Deterministic state machine (`DRAFT → OPEN ⇌ PAUSED → CLOSED → ARCHIVED`), idempotent voting API, sealed results during voting, projector mode.
- **Bilingual UI (EL / EN):** Greek (`el`) default with an inline SVG flag switcher (`EL` / `EN`) on **every** page (`/lang?set=el|en`); selection persists for the entire session and resets to Greek after session timeout.
- **Security, Password Change & Remember Me:** Logged-in `/auth/change-password` (verifies current password and revokes persistent tokens), 30-day split-token `CONVOTA_REMEMBER` cookie (SHA-256 stored, rotated on reuse, deleted on `/logout`), Argon2id hashing, CSP nonces, CSRF defense, rate limiting, `mail.log` secret redaction, tamper-evident SHA-256 `audit_logs` chain.
- **Smart CSV Import/Export:** detects identical rows, highlights cross-organization conflicts in red, signs preview payloads with HMAC-SHA256.
- **M2M / Mobile REST API (`/api/*`):** Bearer tokens (`POST /api/login`, `/logout`, `/me`, `/meetings`, `/proposals`, `/presence`, `/quorum`, `/voting-status`, `/vote`, `/results`). See [`documentation/API_M2M.md`](documentation/API_M2M.md).

### Quickstart & CLI Database Reset
```bash
# Local dev server
cd convota
php -S 0.0.0.0:8000 -t public/

# Factory reset database (CLI only — wipes ALL data, creates ONLY admin)
php scripts/init_db.php --confirm \
  --admin-email="admin@my-org.gr" \
  --admin-password="<STRONG_PASSWORD>"

# Run full automated test suite (9 phases)
MAIL_DRIVER=log php tests/run_all_tests.php
```

> **Test Credentials & Secrets:** Real passwords (`$CONVOTA_ADMIN_PASSWORD`, `$CONVOTA_MEMBER_PASSWORD`) and `$CONVOTA_APP_KEY` are never committed to Git; they live in `.secrets.env` outside the web root (and git-ignored `config/config.local.php`). Approved test mailboxes: `adminconvota@email.vlsi.gr` (admin) and `convota@email.vlsi.gr` (president/members).

### Deployment (Any Subpath or Root Domain)
Convota works seamlessly under a root domain (`http://localhost:8000/`) or **any** arbitrary subpath (e.g. `/convota/` or `/mywebsites/theconvotasite/`):
- **Direct Apache / Nginx:** `App::detectBasePath()` auto-detects the subpath from `SCRIPT_NAME`. For guaranteed links in emails/CLI, explicitly set `APP_BASE_URL=/mywebsites/theconvotasite` (or `'app' => ['base_url' => 'https://example.org/mywebsites/theconvotasite']` in `config/config.local.php`).
- **Behind Nginx reverse proxy:** adapt [`config/convota.conf`](config/convota.conf) by replacing `/convota` with your target subpath (e.g. `location ^~ /mywebsites/theconvotasite/` and `proxy_set_header X-Forwarded-Prefix /mywebsites/theconvotasite;`).
- **Permissions & mail:** set `data/` to `2770 www-data:www-data`, DB `0660`, `mail.log` `0600`, `config/config.local.php` `0640 root:www-data`, and optionally override `MAIL_FROM_ADDRESS` / `MAIL_FROM_NAME`.

### Public Documentation
- Members Guide (Greek): [`documentation/ODIGOS_MELON_EL.md`](documentation/ODIGOS_MELON_EL.md) · [`documentation/ODIGOS_MELON_EL.pdf`](documentation/ODIGOS_MELON_EL.pdf)
- Administrators Guide (Greek): [`documentation/ODIGOS_DIACHEIRISTON_EL.md`](documentation/ODIGOS_DIACHEIRISTON_EL.md) · [`documentation/ODIGOS_DIACHEIRISTON_EL.pdf`](documentation/ODIGOS_DIACHEIRISTON_EL.pdf)
- M2M / Mobile API: [`documentation/API_M2M.md`](documentation/API_M2M.md)

### Author & License
**Idea, Architecture and Implementation:** Minas Dasygenis, Associate Professor, Department of Electrical and Computer Engineering, University of Western Macedonia  
Laboratory of Robotics, Embedded and Integrated Systems (ROBIS)  
<http://arch.ece.uowm.gr>

**License:** **GNU Affero General Public License v3.0 (`AGPL-3.0-or-later`)** — free copyleft software specifically covering network server use. See [`LICENSE`](LICENSE) and [`NOTICE`](NOTICE).
