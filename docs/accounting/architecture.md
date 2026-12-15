# Swift Lane accounting and operations design

This design targets the existing PHP and MySQL application on temp. The implementation register tracks the eight supplied specifications. The first ledger and manual Ghana banking implementation is delivered; see [accounting-delivery.md](accounting-delivery.md) for tested behavior and remaining scope.

## Decisions required before financial migration

The user confirmed USD for operational source amounts and GHS for accounting. Use the exchange rate effective when each value is entered and retain that rate on the financial record. Choose the cutover date and whether historical shipment invoices and payments become opening balances or individual dated postings. Configure fiscal year, tax codes and rates explicitly before posting. Preserve original transaction currency, rate, source date and source identifiers.

## Shared accounting core

Use separate account, period, journal, journal-line, currency-rate, tax-code, posting-map and source-event tables. Store money as integer minor units with currency precision metadata. Store exchange rates as fixed precision decimals. Allocate rounding residuals deterministically and retain the rate used on each posted entry.

Journal preparation, approval and posting are separate permissions. Validate active leaf accounts, open period, balanced base-currency debits and credits, source ownership and agency access inside the posting transaction. Lock the period and journal before validation. A unique source type, source identifier and source revision prevents duplicate posting during retries. Posted lines and source snapshots are immutable. Corrections create linked reversing entries in an open period.

Receivables, payables, bank, tax, revenue, expense, asset and depreciation control accounts require explicit configured mappings. Failed mappings remain visible in a posting queue with an actionable reason. Reports use posted entries and reconcile to their source rows.

## Module connections

| Module | Existing connections | New relationships and transitions |
| --- | --- | --- |
| Accounting | Shipment billing, payments, refunds, agency access, payroll | Accounts and periods → draft journals → approval → posting → reversal. Bank statements and distinct reference-bearing lines → match → reconciliation |
| Cost management | Department, agency, payroll, freight and operational costs | Versioned budgets and allocations → approval → commitments → actual posted costs → threshold alerts |
| Expenses | Staff, customers, project, receipts, payment methods | Draft → submitted → approved → posted → reimbursed. Rebill links uniquely identify source expenses |
| Invoice builder | Existing air and sea invoices, customer identity and payments | Template → immutable published version → frozen issued document → print, PDF and recorded delivery |
| Projects | Customers, staff, operations tasks, shared files, expenses | Membership and milestones → tasks and time entries → acceptance → billing. A unique billing link prevents repeat time billing |
| File sharing | Customer workspace, projects, invoices, equipment and expense receipts | File and immutable versions → explicit share grant → audited download → expiry or revocation |
| Fixed equipment | Warehouse, agency, staff custody, expenses, procurement | Asset register → purchase posting → checkout/check-in → maintenance → scheduled depreciation → disposal |
| Affiliate | Customers, qualifying paid sales, refunds and payouts | Referral → attribution → commission hold → approval → settlement. Refunds create linked commission reversals |

Business links use validated entity types and identifiers. Each source retains its own authorization checks. Linking a file, journal or project never grants access to the related source automatically.

## Banking and reconciliation

Import statements atomically with a bank identifier, statement identifier and stable line key. Equal amounts with different references remain distinct lines. Match amount, currency, account and outstanding balance. Lock lines while matching and prevent over-allocation. Completing a statement requires opening balance plus movements to equal closing balance and a zero reconciliation difference. Undo creates an audited correction.

Transfers create one balanced entry with both bank accounts. Foreign currency transfers retain both amounts and the conversion rate. Checks link their payment entry, vendor and bills and use unique bank/check-number combinations. Reprinting retains the original issue history.

## Reports and insights

Provide trial balance, general ledger, balance sheet, profit and loss, cash movement, receivable/payable ageing, reconciliation and budget-versus-actual reports. Every filter applies equally to detail rows, totals and exports. Show transaction and base currency explicitly. Closed-period reports retain reproducible source snapshots.

Budget usage derives from posted costs with reversals included. Commitments are shown separately. The supplied 1,000 budget and 800 cost fixture must produce 80 percent usage. Threshold notifications use a unique budget/version/threshold key.

## AI throughout the application

Extend the existing AI assistant, site index and shell integration. Every registered page supplies its title, permitted actions, active filters and authorized record identifiers. Resolve record data server-side under the current user's permissions, agency and project membership.

Add tools for explaining balances, identifying unmatched bank lines, suggesting account mappings, summarizing project progress, drafting invoice copy, reviewing expense anomalies, forecasting budget usage and identifying equipment maintenance needs. Each answer links to the records supporting its figures. Empty or unavailable data produces an explicit unavailable state.

Financial postings, approvals, payouts, file grants and external delivery require a user-reviewed action. AI suggestions persist as drafts with provenance. Recheck permissions and record revisions when the user accepts. Use the existing configured model provider and audit mechanism. Never send credentials, unrestricted documents or other users' private financial records into page context.

## Access and navigation

Add the eight modules under Operations and cross-link the accounting workspace from Finance. Reuse the shared shell, route registry, module switch, mobile navigation, permissions editor and audit log. Register separate view, prepare, approve, post, reconcile, export and settings permissions. Apply monetary visibility rules to totals, charts, exports and AI context.

Projects require membership checks. Customer pages expose explicitly shared records. File auditor permissions expose download events without granting file contents. Share tokens are random and stored hashed, with revocation, expiry, password verification and atomic download-limit enforcement.

## Persistence and release checks

Use versioned additive migrations with foreign keys, indexes and unique constraints. Capture actor, timestamp, prior revision and correction reason for transitions. Use optimistic revisions for editing and row locks for money, stock, checkout and download counters.

Acceptance includes unauthorized access, invalid values, repeat submission, concurrent updates, rollback on partial failure, accessible forms, mobile layouts, empty lists and recoverable errors. Run the supplied per-module fixtures plus integration tests from shipment invoice through payment, ledger, budget and report. Verify backup restoration and migration against a disposable database before deployment.

The implementation register remains the release checklist. Provider-dependent bank feeds, email and payment settlement require configured sandbox accounts and explicit delivery targets.

## Shipment revenue propagation

Shipment revenue changes are an explicit requirement across the entire application. Changing weight, rate, custom item price, quantity, taxes, discounts, surcharge, cancellation or refund must produce one consistent revised financial state.

The current financial sheet explicitly permits repricing after billing and requires an operator to rebill. Its shipment total can therefore differ from the cached customer billing amount. Replace that manual synchronization dependency through the normal pricing and billing entry points.

Use a canonical shipment financial revision. Every mutation locks the shipment, validates permissions and agency access, recalculates its item and shipment totals, records the actor and before/after breakdown, and updates the financial revision atomically. A transactionally written event identifies the source, revision, prior totals and new totals. Consumers use unique event keys so retries cannot duplicate adjustments.

Refresh each affected customer and consolidation bill from its current included shipments at the bill's recorded exchange rate. Adding, removing or transferring shipments must refresh both old and new owners and consolidations. Payments retain their actual received amounts. Reductions below payments produce an explicit customer credit. Outstanding balance, payment status and credit must agree.

Affected consumers include shipment detail and lists, financial sheets, consolidation totals, receivables, customer balances and bills, payment checkout, invoice previews, dashboards, revenue and profit reports, budget actuals, affiliate commissions and AI insights. Ledger consumers create linked adjustments for posted revenue. Published invoices retain their issued version and expose subsequent debit or credit adjustments.

Invalidate relevant caches across users and agencies after commit. Open pages must detect a newer revision and refresh visible amounts. Checkout revalidates the current bill revision before creating an intent. A stale or already paid intent must not produce a duplicate payment or overwrite the revised balance.

Revenue and cash receipts remain separate measures. Reports must identify which measure they display and use the same authoritative figures as their detail rows. AI tools use the same authorized queries and include the financial revision behind an amount.

Acceptance must cover an upward and downward price change, grouped items, discounts, taxes, partial payment, overpayment, cancellation, refund, customer transfer, consolidation transfer, concurrent edits, repeated event delivery and a failed consumer retry. Verify the result through the actual pricing screen, customer bill, checkout, ledger, report and AI data tool for both air and sea shipments.

## Currency implementation status

The Accounting route provides a permission-checked entry-date conversion preview backed by the existing exchange-rate audit history. Historical date-only previews use the rate effective at end of day. Actual posting must resolve the precise entry timestamp and persist the returned rate metadata with the amount. Missing history blocks conversion. Ledger persistence, source-event synchronization and the remaining operations modules are pending implementation.

## Financial sheet automatic synchronization implementation

Financial sheet item pricing, group pricing and ungrouping now commit item changes, shipment totals and existing customer bill updates together. The shared courier-total update also synchronizes existing bills when called by shipment editing. Bills are locked before financial sheet changes so two shipments on the same customer bill serialize their updates.

Synchronization recomputes the USD total and GHS handling fee using the bill's recorded exchange rate. Payment and discount records retain their values. The financial sheet displays customer credit when a reduced bill is below confirmed payments. Each changed bill receives an audit note. An unchanged retry creates no additional note. Unbilled customers still use the existing Bill customer action.

Financial sheet payment selection uses the recorded bill rate. The existing screen reload after a pricing save reads the synchronized bill immediately. Missing bill rates reject the save. The new MySQL regression checks upward/downward pricing, fee tiers, cached reads, partial payments, discounts, credit, repeat calls, unbilled shipments and transaction rollback.

This implementation covers the air financial sheet and shared courier total updater. Sea shipment synchronization, ownership/membership transfers, cross-session live refresh, new accounting journals and the broader operations modules remain pending.
