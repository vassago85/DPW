# DPW screens

Every screen, its wireframe file and where it is specified. Images are in `docs/wireframes/png/` (2x resolution). The same screens as PDFs, one page per screen with its title, are in `docs/wireframes/pdf/`.

Wireframes are grey on purpose: they fix layout, wording and flow. Mockups (`mock-*.png`) show the visual style with placeholder colours; the real brand is navy #0B2545 and amber #F2A900 with the logos in `assets/brand/`. Where a wireframe shows "Logo", use the tenant's logo next to the DPW logo. Names like [Auditor A] and [Subcontractor A] are placeholders.

## Android app

| # | Screen | Wireframe | Mockup | Spec |
|---|---|---|---|---|
| 0 | Capture flow on site (overview) | app-00-Main.png | | ANDROID B7 |
| 1 | Sign in | app-01-App-SignIn.png | | ANDROID B7, B9; phase A3 |
| 2 | My audits | app-02-App-Audits.png | mock-21-Mock-Audits.png | ANDROID B4, B7; phase A3 |
| 3 | Areas | app-03-App-Areas.png | mock-22-Mock-Tree.png | ANDROID B7; phase A4 |
| 4 | Add area, sub area or item | app-04-App-AddArea.png | | DOMAIN 2; ANDROID B7; phase A4 |
| 5 | Area with sub areas | app-05-App-Area.png | mock-22-Mock-Tree.png | ANDROID B7; phase A4 |
| 6 | Sub area with items | app-06-App-SubArea.png | mock-22-Mock-Tree.png | ANDROID B7, B8; phase A4 |
| 7 | Capture an item | app-07-App-Item.png | mock-23-Mock-Item.png | ANDROID B7, B8; phase A4 |
| 8 | Pick a phrase | app-08-App-Phrases.png | | DOMAIN 3.3; ANDROID B7; phase A4 |
| 9 | Mark up a photo | app-09-App-Markup.png | mock-24-Mock-Markup.png | DOMAIN 5.5; ANDROID B6; phase A5 |
| 10 | Sync status | app-10-App-Sync.png | mock-25-Mock-Sync.png | DOMAIN 5; ANDROID B3; phase A6 |
| 11 | Close out an item (inspector) | closeout-27-App-Closeout.png | | DOMAIN 3.6; phase A7 |
| | Camera | none (standard CameraX screen with last year's photo overlay toggle) | | ANDROID B5; phase A5 |
| | Close-out list | none (list like screen 6, filters: needs inspection, not accepted, overdue) | | phase A7 |

## Web platform

| # | Screen | Wireframe | Spec |
|---|---|---|---|
| 0 | Review flow (overview) | web-11-Flow-Web.png | WEB B8 |
| 1 | Sign in (Turnstile, then 2FA) | web-12-Web-SignIn.png | WEB B8, B11; phase W3 |
| 2 | Dashboard | web-13-Web-Dashboard.png | WEB B8; phase W7 |
| 3 | Audit setup and team | web-14-Web-Setup.png | WEB B8; phase W4 |
| 4 | Review queue | web-15-Web-Review.png | WEB B8; phase W7 |
| 5 | Tidy up an item (conflicts, suggestions, history) | web-16-Web-Item.png | WEB B4, B8; phase W7 |
| 6 | Approve and publish | web-17-Web-Publish.png | WEB B7, B8; phase W8 |
| 7 | Report preview | web-18-Web-Preview.png | DOMAIN 6; WEB B7; phase W5 |
| 8 | Share with the mine | web-19-Web-Share.png | WEB B9; phase W8 |
| 9 | Mine engineer view with item popup | web-20-Web-Client.png | WEB B9; phase W8 |
| 10 | Close-out flow (overview) | closeout-26-Flow-Closeout.png | DOMAIN 3.6 |
| 11 | Close-out tracker and rectification report | closeout-28-Web-Closeout.png | DOMAIN 3.6, 7; WEB B10; phase W9 |
| | Photo markup editor (web) | none (same tools as app-09 on a larger canvas) | WEB B8; phase W7 |
| | Library: ratings, phrases, standards, templates, units, subcontractors, site contacts | none (standard Filament resources) | WEB B8; phase W3 |
| | Users and devices | none (standard Filament resources, Revoke and wipe action) | WEB B8, B11; phase W3 |
| | Usage (platform admin) | none (table with filters and Excel export, no prices) | DOMAIN 3.7; phase W10 |

## Reports

| Output | Layout | Spec |
|---|---|---|
| Audit report, PDF and Word | Cover, Table A, cross refs, Table B, photo divider, one page per photo, sign-off | DOMAIN 6; WEB B7 |
| Rectification report, PDF and Word | Summary, rectified, needs more work, open and overdue | DOMAIN 7; WEB B10 |
| Table B and close-out exports | Excel | WEB B7, B10 |

## Extras after the January prototype (specs, no wireframe images yet)

Built with `docs/CURSOR_PROMPT_PHASE_EXTRAS.md`. Domain in `docs/DOMAIN.md` section 9. Each screen reuses the existing layout, header and sync pill; only what is new is described.

### Phone

| Screen | Spec | Step |
|---|---|---|
| Quick capture | Full-screen camera. Top: back arrow, "Quick capture", sync pill. Under the header a pill "Area: [name] ▾" (optional, "Not set" by default) to tag the burst. Bottom: large shutter in the centre, flash on the left, a counter on the right ("12 taken") that opens the To assign tray. No forms, no rating, no points. | X2 |
| To assign tray | Header "To assign (12)". Grid of thumbnails, three across, grouped by area hint with a small heading per group. Tap to select, selected thumbnails show a tick. Bottom bar appears when something is selected: "Assign to item", "New item", "General arrangement", "Discard". Assign to item opens the area tree with a search box. | X2 |
| Areas, with extras | Header gains a camera icon button (Quick capture). A row "12 photos to assign ›" appears above the area list when the tray is not empty. | X2 |
| Voice to text | Point text fields gain a microphone button at the right edge. Listening state replaces the keyboard area: "Listening..." with live text, a large "Stop" button filling the width, "Cancel" text button. After stopping, the text sits in the field and up to three "Use phrase: ..." chips show under it. | X3 |
| Escalation status | On Capture an item, under the rating chips when AAA is chosen: "AAA emails the site engineer 10 minutes after it syncs." After sending: "Escalated to the site engineer, 9 Feb 11:12" and later "Acknowledged by [name], 9 Feb 11:40". In sub area lists, a small "Escalated" tag on the item card. | X4 |

### Web

| Screen | Spec | Step |
|---|---|---|
| To assign (review queue tab) | New tab on the Review queue: "To assign (n)". Thumbnail grid grouped by area hint, captured by and time under each. Select then "Assign to item" (searchable picker), "New item", "General arrangement", "Discard". Publish checklist gains "No unassigned photos". | X2 |
| Escalation badges | Dashboard stat card "Escalated, not acknowledged". Review queue flag "Escalated". Item page line under the header: "Escalated to [names] at [time]. Acknowledged by [name] at [time]" or "Not acknowledged yet". | X4 |
| Escalation email and page | Email: subject "Immediate action: [site], [area], item [number]", five short lines (site, location, units, rating, first point), "Preliminary finding, not yet reviewed", button "View finding". Page (viewer layout): the one item with marked photo, points and rating, a yellow banner "Preliminary finding, not yet reviewed by Blue Consult", and an "Acknowledge" button that changes to "Acknowledged by you at [time]". | X4 |
| Library additions | Ratings get an "Escalate immediately" switch. Site contacts get "Email escalations" switch. | X4 |
| Trends | Under Dashboard. Filters across the top: site, section, area, rating, years. Toggle: By area, By unit, By rating. Table sorted by most worse first: name, a small stacked bar per audit year (counts by rating in rating colours), risk score with change, worse, improved, resolved, new, signed off share. Click a row to see the items behind it. Buttons: Excel, PDF, Word. Empty state explains that two published audits are needed. Viewer gets the same as a "Trends" tab, published data for their sites only. | X5 |
