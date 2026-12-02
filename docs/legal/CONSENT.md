# Consent Framework — DRAFT

DRAFT for owner/legal review. Not legal advice.

## Current state
Only `booking_video_consents` records a narrow, purpose-specific consent. There is **no general consent ledger** covering lead intake, marketing, AI voice calling, document storage or cookies.

## Required consent points
| Purpose | When | Record needed |
|---|---|---|
| Core service processing | Lead/booking creation | Notice acknowledged (can be contractual necessity — confirm with legal) |
| Marketing SMS / WhatsApp / email | Opt-in checkbox | Timestamp, channel, text version, withdrawal link |
| AI-assisted follow-up / voice call | Separate opt-in | Explicit consent; dry-run default; never auto-dial on consent alone |
| KYC / document storage | Upload | Purpose, retention, access scope |
| Cookies / analytics | First visit | Banner with accept/reject; `aps_session` is strictly necessary |
| Video consent at booking | Existing flow | Already stored in `booking_video_consents` |

## Minimum ledger shape (to be implemented by owner order)
`user_id`, `purpose`, `channel`, `consent_text_version`, `granted_at`, `withdrawn_at`, `source`, `ip_hash`. Append-only; withdrawal must stop future processing within a defined SLA.

## Draft consent text
> I agree that APS Dream Home may use my contact details for the purposes I have selected above. I can withdraw consent at any time by contacting the Grievance Officer. I understand that withdrawal does not affect processing already carried out or processing required by law.

## Honest gap
No withdrawal workflow, no consent-version tracking and no cookie consent exist today. Do not represent otherwise to users.
