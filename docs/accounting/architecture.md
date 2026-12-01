# Swift Lane accounting and operations design

This design targets the existing PHP and MySQL application on temp. The implementation register tracks the eight supplied specifications. Status is design in progress.

## Decisions required before financial migration

Choose the ledger base currency, cutover date, and whether historical shipment invoices and payments become opening balances or individual dated postings. Configure fiscal year, tax codes and rates explicitly before posting. Preserve original transaction currency, rate, source date and source identifiers.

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
