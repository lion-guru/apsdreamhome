# Grievance Officer — details supplied by owner

**Interim entry, supplied by the owner on 2026-12-01.** Not yet published on the public website, not legally reviewed. Placeholders that were not supplied remain marked.

## Details (owner-provided)
| Field | Value |
|---|---|
| Name | Abhay |
| Phone | +91 70074 44842 |
| Email | techguruabhay@gmail.com |
| Designation | `[OWNER TO CONFIRM]` |
| Postal address | `[REGISTERED OFFICE — OWNER TO CONFIRM]` |
| Working hours | `[OWNER TO CONFIRM]` |
| Acknowledgement / resolution SLA | `[OWNER / LEGAL TO CONFIRM]` |

## Publication template (use after the placeholders above are filled)
> **Grievance Officer**  
> Name: Abhay  
> Phone: +91 70074 44842  
> Email: techguruabhay@gmail.com  
> Designation: `[...]` · Address: `[...]` · Hours: `[...]`  
> We acknowledge complaints within `[N]` days and resolve them within `[N]` days, subject to verification.

## What exists in the app today
- `employee_grievances`, `township_resident_grievances`, `grievance_comments` — internal complaint workflows.
- Mobile API `MobileUserApiController` has grievance endpoints for **employees only**.
- There is **no public Grievance Officer page**. An admin draft field now exists at `/admin/legal-approval`; it does **not** publish anything to the website.
- The admin form is prefilled only with the owner-supplied values below. Unconfirmed fields are blank on purpose.

## Who can change it
See [`APPROVAL_WORKFLOW.md`](APPROVAL_WORKFLOW.md). Terms/Privacy can be edited at `/admin/legal-pages`; the dedicated Grievance Officer draft field is at `/admin/legal-approval`. This file remains the source of the owner-supplied draft values; unresolved placeholders must be filled by the owner + legal desk before any publication.

No agent invents or changes these details without the owner.
