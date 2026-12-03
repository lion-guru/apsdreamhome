# Legal Team System — Complete Design

This document defines how the legal team works inside APS Dream Home. It is a **system design**, not live code. Implement in the admin portal when the owner orders.

## Team Roles

| Role | Responsibility | Login ID | Dashboard |
|------|---------------|----------|-----------|
| Lead Lawyer | Reviews all legal documents, signs off on compliance | `legal_lead` | `/admin/legal/lead-dashboard` |
| Paralegal | Drafts documents, tracks versions, files | `legal_para` | `/admin/legal/para-dashboard` |
| Compliance Officer | DPDP Act 2023, cookie policy, data security | `legal_compliance` | `/admin/legal/compliance-dashboard` |
| Grievance Officer | Handles user grievances, publishes contact details | `legal_grievance` | `/admin/legal/grievance-dashboard` |
| Admin (you) | Approves and publishes legal text | `admin` | `/admin/legal-pages` |

## Workflow

```
Draft (AI/Paralegal) → Review (Lawyer) → Compliance Check (Compliance Officer) → Approve (Admin) → Publish (CMS pages)
```

Each step:
1. Creates a version in `page_versions` / `legal_document_versions`
2. Logs who did what and when
3. Sends notification to next role in chain
4. Blocks publish until previous step is complete

## Grievance Officer Details (SEED DATA — for testing)

These are **test values** to verify the system works. Replace with real values when publishing.

| Field | Value | Source |
|-------|-------|--------|
| Name | Abhay | Owner supplied |
| Phone | +91 70074 44842 | Owner supplied |
| Email | techguruabhay@gmail.com | Owner supplied |
| Designation | [TO BE FILLED] | Owner to confirm |
| Address | [TO BE FILLED] | Owner to confirm |

## Where Grievance Officer Details Appear

| Location | File / Route | Status |
|----------|-------------|--------|
| Privacy Policy page | `pages#2` / CMS | Not published yet |
| Terms & Conditions page | `pages#3` / CMS | Not published yet |
| Website footer | Public layout | Not implemented |
| Admin settings | `/admin/settings` | Not implemented |
| Owner Decision Tracker | `docs/OWNER_DECISION_TRACKER.md` | Seeded as test data |
| Grievance system (DB) | `employee_grievances`, `township_resident_grievances` | Internal only, no public officer |

## How Update Reflects in UI

When owner or IT updates Grievance Officer details:

```
Owner/IT updates details
    → Admin panel `/admin/settings` or `/admin/legal/grievance-dashboard`
    → Writes to `service_configs` or `legal_pages` table
    → Public pages fetch from CMS at render time
    → Footer shows: "Grievance Officer: Abhay, +91 70074 44842, techguruabhay@gmail.com"
    → Privacy Policy shows updated contact
    → Terms shows updated contact
```

**Current state**: Details exist only in `docs/OWNER_DECISION_TRACKER.md` and `docs/legal/GRIEVANCE_OFFICER.md`. They are **not** in the database or public UI yet.

## Legal Documents Status

| Document | CMS Page ID | Legal Pages ID | Status |
|----------|-------------|----------------|--------|
| Privacy Policy | 2 | 6 | Draft exists, not published |
| Terms & Conditions | 3 | 7 | Draft exists, not published |
| Refund Policy | 4 | — | Draft exists, not published |
| Disclaimer | 7 | — | Draft exists, not published |
| Cancellation Policy | 8 | — | Draft exists, not published |

## AI Agent Rules for Legal Team

- AI drafts documents, humans approve
- AI finds gaps, humans fix them
- AI never publishes to live site
- AI never creates login IDs or user accounts
- AI never writes to production database

## Next Steps for Implementation

1. Owner approves the legal team roles above
2. Create login IDs for each role in the admin system
3. Build `/admin/legal/*` dashboard routes
4. Add Grievance Officer fields to `/admin/settings`
5. Wire public pages to read from CMS `legal_pages` table
6. Test: update Abhay's details in admin → verify they appear on public privacy/terms pages
