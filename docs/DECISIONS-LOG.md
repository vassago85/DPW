# DPW decisions log

Cursor adds a dated line here for every decision it makes while building: versions installed, deviations from the wireframes, anything that changes the spec. Keep each entry short: date, decision, reason.

## Made in the spec (20 Dec 2026)

- One sub area level only, matching the report's installations.
- Areas are per audit section and copied from last year with source links, so on-site additions never change last year's record.
- Line numbers come from order; photo numbers are assigned when the report is built; item and area numbers are stored and the server gives the next free number on a clash.
- Offline edits merge per field; same-field clashes are kept as conflicts for the reviewer on the web.
- Photo marks are stored as normalised vectors and drawn as SVG in the PDF and viewer, and flattened into a copy for Word.
- PDF and Word come from one compiled report object so they always match.
- Close-out is part of the build (phases W9 and A7), with Mailgun emails at each status change.
- Usage is recorded per audit for billing per audit plus hosting. No prices in the system.
- Extras chosen by Paul (20 Dec 2026): voice to text, quick capture, AAA escalation, year-on-year trends. Built after the January prototype with CURSOR_PROMPT_PHASE_EXTRAS.md.
- QR tags on structures were on the shortlist and dropped (20 Dec 2026): Daniel Barnard at Blue Consult confirmed on WhatsApp the same day that plants are too corrosive and prone to spillage for stuck-on tags to survive, and added "Keep it simple for now. If you over complicate it then they won't go for it." Site plan pins were considered and left out too. The `qr_tags` entity, the `/tags/{code}` endpoint, the `QrTag` schema and the X5 step have been removed from the spec; `structure_key` stays because trends still need it.
- Voice to text (X3) was confirmed useful on the same WhatsApp (Daniel Barnard, 20 Dec 2026). He pointed out that many report phrases repeat and should be picked from a dropdown; voice to text covers what is not in the library. Both are already in the spec (phrase library in B8, phrase chips on capture, on-device voice in DOMAIN 9.1).
- structure_key on areas and items links the same structure across audit years, for year-on-year trends.
- Voice to text uses on-device recognition only; no audio leaves the phone.
- Blue Consult tenant sizing (20 Dec 2026, WhatsApp from Daniel Barnard): about 8 people involved administratively. Used to size the seeder in W3 (eight office staff plus the auditors), and to keep W10 usage tracking per-tenant rather than per-seat.

## Open (see README, Decisions to make)

- Repo layout and Android package (default monorepo, za.co.charsleydigital.dpw).
- Hosting provider and backup location in South Africa.
- When an audit counts for billing (default: first section published).
- Minimum Android version (proposed Android 10).
- Subcontractor access (emails only in the first release).
- Close-out scope (AAA and A by default).
- Several photos per item in Table B.
- Report sign-off and logo placement, and a Word source report for the layout test.
- App lock and offline time limit.
- Voice to text phone support, escalation hold time, and whether unreviewed AAA findings may be emailed to the mine.

## Log

### 20 Dec 2026 — server, deploy and release scaffolding

- **Hosting.** DPW runs on the shared Johannesburg box (41.72.157.26) under `/opt/dpw`, alongside PPRC, SAPRF, NRAPA, CentreVision, DeadCenter, Licentra and Shooting Sports, following the same compose + bind-mount pattern each of those uses. CURSOR_PROMPT_WEB.md section B12 originally said "separate from other production apps"; this is amended to "own isolated Compose stack on the shared Johannesburg host" and the DPW rule enforces the isolation (project directory, pinned network name, env scrub in `scripts/deploy.sh`).
- **Server-standard rule.** Added `C:\laragon\www\.cursor\rules\server-standard.mdc` as a shared always-on rule that every Docker project on the box now follows. DPW's project-specific rule at `C:\laragon\www\.cursor\rules\dpw-server.mdc` only records what differs.
- **Public URL.** `https://dpw.charsleydigital.co.za` (decided 20 Dec 2026, see the entry below). `APP_URL` is read from `.env`; `scripts/deploy.sh` refuses non-https or `example` placeholders. All email and viewer invites resolve from `APP_URL`, so swapping the domain later is a `.env` edit plus a container recreate.
- **Published port.** `127.0.0.1:8101:80` proposed. To be confirmed with `sudo ss -tulpn | grep LISTEN` before first boot and committed to the port register in `server-standard.mdc`.
- **Container queue runtime.** The `queue` container runs Laravel Horizon, not `queue:work`. Horizon's own process management keeps workers healthy and the container restart signal is TERM-safe.
- **Private MinIO.** Both buckets (`dpw-photos`, `dpw-reports`) are created private. No `mc anonymous set download`. Photos and reports are served only via short-lived signed URLs (5 minutes) or an authenticated streaming controller. The `reports` bucket has MinIO versioning enabled so published report bytes are retrievable even if the storage key is overwritten.
- **Internal services.** MinIO and Gotenberg have no host publish and no NPM entry. They are reachable only from the `dpw_default` network by container name.
- **Two Postgres roles.** `dpw_owner` owns the schema and runs migrations (via the entrypoint's env override). `dpw_app` is what the running containers use. Phase W2's migration revokes UPDATE, DELETE and TRUNCATE on `change_events` from `dpw_app`, per DOMAIN section 3.5 / web prompt B2 step 17. `docker/postgres-init/10-create-app-role.sh` creates `dpw_app` with LOGIN on first boot.
- **PHP runtime.** Dockerfile currently builds on `php:8.4-fpm-bookworm` as a safe current stable. Phase W1 confirms the latest stable that every dependency supports and bumps to 8.5/8.6 if everything is green.

### Open from this entry

- Second South African backup location (phase W10). `scripts/backup.sh` writes locally; extend it with the off-box target once chosen.
- Minimum Android SDK (default 29 / Android 10; confirm against Blue Consult's phones in phase A1).
- Keystore SHA-256 fingerprint — record here when the keystore is generated (passwords stay out of this file).

### 20 Dec 2026 — phase W1 scaffolded

Versions used (all latest stable at install time). The spec's Part A says "always the latest stable Laravel, PHP, Filament, Livewire ... at the time of install, never an older major" — this entry records what was current on 20 Dec 2026 so phase W2 and beyond start from a known floor.

| Package | Version | Notes |
|---|---|---|
| PHP | 8.5 | Laptop runs 8.5.12; Dockerfile base is `php:8.5-fpm-bookworm`. Spec Part A names PHP 8.6 as released on 19 Nov 2026; 8.5 is used until every dependency supports 8.6 cleanly. Bump in a later phase and log it here. |
| Laravel | 13.17 | `laravel/framework ^13.17` |
| Filament | 5.12 | `filament/filament ^5.12`, the current major per the spec |
| Livewire | 4.4 | `livewire/livewire ^4.4` (Filament 5 requires it) |
| Horizon | 5.52 | `laravel/horizon ^5.52` |
| Pennant | 1.28 | `laravel/pennant ^1.28` |
| Sanctum | 4.5 | `laravel/sanctum ^4.5` |
| Pest | 4.7 | `pestphp/pest ^4.7` plus `pestphp/pest-plugin-laravel ^4.1` |
| Larastan | 3.16 | `larastan/larastan ^3.16`; `phpstan.neon` starts at level 5 and climbs in later phases |
| Pint | 1.27 | `laravel/pint ^1.27` |
| Flysystem S3 | 3.35 | `league/flysystem-aws-s3-v3 ^3.35` |
| Predis | 3.8 | `predis/predis ^3.8` — Valkey speaks the Redis wire protocol, so the driver stays `redis` |
| Mailgun | 8.2 | `symfony/mailgun-mailer ^8.2` + `symfony/http-client ^8.2` |
| Node | 24 | `node:24-bookworm-slim` in the Vite build stage |
| Tailwind | 4.0 | Via `@tailwindcss/vite` — no `tailwind.config.js` or `postcss.config.js` |

Composer resolved the lock file with `--ignore-platform-req=ext-pcntl --ignore-platform-req=ext-posix` because the Windows build of PHP ships without those two extensions, and Horizon requires both. The Linux runtime image has `pcntl` installed via `docker-php-ext-install` and `posix` is built into the Debian PHP by default, so production runs clean.

### Notable scaffolding decisions

- **Panel shape.** One Filament panel named `app` at `/app`. The default `AdminPanelProvider` that `filament:install --panels` generates was deleted so there is exactly one panel. Brand colours (`#0B2545` navy primary, `#F2A900` amber accent) are set with `Color::hex()`. Brand logos (`DPW_logo.svg`, `DPW_logo_white.svg` for dark mode, `DPW_icon.svg` for favicon) are copied into `web/public/img/brand/` from `assets/brand/`; keep the two in sync when the brand assets change.
- **Eight navigation items.** `Dashboard`, `Audit setup`, `Review queue`, `Publish`, `Report preview`, `Close-out`, `Library`, `Users and devices`, in that order, sentence case, per CURSOR_PROMPT_WEB.md B8. Scaffolded as flat top-level pages (not `NavigationGroup::make(...)` wrappers, which Filament 5 hides when they contain no resources) via a thin `App\Filament\App\Pages\PlaceholderPage` base class that each phase replaces with the real resources. Each stub has its own slug, heroicon and sort key (20/30/40/50/60/70/80; Dashboard's built-in `-2` keeps it at the top) and reuses `resources/views/filament/app/pages/placeholder.blade.php` so one view renders every phase-marker card. Platform admin items (`Tenants`, `Usage`) come in phase W10.
- **Panel access gate.** `User` implements `Filament\Models\Contracts\FilamentUser` with `canAccessPanel(): true`. Phase W2 narrows this to the six real roles (owner, manager, inspector, draughtsman, sales, platform admin) tied to a tenant — the "always-true" today is a known W1 shortcut, not the final policy.
- **Two Postgres connections.** `config/database.php` has `pgsql` (runtime, `DB_USERNAME=dpw_app`) and `pgsql_owner` (schema owner, `DB_OWNER_USERNAME=dpw_owner`). Phase W2 migrates with `artisan migrate --database=pgsql_owner` and revokes `UPDATE/DELETE/TRUNCATE` on `change_events` from `dpw_app` (DOMAIN section 3.5 / web prompt B2 step 17).
- **Two S3 disks.** `s3-photos` (bucket `dpw-photos`) and `s3-reports` (bucket `dpw-reports`). Both `visibility: private` and `throw: true` because every read goes through signed URLs or an authenticated streaming controller.
- **Sync primitives wired early.** `install:api` published `routes/api.php` and migrated `personal_access_tokens`. Pennant's `features` table is migrated. `User` model still needs the `HasApiTokens` trait and the `FilamentUser` interface (phase W2 / W3 scope).
- **Health check.** Laravel 13 ships `/up` by default via `->withRouting(health: '/up')` in `bootstrap/app.php`. The Docker healthcheck curls it. A Pest smoke test asserts 200.
- **CI.** `.github/workflows/ci.yml` runs four jobs: Pint `--test`, Larastan, Pest (with Postgres 16 and Valkey as services), `composer audit`. Every job scopes to `working-directory: web` because the repo is a monorepo. Baseline is green on this scaffolding (0 Pint issues, 0 Larastan errors, 12 Pest tests passing — `/up` smoke, two panel login tests, and a dataset-driven test that walks all eight sidebar URLs for an authenticated user — no audit advisories).

### 20 Dec 2026 — phase W2 data model, change log and services

Built the DPW data model, the append-only change log and the domain write path on top of the W1 panel shell. Everything is backed by Pest (40 tests, 615 assertions, green) and a Playwright smoke suite (3 tests, green).

#### Database

- **Two local Postgres roles.** `dpw_owner` owns the schema and runs migrations; `dpw_app` is the runtime role the app uses. Created on the Laragon Postgres 18 instance as well, matching production. `config/database.php` now has a `pgsql_owner` connection and `database.migrations.connection` defaults to it so `artisan migrate` always uses the owner role. Tests use the same split (`tests/Concerns/RefreshDpwDatabase` migrates as owner, transacts as app).
- **17 migrations.** `dpw_seq` sequence, tenants + users (with MFA cols, failed_logins, locked_until, registration_number, tenant_role, is_platform_admin), structure (clients, sites, section_templates, units), library (ratings with `escalate`, standards, standard_clauses, phrases, phrase_placeholders), devices + Sanctum, audits + audit_sections + audit_members, areas with the `dpw_areas_one_level` PL/pgSQL trigger (`check_violation` on sub-sub-area), items with `structure_key` and `carry_status`, photos (with `assignment` enum + `photos_exactly_one_owner_ck` CHECK), photo_upload_sessions, marks, comments, suggestions, **change_events** (append-only, with `seq`, `prev_hash`, `hash`, `op_id` unique, `meta`), conflicts, report_versions + report_builds, viewers + viewer_grants + viewer_login_codes + view_events, close-out tables (subcontractors, site_contacts with `notify_escalations`, remediations, remediation_rounds, remediation_photos, inspections, sign_offs, notification_logs), usage_events + storage_snapshots, and finally the grant-revoke on `change_events`. Self-referencing FKs (audits.previous_audit_id, audit_sections.source_section_id, areas.parent_id + source_area_id, items.source_item_id, photos.source_photo_id) are added in a follow-up `Schema::table()` after `Schema::create()` so the PK exists before Laravel builds the FK.
- **Append-only enforced at DB level.** Migration 17 revokes UPDATE, DELETE, TRUNCATE on `change_events` from `dpw_app`. Verified live and in Pest: dpw_app's SELECT works, UPDATE/DELETE/TRUNCATE each raise `permission denied for table change_events`.

#### Code

- **33 PHP backed enums** in `app/Enums/{Audit,Library,People,Access,History,Publishing,Closeout,Usage}/` cover every status, type, role, channel and action column.
- **Tenant context + Syncable.** `App\Support\Tenancy\TenantContext` (per-request singleton) + `BelongsToTenant` trait with `TenantScope` auto-fill tenant_id and global-scope every tenant-scoped query. `App\Support\Sync\Syncable` stamps `version = nextval('dpw_seq')` and `client_*_at` on every save. Two abstract bases keep models short: `TenantModel` (admin / library / reference) and `AuditSyncableModel` (audit data).
- **41 models**, each instantiating cleanly, with enum casts and the right relationships. Items have no `name` column (identified by area+number); `User::roleOnAudit()` reads from `audit_members`.
- **`ChangeLogger::record()`** writes one event inside the caller's transaction, under `SELECT ... FOR UPDATE` on the audit_section row, with `sha256(canonical_json || prev_hash)` chaining. `CanonicalJson::encode` sorts keys recursively and uses `JSON_PRESERVE_ZERO_FRACTION` so the Kotlin port can recompute the same hash. `ChainVerifier::verifyAll()` re-walks every chain; `php artisan dpw:verify-chains` is scheduled nightly at 02:15 SAST in `bootstrap/app.php`.
- **Helpers.** `Numbering::nextFree()` uses `pg_advisory_xact_lock` (transaction-scoped) so a failing callback doesn't leave an orphaned lock. `FractionalIndex::between()` is driven by `docs/fixtures/fractional-index.json` (10 happy cases, 7 invalid cases) so the Kotlin port can share the same fixture.
- **Domain services.** `AreaService` (create root + sub-area, rename) and `ItemService` (create, rate) each run in one transaction and emit a change_event. 2 Pest tests cover the create→create→rate chain and the sub-area-under-sub-area rejection (both at the service and the DB trigger).

#### DemoSeeder + acceptance

- `DemoSeeder` builds Blue Consult: 1 tenant, 1 admin (`admin@blueconsult.test` / `dpw-pilot-2026`), 1 client, 1 site, section C with 15 mills, 4 ratings (AAA / A / B / OK, with `escalate=true` on AAA and A), 40 phrases, 1 on-site audit, 13 areas, 62 items (close to the "~60" target), 106 change_events (one per area + item + rating). Retired `DevUserSeeder`.
- 6 acceptance tests cover: seed counts (13 areas, 55-70 items), dpw_app refused UPDATE / DELETE / TRUNCATE on change_events, sub-area under sub-area refused by service and DB trigger, chain intact end to end.
- **Playwright smoke suite** (`web/tests/e2e/`) boots `php artisan serve`, reseeds, signs in as the tenant admin, and verifies the dashboard + all 8 nav items render. Chromium headless, `npm run test:e2e`.

#### Deferred to W3

- **Policies.** `User::canAccessPanel()` now requires `tenant_id` + `tenant_role` (platform admins always pass) but model policies are not wired yet. W3 adds policies per model from the DOMAIN section 4 role matrix, drops the gate shortcut and writes the permission-matrix Pest test that walks every role against every action.
- **ItemComparison + previous_rating/previous_item** columns are not in W2's schema. Carry-forward lives on `source_item_id` for now; the richer "what changed since last year" diff lands with the audit list + review UI in W3.

### 20 Dec 2026 — public domain chosen

- **`https://dpw.charsleydigital.co.za`** is the production domain for the first release. It is a Charsley Digital subdomain, put in place until Blue Consult decide on their own domain (Daniel Barnard, WhatsApp 20 Dec 2026, has not picked one yet).
- Applied to: `.cursor/rules/dpw-server.mdc` (Public URL, Android release row), `docs/api/openapi.yaml` (server default), `web/.env.example` (`APP_URL`), `web/docker-compose.prod.yml` (NPM proxy comment), `android/README-RELEASE.md` (release build type and command examples). Staging domain remains `<DPW_STAGING_DOMAIN>` until a staging target is chosen.
- All email bodies, viewer invites and share links read from `APP_URL`, so moving to a client-owned domain later is an `.env` edit, a container recreate, a new NPM entry with a Let's Encrypt cert, and an Android `release` build with the new `BASE_URL`. The previous domain stays active on NPM until the Android release is out, so in-the-field phones keep working through the switch.

### 21 Dec 2026 — git remote

- Remote is `https://github.com/vassago85/DPW.git`, branch `main`. The local repo already existed with no commits; the first commit is the monorepo as it stands after phases W1 and W2. `web/.env`, `web/vendor` and `web/node_modules` stay out of git.

### 21 Dec 2026 — first production image and CI roles

- **PHP 8.5 OPcache.** OPcache is built into PHP 8.5, so `docker-php-ext-install opcache` configures and "builds" but produces no `modules/*.so`. The first production image failed at `make install-modules`. `web/docker/Dockerfile` no longer installs or enables `opcache` as a shared module. The OPcache settings in `web/docker/php/php.ini` still apply to the built-in engine.
- **CI `dpw_app` role.** The Pest job starts Postgres as `dpw_owner` only. W2 migrations `GRANT` to `dpw_app`, so CI failed with `role "dpw_app" does not exist`. The workflow now creates `dpw_app` with the same grants as `web/docker/postgres-init/10-create-app-role.sh`, then runs Pest as `dpw_app` so the append-only `change_events` tests exercise the restricted role.

### 21 Dec 2026 — W4b to W4d: copy last year, setup tree, Excel import

- After creating an audit, staff land on the section setup page (`/app/audits/{audit}/setup/{section}`), matching `web-14-Web-Setup`. The Audit setup list stays the sidebar entry; opening a row goes to the first section.
- **Copy structure from last year** copies areas, sub areas, items, lines, photos and marks from the previous audit section with the same template. Numbers stay as last year. Areas get `origin = carried` and `source_area_id`. Items get `carry_status = carried_unchecked`, `source_item_id` and the same `structure_key`. Photo files are copied to a new storage key because `photos.storage_key` is unique.
- Drag to reorder updates fractional positions and renumbers siblings in that parent only. Other areas keep their numbers.
- Postgres `ORDER BY position` follows the database collation, which is not ASCII. Sibling order and the next fractional key are therefore chosen in PHP with `strcmp`, matching DOMAIN 5.4 and the shared fractional-index fixture.
- The team table assigns a person, a role on this audit, and either all areas or a list of area numbers.
- Last year's report imports from `docs/import-template.xlsx` plus an optional photos zip. The job is queued. The setup page shows imported and rejected rows with reasons. PhpSpreadsheet 5.13 reads and writes the template.
- Livewire updates post to `/livewire-<hash>/update`, outside the Filament panel route stack. `SetTenantContextFromUser` now also runs on the web middleware group, and the panel auth middleware is persistent, so adding an area from the setup page can write a change event.
- The setup tree labels items the way the wireframe does (`02. Mills 1, 2, 5`) and items on a root area can be dragged, same as items under a sub area. If a template is still named `Section C`, the heading uses the site name so it does not read `Set up Section C, Section C`.
- Local Laragon often has no MinIO keys. Photo bytes then fall back to the local disk when `APP_ENV=local`. Production still uses the private `s3-photos` bucket.
- The wireframe Save button is omitted because every setup action writes immediately.
- Turnstile, MFA and lock emails stay deferred.

### 21 Dec 2026 — setup tree expands in place

- Clicking an area or sub area row expands it. Sub areas sit under that area, and items sit under the sub area. The sub area name form opens under the area that was clicked, not at the bottom of the tree.

### 21 Dec 2026 — setup tree reorder, rename and units

- Drag to reorder parked sibling numbers at 10000 so the unique (parent, number) key could not collide mid-write. Eloquent then skipped a final number that matched the in-memory value from before the park, so some rows stayed on 10000 and the next drag failed with Filament’s “Error while loading page”. The reorder service now reloads each row after the park, writes 1..n, and opening setup repairs any leftover 10000 numbers. Migration `2026_12_21_140000_repair_parked_reorder_numbers` does the same on deploy.
- Area and sub area names can be edited in the tree while typing. Items still have no name column (DOMAIN 3.1). On setup they are labelled by number and units, and mills can be picked on the item row.
- The demo seeder left several areas on the same fractional position. The setup tree now sorts by position, then number, so a rename cannot shuffle the list. Local demo area positions were rewritten to unique keys.

### 21 Dec 2026 — setup items sit under sub areas

- On the setup tree, **+ Item** is only on a sub area, matching `web-14-Web-Setup`. Expanding an area shows its sub areas. Items appear when the sub area is opened. DOMAIN still allows an item directly on an area, so any such item already in the data still shows under that area. The demo seeder now puts each area’s items under a sub area of the same name.

### 21 Dec 2026 — local staff avatars

- Filament’s default avatar loads initials from `ui-avatars.com`. DPW’s CSP blocks that host, so the top-right avatar rendered as a broken image. The staff panel now uses `InitialsAvatarProvider`, which draws the initials as an inline SVG. Names stay on this server.

### 21 Dec 2026 — Phrases list 500, units, clauses, tenants

- Opening **Library → Phrases** on production returned 500. DemoSeeder had written phrase category `reference`, which is an item-line type. `PhraseCategory` only allows defect, action, recommendation, standard and risk, so Eloquent threw while casting the first seeded row. The seeder now writes `standard`, and migration `2026_12_21_120000_fix_phrase_reference_category` rewrites any existing `reference` rows so the live demo data loads after deploy.
- Section templates now have a Units relation manager, and standards have a Clauses relation manager, so a tenant admin can maintain mills and clause text without touching code.
- Platform admins get a Tenants resource. Tenant admins cannot open it.
- Turnstile, MFA enforcement and lock emails stay deferred. Sign-in stays email and password so the web platform can be used while those land later.

### 21 Dec 2026 — W4a: Audit setup resource, profile page, static-analysis fixes

- **Audit setup is a real resource.** `App\Filament\App\Resources\Audits\AuditResource` replaces the W1 placeholder page. The sidebar entry keeps the same label (**Audit setup**) and icon (clipboard-document-list) so staff see no churn. The list shows every audit with coloured, iconed status badges (Planning / On site / In review / Published / Closed), the client-and-site in a description line, and sections/team counts as badges; filters cover status and year.
- **Create-audit flow in one transaction.** `App\Domain\Audits\CreateAuditService::create()` writes the `audits` row, one `audit_sections` row per picked `section_template`, one `audit_members` row for the lead auditor with `role = lead_auditor`, and a `usage_events` row with `kind = audit_created` (DOMAIN section 3.7). All inside `DB::transaction` — a partial audit never ends up in the tenant's data if any step fails. `audit_members.area_ids` stays `null` (the lead sees every area).
- **Previous-audit dropdown** on the create form enables next year's copy-structure flow (W4b): picking the audit sets `previous_audit_id`, so each `audit_sections.source_section_id` can later be filled from there.
- `App\Policies\AuditPolicy` is the first real policy: platform admins, tenant admins and lead auditors can edit their own audits; tenant admins can delete only audits that have never been published (published report versions never change, DOMAIN 3.5). Laravel auto-discovers policies in `app/Policies`.
- **User profile page**: `->profile(isSimple: false)` on the panel enables Filament's `EditProfile` at `/app/profile` with name / email / current-password / new-password / password-confirmation. `->passwordReset()` enables the forgot-password flow. Every signed-in user can keep their own details current without a tenant admin editing them for them.
- **`UsageEvent` model fixes.** The migration pins `id` to `bigIncrements` and the timestamp column to `at`, but the model was declaring `HasUuids` and relying on the default `created_at`. First `audit_created` write failed with `invalid input syntax for type bigint` and then `column "created_at" ... does not exist`. Dropped `HasUuids`, overrode `CREATED_AT = 'at'`, replaced the bogus `occurred_at` cast with `at`. Catch-this-in-tests is why W4a shipped with `tests/Feature/Audits/CreateAuditServiceTest.php` instead of discovering it in production.
- **Static-analysis hygiene.** Larastan flagged nine real type bugs that had slipped in during W3d (device table reading `$r->user?->tokens()` on an untyped `Model`, `locked_until->isFuture()` on the inferred `string` type, etc.). Added property and relation docblocks to `User`, `Device`, `Audit`, `AuditSection`, `AuditMember` and `Site`, with `/** @return BelongsTo<X, $this> */` annotations where the chain was being followed (`$audit->site->client->name`, `$device->user?->tokens()`). No runtime behaviour changed; the types just now match what the code already did.

### 21 Dec 2026 — W3e: Library resources

- The old `App\Filament\App\Pages\Library` placeholder is gone. In its place, nine real Filament resources under a collapsible **Library** group: clients, sites, section templates, ratings, phrases, phrase placeholders, standards, subcontractors, site contacts. URLs live at `/app/library/<resource>` because Filament derives the slug from the namespace; that keeps the browser URL and the sidebar hierarchy in sync, so a staff member who deep-links a tab still lands inside Library.
- Every resource uses the shared `App\Filament\App\Resources\Library\Concerns\LibraryResource` trait: platform admins and tenant admins can create/edit/delete; staff see read-only lists; tenant scoping is already applied by the `BelongsToTenant` global scope plus the `SetTenantContextFromUser` middleware from W3d, so no resource repeats a `tenant_id =` clause.
- Every resource also has its own icon (building, map pin, book, swatch, chat bubble, code bracket, book-open, wrench, envelope). Per-item icons help staff scan; Filament forbids a group icon alongside item icons, so the **Library** sidebar group itself stays as a plain label.
- Model fixes that fell out of the resources: `Phrase::standard()` replaces the stale `standardClause()` relation (the FK column is `standard_id`, not `standard_clause_id`); `Standard`, `Subcontractor` and `SiteContact` now carry a `client()` belongs-to; `PhrasePlaceholder` loses its bogus `phrase()` relation (the table is tenant-level by `key`, not per-phrase) and gains an `options` array cast; `Rating` and `SectionTemplate` casts match the actual boolean and json columns.
- The ratings form refuses to let someone add a new severity row with a colliding `code` (unique per tenant). The site-contact form auto-fills `client_id` from the chosen site so the DB constraint never surprises the user.

### 21 Dec 2026 — W3d: Users and Devices Filament resources

- `App\Filament\App\Resources\Users\UserResource` and `App\Filament\App\Resources\Devices\DeviceResource` are live, both grouped under **Users and devices** in the panel sidebar with their own icons (user-group and device-phone-mobile). The old `UsersAndDevices` placeholder page was removed; the group now holds real resources instead.
- Visibility: only platform admins and tenant admins see the Users or Devices lists. Tenant admins are scoped to their own tenant via the new `App\Http\Middleware\SetTenantContextFromUser` middleware, which binds `TenantContext` from the authenticated user so every tenant-scoped query (Devices, library tables later) filters correctly without each page having to repeat the where clause.
- Users list has an **Unlock** row action that clears `locked_until` and resets `failed_logins` when an account has been locked by the W3a brute-force listener. MFA status, lockout status and failed-sign-in count all show as badges with icons so a tenant admin can scan the row at a glance.
- Devices are view-and-revoke only: created by the sync API, never in the panel, so `canCreate()` returns false. Two actions on each row: **Revoke** (sets `revoked_at`, deletes the Sanctum token for that `device_uuid`, phone signs out on next sync) and **Revoke and wipe** (also sets `wipe_confirmed_at` so the phone drops its local DPW data on next ping). Delete is hidden because the right pattern is Revoke — it keeps the audit trail.
- `App\Filament\App\Pages\Dashboard` subclass added so the Dashboard entry gets the same hand-picked icon treatment as the rest of the sidebar (`heroicon-o-home`). Filament forbids giving a navigation group its own icon while its items also have icons, so the groups stay icon-less and each item owns its own.

### 21 Dec 2026 — pin Postgres session timezone to UTC

- `config/database.php` now sets `'timezone' => 'UTC'` on both `pgsql` and `pgsql_owner`. Without it, Postgres interprets naive Carbon datetimes written through Eloquent in its session default (which varied between Laragon, CI and production), so `locked_until` and other `timestampTz` fields silently round-tripped with a two-hour drift between app and database. Pinning the session TZ means every datetime stored is anchored to UTC and the UI layer formats to SAST where needed.

### 21 Dec 2026 — W3a: lockout, security headers and session hardening

- Five wrong passwords lock the user for 15 minutes. Counters live on `users.failed_logins` and `users.locked_until`, driven by `App\Listeners\Auth\HandleFailedLogin` (on `Illuminate\Auth\Events\Failed`) and `HandleSuccessfulLogin` (on `Login`). The policy sits in the listeners so the sync-API guard in W6 inherits it for free rather than reimplementing it.
- Custom `App\Filament\App\Auth\Login` wraps the stock Filament login page with a preflight: an account whose `locked_until` is in the future is refused with a timed message before the password is even compared. That closes the "brute force until we hit the right one" window.
- `App\Http\Middleware\SecurityHeaders` appended to the global web stack: sets `X-Content-Type-Options: nosniff`, `X-Frame-Options: DENY`, `Referrer-Policy: strict-origin-when-cross-origin`, a `Permissions-Policy` that denies camera/microphone/geolocation/FLoC, and a loose CSP. HSTS stays with NPM. CSP tightens in B11 with per-request nonces.
- `.env.example` now ships `SESSION_SECURE_COOKIE=true` and `SESSION_ENCRYPT=true` as defaults. Production `.env` should carry both — session payloads are encrypted at rest in Valkey and cookies only travel over HTTPS.

### 21 Dec 2026 — entrypoint user-count without psysh

- `run_app_bootstrap` was calling `php artisan tinker --execute='echo \App\Models\User::count();'` to decide whether to seed. Psysh printed `Writing to directory /var/www/.config/psysh is not allowed.` to the same stream, the shell captured the whole message as `user_count`, the `== "0"` check failed and `DemoSeeder` was skipped on an empty database. Replaced with `php -r` that boots the kernel directly and emits just the count. Added a regex guard so a non-numeric result logs a loud WARNING and skips seeding instead of running it against a bad count.

### 21 Dec 2026 — trust the reverse proxy and send `/` to the sign in

- Nginx Proxy Manager terminates TLS and forwards to `dpw-app:80` as plain HTTP. Laravel was seeing `http://` and emitting `http://...` asset URLs, which the browser blocked as mixed content on the HTTPS page, leaving Filament unstyled. Added `trustProxies(at: '*', ...)` in `bootstrap/app.php` so `X-Forwarded-Proto` is honoured, `url()`/`asset()` emit `https://`, and Livewire's endpoint matches the browser scheme.
- DPW is an internal tool; the public landing page belongs to Blue Consult's own site. Replaced the Laravel welcome view with a redirect from `/` to `/app` so the bare domain lands on the Filament sign in.

### 21 Dec 2026 — keep PHP runtime libraries in the image

- After compiling `pdo_pgsql`, `gd`, `zip` and `imagick`, the Dockerfile purged the `-dev` packages with `--auto-remove`. That also removed `libpq5`, `libpng16-16`, `libzip4` and `libMagickWand`. `dpw-app` then crash-looped with `could not find driver` and the public site returned 502. The image now reinstalls the runtime libraries the compiled extensions link against, then purges only the `-dev` packages, and fails the build if any required extension does not load.
- First attempt used an `ldd | dpkg-query` pipeline to derive the runtime list. On bookworm `dpkg-query` matched nothing (zero packages installed, zero held back) and the next `php` invocation died with `libxml2.so.2: cannot open shared object file`. Replaced with an explicit list: `libpq5`, `libzip4`, `libicu72`, `libonig5`, `libpng16-16`, `libjpeg62-turbo`, `libwebp7`, `libfreetype6`, `libxml2`, `libgmp10`, `libmagickwand-6.q16-6`, `libmagickcore-6.q16-6`, `libgomp1`. Add to this list whenever a new PHP extension is compiled into the image.

### 21 Dec 2026 — item names and remove on setup

- Items now have an optional short name so setup can label a finding as it is added. The printed report still uses the numbered lines. DOMAIN 3.2 and the API item schema include `name`.
- Setup can remove an item, a sub area or an area. The row is soft deleted. Removing a sub area or area also removes the items under it. Remaining siblings are renumbered.
