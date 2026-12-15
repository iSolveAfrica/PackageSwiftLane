# Forensics (Insights › Forensics)

`forensics.php` is a read-only audit platform. It merges every log and table that records an action into one timeline,
runs integrity checks over a date range, and writes summaries with the AI (or computed ones when no AI provider is connected).

## Files

| File | Role |
|---|---|
| `forensics.php` | Entry: permission gate, AI endpoint (`?ai=1`, POST + CSRF), CSV export (`?export=csv`) |
| `helpers/forensics.php` | Engine (`fx_*`): sources, record lookup, events, integrity checks, staff/customer profiles, AI |
| `views/sl/data/forensics.php` | Data for each tab (`sl_forensics_{tab}`), AI scopes, CSV |
| `views/sl/pages/Forensics.php` | Page |
| `assets/swiftlane/pages/Forensics.css`, `dataJs/sl/forensics.js` | Styles; timeline filters, quick ranges, AI calls |
| `migrations/2026_12_15_forensics.sql` | Permissions `view_forensics`, `use_forensics_ai` (roles 9 and 2; superadmin has all) |

## Tabs

- **Overview**: integrity score, totals, events per day, weekday × hour heat map, sources, most active staff, alerts, AI briefing.
- **Package trace**: search by package number, carrier tracking, AWB, consolidation, or customer. Shows the record's header (number reserved, saved, age, when it left the warehouse), findings, the story, people who touched it, and a day-grouped icon timeline from every source with field-by-field changes. A number that was reserved but never saved is reported, together with the record the parcel was most likely saved under instead.
- **Integrity checks**: 18 checks (numbers handed out but never saved, refused saves, hidden records, duplicate numbers, deletions, orphan label prints, status changed after final, hand-outs without code or unpaid, night changes, bursts, failed sign-ins, unlogged records, payment reversals, impersonation, exports, denied actions, disputes).
- **Days**: calendar, then one day: hours, who did what, records entered, findings, full timeline.
- **Staff**: board for the period, then one person: actions per day, working hours, working days (first and last action), IP addresses, devices, sign-ins, full timeline.
- **Customers**: packages, money, who entered their parcels, full timeline including their own portal actions.
- **Event explorer**: filter every event by text, staff, severity, kind and source; paged; CSV.
- **Ask AI**: free questions about the period.

## Sources

Records (`cdb_add_order`, `cdb_customers_packages`, consolidations), number registry (`cdb_unique_ids`), activity log,
status history (`cdb_courier_track`), record history, messages, notifications, hand-outs, pickup codes, files, payments
(`cdb_charges_order`, `cdb_fs_payments`), door delivery, disputes, pre-alerts, support links, failed sign-ins, profile changes.
A missing table is skipped and shown struck through at the foot of the page.

## AI investigation panel

Every AI button opens one panel on the right (wide, with a full-screen toggle, Esc to close, copy and restart).
The panel is a conversation: follow-up questions send the last six turns back so the AI keeps context, and each
scope offers suggested next questions. AI buttons are on:

- the page header (**AI investigator**, whole period) and every tab (launcher card with quick prompts);
- every integrity check (**Investigate**: all its rows, plus the full timelines of up to six records it names);
- every problem row in a check, and every event in any timeline or the explorer (that case, the package's full
  timeline, and what the same person did within an hour of it);
- every finding on a package, each staff member on the board, each staff, customer and day profile.

Scopes sent to `forensics.php?ai=1`: `period`, `day`, `record`, `staff`, `customer`, `finding`, `row`.

## AI rules

The AI gets only the extracted evidence (JSON, capped) and is told to answer from it, cite timestamps, numbers and names,
and list red flags with evidence. Each call is written to the activity log (`forensics.ai`). Exports are logged too.
