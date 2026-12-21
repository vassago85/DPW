# DPW web platform and API: Cursor build prompt

This file builds the DPW web platform and the API the Android app talks to. Use it in Cursor in this order:

1. Put `docs/` and `.cursor/rules/` from this pack in the repo root first.
2. Paste **Part A (master prompt)** once at the start of a new Cursor chat. It sets the context for everything after it.
3. Then paste one **phase prompt** from Part C at a time. Let Cursor finish, run the tests, check the acceptance list, commit, then move to the next phase. Start a fresh chat every two or three phases and paste Part A again.
4. Part B is the technical spec. The phase prompts point Cursor at the parts of Part B they need, so you don't paste Part B on its own.

Read alongside: `docs/DOMAIN.md` (the domain, data model and rules both apps share), `docs/api/openapi.yaml` (the API contract), `docs/SCREENS.md` and `docs/wireframes/` (every screen).

---

Extras after the January prototype (voice to text, quick capture, AAA escalation, year-on-year trends) are in `CURSOR_PROMPT_PHASE_EXTRAS.md`. Keep them out of these phases. QR tags were on the original list and dropped on 20 December 2026; see DECISIONS-LOG.

---

## Part A. Master prompt (paste first)

```text
You are building DPW (Digital Plant Walk), a structural safety and integrity audit platform for Blue Consult, built by Charsley Digital. This repo is a monorepo:

  /web      Laravel web platform and API (you are building this now)
  /android  Kotlin Android app (built separately from docs/CURSOR_PROMPT_ANDROID.md)
  /docs     The spec. Read before you write code.

Read these files fully before any code, and treat them as the source of truth:
  docs/DOMAIN.md                 domain, entities, numbering, sync rules, report layout, close-out, roles
  docs/CURSOR_PROMPT_WEB.md      Part B is the technical spec for the web
  docs/api/openapi.yaml          the API contract the phone depends on
  docs/SCREENS.md                every screen and the wireframe image for it
  docs/wireframes/png/web-*.png and closeout-*.png   the web screens
  assets/brand/                  DPW logo files (use these, never redraw the logo)

Brand: navy #0B2545 (primary) and amber #F2A900 (accent). DPW_logo.svg (colour) for the web header and sign in pages, DPW_logo_navy.svg for PDF and Word report headers and emails, DPW_logo_white.svg on dark backgrounds, DPW_icon.svg for the favicon. Set the Filament panel primary colour to the navy and use amber only for highlights. Ratings and photo mark colours are separate and must not reuse the brand amber for meaning. The tenant's own logo (Blue Consult) sits beside the DPW logo where the wireframes show "Logo".

Stack, always the latest stable versions at the time you install them (check, don't assume; never pin an older major):
  PHP: latest stable that every dependency supports (PHP 8.6 was released on 19 Nov 2026; fall back to 8.5 only if a required package does not yet support 8.6, and note it in docs/DECISIONS-LOG.md)
  Laravel: latest stable major (13.x at the time of writing)
  Filament: current major (5.x at the time of writing) for the staff panel
  Livewire: the major Filament requires (4.x)
  PostgreSQL: latest stable major your host offers
  Redis or Valkey for cache, queues and locks; Laravel Horizon for queues
  Laravel Sanctum for phone tokens
  Laravel Pennant for feature flags
  Gotenberg (Chromium) in Docker for PDF
  phpoffice/phpword for Word (.docx)
  S3-compatible object storage hosted in South Africa (MinIO in dev and, unless decided otherwise, in production)
  Mailgun for email
  Pest for tests, Larastan at max practical level, Laravel Pint

Rules that apply to every change:
  1. Design standard: intuitive, simple and effective. Every screen should be obvious to a site auditor or office reviewer on first use. When you add a feature, look again at the menus, the process and the user's path, and fix them so the product never becomes a patchwork. Prefer fewer menu items, clear labels in sentence case, one primary action per screen.
  2. Follow the wireframes in docs/wireframes for layout and wording. If you must deviate, write why in docs/DECISIONS-LOG.md.
  3. All data, photos, reports and backups stay in South Africa. Never add a third-party service that receives audit content (no external analytics, AI, error trackers with payloads, CDNs for private files).
  4. Every syncable table uses uuid primary keys made by the client or server, soft deletes, and the shared columns in DOMAIN.md section 3.
  5. Every change to audit data writes a change event (DOMAIN.md 3.5). Never write audit data without going through the domain services that log it.
  6. Every action checks permissions through a policy for that specific audit. No authorisation in Blade or Livewire alone.
  7. Published report versions never change. Corrections open a new revision.
  8. No prices anywhere.
  9. Write Pest tests with each feature. Keep the test suite green before you say a phase is done.
  10. No em dashes in UI text. Sentence case labels. British/South African spelling (colour, organisation).

Work in small, reviewable commits. At the end of each phase, list what you built, what you could not do, and anything that needs a decision. Do not start the next phase until I paste it.
```

---

## Part B. Technical spec

### B1. Repository layout

```
/web
  app/
    Domain/                 plain PHP domain services, no HTTP
      Audit/                AuditService, AreaService, ItemService, LineService, Numbering
      History/              ChangeLogger, ChainHasher, FieldHistory
      Sync/                 PushProcessor, PullBuilder, ConflictService, OpResult
      Photos/               PhotoStore, UploadSessionService, Renditions
      Reports/              ReportCompiler, PhotoNumberer, UnitListFormatter, PdfRenderer, DocxRenderer, RectificationCompiler
      Closeout/             RemediationService, InspectionService, Notifications
      Usage/                UsageRecorder
      Security/             TurnstileVerifier, DeviceGuard
    Http/
      Controllers/Api/V1/   thin controllers, one per resource
      Requests/Api/V1/
      Resources/Api/V1/
      Middleware/           EnsureDeviceActive, ForceJson, SecurityHeaders
    Models/
    Policies/
    Filament/               staff panel (resources, pages, widgets)
    Livewire/Viewer/        mine engineer viewer
    Jobs/                   BuildReport, MakeRenditions, VerifyChains, SnapshotStorage, SendNotification
    Mail/
  database/migrations, factories, seeders
  resources/views/reports/  Blade templates for the audit report and rectification report (print CSS)
  resources/views/viewer/
  routes/api.php, web.php, console.php
  tests/Feature, tests/Unit, tests/Contract, tests/Browser
  docker/                   Dockerfiles and config
  docker-compose.yml
/docs
  DECISIONS-LOG.md          Cursor writes decisions here as it goes
  fixtures/                 shared JSON fixtures used by web and Android tests
```

Controllers stay thin. Business rules live in `app/Domain`. Filament resources and Livewire components call the same domain services as the API, so a change made on the web and a change synced from a phone follow the same rules and the same logging.

### B2. Data model and migrations

Implement every table in `docs/DOMAIN.md` section 3, in this migration order:

1. `create_dpw_sequence` (PostgreSQL sequence `dpw_seq` used for `version` and `change_events.seq`)
2. tenants, users (with Filament MFA columns), password_reset_tokens, sessions
3. clients, sites, section_templates, units
4. ratings, standards, standard_clauses, phrases, phrase_placeholders
5. devices, personal_access_tokens (Sanctum)
6. audits, audit_sections, audit_members
7. areas (self reference, check constraint for one sub area level enforced by a trigger)
8. items, item_lines
9. photos, photo_upload_sessions, marks
10. comments, suggestions
11. change_events (bigserial id, unique op_id, indexes on (entity_type, entity_id), (audit_section_id, seq))
12. conflicts
13. report_versions, report_builds
14. viewers, viewer_grants, viewer_login_codes, view_events
15. subcontractors, site_contacts, remediations, remediation_rounds, remediation_photos, inspections, sign_offs, notification_logs
16. usage_events, storage_snapshots
17. `restrict_change_events` (revokes UPDATE, DELETE, TRUNCATE on change_events from the app role; migrations run with a separate owner role)

Model conventions: `HasUuids`, `SoftDeletes`, a `Syncable` trait that sets `version = nextval('dpw_seq')` on every save, and a `BelongsToTenant` global scope. Use enums (PHP backed enums) for every status and type column listed in DOMAIN.md. Add factories for every model and a `DemoSeeder` that builds a realistic demo: one tenant, one client, one site, section C with 15 units, 13 areas with sub areas, about 60 items with lines and placeholder photos, ratings AAA, A, B, OK with the descriptions from DOMAIN.md, and a phrase library of about 40 phrases with placeholders. Use invented names, never real people.

### B3. Roles and permissions

- Global flags on users: `is_platform_admin`, `tenant_role` (tenant_admin or staff).
- Per audit: `audit_members.role` (lead_auditor, auditor, reviewer, approver) plus an `inspector` role for close-out.
- Write one policy per model (`AuditPolicy`, `AuditSectionPolicy`, `AreaPolicy`, `ItemPolicy`, `PhotoPolicy`, `ReportVersionPolicy`, `RemediationPolicy`, ...). Each checks tenant, then the user's role on that audit, using the matrix in DOMAIN.md section 4.
- A user can hold different roles on different audits. Assigned areas only produce a warning, never a block.
- Viewers use a separate `viewer` guard and only ever reach the viewer routes.
- Tests: a permission matrix test that walks every role against every action.

### B4. Audit trail

- `ChangeLogger::record(entity, field, old, new, actor, source, opId, clientAt)` is the only way audit data changes. Domain services call it inside the same DB transaction as the write.
- Field history: `FieldHistory::for(entity, field)` returns each value with who, when and where. Restoring an earlier value is a normal update with action `restore`.
- Chain: each event stores `prev_hash` (last hash in the same audit section, read with a row lock on the section) and `hash = sha256(canonical_json(event) + prev_hash)`. Nightly job `VerifyChains` recomputes and alerts admins on any break.
- The "Who did what" panel on the item screen reads from change_events and groups consecutive events by the same person within two minutes into one sentence ("[Auditor A] added points 3 and 4 and photo 1 with 3 marks, on site, 9 Feb 09:20").
- The database role used by the app cannot UPDATE or DELETE change_events. Test this by attempting both in a test and expecting a database error.

### B5. Sync API

Contract: `docs/api/openapi.yaml`. Rules: `docs/DOMAIN.md` section 5.

- `POST /api/v1/sync/push`: up to 500 ops per call. Process in order inside one transaction per op (not per batch, so one bad op does not block the rest). Return one result per op in the same order.
- `PushProcessor` resolves each op to a domain service call, compares `base` per field (DOMAIN.md 5.2), and writes either the change plus a change event, or a conflict row plus a change event with action `update` and a `conflict` flag in new_value meta.
- Idempotency: `change_events.op_id` is unique. Before processing, look up the op_id; if found, return the stored result. Store op results in `sync_op_results` (op_id, result json, created_at; prune after 90 days).
- Numbering clash on create: `Numbering::nextFree(parent)` under an advisory lock on the parent id. Return `renumbered` with the new number.
- Published lock: any op touching an audit section whose current revision is published returns `rejected/locked_published`, except close-out entities.
- `GET /api/v1/sync/pull`: rows with `version > cursor` for the requested audit section, the user's open conflicts, tombstones, `next_cursor`, `has_more`. Limit 1000 rows per page.
- `GET /api/v1/audit-sections/{id}/bundle`: the full offline package (structure, units, areas, items, lines, photo metadata with thumbnail and preview URLs, marks, ratings, phrases, placeholders, standards, last year's items and photo thumbnails, members, current cursor). Stream it as gzip JSON. For a 200 item section it must stay under 5 MB excluding photos.
- Device checks: middleware `EnsureDeviceActive` on every phone route. A revoked device gets `401` with `{ "code": "device_revoked", "wipe": true }`. The phone then wipes and calls `POST /api/v1/devices/wipe-confirmed` if it can.
- Rate limits: push 60 per minute per device, pull 120 per minute per device, login 5 per minute per IP plus the lockout rule in B11.

### B6. Photos

- Upload protocol (resumable, ours, no tus dependency): `POST /api/v1/photos/{photo_id}/uploads` with size, sha256, mime returns `upload_id`, `chunk_size` (default 2 MB) and `received_bytes`. `PUT /api/v1/uploads/{upload_id}` with header `Upload-Offset` and the chunk body appends. `GET /api/v1/uploads/{upload_id}` returns `received_bytes` for resume. `POST /api/v1/uploads/{upload_id}/complete` verifies size and sha256, moves the file to object storage under `tenants/{tenant}/audits/{audit}/photos/{photo_id}/original.{ext}`, sets `upload_status = stored`, and queues `MakeRenditions`.
- Renditions (queued, Intervention Image latest stable or the GD/Imagick driver): thumb 320 px, preview 1280 px, report 2000 px longest side, JPEG quality 82, EXIF orientation applied, EXIF GPS kept only in the original.
- Photos are served only through short-lived signed URLs (5 minutes) or through an authenticated controller that streams from storage. Never public buckets.
- Storage encryption at rest: enable server-side encryption on the bucket (MinIO SSE with KMS or a host-level encrypted volume). Document what was used in DECISIONS-LOG.md.

### B7. Audit report (PDF and Word)

Layout: `docs/DOMAIN.md` section 6. Wireframe: `docs/wireframes/png/web-18-Web-Preview.png`.

- `ReportCompiler::compile(AuditSection, mode)` returns a plain PHP `CompiledReport` object: cover data, Table A rows, Table B rows, cross refs, photo pages, sign-off, page header and footer text. Both renderers use this one object, so PDF and Word always match.
- `PhotoNumberer` walks Table B order (area number, sub area number, item number, photo position, general arrangement photos at their area or sub area position) and assigns 1..n. Cross references in lines ("Refer to photo") resolve to these numbers.
- `UnitListFormatter` makes "MILL Nᴼ. 4" and "MILLS Nᴼ. 1; 2; 5; 9; 10; 13 & 15" from the section template labels. Unit test it with the sample cases in DOMAIN.md.
- Branding on reports: the tenant's logo and `assets/brand/DPW_logo_navy.svg` (small, "Prepared with DPW") in the header of PDF and Word; cover uses the tenant's logo large and the client's logo if set. Confirm logo placement with Blue Consult before W5 sign-off.
- PDF: Blade templates in `resources/views/reports/audit/` with print CSS (A4 portrait, tables with `thead` repeated on each page, one photo per page). `PdfRenderer` posts `index.html` plus the report-size photo renditions to Gotenberg's Chromium HTML route with header and footer templates (`pageNumber`, `totalPages`). Marks are an inline SVG over each `<img>`, drawn from the same normalised geometry as the phone (DOMAIN.md 5.5). Draft builds add a diagonal DRAFT watermark.
- Word: `DocxRenderer` uses phpoffice/phpword to build the same structure: cover, Table A, cross refs, Table B, divider, one photo per page, header and footer with page x of y fields. Photos in Word are flattened PNG or JPEG copies with marks drawn on (render marks server-side with Imagick or GD from the same geometry; share colours and stroke rules with the SVG renderer through one `MarkStyle` class).
- Both run as queued jobs (`BuildReport`) with progress stored on `report_builds`. The preview screen polls the build and offers "Download draft PDF" and "Download draft Word".
- Publish: build both files, store them with sha256, save the snapshot JSON (the CompiledReport plus all entity rows used), write `report_versions` as published, lock the section, record a usage event. All in one job with a final DB transaction; if any step fails, nothing is marked published.
- Performance target: a 250 page section with 200 photos builds the PDF in under 3 minutes and the Word file in under 3 minutes on the production server.
- Excel: Filament export of Table B (item, location, units, lines, photo numbers, rating, last year rating, comparison) for clients who track in spreadsheets.

### B8. Staff web screens (Filament panel `app`)

Navigation (keep it to these, in this order): Dashboard, Audit setup, Review queue, Publish, Report preview, Close-out, Library, Users and devices. Platform admins also see Tenants and Usage.

| Screen | Wireframe | Build as |
|---|---|---|
| Sign in with Turnstile, then 2FA | web-12-Web-SignIn | Custom Filament login page with Turnstile, Filament MFA |
| Dashboard | web-13-Web-Dashboard | Filament dashboard: stat widgets (ready for review, conflicts, sent back, phones with unsynced changes), audits table, phones table |
| Audit setup and team | web-14-Web-Setup | Custom page: structure tree with drag to reorder (fractional positions), add area, sub area, item, "Copy structure from {last year}", team table with role and assigned areas |
| Review queue | web-15-Web-Review | Custom page with tabs (Ready for review, Conflicts, Sent back), filter AAA and A only, flags (Conflict, Worse, New item, New area), "Open next item" |
| Tidy up an item | web-16-Web-Item | Custom Livewire page: conflict banner with "Keep X / Keep Y", photo strip with marks and "Edit markup", "Compare with last year's photo", points with inline edit and suggestion Use / Ignore, rating, comment (never printed), "Who did what" panel and "See every field's history" drawer, "Send back" and "Mark reviewed" |
| Photo markup editor | web-16 "Edit markup" | Livewire plus Alpine and SVG: arrow, pin, point, line, circle, colours red, yellow, blue, white, outline white, black, off, link mark to a point. Same geometry as the phone. Saves new mark records; never edits the original image |
| Approve and publish | web-17-Web-Publish | Custom page: checklist (every item reviewed, no open conflicts, every AAA and A item has a photo, every item has a rating), approver, registration number, "Publish revision n", disabled until checks pass |
| Report preview | web-18-Web-Preview | Custom page showing the latest draft build pages (PDF in an iframe from a signed URL), build buttons for PDF and Word |
| Share with the mine | web-19-Web-Share | Custom page: invite viewer (email, name, what they can see, allow PDF, allow Word, access ends), list of viewers with last opened and Remove |
| Close-out tracker | closeout-28-Web-Closeout | Custom page: stat cards, table of findings with fix, subcontractor, status, due, item history with email log, "Rectification report" PDF and Word buttons, Excel export |
| Library | none (standard) | Filament resources: ratings, phrases (with placeholders), standards and clauses, section templates and units, subcontractors, site contacts |
| Users and devices | none (standard) | Filament resources: users (roles, MFA status, lock), devices (last seen, app version, Revoke and wipe action with confirmation) |
| Usage (platform admin) | none | Filament page: per tenant and client, audits created, audits published, revisions, photos, storage, date filters, Excel export. No prices |

Concurrent editing on the web: item edits also go through per-field merge with the `base` value the page loaded. If the field changed underneath, show the conflict banner instead of overwriting. Presence: a `wire:poll.15s` heartbeat stores "who has this item open" in cache and shows "Also open: [name]" on the item page.

### B9. Mine engineer viewer

Wireframe: `docs/wireframes/png/web-20-Web-Client.png`.

- Routes under `/view`, Livewire components in `app/Livewire/Viewer`, guard `viewer`.
- Sign in: email, Turnstile, then a 6 digit code sent by email (10 minutes, 5 attempts, hashed in `viewer_login_codes`). Session lifetime 8 hours.
- Shows only published report versions the viewer has a grant for. Table A tab, Table B tab, "Worse than last audit" tab, area list on the left, Download PDF and Download Word if allowed.
- Clicking an item opens a popup: photo carousel with marks drawn as SVG, zoom, last year's photo toggle, numbered lines, rating and last rating, previous and next item.
- Every report open, item open and download writes a `view_events` row. Tenant admins see this on the share screen.
- No drafts, comments, suggestions, change history, other sites or edits are reachable. Write tests that try each of these as a viewer and expect 403 or 404.

### B10. Close-out (rectification)

Domain: `docs/DOMAIN.md` section 3.6 and 7. Wireframes: `closeout-26-Flow-Closeout`, `closeout-27-App-Closeout` (phone), `closeout-28-Web-Closeout`.

- Starting close-out on a published section creates one remediation per finding with rating in Table A by default (tenant setting to include B items). Fix type and text prefill from the item's action lines; due date prefills from the first timeframe found in the lines (for example "within 3 years" from the publish date).
- State machine in `RemediationService` with allowed transitions only: open > assigned > work_done > accepted > signed_off, work_done > not_accepted > assigned (next round), any > cancelled (tenant admin, with reason). Each transition writes change events.
- Emails (queued, Mailgun): assigned (to subcontractor, copy site contacts with notify), work done (to inspectors and site engineer), not accepted with note (to subcontractor and site engineer), accepted (to subcontractor and site engineer), signed off (to site engineer). Plain, short emails in sentence case with a link to the relevant viewer page; no photos or full findings in the email body. Log every send and Mailgun webhook status in `notification_logs`.
- Subcontractors do not log in for the first release. Work done is captured by Blue Consult staff or the inspector on the phone or web. (Subcontractor upload links are a later option; see README decisions.)
- Rectification report: `RectificationCompiler` plus PDF and Word renderers, as DOMAIN.md section 7. One click from the tracker, with filters.
- Site engineers with a viewer grant see close-out status on the viewer item popup (status, last inspection result, after photo).

### B11. Security

- Turnstile: `TurnstileVerifier` service calls Cloudflare's siteverify endpoint server-side with the secret key, checks `success`, hostname and action. Used on staff login, password reset, viewer login and any public form. Only the Turnstile token goes to Cloudflare, never audit data.
- 2FA: Filament's built-in multi-factor authentication with an authenticator app. Required for platform admins, tenant admins, reviewers and approvers; optional for auditors. Recovery codes shown once.
- Lockout: 5 wrong passwords locks the account for 15 minutes, with an email to the user. Rate limit by IP and by email.
- Phone auth: Sanctum token per registered device, abilities `app`. Tokens rotate on each successful sync (new token returned in a header, old one valid for 10 minutes). Revoke and wipe from Users and devices.
- Headers: HSTS, CSP (no inline scripts outside Livewire and Filament needs; nonce where possible), X-Frame-Options DENY except the preview iframe on the same origin, Referrer-Policy strict-origin-when-cross-origin, Permissions-Policy.
- Sessions: secure, http only, same-site lax, 8 hour lifetime for staff.
- Secrets in `.env` only, never in the repo. `.env.example` lists every key with no values.
- Encryption: TLS everywhere, PostgreSQL data on an encrypted volume, bucket server-side encryption, backups encrypted before leaving the server.
- POPIA: Blue Consult is the responsible party, Charsley Digital the operator. Add a data export (everything for one audit as a zip of JSON plus files) and a tenant data deletion command for end of contract.
- Add the repo to the existing hourly vulnerability scanning. `composer audit` runs in CI.

### B12. Hosting, deployment and backups

- One Docker Compose stack on a server hosted in South Africa: `app` (PHP-FPM with nginx + Supervisor), `queue` (Horizon), `scheduler`, `pgsql` (postgres:16-alpine), `valkey`, `minio` and `minio-init` (both private, no public policy), `gotenberg`. The stack lives in its own isolated Compose project on the shared Johannesburg box at `/opt/dpw`, alongside the other Charsley Digital projects — each project runs its own containers, its own volumes, its own pinned network name (`dpw_default`) and its own `./scripts/deploy.sh`. See `C:\laragon\www\.cursor\rules\server-standard.mdc` and `.cursor/rules/dpw-server.mdc` for the full contract; `docs/DEPLOY.md` is the first-time setup runbook.
- Environments: local (Docker, Mailpit), staging, production.
- Backups: nightly `pg_dump` plus continuous WAL archiving (pgBackRest or the host's equivalent), encrypted, copied to a second location in South Africa. MinIO bucket versioning plus replication to the second location. Keep published report files and snapshots for the retention period Blue Consult sets.
- Restore test: a documented `make restore-test` that restores the latest backup into staging and runs a smoke test. Run it before the pilot and monthly after.
- Health: `/up` endpoint, Laravel Pulse for performance, Horizon dashboard for queues, disk and bucket size alerts by email.
- CI (GitHub Actions): Pint, Larastan, Pest (unit, feature, contract), composer audit, build Docker images. Deploy by tag to staging, then production.

### B13. Testing

- Unit: numbering, fractional positions (shared fixtures in `docs/fixtures/fractional-index.json`), unit list formatting, photo numbering, mark geometry to SVG (shared fixtures in `docs/fixtures/marks.json`), rating comparison, timeframe parsing, chain hashing.
- Feature: every API endpoint, every policy, the full sync scenarios below, publish and lock, revisions, viewer access, close-out transitions and emails (Mail fake), usage events.
- Contract: validate every API response in tests against `docs/api/openapi.yaml` with an OpenAPI 3.1 response validator.
- Sync scenarios (must pass):
  1. Two devices edit different fields of one item offline. Both applied, no conflict.
  2. Two devices change the rating from A, one to AAA and one to B. First applied, second becomes a conflict; reviewer resolves; both phones pull the resolved value.
  3. Two devices add item 08 to the same sub area. One keeps 08, the other is renumbered 09 and gets `renumbered`.
  4. The same push is sent twice. Second returns identical results and creates no extra rows or events.
  5. A device pushes to a published section. Rejected with `locked_published`.
  6. A revoked device pushes. 401 `device_revoked`.
  7. An upload drops at 60 percent and resumes from `received_bytes`. Final sha256 matches.
- Report: a golden test that compiles the demo section and compares the CompiledReport JSON with a stored fixture; a smoke test that renders PDF and Word and checks page count and that every photo number appears once.
- Browser (Pest browser testing): sign in with Turnstile test keys and 2FA, review an item, use a suggestion, resolve a conflict, publish, viewer opens an item popup.

---

## Part C. Phase prompts (paste one at a time)

Each phase ends with the acceptance list. Cursor must show the tests passing and tick each line before you move on.

### Phase W1. Project foundation

```text
Phase W1: project foundation for /web. Read docs/DOMAIN.md and Part B of docs/CURSOR_PROMPT_WEB.md (B1, B12, B13).
1. Create the Laravel app in /web with the latest stable Laravel and PHP (check current versions first and record them in docs/DECISIONS-LOG.md).
2. Add Filament (current major), Livewire, Sanctum, Horizon, Pennant, Pest, Larastan, Pint. Latest stable of each.
3. Docker Compose for local: app, horizon, scheduler, postgres, valkey, minio (with a private bucket), gotenberg, mailpit. One command to start. Health endpoint /up.
4. .env.example with every key and no values. Storage disk "photos" and "reports" on MinIO (S3 driver).
5. GitHub Actions CI: Pint, Larastan, Pest, composer audit.
6. Empty Filament panel "app" at /app with the navigation groups from B8 (placeholders), the DPW logo from assets/brand/DPW_logo.svg in the header, brand colours navy #0B2545 and amber #F2A900, favicon from DPW_icon.svg, sentence case labels.
7. Add docs/DECISIONS-LOG.md.
Stop when CI is green and the stack starts with one command.
```

Acceptance:
- [ ] `docker compose up` starts every service; `/up` returns 200.
- [ ] Versions used are recorded in DECISIONS-LOG.md and are the latest stable.
- [ ] CI runs Pint, Larastan, Pest and composer audit, all green.
- [ ] Filament panel loads at /app with the eight navigation items.

### Phase W2. Data model, history and permissions

```text
Phase W2: data model, change log and permissions. Read docs/DOMAIN.md sections 2 to 5 and Part B sections B2, B3, B4.
1. Write every migration in the order in B2, including the dpw_seq sequence, the one-level sub area trigger, and restricting UPDATE/DELETE/TRUNCATE on change_events for the app database role (migrations run as the owner role; document both roles in .env.example).
2. Models with HasUuids, SoftDeletes, the Syncable trait (version from dpw_seq), BelongsToTenant scope, PHP backed enums for every status and type.
3. Domain services in app/Domain/Audit and app/Domain/History: create and update areas, sub areas, items, lines, photos (metadata), marks, each writing change events through ChangeLogger inside the same transaction. Numbering::nextFree with an advisory lock. Fractional index helper with tests from docs/fixtures/fractional-index.json (create the fixture file with at least 20 cases).
4. Chain hashing and the nightly VerifyChains job.
5. Policies for every model following the role matrix in DOMAIN.md section 4. A permission matrix test.
6. Factories and DemoSeeder as described in B2.
Stop when all tests pass, including: change_events cannot be updated or deleted by the app role, sub area under a sub area is refused, and every service write produces the right change events.
```

Acceptance:
- [ ] `php artisan migrate:fresh --seed` builds the demo with 13 areas and about 60 items.
- [ ] Updating an item rating writes one change event with old and new value, user, source and hash chain.
- [ ] Attempting to update or delete a change event as the app role fails at the database.
- [ ] Creating a sub area under a sub area fails at the database and in the service.
- [ ] Permission matrix test passes for every role.

### Phase W3. Auth, security and admin screens

```text
Phase W3: staff sign in, security, users and devices, library screens. Read Part B sections B8 (Library, Users and devices) and B11, and look at docs/wireframes/png/web-12-Web-SignIn.png.
1. Custom Filament login page matching the wireframe: email, password, Cloudflare Turnstile, then Filament's built-in multi-factor authentication (authenticator app). Make MFA required for platform admins, tenant admins, reviewers and approvers.
2. TurnstileVerifier service (server-side siteverify), used on login and password reset. Use Cloudflare's test keys in local and CI.
3. Lockout after 5 wrong passwords for 15 minutes, rate limits by IP and email, lock email to the user.
4. Security headers middleware, session hardening.
5. Filament resources: tenants (platform admin only), users (roles, MFA status, unlock), devices (last seen, app version, Revoke and wipe with confirmation), clients, sites, section templates with units and cross refs, ratings (code, label, description, colour, severity order, in Table A, needs photo), phrases with placeholders, phrase placeholders, standards and clauses, subcontractors, site contacts.
6. Keep navigation to the list in B8. Group library resources under Library.
Stop when browser tests cover sign in with Turnstile test keys and MFA, and lockout.
```

Acceptance:
- [ ] Sign in matches the wireframe: Turnstile, then 6 digit code for required roles.
- [ ] Five wrong passwords lock the account for 15 minutes.
- [ ] Tenant admin can revoke a device; the device's token stops working immediately.
- [ ] Library screens let a tenant admin maintain ratings, phrases, standards, templates and units without touching code.

### Phase W4. Audit setup and import

```text
Phase W4: audit creation, setup screen and import of last year's items. Read docs/DOMAIN.md sections 2 and 3.2, Part B section B8 (Audit setup), and docs/wireframes/png/web-14-Web-Setup.png.
1. Create audit: client, site, year, name, sections (from section templates), lead auditor, previous audit (optional). Writes a usage event audit_created.
2. "Copy structure from last year": copies areas, sub areas and items (with lines, photo links and marks) from the previous audit section, sets source ids and carry_status = carried_unchecked.
3. Audit setup screen as in the wireframe: structure tree with drag to reorder (fractional positions), numbers update, add area, sub area, item, badge "New, added on site" for areas created on a phone, team table (person, role here, areas).
4. Import of a previous report from an Excel template (provide the template file in docs/import-template.xlsx): columns area number, area name, sub area number, sub area name, item number, units (comma list of unit numbers), line 1..n text, rating code, photo file name. Photos imported from a zip matched by file name. Run as a queued Filament import with a report of rows imported and rows rejected with reasons.
Stop when an imported demo section shows correctly in the setup tree.
```

Acceptance:
- [ ] A new audit copies last year's structure and items with source links.
- [ ] Drag to reorder updates positions and numbers without renumbering unrelated rows.
- [ ] The Excel import loads a full section with photos and reports rejected rows clearly.
- [ ] The team table assigns roles and areas per audit.

### Phase W5. Report compiler, PDF and Word

```text
Phase W5: the audit report. This is what Blue Consult will judge first. Read docs/DOMAIN.md section 6 and Part B section B7, and look at docs/wireframes/png/web-18-Web-Preview.png.
1. ReportCompiler producing a CompiledReport object; PhotoNumberer; UnitListFormatter; timeframe parser.
2. PdfRenderer with Blade print templates and Gotenberg: cover, Table A with legend, cross refs, Table B with legend, photo divider, one photo page per photo with marks as SVG overlay, sign-off, running header and footer with Page x of y, DRAFT watermark for drafts.
3. DocxRenderer with phpoffice/phpword producing the same content and order; photos with marks drawn on.
4. MarkStyle shared by the SVG and raster mark renderers; tests from docs/fixtures/marks.json (create it with one case per shape, colour and outline).
5. BuildReport job with progress on report_builds; Report preview page with Build PDF, Build Word, download links, and the latest PDF shown in an iframe from a signed URL.
6. Excel export of Table B.
Stop when the demo section builds as PDF and Word with matching content, and the golden CompiledReport test passes.
```

Acceptance:
- [ ] Photo numbers run 1..n in Table B order and "Refer to photo" lines print the right numbers.
- [ ] Table A holds only AAA and A rows and prints "NO HIGH-RISK ITEMS IN THIS SECTION" for empty areas.
- [ ] Unit lists format exactly as "MILL Nᴼ. 4" and "MILLS Nᴼ. 1; 2; 5; 9; 10; 13 & 15".
- [ ] PDF and Word hold the same pages in the same order; marks look the same in both.
- [ ] A 250 page, 200 photo section builds each file in under 3 minutes.
- [ ] Rebuilding a real Blue Consult section from imported data matches their PDF page by page (run when they supply the source).

### Phase W6. Sync API and photo upload

```text
Phase W6: the API the Android app uses. Read docs/DOMAIN.md section 5, Part B sections B5 and B6, and docs/api/openapi.yaml. The OpenAPI file is the contract; do not change it without updating docs/api/openapi.yaml and noting it in DECISIONS-LOG.md.
1. Auth endpoints: login with device registration, two-factor step, logout, me. Sanctum token per device with rotation on sync.
2. GET /audits (assigned to me), GET /audit-sections/{id}/bundle (gzip JSON, offline package), GET /photos/{id}/file?variant= (signed redirect).
3. POST /sync/push with PushProcessor, per-field base comparison, conflicts, renumbering, idempotency by op_id, published lock.
4. GET /sync/pull with cursor paging.
5. Resumable photo upload: create session, PUT chunks with Upload-Offset, GET status, complete with sha256 check; MakeRenditions job.
6. EnsureDeviceActive middleware with device_revoked and wipe flag; POST /devices/wipe-confirmed.
7. Rate limits from B5.
8. Contract tests against docs/api/openapi.yaml for every endpoint, and the seven sync scenarios in B13.
Stop when every contract test and sync scenario passes.
```

Acceptance:
- [ ] All seven sync scenarios in B13 pass.
- [ ] Every response validates against openapi.yaml.
- [ ] The bundle for the demo section is under 5 MB excluding photos.
- [ ] A dropped upload resumes and completes with a matching sha256.

### Phase W7. Review, tidy-up and conflicts

```text
Phase W7: the review side. Read Part B sections B4 and B8 (Dashboard, Review queue, Tidy up an item, Photo markup editor) and look at web-13, web-15 and web-16 in docs/wireframes/png.
1. Dashboard as in web-13.
2. Review queue as in web-15 with tabs, filters, flags and Open next item.
3. Tidy up an item as in web-16: conflict banner (Keep X / Keep Y), photo strip with marks, Edit markup, Compare with last year's photo, points with inline edit, suggestions (reviewers can leave a suggestion instead of editing; Use applies it, Ignore closes it; both logged), rating with last year's value, comment for the auditor (never printed), Who did what panel, field history drawer with restore, Send back with comment, Mark reviewed.
4. Web markup editor with Alpine and SVG, same tools and geometry as the phone.
5. Web edits use base-value merge; show the conflict banner if a field changed underneath.
6. Presence heartbeat ("Also open: [name]").
Stop when a reviewer can clear the demo queue end to end and every action shows in the history.
```

Acceptance:
- [ ] Conflicts from phones appear in the queue and resolve with one click; phones pull the result.
- [ ] Suggestions can be used or ignored; both appear in Who did what.
- [ ] Field history shows every value with who, where and when; restore works and is logged.
- [ ] Marks edited on the web render identically on the phone after pull.

### Phase W8. Approve, publish, revisions and sharing

```text
Phase W8: approve and publish, revisions, sharing with the mine. Read Part B sections B7 (Publish), B9 and docs/wireframes/png/web-17-Web-Publish.png, web-19-Web-Share.png, web-20-Web-Client.png.
1. Approve and publish screen as in web-17: checklist, approver, registration number, Publish revision n. Publish builds PDF and Word, stores sha256, saves the snapshot, locks the section, writes usage event audit_section_published.
2. Revisions: "Open revision n+1" needs a reason, copies from the published snapshot, goes through review again. Older revisions stay downloadable. Internal change summary between two revisions (grouped by item), downloadable as PDF.
3. Share with the mine as in web-19 and the viewer as in web-20 (B9): email code sign in with Turnstile, published versions only, Table A, Table B, Worse than last audit, item popup with marked photos, last year's photo toggle, downloads if allowed, view logging.
4. Tests that a viewer cannot reach drafts, comments, history, other sites or any edit.
Stop when a section publishes, locks, is shared with a viewer, and a revision can be opened and published.
```

Acceptance:
- [ ] Publish is blocked until every check passes.
- [ ] After publish, any change attempt (web or phone) is refused; the stored PDF hash matches the file.
- [ ] Revision 1 prints its revision number; revision 0 stays downloadable.
- [ ] A viewer sees only their granted, published sections and every view is logged.

### Phase W9. Close-out, emails and rectification report

```text
Phase W9: close-out. Read docs/DOMAIN.md sections 3.6 and 7, Part B section B10, and docs/wireframes/png/closeout-26-Flow-Closeout.png, closeout-28-Web-Closeout.png.
1. Start close-out on a published section; create remediations with fix and due date prefilled.
2. RemediationService state machine and tests for every allowed and refused transition.
3. Close-out tracker as in closeout-28: stat cards, findings table, item history with each round, photos of completed work, inspection results and the email log.
4. Mailgun emails on each status change with logging and webhook status updates.
5. Close-out entities through the sync API (push and pull) so the phone can record work done and inspections offline.
6. Rectification report (PDF and Word) with filters, one click from the tracker: rectified items with before and after photos, items needing more work, open and overdue.
7. Viewer popup shows close-out status for site engineers.
Stop when a finding can go through two rounds (not accepted, then accepted) to signed off with every email logged and the rectification report showing it correctly.
```

Acceptance:
- [ ] Every transition sends the right email to the right people and logs it.
- [ ] Not accepted loops back with a new round; history shows both rounds.
- [ ] The rectification report lists rectified, needing more work, and open or overdue items, in PDF and Word.
- [ ] An inspector can accept or not accept on the phone offline and it syncs.

### Phase W10. Carry-over comparison, usage and hardening

```text
Phase W10: comparison, usage, hardening and go-live. Read Part B sections B11, B12, docs/DOMAIN.md 3.7.
1. Comparison per area: items worse, improved, unchanged, resolved, new; a comparison view and the "Worse than last audit" filter everywhere it is listed.
2. Usage events and nightly storage snapshots; Usage page for platform admins with Excel export. No prices.
3. POPIA data export per audit (zip of JSON and files) and tenant deletion command.
4. Production Docker setup, backups (database and bucket) to a second South African location, restore test command, alerts, Pulse.
5. Security review: headers, CSP, rate limits, dependency audit, a scripted check that no route serves files without a signed URL or auth.
Stop when a restore test passes on staging.
```

Acceptance:
- [ ] Comparison shows correct worse and improved counts on the demo data.
- [ ] Usage page shows audits created and published per client with no prices.
- [ ] Restore test restores the latest backup into staging and the smoke test passes.
- [ ] No unauthenticated route returns audit data or files.

### Phase W11. Pilot readiness

```text
Phase W11: pilot readiness. Walk every screen against docs/wireframes and docs/SCREENS.md and fix gaps. Check the design standard (intuitive, simple and effective): count clicks for the main jobs (review an item, resolve a conflict, publish, share) and remove any step that is not needed. Write docs/USER-GUIDE-WEB.md (one page per role, short, sentence case). Seed a training audit. List anything still open in DECISIONS-LOG.md.
```

Acceptance:
- [ ] Every screen in SCREENS.md exists and matches its wireframe or has a logged reason.
- [ ] A training audit is ready for the Blue Consult session.
- [ ] User guide covers admin, lead auditor, reviewer, approver and viewer.
