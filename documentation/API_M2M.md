<table border="0" cellpadding="6" cellspacing="0" width="100%">
<tr>
<td width="23%" align="left" valign="middle" style="border-bottom:1.5pt solid #1e3a8a;"><img src="images/convota_logo_guide.png" alt="Λογότυπο Convota" width="116" /></td>
<td width="77%" valign="middle" style="border-bottom:1.5pt solid #1e3a8a;">
<b style="font-size:14.5pt;color:#1e3a8a;">Convota — Τεκμηρίωση API (Machine-to-Machine &amp; Mobile Apps)</b><br/>
<span style="font-size:9.5pt;"><b>Έκδοση API:</b> 1.8.1 · <b>Μορφή:</b> JSON (UTF-8), ώρες σε 24ωρη μορφή (UTC / HH:mm:ss)<br/>
<b>Base URL (παραγωγή):</b> https://arch.ece.uowm.gr/convota · <b>Τοπικά:</b> http://10.100.8.102/convota<br/>
<b>Δημιουργός:</b> Μηνάς Δασυγένης, Αν. Καθηγητής, Τμήμα Ηλεκτρολόγων Μηχανικών και Μηχανικών Υπολογιστών, Πανεπιστήμιο Δυτικής Μακεδονίας<br/>
Εργαστήριο Ρομποτικής, Ενσωματωμένων και Ολοκληρωμένων Συστημάτων · http://arch.ece.uowm.gr</span>
</td>
</tr>
</table>

Η διεπαφή API επιτρέπει σε εφαρμογές κινητού (Android / iOS), desktop clients ή scripts αυτοματισμού (M2M) να συνδέονται, να βλέπουν συνεδριάσεις και απαρτία, να δηλώνουν παρουσία και να ψηφίζουν με ασφάλεια.

> **Σημαντικό (Bot-trap):** Κάθε αυτοματοποιημένο script προς `arch.ece.uowm.gr` πρέπει να στέλνει **δικό του `User-Agent`** (π.χ. `ConvotaMobile/1.0`), όχι το προεπιλεγμένο `Python-urllib` / `python-requests`.

---

## 1. Τρόποι Ταυτοποίησης (Authentication)

Τα endpoints του `/api/*` δέχονται **έναν** από τους παρακάτω 3 τρόπους:

| Τρόπος | Header / Μηχανισμός | Ιδανικό για | CSRF |
|---|---|---|---|
| **Bearer Token** *(προτεινόμενο για Mobile)* | `Authorization: Bearer cvt_...` | Android/iOS apps, M2M clients | Εξαιρείται |
| **Κοινός Κωδικός Φορέα** | `X-Organization-Key: convota_...` | Ενσωματωμένες υπηρεσίες φορέα | Εξαιρείται |
| **Browser Session Cookie** | `Cookie: CONVOTA_SESSID=...` (+ `CONVOTA_REMEMBER` προαιρετικά) | Web UI / AJAX polling | Απαιτείται `X-CSRF-Token` στα POST |

---

## 2. Επισκόπηση Endpoints

| Μέθοδος | Διαδρομή | Αυθεντικοποίηση | Περιγραφή |
|---|---|---|---|
| `POST` | `/api/login` | Δημόσιο | Σύνδεση με email/κωδικό & έκδοση Bearer token (30 ημέρες) |
| `POST` | `/api/logout` | Bearer / Session | Ανάκληση Bearer token & διαγραφή Remember Me cookie |
| `GET` | `/api/me` | Bearer / Org Key / Session | Στοιχεία χρήστη, φορέα & **συνολική βαρύτητα ψήφου (με εξουσιοδοτήσεις)** |
| `GET` | `/api/meetings` | Δημόσιο (ή authenticated) | Λίστα συνεδριάσεων με τρέχουσα απαρτία |
| `GET` | `/api/quorum?meeting_id=ID` | Δημόσιο | Ζωντανή κατάσταση απαρτίας (συμπεριλαμβάνει εξουσιοδοτήσεις) |
| `POST` | `/api/presence` | Bearer / Org Key / Session | Δήλωση παρουσίας φορέα & ορισμός εκπροσώπου |
| `GET` | `/api/proposals[?status=open&meeting_id=ID]` | Προαιρετική | Λίστα ψηφοφοριών με επιλογές & `has_voted` για τον φορέα |
| `GET` | `/api/voting-status?proposal_id=ID` | Δημόσιο | Ζωντανή συμμετοχή (χωρίς αποκάλυψη επιλογών!) |
| `POST` | `/api/vote` | Bearer / Org Key / Session | **Idempotent** υποβολή ψήφου (υποστηρίζει εξουσιοδοτήσεις) |
| `GET` | `/api/results?proposal_id=ID` | Δημόσιο (μόνο μετά τη λήξη) | Πιστοποιημένα αποτελέσματα (σφραγισμένα όσο είναι ανοιχτή) |

---

## 3. Αναλυτικά Παραδείγματα (`curl`)

### 3.1 Σύνδεση & Λήψη Bearer Token (`POST /api/login`)
```bash
curl -sS -A "ConvotaMobile/1.0" \
  -X POST "https://arch.ece.uowm.gr/convota/api/login" \
  -H "Content-Type: application/json" \
  -d '{
    "email": "convota@email.vlsi.gr",
    "password": "<PASSWORD>",
    "device_name": "android-pixel"
  }'
```
Απάντηση (`200 OK`):
```json
{
  "success": true,
  "token": "cvt_<64_hex_chars>",
  "token_type": "Bearer",
  "expires_in": 2592000,
  "user": {
    "id": 2,
    "email": "convota@email.vlsi.gr",
    "name": "Minas Dasygenis",
    "system_role": "president",
    "organization_id": 1,
    "organization_name": "University of Western Macedonia"
  }
}
```

### 3.2 Έλεγχος ταυτότητας & εξουσιοδοτήσεων (`GET /api/me`)
```bash
curl -sS -A "ConvotaMobile/1.0" \
  -H "Authorization: Bearer $TOKEN" \
  "https://arch.ece.uowm.gr/convota/api/me"
```
Επιστρέφει επίσης το πεδίο `effective_weight`:
- `own_weight`: ίδια βαρύτητα ψήφου
- `proxy_weight`: άθροισμα ενεργών εισερχόμενων εξουσιοδοτήσεων
- `total_weight`: τελική βαρύτητα ψήφου (`own_weight + proxy_weight`)
- `incoming_proxies`: πίνακας με τους φορείς που έχουν εξουσιοδοτήσει τον τρέχοντα φορέα

### 3.3 Λίστα συνεδριάσεων & απαρτία
```bash
curl -sS -A "ConvotaMobile/1.0" "https://arch.ece.uowm.gr/convota/api/meetings"
curl -sS -A "ConvotaMobile/1.0" "https://arch.ece.uowm.gr/convota/api/quorum?meeting_id=1"
```

### 3.4 Δήλωση παρουσίας (`POST /api/presence`)
```bash
curl -sS -A "ConvotaMobile/1.0" \
  -X POST "https://arch.ece.uowm.gr/convota/api/presence" \
  -H "Authorization: Bearer $TOKEN" \
  -H "Content-Type: application/json" \
  -d '{
    "meeting_id": 1
  }'
```
*(Ο `admin` / `president` μπορεί προαιρετικά να περάσει `organization_id` και `representative_user_id` για καταγραφή παρουσίας άλλου φορέα.)*

### 3.5 Προβολή ανοιχτών ψηφοφοριών (`GET /api/proposals?status=open`)
```bash
curl -sS -A "ConvotaMobile/1.0" \
  -H "Authorization: Bearer $TOKEN" \
  "https://arch.ece.uowm.gr/convota/api/proposals?status=open"
```

### 3.6 Υποβολή ψήφου (`POST /api/vote` — Idempotent)
Στείλτε **ένα μοναδικό `idempotency_key`** (π.χ. UUID) σε κάθε προσπάθεια ψηφοφορίας. Αν διακοπεί το δίκτυο και η εφαρμογή ξαναστείλει το ίδιο αίτημα με το ίδιο key, ο server επιστρέφει ασφαλή επιβεβαίωση χωρίς διπλή καταχώρηση (`idempotent_replay: true`).

```bash
curl -sS -A "ConvotaMobile/1.0" \
  -X POST "https://arch.ece.uowm.gr/convota/api/vote" \
  -H "Authorization: Bearer $TOKEN" \
  -H "Content-Type: application/json" \
  -d '{
    "proposal_id": 2,
    "option_id": 4,
    "idempotency_key": "mobile-550e8400-e29b-41d4-a716-446655440000"
  }'
```
Απάντηση (`200 OK`):
```json
{
  "success": true,
  "data": {
    "success": true,
    "idempotent_replay": false,
    "message": "Your vote has been securely recorded.",
    "receipt_hash": "<sha256_hash_for_secret_ballots>",
    "is_secret": true,
    "own_weight": 1,
    "proxy_weight": 0,
    "total_weight": 1,
    "proxy_count": 0,
    "proxied_organizations": []
  }
}
```
> **Εξουσιοδοτήσεις:** Αν ο χρήστης έχει ενεργές εξουσιοδοτήσεις από άλλους φορείς, το `POST /api/vote` προσθέτει αυτόματα τη βαρύτητά τους, κλειδώνει τους εκπροσωπούμενους φορείς ώστε να μην διπλοψηφίσουν, και στέλνει email **επιβεβαίωσης συμμετοχής μόνο** (χωρίς την επιλογή ψήφου) σε όλα τα ενεργά μέλη των εξουσιοδοτούντων φορέων.

### 3.7 Επαλήθευση αποτελεσμάτων & απόδειξης
```bash
# Αποτελέσματα (μόνο αφού κλείσει η ψηφοφορία)
curl -sS -A "ConvotaMobile/1.0" \
  "https://arch.ece.uowm.gr/convota/api/results?proposal_id=2"
```
Η επαλήθευση απόδειξης μυστικής ψήφου γίνεται επίσης στον πίνακα:
`https://arch.ece.uowm.gr/convota/proposals/verify-receipt?proposal_id=<ID>&receipt_hash=<HASH>`

### 3.8 Αποσύνδεση (`POST /api/logout`)
```bash
curl -sS -A "ConvotaMobile/1.0" \
  -X POST "https://arch.ece.uowm.gr/convota/api/logout" \
  -H "Authorization: Bearer $TOKEN"
```

---

## 4. Ελάχιστο παράδειγμα Python (Mobile/M2M client)

```python
import uuid
import requests

BASE = "https://arch.ece.uowm.gr/convota"
HEADERS = {"User-Agent": "ConvotaClient/1.0 (ROBIS M2M)"}

# 1. Login
r = requests.post(f"{BASE}/api/login", headers=HEADERS, json={
    "email": "convota@email.vlsi.gr",
    "password": "<PASSWORD>",
    "device_name": "python-demo",
}, timeout=(10, 30))
r.raise_for_status()
token = r.json()["token"]
auth = {**HEADERS, "Authorization": f"Bearer {token}"}

# 2. Check open proposals
props = requests.get(f"{BASE}/api/proposals?status=open", headers=auth, timeout=(10, 30)).json()["proposals"]
if props:
    p = props[0]
    first_opt_id = p["options"][0]["id"]
    # 3. Cast vote (idempotent)
    vote = requests.post(f"{BASE}/api/vote", headers=auth, json={
        "proposal_id": p["id"],
        "option_id": first_opt_id,
        "idempotency_key": str(uuid.uuid4()),
    }, timeout=(10, 30)).json()
    print("Vote result:", vote)

# 4. Logout & revoke token
requests.post(f"{BASE}/api/logout", headers=auth, timeout=(10, 30))
```

---

## 5. Κωδικοί Σφάλματος HTTP

| Κωδικός | Σημασία |
|---|---|
| `200` | Επιτυχία (`success: true`) |
| `400` | Λείπουν υποχρεωτικές παράμετροι (`meeting_id`, `proposal_id`, `option_id`, ...) |
| `401` | Μη έγκυρο ή ληγμένο token / διαπιστευτήρια |
| `403` | Δεν επιτρέπεται (π.χ. σφραγισμένα αποτελέσματα όσο η ψηφοφορία είναι ανοιχτή, ή CSRF σε session cookie POST) |
| `404` | Δεν βρέθηκε το endpoint ή η συνεδρίαση/ψηφοφορία |
| `422` | Παραβίαση κανόνα συνέλευσης (π.χ. διπλή ψήφος, παρατηρητής, ενεργή εξερχόμενη εξουσιοδότηση, κλειστή ψηφοφορία) |

---

## 6. Κανόνες Ασφαλείας για Developers
1. **Αποθηκεύετε το Bearer token** μόνο σε ασφαλή αποθήκευση συσκευής (Android Keystore / iOS Keychain) — ποτέ σε plaintext logs.
2. **Πάντα HTTPS** σε παραγωγή.
3. **Κάνετε πάντα `POST /api/logout`** κατά την έξοδο ώστε να διαγραφεί το token από τη βάση.
4. **Μην χρησιμοποιείτε ποτέ** fake domains (π.χ. `@example.com`) σε δοκιμές.
5. **Άδεια χρήσης:** GNU Affero General Public License v3.0 (`AGPL-3.0-or-later`) — βλ. `LICENSE` και `NOTICE` (**Μηνάς Δασυγένης, ΤΗΜΜΥ, Πανεπιστήμιο Δυτικής Μακεδονίας**).
