# Specifica: Sistema di Colloqui

**Data:** 2026-06-24
**Stack:** Laravel 12, Filament v5, Google Calendar API (OAuth2)

---

## Obiettivo

Permettere al recruiter di invitare un candidato a un colloquio direttamente dal pannello, inviando una mail con un link personale per prenotare uno slot libero dal suo Google Calendar. Il sistema traccia lo stato del colloquio fino alla presenza del candidato.

---

## Stati del ciclo di vita

```
[nessuno] → invitato → prenotato → presentato
```

| Stato | Trigger | Visualizzazione nella riga candidato |
|---|---|---|
| — | — | Pulsante "Invita a colloquio" |
| `invitato` | Recruiter invia invito | Badge arancione "In attesa" |
| `prenotato` | Candidato sceglie slot | Badge verde "Prenotato" |
| `presentato` | Recruiter segna manualmente | Badge blu "Presentato" |

---

## Modello dati

### Nuova tabella `colloqui`

| Campo | Tipo | Note |
|---|---|---|
| `id` | BIGINT PK auto-increment | |
| `id_candidato` | INT UNSIGNED FK → candidati | |
| `invitato_da` | BIGINT FK → users | Recruiter che ha inviato l'invito |
| `token` | VARCHAR(64) UNIQUE | URL di prenotazione personale |
| `stato` | ENUM(`invitato`, `prenotato`, `presentato`) | Default: `invitato` |
| `slot_data` | DATE nullable | Valorizzato alla prenotazione |
| `slot_ora` | TIME nullable | Valorizzato alla prenotazione |
| `google_event_id` | VARCHAR(255) nullable | ID evento Google Calendar |
| `token_scade_il` | DATE | 5 gg lavorativi dall'invio |
| `inviato_il` | TIMESTAMP | |
| `prenotato_il` | TIMESTAMP nullable | |
| `created_at` / `updated_at` | TIMESTAMP | |

### Modifiche a `users`

| Campo | Tipo | Note |
|---|---|---|
| `google_access_token` | TEXT nullable | Cifrato a riposo |
| `google_refresh_token` | TEXT nullable | Cifrato a riposo |
| `google_token_expires_at` | TIMESTAMP nullable | |

---

## Componenti

### 1. InvitaAColloquioAction (Filament Table Action)

- Posizione: riga candidato in `CandidatosTable`, accanto a "Visualizza"
- Pre-condizione: il recruiter autenticato deve avere Google Calendar collegato; se non ce l'ha, mostra avviso con link a "Connetti Google Calendar"
- Al click:
  1. Genera token univoco (64 char, `Str::random`)
  2. Calcola `token_scade_il` = oggi + 5 gg lavorativi
  3. Crea record `Colloquio` con `stato = invitato`
  4. Invia email al candidato (vedi §Email)
- Quando `stato = invitato` o `prenotato`: il pulsante è sostituito da badge non cliccabile
- Il recruiter può "Reinviare invito" dal `ColloquioResource` (genera nuovo token, invalida il precedente)

### 2. ColloquioResource (Filament Resource)

- Voce "Colloqui" nella sidebar sinistra
- Lista tutti i record `colloqui` con: nome candidato, email, stato (badge colorato), slot prenotato, recruiter
- Filtri: per stato, per recruiter
- Ricerca: per nome/cognome/email candidato
- Azioni per riga:
  - **"Segna come Presentato"** — disponibile solo su `stato = prenotato`; porta stato a `presentato`
  - **"Reinvia invito"** — disponibile su `stato = invitato` (token scaduto o su richiesta); genera nuovo token, invia nuova email
  - **"Visualizza candidato"** — link alla scheda candidato

### 3. Pagina di prenotazione pubblica

- Route: `GET /prenota/{token}` — nessuna autenticazione richiesta
- Flusso:
  1. Verifica token: esiste, non scaduto, stato = `invitato`; altrimenti mostra errore descrittivo
  2. Legge `freebusy` Google Calendar API del recruiter per i prossimi 5 gg lavorativi (lun-ven, 08:00-18:00 nel timezone configurato in `config('app.timezone')`)
  3. Genera slot da 1 ora escludendo i periodi occupati
  4. Mostra lista slot disponibili (data, ora)
  5. Candidato seleziona slot → `POST /prenota/{token}`
  6. Re-verifica disponibilità slot (anti race-condition)
  7. Crea evento Google Calendar con: titolo "Colloquio – [Nome Candidato]", descrizione con email candidato, durata 1 ora, invitati: recruiter + email candidato
  8. Aggiorna `Colloquio`: `stato = prenotato`, `slot_data`, `slot_ora`, `google_event_id`, `prenotato_il`
  9. Notifica recruiter (email + notifica Filament)
  10. Mostra pagina di conferma al candidato

### 4. GoogleCalendarService

Classe PHP che incapsula tutta la logica Google Calendar:

- `getAvailableSlots(User $recruiter, Carbon $from, Carbon $to, int $durationMinutes = 60): array` — chiama `freebusy`, restituisce slot liberi nel timezone dell'app
- `createEvent(User $recruiter, array $slotData, Candidato $candidato): string` — crea evento, restituisce `google_event_id`
- `refreshTokenIfNeeded(User $recruiter): void` — refresh automatico token scaduto
- `isConnected(User $recruiter): bool` — verifica presenza token valido

### 5. Pagina impostazioni Google Calendar (Filament)

- Accessibile dal profilo utente nel pannello
- Pulsante "Connetti Google Calendar" → avvia OAuth2 (redirect a Google)
- Dopo autorizzazione: salva `access_token`, `refresh_token`, `expires_at` sul `User`
- Se già connesso: mostra "Connesso come [email Google]" + pulsante "Disconnetti"

---

## Email al candidato

**Oggetto:** Invito a colloquio – [Nome Azienda]

**Contenuto:**
- Saluto personalizzato (se candidato non anonimo)
- Istruzioni per prenotare
- Pulsante CTA → `https://[dominio]/prenota/{token}`
- Nota che il link scade entro 5 giorni lavorativi
- Firma del recruiter

**Template:** Blade, inviata tramite Laravel Mail (driver configurato in `.env`)

---

## Notifica al recruiter (alla prenotazione)

- **Email:** "Il candidato [Nome] ha prenotato il colloquio per [data] alle [ora]"
- **Notifica Filament:** stessa informazione, visibile nel pannello con campanella

---

## Casi limite

| Scenario | Comportamento |
|---|---|
| Slot prenotato contemporaneamente da due candidati | Il secondo riceve "Slot non più disponibile" e vede la lista aggiornata |
| Token scaduto | Pagina mostra "Link scaduto. Contatta il recruiter." |
| Google Calendar disconnesso al momento dell'invito | Avviso nel pannello con link a "Riconnetti Google Calendar" |
| Refresh token revocato | Stesso avviso; i colloqui già prenotati non sono impattati |
| Candidato non prenota entro 5 gg | Nessuna azione automatica; recruiter vede "In attesa" e può reinviare |
| Candidato non si presenta | Recruiter non clicca "Presentato"; stato rimane "Prenotato" |

---

## Fuori scope (primo rilascio)

- Stato "Non presentato"
- Cancellazione colloquio da parte del candidato
- Reminder automatici pre-colloquio
- Colloqui multipli per lo stesso candidato (supportati dal modello dati ma non dall'UI)
- Selezione del calendario Google da usare (si usa il calendario primario)
