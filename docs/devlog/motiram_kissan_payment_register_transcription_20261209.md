# Motiram Kissan Payment Register — Transcription (2026-12-09)

Source: `DOC-20250506-WA0001..pdf` (CamScanner, 7 pages, title "motiram kissan payment"),
owner-sent 2026-12-08. Copy saved as evidence:
`storage/app/bhulekh/jobs/motiram_kissan_payment_register_20250506.pdf` (3,103,921 bytes).
Handwritten register: **Moti Ram / Rampur Rajdhani** (Raghunath Nagri land, Gorakhpur Sadar).
Two payment columns throughout: **APS DREAM HOMES** and **AR HOMES**.

> ⚠️ Transcription only — **no DB money entry made yet.** Page 1 is a summary ledger;
> pages 2–6 repeat many of the same payments gata-wise (duplicates must NOT be entered
> twice). Ambiguous handwriting readings are flagged `[?]`. Owner confirmation required
> before any `farmer_transactions` entry.

## Page 1 — Header + summary ledger

Header block:
- Krishna Chand Vishwakarma S/o Gauri Shankar — **Gata 1375, 37 decimal**
- By Ratnesh/Arun Singh (31-Aug-2023) — NEFT ₹2,00,000 `[likely = AR column #1, 30 Aug 23]`
- To Indrashan — (₹5,000 by Abhay) 21 Oct-23 ₹10,000; (₹5,000 by Anuj) 19-Aug-23 `[?structure]`
- To Rahul ₹10,000 (2 Feb-24); Indrasen ₹2,000 + ₹2,500 + ₹5,000 (12 March-24) `[total ₹9,500?]`

APS DREAM HOMES column:
1. ₹2,00,000 ONLINE — 7 Oct 23
2. ₹1,00,000 ONLINE — 17 Oct 23
3. ₹25,000 ONLINE — 8 Oct 23
4. Ankur `[?]` (Gata-1260) — ₹2,00,000 (2-Feb-24)
5. Krishna Chand — ₹50,000 (2 Feb-24)
6. Krishna Chand — ₹5,000 (14-Mar-24)
7. Surendra Vishwakarma (Gata-1375) — ₹50,000 (12-Feb-24)
8. Girja Devi (Gata-1370) — ₹20,000 (24-3-24) `[detail p6 differs: 10,000 on 24/3 + 20,000 on 29/3]`
9. Jawaher (Gata-1372) — ₹50,000 (24-3-24); running figure written "= 3,75,000/-" `[?]`
10. Basant (Gata-1372) — ₹50,000; running figure "= 425000/-" `[date? p4 detail: 24/3/24]`
11. Shankar (Gata-1375) — ₹50,000 (8-5-24)
12. Ramfal (Gata-1206) — ₹2,00,000 (14-6-24)
13. Krishna Chand — ₹2,000 (2-07-24)
14. Krishna Chand — ₹5,000 (10-07-24)
15. Krishna Chand — ₹2,000 (14/09/2024)
16. Mithlesh — ₹2,000 — "Abhay" `[?date cropped]`

AR HOMES column:
1. ₹2,00,000 ONLINE — 30 Aug 23
2. ₹1,00,000 CHEQUE — `[date blank]`
- To Indrashan ₹5,000 (12-March-24); To Indrashan ₹10,000 (29-3-24)
17. Narendra Kumar (Gata-1207) — ₹11,000 (16/10/2024)
18. Narendra Kumar (Gata-1207) — ₹6,000 (25/10/2024); note "(10 hazar chek wapas leta hai)" `[?]`
19. Sonu Bharti (Gata-1208) — ₹5,000 (27/11/2024)
20. Krishna Chand — ₹2,000 (4/11/2024)
21. Awadhesh — ₹40,000 via Kissan Shankar (23/05/2024)

## Page 2 — Gata 1206 (detail)
- Ramfal (14/6/24) ₹2,00,000; (22/6/24) ₹1,00,000
- By Tunna Bhaiya (5) `[?]` ₹50,000; (23/6/24) ₹1,00,000
- By Awdhesh–Sitaram → ₹50,000; → ₹50,000 `[dates not written]`
- Detail total if all separate: ₹5,50,000 (₹2,00,000 on 14/6 duplicates p1 #12)

## Page 3 — Gata 1208 (detail)
- Mahendra — ₹4,00,000; "Jayashahi" → 25/11/2024 (RTGS) `[?Jayashahi = payer/place]`

## Page 4 — Gata 1372 (detail)
- Basant (24/3/24) ₹50,000; Jawaher (29/3/24) ₹50,000

## Page 5 — Gata 1375 (detail) + Gata 1370 heading starts
- Surendra Vishwakarma (12/2/24) ₹50,000
- Vihendra Vishwakarma (23/7/24) Cheque (Abhay) ₹10,000 `[amount handwriting: 10,000]`

## Page 6 — Gata 1370 (detail)
- Girja Devi (24/3/24) ₹10,000; (29/3/24) ₹20,000

## Page 7 — No gata heading visible `[?]`
- Atul Tripathi — 4/12/2024 By (APS) ₹50,000
- ".id -> 43390955643" `[?transaction/reference number]` By (Shahi ji) ₹50,000
- By Sahi ji 10/12/24 ₹25,000; By APS 19/12/24 ₹25,000

## DB match status (probed 2026-12-09, read-only)
- `farmer_transactions`: **0 rows** (table exists, empty) — no duplicate risk.
- `farmers`: only **Krishna Chand (id 10)** matches ledger names. All other recipients
  (Ramfal, Basant, Jawaher, Shankar, Surendra/Vihendra Vishwakarma, Girja Devi,
  Mahendra, Sonu Bharti, Narendra Kumar, Awadhesh, Mithlesh, Atul Tripathi) have **no
  farmer row yet** — entry would need new farmer records (name-only, like Abhay/Praveen).
- `land_parcels` (colony 6 = Raghunath Nagri, Rampur Tappa Rajdhani): Gata **1206, 1207,
  1208, 1260, 1372, 1375** exist. Gata **1370 does not** — would be a new parcel.
- Gata 1375 area note in register: "37 decimal" (≈16,117.9 sqft; 1 decimal = 435.6 sqft).

## Open questions before DB entry (owner)
1. Confirm entry into `farmer_transactions` (payment/advance) — and create name-only
   farmer rows for recipients not yet in `farmers`?
2. APS vs AR HOMES columns: both entities paid? Record payer in description/reference?
3. Page 1 summary vs gata-wise detail = same payments (enter once) — confirm.
4. Girja Devi Gata 1370: ₹20,000 on 24/3 (p1) vs ₹10,000 + ₹20,000 (p6) — which is right?
5. Page 7 (Atul Tripathi): which gata? "43390955643" = reference/transaction id?
6. Jawaher/Basant dates (p1 vs p4 swapped?) and running totals ₹3,75,000/₹4,25,000 meaning.
