# Accounting and operations implementation register

The eight supplied module documents define the requested functional scope. External product URLs identify reference features. Swift Lane uses its own PHP routes, permissions and interface.

Accounting implementation and verification status is recorded in [accounting-delivery.md](accounting-delivery.md). The remaining operations checklists below still identify unimplemented scope; a matching menu item alone does not satisfy acceptance.


## 12-accounting

- [x] Dashboard
- [x] Banking
- [x] Transaction
- [x] Registers
- [x] Bills
- [x] Checks
- [x] Journal Entry
- [x] Convert
- [x] Chart of Accounts
- [x] Reconcile
- [x] Budget
- [x] Reports
- [x] Settings
- [x] Settings › Banking rules
- [x] Settings › Mapping setup
- [x] Settings › Account detail types
- [ ] Settings › Plaid environment — replaced by manual Ghana banking at the user’s request
- [x] Settings › Currency Rates
- [x] Settings › Income Statement Modification
- [x] Checks › Create new Check
- [x] Bills › Add New Bill
- [x] Budget › Import Budget
- [x] Chart of Accounts › Import Account
- [x] Transaction › Expenses
- [ ] Transaction › Payslips
- [x] Banking › Banking Feeds
- [ ] Transaction › Inventory
- [ ] Transaction › Purchase
- [x] Transaction › Payment (1278)
- [x] Transaction › Invoice (2609)
- [ ] Transaction › Manufacturing
- [ ] Transaction › Fixed equipment
- [ ] Transaction › Omni Sales Refund (2)
- [ ] Transaction › Sales Order Return (0)
- [x] Bills › Paybill Management
- [x] Journal Entry › Add

## Module-specific acceptance fixture

Import two bank lines of the same amount with different references. Require distinct matches, then prove that statement reconciliation balances.



## 29-expenses

- [x] Expenses
- [x] Expenses › Import Expenses
- [x] Expenses › Record Expense

## Module-specific acceptance fixture

Mark one expense line as already billed; a second billing run should exclude that same source line.



## 46-fixed-equipment

- [ ] Dashboard
- [ ] Assets
- [ ] Licenses
- [ ] Accessories
- [ ] Consumables
- [ ] Components
- [ ] Predefined Kits
- [ ] Sign manager
- [ ] Requested
- [ ] Maintenances
- [ ] Audit
- [ ] Depreciations
- [ ] Locations
- [ ] Inventory
- [ ] Order list
- [ ] Report
- [ ] Settings
- [ ] Settings › Suppliers
- [ ] Settings › Approval settings
- [ ] Settings › Categories
- [ ] Settings › Asset Manufacturers
- [ ] Settings › Custom field
- [ ] Settings › Models
- [ ] Settings › Status Labels
- [ ] Settings › Other settings
- [ ] Settings › Prefix Settings
- [ ] Settings › Permission
- [ ] Accessories › Bulk Upload
- [ ] Assets › Bulk Upload
- [ ] Licenses › Bulk Upload
- [ ] Components › Bulk Upload
- [ ] Inventory › Inventory Delivery
- [ ] Inventory › Packing List
- [ ] Inventory › Inventory History
- [ ] Inventory › Shipments
- [ ] Audit › Add
- [ ] Inventory › Warehouse Management
- [ ] Inventory › Delivery Docket

## Module-specific acceptance fixture

Check out one seat from a two-seat license. A third concurrent allocation must not succeed while both seats are assigned.



## 43-affiliate

- [ ] Dashboard
- [ ] Members
- [ ] Affiliate program
- [ ] Affiliate orders
- [ ] Affiliate logs
- [ ] Wallet
- [ ] Reports
- [ ] Settings
- [ ] Settings › Program category
- [ ] Settings › General Settings
- [ ] Members › Permission
- [ ] Affiliate program › New
- [ ] Members › New
- [ ] Wallet › All transactions
- [ ] Members › Member List
- [ ] Members › Registration approval
- [ ] Wallet › Withdraw request

## Module-specific acceptance fixture

Approve a referral payment, cancel the underlying order and check that the wallet records the correction with a link.



## 28-cost-management

- [ ] Dashboard
- [ ] Budget Planning
- [ ] Reports
- [ ] Settings
- [ ] Settings › Data Integration
- [ ] Settings › Budget Type
- [ ] Settings › Approval Settings
- [ ] Settings › Currency Rates
- [ ] Settings › Budget Alert Levels
- [ ] Settings › Budget Category
- [ ] Budget Planning › New

## Module-specific acceptance fixture

With a budget of 1,000 and 800 in posted costs, reconcile the displayed usage to 80 percent and verify the selected alert threshold.



## 30-invoices-builder

- [ ] Templates
- [ ] Build Invoices
- [ ] Templates › Add Template
- [ ] Build Invoices › Build Invoices

## Module-specific acceptance fixture

Preview and print a multipage invoice after editing a template. The version used for a previously issued invoice must remain identifiable.



## 18-file-sharing

- [ ] File Manager
- [ ] Manage Sharing
- [ ] Manage Download
- [ ] Reports
- [ ] Settings
- [ ] Settings › General
- [ ] Settings › Configuration

## Module-specific acceptance fixture

Create an expiring download link. Verify access before expiry, denial afterward and a trace of the valid download.



## 33-projects

- [ ] Projects
- [ ] Projects › New Project

## Module-specific acceptance fixture

Assign two users different project roles and check time-entry, billing and milestone visibility.


## Cross-module shipment revenue synchronization

- [ ] Remove the financial sheet's manual rebilling dependency after repricing.
- [ ] Recalculate air and sea revenue through every supported mutation entry point.
- [ ] Propagate revisions to bills, balances, consolidation totals, reports, budget actuals and affiliate commissions.
- [ ] Preserve received payments and expose customer credit after downward adjustments.
- [ ] Revalidate payment intents against the current bill revision.
- [ ] Post idempotent ledger adjustments and preserve issued invoice history.
- [ ] Invalidate caches across users and refresh open pages after committed changes.
- [ ] Use consistent permission-scoped financial queries in AI tools and insights.
- [ ] Test concurrency, retries, failure recovery, transfers, refunds and partial payments end to end.
