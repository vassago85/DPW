# DPW extras: Cursor prompt to add four features after the January prototype

Paul chose these on 20 December 2026: voice to text, quick capture, AAA escalation and year-on-year trends. They are not part of the January prototype. Use this file once the prototype is with Blue Consult.

(QR tags on structures were on the original list and were dropped on 20 December 2026 — scanning did not fit the sample report workflow. See DECISIONS-LOG.)

How to use it:

1. Make sure `docs/DOMAIN.md` in the repo has section 9 (it does in this pack). Pull the latest code.
2. Paste **Part A** into a new Cursor chat. It makes Cursor read the current code before changing anything.
3. Paste the steps in Part B one at a time, in order. Each step says whether it touches the web, the app or both, and ends with an acceptance list. Run both test suites and commit before the next step.
4. Start a fresh chat after two or three steps and paste Part A again.

Order and why: X1 adds the `structure_key` that year-on-year trends rely on. X2 changes the photo model, so it goes before anything else touches photos. X3 is phone only and independent. X4 needs the close-out email set-up from W9. X5 comes last because it reads the most of the existing data.

| Step | Feature | Web | App |
|---|---|---|---|
| X1 | Structure key (foundation) | yes | yes |
| X2 | Quick capture | yes | yes |
| X3 | Voice to text | no | yes |
| X4 | AAA escalation | yes | small (status only) |
| X5 | Year-on-year trends | yes | no |

---

## Part A. Master prompt (paste first)

```text
We are adding five features to DPW (Digital Plant Walk), which is already built and in use. This monorepo has /web (Laravel, Filament, Livewire, PostgreSQL), /android (Kotlin, Compose, Room 3, WorkManager) and /docs.

Before you change anything:
  1. Read docs/DOMAIN.md fully, especially section 9 (the five features) and sections 3, 5 and 6.
  2. Read docs/CURSOR_PROMPT_PHASE_EXTRAS.md (this file) and docs/api/openapi.yaml.
  3. Read the current code for the parts each step touches: models, migrations, domain services in web/app/Domain, policies, the sync PushProcessor and PullBuilder, the bundle builder, the Android Room entities, DAOs, repositories, outbox and sync workers, and the screens the step changes. List what you found and how the step will fit, before writing code.

Rules:
  - Build on the existing models, services and screens. Do not create parallel versions of things that exist.
  - Do not break sync. Every new syncable field or entity goes through the same op format, per-field merge, conflict handling, idempotency and cursor as the rest (DOMAIN.md section 5). Older app versions in the field must keep syncing: the server ignores unknown fields it does not expect and the app ignores fields it does not know. Bump the API minor version in openapi.yaml for additions.
  - Do not break the audit trail. Every change to audit data goes through the domain services and writes change events. change_events stays append-only.
  - Migrations are additive (new columns nullable or with defaults, backfills in separate migrations or commands). No destructive changes to existing columns. Room migrations with tests.
  - Published report versions never change. New features read published snapshots, never alter them.
  - All data stays in South Africa. No cloud speech, analytics or AI services.
  - Design standard: intuitive, simple and effective. Each feature must fit the existing menus and flows; look again at the screens it touches so nothing feels bolted on. Sentence case, no em dashes.
  - Latest stable versions of any new library.
  - Update docs/DOMAIN.md, docs/api/openapi.yaml and docs/SCREENS.md in the same commit if anything changes from the spec, and log decisions in docs/DECISIONS-LOG.md.
  - Tests with every step; both suites green before you say a step is done.

Do one step at a time. At the end of each step, list what changed, what is left, and anything that needs my decision.
```

---

## Part B. Steps (paste one at a time)

### X1. Structure key (web and app)

```text
Step X1: structure key. Read docs/DOMAIN.md 9.6.
Web:
  1. Migration adding structure_key (uuid, nullable at first) to areas and items, with an index on (structure_key).
  2. Set structure_key on create in the domain services. Copy it unchanged when carrying areas and items to a new audit (the "Copy structure from last year" service and the import).
  3. Backfill command: for every carried record, walk source_area_id and source_item_id back to the oldest record and use one key for the whole chain; give every other record a new key. Then make the column not null.
  4. Include structure_key in the bundle, pull rows and create ops (openapi.yaml Area and Item).
App:
  5. Room migration adding structure_key to areas and items; set it on create; keep it when the phone creates records offline.
  6. Map it in DTOs and the bundle import.
Tests: carry-over keeps keys across three audit years; backfill gives one key per chain; a phone-created item syncs with its key; older app versions without the field still sync (server assigns a key).
```

Acceptance:
- [ ] Every area and item has a structure_key; carried records share their source's key.
- [ ] A phone without the update still syncs and the server fills the key.
- [ ] Room migration test passes.

### X2. Quick capture (web and app)

```text
Step X2: quick capture. Read docs/DOMAIN.md 9.2 and the screen specs for "Quick capture" and "To assign" in docs/SCREENS.md.
Web:
  1. Migration: photos gets audit_section_id (backfilled from item or area), assignment (unassigned, assigned, discarded; default assigned), area_hint_id nullable. Relax the item_id/area_id rule so both may be null only when assignment = unassigned. Update the database constraint.
  2. Sync: accept creates of unassigned photos and updates of item_id, area_id, kind and assignment through the existing per-field merge. Two phones assigning the same photo to different items is a normal conflict for the reviewer.
  3. Web "To assign" panel on the Review queue (tab with a count): thumbnails grouped by area hint, assign to an item, new item from photos, general arrangement, discard. Logged as change events.
  4. Publish checklist gains "No unassigned photos". The report compiler ignores discarded photos.
App:
  5. Room migration for the new photo columns.
  6. Quick capture screen: big shutter, optional "Current area" picker, burst counter, photos saved encrypted as today with assignment = unassigned. Entry points: a camera button on the Areas screen and on My audits for the open audit.
  7. To assign tray: grid of unassigned photos with multi-select; actions Assign to item, New item from these photos, General arrangement here, Discard. A badge with the count on the Areas screen.
  8. Marks can be drawn on unassigned photos; linking to a point waits until the photo is on an item.
Tests: unassigned photo syncs and uploads; assignment syncs; conflicting assignments create a conflict; publish blocked by unassigned photos; discarded photos never print.
```

Acceptance:
- [ ] An auditor can shoot 30 photos walking an area without opening any item, then assign them in under a minute per item.
- [ ] Unassigned photos upload with the same resumable protocol and never print.
- [ ] Publish shows "No unassigned photos" and blocks until it passes.

### X3. Voice to text (app)

```text
Step X3: voice to text on the phone. Read docs/DOMAIN.md 9.1 and the screen spec "Voice to text" in docs/SCREENS.md.
  1. A VoiceInput component in core/ui: microphone button that uses Android's on-device speech recogniser only (check on-device recognition support at runtime; prefer en-ZA, fall back to en-GB or en-US on-device packs). If on-device recognition is not available on the phone, do not show the button. Never use a recogniser that sends audio off the phone.
  2. Where the phone supports it, offer to download the on-device language pack once, with a plain explanation, on Wi-Fi.
  3. Listening state: large stop button, live partial text, works with gloves (whole bar is the tap target). Text goes into the field for editing; nothing saves until the user saves the point as today.
  4. After dictation, show up to three "Use phrase" chips from a simple local match against the phrase library (normalised words, simple scoring; no network).
  5. Add the button to: point text on Capture an item, Type my own on Pick a phrase, Close out an item notes, inspection note.
  6. Record input_method (typed, dictated, phrase) in the op meta so the server stores it in the change event meta. Server: accept and store it, no other change.
  7. Microphone permission requested on first tap only, with a plain reason.
Tests: button hidden when on-device recognition is unavailable; partial and final results fill the field; phrase suggestions rank sensibly on fixtures; no network call during dictation (test with a network-blocking rule).
```

Acceptance:
- [ ] Dictation works in flight mode on a supported phone.
- [ ] No audio or text leaves the phone during dictation.
- [ ] Phones without on-device recognition show no microphone button and nothing breaks.

### X4. AAA escalation (web, small app change)

```text
Step X4: AAA escalation. Read docs/DOMAIN.md 9.3 and the screen specs "Escalation email and page" and "Escalation badges" in docs/SCREENS.md. Reuse the Mailgun set-up, notification_logs, site_contacts and the viewer from W8 and W9.
Web:
  1. Migrations: ratings.escalate (AAA true by default), site_contacts.notify_escalations, escalations table, tenant and audit settings (escalation on, hold minutes default 10).
  2. EscalationService hooked into the item rating change in the domain service (so it fires for phone sync and web edits alike): create escalation with send_after = now + hold; cancel if the rating leaves an escalating rating before send_after; one per item per escalating rating.
  3. SendEscalation job at send_after: email site contacts with notify_escalations, copy the lead auditor; short summary only (site, area, sub area, item number, units, rating, first point, "Preliminary finding, not yet reviewed") and a link. Log in notification_logs.
  4. Viewer escalation page: that item only, marked photo, points, rating, Acknowledge button. Access needs a viewer grant for the site; tests that it shows nothing else.
  5. Badges: dashboard stat "Escalated, not acknowledged", review queue flag, item page line "Escalated to [names] at [time]. Acknowledged by [name] at [time]".
  6. Library: escalate switch on ratings; site contacts get the notify_escalations switch.
App:
  7. Pull includes escalation status for items (read only). Show a small "Escalated" or "Escalated, acknowledged" line on the item and in the sub area list. Show a one-line note on the rating chips: "AAA emails the site engineer 10 minutes after it syncs."
Tests: rating to AAA then back within the hold sends nothing; AAA held past the hold sends once; edits after sending do not resend; AAA, then A, then AAA a day later sends twice; viewer without a site grant cannot open the page; acknowledge records person and time.
```

Acceptance:
- [ ] An AAA set on site emails the site engineer within the hold time after the phone syncs.
- [ ] A mis-tap corrected within the hold sends nothing.
- [ ] The email has no photos or full findings; the page shows only that item.
- [ ] Acknowledgement shows on the web and the phone.

### X5. Year-on-year trends (web)

```text
Step X5: year-on-year trends. Read docs/DOMAIN.md 9.4 and the screen spec "Trends" in docs/SCREENS.md. Needs X1.
  1. TrendsService that reads published report snapshots (not live drafts) per site and section template, matched by structure_key: per area, sub area and unit, counts by rating per audit year, risk score (sum of severity_order), worse, improved, unchanged, resolved, new against the previous audit, and the share of last audit's findings signed off when close-out data exists.
  2. Cache results per published version (recompute when a new version publishes).
  3. Staff page "Trends" under Dashboard: filters (site, section, area, rating, years), views by area (default), by unit (mill), by rating; one small bar chart per row (counts by rating per year, using the rating colours), sorted by most worse first; click a row to see the items behind the numbers.
  4. Viewer tab "Trends" for mine engineers, published data for their sites only.
  5. Exports: Excel, and a one-page PDF and Word summary per section built from the same data object.
  6. Empty state when fewer than two audits exist: say what is needed ("Trends need two published audits of this site, or an imported previous audit").
Tests: fixtures with three audit years give known counts and scores; items matched by structure_key across a renamed area; viewer sees only their sites; exports match the page.
```

Acceptance:
- [ ] The page shows which mills and areas got worse between audits, with the items behind each number.
- [ ] Numbers come only from published versions and match the reports.
- [ ] Mine engineers see trends for their own sites only.
- [ ] Excel, PDF and Word exports match the page.

### X6. Check and tidy

```text
Step X6: walk every screen these steps touched against docs/SCREENS.md and the design standard. Count taps for: quick capture of 10 photos and assigning them, dictating a point. Remove any step that is not needed. Update the user guides (docs/USER-GUIDE-WEB.md and docs/USER-GUIDE-APP.md) with one short section per feature. Log open questions in docs/DECISIONS-LOG.md.
```

Acceptance:
- [ ] Each feature has a short user guide section.
- [ ] No menu gained more than one new item; everything else sits in existing screens.
