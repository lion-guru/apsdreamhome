# RERA Registration Process — Owner / Legal / CA / CS Guide

**Status:** Live system (2026-12-11) — Admin → **RERA Registration Desk** (`/admin/rera-registrations`)
**Ye document tracking process samjhata hai. Ye legal advice nahi hai** — asal filing, deadlines aur document requirements current UP-RERA rules se legal desk confirm karega.

---

## 1. Poora process ek nazar me

| Stage | Kya hota hai | Desk par kya karein |
|---|---|---|
| **1. Taiyari (Preparation)** | Colony ki basic taiyari — land papers, layout, approvals ki sthiti dekhi jati hai | Desk → **Nayi Application** banayein (colony chunein). Document checklist apne aap taiyaar ho jayegi |
| **2. Documents collect** | Checklist ke documents ek-ek karke jama hote hain | Process page par har document ki sthiti badlein (Pending → Received → Verified), zimmedar (Legal/CA/CS) aur due date likhein, file upload karein |
| **3. Filed** | Complete documents ke saath UP-RERA portal par application filed hoti hai | Application number + filed date desk par note karein, stage **Filed** karein |
| **4. Scrutiny** | Authority documents/disclosures ki janch karti hai | Stage **Scrutiny** rakhein; koi action nahi, bas nazar rakhein |
| **5. Query / Aapatti** | Agar authority sawaal uthaye to reply time-bound hota hai | **Query jodo** — query text, received date, reply due date likhein. Reply bhejkar status **Replied** karein aur notes me kya bheja likhein |
| **6. Registered** | Registration certificate/number milta hai | **Registered mark karein** form se asal number + dates daalein. Number apne aap `colonies` par public dikhega aur system registry me jud jayega |
| **7. Compliance filings** | Registered project ki quarterly/annual/renewal filings chalti rehti hain | **Filings Calendar** me har filing ki due date jodein; file hone par Filed mark karke reference number likhein |

## 2. Kaun kya karta hai

| Role | Zimmedari | Desk par jagah |
|---|---|---|
| **Legal desk** | Land/title papers, NOCs, layout & commencement approvals, affidavit, authority correspondence, query reply draft | Documents checklist, Queries |
| **CA** | Estimated-cost certificate, fee calculation, financial disclosures | CA/CS fields, professional fee, Filings |
| **CS** | Company compliances, declarations, annual filings ki taiyari | Filings calendar, documents |
| **Finance** | Govt fee + professional fee ki recording, challan file karna | Fees fields; govt-fee document row me challan upload |
| **Owner / Director** | Final approval, stage overview, deadline alerts | Desk dashboard ke upar wale cards |

Desk access in roles ko diya gaya hai: `super_admin, admin, legal_head, legal_advisor, finance_head, finance_manager, chartered_accountant, accountant, senior_accountant` (menu "RERA Registration Desk", Projects section).

## 3. Standard document checklist (template)

Application banate hi ye 12 documents checklist me seed ho jate hain. Ye working template hai — **legal desk filing se pehle current UP-RERA checklist se match karke adjust kare** (rows jodna/hataana/naam badalna process page par ho sakta hai):

1. Application form (signed)
2. Promoter PAN + GST registration
3. Land title / ownership documents
4. Approved layout plan (planning authority)
5. Commencement certificate
6. Approved building plans (if applicable)
7. NOCs (landowner / fire / environment, as applicable)
8. CA certificate — estimated project cost
9. Architect / Engineer certificates
10. Promoter affidavit / self-declaration
11. Project details, timelines & disclosures
12. Government fee challan / receipt

Har document ke liye: **status** (Pending / Received / Verified / Not required), **zimmedaar** (naam likhein — Legal/CA/CS), **due date**, aur **file** (PDF/JPG/PNG/WebP max 5MB; file desk ke andar dark store me rehti hai, download sirf login ke baad milta hai).

## 4. Authority queries kaise handle karein

1. Query aate hi **Query jodo** — text, received date, reply due date lazmi likhein.
2. Desk dashboard par laal card me dikhega jab reply 7 din me due ho.
3. Reply bhejkar process page par **Replied date + notes** (kya bheja, kis samay) update karein, status **Replied** karein; authority accept kare to **Closed**.

## 5. Fees — sirf recording, payment bank se

Desk par fees sirf *record* hoti hain — yahan se koi paisa nahi kat-ta aur koi payment nahi hota. Govt fee ka challan document checklist me upload karein; **Paid checkbox tabhi lagayein jab payment asal me ho gaya ho**. Registration ke baad **CSV Export** se poori list (colony, stage, fees, CA/CS, assigned) CA/CS ko bhej sakte hain.

## 6. Registered ke baad

- Asal registered number colonies par public dikhne lagta hai (website par colony page par wahi number dikhega jo yahan dala gaya — andaze se number kabhi na daalein).
- Validity date dalne par system **renewal reminder filing** (validity se 90 din pehle) khud bana deta hai — asal renewal deadline current rule se legal desk confirm kare.
- Quarterly progress reports aur annual filings **Filings Calendar** me due dates ke saath jodein; filed mark karne par reference number likhein taaki baad me dhoondhna aasan ho.

## 7. ⚠️ Legacy unverified numbers — legal desk verify kare

Purani `rera_projects` registry me 4 numbers (**UPRERAPRJ12345, UPRERAPRJ67890, UPRERAPRJ11111, UPRERAPRJ22222**) ek hi purane seed batch (2026-07-19) se aaye lagte hain. Desk inhe asal registration nahi manta — dashboard par warning card me ye dikhte bhi hain.

**Legal desk inhe up-rera.in par project name se search karke asal sthiti verify karein:**
- Agar number asal nikla → isi desk se us colony ki application bana kar "Registered" mark karein (registered number wahi asal daalein), taaki colonies wala public record bhi sahi ho jaye.
- Agar number asal nahi hai → colonies par public status pending hi rehne dein; purani registry rows ko asal proof mat samjhein.

## 8. System kya NAHI karta (safai se samjhein)

- UP-RERA portal par asal filing/payment system nahi karta — woh legal/CA/CS portal par hi hoga; ye desk uski **tracking** hai.
- Koi deadline statutory guarantee nahi hai — har due date legal desk current rules se confirm karke dale.
- Koi fee system se auto-debit nahi hoti.

---

*System: `/admin/rera-registrations` · Process page: `/admin/rera-registrations/{id}` · Guide (in-app): `/admin/rera-registrations/guide` · Tables: `rera_applications`, `rera_application_documents`, `rera_queries`, `rera_filings`*
