# Grievance Officer — details supplied by owner

**Interim entry, supplied by the owner on 2026-12-01; remaining fields filled on owner instruction 2026-12-08** with AI-suggested values (designation/hours/SLAs suggested; postal address taken verbatim from the company settings on record). Not yet published on the public website, not legally reviewed. The owner may edit any value anytime at `/admin/legal-approval`.

## Details (owner-provided + owner-delegated suggestions, 2026-12-08)
| Field | Value |
|---|---|
| Name | Abhay Kumar Singh (MCA director record) |
| Phone | +91 70074 44842 |
| Email | techguruabhay@gmail.com |
| Designation | Director & Grievance Officer |
| Postal address | APS Dream Homes Pvt. Ltd., C/o Mahesh Chand Agrahri, H.No. 1180, 1st Floor, Virat Bhawan, Sighariya, Kunraghat, Gorakhpur, Uttar Pradesh 273008 (MCA registered office) |
| Working hours | Mon–Sat, 10:00 AM – 6:00 PM (except public holidays) |
| Acknowledgement SLA | 2 working days |
| Resolution SLA | 30 days (subject to verification) |

## Publication template
> **Grievance Officer**  
> Name: Abhay Kumar Singh  
> Phone: +91 70074 44842  
> Email: techguruabhay@gmail.com  
> Designation: Director & Grievance Officer · Address: APS Dream Homes Pvt. Ltd., C/o Mahesh Chand Agrahri, H.No. 1180, 1st Floor, Virat Bhawan, Sighariya, Kunraghat, Gorakhpur, Uttar Pradesh 273008 · Hours: Mon–Sat, 10:00 AM – 6:00 PM (except public holidays)  
> We acknowledge complaints within 2 working days and resolve them within 30 days (subject to verification).

## What exists in the app today
- `employee_grievances`, `township_resident_grievances`, `grievance_comments` — internal complaint workflows.
- Mobile API `MobileUserApiController` has grievance endpoints for **employees only**.
- There is **no public Grievance Officer page**. An admin draft field now exists at `/admin/legal-approval`; it does **not** publish anything to the website.
- The admin form is prefilled with the owner-supplied values below plus the owner-delegated 2026-12-08 suggestions (designation/hours/SLAs; address from company settings on record). Nothing there is published to the website until the owner explicitly approves it.

## Who can change it
See [`APPROVAL_WORKFLOW.md`](APPROVAL_WORKFLOW.md). Terms/Privacy can be edited at `/admin/legal-pages`; the dedicated Grievance Officer draft field is at `/admin/legal-approval`. This file remains the source of the owner-supplied draft values. All fields are now filled (owner-delegated suggestions for designation/hours/SLAs; address from company settings on record) — publication on the public website still requires the owner's explicit approval, and legal review of the wording is recommended before going live.

No agent invents or changes these details without the owner.
