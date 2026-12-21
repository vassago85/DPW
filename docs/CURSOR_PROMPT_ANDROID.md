# DPW Android app: Cursor build prompt

This file builds the DPW Android app that auditors and inspectors use on site, with no signal. Use it the same way as the web prompt:

1. Paste **Part A (master prompt)** once at the start of a new Cursor chat.
2. Paste one **phase prompt** from Part C at a time. Build, run tests, check the acceptance list, commit, then move on. Start a fresh chat every two or three phases and paste Part A again.
3. Part B is the technical spec the phases refer to.

Build the web API phases W1 to W6 first (see `CURSOR_PROMPT_WEB.md`), or at least W6's contract, so the app has a real server to sync with. Until then, phases A1 to A6 run against a local fake server built from `docs/api/openapi.yaml`.

---

Extras after the January prototype (voice to text, quick capture, AAA escalation, year-on-year trends) are in `CURSOR_PROMPT_PHASE_EXTRAS.md`. Keep them out of these phases. QR tags were on the original list and dropped on 20 December 2026; see DECISIONS-LOG.

---

## Part A. Master prompt (paste first)

```text
You are building the DPW (Digital Plant Walk) Android app for Blue Consult's auditors, built by Charsley Digital. This repo is a monorepo:

  /web      Laravel web platform and API (built from docs/CURSOR_PROMPT_WEB.md)
  /android  the Android app (you are building this now)
  /docs     the spec. Read before you write code.

Read these files fully before any code and treat them as the source of truth:
  docs/DOMAIN.md                    domain, entities, numbering, sync rules, mark geometry, close-out
  docs/CURSOR_PROMPT_ANDROID.md     Part B is the technical spec for the app
  docs/api/openapi.yaml             the API contract
  docs/SCREENS.md                   every screen and its wireframe image
  docs/wireframes/png/app-*.png, mock-*.png and closeout-27-App-Closeout.png
  assets/brand/                     DPW logo files (use these, never redraw the logo)

Brand: navy #0B2545 (primary) and amber #F2A900 (accent). Launcher icon: an adaptive icon built from assets/brand/DPW_icon.svg (convert to a vector drawable foreground on a white background layer, plus a monochrome layer for themed icons). DPW_logo.svg on the sign in screen and the My audits header; DPW_logo_white.svg on navy backgrounds. Rating chip colours and photo mark colours (red, yellow, blue, white) are separate from the brand colours.

What the app must do: let an auditor download an audit before going on site, then work for days with no signal. Every finding, photo and mark is saved to the phone first. Sync runs by itself in the background when there is signal, even with the app closed. Nothing is ever lost, and nothing is overwritten silently.

Stack, always the latest stable versions at the time you set up (check, don't assume; never pin an older major):
  Kotlin (2.5.x at the time of writing), Jetpack Compose with Material 3 (Compose BOM), Android Gradle Plugin and Gradle latest stable, version catalog in gradle/libs.versions.toml
  KSP for code generation
  Room 3 (androidx.room3, 3.0.x stable at the time of writing; KSP only, SQLiteDriver based, coroutines first) for the local database
  SQLCipher for Android (4.18.0 or later, which supports Room 3) for database encryption, key held in Android Keystore
  WorkManager for background sync and uploads
  CameraX for photos
  Ktor client with kotlinx.serialization for the API (OkHttp engine)
  Hilt for dependency injection
  Navigation 3 for Compose if stable when you start, otherwise Navigation Compose
  DataStore for settings
  Google Tink for encrypting photo files at rest (androidx.security-crypto is deprecated; do not use it)
  Coil for image loading from local files
  JUnit 5 or kotlin.test, Turbine, MockK, Robolectric where useful, Compose UI tests, MockWebServer or a Ktor MockEngine for API tests

Rules for every change:
  1. Design standard: intuitive, simple and effective. Auditors use this on a plant floor, often wearing gloves, in poor light. Large tap targets (at least 48 dp), high contrast, one primary action per screen, short sentence case labels, no hidden gestures for important actions. When you add a feature, look again at the menus, the flow and the screens so the app never becomes a patchwork.
  2. Follow docs/wireframes for layout and wording. Mockups (mock-*.png) show the visual style; colours are placeholders until Blue Consult's branding arrives, so keep colours in one theme file.
  3. Offline first. Every user action writes to Room in one transaction together with its outbox op. No screen may wait on the network except Sign in and Download.
  4. The domain and sync logic live in pure Kotlin modules with no Android imports, so they can be shared with an iOS app later through Kotlin Multiplatform.
  5. Never block sign out, uninstall warnings or data wipe silently: tell the user what is still waiting to send.
  6. No audit content goes to any third-party service (no analytics, crash reporters with payloads, cloud photo backup). Disable Android auto backup for app data.
  7. No em dashes in UI text. Sentence case. South African English spelling.
  8. Write tests with each feature and keep them green before calling a phase done.

Work in small, reviewable commits. At the end of each phase list what you built, what is left, and anything that needs a decision, in docs/DECISIONS-LOG.md. Do not start the next phase until I paste it.
```

---

## Part B. Technical spec

### B1. Modules

```
/android
  app/                       Application, Hilt setup, navigation host, theme
  core/model/                pure Kotlin: entities as data classes, enums, ids (no Android)
  core/domain/               pure Kotlin: numbering, fractional positions, line numbering, rating comparison,
                             timeframe parsing, merge rules, op building (no Android)
  core/sync/                 pure Kotlin sync engine: outbox processing, push and pull orchestration,
                             conflict application, upload state machine (interfaces for storage and network)
  core/database/             Room 3 database, DAOs, entities, SQLCipher driver, migrations, implements core/sync storage interfaces
  core/network/              Ktor client, DTOs generated or hand-written from docs/api/openapi.yaml, auth and token rotation
  core/files/                photo file store with Tink encryption, thumbnails, EXIF
  core/security/             Keystore keys, device id, app lock, wipe
  core/ui/                   design system: theme, colours, typography, buttons, rating chips, sync pill, tree rows
  feature/auth/              sign in, two-factor step
  feature/audits/            my audits, download
  feature/tree/              areas, sub areas, items, add area/sub area/item
  feature/item/              capture an item, points, rating, units, carried item actions
  feature/phrases/           phrase picker with placeholders
  feature/camera/            CameraX capture
  feature/markup/            photo markup canvas
  feature/sync/              sync status screen
  feature/closeout/          close out an item (inspector)
  testing/                   fakes, fixtures loader for docs/fixtures
```

Package root: `za.co.charsleydigital.dpw` (change if Paul prefers another reverse domain; set once in A1). Application id the same.

### B2. Room schema (mirrors the API)

Create one Room entity per syncable table in `docs/DOMAIN.md` section 3 that the phone needs: tenants (current only), clients, sites, section_templates, units, audits, audit_sections, audit_members, areas, items, item_lines, photos, marks, ratings, standards, standard_clauses, phrases, phrase_placeholders, remediations, remediation_rounds, remediation_photos, inspections, sign_offs, subcontractors (read only).

Extra local columns on every syncable entity:

| Column | Purpose |
|---|---|
| server_version | last version seen from the server, 0 if never synced |
| local_dirty | true when local edits are not yet confirmed |
| deleted | local tombstone |

Local-only tables:

| Table | Fields |
|---|---|
| outbox_ops | op_id, entity, entity_id, action, fields_json (field to base and value), data_json, client_at, attempts, last_error, state (pending, sending, done, failed_permanent), result_json |
| photo_files | photo_id, local_path (encrypted), thumb_path, bytes, sha256, upload_id, received_bytes, upload_state (local_only, uploading, stored), wifi_only |
| sync_state | audit_section_id, cursor, last_push_at, last_pull_at, last_error |
| conflicts_local | entity, entity_id, field, my_value, server_value, status (waiting_for_reviewer, resolved) |
| renumber_notices | entity, entity_id, old_number, new_number, seen |

Rules:

- Every repository write (create, update field, delete) runs in one Room transaction that writes the entity and appends or merges an outbox op. When the same field of the same entity is edited twice before sending, keep the original `base` and update `value` in the existing pending op, so the server sees one change from the true starting value.
- Room 3 is coroutines first: DAO functions are `suspend` or return `Flow`.
- Database encryption: SQLCipher driver for Room 3 with a random 32 byte passphrase generated on first run, wrapped by an AES key in Android Keystore (no user authentication required for the key, so background sync works). Verify SQLCipher's Room 3 integration with a test that opens the database file without the key and fails.
- Schema export on, with migration tests from version 1.

### B3. Sync engine

Contract: `docs/api/openapi.yaml`. Rules: `docs/DOMAIN.md` section 5.

Order of one sync run for an audit section (`SyncWorker`, unique work per section, network constraint):

1. Push outbox ops in batches of up to 200, oldest first, creates before updates before deletes for the same entity, parents before children (areas, items, lines, photos metadata, marks, close-out records).
2. Apply each result:
   - `applied` or `duplicate`: mark op done, clear `local_dirty` when no other pending ops exist for that entity.
   - `renumbered`: update the local number, add a renumber notice ("Item number changed to 09 on sync").
   - `conflict`: keep the server's value locally (the server holds the current value), store both in `conflicts_local`, show "Someone else changed the rating too. Reviewer decides" on the item and on the sync screen.
   - `rejected`: `locked_published` marks the section read only on the phone; `forbidden`, `validation`, `not_found` mark the op `failed_permanent`, keep the local data, and show it on the sync screen with the reason.
3. Pull since the cursor, page until `has_more` is false. Upsert rows not dirty locally. For dirty rows, take server values only for fields with no pending op.
4. Queue photo uploads (separate `PhotoUploadWorker`, unique per photo, chained after the metadata for that photo is applied).
5. Save the new cursor and times.

Triggers: on app start, on resume, after every "Ready for review", when connectivity returns (WorkManager network constraint), and periodic every 30 minutes while there is pending work. "Try now" on the sync screen runs it immediately.

Uploads: resumable protocol in the API (create session, PUT chunks with `Upload-Offset`, GET status, complete with sha256). Chunk size from the server (default 2 MB). On restart, ask the server for `received_bytes` and continue. Optional "Photos on Wi-Fi only" (default on) uses an unmetered network constraint for uploads only; data still syncs on mobile data.

Auth during sync: the access token rotates on each successful sync (new token in a response header). Store tokens in encrypted DataStore keyed by Keystore. If the server returns `401 device_revoked` with `wipe: true`, run `WipeManager`: cancel work, delete the database, photo files, tokens and settings, then call `POST /devices/wipe-confirmed` if the network allows, and return to sign in with a message.

Expired token offline: the app keeps working offline. When online and the token is rejected (not revoked), ask the user to sign in again; the outbox stays and sends after sign in.

### B4. Download for offline use

`GET /audit-sections/{id}/bundle` (gzip JSON) loads structure, items, lines, photo metadata, marks, ratings, phrases, standards, members and last year's items. Then a `ThumbnailWorker` downloads thumbnails and previews for last year's photos so they show on site. Show progress and a clear "Ready for offline use" state. Warn if free storage is below 2 GB.

### B5. Camera and photo storage

- CameraX ImageCapture at the highest resolution the phone supports (cap the long side at 4000 px to control size), JPEG quality 90, tap to focus, flash toggle, torch for dark areas, volume key to capture.
- Save the original straight to app-private storage, encrypt with Tink streaming AEAD, keep a small unencrypted-in-memory thumbnail cache only.
- Record taken_at, optional GPS (ask for location permission once with a plain reason; the app works without it), width, height, sha256 of the original bytes.
- The original file is never changed. Marks are separate records.
- Last year's photo for the item shows beside the camera preview as a small overlay toggle, so the auditor can match the angle.

### B6. Markup canvas

Wireframes: `app-09-App-Markup.png`, `mock-24-Mock-Markup.png`. Geometry: `docs/DOMAIN.md` section 5.5.

- Compose `Canvas` over the photo, with pinch to zoom and pan (two fingers), and drawing with one finger.
- Tools: Arrow, Pin, Line, Circle, and numbered Point. Colours: red, yellow, blue, white. Outline: White (default), Black, Off.
- After drawing a mark, a panel asks "Which point does it show?" listing the item's points (number and short text) plus "+ New point". Picking one sets `line_id`; the mark then shows that point's current number in a badge. "+ New point" opens the phrase picker and links the new line.
- Tap a mark to select it: move, resize handles (circle), change colour, relink, delete. Undo and redo per editing session.
- Store geometry normalised to 0..1 of the original image after EXIF rotation. Use the shared fixtures in `docs/fixtures/marks.json` to test that the Compose renderer and the SVG renderers agree on badge positions and stroke widths.
- Renumbering: badges read the linked line's current position, so reordering points updates every badge immediately.

### B7. Screens

Map each screen to its wireframe in `docs/SCREENS.md`. Navigation graph:

```
Sign in -> My audits -> Areas (section) -> Area (sub areas and items) -> Sub area (items) -> Item
                                                                     Item -> Phrase picker
                                                                     Item -> Camera -> Markup
Any screen with the sync pill -> Sync status
My audits -> Close-out list (if the user is an inspector and close-out is on) -> Close out an item
```

| Screen | Wireframe | Key behaviour |
|---|---|---|
| Sign in | app-01-App-SignIn | Email, password, then 6 digit code if the account has 2FA. Registers the device. Explains that the phone is registered and can be wiped if lost |
| My audits | app-02-App-Audits, mock-21 | Audits assigned to me, "On this phone" or "Not downloaded", "You lead", progress ("64 of 192 items done"), last sync, Download for offline use |
| Areas | app-03-App-Areas, mock-22 | Search, area rows with sub area and item counts and done count, "+ Add area" |
| Add area, sub area or item | app-04-App-AddArea | Segmented choice Area / Sub area / Item, number (prefilled next free), name, units it covers (optional), "Put under" for sub areas |
| Area with sub areas | app-05-App-Area | Sub area rows with counts and progress, items directly in the area, "+ Sub area", "+ Item" |
| Sub area with items | app-06-App-SubArea | Tabs To check / Done, item cards with last year's text, "Carried from 2024", rating chip, "+ Add item" |
| Capture an item | app-07-App-Item, mock-23 | Keep / Update / Close as fixed for carried items, units grid (tap to toggle, "All"), points list with numbers and colour dots matching marks, "+ Add point", rating chips with last year's rating, photo strip, "+ Photo", last year's photo beside yours, Save, Ready for review |
| Pick a phrase | app-08-App-Phrases | Search, category tabs (Defect, Action, Recommendation, Standard), placeholder chips filled by tapping options (severity, member, years), marker colour for the point, "Type my own" |
| Mark up a photo | app-09-App-Markup, mock-24 | See B6 |
| Sync status | app-10-App-Sync, mock-25 | Online or "No signal" banner, "Everything is saved on this phone", Try now, Photos on Wi-Fi only switch, Waiting to send list with what each item holds, conflicts "Reviewer decides", renumber notices, last sync time, sign out blocked while anything waits |
| Close out an item | closeout-27-App-Closeout | Stepper (Finding, Fix, Work done, Inspect, Signed off), finding summary with rating, fix text and due date, subcontractor, date completed, before and after photos, "+ Photo of the work", inspection note, Not accepted / Accept, note that the choice emails the subcontractor and site engineer |

The sync pill ("3 to sync") is in every screen header and opens Sync status.

### B8. Behaviour details

- Carried items: "Keep" sets carry_status kept with no other changes; "Update" lets the auditor edit and sets updated; "Close as fixed" sets closed_fixed and asks for an optional photo. Uncarried new items are new.
- Ready for review is per item. Validation before it: a rating, at least one point, and a photo if the rating needs one (from ratings.needs_photo). Show what is missing in plain words.
- Assigned areas: editing in an area assigned to someone else shows a one-line warning, never a block.
- General arrangement photos can be taken on an area or sub area, with no rating.
- Phrases with placeholders: `{severity} corrosion of {member}.` shows chips; the finished line stores plain text plus the phrase id for usage counts.
- Units: an item defaults to the units of its area if set, else none; "All" selects every unit.
- Accessibility: TalkBack labels on every control, dynamic text sizes up to 130 percent without layout breaks.

### B9. Security on the phone

- Sign in only online; then work offline on the stored token.
- Database encrypted with SQLCipher (key wrapped by Keystore); photo files encrypted with Tink; tokens in encrypted DataStore.
- `android:allowBackup="false"` and data extraction rules that exclude everything.
- Optional app lock (biometric or device PIN through BiometricPrompt with device credential) on open and after 15 minutes in the background. Off by default until Blue Consult decides; make it a tenant setting sent in the bundle.
- Optional offline limit: if the phone has not reached the server for N days (tenant setting, off by default), lock the app until it syncs.
- Remote wipe on `device_revoked` as in B3.
- Network: TLS only, no cleartext, certificate pinning off by default (document how to turn it on once the production certificate chain is known).
- Screenshots allowed (auditors may need them); add a tenant setting to set FLAG_SECURE if Blue Consult wants it.
- Minimum Android version: API 29 (Android 10) proposed, because file-based encryption is mandatory from Android 10. Confirm against Blue Consult's phones.

### B10. Testing

- Pure Kotlin unit tests in core/domain and core/sync: numbering, fractional positions (shared fixtures `docs/fixtures/fractional-index.json`), line numbering after reorder, base and value merging in the outbox, result handling for every op result, conflict storage, renumber notices, rating comparison, timeframe parsing.
- Database tests: transactions write entity and outbox together; encryption test; migration tests.
- Network tests: every endpoint against a mock engine using example payloads from `docs/api/openapi.yaml`; token rotation; device_revoked triggers wipe.
- Worker tests (WorkManager test helpers): sync order, retry with backoff, Wi-Fi only uploads, resume after process death.
- Compose UI tests for: capture an item, add a point from a phrase, mark up a photo and link to a point, sync screen states.
- End-to-end with the staging server: the seven sync scenarios in the web prompt (B13), run with two emulators.
- Field test (manual, before the pilot): a full walkdown of one area in flight mode for a day, then sync; nothing lost, all photos stored with matching sha256.

---

## Part C. Phase prompts (paste one at a time)

### Phase A1. Project setup and design system

```text
Phase A1: project setup for /android. Read docs/DOMAIN.md and Part B of docs/CURSOR_PROMPT_ANDROID.md (B1, B9).
1. Create the Android project in /android with the module layout in B1, a version catalog, Kotlin and every library at the latest stable versions (check them now and record them in docs/DECISIONS-LOG.md).
2. Hilt, KSP, Compose with Material 3, Navigation (Navigation 3 if stable), DataStore.
3. Adaptive launcher icon from assets/brand/DPW_icon.svg (foreground vector drawable, white background, monochrome layer), app name "DPW".
4. core/ui design system: theme with brand navy #0B2545 and amber #F2A900 in one file, light theme first, typography, large buttons (48 dp minimum), rating chips (AAA, A, B, OK with configurable colours), the sync pill, tree rows, segmented buttons. Use the mockups in docs/wireframes/png/mock-*.png for style.
5. allowBackup false, data extraction rules, no cleartext traffic.
6. GitHub Actions: build, unit tests, lint.
Stop when the app launches to a placeholder screen using the design system and CI is green.
```

Acceptance:
- [ ] Module layout matches B1; core/model, core/domain and core/sync have no Android dependencies.
- [ ] Versions are the latest stable and recorded.
- [ ] Design system components render in a preview catalogue screen.
- [ ] The launcher icon shows the DPW mark correctly as round, square and themed icons.

### Phase A2. Domain and database

```text
Phase A2: domain and database. Read docs/DOMAIN.md sections 2, 3 and 5 and Part B section B2.
1. core/model data classes and enums for every entity the phone uses.
2. core/domain: numbering (next free, proposed numbers), fractional positions with tests from docs/fixtures/fractional-index.json, line numbering from positions, rating comparison, timeframe parsing ("within 3 years", "within 6 - 10 years").
3. core/database: Room 3 entities and DAOs, local-only tables, SQLCipher driver with Keystore-wrapped key, schema export, migration test scaffold.
4. Repositories that write entity plus outbox op in one transaction, merging repeated edits of the same field into one pending op with the original base.
Stop when unit and database tests pass, including the encryption test.
```

Acceptance:
- [ ] Editing the same field three times offline leaves one pending op with the first base and the last value.
- [ ] Opening the database file without the key fails.
- [ ] Line numbers update after a reorder with no writes to other lines.

### Phase A3. Network, sign in and download

```text
Phase A3: API client, sign in, my audits and download. Read docs/api/openapi.yaml and Part B sections B3 (auth part), B4, B7 (Sign in, My audits), and docs/wireframes/png/app-01-App-SignIn.png, app-02-App-Audits.png.
1. core/network with Ktor and kotlinx.serialization: DTOs for every endpoint in openapi.yaml, auth header, token rotation from the response header, error mapping including device_revoked.
2. Sign in screen with the two-factor step and device registration.
3. My audits screen with download for offline use, progress, storage check, "Ready for offline use".
4. Bundle import into Room in one transaction; thumbnail and preview download worker for last year's photos.
5. WipeManager and its test.
Stop when the app signs in to the staging or mock server, downloads the demo section and shows it offline in flight mode.
```

Acceptance:
- [ ] Sign in works with and without 2FA.
- [ ] The demo section downloads and is fully browsable in flight mode.
- [ ] A revoked device wipes all local data and returns to sign in.

### Phase A4. Structure and item capture

```text
Phase A4: the capture flow without photos. Read Part B sections B7 and B8 and the wireframes app-03 to app-08 and mock-22, mock-23.
1. Areas, Area with sub areas, Sub area with items, Add area/sub area/item (one sub area level only).
2. Capture an item: carried item actions (Keep, Update, Close as fixed), units grid, points list with reorder, rating chips with last year's rating, Save, Ready for review with validation messages.
3. Phrase picker with categories, search, placeholder chips and "Type my own".
4. Assigned area warning.
Every action writes to Room and the outbox; nothing waits on the network.
Stop when an auditor can capture ten items across new and carried ones in flight mode.
```

Acceptance:
- [ ] Every screen matches its wireframe in docs/SCREENS.md.
- [ ] A new item proposes the next free number in its parent.
- [ ] Ready for review lists what is missing in plain words.
- [ ] All work survives killing the app and restarting the phone.

### Phase A5. Camera and markup

```text
Phase A5: camera and photo markup. Read Part B sections B5 and B6, docs/DOMAIN.md section 5.5, and the wireframes app-09-App-Markup.png and mock-24-Mock-Markup.png.
1. CameraX capture into encrypted app-private storage with metadata and sha256, last year's photo overlay toggle, general arrangement photos on areas and sub areas.
2. Markup canvas: arrow, pin, line, circle, numbered point; colours red, yellow, blue, white; outline white (default), black, off; link each mark to a point or create a new point; select, move, resize, relink, delete; undo and redo; zoom and pan.
3. Badges show the linked point's current number and update on reorder.
4. Shared fixture tests from docs/fixtures/marks.json.
Stop when photos with marks render identically on the phone and in the web SVG for the fixtures.
```

Acceptance:
- [ ] The original photo file is never modified.
- [ ] Reordering points renumbers every badge immediately.
- [ ] Fixture tests pass for every shape, colour and outline.

### Phase A6. Sync engine and sync screen

```text
Phase A6: background sync. Read docs/DOMAIN.md section 5 and Part B section B3, and the wireframes app-10-App-Sync.png and mock-25-Mock-Sync.png.
1. core/sync engine: push in order and batches, result handling (applied, duplicate, conflict, renumbered, rejected), pull with cursor paging and dirty-field protection.
2. SyncWorker and PhotoUploadWorker with resumable chunked upload, Wi-Fi only option for photos, backoff, unique work, triggers listed in B3.
3. Sync status screen and the sync pill count on every screen; sign out blocked while anything waits.
4. Conflict and renumber messages on the item and the sync screen.
5. Run the seven sync scenarios from CURSOR_PROMPT_WEB.md B13 against staging with two emulators.
Stop when all seven scenarios pass and a dropped upload resumes.
```

Acceptance:
- [ ] Turning flight mode off sends everything without opening the app.
- [ ] A conflict shows "Reviewer decides" and resolves on the phone after the reviewer picks on the web.
- [ ] A renumbered item shows the new number and a notice.
- [ ] Killing the app mid-upload resumes from the server's received bytes.

### Phase A7. Close-out on the phone

```text
Phase A7: close out an item. Read docs/DOMAIN.md section 3.6 and the wireframe closeout-27-App-Closeout.png.
1. Close-out list for inspectors: findings with status and due date, filters (needs inspection, not accepted, overdue).
2. Close out an item screen: stepper, finding summary, fix, subcontractor, date completed, before (last audit photo with marks) and after photos, photo of the work with markup, inspection note, Accept / Not accepted.
3. All through Room and the outbox; synced with the same engine.
Stop when a finding goes through not accepted then accepted offline, syncs, and the web tracker shows both rounds and the emails sent.
```

Acceptance:
- [ ] Accept and Not accepted work offline and sync later in the right order.
- [ ] Photos of completed work upload with the same resumable protocol.

### Phase A8. Security options and hardening

```text
Phase A8: security options and hardening. Read Part B section B9.
1. Tenant settings from the bundle: app lock (biometric or device credential), offline limit in days, FLAG_SECURE.
2. Review all storage: database, photo files, tokens, logs (no audit content in logs).
3. Certificate pinning switch, documented.
4. Storage warnings, low battery behaviour (sync continues, uploads pause below 15 percent unless charging).
Stop when a security checklist in docs/DECISIONS-LOG.md is complete.
```

Acceptance:
- [ ] No audit data is readable from adb backup or from the app's files without the keys.
- [ ] App lock and offline limit work when switched on.

### Phase A9. Pilot readiness

```text
Phase A9: pilot readiness. Walk every screen against docs/wireframes and docs/SCREENS.md and fix gaps. Check the design standard (intuitive, simple and effective): count taps for capturing a carried item, a new item with a photo and two marks, and a close-out inspection, and remove every step that is not needed. Test on the oldest phone Blue Consult uses. Do the full day flight mode walkdown test. Write docs/USER-GUIDE-APP.md (short, with screenshots). Build a signed release for internal distribution.
```

Acceptance:
- [ ] Every app screen in SCREENS.md exists and matches its wireframe or has a logged reason.
- [ ] The flight mode walkdown loses nothing.
- [ ] A signed release build installs on Blue Consult's phones.
