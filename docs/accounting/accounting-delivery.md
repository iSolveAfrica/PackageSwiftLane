# Integrated accounting delivery

Swift Lane now has an accrual ledger with 15 accounting pages, dashboard charts, manual Ghana banking, source synchronization, permissions, audit history, and the existing page AI. Accounting is GHS; operational shipment pricing remains USD. This is an implemented accounting module, with the remaining product scope listed below. It is not a claim of complete QuickBooks feature parity or statutory certification.

## Pages and workflows

| Page | Implemented behavior |
| --- | --- |
| `accounting.php` | Posted income, expenses, net profit, cash/banks, four charts, live shipment receivables/customer credits, supplier balances and work requiring attention |
| `accounting_banking.php` | Ghana bank/cash accounts, manual additions, CSV import/download, edit/delete unmatched feed lines, ignore/restore, exact ledger matching/unmatching, category posting/correction, manual verification with evidence |
| `accounting_transactions.php` | Shipment invoice/payment mappings, source revisions, synchronization backlog and errors, full synchronization/reclassification |
| `accounting_bills.php` | GHS/USD draft bills, edit/cancel drafts, approval, partial payments, payment history, payment voids, unpaid bill voids |
| `accounting_expenses.php` | GHS/USD drafts, CSV import with duplicate-reference protection, edit/cancel, approval to expense/asset and bank accounts, linked voids |
| `accounting_checks.php` | Numbered checks, payee/bank/memo, double-entry posting, check register printing and linked voids |
| `accounting_register.php` | Money received/paid against a selected ledger counterpart |
| `accounting_rules.php` | Prioritized description/direction rules, enable/disable, review suggestions or explicitly authorized automatic posting/matching |
| `accounting_journals.php` | Balanced multi-line GHS/USD drafts, posting, draft cancellation, linked manual reversals |
| `accounting_transfers.php` | Balanced transfers between bank/cash accounts |
| `accounting_accounts.php` | Asset/liability/equity/income/expense accounts, detail labels, balances, name/bank changes, constrained deactivation and CSV imports |
| `accounting_reconcile.php` | Statement dates/opening/closing, nonoverlapping periods, exact matches, continuity checks, ledger/outstanding checks and preserved cleared/outstanding snapshots |
| `accounting_budgets.php` | Monthly income/expense budgets, CSV import, previous-year amounts, actual/variance, fiscal YTD and annual performance |
| `accounting_reports.php` | Business, bookkeeping, tax, customer, supplier, budget and ageing reports; date/account filters where applicable; CSV export and printing |
| `accounting_settings.php` | Fiscal year, closed period, account details, dated currency history, source posting maps and audit trail |

Report variants include balance sheet/detail/summary/comparison; profit and loss/detail/comparison/YTD/monthly/percentage; cash flows; changes in equity; custom account summary; account list/history; general ledger; journal; trial balance; recent transactions; transaction detail/list; bank feed; draft journals; synchronization queue; reconciliation detail/summary; tax detail/liability/box summary; deposits; customer income; cheque detail; budget overview/actual/performance; and AR/AP ageing detail/summary.

The custom report currently provides account/date selection and summary balances. Tax reports use accrual postings to tax accounts and manually tagged tax boxes. The check output is a register, not bank-specific preprinted cheque stationery.

## Financial integrity and synchronization

- The ledger stores integer pesewas. USD entry rates come from `cdb_exchange_rate_log` at entry time and are stored on documents/journals. Later rate changes do not revalue those entries. Multi-line conversion uses largest-remainder allocation so both sides balance.
- Books serialize mutations with period closing and source revisions. Journals must balance before preparation and posting. Demo mode blocks accounting writes. Posting validates active accounts. Posted corrections retain original lines and create linked entries; correction dates cannot precede originals.
- Unique source revisions and request keys prevent duplicated financial postings. Conflicting journal/payment request retries are rejected.
- The existing financial sheet remains the shipment billing source. Air/courier repricing updates already billed totals using their recorded rate, preserving payments and discounts. Unbilled rows are not billed by a price edit.
- Accounting maps financial-sheet invoices, handling, discounts, confirmed receipts and net refunds. Failed/pending/unknown gateway receipts do not count as money. Later changes create current-period adjustments instead of rewriting older journals.
- Initial installation queues existing shipment bills and payment groups and enables automatic synchronization. Source saves enqueue changes in the source transaction where supported. A web shutdown worker posts committed changes; accounting page visits also drain the queue. Failures stay visible for retry and do not disappear from the backlog. Successful sources are processed ahead of failed ones.
- `cron/accounting_sync.php` is a CLI fallback worker. Configure it every minute using the deployment's PHP binary and application configuration. No production cron was installed by this code change.
- AR ageing uses source-linked posted invoice/payment amounts through the report date. AP ageing uses approved bills, dated payments and dated voids. A general-register payment or journal entry does not allocate itself to a shipment invoice or supplier bill; use the financial sheet or bill-payment workflow for allocation.
- Completed bank matches cannot be removed or directly reversed. Closed accounting periods reject new postings. Bank statements retain a snapshot of cleared and outstanding ledger lines at completion.

## Access and AI

Company books require unrestricted company scope, monetary visibility and `accounting_view`. Separate permissions govern preparation, posting/reversal, banking and settings. They honor the finance module switch. Admin/superadmin roles receive initial grants; other roles require explicit grants.

The page AI receives accounting page context and relevant suggestions. Its read-only `accounting_report` tool uses the same report functions and permission checks as the pages, returning GHS, dates, source links and at most 100 detailed rows. The existing AI provider must be configured. Tool output/access was tested locally; no external model response or production AI provider was exercised.

The sign-in bootstrap now honors the host's configured PHP session handler/path rather than forcing process-local temporary storage. A session startup failure produces an actionable service response instead of continuing with an empty session. Database execution errors are logged instead of being printed into page responses. Real hosting session storage and worker configuration still determine live behavior.

## Installation and verification

Apply `migrations/2026_12_01_accounting.sql` through the normal deployment process. It is additive and rerunnable and is appended to the fresh/upgrade database packages. An unrestricted administrator opening accounting can also initialize the module. Never use the local test configuration or disposable database credentials in production.

Local verification includes PHP syntax, currency arithmetic, the MySQL service suite, fresh schema installation, report queries and headless browser checks. The database suite is added to `validate-temp.yml`.

```sh
php scripts/check_accounting_currency.php
SL_TEST_DSN='mysql:host=127.0.0.1;dbname=accounting_test' SL_TEST_DB_PASSWORD='your-test-password' php scripts/check_accounting_db.php
SL_ACCOUNTING_TEST_URL='http://127.0.0.1:8093/' SL_ACCOUNTING_TEST_PASSWORD='your-test-admin-password' node scripts/check_accounting_ui.cjs
```

The browser script requires Playwright and Chromium; `CHROMIUM_PATH` can override the executable. Run it only against a disposable local application database: it creates accounting fixtures. Optional `SL_ACCOUNTING_VIEWER_USER`/`SL_ACCOUNTING_VIEWER_PASSWORD` exercise a separately seeded read-only role. Service tests roll their financial fixtures back and require an isolated test database.

## Remaining requested scope

The attached operations specifications include cost management, full invoice building, projects, expenses import/rebilling, equipment lifecycle/depreciation, affiliate management and file sharing. Their comprehensive implementation and accounting connectors are not delivered by this accounting change. Legacy sea/package billing, payroll, inventory, purchasing, manufacturing and sales-return source adapters also remain outside the current financial-sheet connector.

Further QuickBooks parity requires configurable tax-rate calculation and tax return filing/cash-basis tax reporting; a full custom-report designer; supplier/customer master management; bank-specific cheque layouts; and broader source allocation and correction flows. The acceptance register keeps these items open. Banking is manual for Ghana as requested; Plaid was intentionally replaced by that workflow.
