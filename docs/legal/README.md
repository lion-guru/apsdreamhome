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
- [`GRIEVANCE_OFFICER.md`](GRIEVANCE_OFFICER.md) — publication template (placeholders)
- [`COOKIES_TRACKING.md`](COOKIES_TRACKING.md) — actual cookies + gap
- [`TERMS_CONDITIONS.md`](TERMS_CONDITIONS.md) — draft terms
- [`REFUND_CANCELLATION.md`](REFUND_CANCELLATION.md) — draft refund/cancellation
- [`SSL_DATA_SECURITY.md`](SSL_DATA_SECURITY.md) — actual controls + gaps
- [`APPROVAL_WORKFLOW.md`](APPROVAL_WORKFLOW.md) — who approves/publishes via `/admin/legal-pages` and `/admin/settings` (AI never approves)

## Rule
The CMS pages in the database are what users actually see. If a draft and a CMS page disagree, **the CMS page wins until the owner approves a change**. Any change to live legal text is owner-gated; no agent publishes policy text on its own.

## Placeholder leakage audit — 2026-12-02 (A03, read-only)

Scope: `docs/legal/*.md` only. No legal text edited, no values invented, no DB/CMS read.
Bracketed owner tokens exist **only** in this folder (repo-wide grep: 6 hits, all here).
This audit does **not** prove the live CMS pages are clean — `pages` / `legal_pages` were not queried.

### Fill-in placeholders (block publication)
| File:line | Placeholder | Needs |
|---|---|---|
| GRIEVANCE_OFFICER.md:11-14 | `[OWNER TO CONFIRM]` designation, `[REGISTERED OFFICE — OWNER TO CONFIRM]`, working hours, `[OWNER / LEGAL TO CONFIRM]` SLA | Owner + legal |
| GRIEVANCE_OFFICER.md:21 | `[...]` ×3 in the paste-ready publication template | Same as above |
| GRIEVANCE_OFFICER.md:22 | `[N]` / `[N]` acknowledgement and resolution days | Owner / legal |
| TERMS_CONDITIONS.md:14 | `[OWNER TO SPECIFY]` governing jurisdiction | Owner / legal |
| REFUND_CANCELLATION.md:9 | `[OWNER TO SPECIFY]` refund timeline | Owner / legal |

### Publish gates (do not paste while the warning is present)
| File:line | Gate |
|---|---|
| COOKIES_TRACKING.md:22 | `[Banner and settings link are not yet implemented — do not publish this sentence until they exist.]` |
| SSL_DATA_SECURITY.md:23 | `[Publish only after the pending items above are closed.]` |

### Unbracketed unresolved terms
`TERMS_CONDITIONS.md:18` dispute process / notice address / effective date / version number · `CONSENT.md:19` "defined SLA" and `:22` unpublished Grievance Officer · `PRIVACY_POLICY.md:21,24` retention and cookie banner · `SSL_DATA_SECURITY.md:16,20` assetlinks SHA-256 and plaintext legacy key rows.

### Reported only — outside the A03 allowlist (not fixed)
- `app/views/pages/bank.php:126` — fallback renders `+91-XXXXXXXXXX`; `bank_support_text` is absent from `lang/en.php` and `lang/hi.php`; route `/bank` (`routes/web.php:3799`). Verify live before publishing.
- `app/views/pages/blog-post.php:26,29` — renders static `Blog Post Title` / `Blog post content will be displayed here...` (view ignores controller data); reached via `BlogController:120` and `ContentPageController:81`.
- `app/views/pages/blog-category.php:31,33,41,43` — static `Blog Post Title 1/2` / `Excerpt of blog post...`; reached via `BlogController:132`.
- `scripts/restore_cms_pages_content.php:566` — `[Role Name] - [Your Name]` is an intentional form instruction; confirm with owner it is not mistaken for a placeholder.

No RERA number, address, SLA or legal claim is asserted by this audit. Owner/legal desk resolves every item above.
