# Phone app screens

The owner's rule: **computers and tablets get the web design; phones get the mobile app design** (design canvas
"Swift Lane UI Redesign", Page 2, the 241 `M-*` screens). Phones are also asked to install the app.

## How a request is served

1. `helpers/sl_device.php` reads the device (User-Agent, client hints, and the `sl_dev` cookie that
   `assets/swiftlane/pwa/device.js` writes after looking at the real browser). `sl_isPhone()` is true for phones
   only. `?view=web` (the "View the full website" row on the phone menu) opts a phone out for 30 days;
   `?view=app` returns.
2. Every page renders through `sl_render('View', $page, $d)` (`helpers/sl_view.php`). On a phone, when
   `views/sl/phone/View.<role>.php` or `views/sl/phone/View.php` exists (role = `customer | rider | staff | public`),
   that template is rendered inside the design's frame (`views/sl/phone/_start.php`, `_end.php`) **with the same
   `$d` the controller built for the web page**. Otherwise the web page is shown.
3. Signed-in phone browsers move into the installed-app scope `apps/<role>/app.php/<page>`
   (`assets/swiftlane/pwa/app.js`, `apps/router.php`) and get the install screen with steps for their exact browser.

Legacy controllers that do not call `sl_render` add one line after their permission checks:
`if (sl_phoneView('X') !== '') { sl_render('X', [...], $d); exit; }` (see `consolidate_view.php`,
`master_view.php`, `prealert_add.php`).

## Files

| What | Where |
|---|---|
| Device detection, maps links, install steps per browser | `helpers/sl_device.php`, `assets/swiftlane/pwa/device.js`, `device.css` |
| Phone frame, tab bars (staff, developer, customer pill, rider pill) | `helpers/sl_phone.php`, `views/sl/phone/_start.php`, `_end.php` |
| Every design component (mx-, ra-, rb-, rc-, rd-, rs-, cd-, b1–b4) | `assets/swiftlane/pwa/mx.css` (copied from the design; do not restyle components per page) |
| Small helpers for cards, rows, KPIs, switches | `helpers/sl_mx.php`; shared JS `dataJs/sl/mx.js` |
| Phone templates | `views/sl/phone/*.php` (one per web view, or per role) |
| Per-group extras | `assets/swiftlane/pwa/phone-*.css`, `dataJs/sl/phone/*.js`, `views/sl/data/phone_*.php` |
| Which design screen is served by which page | `views/sl/data/app_screens.php`, shown in Settings › App Screens |

## Screens that exist only in the mobile design

They also have a web page (the same components laid out in two columns on a computer):
rider app (`driver_app.php`, `rider_*.php`), customer `my_account.php`, `notifications.php`, `my_rewards.php`,
`delivery_pricing.php`, `delivery_done.php`, everyone's `account_security.php`, staff `shipping_tariffs.php`,
and the phone menu `menu.php` (phones only).

Database: `migrations/2026_11_27_rider_app.sql` (payout requests, quests, shifts, rider prefs) and
`migrations/2026_11_27_rider_ops.sql` (rider status log, scan checklist), included in `database/*.sql`.

## Rules for a new or changed screen

- Use the design's markup verbatim and fill it from `$d`. Never ship the design's sample values; when the system
  has no data for a block, show an honest empty state or leave the block out.
- Writes go to the existing endpoints with the web form's field names.
- Check at 390 px with a phone User-Agent (phone screen) and at 1440 px (unchanged web page).

## Known gaps (no backend yet)

Rider: self-claiming jobs, decline, boosts, heat map, tips, star ratings, cash on delivery amounts, instant cash-out,
automatic payment of quest rewards (staff pay the riders the Rider fees page lists as having reached a quest).
Customer: delivery time slots and speed options, promo codes, close account. Staff: sign-in alerts, ending other
sessions, payment gateway on/off from the phone.

## Added after the first release

- Route prices (`rate_bands.php`, `ajax/sl/rate_bands_ajax.php`): add, edit and delete the public weight bands per
  route (no overlaps). The rate calculator falls back to the standard freight price where no band matches, and
  shows rates with cents (`sl_moneyExact()`).
- Referral codes at sign-up: `sign-up.php?ref=CODE` fills the field; unknown codes are refused before the account is
  created; valid ones link the friend (`sl_loyaltyLinkReferral`). Rewards screens share that link.
- Rider fees page: rider quests (add, edit, pause, who reached them) and the emergency number for the rider SOS
  button; on the phone at `rider_settings.php?section=quests`.
- Setup checks (`helpers/sl_setup_checks.php`) on Settings: no payment method switched on, and door delivery priced
  in another currency without an exchange rate. Customers see a plain notice on the shipment form when booking
  cannot succeed.

## Second wave (design canvas update, 2026-12-04)

Page 2 grew from 154 to 241 screens; every one now has a phone template (views/sl/data/app_screens.php is the
full map). New groups:

- **Chat, notice board, file sharing, Notifications & Messages** (na-): internal_chat.php (+?chat=),
  notice_board.php, file_sharing.php, comms_automations/statuses/outbox/customers/surveys/settings.php,
  whatsapp_web.php. Shared: views/sl/phone/_na_nav.php, _na_more.php, dataJs/sl/phone/na.js, ichat.js.
- **Control towers and routing** (nb-): courier_list.php?panel=tower, customer_packages_list.php?panel=tower,
  consolidate_view.php?plan=1 (load plan, table cdb_consolidation_load_plans), handover_log.php,
  rider_tracking.php, smart_routing.php (+?route=), route_planner.php. Shared: views/sl/phone/_nb.php,
  dataJs/sl/phone_nb.js, views/sl/data/phone_towers.php.
- **HR & payroll, attendance, Finance & Accounting** (nc-): hrm.php (+?view=payroll|leave), attendance.php,
  hr_signin.php, staff_profile.php, accounting*.php, invoice_builder.php, cost_management.php.
  Shared: views/sl/data/phone_hrm.php, phone_accounting.php, dataJs/sl/phone_hrm.js.
- **Developer & settings** (nd-): dev_engineering/security/traces/database.php, maps_settings.php,
  status_pictures.php, app_screens.php, permission_catalogue.php, receipt_studio.php.
- **Role homes** (rv-): index.php on a phone shows a role-specific home (helpers/sl_role_home.php: identity
  card, detection note, role KPIs, work list, super-admin "view as" chips); departments.php is the
  Roles & departments explainer.
- **Customer app additions**: own screens for shipments/packages lists, full journey (?journey=1),
  shipping label (shipping_label.php), addresses (client_virtual_mail_box_addresses.php), pre-alerts list/edit,
  pickups (+pickup_view.php), deliveries (my_deliveries.php), payments (my_payments.php), receipts
  (my_bills.php?receipt=), payment result, menu (customer_menu.php — the tab bar's Menu target), account
  overview (my_account.php), profile details, security & ID, passkeys.php, help centre / requests / new request /
  one request (support.php views), survey.php, terms.php, close_account.php, forgot-code state, workspace,
  notice board and shared files.
- compose_message.php and newsletter.php redirect to comms_send.php, whose phone screen is the M-Compose
  template (views/sl/phone/CommsSend.php).

The canvas's newer component CSS (na-, nb-, nc-, nd-, rv-, dk-) lives in assets/swiftlane/pwa/phone-design.css,
loaded by views/sl/phone/_start.php on every phone screen.

## Version 2 (branch `phone-view-v2`)

The phone view now follows "Swift Lane Mobile App v2": logo gold `#F6AD00` and red `#EA1C24`, light and dark, 91 more
screens, and a phone template for every page people use on a phone (no page falls back to the squeezed web markup,
except print sheets, Excel files and the drag designers, which say so and link to `?view=web`).

| What | Where |
|---|---|
| Version 2 look (generated from the design; do not edit by hand) | `assets/swiftlane/pwa/phone-v2.css` |
| Shared additions: touch areas, dark tones, text sizes, promotion ribbon | `assets/swiftlane/pwa/phone-v2-app.css` |
| Phone-only pages in the menus, each with its own page's permission rule | `helpers/sl_phone_tools.php` (`sl_phoneTools`, `sl_phoneMayOpen`) |
| Staff bottom bar per role | `sl_phoneRoleBar()` in `helpers/sl_phone.php` |
| Signed-in devices | `helpers/user_sessions.php`, `sessions.php`, `migrations/2026_12_24_user_sessions.sql` |
| All screens with links | Settings › App Screens (`views/sl/data/app_screens.php`) |

Deploy: apply `migrations/2026_12_22_carrier_logos.sql` and `2026_12_24_user_sessions.sql` (sign-in also works without
the second one). Roll back: revert the commit; the extra table can stay, nothing else reads it.

Not built because there is no server process for it: Refund, Import shipments.

Access changes made with version 2 (computers too): customers can no longer open `customer_view.php`, `customers_edit.php`,
the staff payment forms or the hand-over forms; `drivers_edit.php` opens riders only; the module and developer guards now also
work inside `apps/<role>/app.php` (`sl_moduleRelPath()`); recipient addresses without a region or city are kept
(`ajax/recipients/*`); `my_deliveries.php` also lists requests that wait for a price.
