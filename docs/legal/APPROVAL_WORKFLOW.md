# Legal content — who approves and publishes (workflow)

DRAFT workflow for owner + CSUIT/admin staff. No agent approves or publishes legal text.

## What already exists (verified in routes/controllers)
| Capability | Where | Who |
|---|---|---|
| Edit Terms & Conditions | `POST /admin/legal-pages/update-terms` → `LegalPagesController@updateTerms` | Admin |
| Edit Privacy Policy | `POST /admin/legal-pages/update-privacy` → `LegalPagesController@updatePrivacy` | Admin |
| Edit any published page | `POST /admin/legal-pages/update-page/{id}` → `LegalPagesController@updatePage` | Admin |
| Site settings (contact etc.) | `/admin/settings` GET/POST → `SiteSettingsController@index/update` | Admin |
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
- No dedicated admin field for Grievance Officer name/email/phone (owner order needed for a small admin change).
- No approval-button workflow (draft → pending → published) in the UI; approval today is a human decision recorded in docs.
- No automatic DPDP compliance checker.

## Rule
An AI agent may **draft** and **verify**, never **approve** or **publish**. Money, legal text and live policy pages are owner-gated.
