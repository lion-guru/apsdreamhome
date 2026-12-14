# Legal content — who approves and publishes (workflow)

DRAFT workflow for owner + CSUIT/admin staff. No agent approves or publishes legal text.

## What already exists (verified in routes/controllers)
| Capability | Where | Who |
|---|---|---|
| Edit Terms & Conditions | `POST /admin/legal-pages/update-terms` → `LegalPagesController@updateTerms` | Admin |
| Edit Privacy Policy | `POST /admin/legal-pages/update-privacy` → `LegalPagesController@updatePrivacy` | Admin |
| Edit any published page | `POST /admin/legal-pages/update-page/{id}` → `LegalPagesController@updatePage` | Admin |
| Site settings (contact etc.) | `/admin/settings` GET/POST → `SiteSettingsController@index/update` | Admin |
| Legal approval queue | `/admin/legal-approval` (draft → pending → published; human-only, CSRF POST) | Admin |
| Grievance Officer details | `/admin/legal-approval` (admin draft; NOT published to any public page) | Admin |
| Legal document review | `/employee/legal-dashboard`, `POST /employee/legal/review-document` | Legal advisor / employee |
| Version history | `page_versions`, `legal_document_versions` tables | Automatic on save |
| Associate consent | `/associate/legal-consent/accept` | Associate |

## Workflow (use this, do not invent a new system)
1. **Draft** — change a file in `docs/legal/` with a dated note. Agent may prepare this; it is not live.
2. **Review** — owner / CSUIT / legal advisor checks facts (never an AI model alone).
3. **Publish** — an admin uses `/admin/legal-pages` (or `/admin/settings` for contact details) to write the approved text into the live CMS/page.
4. **Verify** — open the public route (`/privacy`, `/legal/terms-conditions`) with a real HTTP probe (byte count + needles), not status alone.
5. **Reconcile** — `pages` and `legal_pages` are two stores; update both or document which one wins. `docs/DOC_STATUS.md` records the conflict.
6. **Log** — add one line to `docs/legal/README.md` with date, approver and page IDs.

## Not available yet
- No public Grievance Officer page — the admin field at `/admin/legal-approval` is a draft only; nothing there reaches the website.
- No automatic DPDP compliance checker.
- No AI approval: the workflow UI is a human tool, never an autonomous publisher.

## Workflow UI notes (`/admin/legal-approval`)
- Queue state and officer details live in `service_configs` (`group_name = legal_approval`) — no migration, no new tables.
- A draft never touches `pages`. Only the explicit **Approve & publish** POST writes live content, snapshots the old page into `page_versions`, and marks the item published — atomically.
- Publishing is refused when owner placeholders (`[OWNER TO CONFIRM]`, `[...]`, `[N]`, etc.) remain in the text.
- Officer fields include owner-supplied details plus owner-delegated 2026-12-08 suggestions (designation/hours/SLAs; address from company settings on record). They are admin-draft and not legally reviewed — verify before any publication; saved form values win over defaults.

## Rule
An AI agent may **draft** and **verify**, never **approve** or **publish**. Money, legal text and live policy pages are owner-gated.
