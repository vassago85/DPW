# DPW domain reference

DPW (Digital Plant Walk) is a structural safety and integrity audit platform. Auditors walk a plant with an Android phone, capture findings and marked-up photos offline, and the office reviews, approves and publishes the report on the web. After publishing, the same findings are tracked through repair work to sign-off.

This file is the single source of truth for both builds. `CURSOR_PROMPT_WEB.md` and `CURSOR_PROMPT_ANDROID.md` both point here. If code and this file disagree, fix the code or update this file in the same commit.

First client: Blue Consult (structural audit consultancy). Their clients are mines and plants, for example a platinum concentrator. The sample report used to design DPW is a 242 page Section C report (Milling, Mills 1 to 15) with 13 areas, about 192 rated items and 201 photos.

## 1. Words we use

| Term | Meaning |
|---|---|
| Tenant | A consultancy using DPW. Blue Consult is the first. Everything is scoped to a tenant |
| Client | The mine or company being audited |
| Site | A plant at the client, for example a central concentrator |
| Section template | A report section at a site, reused every audit, for example "C, Milling Merensky". Holds the units |
| Unit | A repeated piece of plant inside a section, for example Mill 1 to Mill 15. An item can apply to several units |
| Audit | One audit of one site in one year, for example "2025 Structural Safety and Integrity Audit" |
| Audit section | One section of an audit. One report (PDF and Word) per audit section |
| Area | Top level location inside an audit section, numbered 1, 2, 3. Example "4. Level 01, reliner platform" |
| Sub area | Exactly one level under an area, numbered within its area. In the report this is the "installation", for example "2 Level 01, column" |
| Item | One finding. Sits under an area or a sub area, numbered 01, 02 within its parent. Has an optional short name, units, lines, a rating and photos |
| Line | A numbered point inside an item: defect, risk, action, recommendation or reference. Line numbers come from their order |
| Photo | A picture of an item (finding photo) or of an area or sub area (general arrangement, no rating) |
| Mark | A shape drawn on a photo: arrow, pin, numbered point, line or circle. A mark can link to a line and then shows that line's number |
| Rating | AAA very high safety risk (take immediate action), A high risk, B moderate risk, OK installation in order. Configurable per tenant |
| Phrase | Reusable text for lines, with placeholders like `{severity}` and `{member}` |
| Change event | One append-only record of a change to one field, with who, when, where and old and new value |
| Conflict | Two offline edits to the same field from the same starting value. Both kept, reviewer picks |
| Close-out | Tracking a published finding through fix, work done, inspection and sign-off |

## 2. Hierarchy and numbering

```
Tenant
  Client
    Site
      Section template (code "C", name, units: Mill 1..15, unit label "MILL"/"MILLS")
      Audit (year, name)
        Audit section (one per section template in this audit)
          Area (number 1..n)
            Item (number 01..n, directly in the area)
            Sub area (number within area, one level only)
              Item (number 01..n within the sub area)
```

Rules:

- Sub areas cannot hold sub areas. Enforce in the database (check that `parent_id` points to an area whose own `parent_id` is null) and in both apps.
- Numbers are stored, not computed, because carried items keep last year's numbers and gaps are normal (02, 03, 04, 05, 07).
- New items get the next free number in their parent. Offline, the phone proposes a number. On sync, if that number is taken in the parent, the server assigns the next free number, logs a system change event, and returns it to the phone, which shows "Item number changed to 09 on sync".
- Areas and sub areas follow the same rule.
- Line numbers are never stored. They are the 1-based position of the line in its item, ordered by `position` (fractional index string, see 5.4). Reordering lines renumbers them everywhere, including the badges on photo marks.
- Photo numbers are never stored on capture. The report compiler assigns them when the report is built, running 1..n across the whole audit section in Table B order (area, sub area, item, photo order). General arrangement photos also get a number in that sequence at their area or sub area position.
- References like "Refer to photo: 186" are stored as a link to the photo record and print with the compiled number.

## 3. Entities

Every syncable record has these columns:

| Column | Type | Notes |
|---|---|---|
| id | uuid | Made on the phone or server. Never an auto increment for syncable rows |
| tenant_id | uuid | Scope |
| created_by, updated_by | uuid user | |
| created_at, updated_at | timestamptz | Server times |
| client_created_at, client_updated_at | timestamptz | Device times, for history display |
| created_device_id | uuid nullable | |
| version | bigint | Server sequence value of the last change (from one global sequence `dpw_seq`). Used as the sync cursor |
| deleted_at | timestamptz nullable | Soft delete only. Syncable rows are never hard deleted before publish |

### 3.1 Structure

| Entity | Key fields |
|---|---|
| tenants | name, slug, branding (logo path, primary colour), settings json |
| clients | tenant_id, name, logo_path |
| sites | client_id, name, gps (nullable) |
| section_templates | site_id, code ("C"), name ("Milling Merensky, Mills 1 to 15"), unit_label_singular ("MILL"), unit_label_plural ("MILLS"), cross_refs json (e.g. "SECTION P: CRAWL BEAMS") |
| units | section_template_id, number (int), label ("Mill 1"), position |

### 3.2 Audit

| Entity | Key fields |
|---|---|
| audits | tenant_id, client_id, site_id, name, year, status (planning, on_site, in_review, published, closed), previous_audit_id nullable, billing_status (see 3.7) |
| audit_sections | audit_id, section_template_id, lead_user_id, status (draft, in_review, approved, published), current_revision int default 0, source_section_id nullable (last year's) |
| audit_members | audit_id, user_id, role (lead_auditor, auditor, reviewer, approver), area_ids json nullable (assigned areas; null = all) |
| areas | audit_section_id, parent_id nullable (null = area, set = sub area), number int, name, asset_tag nullable, swl nullable, position, source_area_id nullable, origin (carried, added_web, added_site) |
| items | audit_section_id, area_id (area or sub area), number int, name nullable (short label used on setup and the phone; the report still prints the numbered lines), rating_id nullable, unit_ids jsonb (array of unit uuids), status (draft, ready_for_review, reviewed, changes_requested), carry_status (new, carried_unchecked, kept, updated, closed_fixed), source_item_id nullable, comparison (computed on read: unchanged, worse, improved, resolved, new), position |
| item_lines | item_id, position (fractional string), type (defect, risk, action, recommendation, reference), text, standard_id nullable, timeframe_text nullable, timeframe_years numeric nullable, photo_ref_id nullable (for "Refer to photo: n") |
| photos | item_id nullable, area_id nullable (exactly one of the two, except unassigned quick capture photos, see 9.2), kind (finding, general_arrangement), position, storage_key, sha256, width, height, mime, bytes, taken_at, gps_lat, gps_lng nullable, upload_status (pending, uploading, stored), source_photo_id nullable (last year) |
| marks | photo_id, shape (arrow, pin, point, line, circle), colour (red, yellow, blue, white), outline (white, black, none), geometry jsonb (normalised 0..1 coordinates, see 5.5), stroke (thin, normal, thick), line_id nullable (linked item_line), position |
| comments | item_id, body, resolved_at, resolved_by. Never printed. Web only |
| suggestions | item_id, target (field path, e.g. `item_lines.{id}.text` or `items.{id}.rating_id`), proposed_value jsonb, status (open, used, ignored), decided_by, decided_at. Web only |

### 3.3 Libraries

| Entity | Key fields |
|---|---|
| ratings | tenant_id, code (AAA, A, B, OK), label, description ("VERY HIGH SAFETY RISK. TAKE IMMEDIATE ACTION."), colour, severity_order int (higher is worse), in_table_a bool, needs_photo bool, escalate bool (see 9.3) |
| standards | tenant_id, code ("IMPS 007"), title, client_id nullable |
| standard_clauses | standard_id, ref, text |
| phrases | tenant_id, category (defect, action, recommendation, standard, risk), text with placeholders, standard_id nullable, usage_count, active |
| phrase_placeholders | tenant_id, key (severity, member, years), options jsonb (e.g. ["Low", "Moderate", "HIGH", "SEVERE"]) |

Rating comparison for carried items: worse if new severity_order is higher, improved if lower, unchanged if equal, resolved if the item is closed_fixed, new if no source item.

### 3.4 People, devices and access

| Entity | Key fields |
|---|---|
| users | tenant_id nullable (null = platform admin), name, email, password, is_platform_admin, tenant_role (tenant_admin, staff), mfa secrets (Filament MFA), locked_until, failed_logins, registration_number nullable (for approvers) |
| devices | user_id, device_uuid, model, os_version, app_version, registered_at, last_seen_at, revoked_at, revoked_by, wipe_confirmed_at |
| personal_access_tokens | Sanctum, one token per device, name = device uuid |
| viewers | tenant_id, client_id, name, email, company, last_login_at |
| viewer_grants | viewer_id, audit_section_id (or site_id with scope published_only), allow_pdf, allow_word, expires_at, revoked_at, invited_by |
| viewer_login_codes | viewer_id, code_hash, expires_at, used_at, attempts |
| view_events | viewer_id, audit_section_id, report_version_id, item_id nullable, action (opened_report, opened_item, downloaded_pdf, downloaded_word), ip, user_agent, at |

### 3.5 History, conflicts and publishing

| Entity | Key fields |
|---|---|
| change_events | id bigserial, seq (from dpw_seq), tenant_id, audit_section_id nullable, entity_type, entity_id, field (null for create and delete), action (create, update, delete, restore, system_renumber, conflict_resolve), old_value jsonb, new_value jsonb, user_id nullable (null = system), device_id nullable, source (phone, web, system, import), client_at, server_at, op_id uuid unique nullable (sync idempotency), prev_hash, hash |
| conflicts | audit_section_id, entity_type, entity_id, field, base_value jsonb, server_value jsonb, incoming_value jsonb, incoming_user_id, incoming_device_id, server_user_id, status (open, resolved), resolved_value jsonb, resolved_by, resolved_at |
| report_versions | audit_section_id, revision int, status (draft_build, published, superseded), reason (required for revision > 0), snapshot jsonb, pdf_storage_key, pdf_sha256, docx_storage_key, docx_sha256, page_count, photo_count, approver_user_id, approver_name, approver_registration_number, published_by, published_at |
| report_builds | audit_section_id, kind (preview_pdf, preview_docx, publish_pdf, publish_docx, rectification_pdf, rectification_docx), status (queued, running, done, failed), storage_key, error, requested_by, timings |

`change_events` is append-only: the application database role has INSERT and SELECT only on this table (no UPDATE, DELETE, TRUNCATE). `hash` is sha256 of the row's canonical JSON plus `prev_hash` of the previous event in the same audit section, so any edit to the chain is detectable. A scheduled command verifies chains nightly and alerts on a break.

### 3.6 Close-out (rectification)

Part of the build, after publishing works. The cycle per published finding:

```
Finding (rated, published)
  -> Suggested fix (repair, replace, paint, monitor, other; text; due date)
  -> Assigned to subcontractor
  -> Work done (date, subcontractor, photos of completed work, note)
  -> Inspection: Accepted (complete) or Not accepted (more work needed, with note and photos)
       Not accepted loops back to Assigned
  -> Signed off (closed)
```

| Entity | Key fields |
|---|---|
| subcontractors | tenant_id, client_id nullable, name, contact_name, email, phone |
| site_contacts | client_id, site_id, name, email, role (site_engineer, other), notify bool |
| remediations | tenant_id, item_id (published item), report_version_id, fix_type (repair, replace, paint, monitor, other), fix_text, due_date nullable (from line timeframe or set by hand), status (open, assigned, work_done, not_accepted, accepted, signed_off, cancelled), subcontractor_id nullable, current_round int |
| remediation_rounds | remediation_id, round int, assigned_at, completed_on, completed_by_name, note, submitted_by |
| remediation_photos | remediation_round_id, photo fields as in photos (storage_key, sha256, width, height, taken_at), caption, marks allowed |
| inspections | remediation_round_id, result (accepted, not_accepted), note, inspector_user_id, inspected_at |
| sign_offs | remediation_id, signed_by_user_id, signed_at, note |
| notification_logs | tenant_id, remediation_id nullable, channel (email), to_email, template, subject, provider_message_id, status (queued, sent, delivered, failed, bounced), payload_summary, at |

Status changes that send an email (Mailgun) to the subcontractor and the site contacts marked notify: assigned, work done (to inspector and site engineer), accepted, not accepted (more work needed), signed off. Every send is logged in `notification_logs` and shown in the item's close-out history.

Remediation records sync to the phone through the same sync API (section 5), so an inspector can photograph completed work and accept or not accept on site, offline.

### 3.7 Usage and billing data (no prices in code or docs)

Blue Consult runs a client's audit for about six months, roughly every second year. Billing is per audit plus hosting, not per monthly user. DPW only records the facts; prices live outside the system.

| Entity | Key fields |
|---|---|
| audits.billing_status | not_billable (test or training), billable |
| usage_events | tenant_id, audit_id, kind (audit_created, audit_section_published, audit_closed, revision_published), at, user_id |
| storage_snapshots | tenant_id, audit_id nullable, bytes_photos, bytes_reports, at (nightly) |

Admin usage view (platform admin only): per tenant and per client, audits created, audits with at least one published section, revisions, photos and storage used, and date ranges. Export to Excel. An audit counts as billable usage when its first section is published (decision in README, open to change).

## 4. Roles and permissions

Roles are per audit, except platform admin, tenant admin and viewer.

| Role | Scope | Can |
|---|---|---|
| Platform admin | All tenants | Tenants, hosting settings, usage view, support access (every support session logged) |
| Tenant admin | Own tenant | Users, devices (revoke and wipe), clients, sites, section templates, units, ratings, phrases, standards, branding, subcontractors, site contacts, viewers |
| Lead auditor | One audit | Create and set up the audit, assign areas and people, resolve conflicts, submit a section for review, everything an auditor can |
| Auditor | One audit | Capture and edit areas, sub areas, items, lines, photos and marks. Editing outside assigned areas is allowed with a warning |
| Reviewer | One audit | Edit any item, suggest, comment, use or ignore suggestions, resolve conflicts, send back, mark reviewed, approve a section |
| Approver | One audit | Publish an approved section, enter registration number, open a revision |
| Inspector | One audit (close-out) | Record inspections, accept or not accept, sign off (tenant may give this to reviewers and approvers) |
| Viewer | Granted sections | Read published versions only, item popups, download PDF or Word if allowed. No drafts, comments, history or edits |

Every API endpoint and every Livewire or Filament action checks the user's role on that specific audit through a policy. No permission checks in Blade alone.

## 5. Sync model (shared by phone and server)

### 5.1 Principles

1. The phone database is the working copy. Every edit is written to the local database and to a local outbox in one transaction.
2. Sync is two calls: push the outbox, then pull changes since the last cursor. Photos upload separately and resumably.
3. Merge is per field. Two people editing different fields of the same item never conflict.
4. Lines, photos and marks are their own records, so two people adding to one item never conflict.
5. A same-field edit from the same base value by two people is a conflict. The server keeps the value it already has, stores the incoming value in `conflicts`, flags the item, and tells the phone. Nothing is overwritten silently. Reviewers decide on the web.
6. Every push op has a client-made `op_id`. Re-sending an op returns the original result (idempotent).
7. Nothing leaves the phone outbox until the server confirms it.

### 5.2 Push op shape

```json
{
  "op_id": "uuid",
  "entity": "item | area | item_line | photo | mark | remediation | remediation_round | remediation_photo | inspection | sign_off",
  "entity_id": "uuid",
  "action": "create | update | delete",
  "fields": { "rating_id": { "base": "uuid-or-null", "value": "uuid" } },
  "data": { "...full row for create..." },
  "client_at": "2026-02-09T09:14:22+02:00"
}
```

For `update`, each field carries `base` (the value the phone saw before the edit) and `value`. Server rule per field:

| Server current | Result |
|---|---|
| equals `value` | `applied` (no-op, still acked) |
| equals `base` | apply, write change event, `applied` |
| differs from both | create conflict, keep current, `conflict` |

For `create`: insert if the id is new. If the number is taken in the parent, assign next free and return `renumbered` with the new number. Same id twice returns `duplicate` with the stored row.

For `delete`: soft delete (tombstone). Delete of a record someone else edited after `client_at` becomes a conflict of type delete.

Results per op: `applied`, `duplicate`, `conflict`, `renumbered`, `rejected` (with reason code: forbidden, locked_published, validation, not_found). Ops on a published audit section are rejected with `locked_published`, except close-out entities.

### 5.3 Pull

`GET /api/v1/sync/pull?audit_section_id=...&cursor=...` returns rows (full current state) with `version > cursor`, tombstones, open conflicts for this user, and the next cursor. Paged by `limit`. The phone upserts rows it did not change locally. For rows with pending local ops, the phone keeps its local field values for fields still in the outbox and takes server values for the rest.

### 5.4 Ordering

`position` is a fractional index string (lexicographic, e.g. "a0", "a0V", "a1"). Inserting between two items creates a key between their keys, so two offline reorders rarely clash and never need renumbering of siblings. Use the same algorithm on both sides (port a small, well-known fractional indexing implementation; write tests with shared fixtures in `docs/fixtures/fractional-index.json`).

### 5.5 Mark geometry

Coordinates are normalised to the original image: x and y from 0 to 1, origin top-left, after EXIF orientation is applied. Stroke widths are a fraction of the image's shorter side (thin 0.004, normal 0.007, thick 0.012). The badge radius is 0.022 of the shorter side.

| Shape | geometry |
|---|---|
| arrow | `{ "from": [x, y], "to": [x, y] }` head at `to` |
| line | `{ "from": [x, y], "to": [x, y] }` |
| pin | `{ "at": [x, y] }` tip at `at` |
| point | `{ "at": [x, y] }` numbered badge |
| circle | `{ "center": [x, y], "rx": r, "ry": r }` ellipse |

Badge: if `line_id` is set, the mark shows the linked line's current number in a badge near the end of the shape (arrow: tail, line: `to`, circle: top right, pin: head, point: itself). Outline: a 1.5x wider stroke under the shape in white or black, or none. Default outline is white.

The same geometry renders on the phone (Compose Canvas), on the web editor (SVG), in the client viewer (SVG overlay) and in the PDF and Word report (SVG overlay in HTML for the PDF; a flattened PNG with marks drawn on for Word). Shared fixtures in `docs/fixtures/marks.json` check that all renderers agree.

## 6. Report layout (audit report)

One report per audit section, as PDF (primary) and Word (.docx).

1. Cover: client and site, "{year} STRUCTURAL SAFETY & INTEGRITY AUDIT" (the audit name), "AUDIT REPORT SECTION No. {code}", "AREA: {section name}", "AUDIT FINDINGS". Tenant logo, client logo if set.
2. Table A, high safety risk summary: only items whose rating has `in_table_a` (AAA and A). Legend of those ratings at the top of each table page. Same hierarchy as Table B. An area with none prints "NO HIGH-RISK ITEMS IN THIS SECTION".
3. Cross references to other sections (from section template `cross_refs`).
4. Table B, full list of every rated item. Legend of all ratings at the top of each table page.
5. Photo sheet divider: list of areas, then "ALSO REFER TO AUDIT SECTIONS:" and the cross refs.
6. Photo pages: one page per photo. Area heading, "PHOTO {n}: {sub area or area name}", unit list, the item's numbered lines, rating. General arrangement photos print with no rating.
7. Sign-off: approver name and registration number, revision number and publish date. Exact placement to confirm with Blue Consult.

Table columns (A and B): No. | Installation and location | Defect / safety risk / action | Photo No. | Risk rating.

Rows: area heading row ("1. AREA 1: MILL BASE, TRUNNION OIL ROOM & SURROUND PLATFORM"), sub area row ("3 MILL SURROUND PLATFORM"), item rows (item number "02", unit list, numbered lines, photo numbers, rating). Heading rows repeat with "CONTINUED." when a table breaks across pages.

Unit list format: one unit "MILL Nᴼ. 4", several "MILLS Nᴼ. 1; 2; 5; 9; 10; 13 & 15" (semicolons, ampersand before the last). All units: "MILLS Nᴼ. 1 - 15"? Confirm with Blue Consult; default to listing them all.

Running header on every page except the cover: client, site, audit name, "AUDIT REPORT SECTION No. {code}". Running footer: "{code}. {SECTION NAME} - {SITE} - AUDIT {year}   Page x of y". Draft builds print a diagonal "DRAFT" watermark and "Draft built {datetime}".

Sample item row, as it prints:

```
02 | MILLS Nᴼ. 1; 2; 5; 9; 10; 13 & 15 | 1. SEVERE corrosion of platform beams and connections.
   |                                   | 2. Replace steelwork where necessary.          | 5 | AAA
```

Acceptance test for the report: rebuild an existing Blue Consult section report from imported data and compare it page by page with their current PDF.

## 7. Rectification report

One click from the web (close-out tracker) for an audit section, or for a whole audit, as PDF and Word:

1. Summary: counts by status (signed off, accepted, work done waiting for inspection, not accepted more work needed, assigned, open, overdue) and by rating.
2. Rectified items: item, location, finding (lines), fix, subcontractor, date completed, inspected by and when, signed off by and when, before photo (marked) and after photo.
3. Items needing more work: same columns plus the latest "not accepted" note and photo.
4. Open and overdue items: due date from the timeframe, days overdue.
5. Filters before export: rating, area, status, subcontractor, date range.

## 8. Fixed product rules

- Design standard for every screen: intuitive, simple and effective. When a feature is added, look again at menus, process and the user's path so the product never becomes a patchwork.
- Data, photos, reports and backups are stored and hosted in South Africa.
- Nothing published ever changes. Corrections open a new revision with a reason.
- No audit content goes to third-party analytics or AI services. Email bodies carry links and short summaries, never photos or full findings.
- No prices anywhere in the product or docs.

## 9. Extensions after the January prototype

Five features Paul chose on 20 December 2026. They are not part of the January prototype. Build them in phases W12 (web) and A10 (Android) once the prototype is with Blue Consult. Site plan pins were considered and left out.

### 9.1 Voice to text for findings

Auditors dictate a point instead of typing with gloves on.

- Phone only. A microphone button on the point text field (capture an item, pick a phrase, close out an item, inspection note).
- Recognition runs on the phone only, never in a cloud service, so no audio or audit text leaves the device. Use Android's on-device speech recogniser; offer the button only where the phone supports on-device recognition for English, and prefer South African English (en-ZA) where the language pack exists. Where it is not supported, hide the button (the user's own keyboard dictation still works and is the user's choice).
- The text lands in the field for editing before it is saved. Nothing is saved from audio alone, and no audio is stored.
- After dictation, offer up to three matching phrases from the library ("Use phrase" chips) so dictated text can snap to the standard wording.
- No new tables. Change events record `source = phone` as usual; add `input_method` (typed, dictated, phrase) to the change event meta for usage insight.

### 9.2 Quick capture

Shoot photos while walking and assign them to items afterwards, so nobody stops at every beam.

- New photo state: a photo can be unassigned. Add `audit_section_id` to photos and allow `item_id` and `area_id` both null only when `assignment = unassigned`. Column `assignment` (unassigned, assigned, discarded).
- Optional rough location while shooting: the auditor may pick the current area before a burst, which sets `area_hint_id` (not the photo's parent).
- Assigning: pick one or more photos from the "To assign" tray, then pick an item, or "New item from these photos" (opens capture an item with the photos attached), or "General arrangement for this area or sub area", or "Discard". Assignment is a normal field update, synced and logged.
- Marks can be drawn before or after assignment. Linking a mark to a point needs the photo to be on an item first.
- Publish check gains "No unassigned photos" (discarded photos are ignored and never printed).

### 9.3 AAA escalation

An immediate action rating tells the site engineer straight away, rather than waiting for the report.

- Ratings gain `escalate` (bool). AAA has it on by default.
- When an item gets an escalating rating (from a phone sync or the web), the server creates an escalation and queues the email with a 10 minute hold. If the rating changes away within the hold, the escalation is cancelled and nothing is sent, so a mis-tap does not email the mine.
- One escalation per item per escalating rating. Edits to the item after sending do not resend. If the rating goes away and comes back later, a new escalation is made.
- Recipients: site contacts with `notify_escalations` on, plus the audit's lead auditor in copy. Email by Mailgun, logged in `notification_logs`.
- The email carries a short summary only: site, area, sub area, item number, units, rating and the first point, marked "Preliminary finding, not yet reviewed", with a link. The link opens an escalation page in the viewer showing that one item with its marked photo. Recipients need a viewer grant for the site; the page shows only escalated items, never other drafts.
- The site engineer can press "Acknowledge" on that page. Acknowledged time and person show on the web item, the dashboard and the review queue.
- Tenant and audit settings: escalation on or off (default on), hold minutes (default 10).

| Entity | Key fields |
|---|---|
| escalations | tenant_id, audit_section_id, item_id, rating_id, triggered_by, triggered_at, send_after, sent_at, cancelled_at, cancel_reason, acknowledged_by_viewer_id, acknowledged_at |
| site_contacts | add notify_escalations bool |

### 9.4 Year-on-year trends

A dashboard showing which mills or areas are getting worse between audits.

- Matching across years uses `structure_key` (see 9.6): areas, sub areas and items keep the same key when carried forward, so the same platform or beam is compared with itself. New items get a new key.
- Measures per audit year, for each area, sub area and unit (mill): count of items by rating, a risk score (sum of each item's rating `severity_order`), items worse, improved, unchanged, resolved and new against the previous audit, and, once close-out is in use, the share of last audit's findings signed off.
- Views: by area (default), by unit (mill), by rating. A simple chart per row (counts by rating per audit year) and a table sorted by "most worse first". Filters: section, area, rating, audit years.
- Staff see it for any audit. Mine engineers see it in the viewer for their own sites, built from published versions only.
- Exports: Excel, and a PDF and Word one-pager per section for Blue Consult to hand to the client.
- Trends need at least two audits on DPW for the same site, or one imported previous audit (W4 import).

### 9.5 Structure key

Add `structure_key` (uuid) to areas and items. It is set when the record is first created and copied unchanged when the record is carried to a new audit. Year-on-year trends (9.4) depend on it. Backfill: for carried records, take the source record's key; for imported previous audits, new keys.

(QR tags on structures were considered on 20 December 2026 and dropped — scanning did not fit the sample report workflow. See DECISIONS-LOG.)
