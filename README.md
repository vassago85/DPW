# DPW

DPW (Digital Plant Walk) is a platform for structural safety and integrity audits. Auditors walk a plant with an Android phone and capture findings, photos and photo markup with no signal. The office reviews, approves and publishes the report as PDF and Word on the web. Mine engineers view published reports online, and every finding can then be tracked through repair, inspection and sign-off. First client: Blue Consult. Built by Charsley Digital.

## Stack

| Part | Stack |
|---|---|
| Web platform and API | Latest stable Laravel (13.x) on the latest stable PHP its packages support (8.6 released 19 Nov 2026), Filament (5.x) on Livewire (4.x) for the staff panel, Livewire for the mine engineer viewer, PostgreSQL, Valkey or Redis with Horizon for queues, Sanctum for phone tokens, Pennant for feature flags |
| Reports | Gotenberg (headless Chromium) for PDF, phpoffice/phpword for Word, Filament exports for Excel |
| Android app | Kotlin (2.5.x), Jetpack Compose with Material 3, Room 3 with SQLCipher (encrypted, offline database), WorkManager (background sync and resumable uploads), CameraX, Ktor client with kotlinx.serialization, Hilt, DataStore, Tink (photo file encryption), Coil |
| Files | S3-compatible object storage hosted in South Africa (MinIO), private, signed links only |
| Security | Cloudflare Turnstile on sign in, two-factor sign in (Filament MFA) for reviewers, approvers and admins, per-audit roles with policies, append-only hash-chained change log, device registration with remote wipe, TLS, encryption at rest on server and phone |
| Email | Mailgun (close-out notifications, viewer sign-in codes, invites) |
| Hosting | One Docker Compose stack on a server in South Africa, backups to a second South African location |
| Tests and CI | Pest, Larastan, Pint, OpenAPI contract tests on the web; JUnit, Turbine, Compose UI tests and WorkManager tests on Android; GitHub Actions |

Versions in brackets are current at 20 December 2026. Both prompts tell Cursor to check and use the latest stable versions when it installs, never an older major.

Brand: navy #0B2545 and amber #F2A900. Logos in `assets/brand/`.

## How to build it with Cursor

1. Create one private repo (monorepo) and copy this whole folder into its root, including `.cursor/` and `assets/`.
2. Web first. Open `docs/CURSOR_PROMPT_WEB.md`, paste Part A into a new Cursor chat, then paste phases W1 to W11 one at a time. After each phase, run the tests, tick the acceptance list, commit.
3. Android from when W6 (the sync API) is done. Open `docs/CURSOR_PROMPT_ANDROID.md`, paste Part A into a new chat, then phases A1 to A9 one at a time. A1 to A5 can start earlier against a mock server built from `docs/api/openapi.yaml`.
4. Start a fresh Cursor chat every two or three phases and paste Part A again, so Cursor rereads the spec.
5. The Cursor rule in `.cursor/rules/dpw-standards.mdc` applies to every chat automatically.

Suggested order across both: W1, W2, W3, W4, W5 (report first, because matching Blue Consult's current report is what they will judge), W6, then A1 to A6 alongside W7 and W8, then W9 with A7, then W10, A8, W11, A9, pilot.

After the January prototype is with Blue Consult, add the four extras with `docs/CURSOR_PROMPT_PHASE_EXTRAS.md` (steps X1 to X6): voice to text, quick capture, AAA escalation and year-on-year trends. They are kept out of the prototype so the 8 January date holds. (QR tags on structures were on the original list and were dropped on 20 December 2026 — see DECISIONS-LOG.)

## Files in this pack

| File | What it is |
|---|---|
| README.md | This file: stack, how to use, decisions |
| .cursor/rules/dpw-standards.mdc | Always-on Cursor rule with the product standards |
| docs/DOMAIN.md | Shared domain: terms, hierarchy and numbering, every entity, roles, sync and conflict rules, mark geometry, report layout, close-out cycle, rectification report, usage tracking, and section 9 for the extras |
| docs/CURSOR_PROMPT_WEB.md | Web platform and API: master prompt, technical spec, 11 phase prompts with acceptance lists |
| docs/CURSOR_PROMPT_ANDROID.md | Android app: master prompt, technical spec, 9 phase prompts with acceptance lists |
| docs/CURSOR_PROMPT_PHASE_EXTRAS.md | Stand-alone prompt to add the four extras to the built product, web and app, steps X1 to X6 with acceptance lists |
| docs/api/openapi.yaml | API contract between phone and server (OpenAPI 3.1, validated; version 1.1 adds the extras' fields) |
| docs/SCREENS.md | Every screen mapped to its wireframe, mockup and spec section, plus written specs for the extras' screens |
| docs/DECISIONS-LOG.md | Log for decisions Cursor makes while building (starts with the open decisions below) |
| docs/wireframes/png/ | 29 screens as PNG: app-*, web-*, mock-*, closeout-* |
| docs/wireframes/pdf/ | Same screens as PDFs: Android app, web platform, app mockups, close-out, and all in one |
| assets/brand/ | DPW logo (colour, navy, white), icon SVG and PNG |

Keep Blue Consult's sample reports and client photos out of the repo. Use them only on your own machine for the report acceptance test.

## Decisions to make

Needed before you start (defaults are already in the prompts, change them in Part A if you want something else):

1. Repo layout: one monorepo with `/web`, `/android`, `/docs` (default) or two repos.
2. Android application id and package: `za.co.charsleydigital.dpw` (default).

Can wait until the phase that needs them:

3. Second South African backup location (W10). Hosting is decided: own isolated Docker Compose stack on the shared Johannesburg box (41.72.157.26) at `/opt/dpw`, alongside the other Charsley Digital projects. See `docs/DEPLOY.md`, `C:\laragon\www\.cursor\rules\dpw-server.mdc` and `.cursor/rules/server-standard.mdc`.
4. When an audit counts for per-audit billing: when its first section is published (default) or when it is created (W10, no prices in the system).
5. Minimum Android version: Android 10 proposed; check Blue Consult's phones (A1).
6. Subcontractors only receive emails in the first release; staff or the inspector record work done. A subcontractor upload link can come later (W9).
7. Close-out covers AAA and A findings by default, with a setting to include B (W9).
8. Items can have more than one photo; Table B then lists all photo numbers for the item. Confirm with Blue Consult (W5).
9. From Blue Consult: where the sign-off, registration number and logos go in the report, and the Word source of a recent report for the layout test (W5).
10. App lock and offline time limit on phones: off by default, Blue Consult's choice (A8).
11. Voice to text runs on the phone only, so the microphone shows only on phones with on-device speech recognition (newer Android versions with the language pack). Older phones type as today. Check against Blue Consult's phones before X3.
12. AAA escalation waits 10 minutes after sync before emailing, so a mis-tap can be undone without emailing the mine. Set to 0 if you want it instant (X4).
13. Escalation emails go before a reviewer has checked the finding and are marked "Preliminary finding, not yet reviewed". Confirm Blue Consult is happy for unreviewed AAA findings to reach the mine (X4).
