# DPDP Act 2023 — requirement / current-state gap analysis

DRAFT for owner and legal desk. Not a compliance certificate, not legal advice.

## Why it applies
The platform processes personal data of Indian data principals: customers, leads, associates/agents, employees and grievance parties — names, phone, email, location preference, budget, identity/KYC documents, payment records, and device/log data.

| DPDP principle / duty | Current state | Gap / action |
|---|---|---|
| Notice (s.5) | Privacy Policy page exists (`pages#2`, `legal_pages#6`) | Verify it names purposes, categories, retention and rights; reconcile the two stores |
| Consent (s.6) | `booking_video_consents` only | No general consent ledger for lead/marketing/AI-call/cookies. Add purpose-wise, timestamped, versioned, withdrawal-capable records |
| Purpose limitation / minimization | Role-based access exists | Document allowed purposes per data class; stop collecting unused fields |
| Accuracy & correction | User settings exist | Add a documented correction request path |
| Storage limitation / retention | **Not documented** | Define retention per data class (leads, bookings, KYC, logs) and a deletion job |
| Security safeguards | Session hardening, AES-256 secret configs, role gates | Publish a security statement; complete HTTPS/assetlinks; document access review |
| Breach notification | **No documented process** | Define detection, escalation, regulator/principal notification workflow |
| Rights (access / erasure / nomination) | **No self-service or request workflow** | Add request intake and response SLA |
| Grievance officer / contact | Owner supplied interim details (Abhay, +91 70074 44842, techguruabhay@gmail.com) for the draft; **not published publicly yet**. Internal grievance tables exist | Publish officer contact on the public site; fill designation/address/SLA; add admin field (owner order) |
| Children's data | Not addressed | Confirm whether any user can be a minor; if so, verifiable parental consent |
| Consent manager / DPO | Not appointed | Owner/legal decision |

## Priority order
1. Reconcile the two policy stores (`pages` vs `legal_pages`).
2. Publish compliant notice + Grievance Officer contact.
3. Consent ledger with withdrawal.
4. Retention + deletion.
5. Breach and rights workflows.

No policy text is published by an agent. All changes require owner approval.
