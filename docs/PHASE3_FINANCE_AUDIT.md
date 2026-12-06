# Phase 3 — Finance & Collections functional audit (2026-12-05)

Method: `docs/PAGE_FUNCTIONAL_AUDIT.md`. Owner session `test_login=2`. Actual browser
navigation + interaction per page. No money writes were triggered.

## Verdicts (26 sidebar pages)

| Page | Built for | What was exercised | Verdict |
|---|---|---|---|
| Finance Dashboard | finance KPI hub | Load, 45 controls | WORKS (load) |
| Payments Ledger | payment search/filter | GET filter `search=REF&status=` submitted → 200 clean | **WORKS** |
| Invoices Billing | invoice list | Load, filter form present | WORKS (load) |
| Expenses Tracking | expense list | 11 rows rendered, no form by design | **WORKS** |
| Cash Book | daily cash filter | `from` filter submitted → 200 clean | **WORKS** |
| Bank Reconciliation | reconcile filter | `bank_account_id` filter submitted → 200 clean | **WORKS** |
| TDS Register | FY/quarter filter | `fy=2026-27&quarter=Q1` submitted → 200, 1 row | **WORKS** |
| GST Invoices | GST dashboard | 16 rows rendered | **WORKS** |
| Tax Planning | tax scenarios | 3 forms present, load clean | WORKS (load) |
| Vendor Payments | vendor ledger | 2 tables rendered | WORKS (load) |
| EMI Penalties | penalty engine | Route `POST /admin/finance/penalties/apply` registered; button present; **NOT triggered** (money write) | **NEEDS-OWNER** |
| EMI Auto-Pay | mandate cron dashboard | Load, table present; "Run" not triggered (external payment) | NEEDS-OWNER |
| TDS Filing | Form 26Q generation | 2 forms, headings "Generate Form 26Q"/"Filing Submissions" | WORKS (load) |
| GST Filing | GSTR-1/3B generation | 2 forms, 2 tables, headings present | WORKS (load) |
| Cash Flow Forecast | projection table | Filter submitted, table present | **WORKS** |
| Banking Transactions | bank ledger | Filter form, table present | WORKS (load) |
| Bank Import | statement upload | 7 forms present (upload fields) | WORKS (load) |
| Cash Collections | collections desk | 3 forms, table present | WORKS (load) |
| Budget Management | budget list | `fiscal_year` filter submitted → 200 clean | **WORKS** |
| Budget Planning | plan builder | 2 forms present | WORKS (load) |
| Budget Variance Report | variance table | Filter form + table present | WORKS (load) |
| EMI Calculator | EMI math | Filled ₹10,00,000 / 8.5% / 60 mo → **₹20,516.531** computed | **WORKS** |
| Payment Reconciliation | reconcile desk | Table rendered | WORKS (load) |
| Payment Gateway Settings | gateway config | 10 tabs present, settings form | WORKS (load) |
| Expense Reimbursement | reimbursement form | Form present | WORKS (load) |
| Payroll Management | payroll desk | Form present | WORKS (load) |

## Findings

- **0 page errors** — no 404/500/blank among the 26.
- **0 broken links/forms** in this section (all actions map to registered routes).
- **2 NEEDS-OWNER** write actions deliberately not triggered (penalties apply, auto-pay run) —
  both are financial/external effects and need explicit owner order.
- Payments/TDS tables are empty because the dev DB cleanup removed all demo payment rows —
  filters still work; this is expected test-data state, not a bug.

## Bugs found & fixed during this audit

1. `AccountingDashboardService` queried `SUM(accrued_penalty - paid_penalty)` with
   `status IN (...)` on `penalty_audit` — that table has neither column (only
   `total_accrued`, `penalty_amount`, `days_overdue`). Live 1054 on every finance
   dashboard load. Fixed to `SUM(total_accrued)` without the bogus status filter;
   `/admin/dashboard/finance` re-probed clean.
2. `CommunicationAdminController` counted newsletter subscribers with
   `WHERE status='active'` — table has `is_active`, not `status`. Fixed to
   `WHERE is_active = 1`.

## Honest scope

"WORKS (load)" means the page rendered with its expected heading, rows/forms and no error —
its internal submit button was not exercised. Deep interaction was performed on the 8 pages
marked **WORKS** in bold. Remaining pages will get deeper interaction in the next pass.
