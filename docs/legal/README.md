# Legal & Compliance Documents — one place

**Status: DRAFTS ONLY. Not legal advice. Nothing here claims compliance that is not implemented.** Owner + qualified legal desk must approve and publish before these are relied upon.

## What actually exists in the app today (verified read-only)
| Item | Reality |
|---|---|
| Published policies | `pages` table: Privacy Policy (id 2), Terms & Conditions (id 3), Refund Policy (id 4), Disclaimer (id 7), Cancellation Policy (id 8) |
| Second policy store | `legal_pages` table: Privacy Policy (id 6), Terms of Service (id 7) — **two stores = conflict risk; reconcile** |
| Legal documents | `legal_documents` table: **0 rows**; templates/categories/acceptances tables exist |
| Consent | Only `booking_video_consents`; **no general purpose consent ledger** |
| Grievance | `employee_grievances`, `township_resident_grievances` (internal); **no published Grievance Officer**; owner supplied interim draft details (Abhay / +91 70074 44842 / techguruabhay@gmail.com) |
| Cookies | `aps_session`, `screen_resolution` cookies; `visitor_page_views` tracking; **no consent banner / cookie policy page** |
| DPDP Act 2023 | **No dedicated mapping or compliance record** |
| Security | Session hardening + AES-256 secret config present; HTTPS assetlinks SHA-256 still pending |

## Drafts in this folder
- [`DPDP_ACT_2023.md`](DPDP_ACT_2023.md) — requirement-to-current-state gap analysis
- [`PRIVACY_POLICY.md`](PRIVACY_POLICY.md) — draft notice
- [`CONSENT.md`](CONSENT.md) — consent framework + draft text
- [`GRIEVANCE_OFFICER.md`](GRIEVANCE_OFFICER.md) — publication template (values owner-filled 2026-12-08; not published)
- [`COOKIES_TRACKING.md`](COOKIES_TRACKING.md) — actual cookies + gap
- [`TERMS_CONDITIONS.md`](TERMS_CONDITIONS.md) — draft terms
- [`REFUND_CANCELLATION.md`](REFUND_CANCELLATION.md) — draft refund/cancellation
- [`SSL_DATA_SECURITY.md`](SSL_DATA_SECURITY.md) — actual controls + gaps
- [`APPROVAL_WORKFLOW.md`](APPROVAL_WORKFLOW.md) — who approves/publishes via `/admin/legal-pages` and `/admin/settings` (AI never approves)
- [`LEGAL_TEAM_SYSTEM.md`](LEGAL_TEAM_SYSTEM.md) — legal team roles/workflow design (not implemented; seed-data section)

## Rule
The CMS pages in the database are what users actually see. If a draft and a CMS page disagree, **the CMS page wins until the owner approves a change**. Any change to live legal text is owner-gated; no agent publishes policy text on its own.

## How legal text updates work — single source of truth (2026-12-22)

**Live source of truth = `pages` table** (slug + `status = 'published'`). Public routes `/privacy`, `/legal/privacy`, `/legal/terms-conditions`, `/legal/refund-policy` and `/legal/cancellation-policy` read it through `PageController::loadPageContent()`. `legal_pages` is **not read by any public route** — it is a legacy second store.

| You want to update… | Use | What actually changes | Notes |
|---|---|---|---|
| Terms / Privacy / policy text that visitors see | `/admin/legal-approval` (`LegalApprovalService::publish`) | `pages` row + `page_versions` snapshot, atomically | super_admin/admin only, CSRF POST; refuses unresolved owner placeholders |
| Terms / Privacy via `/admin/legal-pages` (`update-terms` / `update-privacy`) | writes only `legal_pages` | **Does NOT change the public page** — dead path; do not rely on it until fixed | `legal_pages` is legacy and unread by visitors |
| Structural page 7 / 8 / 9 via `/admin/legal-pages` (`update-page/{id}`) | updates `pages` directly | `pages` row only | No version snapshot, no placeholder guard — prefer `/admin/legal-approval` |
| Grievance Officer contact details | `/admin/legal-approval` officer form | `service_configs` (`legal_approval` group) admin draft only | Not published and not read by any public route |

**Docs `docs/legal/*.md` are NOT auto-synced.** Publishing in admin never rewrites these markdown files, and editing them never changes the website. They are draft sources + audit record only; no sync script or job exists today. After an owner-approved publish, edit a file here by hand only if a written copy is wanted — never treat a docs edit as the live change.

### Update procedure (owner/admin)
1. Prepare the wording (a `docs/legal/` draft may be used for review), then enter it as a draft at `/admin/legal-approval`.
2. Owner / legal desk reviews; a super_admin/admin publishes. Nothing goes live before that.
3. Verify the public route with an HTTP probe (byte count + needles), not status alone. The publish message names the page ID because not every page has a generic `/slug` URL.
4. Log the date, approver and page IDs in this README (one line); update the matching `docs/legal/*.md` draft only if an archive copy is needed.

## Placeholder leakage audit — 2026-12-22 (A03, refreshed; supersedes 2026-12-02)

Scope: `docs/legal/*.md` only. No legal text edited, no values invented, no DB/CMS read.
Bracketed owner tokens remain only in this folder (drafts + this audit). This audit does **not** prove the live CMS pages are clean — `pages` / `legal_pages` were not queried.

### Resolved since 2026-12-02
`GRIEVANCE_OFFICER.md` fill-in placeholders (designation, address, hours, SLAs) were filled on owner instruction 2026-12-08 with AI-suggested values per that file, so they are no longer listed below. Public publication still needs owner approval and legal review.

### Fill-in placeholders (block publication)
| File:line | Placeholder | Needs |
|---|---|---|
| TERMS_CONDITIONS.md:14 | `[OWNER TO SPECIFY]` governing jurisdiction | Owner / legal |
| REFUND_CANCELLATION.md:9 | `[OWNER TO SPECIFY]` refund timeline | Owner / legal |
| LEGAL_TEAM_SYSTEM.md:36-37 | `[TO BE FILLED]` designation and address in a "SEED DATA — for testing" table | Owner / legal; duplicate of now-filled GRIEVANCE_OFFICER.md values — reconcile or drop |

### Publish gates (do not paste while the warning is present)
| File:line | Gate |
|---|---|
| COOKIES_TRACKING.md:22 | `[Banner and settings link are not yet implemented — do not publish this sentence until they exist.]` |
| SSL_DATA_SECURITY.md:23 | `[Publish only after the pending items above are closed.]` |

### Quote-only / not placeholders
`APPROVAL_WORKFLOW.md:34` names the placeholder patterns refused at publish (guard prose, not something to fill). `LEGAL_TEAM_SYSTEM.md:27-37` is a design/seed-data section, not published text — its two `[TO BE FILLED]` cells are listed above.

### Unbracketed unresolved terms
`TERMS_CONDITIONS.md:18` dispute process / notice address / effective date / version number · `CONSENT.md:19` "defined SLA" and `:22` unpublished Grievance Officer · `PRIVACY_POLICY.md:18` officer contact "not yet published", `:21` retention, `:24` cookie banner · `SSL_DATA_SECURITY.md:16,20` assetlinks SHA-256 and plaintext legacy key rows.

### Reported only — outside the A03 allowlist (not fixed)
- `app/views/pages/bank.php:126` — fallback renders `+91-XXXXXXXXXX`; `bank_support_text` is absent from `lang/en.php` and `lang/hi.php`; route `/bank` (`routes/web.php:4095`). Verify live before publishing.
- `app/views/pages/blog-post.php:26,29` — renders static `Blog Post Title` / `Blog post content will be displayed here...` (view ignores controller data); reached via `BlogController:120` and `ContentPageController:81`.
- `app/views/pages/blog-category.php:31,33,41,43` — static `Blog Post Title 1/2` / `Excerpt of blog post...`; reached via `BlogController:132`.
- `scripts/restore_cms_pages_content.php:566` — `[Role Name] - [Your Name]` is an intentional form instruction; confirm with owner it is not mistaken for a placeholder.

No RERA number, address, SLA or legal claim is asserted by this audit. Owner/legal desk resolves every item above.
