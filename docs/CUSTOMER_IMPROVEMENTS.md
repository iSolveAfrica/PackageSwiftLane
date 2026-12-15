# Customer improvements on temp

These changes extend the current screens and card/form styles for customers and staff. They are implemented locally and need the additive migration and authenticated staging verification before release.

## Stages and entry points

| Stage | Delivered behavior | Existing workflow retained |
| --- | --- | --- |
| 1 — Next actions | Customer dashboard and staff profile show outstanding bills, valid/expired delivery quotes, failed deliveries and missing pre-alert invoices. Desktop and phone. | Existing billing, delivery approval and pre-alert update endpoints enforce completion. |
| 2 — Addresses and contacts | Account details stores labelled shipping/billing destinations from verified delivery quotes; default shipping destination is selected when starting delivery. Multiple contacts have individual resource grants and active/revoked state. | Existing Google Maps/server quote verification recalculates every delivery price. Historic invoices and delivery snapshots are unchanged. |
| 3 — Shipment support | Air/sea detail screens offer a support request linked to that exact parcel and show recent public linked cases with status. | Existing support request, attachment validation/download, customer messages and staff desk. |
| 4 — Account organisation | Individual/business account metadata; contacts accept grants through their own sign-in; dedicated shared-account summaries respect enabled resources. Staff assign multiple groups, filter customer lists/statistics/exports by group, review exact email/phone duplicates, preview/import contacts and export contact data where admin policy permits. | Existing customer registration, verification, staff permissions, agency scope and account block/approval controls. |
| 5 — Communication and convenience | Notification settings now show their recorded change history. Account changes and contact acceptance/revocation have an append-only history. Saved destinations and “use destination again” prefill a fresh delivery request. | Existing per-event/channel preferences, promotions/newsletter opt-outs, quiet hours, support conversations and message history. |

### Where to find the additions

- Customer **My account → Account details & contacts**, or `customer_workspace.php`; desktop customer navigation also includes the entry.
- Staff **Customer profile → Account contacts, addresses & groups**, using the same customer ID and agency scope.
- Existing delivery request screens on desktop/phone: saved destination picker, address management and repeat-destination links.
- Existing air/sea parcel detail screens: **Help with this parcel** and linked cases.
- Existing customer list: group filter; group membership links open the same filtered list.
- Existing notification settings: preference history, visible to the signed-in customer only.

## Important scope details

- Account contacts do not share the owner's password or impersonate them. The account must be a business, the matching active customer login must accept, and the contact must remain active with the same email. Email/grant changes, deactivation and account-type changes invalidate acceptance. Shared resources are **read-only summaries** of shipments, billing and public support case titles/statuses. They do not allow delegated payments, downloads, profile edits or sending messages as the owner.
- Billing grants require the grantor's billing/monetary permission. Customer shipment grants require both air and sea list permissions. Shared billing respects the finance switch. Owner/customer agency permissions remain enforced for staff.
- New customers continue through the application's existing OTP registration/approval process. CSV imports add **contacts to existing accounts**, with no portal permissions by default; they do not bulk-create verified logins or set shared passwords. Header: `customer_id,first_name,last_name,email,phone,position`. Limits: 512 KB and 200 rows. Preview authorizes every account and checks duplicates without writes. Apply is transactional and keyed by actor/file digest so retries do not duplicate contacts. A changed file requires another preview, which expires after 30 minutes.
- Duplicate accounts are flagged for review; no automatic merging or deletion takes place. Existing posted shipment/payment history remains attached to its source account.
- A saved billing destination is account address metadata; it does not rewrite issued invoices. Shipping destinations come from a server-verified quote, and editing a delivery contact/instructions remains part of the existing new quote form. Locations may be relabelled, made default or archived. Archived destinations can be saved again. No Maps API key or coordinate supplied by a browser is trusted for pricing.
- “Repeat” reuses only the destination/contact/instructions. The customer selects currently eligible parcels and approves the newly calculated price. It does not dispatch a rider automatically.
- Communication history reads existing `prefs.update` audit entries. Existing event/channel settings remain effective; no new per-parcel subscription engine or additional outbound notification is introduced. Linked support attachments use the existing private download authorization.
- Source lists use bounded page sizes. The next-actions card is a useful set of outstanding items, not an exhaustive task count. Group filtering changes the customer list and statistics together; reset to **All groups** to remove it.

## Persistence, settings and permissions

Apply `migrations/2026_11_30_customer_workspace.sql` through the normal migration process. It adds account metadata, contacts, destinations, groups/memberships, an append-only change ledger and import batch keys; it does not modify historic business tables or seed real data. Reapplying the migration preserves data. Before installation, the account details page explains the missing upgrade and hides forms.

| Setting/action | Choices/default | Scope/permission | Effect |
| --- | --- | --- | --- |
| Account type/company | Individual default; Business requires company | Owner or scoped `edit_client` staff | Saved immediately; type changes revoke accepted contact access. |
| Contact fields | Required first/last name and unique account email; optional phone/position | Owner or scoped `edit_client` staff | New contacts active, no grants unless explicitly selected. |
| Resource grants | Shipments / billing / public support summaries; default none | Account owner or permitted staff; additional billing/shipment permission checks | Access requires contact acceptance; changes require reacceptance. |
| Contact deactivate/reactivate | Active/inactive | Owner or scoped `edit_client` staff, explicit confirmation | Revokes access immediately. Reactivation needs acceptance again. |
| Address purpose/default | Shipping or billing; not default unless selected | Owner or scoped `edit_client` staff | One default per purpose; shipping default prefills the next delivery form. |
| Group assignment | Multiple groups; none by default | Scoped `edit_client` staff only | Changes reflected in filtered lists; removing one retains the others. |
| CSV apply | Explicit IMPORT confirmation after preview | Scoped `edit_client` staff | Atomic inserts, duplicate prevention, import retry key retained. |
| Contact CSV export | Existing administrator export policy | Administrator + customer/agency scope | Spreadsheet formula prefixes escaped; no credentials exported. |

All writes use the existing login and CSRF guard, POST-only endpoints, demo-mode restrictions, bound queries and transactions. Contact/account/address edits use record versions to reject stale updates. Successful changes retain actor, timestamp, action and immutable record IDs; corrections create further audit events. Account IDs are reauthorized at writes. Shared grants are checked afresh on every resource request.

## Validation

- `php tests/customer/next_actions_test.php`: ownership, agency, source permissions, priorities, resolved actions, quote expiry and links.
- `CW_TEST_DSN=... php tests/customer/workspace_db_test.php`: requires a disposable database named `cw_test*`. Checks migration replay, contact email acceptance, enabled resources, revocation, stale edits, owned saved destinations, archival/restoration, agency denial, two-group assignment/removal and filtered results, import preview/retry/rollback, invalid CSV and audit records. Tests were run against an isolated MariaDB 11.8 instance.
- `php tests/customer/render_next_actions.php` and `render_workspace.php` generate isolated test templates. No production bootstrap, messages or external providers are used.
- Playwright scripts `next_actions_browser.cjs` and `workspace_browser.cjs` check 1440px/390px layouts, links, contact fields, group visibility, expandable actions, import preview invalidation, escaping, missing migration and empty/denied/error states. Serve fixtures alongside assets at `CUSTOMER_FIXTURE_URL` (default localhost:8125); `CHROMIUM_PATH` may select an installed browser.
- PHP/JS syntax, the repository AJAX guard audit and design route checks were run.

Deployment still needs authenticated staging verification of real Maps quotes, OTP contact login, payment completion, support attachments and existing communications delivery. No hosting deployment or production migration has been performed.
