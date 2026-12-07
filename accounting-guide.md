# LedgerFlow — Functional, Accounting & Testing Guide

**Purpose:** the functional and accounting specification for a small-business, UK-focused double-entry accounting application. It defines the intended workflows, the posting rules behind them, and how each area should be tested.

> **Core rule:** every posted journal must balance — total debits equal total credits. Draft entries never affect the General Ledger or reports. Money is stored as integer minor units (pence) or a precise decimal type, never floating point. Posted journals are immutable; corrections are made by reversal and replacement.

*This document describes product behaviour, not tax or accounting advice. Tax rules change; rates and thresholds are configuration, not hard-coded constants.*

## Contents

1. [Scope and non-goals](#1-scope-and-non-goals)
2. [Core accounting model](#2-core-accounting-model)
3. [Chart of accounts](#3-chart-of-accounts)
4. [Journals and posting](#4-journals-and-posting)
5. [Cash book](#5-cash-book)
6. [Bank book and clearing](#6-bank-book-and-clearing)
7. [Bank reconciliation](#7-bank-reconciliation)
8. [Sales](#8-sales)
9. [Returns and credit notes](#9-returns-and-credit-notes)
10. [Purchases, suppliers, inventory](#10-purchases-suppliers-and-inventory)
11. [Expenses](#11-expenses)
12. [Fixed assets](#12-fixed-assets)
13. [Multi-currency and FX](#13-multi-currency-and-fx)
14. [Periods, close, opening balances](#14-periods-close-opening-balances)
15. [VAT and UK compliance](#15-vat-and-uk-compliance)
16. [General ledger and trial balance](#16-general-ledger-and-trial-balance)
17. [Income statement](#17-income-statement)
18. [Balance sheet](#18-balance-sheet)
19. [Cash flow statement](#19-cash-flow-statement)
20. [CSV import pipeline](#20-csv-import-pipeline)
21. [Security, roles, tenancy, audit](#21-security-roles-tenancy-audit)
22. [Data model sketch](#22-data-model-sketch)
23. [Integrity invariants](#23-integrity-invariants)
24. [Test checklist](#24-test-checklist)
25. [Automated test layers](#25-automated-test-layers)
26. [Known limitations and decisions](#26-known-limitations-and-decisions)

## 1. Scope and non-goals

**In scope:** a single company (tenant) keeping accrual-basis double-entry records in one functional currency, with sales, purchases, expenses, cash and bank, marketplace clearing, simple stock, fixed assets, VAT control accounts, and the four core reports (trial balance, income statement, balance sheet, cash flow).

**Out of scope for this version** (state explicitly in the UI so users are not misled): payroll and PAYE, full statutory accounts filing, corporation tax computation, VAT return submission to HMRC (exports only), partial exemption, group consolidation, manufacturing/WIP, serial or batch inventory, point-of-sale, and multi-entity consolidation.

> **Prototype limitation:** the companion HTML file is a visual interaction prototype with sample data. Forms and navigation demonstrate the intended experience only; they do not persist data, perform real postings, connect to eBay or banks, or generate legally compliant tax returns.

## 2. Core accounting model

Every economic event produces a **source document** (sale, purchase, expense, payment, adjustment) and one or more **journal entries**. The source document and its journal are written in the same database transaction: either both exist or neither does.

### Sign and balance conventions

| Account type | Normal balance | Increases with | Financial statement |
|---|---|---|---|
| Asset | Debit | Debit | Balance sheet |
| Liability | Credit | Credit | Balance sheet |
| Equity | Credit | Credit | Balance sheet |
| Income | Credit | Credit | Income statement |
| Expense / Cost of Sales | Debit | Debit | Income statement |

### Money, precision and rounding

- Store all ledger amounts in integer pence. Store unit prices and FX rates in a fixed-precision decimal (for example `decimal(19,6)`). Never use floats for money or rates.
- Compute tax per line, round half-up to the nearest penny, then sum. The chosen rounding policy (line-level vs invoice-level) is a documented, tested setting and is applied consistently.
- Store net, tax and gross as separate amounts on source documents; the journal carries the authoritative pence values.
- Every journal is validated as `Σ debits = Σ credits` before it can be posted. A balanced journal also satisfies `Σ all signed lines = 0`.

## 3. Chart of accounts

Each account has: code, name, type (Asset, Liability, Equity, Income, Expense), normal balance, optional parent (for grouping and report subtotals), active/archived status, financial-statement classification and cash-flow classification. Account codes are unique per company.

- **System/control accounts** (VAT control, Accounts Receivable, Accounts Payable, Inventory, Retained Earnings, Current Year Earnings, Opening Balance Equity, FX Gain/Loss) are flagged and protected: they cannot be deleted or repurposed while referenced.
- **Never delete** an account with posted activity — archive it. Archived accounts remain selectable for reporting and for reversing their own historical entries, but not for new postings.
- Reclassification is a reporting mapping, not a rewrite of history. Changing an account's report section must not silently restate prior periods without an audit record.
- Accounts carry a currency; accounts in a foreign currency are only valid for balance-sheet monetary items (bank, clearing, receivable/payable) and must be revalued (section 13).

## 4. Journals and posting

- Support multiple debit and credit lines, with an optional description and cost centre/department per line.
- **Save Draft** stores an editable, unposted journal excluded from all reports. **Save & Post** validates balance, period status, account status and permissions, then writes an immutable journal.
- Posted entries cannot be edited or deleted. Corrections are a **reversal** (mirror entry) linked to the original, followed by a replacement entry. Both are visible in the audit trail.
- Record who created, approved, posted and reversed each entry, and when. Approval is a separate step from posting where approval rules apply (section 21).
- Reject posting to a closed or locked period. Reopening a period is a privileged, audited action.
- Auto-generated journals (sales, purchases, payments, depreciation) follow exactly the same rules as manual journals and carry a link back to their source document.

## 5. Cash book

The cash book records physical cash received and paid against a designated cash account.

- A cash receipt debits Cash and credits the source account (sales, receivable, capital introduced, etc.).
- A cash payment debits the destination account (expense, supplier payable, asset) and credits Cash; input VAT is debited separately where recoverable.
- Save the source transaction and its journal in one database transaction.
- Transfers between two cash/bank accounts are a single two-line journal (debit destination, credit source) and must **not** appear as income or expense.
- The cash book balance must always equal the General Ledger balance of the selected cash account; a discrepancy is a defect, not a rounding difference.

## 6. Bank book, payment accounts and clearing

The bank book records actual movements shown on the bank statement. Payment accounts include bank accounts (asset), cash (asset), and credit cards or loans (liability) — all are selectable wherever a payment account is required.

### Clearing accounts

Marketplace and payment-provider balances are held in dedicated clearing accounts, never mixed with bank accounts and never treated as revenue on payout.

| Event | Debit | Credit | Pence |
|---|---|---|---|
| eBay sale, £180 gross, standard-rated, seller responsible for VAT | eBay Clearing | Sales £150.00<br>Output VAT £30.00 | 18,000 |
| Marketplace fee, £20 gross | Fee expense £16.67<br>Input VAT £3.33 | eBay Clearing | 2,000 |
| Payout to bank | Bank | eBay Clearing | 16,000 |
| **Clearing balance** | **18,000 − 2,000 − 16,000 = 0** (fully cleared) |  |  |

> **Marketplace deemed-supplier rules:** where the platform is the deemed supplier and collects/remits VAT (for example certain imports and domestic sales by non-established sellers), the seller must **not** post output VAT on the platform-collected portion and must not recognise the platform's VAT as revenue. Model this per sales channel with an explicit "VAT handled by marketplace" setting, and reconcile the channel's settlement report to the clearing account.

- The payout is a settlement, not new sales revenue. Never book the £160 as sales.
- Fees, refunds, chargebacks, reserves and adjustments each post their own lines to the clearing account so it reconciles to the provider's statement.
- A clearing account must trend to zero after a full payout cycle. A persistent balance is investigated as unreconciled.

## 7. Bank reconciliation

1. Import a statement (CSV, OFX or MT940). Store file metadata and a content hash; reject or flag an exact duplicate import.
2. Each statement line has a date, amount, reference and a stable bank ID. Match to recorded bank transactions by exact amount and date, then by reference, then by a scored fuzzy match.
3. Allow creating an adjustment journal from a statement line (bank fees, interest, direct debits, FX differences) so unmatched lines can still be cleared.
4. Marking a line reconciled locks it: it cannot be edited or re-matched without a privileged, audited unreconcile action.
5. Produce a reconciliation statement: statement opening balance + credits − debits = statement closing balance, reconciled against the book balance, with a list of outstanding/uncleared items and their dates.
6. Reconciling a period is a prerequisite for closing it (section 14).

## 8. Sales

- Create sales by manual entry or CSV import (section 20).
- Each sale stores: customer (optional), channel, date, currency and FX rate, line items with quantity and unit price, line and invoice discounts, shipping, net, tax and gross, and a stable external order/transaction ID.
- Use `(company_id, channel, external_id)` as the idempotency key so a re-import or retry cannot duplicate a sale.
- **Revenue is net of VAT and discounts.** Shipping charged to customers is income and must be classified deliberately (revenue or other income).
- Credit sale posting: debit Accounts Receivable or the relevant clearing account; credit Sales Revenue and Output VAT where applicable.
- Record customer settlement separately (debit Bank/Cash/Clearing, credit Receivable). Never overwrite the original invoice.
- Gift cards and customer deposits are **liabilities** until redeemed, then released to revenue.

## 9. Returns and credit notes

- A return or credit note reverses the original proportionally: debit Sales Returns (a contra-revenue account) and Output VAT, credit Receivable or the clearing account.
- Restore inventory at the **original cost** used when the goods were sold (debit Inventory, credit Cost of Sales), not at current replacement cost.
- Refunds paid from a clearing account or bank are a separate settlement entry.
- Link the credit note to the original invoice and enforce that cumulative credits never exceed the original value.

## 10. Purchases, suppliers and inventory

Supplier invoices and payments are recorded separately: the invoice creates the payable; the payment settles it.

> **Decision required — inventory policy.** Choose one and document it:  
> **(A) Perpetual weighted-average cost (recommended if stock is material):** purchases capitalise to Inventory; sales relieve Inventory to Cost of Sales at the weighted-average cost.  
> **(B) Direct expense:** purchases post straight to Cost of Sales; no Inventory account. Simpler and valid for services or negligible stock.

### Policy A — weighted-average cost

- Purchase: debit Inventory (net), debit Input VAT, credit Accounts Payable.
- On each receipt, recalculate: `new WAC = (existing value + receipt value) / (existing qty + receipt qty)`.
- Sale: debit Accounts Receivable/Clearing and credit Sales and Output VAT; simultaneously debit Cost of Sales and credit Inventory at the WAC in force at the sale date.
- Disallow negative stock, or block the sale and raise an exception; never let quantity and value diverge silently.
- Stock adjustments (count variances, damage, write-off) post a journal with a reason code and audit trail: debit Stock Adjustment Expense, credit Inventory (or the reverse for a surplus).
- Supplier credit notes reverse the original purchase proportionally and recalculate WAC.

| Worked example (policy A) | Debit | Credit |
|---|---|---|
| Buy 10 units @ £10 net, VAT 20% | Inventory £100.00<br>Input VAT £20.00 | Accounts Payable £120.00 |
| Sell 4 units @ £25 net, VAT 20% | Receivable £120.00<br>Cost of Sales £40.00 | Sales £100.00<br>Output VAT £20.00<br>Inventory £40.00 |
| Closing position | Inventory 6 × £10 = £60.00; gross profit £60.00 |  |

## 11. Expenses

- Capture date, vendor, net, VAT, gross, payment account, category, and P&L classification.
- Classify direct costs as Cost of Sales and overheads as Operating Expenses; the classification drives report placement.
- A paid expense debits the expense and recoverable Input VAT, and credits Bank, Cash or the credit-card liability.
- Recoverable VAT is never an expense. Non-recoverable VAT (for example on certain entertainment) is capitalised into the expense and flagged as such.
- Accruals and prepayments are supported by dated schedules that post an adjusting journal and reverse on a defined date (section 14).

## 12. Fixed assets and depreciation

- Maintain a fixed-asset register: description, category, purchase date, cost, residual value, useful life and method (straight-line or reducing balance).
- Capitalise purchases by debiting the asset account (and Input VAT where recoverable), crediting Bank/Payable.
- Post depreciation on a schedule: debit Depreciation Expense, credit Accumulated Depreciation. Depreciation is a non-cash movement and is excluded from direct cash-flow lines.
- On disposal, remove cost and accumulated depreciation, record proceeds, and post the gain or loss to the income statement.
- Reports show cost, accumulated depreciation and net book value separately; never net them into one undifferentiated figure.

## 13. Multi-currency and FX

- Each company has one functional (reporting) currency. Every journal ultimately stores amounts in the functional currency in pence.
- Foreign-currency transactions store the transaction currency, foreign amount, FX rate, rate date and source, plus the functional amount. Rates are decimals with defined precision — never floats.
- **Realised FX** on settlement: the difference between the invoice rate and the payment rate posts to FX Gain/Loss. Example: a $100 invoice at 1.25 is £80.00; paid at 1.30 (£76.92) → debit Payable £80.00, credit Bank £76.92, credit FX Gain £3.08.
- **Unrealised FX** on revaluation: at period end, retranslate foreign-currency monetary balances at the closing rate and post the difference to FX Gain/Loss, with an automatic reversal in the next period.
- Do not revalue non-monetary items such as inventory or fixed assets at spot; they remain at historical functional cost unless a policy says otherwise.
- Payments spanning currencies must clear the foreign payable exactly, with any residual going to FX Gain/Loss, not to a suspense account.

## 14. Accounting periods, close and opening balances

- Periods are calendar months (configurable fiscal year end). Each has a status: **Open**, **Soft-closed** (normal users blocked, privileged override audited), **Closed** and **Locked**.
- Posting into a closed or locked period is rejected at the posting engine, not just in the UI.
- Closing a period requires: bank reconciliation complete, trial balance balanced, and no unposted drafts in that period.
- Year-end close transfers income and expense balances to Retained Earnings (via Current Year Earnings), then locks the year. Reopening is privileged and fully audited.
- **Opening balances** are entered as a dedicated, balanced journal dated the day before the first live period, posting to the relevant asset/liability accounts and balancing to Opening Balance Equity. Opening balances never touch the income statement.
- Dividends and owner drawings are equity movements, not expenses: debit Dividends/Drawings, credit Bank.

## 15. VAT and UK compliance

- Maintain Output VAT and Input VAT control accounts. The net of the two is the VAT liability or repayable and must agree to the VAT return figures.
- Support rates: standard, reduced, zero, exempt and outside-scope, plus reverse charge. Rates are configuration with effective dates, never hard-coded.
- **Reverse charge** (for example overseas services or CIS): debit Input VAT and credit Output VAT for the same amount so the net cash effect is zero, while both boxes are populated correctly.
- Marketplace deemed-supplier sales are handled per channel (section 6) and must not double-count output VAT.
- Bad-debt relief: support writing off a debt and, where eligible, reclaiming the related output VAT after the statutory period; keep the write-off and the VAT adjustment as separate, dated entries.
- Records must be retained for the statutory period (currently six years for VAT and company records). Legal retention overrides user deletion requests; erasure must preserve anonymised financial records.
- VAT return preparation produces an export/report with the standard boxes; submission to HMRC and Making Tax Digital filing are out of scope for this version.

## 16. General ledger and trial balance

- The General Ledger is a view of posted journal lines grouped by account, showing opening balance, period movements and closing balance, with drill-down to each source document and journal.
- Default to one selected account; offer an all-account view and CSV export.
- The Trial Balance aggregates debit and credit balances as at a selected date for **all accounts with activity or a balance, including archived accounts**, and must balance to zero.
- Date semantics are explicit: "as at" means the closing balance at end of that date; "period" means movements between two dates. Both are labelled on every report.

## 17. Income statement

- For a selected period: Revenue − Cost of Sales = Gross Profit; then subtract Operating Expenses and other charges to reach Net Profit (or Loss).
- Revenue is shown net of VAT, discounts and returns. Provide Summary and Detailed views; every line drills down to contributing accounts and ledger transactions.
- Accrual basis, with comparative prior period/year columns and a clearly labelled reporting period.
- Depreciation, FX gains/losses and interest are shown in explicit lines so the bridge to Net Profit is auditable.
- Cost of Sales must reflect inventory relief under policy A (section 10); if it does not, gross profit is overstated and the report is wrong.

## 18. Balance sheet

- Show Assets, Liabilities and Equity as at a specific date. The equation **Assets = Liabilities + Equity** must hold exactly.
- Retained Earnings is derived: prior closed-year earnings plus the current period's result, less dividends. It is never manually overwritten.
- Show comparatives at a prior date and allow account-level drill-down.
- Fixed assets are presented at cost less accumulated depreciation; foreign-currency monetary balances reflect the closing rate after revaluation.
- A balance sheet that does not balance blocks period close and raises a visible system alert.

## 19. Cash flow statement

- Show opening cash, inflows, outflows, net movement and closing cash for the period.
- Derive it from cash and bank General Ledger movements (direct method), classifying each counterparty account into Operating, Investing or Financing via an explicit mapping table.
- Exclude internal transfers between cash and bank accounts: both legs are cash, so they net to zero and must never appear as a flow.
- Exclude non-cash movements such as depreciation, accruals, revaluation and FX translation from direct cash lines.
- Reconcile closing cash to the selected Cash and Bank General Ledger accounts; a mismatch blocks the report.
- Document the classification rules so a reviewer can reproduce every total.

## 20. CSV import pipeline

1. Upload the file and store original file metadata plus a content hash.
2. Parse rows in chunks, preserving the original row number and raw values.
3. Validate required columns, dates, currency, duplicate external IDs, account mappings, tax codes and negative/zero amounts.
4. Show a preview with valid and invalid row counts and a downloadable error report; nothing is posted yet.
5. Dispatch queue jobs in bounded batches (start at 500 rows; tune after measuring).
6. For each row, create the source transaction and its journal atomically.
7. Make jobs retry-safe with the `(company_id, channel, external_id)` idempotency key; log failures and expose progress.
8. Reconcile imported totals against source-file totals and surface any variance before marking the import complete.
9. Allow safe cancellation and resumption without duplicating or half-posting rows.

## 21. Security, roles, tenancy and audit

- **Tenancy:** every financial row carries `company_id`; all queries are scoped to the active company; cross-tenant access is rejected at the data layer, not only in the UI. Uniqueness constraints include `company_id`.
- **Roles:** Owner/Admin, Accountant, Bookkeeper, Approver, Viewer/Auditor, with a documented permission matrix over: create draft, post, approve, reverse, close/reopen period, manage accounts, manage users, manage bank feeds, export.
- **Segregation of duties:** where an approval threshold is set, the creator cannot also approve their own payment or journal.
- **Audit log:** append-only record of who did what and when, with before/after values for every change to financial data, including period reopen, reversal, role change and export. Audit records cannot be edited or deleted.
- **Immutability at the database level:** enforce no-UPDATE/no-DELETE on posted journal lines with triggers or an append-only design, so application bugs cannot rewrite history.
- **Session and data protection:** MFA for privileged roles, rate limiting, least-privilege access, encrypted backups, and logged exports. Personal data follows UK GDPR, subject to statutory financial-record retention.

## 22. Data model sketch

| Entity | Key fields | Notes |
|---|---|---|
| Company | id, name, functional_currency, vat_registered, fiscal_year_end | Tenant root |
| Account | id, company_id, code, name, type, normal_balance, parent_id, currency, is_system, archived | Unique (company_id, code) |
| Journal | id, company_id, date, period_id, status, source_type, source_id, reverses_id, created_by, approved_by, posted_at | Immutable once posted |
| JournalLine | id, journal_id, account_id, debit_pence, credit_pence, currency, fx_rate, description, cost_centre | Debit XOR credit; Σ balanced |
| Period | id, company_id, start, end, status | Open/soft/closed/locked |
| SourceDocument | id, company_id, type, external_id, date, currency, net, tax, gross, channel | Idempotency key (company_id, type, external_id) |
| BankStatementLine | id, company_id, bank_account_id, date, amount, reference, bank_ref, matched_journal_id, reconciled | Content hash for dedupe |
| StockMovement | id, company_id, sku, qty_delta, unit_cost, journal_id, reason | Drives WAC and COGS |
| AuditEvent | id, company_id, actor_id, action, entity, entity_id, before, after, at | Append-only |

## 23. Integrity invariants

These must hold at all times and are asserted by automated tests against seeded data:

1. Every posted journal balances: `Σ debits = Σ credits`.
2. Every journal's signed lines sum to zero.
3. No posting to an archived, restricted or out-of-period account.
4. Each source document maps to exactly one posted journal (or a defined, traceable split).
5. No duplicate source document for the same idempotency key.
6. Posted journals and audit events are append-only.
7. Trial Balance debits equal credits at every tested date.
8. Income Statement: Gross Profit = Revenue − Cost of Sales; Net Profit reconciles to the movement in equity.
9. Balance Sheet: Assets = Liabilities + Equity.
10. Cash Flow: Opening cash + net movement = Closing cash, which equals the Cash and Bank GL balances.
11. Clearing accounts return to zero after a full settlement cycle.
12. Inventory quantity and value agree to the stock ledger under policy A.
13. VAT control account balance agrees to the VAT return figures.

## 24. Test checklist

### Chart of accounts and posting

- Account codes are unique per company; invalid types are rejected.
- Archived accounts cannot be selected for new postings but still appear in historical reports.
- System/control accounts cannot be deleted or repurposed while referenced.
- Balanced multi-line journal posts; unbalanced journal is rejected with a clear error.
- Draft is excluded from the GL and every report; posting is atomic.
- Posted journal cannot be edited or deleted; reversal links to the original and a replacement can be posted.
- Posting into a closed or locked period is rejected at the service layer.
- Cross-company account or journal IDs are rejected.

### Cash and bank

- Receipt and payment change the correct cash account and GL balance; cash book equals GL.
- Transfer between two cash/bank accounts produces no income or expense.
- Credit-card and loan payment accounts settle correctly as liabilities.
- Marketplace payout clears the clearing account to zero and does not duplicate revenue.
- Marketplace fee splits net and recoverable VAT correctly.
- Deemed-supplier channel does not double-count output VAT.
- Duplicate statement import is rejected via content hash; unmatched lines can be adjusted; reconciled lines lock.

### Sales, returns and purchases

- VAT rates, line and invoice discounts, shipping income and gift-card liabilities behave correctly.
- Revenue posts net of VAT and discounts; the sale is traceable to its journal.
- Duplicate external ID (including across retries) is rejected idempotently.
- Return reverses revenue and VAT, restores inventory at original cost, and cannot exceed the original value.
- Supplier invoice creates the payable; payment clears it; credit note reverses it.
- Weighted-average cost recalculates on each receipt; sale relieves inventory at the correct WAC; stock adjustment posts with a reason and audit entry.
- Negative stock is blocked or flagged rather than silently allowed.

### Expenses, assets and FX

- Cost of Sales and Operating Expense land in the correct P&L section; VAT is separated.
- Reverse-charge expense nets to zero cash effect and populates both VAT boxes.
- Depreciation posts to expense and accumulated depreciation; net book value is correct; disposal gain/loss is correct.
- Realised FX on settlement posts the gain/loss; period-end revaluation posts and reverses; foreign payable clears to zero.

### Reports

- Trial Balance debits equal credits at multiple dates, including archived accounts with balances.
- Income Statement: Revenue − Cost of Sales = Gross Profit; Gross Profit − Operating Expenses and other charges = Net Profit; comparatives align.
- Balance Sheet: Assets = Liabilities + Equity at the same date; retained earnings equals prior earnings plus current result less dividends.
- Cash Flow: opening + net movement = closing; closing agrees to cash/bank ledger; internal transfers are excluded; classification is reproducible.
- Every report line drills down to the underlying transactions.

### Imports, periods and security

- Imports: large file, malformed row, duplicate file, retry, partial failure, cancellation and job restart are all tested.
- Import totals reconcile to the source file; error report downloads correctly.
- Period close is blocked by unreconciled bank accounts, unbalanced TB or unposted drafts; reopening is audited.
- Opening balances post to the balance sheet only and balance to Opening Balance Equity.
- Tenant/company isolation, role permissions, approval segregation, audit immutability and export access are tested.

## 25. Automated test layers

- **Unit:** posting rules, VAT rounding, WAC, FX calculation, depreciation, report arithmetic and classification mappings.
- **Property-based:** generate random journals and assert that every posted journal balances and every report invariant holds.
- **Feature:** endpoints, validation, permissions and approval flows.
- **Database:** transaction rollback, uniqueness and idempotency constraints, append-only enforcement, tenant scoping.
- **Queue:** retries, idempotency, partial failure and job restart.
- **End-to-end:** the main user journeys in a browser, from import through reconciliation to period close and reports.
- Seed a small, known dataset and assert **exact** expected balances in pence. Use a controllable clock for period and FX-rate tests. Run against a dedicated test database, never production.

## 26. Known limitations and decisions

- **Decision required:** whether the company is VAT-registered, which VAT scheme applies, and whether marketplace deemed-supplier channels are enabled.
- **Decision required:** inventory policy A (weighted average) or B (direct expense), selected per company.
- **Decision required:** approval thresholds and the role matrix for segregation of duties.
- **Decision required:** fiscal year end and whether multi-currency is enabled at launch.
- **Not delivered:** statutory filing, VAT submission, payroll, partial exemption, group consolidation, manufacturing, serial/batch stock and point-of-sale.
- The prototype remains a visual demonstration only; it does not post real entries or produce compliant accounts.
